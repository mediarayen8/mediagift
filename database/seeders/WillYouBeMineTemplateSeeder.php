<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Template "Will You Be Mine" (lamaran: pacar / menikah).
 * Idempotent: aman dijalankan berulang. JSON di-encode sekali (tidak double-encode).
 *
 *   php artisan db:seed --class=WillYouBeMineTemplateSeeder
 *
 * Selaras dengan blade template (v4): semua field di formSchema() dibaca dari
 * component_configs.custom_fields.<field>. Foto "Cerita kita" tetap lewat media_gallery
 * (form bawaan); foto buket punya field upload sendiri: bouquet_photos.
 */
class WillYouBeMineTemplateSeeder extends Seeder
{
    /** Samakan dengan nama folder/view template di aplikasi. */
    private const SLUG = 'will-you-be-mine';

    public function run(): void
    {
        DB::transaction(function () {
            $this->upsert('categories', ['slug' => 'lamaran'], [
                'name'        => 'Lamaran & Momen Spesial',
                'description' => 'Template untuk menyatakan cinta dan melamar dengan cara yang tak terlupakan.',
                'is_active'   => 1,
            ]);
            $categoryId = DB::table('categories')->where('slug', 'lamaran')->value('id');

            $this->upsert('templates', ['slug' => self::SLUG], [
                'category_id'   => $categoryId,
                'title'         => 'Will You Be Mine',
                'description'   => 'Lagu Spotify pembuka, amplop yang dibuka dengan ketukan, tumpukan foto polaroid, alasan yang muncul satu per satu, surat mesin ketik, pertanyaan dengan tombol "Tidak" yang kabur (atau versi tulus), lalu buket bunga penuh kejutan.',
                'features'      => $this->json([
                    'Lagu dari Spotify yang diputar di halaman pembuka',
                    'Amplop interaktif dengan segel yang dibuka lewat ketukan',
                    'Tumpukan foto polaroid + penghitung hari sejak pertama kenal',
                    'Alasan memilih dia yang muncul satu per satu',
                    'Surat dengan efek mesin ketik',
                    'Dua nada: Lucu (tombol "Tidak" kabur, mengecil, berubah teks) atau Tulus (tombol "Aku butuh waktu")',
                    'Buket bunga interaktif: ketuk bunga untuk membuka foto atau kejutan teks',
                    'Confetti, rencana kencan, dan tombol balasan ke WhatsApp',
                ]),
                'form_schema'   => $this->json($this->formSchema()),
                'preview_image' => 'images/templates/will-you-be-mine.jpg',
                'demo_url'      => '/gift/demo/' . self::SLUG,
                'is_active'     => 1,
            ]);
            $templateId = DB::table('templates')->where('slug', self::SLUG)->value('id');

            $this->upsert('template_packages', ['template_id' => $templateId, 'name' => 'Paket Lamaran Spesial'], [
                'price'          => 30000,
                'duration_days'  => 30,
                // max_photos = foto "Cerita kita"; max_bouquet_photos = foto buket (blade hanya memakai 4);
                // max_reasons = 8 (blade memotong di 8).
                'features_limit' => $this->json([
                    'max_photos'         => 8,
                    'max_bouquet_photos' => 4,
                    'max_reasons'        => 8,
                    'celebration'        => true,
                ]),
            ]);
        });
    }

    /**
     * Disimpan ke component_configs.custom_fields.<field>.
     * Nama pengirim/penerima, judul, pesan (= isi surat), foto "Cerita kita" (media_gallery)
     * dan nomor WhatsApp sudah ditangani form bawaan, jadi tidak diulang di sini.
     * Tipe: text, date, textarea, select, file (multiple).
     */
    private function formSchema(): array
    {
        return [
            ['field' => 'proposal_type', 'label' => 'Jenis Lamaran', 'type' => 'select', 'required' => true,
                'options' => ['Ajak jadi pacar', 'Ajak menikah'],
                'help' => 'Menentukan pertanyaan bawaan, ikon, dan kejutan di buket.'],
            ['field' => 'tone', 'label' => 'Nada', 'type' => 'select', 'required' => false,
                'options' => ['Lucu', 'Tulus'],
                'help' => 'Lucu: tombol "Tidak" kabur-kaburan. Tulus: tombol diganti "Aku butuh waktu". Kosong = Lucu.'],
            ['field' => 'question_text', 'label' => 'Pertanyaan Utama', 'type' => 'text', 'required' => false,
                'placeholder' => 'Maukah kamu jadi pacarku?', 'help' => 'Kosongkan untuk teks bawaan sesuai jenis lamaran.'],
            ['field' => 'first_met_date', 'label' => 'Tanggal Pertama Kenal / Jadian', 'type' => 'date', 'required' => false,
                'help' => 'Dipakai untuk penghitung "hari sejak kita kenal". Kosong = penghitung disembunyikan.'],
            ['field' => 'song_url', 'label' => 'Link Lagu Spotify', 'type' => 'text', 'required' => false,
                'placeholder' => 'https://open.spotify.com/track/...',
                'help' => 'Hanya link Spotify (lagu, album, atau playlist). Kosong = lagu bawaan.'],
            ['field' => 'song_note', 'label' => 'Catatan untuk Lagu (opsional)', 'type' => 'text', 'required' => false,
                'placeholder' => 'Lagu yang selalu mengingatkanku padamu.'],
            ['field' => 'photo_captions', 'label' => 'Keterangan Foto "Cerita Kita" (satu per baris)', 'type' => 'textarea', 'required' => false,
                'placeholder' => "Awal cerita kita\nSenyum yang selalu menenangkan",
                'help' => 'Urutannya mengikuti urutan foto Cerita Kita. Baris yang kosong memakai keterangan bawaan.'],
            ['field' => 'reasons', 'label' => 'Alasan Memilih Dia (satu alasan per baris)', 'type' => 'textarea', 'required' => false,
                'placeholder' => "Tawamu bikin hariku cerah\nKamu selalu ada saat aku butuh", 'help' => 'Maksimal 8 baris. Kosongkan untuk alasan bawaan.'],
            ['field' => 'yes_text', 'label' => 'Teks Tombol Ya', 'type' => 'text', 'required' => false,
                'placeholder' => 'Ya, aku mau! 💖'],
            ['field' => 'no_texts', 'label' => 'Teks Tombol Tidak yang Berubah-ubah (satu per baris)', 'type' => 'textarea', 'required' => false,
                'placeholder' => "Tidak\nYakin?\nCoba pikir lagi…",
                'help' => 'Hanya dipakai pada nada Lucu. Maksimal 12 baris. Kosongkan untuk teks bawaan yang lucu.'],
            ['field' => 'after_yes_message', 'label' => 'Pesan Setelah Dia Bilang Ya', 'type' => 'textarea', 'required' => false,
                'placeholder' => 'Terima kasih sudah memilihku…'],
            ['field' => 'date_plan', 'label' => 'Rencana Kencan / Lokasi (opsional)', 'type' => 'text', 'required' => false,
                'placeholder' => 'Sabtu, 19.00 di kafe favorit kita'],
            ['field' => 'bouquet_photos', 'label' => 'Foto untuk Buket Bunga (opsional)', 'type' => 'file', 'required' => false,
                'multiple' => true, 'accept' => 'image/*', 'max_files' => 4, 'max_size_kb' => 4096,
                'help' => 'Terpisah dari foto Cerita Kita. Maksimal 4 foto; tiap foto muncul saat bunga diketuk. Kosong = buket hanya berisi kejutan teks.'],
            ['field' => 'bouquet_captions', 'label' => 'Keterangan Foto Buket (satu per baris)', 'type' => 'textarea', 'required' => false,
                'placeholder' => "Hari pertama kita\nLiburan favorit",
                'help' => 'Urutannya mengikuti urutan foto buket. Kosong = keterangan bawaan.'],
        ];
    }

    private function json(mixed $v): string
    {
        return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** updateOrInsert; created_at hanya diisi saat INSERT. */
    private function upsert(string $table, array $where, array $values): void
    {
        $now = now();
        $exists = DB::table($table)->where($where)->exists();
        DB::table($table)->updateOrInsert($where, $values + ['updated_at' => $now] + ($exists ? [] : ['created_at' => $now]));
    }
}