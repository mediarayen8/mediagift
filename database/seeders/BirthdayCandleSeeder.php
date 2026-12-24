<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder untuk template ulang tahun "Birthday Candle Wish" (tiup lilin & buket bunga).
 *
 * Alur tabel (sesuai digital_gift_shop.sql):
 *   categories -> templates -> template_packages
 *   (tanpa data sampel / website contoh)
 *
 * Aman dijalankan berulang (idempoten): memakai slug / order_number tetap.
 *
 * Jalankan:  php artisan db:seed --class=BirthdayCandleSeeder
 */
class BirthdayCandleSeeder extends Seeder
{
    private const TEMPLATE_SLUG = 'birthday-candle-wish';

    /** Batas foto buket (dipakai di form_schema dan features_limit agar selalu sinkron). */
    private const BOUQUET_MAX_FILES = 4;
    private const BOUQUET_MAX_KB    = 2048; // 2 MB per foto

    public function run(): void
    {
        DB::transaction(function () {
            $now = now();

            // 1) Kategori "Ulang Tahun"
            $category = DB::table('categories')->where('slug', 'ulang-tahun')->first();
            $categoryId = $category->id ?? DB::table('categories')->insertGetId([
                'name' => 'Ulang Tahun', 'slug' => 'ulang-tahun',
                'description' => 'Template kejutan ulang tahun meriah.',
                'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);

            // 2) Template
            $schema = $this->formSchema();
            $templateData = [
                'category_id'   => $categoryId,
                'title'         => 'Birthday Candle Wish',
                'description'   => 'Amplop, polaroid kenangan, harapan, surat, tiup lilin lewat mikrofon atau ketuk, dan buket bunga interaktif.',
                'features'      => $this->json([
                    'Desain pastel animatif & mulus di semua perangkat HP',
                    'Lagu dari Spotify dengan piringan hitam interaktif',
                    'Galeri polaroid kenangan (maks. 8 foto)',
                    'Harapan satu per satu & surat ketik otomatis',
                    'Fitur Spesial: tiup lilin lewat mikrofon atau ketuk, layar meredup dramatis',
                    'Halaman khusus buket bunga interaktif dengan foto & pesan tersembunyi (upload hingga ' . self::BOUQUET_MAX_FILES . ' foto sekaligus)',
                    'Tombol kabar instan langsung ke WhatsApp',
                ]),
                'form_schema'   => $this->json($schema),
                'preview_image' => 'images/templates/birthday-candle.jpg',
                'demo_url'      => '/gift/demo/' . self::TEMPLATE_SLUG,
                'is_active'     => 1,
                'updated_at'    => $now,
            ];
            $template = DB::table('templates')->where('slug', self::TEMPLATE_SLUG)->first();
            if ($template) {
                DB::table('templates')->where('id', $template->id)->update($templateData);
                $templateId = $template->id;
            } else {
                $templateId = DB::table('templates')->insertGetId(
                    $templateData + ['slug' => self::TEMPLATE_SLUG, 'created_at' => $now]
                );
            }

            // 3) Paket
            $packageData = [
                'template_id'    => $templateId,
                'name'           => 'Paket Candle Wish',
                'price'          => 40000,
                'duration_days'  => 30,
                'features_limit' => $this->json([
                    'max_photos'         => 8,
                    'max_bouquet_photos' => self::BOUQUET_MAX_FILES,
                    'wishes'             => 8,
                    'blow_candle'        => true,
                ]),
                'updated_at'     => $now,
            ];
            $package = DB::table('template_packages')->where('template_id', $templateId)->where('name', $packageData['name'])->first();
            if ($package) {
                DB::table('template_packages')->where('id', $package->id)->update($packageData);
            } else {
                DB::table('template_packages')->insert($packageData + ['created_at' => $now]);
            }
        });
    }

    private function json($v): string
    {
        return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** Skema form input untuk templates.form_schema (field yang dibaca template via custom_fields). */
    private function formSchema(): array
    {
        return [
            ['field' => 'age', 'label' => 'Umur yang Dirayakan (menentukan jumlah lilin, maks. 7 tampil)', 'type' => 'number', 'required' => false],
            ['field' => 'first_met_date', 'label' => 'Tanggal Pertama Kenal (opsional, untuk penghitung hari)', 'type' => 'date', 'required' => false],
            ['field' => 'wishes', 'label' => 'Harapan untuk Penerima (satu per kolom)', 'type' => 'repeater', 'required' => false, 'max' => 8,
                'placeholder' => 'Contoh: Semoga tahun ini penuh tawa yang tulus.'],

            // Foto Kenangan (polaroid) memakai media_gallery utama
            ['field' => 'photo_captions', 'label' => 'Keterangan Foto Kenangan / Polaroid (satu per foto)', 'type' => 'repeater', 'required' => false, 'max' => 8,
                'placeholder' => 'Contoh: Awal cerita kita 🌿'],

            // Foto khusus buket bunga: upload banyak file sekaligus (input name: custom_fields[bouquet_photos][])
            [
                'field'     => 'bouquet_photos',
                'label'     => 'Upload Foto Khusus Buket Bunga (opsional, hingga ' . self::BOUQUET_MAX_FILES . ' foto)',
                'type'      => 'file',
                'accept'    => 'image/jpeg,image/png,image/webp',
                'multiple'  => true,
                'required'  => false,
                'max_files' => self::BOUQUET_MAX_FILES, // jumlah foto
                'max_size'  => self::BOUQUET_MAX_KB,    // KB per foto
                'help'      => 'Tahan Ctrl/Shift (atau pilih beberapa foto sekaligus di HP) untuk mengunggah lebih dari satu foto. '
                             . 'Maks. ' . self::BOUQUET_MAX_FILES . ' foto (JPG/PNG/WEBP), 2 MB per foto. Foto muncul di dalam kelopak buket bunga.',
            ],
            ['field' => 'bouquet_captions', 'label' => 'Keterangan Foto Buket (satu per foto, sesuai urutan upload)', 'type' => 'repeater', 'required' => false, 'max' => self::BOUQUET_MAX_FILES,
                'placeholder' => 'Contoh: Bunga spesial untuk orang spesial 🌸'],
            ['field' => 'bouquet_notes', 'label' => 'Pesan Tersembunyi di Kelopak Buket (satu per kolom)', 'type' => 'repeater', 'required' => false, 'max' => 8,
                'placeholder' => 'Contoh: Terima kasih sudah selalu ada. 🌷'],

            ['field' => 'gift_plan', 'label' => 'Kejutan / Rencana Hari Ini', 'type' => 'text', 'required' => false],
            ['field' => 'after_blow_message', 'label' => 'Pesan Setelah Lilin Ditiup', 'type' => 'textarea', 'required' => false],
            ['field' => 'song_url', 'label' => 'Link Lagu (Spotify, YouTube, atau MP3 langsung; kosongkan untuk lagu bawaan)', 'type' => 'url', 'required' => false],
            ['field' => 'song_note', 'label' => 'Catatan Tentang Lagu', 'type' => 'text', 'required' => false],
        ];
    }
}