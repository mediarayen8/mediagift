<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Template;
use App\Models\TemplatePackage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Template "Birthday Gacha" (slug: birthday-gacha) beserta paket harganya.
 *
 * Aman dijalankan berulang: data dicari lewat slug (templat) dan nama paket,
 * jadi tidak menggandakan baris, dan menjalankannya lagi akan memperbarui
 * isi templat sesuai file ini.
 *
 *   php artisan db:seed --class=BirthdayGachaTemplateSeeder
 */
class BirthdayGachaTemplateSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            // Kategori "Ulang Tahun" sudah ada di database Anda; dibuat hanya jika belum ada.
            $category = Category::firstOrCreate(
                ['slug' => 'ulang-tahun'],
                ['name' => 'Ulang Tahun', 'description' => 'Template kejutan ulang tahun meriah.', 'is_active' => true],
            );

            $template = Template::updateOrCreate(
                ['slug' => 'birthday-gacha'],
                [
                    'category_id'   => $category->id,
                    'title'         => 'Birthday Gacha — Kado Ulang Tahun Pacar',
                    'description'   => 'Kejutan ulang tahun satu layar penuh: hitung mundur, lagu, album polaroid, surat yang diketik otomatis, tiup lilin, lalu gacha kartu gosok berhadiah voucher yang dikirim langsung ke WhatsApp.',
                    'features'      => [
                        'Tampilan satu layar penuh yang elegan & mulus di semua perangkat HP',
                        'Loading screen dan hitung mundur sinematik sebelum kado dibuka',
                        'Halaman lagu dengan piringan hitam (vinyl) interaktif, mendukung link YouTube',
                        'Album foto polaroid & surat ucapan dengan efek mengetik',
                        'Tiup lilin virtual lewat mikrofon atau ketukan',
                        'Game gacha dengan kartu gosok, voucher hadiah, dan hadiah utama tersembunyi',
                        'Voucher yang didapat langsung dikirim ke WhatsApp',
                    ],
                    'form_schema'   => $this->formSchema(),
                    'preview_image' => 'images/templates/birthday-gacha.jpg',
                    'demo_url'      => '/gift/demo/birthday-gacha',
                    'is_active'     => true,
                ],
            );

            // Tanpa paket, templat tidak bisa dibeli. Sesuaikan harga di halaman Paket & Harga bila perlu.
            $packages = [
                [
                    'name'           => 'Paket Gacha Hemat',
                    'price'          => 35000,
                    'duration_days'  => 14,
                    'features_limit' => ['max_photos' => 4, 'gacha_pulls' => 3, 'grand_prize' => false],
                ],
                [
                    'name'           => 'Paket Gacha Ultimate',
                    'price'          => 55000,
                    'duration_days'  => 30,
                    'features_limit' => ['max_photos' => 8, 'gacha_pulls' => 5, 'grand_prize' => true],
                ],
            ];

            foreach ($packages as $package) {
                TemplatePackage::updateOrCreate(
                    ['template_id' => $template->id, 'name' => $package['name']],
                    [
                        'price'          => $package['price'],
                        'duration_days'  => $package['duration_days'],
                        'features_limit' => $package['features_limit'],
                    ],
                );
            }

            $this->command?->info("Templat “{$template->title}” (id {$template->id}) dan " . count($packages) . ' paket siap dipakai.');
        });
    }

    /**
     * Isian yang diisi pembuat kado, diurutkan sesuai urutan halaman di template.
     * Nama field harus sama dengan yang dibaca view birthday-gacha (custom_fields).
     */
    private function formSchema(): array
    {
        return [
            // Halaman 1 — Prolog
            ['field' => 'age', 'label' => 'Umur yang Dirayakan', 'type' => 'number', 'required' => false,
                'help' => 'Tampil di lencana pembuka. Jumlah lilin di kue mengikuti umur (1-9); di luar itu, kue berisi 5 lilin.'],
            ['field' => 'welcome_text', 'label' => 'Kalimat Pembuka', 'type' => 'textarea', 'required' => false, 'max' => 300],

            // Halaman 2 — Lagu
            ['field' => 'song_url', 'label' => 'Link Lagu', 'type' => 'text', 'required' => false, 'max' => 300,
                'placeholder' => 'Contoh: https://www.youtube.com/watch?v=xxxxxxxxxxx',
                'help' => 'Disarankan link YouTube (terputar penuh). Link file audio (.mp3) juga bisa. Link Spotify hanya terbuka di aplikasinya dan tidak diputar di halaman.'],

            // Halaman 3 — Kenangan (foto diunggah di bagian galeri)
            ['field' => 'photo_captions', 'label' => 'Tulisan di Bawah Foto Polaroid (satu per foto, urut sesuai foto)', 'type' => 'repeater', 'required' => false, 'max' => 8,
                'placeholder' => 'Contoh: Pertama kali kita jalan bareng'],

            // Halaman 4 — Surat (isi surat diambil dari kolom pesan utama)
            ['field' => 'card_title', 'label' => 'Judul Surat Ucapan', 'type' => 'text', 'required' => false, 'max' => 60,
                'placeholder' => 'Selamat Ulang Tahun'],

            // Halaman 6 — Gacha
            ['field' => 'vouchers', 'label' => 'Voucher Hadiah Gacha', 'type' => 'repeater', 'required' => true, 'min' => 3, 'max' => 8,
                'placeholder' => 'Contoh: Traktir Makan Malam | Pilih restoran favoritmu!',
                'help' => 'Format: Judul | Deskripsi. Isi minimal sebanyak jumlah tarikan (kurangi satu bila memakai hadiah utama), supaya semua tarikan berisi hadiah.'],
            ['field' => 'grand_prize_title', 'label' => 'Hadiah Utama (opsional)', 'type' => 'text', 'required' => false, 'max' => 80,
                'placeholder' => 'Contoh: Liburan Berdua', 'help' => 'Pasti didapat di tarikan terakhir atau kedua terakhir.'],
            ['field' => 'grand_prize_desc', 'label' => 'Deskripsi Hadiah Utama', 'type' => 'text', 'required' => false, 'max' => 160],
            ['field' => 'gacha_pulls', 'label' => 'Jumlah Tarikan Gacha', 'type' => 'select', 'required' => false,
                'options' => ['3' => '3 kali', '4' => '4 kali', '5' => '5 kali']],

            // Halaman 7 — Epilog
            ['field' => 'finale_message', 'label' => 'Pesan Penutup', 'type' => 'textarea', 'required' => false, 'max' => 400],

            // Tampilan
            ['field' => 'theme_color', 'label' => 'Warna Tema', 'type' => 'color', 'required' => false, 'default' => '#8B7CF6'],
        ];
    }
}