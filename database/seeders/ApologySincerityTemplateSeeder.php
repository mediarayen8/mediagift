<?php

// database/seeders/ApologySincerityTemplateSeeder.php
//
// Menyesuaikan baris template "Sincere Apology & Peace" (slug: apology-sincerity)
// dengan versi terbaru blade-nya. Hanya meng-UPDATE baris yang sudah ada (id 37),
// jadi kolom lain (kategori, harga, status, tanggal dibuat) tidak tersentuh.
//
// Jalankan: php artisan db:seed --class=ApologySincerityTemplateSeeder
//
// PERIKSA dua hal sebelum dijalankan:
//   1. $table  : nama tabel template di database kamu
//   2. TYPE_*  : nama tipe input yang didukung form builder-mu

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ApologySincerityTemplateSeeder extends Seeder
{
    private string $table = 'templates';

    // Sesuaikan dengan tipe input yang dikenali form builder-mu
    private const TYPE_TEXT     = 'text';
    private const TYPE_TEXTAREA = 'textarea';
    private const TYPE_TEL      = 'tel';
    private const TYPE_URL      = 'url';
    private const TYPE_DATE     = 'date';
    private const TYPE_SELECT   = 'select';
    private const TYPE_IMAGE    = 'image';
    private const TYPE_REPEATER = 'repeater';

    public function run(): void
    {
        $json = fn ($v) => json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $description = 'Permintaan maaf dalam sembilan langkah: lagu, surat bergaris dengan segel lilin, '
            . 'foto polaroid, game tabok, buket bunga, jawaban, tanda tangan penerima, '
            . 'lalu sertifikat permohonan maaf yang bisa disimpan.';

        $features = [
            'Alur lengkap dengan progres yang jelas: lagu, surat, foto, game, buket bunga, jawaban, tanda tangan, sertifikat',
            'Penerima bebas memilih: memaafkan, butuh waktu, atau mengajak bicara',
            'Penerima menandatangani langsung di layar, hasilnya tampil di sertifikat permohonan maaf',
            'Sertifikat bisa disimpan sebagai gambar PNG',
            'Tiga pilihan nada: Lucu, Hangat, atau Serius',
            'Tombol "Tidak" yang kabur 7 kali sebelum bisa dipilih (nada Lucu)',
            'Lagu dari YouTube, lagu default sudah disiapkan',
            'Balasan cepat lewat WhatsApp',
            'Tampilan pastel yang responsif di HP dan PC',
        ];

        $formSchema = [
            [
                'field' => 'recipient_name', 'label' => 'Nama penerima',
                'type' => self::TYPE_TEXT, 'required' => true,
                'placeholder' => 'Contoh: Rani',
            ],
            [
                'field' => 'sender_name', 'label' => 'Nama kamu (pengirim)',
                'type' => self::TYPE_TEXT, 'required' => true,
                'placeholder' => 'Contoh: Dimas',
            ],
            [
                'field' => 'sender_phone', 'label' => 'Nomor WhatsApp kamu (opsional)',
                'type' => self::TYPE_TEL, 'required' => false,
                'placeholder' => '6281234567890',
                'help' => 'Dipakai tombol "Balas lewat WhatsApp". Kosongkan jika tidak perlu.',
            ],
            [
                'field' => 'apology_reason', 'label' => 'Topik / alasan minta maaf',
                'type' => self::TYPE_TEXT, 'required' => true,
                'placeholder' => 'Contoh: terlambat datang di hari ulang tahunmu',
            ],
            [
                'field' => 'apology_message', 'label' => 'Isi surat permintaan maaf',
                'type' => self::TYPE_TEXTAREA, 'required' => false,
                'help' => 'Kosongkan untuk memakai kalimat bawaan.',
            ],
            [
                'field' => 'promises', 'label' => 'Janji kamu (satu per baris)',
                'type' => self::TYPE_TEXTAREA, 'required' => false,
                'help' => 'Tampil di sertifikat. Kosongkan untuk memakai tiga janji bawaan.',
            ],
            [
                'field' => 'youtube_url', 'label' => 'Link lagu YouTube',
                'type' => self::TYPE_URL, 'required' => false,
                'placeholder' => 'https://youtu.be/...',
                'help' => 'Kosongkan untuk memakai lagu default.',
            ],
            [
                'field' => 'tone', 'label' => 'Nada permintaan maaf',
                'type' => self::TYPE_SELECT, 'required' => true, 'default' => 'lucu',
                'options' => [
                    ['value' => 'lucu',   'label' => 'Lucu (semua halaman)'],
                    ['value' => 'hangat', 'label' => 'Hangat (tanpa game tabok dan tombol kabur)'],
                    ['value' => 'serius', 'label' => 'Serius (tanpa game, galeri, dan tombol kabur)'],
                ],
            ],
            [
                'field' => 'slap_photo', 'label' => 'Foto yang "ditabok" (khusus nada Lucu)',
                'type' => self::TYPE_IMAGE, 'required' => false,
                'help' => 'Wajib seizin orang di foto. Kosongkan untuk memakai emoji.',
            ],
            [
                'field' => 'gallery_photos', 'label' => 'Foto galeri (maksimal 6)',
                'type' => self::TYPE_REPEATER, 'required' => false, 'max' => 6,
                'fields' => [
                    ['field' => 'url',     'label' => 'Foto',    'type' => self::TYPE_IMAGE],
                    ['field' => 'caption', 'label' => 'Caption', 'type' => self::TYPE_TEXT],
                ],
            ],
            [
                'field' => 'bouquet_items', 'label' => 'Isi bunga di buket (maksimal 5)',
                'type' => self::TYPE_REPEATER, 'required' => false, 'max' => 5,
                'help' => 'Tiap bunga berisi foto atau pesan singkat. Kosongkan untuk pesan bawaan.',
                'fields' => [
                    ['field' => 'type', 'label' => 'Jenis', 'type' => self::TYPE_SELECT, 'options' => [
                        ['value' => 'text',  'label' => 'Pesan'],
                        ['value' => 'photo', 'label' => 'Foto'],
                    ]],
                    ['field' => 'value', 'label' => 'Isi (pesan, atau foto jika jenisnya foto)', 'type' => self::TYPE_TEXT],
                ],
            ],
            [
                'field' => 'meet_date', 'label' => 'Tanggal bertemu (opsional)',
                'type' => self::TYPE_DATE, 'required' => false,
            ],
        ];

        $affected = DB::table($this->table)
            ->where('slug', 'apology-sincerity')
            ->update([
                'name'        => 'Sincere Apology & Peace',
                'description' => $description,
                'features'    => $json($features),
                'form_schema' => $json($formSchema),
                'demo_url'    => '/gift/demo/apology-sincerity',
                'updated_at'  => now(),
            ]);

        $this->command?->info($affected
            ? 'Template apology-sincerity diperbarui.'
            : 'Baris dengan slug apology-sincerity tidak ditemukan.');
    }
}