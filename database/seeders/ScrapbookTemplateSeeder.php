<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * View : resources/views/templates/scrapbook/index.blade.php
 *        (folder di proyekmu bisa bernama "tamplates"; sesuaikan konstanta SLUG bila slug di database berbeda)
 * Jalankan: php artisan db:seed --class=ScrapbookTemplateSeeder
 *
 * Idempotent: template dicocokkan lewat slug, paket lewat nama paket. Template yang sudah ada di-update,
 * bukan diduplikasi, dan kategorinya tidak dipindahkan. Seluruh proses dalam satu transaksi.
 * Memakai query builder + json_encode agar tidak bergantung pada $casts model.
 *
 * Nama field di form_schema HARUS sama dengan yang dibaca view (component_configs.custom_fields).
 *
 * FOTO TIAP HALAMAN BERBEDA (satu field per halaman), semuanya input FILE (type 'file'), bukan teks:
 *   Lembar 0 Musik     -> music_photo      (1 foto, tengah CD)
 *   Lembar 1 Sampul    -> cover_photos     (3 foto)
 *   Lembar 2 Kalender  -> calendar_photos  (2 foto)
 *   Lembar 3 Kolase    -> collage_photos   (maks. 6 foto, + photo_captions)
 *   Lembar 4 Teka-teki -> crossword_photos (1 foto per kata, urut sesuai teka-teki)
 *   Lembar 5 Surat     -> letter_photo     (1 foto)
 * Bila sebuah field foto dikosongkan, view memakai foto dari halaman lain / galeri umum, jadi kado lama tetap jalan.
 *
 * FORMAT FIELD FILE: mengikuti skema template lain di databasemu: 'type' => 'file', 'max' => ukuran maks. dalam KB (2048).
 * Untuk field yang boleh banyak foto ditambah 'multiple' => true dan 'max_files' => jumlah foto maksimal.
 * Bila form builder belum mendukung 'multiple', field itu hanya menerima satu file; beri tahu saya agar diganti
 * menjadi slot terpisah (mis. collage_photo_1 ... collage_photo_6).
 */
class ScrapbookTemplateSeeder extends Seeder
{
    private const SLUG = 'scrapbook';
    private const PACKAGE = 'Paket Scrapbook Kenangan';

    public function run(): void
    {
        DB::transaction(function () {
            $now = now();

            // 1) Kategori (pakai yang sudah ada; buat bila belum)
            $category = DB::table('categories')->where('slug', 'anniversary')->first();
            $categoryId = $category?->id ?? DB::table('categories')->insertGetId([
                'name'        => 'Anniversary',
                'slug'        => 'anniversary',
                'description' => 'Template kado untuk merayakan hari jadi dan kenangan bersama.',
                'icon'        => null,
                'is_active'   => 1,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);

            // 2) Skema form -> disimpan ke component_configs.custom_fields oleh GiftBuilderController
            $formSchema = $this->formSchema();

            $features = [
                'Tampilan buku tulis kolase: kertas bergaris, polaroid, selotip, dan stiker',
                'Loading screen dan halaman lagu di awal (pemutar Spotify)',
                'Foto yang berbeda untuk setiap halaman: sampul, kalender, kolase, teka-teki, dan surat',
                'Kalender dengan tanggal spesial yang dilingkari spidol dan hitungan hari bersama',
                'Teka-teki kotak kata: jawaban benar langsung ditempel sebagai foto atau catatan',
                'Surat yang diketik pelan-pelan di kertas bergaris',
                'Kupon gosok dan tiket klaim yang bisa disimpan atau dikirim lewat WhatsApp',
            ];

            // 3) Template (update bila slug sudah ada)
            $payload = [
                'category_id'   => $categoryId,
                'title'         => 'Scrapbook Kenangan',
                'description'   => 'Buku kenangan bergaya notebook collage: sampul, kalender, kolase foto, teka-teki yang ditempel jadi foto, surat, dan kupon gosok. Setiap halaman punya foto sendiri.',
                'features'      => json_encode($features, JSON_UNESCAPED_UNICODE),
                'form_schema'   => json_encode($formSchema, JSON_UNESCAPED_UNICODE),
                'preview_image' => 'images/templates/scrapbook.jpg',
                'demo_url'      => '/gift/demo/' . self::SLUG,
                'is_active'     => 1,
                'updated_at'    => $now,
            ];

            $existing = DB::table('templates')->where('slug', self::SLUG)->first();

            if ($existing) {
                $payload['category_id'] = $existing->category_id; // jangan pindahkan kategori template yang sudah ada
                DB::table('templates')->where('id', $existing->id)->update($payload);
                $templateId = $existing->id;
            } else {
                $templateId = DB::table('templates')->insertGetId($payload + ['slug' => self::SLUG, 'created_at' => $now]);
            }

            // 4) Paket (harga di bawah hanya contoh awal; sesuaikan di halaman Paket & Harga)
            $limits = json_encode(
                ['max_photos' => 21, 'crossword_words' => 8, 'vouchers' => 6],
                JSON_UNESCAPED_UNICODE
            );

            $pkg = DB::table('template_packages')
                ->where('template_id', $templateId)
                ->where('name', self::PACKAGE)
                ->first();

            if ($pkg) {
                // Harga & durasi dibiarkan; hanya batas fitur yang diperbarui
                DB::table('template_packages')->where('id', $pkg->id)->update([
                    'features_limit' => $limits,
                    'updated_at'     => $now,
                ]);
            } else {
                DB::table('template_packages')->insert([
                    'template_id'    => $templateId,
                    'name'           => self::PACKAGE,
                    'price'          => 49000,
                    'duration_days'  => 30,
                    'features_limit' => $limits,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
            }

            $this->command?->info('Template "' . self::SLUG . '" berhasil di-seed (ID ' . $templateId . ').');
        });
    }

    /**
     * Field unggah foto: selalu input FILE (bukan teks). $count > 1 berarti boleh banyak foto.
     * 'max' = ukuran maksimal per file (KB), 'max_files' = jumlah file maksimal.
     */
    private function photoField(string $field, string $label, int $count, string $help): array
    {
        $f = [
            'field'    => $field,
            'label'    => $label,
            'type'     => 'file',
            'required' => false,
            'accept'   => 'image/*',
            'max'      => 2048,
            'help'     => $help,
        ];

        if ($count > 1) {
            $f['multiple']  = true;
            $f['max_files'] = $count;
        }

        return $f;
    }

    /** Isian pembuat kado, diurutkan sesuai urutan lembar di template. */
    private function formSchema(): array
    {
        return [
            // ---- Umum ----
            ['field' => 'special_date', 'label' => 'Tanggal Spesial', 'type' => 'date', 'required' => true,
                'help' => 'Tanggal ini dilingkari di kalender (Lembar 2), dan dipakai untuk hitungan hari/jam/menit bersama.'],
            ['field' => 'date_label', 'label' => 'Keterangan Tanggal', 'type' => 'text', 'required' => false, 'max' => 80,
                'placeholder' => 'Contoh: Sejak hari jadian kita'],

            // ---- Lembar 0: Lagu ----
            ['field' => 'song_url', 'label' => 'Lagu Kita (Tautan Spotify)', 'type' => 'url', 'required' => false, 'max' => 300,
                'placeholder' => 'https://open.spotify.com/track/...',
                'help' => 'Tautan track, album, atau playlist Spotify. Kosongkan untuk memakai lagu bawaan. Penerima yang belum login Spotify hanya mendengar cuplikan 30 detik.'],
            ['field' => 'song_title', 'label' => 'Judul Lagu', 'type' => 'text', 'required' => false, 'max' => 60],
            ['field' => 'song_artist', 'label' => 'Penyanyi', 'type' => 'text', 'required' => false, 'max' => 60],
            ['field' => 'song_note', 'label' => 'Catatan tentang Lagu Ini', 'type' => 'text', 'required' => false, 'max' => 160,
                'placeholder' => 'Setiap kali lagu ini diputar, aku selalu ingat kamu.'],
            $this->photoField('music_photo', 'Foto Lembar 0: Tengah CD (1 foto)', 1,
                'Foto kecil yang berputar di tengah CD pada halaman lagu.'),

            // ---- Lembar 1: Sampul ----
            $this->photoField('cover_photos', 'Foto Lembar 1: Sampul (3 foto)', 3,
                'Urutan: (1) polaroid besar di tengah, (2) polaroid kecil kanan bawah, (3) foto berbentuk hati di kiri bawah.'),

            // ---- Lembar 2: Kalender ----
            $this->photoField('calendar_photos', 'Foto Lembar 2: Kalender (2 foto)', 2,
                'Dua polaroid kecil di samping kalender.'),

            // ---- Lembar 3: Kolase ----
            $this->photoField('collage_photos', 'Foto Lembar 3: Kolase (maks. 6 foto)', 6,
                'Foto-foto favorit kalian. Bentuknya berganti otomatis: hati, polaroid, awan, dan bulat.'),
            ['field' => 'photo_captions', 'label' => 'Catatan Tiap Foto Kolase (urut sesuai foto)', 'type' => 'repeater', 'required' => false, 'max' => 8,
                'placeholder' => 'Contoh: Hari pertama kita jalan bareng',
                'help' => 'Dibaca saat penerima mengetuk foto kolase.'],
            ['field' => 'photo_caption', 'label' => 'Catatan Cadangan (bila catatan foto kosong)', 'type' => 'text', 'required' => false, 'max' => 120],

            // ---- Lembar 4: Teka-teki ----
            ['field' => 'crossword', 'label' => 'Teka-teki Kata (maks. 8 kata)', 'type' => 'repeater', 'required' => false, 'max' => 8,
                'placeholder' => 'Contoh: Bulan spesial kita? | OKTOBER',
                'help' => 'Format: Petunjuk | JAWABAN. Jawaban hanya huruf/angka tanpa spasi. Kosongkan semuanya bila tidak ingin ada teka-teki.'],
            ['field' => 'crossword_rewards', 'label' => 'Catatan yang Ditempel Saat Kata Benar (urut sesuai teka-teki)', 'type' => 'repeater', 'required' => false, 'max' => 8,
                'placeholder' => 'Contoh: Bulan di mana segalanya bermula dengan manis!'],
            $this->photoField('crossword_photos', 'Foto Lembar 4: Hadiah Tiap Kata (urut sesuai teka-teki)', 8,
                'Foto ke-1 ditempel saat kata ke-1 dijawab benar, dan seterusnya. Kata tanpa foto hanya menempelkan catatan.'),

            // ---- Lembar 5: Surat ----
            ['field' => 'main_letter', 'label' => 'Isi Surat', 'type' => 'textarea', 'required' => false, 'max' => 1500,
                'help' => 'Diketik pelan-pelan di Lembar 5. Bila pesan utama kado sudah diisi di tempat lain, pesan itu yang dipakai.'],
            $this->photoField('letter_photo', 'Foto Lembar 5: Surat (1 foto)', 1,
                'Polaroid kecil di pojok kanan atas kertas surat.'),

            // ---- Lembar 6: Kupon ----
            ['field' => 'vouchers', 'label' => 'Kupon Kejutan (maks. 6)', 'type' => 'repeater', 'required' => true, 'min' => 1, 'max' => 6,
                'placeholder' => 'Contoh: Voucher Traktiran Kopi | Bebas pilih tempat ngopi favorit!',
                'help' => 'Format: Judul | Deskripsi. Penerima menggosok satu kupon, lalu kupon itu dikirim lewat tiket di Lembar 7.'],
        ];
    }
}