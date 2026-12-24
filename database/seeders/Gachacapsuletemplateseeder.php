<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder template "Gacha Kapsul Hadiah" (mesin gacha interaktif).
 *
 * Jalankan:  php artisan db:seed --class=GachaCapsuleTemplateSeeder
 * Aman dijalankan berulang kali (idempotent, berdasarkan slug).
 *
 * Nama field di form_schema sama dengan key yang dibaca file Blade:
 *   custom_fields.occasion / welcome_text / capsules / grand_title / grand_text / theme / song_url
 * Foto (media_gallery), pesan penutup (message_content), nama pengirim/penerima,
 * judul, dan whatsapp_number ditangani form bawaan.
 */
class GachaCapsuleTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // ---------- 1. Kategori ----------
        $categorySlug = 'kado-interaktif';

        DB::table('categories')->updateOrInsert(
            ['slug' => $categorySlug],
            [
                'name'        => 'Kado Interaktif',
                'description' => 'Hadiah digital yang bisa dimainkan: gacha, kuis, dan kejutan interaktif.',
                'icon'        => null,
                'is_active'   => 1,
                'updated_at'  => $now,
                'created_at'  => $now,
            ]
        );
        $categoryId = DB::table('categories')->where('slug', $categorySlug)->value('id');

        // ---------- 2. Template ----------
        $features = [
            'Desain estetis & mulus di HP maupun PC',
            'Mesin gacha interaktif: putar tuas, kapsul jatuh, ketuk untuk membuka',
            'Isi kapsul bebas: pesan manis, kupon yang bisa diklaim, atau foto kenangan',
            'Hadiah Utama spesial di kapsul terakhir dengan efek confetti',
            'Kupon bisa diklaim langsung lewat WhatsApp',
            'Musik latar (YouTube / mp3) & efek suara',
            'Fitur Spesial: 3 tema (Permen, Arcade, Emas)',
        ];

        $formSchema = [
            [
                'field'    => 'occasion',
                'label'    => 'Untuk Acara Apa?',
                'type'     => 'select',
                'required' => true,
                'default'  => 'ultah',
                'options'  => [
                    'ultah'        => 'Ulang Tahun',
                    'jadian'       => 'Hari Jadi / Anniversary',
                    'sahabat'      => 'Untuk Sahabat',
                    'terima_kasih' => 'Terima Kasih',
                    'lainnya'      => 'Kejutan Biasa',
                ],
            ],
            [
                'field'       => 'welcome_text',
                'label'       => 'Kalimat Pembuka (opsional)',
                'type'        => 'textarea',
                'required'    => false,
                'max'         => 200,
                'placeholder' => 'Contoh: Aku titip beberapa kejutan kecil di mesin ini. Putar satu per satu ya!',
            ],
            [
                'field'       => 'capsules',
                'label'       => 'Isi Kapsul (3–8 baris)',
                'type'        => 'textarea',
                'required'    => true,
                'max'         => 2000,
                'placeholder' => "pesan|Surat kecil|Terima kasih sudah selalu ada.\nkupon|Traktir boba|Berlaku kapan saja.\nfoto|Hari yang selalu kuingat\nkupon|Pijat 15 menit|Kalau kamu lagi capek.",
                'help'        => 'Satu baris = satu kapsul. Format: jenis|Judul|Isi. Jenis: pesan, kupon, atau foto. Untuk foto cukup tulis foto|Keterangan, fotonya diambil dari galeri sesuai urutan. Tanpa jenis dianggap pesan.',
            ],
            [
                'field'       => 'grand_title',
                'label'       => 'Judul Hadiah Utama',
                'type'        => 'text',
                'required'    => false,
                'max'         => 80,
                'placeholder' => 'Contoh: Makan malam berdua',
                'help'        => 'Hadiah utama selalu muncul paling akhir, setelah semua kapsul terbuka.',
            ],
            [
                'field'       => 'grand_text',
                'label'       => 'Isi Hadiah Utama',
                'type'        => 'textarea',
                'required'    => false,
                'max'         => 300,
                'placeholder' => 'Contoh: Satu malam di tempat pilihanmu. Aku yang jemput dan yang bayar.',
            ],
            [
                'field'    => 'theme',
                'label'    => 'Tema Warna',
                'type'     => 'select',
                'required' => true,
                'default'  => 'permen',
                'options'  => [
                    'permen' => 'Permen (pink & pastel)',
                    'arcade' => 'Arcade (ungu neon)',
                    'emas'   => 'Emas (hangat & mewah)',
                ],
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

        $templateSlug = 'gacha-capsule';

        DB::table('templates')->updateOrInsert(
            ['slug' => $templateSlug],
            [
                'category_id'   => $categoryId,
                'title'         => 'Gacha Kapsul Hadiah',
                'description'   => 'Mesin gacha interaktif: penerima memutar tuas, membuka kapsul berisi pesan, kupon, dan foto, lalu mendapat hadiah utama.',
                'features'      => json_encode($features, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'form_schema'   => json_encode($formSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'preview_image' => 'images/templates/gacha-capsule.jpg',
                'demo_url'      => '/gift/demo/' . $templateSlug,
                'is_active'     => 1,
                'updated_at'    => $now,
                'created_at'    => $now,
            ]
        );
        $templateId = DB::table('templates')->where('slug', $templateSlug)->value('id');

        // ---------- 3. Paket harga ----------
        DB::table('template_packages')->updateOrInsert(
            ['template_id' => $templateId, 'name' => 'Paket Gacha Kapsul'],
            [
                'price'          => 39000,
                'duration_days'  => 30,
                'features_limit' => json_encode(['max_photos' => 6, 'max_capsules' => 8, 'coupons' => true]),
                'updated_at'     => $now,
                'created_at'     => $now,
            ]
        );
    }
}