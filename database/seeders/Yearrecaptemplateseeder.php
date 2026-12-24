<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder template "Rekap Tahun Kita" (story ala Instagram/Spotify Wrapped).
 *
 * Jalankan:  php artisan db:seed --class=YearRecapTemplateSeeder
 * Aman dijalankan berulang kali (idempotent, berdasarkan slug).
 *
 * Nama field di form_schema HARUS sama dengan key yang dibaca file Blade:
 *   custom_fields.year / theme / stats / top_lists / photo_captions / next_year_wish
 * Foto (media_gallery), pesan (message_content), nama pengirim/penerima,
 * judul, dan whatsapp_number sudah ditangani form bawaan, jadi tidak ada di sini.
 */
class YearRecapTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // ---------- 1. Kategori ----------
        // Ganti slug/nama di sini kalau mau masuk ke kategori yang sudah ada
        // (mis. 'ldr-couple' untuk "LDR & Relationship").
        $categorySlug = 'rekap-tahun';

        DB::table('categories')->updateOrInsert(
            ['slug' => $categorySlug],
            [
                'name'        => 'Rekap Tahun',
                'description' => 'Template rekap perjalanan setahun bersama, gaya story interaktif.',
                'icon'        => null,
                'is_active'   => 1,
                'updated_at'  => $now,
                'created_at'  => $now,
            ]
        );
        $categoryId = DB::table('categories')->where('slug', $categorySlug)->value('id');

        // ---------- 2. Template ----------
        $features = [
            'Desain estetis & mulus di semua perangkat HP',
            'Format story interaktif: ketuk untuk lanjut, tahan untuk jeda',
            'Statistik animasi (hitung naik) & galeri polaroid',
            'Daftar Top 3 favorit kalian berdua',
            'Musik latar (YouTube / mp3) dengan tombol suara',
            'Tombol balasan instan langsung ke WhatsApp',
            'Fitur Spesial: 3 pilihan tema warna (Malam, Senja, Fajar)',
        ];

        $formSchema = [
            [
                'field'       => 'year',
                'label'       => 'Tahun yang Direkap',
                'type'        => 'number',
                'required'    => false,
                'min'         => 2000,
                'max'         => 2100,
                'placeholder' => (string) $now->year,
                'help'        => 'Kosongkan untuk memakai tahun berjalan.',
            ],
            [
                'field'    => 'theme',
                'label'    => 'Tema Warna',
                'type'     => 'select',
                'required' => true,
                'default'  => 'malam',
                'options'  => [
                    'malam' => 'Malam (ungu & pink)',
                    'senja' => 'Senja (jingga & ungu)',
                    'fajar' => 'Fajar (pastel terang)',
                ],
            ],
            [
                'field'       => 'stats',
                'label'       => 'Statistik Kita (maks. 6 baris)',
                'type'        => 'textarea',
                'required'    => false,
                'max'         => 1000,
                'placeholder' => "Hari bersama|365|Tidak ada hari tanpa kamu\nKota yang kita datangi|12|Dari Bandung sampai Tokyo\nPesan yang kita kirim|1204|Dan aku masih mau baca semuanya",
                'help'        => 'Satu statistik per baris dengan format: Judul|Angka|Catatan singkat. Catatan boleh dikosongkan.',
            ],
            [
                'field'       => 'top_lists',
                'label'       => 'Daftar Top Favorit (maks. 3 baris)',
                'type'        => 'textarea',
                'required'    => false,
                'max'         => 1000,
                'placeholder' => "Tempat favorit|Kafe pojok|Pantai sore|Taman kota\nLagu yang sering kita putar|Lagu A|Lagu B|Lagu C",
                'help'        => 'Satu daftar per baris dengan format: Judul|Item 1|Item 2|Item 3. Isi minimal 2 item, maksimal 5 item per daftar.',
            ],
            [
                'field'       => 'photo_captions',
                'label'       => 'Keterangan Foto (satu per foto)',
                'type'        => 'repeater',
                'required'    => false,
                'max'         => 6,
                'placeholder' => 'Contoh: Liburan pertama kita',
                'help'        => 'Urutannya mengikuti urutan foto yang diunggah. Jika kosong, dipakai keterangan otomatis.',
            ],
            [
                'field'    => 'next_year_wish',
                'label'    => 'Harapan untuk Tahun Depan',
                'type'     => 'textarea',
                'required' => false,
                'max'      => 300,
                'default'  => 'Semoga tahun depan kita punya lebih banyak cerita.',
            ],
            [
                'field'       => 'song_url',
                'label'       => 'Musik Latar (opsional)',
                'type'        => 'url',
                'required'    => false,
                'placeholder' => 'https://youtu.be/... atau https://.../lagu.mp3',
                'help'        => 'Tautan YouTube atau file audio langsung (.mp3, .m4a, .ogg, .wav). Tautan Spotify belum didukung.',
            ],
        ];

        $templateSlug = 'year-recap-story';

        DB::table('templates')->updateOrInsert(
            ['slug' => $templateSlug],
            [
                'category_id'   => $categoryId,
                'title'         => 'Year Recap Story — Rekap Tahun Kita',
                'description'   => 'Rekap setahun bersama dalam format story: statistik animasi, galeri polaroid, daftar favorit, dan pesan penutup.',
                'features'      => json_encode($features, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'form_schema'   => json_encode($formSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'preview_image' => 'images/templates/year-recap.jpg',
                'demo_url'      => '/gift/demo/' . $templateSlug,
                'is_active'     => 1,
                'updated_at'    => $now,
                'created_at'    => $now,
            ]
        );
        $templateId = DB::table('templates')->where('slug', $templateSlug)->value('id');

        // ---------- 3. Paket harga ----------
        DB::table('template_packages')->updateOrInsert(
            ['template_id' => $templateId, 'name' => 'Paket Rekap Tahun Kita'],
            [
                'price'          => 35000,
                'duration_days'  => 30,
                'features_limit' => json_encode(['max_photos' => 6, 'stats' => 6, 'top_lists' => 3]),
                'updated_at'     => $now,
                'created_at'     => $now,
            ]
        );
    }
}