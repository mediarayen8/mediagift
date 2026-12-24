<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Seeder template "Birthday Love" (slug: birthday-love), kado ulang tahun untuk pacar.
 *
 *   php artisan db:seed --class=BirthdayLoveTemplateSeeder
 *
 *  1. Selalu: pastikan kategori, template (description, features, form_schema) dan paket ada.
 *  2. Hanya di environment local/testing: buat user demo + 3 kado contoh bertanda "[DEMO]".
 *
 * Aman dijalankan berulang. form_schema sinkron dengan custom_fields yang dibaca blade birthday-love (v6:
 * tema romantic soft, navigasi per halaman, musik khusus Spotify, perayaan meriah saat lilin padam dan di make a wish).
 * Catatan: slug kategori di bawah ('ulang-tahun') harus sama dengan kategori yang sudah ada di tabel categories,
 * kalau berbeda ubah konstanta CATEGORY_SLUG agar tidak terbentuk kategori ganda.
 */
class BirthdayLoveTemplateSeeder extends Seeder
{
    private const SLUG = 'birthday-love';
    private const CATEGORY_SLUG = 'ulang-tahun';
    private const DEMO = '[DEMO] ';

    public function run(): void
    {
        $categoryId = DB::table('categories')->where('slug', self::CATEGORY_SLUG)->value('id');
        if (! $categoryId) {
            $categoryId = DB::table('categories')->insertGetId([
                'name' => 'Ulang Tahun', 'slug' => self::CATEGORY_SLUG, 'is_active' => 1,
                'description' => 'Kado digital untuk merayakan ulang tahun orang tersayang.',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->command?->warn('Kategori "Ulang Tahun" belum ada, dibuat.');
        }

        $template = DB::table('templates')->where('slug', self::SLUG)->first();
        if (! $template) {
            DB::table('templates')->insert([
                'category_id' => $categoryId, 'title' => 'Birthday Love', 'slug' => self::SLUG,
                'preview_image' => 'images/templates/birthday-love.jpg', 'demo_url' => '/gift/demo/' . self::SLUG,
                'is_active' => 1, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $template = DB::table('templates')->where('slug', self::SLUG)->first();
            $this->command?->warn('Template "' . self::SLUG . '" belum ada, dibuat.');
        }

        // Paket hanya dibuat bila belum ada (paket yang sudah kamu atur harganya tidak ditimpa).
        if (! DB::table('template_packages')->where('template_id', $template->id)->exists()) {
            DB::table('template_packages')->insert([
                'template_id' => $template->id, 'name' => 'Paket Standard Birthday Love', 'price' => 25000, 'duration_days' => 7,
                'features_limit' => $this->json(['max_photos' => 8, 'include_letter' => true, 'include_music' => true]),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->command?->warn('Paket untuk template ini belum ada, dibuat.');
        }

        $schema = $this->formSchema();
        DB::table('templates')->where('id', $template->id)->update([
            'description' => 'Kejutan ulang tahun romantis untuk pacar yang dibuka halaman demi halaman (ketuk atau geser): loading manis, PIN rahasia, lagu pilihan lewat pemutar Spotify di halaman pertama, surat dalam amplop, foto dengan kata-kata romantis, tiup lilin yang berakhir pesta balon, kembang api, dan konfeti, make a wish yang meriah, lalu balas lewat WhatsApp.',
            'features' => $this->json([
                'Tema romantic soft dengan kelopak, hati, dan bokeh yang melayang pelan',
                'Navigasi per halaman: ketuk Lanjut, geser, atau panah keyboard (tanpa scroll panjang)',
                'Loading screen berbentuk hati yang terisi, dengan progres',
                'PIN rahasia (4 sampai 6 angka) dengan petunjuk dan bantuan lewat WhatsApp',
                'Hati bertaburan saat PIN benar',
                'Surat dalam amplop dengan efek mesin ketik',
                'Halaman musik di urutan pertama setelah PIN: pemutar Spotify resmi dalam bingkai manis, dengan pesan pribadi untuk lagunya; lagu bawaan dipakai bila link tidak diisi',
                'Foto dan teks romantis ala cerita, dengan keterangan per foto',
                'Tiup lilin: tiup ke mikrofon atau ketuk kue, lilin sesuai umur',
                'Perayaan meriah begitu semua lilin padam: balon, kembang api, meriam konfeti, dan ucapan ulang tahun',
                'Make a wish meriah: doa dari pengirim, permohonan rahasia penerima, bintang jatuh, balon, dan kembang api',
                'Balasan lewat WhatsApp, 4 tema warna',
            ]),
            'form_schema' => $this->json($schema),
            'updated_at' => now(),
        ]);
        $this->command?->info("Template #{$template->id} diperbarui (form_schema: " . count($schema) . ' field).');

        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('Bukan local/testing: contoh kado DILEWATI.');
            return;
        }

        $user = DB::table('users')->where('role', 'customer')->orderBy('id')->first() ?? DB::table('users')->orderBy('id')->first();
        if (! $user) {
            $uid = DB::table('users')->insertGetId([
                'name' => 'Demo Customer', 'email' => 'demo@example.com', 'role' => 'customer',
                'password' => Hash::make('password'), 'created_at' => now(), 'updated_at' => now(),
            ]);
            $user = DB::table('users')->where('id', $uid)->first();
            $this->command?->warn('Tabel users kosong, dibuat demo@example.com (password: password), hanya untuk local.');
        }

        // Judul contoh lama diganti nama (bukan dihapus) supaya tidak terbentuk kado ganda.
        DB::table('website_personalizations')->where('gift_title', self::DEMO . 'Ulang Tahun Tania (YouTube, tanpa PIN)')
            ->update(['gift_title' => self::DEMO . 'Ulang Tahun Tania (lagu bawaan, tanpa PIN)']);

        foreach ($this->samples() as $s) {
            $title = self::DEMO . $s['gift_title'];
            $existing = DB::table('website_personalizations')->where('gift_title', $title)->first();
            $websiteId = $existing->generated_website_id ?? null;
            $website = [
                'user_id' => $user->id, 'template_id' => $template->id, 'status' => 'published',
                'form_snapshot' => $this->json($this->snapshot($schema)), 'expired_at' => now()->addDays(30), 'updated_at' => now(),
            ];

            if ($websiteId && DB::table('generated_websites')->where('id', $websiteId)->exists()) {
                DB::table('generated_websites')->where('id', $websiteId)->update($website);
                $slug = DB::table('generated_websites')->where('id', $websiteId)->value('slug');
            } else {
                $slug = Str::slug($s['recipient']) . '-' . Str::lower(Str::random(6));
                $websiteId = DB::table('generated_websites')->insertGetId($website + ['uuid' => (string) Str::uuid(), 'slug' => $slug, 'created_at' => now()]);
            }

            $c = $s['custom_fields'];
            $row = [
                'generated_website_id' => $websiteId, 'sender_name' => $s['sender'], 'recipient_name' => $s['recipient'],
                'gift_title' => $title, 'message_content' => $s['letter'], 'media_gallery' => $this->json($s['gallery']),
                'component_configs' => $this->json([
                    'whatsapp_number' => $s['whatsapp'],
                    'sections' => ['music' => ['song_url' => ($c['song_url'] ?? '') ?: null]],
                    'custom_fields' => $c,
                ]),
                'updated_at' => now(),
            ];
            $existing
                ? DB::table('website_personalizations')->where('id', $existing->id)->update($row)
                : DB::table('website_personalizations')->insert($row + ['created_at' => now()]);

            $this->command?->info(($existing ? 'Diperbarui' : 'Dibuat') . ": {$title}  ->  slug: {$slug}");
        }
    }

    private function json($v): string
    {
        return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** Surat = message_content dan foto = media_gallery (field bawaan form), bukan dari custom_fields. */
    private function formSchema(): array
    {
        return [
            ['field' => 'nickname', 'label' => 'Panggilan Sayang (opsional)', 'type' => 'text', 'required' => false, 'max' => 40, 'placeholder' => 'Contoh: Kezia sayang', 'help' => 'Kosong = pakai nama penerima. Tampil sebagai tulisan skrip di halaman pembuka, ucapan ulang tahun, dan penutup.'],
            ['field' => 'age', 'label' => 'Umur yang Dirayakan (opsional)', 'type' => 'text', 'required' => false, 'max' => 2, 'placeholder' => 'Contoh: 25', 'help' => 'Dipakai untuk angka besar di halaman pembuka dan lilin angka di kue. Kosong = tiga lilin biasa.'],
            ['field' => 'secret_pin', 'label' => 'PIN Rahasia (4 sampai 6 angka)', 'type' => 'text', 'required' => true, 'max' => 6, 'placeholder' => 'Contoh: 1402', 'help' => 'Pilih angka yang hanya dia tahu, misalnya tanggal jadian. PIN hanya pintu rahasia yang seru, bukan pengaman data.'],
            ['field' => 'pin_hint', 'label' => 'Petunjuk PIN', 'type' => 'text', 'required' => false, 'max' => 120, 'placeholder' => 'Contoh: Tanggal jadian kita (hari dan bulan)', 'help' => 'Muncul setelah dua kali salah.'],
            ['field' => 'song_url', 'label' => 'Lagu Utama (tautan Spotify)', 'type' => 'url', 'required' => false, 'placeholder' => 'https://open.spotify.com/track/...', 'help' => 'Hanya Spotify: buka lagu di Spotify, pilih Bagikan, lalu Salin link lagu (bentuk open.spotify.com/track/...). Link pendek spotify.link tidak didukung. Penerima menekan tombol putar di pemutar Spotify. Kosong = lagu bawaan.'],
            ['field' => 'song_note', 'label' => 'Pesan untuk Lagu Ini (opsional)', 'type' => 'textarea', 'required' => false, 'max' => 200, 'placeholder' => 'Contoh: Lagu ini selalu mengingatkanku pada hari pertama kita bertemu.', 'help' => 'Tampil dengan tulisan tangan di bawah pemutar Spotify. Kosong = kalimat bawaan.'],
            ['field' => 'photo_captions', 'label' => 'Kata Romantis per Foto', 'type' => 'repeater', 'required' => false, 'max' => 8, 'placeholder' => 'Contoh: Hari pertama kita jalan bareng', 'help' => 'Urut sesuai foto. Yang kosong diisi kalimat bawaan. Tanpa foto, kalimat ini tampil sebagai kartu teks.'],
            ['field' => 'wish_text', 'label' => 'Doa dan Harapanmu untuk Dia', 'type' => 'textarea', 'required' => false, 'max' => 400, 'help' => 'Tampil di halaman Make a Wish.'],
            ['field' => 'final_message', 'label' => 'Pesan Penutup', 'type' => 'textarea', 'required' => false, 'max' => 500, 'help' => 'Tampil di layar terakhir.'],
            ['field' => 'theme_preset', 'label' => 'Tema Warna', 'type' => 'select', 'required' => false, 'default' => 'rose', 'options' => ['rose' => 'Rose Pink', 'lilac' => 'Lilac Ungu', 'peach' => 'Peach Hangat', 'ocean' => 'Biru Laut']],
            ['field' => 'theme_color', 'label' => 'Warna Kustom (opsional, menimpa tema)', 'type' => 'color', 'required' => false, 'help' => 'Warna yang terlalu pucat digelapkan otomatis supaya teks tombol tetap terbaca di latar soft.'],
        ];
    }

    private function snapshot(array $schema): array
    {
        return array_map(function ($f) {
            $multiple = in_array($f['type'], ['repeater', 'checkbox'], true);
            return [
                'field' => $f['field'], 'key' => 'custom_fields.' . $f['field'],
                'name' => 'custom_fields[' . $f['field'] . ']' . ($multiple ? '[]' : ''),
                'label' => $f['label'], 'type' => $f['type'], 'multiple' => $multiple, 'required' => $f['required'] ?? false,
                'placeholder' => $f['placeholder'] ?? null, 'help' => $f['help'] ?? null, 'default' => $f['default'] ?? null,
                'options' => $f['options'] ?? [], 'min' => $f['min'] ?? null, 'max' => $f['max'] ?? null,
            ];
        }, $schema);
    }

    private function samples(): array
    {
        $img = fn ($id) => "https://images.unsplash.com/{$id}?q=80&w=600&auto=format&fit=crop";
        return [
            [   // 1) Lengkap: PIN + petunjuk, lagu Spotify + pesan lagu, 3 foto dengan keterangan, umur
                'gift_title' => 'Ulang Tahun Dita (lengkap)', 'whatsapp' => '081234567890', 'recipient' => 'Dita', 'sender' => 'Rian',
                'letter' => "Selamat ulang tahun, sayang.\n\nTerima kasih sudah hadir dan membuat hari-hariku lebih berwarna. Hari ini aku cuma ingin kamu merasa dicintai, dirayakan, dan bahagia.\n\nAku sayang kamu, hari ini dan seterusnya.",
                'gallery' => [$img('photo-1518199266791-5375a83190b7'), $img('photo-1516589178581-6cd7833ae3b2'), $img('photo-1494790108377-be9c29b29330')],
                'custom_fields' => [
                    'nickname' => 'Dita sayang', 'age' => '25', 'secret_pin' => '0000', 'pin_hint' => 'Tanggal jadian kita (hari dan bulan, 4 angka)',
                    'song_url' => 'https://open.spotify.com/track/3NDO8TWdAqBPR0G34dhJ7l', 'song_note' => "Setiap kali lagu ini diputar, aku selalu teringat senyummu.",
                    'photo_captions' => ['Hari pertama kita jalan bareng', 'Senyummu favoritku', 'Semoga kita terus begini'],
                    'wish_text' => "Semoga semua doamu terkabul tahun ini.\nAku akan selalu ada di sisimu.", 'final_message' => "Terima kasih sudah membuka semuanya.\nAku sayang kamu 💖",
                    'theme_preset' => 'rose', 'theme_color' => '',
                ],
            ],
            [   // 2) Minimal: tanpa link lagu (memakai lagu Spotify bawaan), tanpa foto (jadi kartu teks), tanpa umur
                'gift_title' => 'Ulang Tahun Sari (minimal)', 'whatsapp' => '', 'recipient' => 'Sari', 'sender' => 'Bayu',
                'letter' => 'Selamat ulang tahun, Sari. Semoga hari ini penuh kebahagiaan.', 'gallery' => [],
                'custom_fields' => ['secret_pin' => '2024', 'theme_preset' => 'lilac'],
            ],
            [   // 3) Tanpa link lagu (lagu Spotify bawaan), warna kustom pucat (diuji: digelapkan otomatis agar kontras), tanpa PIN (langkah PIN dilewati)
                'gift_title' => 'Ulang Tahun Tania (lagu bawaan, tanpa PIN)', 'whatsapp' => '6285512345678', 'recipient' => 'Tania', 'sender' => 'Gilang',
                'letter' => "Tania,\n\nSelamat ulang tahun. Terima kasih sudah jadi tempat pulangku.",
                'gallery' => [$img('photo-1507003211169-0a1dd7228f2d')],
                'custom_fields' => [
                    'age' => '23', 'song_url' => '', 'song_note' => '',
                    'photo_captions' => ['Kamu selalu bikin aku tersenyum'], 'wish_text' => '', 'final_message' => '',
                    'theme_preset' => 'peach', 'theme_color' => '#ffd966',
                ],
            ],
        ];
    }
}