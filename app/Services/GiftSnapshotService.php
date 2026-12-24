<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Menyimpan input customer sebagai revisi immutable + hash.
 * Taruh di app/Services/GiftSnapshotService.php
 */
class GiftSnapshotService
{
    /**
     * Simpan revisi baru. Jika isi sama persis dengan revisi terakhir,
     * tidak membuat revisi baru (kembalikan yang lama).
     *
     * @return array{id:int, revision:int, payload_hash:string, created:bool}
     */
    public function record(int $generatedWebsiteId, array $payload, ?int $userId = null, string $source = 'customer'): array
    {
        $normalized = $this->normalize($payload);
        $json = json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $hash = hash('sha256', $json);
        $schemaHash = $this->schemaHashFor($generatedWebsiteId);

        return DB::transaction(function () use ($generatedWebsiteId, $json, $hash, $schemaHash, $userId, $source) {
            // Kunci baris gift supaya nomor revisi tidak bentrok saat submit bersamaan.
            DB::table('generated_websites')->where('id', $generatedWebsiteId)->lockForUpdate()->first();

            $last = DB::table('gift_submissions')
                ->where('generated_website_id', $generatedWebsiteId)
                ->orderByDesc('revision')
                ->first();

            if ($last && $last->payload_hash === $hash) {
                return ['id' => $last->id, 'revision' => $last->revision, 'payload_hash' => $hash, 'created' => false];
            }

            $revision = ($last->revision ?? 0) + 1;
            $id = DB::table('gift_submissions')->insertGetId([
                'generated_website_id' => $generatedWebsiteId,
                'revision' => $revision,
                'payload' => $json,
                'payload_hash' => $hash,
                'schema_hash' => $schemaHash,
                'source' => $source,
                'created_by' => $userId,
            ]);

            // Input berubah, jadi konfirmasi customer sebelumnya tidak berlaku lagi.
            DB::table('generated_websites')->where('id', $generatedWebsiteId)->update([
                'confirmed_hash' => null,
                'confirmed_at' => null,
                'updated_at' => now(),
            ]);

            return ['id' => $id, 'revision' => $revision, 'payload_hash' => $hash, 'created' => true];
        });
    }

    /** Dipanggil saat customer menekan "Ya, sudah benar" di halaman ringkasan. */
    public function confirm(int $generatedWebsiteId): bool
    {
        $last = DB::table('gift_submissions')
            ->where('generated_website_id', $generatedWebsiteId)
            ->orderByDesc('revision')
            ->first();

        if (! $last) {
            return false;
        }

        return DB::table('generated_websites')->where('id', $generatedWebsiteId)->update([
            'confirmed_hash' => $last->payload_hash,
            'confirmed_at' => now(),
            'updated_at' => now(),
        ]) > 0;
    }

    /** True jika data yang tersimpan sekarang masih sama dengan yang dikonfirmasi customer. */
    public function isConfirmedAndUnchanged(int $generatedWebsiteId): bool
    {
        $site = DB::table('generated_websites')->where('id', $generatedWebsiteId)->first();
        $last = DB::table('gift_submissions')
            ->where('generated_website_id', $generatedWebsiteId)
            ->orderByDesc('revision')
            ->first();

        return $site && $last && $site->confirmed_hash !== null && $site->confirmed_hash === $last->payload_hash;
    }

    /**
     * Normalisasi supaya hash konsisten:
     * - string: trim, Unicode NFC, CRLF/CR jadi LF
     * - object/assoc array: key diurutkan
     * - list: urutan dipertahankan (urutan foto/soal bermakna)
     * - string kosong tetap string kosong, null tetap null
     */
    public function normalize(mixed $value): mixed
    {
        if (is_string($value)) {
            $value = str_replace(["\r\n", "\r"], "\n", trim($value));
            if (class_exists(\Normalizer::class)) {
                $value = \Normalizer::normalize($value, \Normalizer::FORM_C) ?: $value;
            }
            return $value;
        }

        if (is_array($value)) {
            $isList = array_is_list($value);
            $out = array_map(fn ($v) => $this->normalize($v), $value);
            if (! $isList) {
                ksort($out, SORT_STRING);
            }
            return $out;
        }

        return $value; // int, float, bool, null
    }

    private function schemaHashFor(int $generatedWebsiteId): ?string
    {
        $schema = DB::table('generated_websites as g')
            ->join('templates as t', 't.id', '=', 'g.template_id')
            ->where('g.id', $generatedWebsiteId)
            ->value('t.form_schema');

        return $schema ? hash('sha256', $schema) : null;
    }
}