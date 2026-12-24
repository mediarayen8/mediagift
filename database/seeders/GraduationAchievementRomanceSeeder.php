<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder template "Graduation Achievement — Versi Romantis (Wanita)"
 * (tema game / achievement unlocked, nuansa malam berbintang rose-gold: satu layar tanpa scroll).
 *
 * View    : resources/views/templates/graduation-achievement-romance/index.blade.php
 * Jalankan: php artisan db:seed --class=GraduationAchievementRomanceSeeder
 *
 * Alur slide di view: Intro > Lagu > Foto > Pencapaian > Boss Fight > Sertifikat >
 * Bintang Jatuh (ucapan) > Finale (lempar toga) > Kapsul Waktu
 * (slide Foto tampil jika ada foto, slide Bintang Jatuh jika ada ucapan).
 * Slide Lagu memakai pemutar Spotify resmi: link Spotify dari customer, atau lagu
 * bawaan template bila kolom song_url dikosongkan / bukan link Spotify.
 *
 * Aman dijalankan berulang (idempotent): data dicocokkan lewat slug / nama paket.
 * Memakai query builder + json_encode agar tidak bergantung pada $casts model.
 */
class GraduationAchievementRomanceSeeder extends Seeder
{
    private const SLUG = 'graduation-achievement-romance';

    public function run(): void
    {
        $now = now();

        // 1) Kategori
        $category = DB::table('categories')->where('slug', 'wisuda')->first();
        $categoryId = $category?->id ?? DB::table('categories')->insertGetId([
            'name'        => 'Wisuda',
            'slug'        => 'wisuda',
            'description' => 'Kado perayaan kelulusan dan wisuda.',
            'icon'        => null,
            'is_active'   => 1,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);

        // 2) Skema form (dibaca GiftBuilderController -> component_configs.custom_fields)
        //    Urutan field mengikuti alur kado. Foto kenangan (photos[]) ditangani
        //    GiftBuilderController -> media_gallery, jadi tidak perlu didaftarkan di sini.
        $formSchema = [
            // --- Data wisuda (layar awal & sertifikat) ---
            [
                'field' => 'university', 'label' => 'Nama Universitas / Kampus',
                'type' => 'text', 'required' => false, 'max' => 100,
                'placeholder' => 'Contoh: Universitas Indonesia',
            ],
            [
                'field' => 'degree', 'label' => 'Gelar yang Diraih',
                'type' => 'text', 'required' => false, 'max' => 100,
                'placeholder' => 'Contoh: Sarjana Psikologi (S.Psi.)',
            ],
            [
                'field' => 'honor', 'label' => 'Predikat / Julukan Spesial',
                'type' => 'text', 'required' => false, 'max' => 60,
                'placeholder' => 'Contoh: Cumlaude, Pejuang Skripsi & Pemenang Hatiku',
            ],
            [
                'field' => 'grad_date', 'label' => 'Tanggal Wisuda',
                'type' => 'date', 'required' => false,
            ],
            [
                'field' => 'welcome_text', 'label' => 'Kalimat Pembuka Romantis',
                'type' => 'textarea', 'required' => false, 'max' => 300,
                'help' => 'Tampil di layar awal. Kosongkan untuk memakai kalimat bawaan yang romantis.',
            ],

            // --- Lagu (slide "Soundtrack Kita": piringan hitam + pemutar Spotify resmi) ---
            [
                'field' => 'song_url', 'label' => 'Lagu (Link Spotify)',
                'type' => 'url', 'required' => false,
                'placeholder' => 'https://open.spotify.com/track/...',
                'help' => 'Di Spotify: ketuk titik tiga > Bagikan > Salin link. Bisa link lagu, album, atau playlist. Kosongkan untuk memakai lagu bawaan. Lagu diputar lewat tombol ▶ di pemutar Spotify pada slide lagu.',
            ],
            [
                'field' => 'song_note', 'label' => 'Pesan Singkat tentang Lagu Ini',
                'type' => 'textarea', 'required' => false, 'max' => 160,
                'placeholder' => 'Contoh: Lagu yang selalu mengingatkanku pada ketegaran dan senyummu.',
            ],

            // --- Foto kenangan (slide layar penuh efek teleskop) ---
            [
                'field' => 'photo_captions', 'label' => 'Keterangan Foto Kenangan (satu per foto)',
                'type' => 'repeater', 'required' => false, 'max' => 6,
                'help' => 'Urutannya sama dengan urutan foto yang diunggah.',
            ],

            // --- Pencapaian (rasi bintang) ---
            [
                'field' => 'achievements', 'label' => 'Daftar Pencapaian',
                'type' => 'repeater', 'required' => true, 'min' => 3, 'max' => 10,
                'placeholder' => 'Judul 💗 | Deskripsi singkat',
                'help' => 'Format: "Judul 💗 | Deskripsi". Setiap pencapaian jadi satu bintang di rasi; emoji di akhir judul jadi ikon bintang. Pencapaian terakhir jadi bintang paling terang (+150G).',
            ],

            // --- Boss fight (sebelum sertifikat) ---
            [
                'field' => 'boss_name', 'label' => 'Nama Rintangan / Bos Terakhir',
                'type' => 'text', 'required' => false, 'max' => 50,
                'placeholder' => 'Contoh: Revisi & Begadang Panjang',
                'help' => 'Rintangan yang ditaklukkan penerima sebelum sertifikat terbuka. Kosongkan untuk memakai "Revisi & Begadang Panjang".',
            ],

            // --- Ucapan & penutup ---
            [
                'field' => 'wishes', 'label' => 'Ucapan dari Orang Terdekat',
                'type' => 'repeater', 'required' => false, 'max' => 8,
                'placeholder' => 'Nama | Ucapan',
                'help' => 'Format: "Mama | Selamat ya Nak, Mama bangga banget." Maksimal 8 ucapan. Setiap ucapan dibuka penerima dengan menangkap satu bintang jatuh.',
            ],
            [
                'field' => 'finale_message', 'label' => 'Pesan Penutup Romantis',
                'type' => 'textarea', 'required' => false, 'max' => 500,
                'placeholder' => 'Contoh: Babak baru menantimu dengan penuh cinta. Aku akan selalu jadi rumah tempatmu pulang.',
            ],
            [
                'field' => 'theme_color', 'label' => 'Warna Tema',
                'type' => 'color', 'required' => false, 'default' => '#F472B6',
                'help' => 'Menjadi warna cahaya nebula rose-gold di langit malam.',
            ],
        ];

        $features = [
            'Nuansa malam romantis rose-gold: pencapaian jadi bintang yang dinyalakan satu per satu hingga membentuk rasi',
            'Satu layar penuh tanpa scroll, dengan loading screen sinematik di awal',
            'Slide lagu dengan piringan hitam dan pemutar Spotify resmi (lagu bawaan jika link dikosongkan)',
            'Foto kenangan layar penuh dengan efek teleskop dan keterangan tulisan tangan',
            'Sertifikat kelulusan romantis personal siap di-screenshot',
            'Tantangan interaktif menaklukkan rintangan skripsi sebelum sertifikat terbuka',
            'Ucapan manis dari orang terdekat dibuka dengan menangkap bintang jatuh',
            'Lempar topi toga bersama konfeti bernuansa rose-gold di penutup',
            'Kapsul Waktu: surat untuk diri sendiri di masa depan yang bisa disimpan atau dikirim lewat WhatsApp',
            'Balasan langsung ke WhatsApp di akhir cerita',
        ];

        // 3) Template (cocokkan dengan slug)
        $payload = [
            'category_id'   => $categoryId,
            'title'         => 'Graduation Achievement — Romantis (Wanita)',
            'description'   => 'Perjalanan kuliah sang wisudawati dirangkum dengan hangat di bawah langit malam rose-gold: putar lagu lewat Spotify, nyalakan bintang pencapaian, taklukkan rintangan terakhir, tangkap bintang jatuh berisi doa, lalu tulis kapsul waktu.',
            'features'      => json_encode($features, JSON_UNESCAPED_UNICODE),
            'form_schema'   => json_encode($formSchema, JSON_UNESCAPED_UNICODE),
            'preview_image' => 'images/templates/graduation-romance.jpg',
            'demo_url'      => '/gift/demo/' . self::SLUG,
            'is_active'     => 1,
            'updated_at'    => $now,
        ];

        $existing = DB::table('templates')->where('slug', self::SLUG)->first();

        if ($existing) {
            DB::table('templates')->where('id', $existing->id)->update($payload);
            $templateId = $existing->id;
        } else {
            $templateId = DB::table('templates')->insertGetId(
                $payload + ['slug' => self::SLUG, 'created_at' => $now]
            );
        }

        // 4) Paket harga
        $package = [
            'price'          => 40000,
            'duration_days'  => 30,
            'features_limit' => json_encode(
                ['max_photos' => 6, 'achievements' => true, 'certificate' => true, 'music' => true],
                JSON_UNESCAPED_UNICODE
            ),
            'updated_at'     => $now,
        ];

        $pkg = DB::table('template_packages')
            ->where('template_id', $templateId)
            ->where('name', 'Paket Wisuda Romantis')
            ->first();

        if ($pkg) {
            DB::table('template_packages')->where('id', $pkg->id)->update($package);
        } else {
            DB::table('template_packages')->insert($package + [
                'template_id' => $templateId,
                'name'        => 'Paket Wisuda Romantis',
                'created_at'  => $now,
            ]);
        }

        $this->command?->info('Template "' . self::SLUG . '" berhasil di-seed (ID ' . $templateId . ').');
    }
}