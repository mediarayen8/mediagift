<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder template "Miles Apart" (LDR) — Cinematic Editorial Edition.
 *
 * - Aman dijalankan berulang kali (idempotent): data di-update, bukan digandakan.
 * - Memakai DB::table + json_encode sendiri, jadi kolom JSON tersimpan SEKALI
 *   di-encode (tidak double-encode seperti features_limit pada dump lama).
 * - Semua `field` di formSchema() sama persis dengan kunci custom_fields yang dibaca
 *   oleh view index.blade.php lewat $cf['<field>'].
 *
 * Jalankan:
 *   php artisan db:seed --class=MilesApartTemplateSeeder
 */
class MilesApartTemplateSeeder extends Seeder
{
    /** Samakan dengan nama folder/view template di aplikasi Anda. */
    private const SLUG = 'miles-apart';

    public function run(): void
    {
        // 1. Kategori
        $this->upsert('categories', ['slug' => 'ldr-couple'], [
            'name'        => 'LDR & Relationship',
            'description' => 'Template khusus pasangan jarak jauh.',
            'is_active'   => 1,
        ]);
        $categoryId = DB::table('categories')->where('slug', 'ldr-couple')->value('id');

        // 2. Template
        $this->upsert('templates', ['slug' => self::SLUG], [
            'category_id'   => $categoryId,
            'title'         => 'Miles Apart',
            'description'   => 'Kado interaktif bertema penerbangan malam untuk pasangan LDR: lagu pembuka, tiket boarding pass, dua jam dua langit, jarak dan peta berfoto, hitung mundur pertemuan, album kenangan, perjalanan kita, game jalan menuju kamu, game pasangkan foto, pesan suara, surat cinta, dan kejutan saat mendarat.',
            'features'      => $this->json($this->features()),
            'form_schema'   => $this->json($this->formSchema()),
            'preview_image' => 'images/templates/miles-apart.jpg',
            'demo_url'      => '/gift/demo/' . self::SLUG,
            'is_active'     => 1,
        ]);
        $templateId = DB::table('templates')->where('slug', self::SLUG)->value('id');

        // 3. Paket harga
        $this->upsert('template_packages', [
            'template_id' => $templateId,
            'name'        => 'Paket Premium Miles Apart',
        ], [
            'price'          => 35000,
            'duration_days'  => 30,
            'features_limit' => $this->json([
                'max_photos'    => 6,
                'music'         => true,
                'memory_game'   => true,
                'road_game'     => true,
                'voice_message' => true,
                'countdown'     => true,
                'timed_unlock'  => true,
            ]),
        ]);
    }

    /** Fitur yang tampil di halaman detail template. */
    private function features(): array
    {
        return [
            'Tampilan sinematik seperti jendela pesawat, penuh layar di HP dan PC',
            'Langit berubah halus mengikuti babak penerbangan: malam, fajar, jelajah, senja',
            'Lagu pilihan lewat Spotify dan tiket boarding pass yang di-check-in',
            'Jarak otomatis antar dua kota, peta berfoto, dan jam di kota pasangan',
            'Hitung mundur langsung menuju hari dan tempat pertemuan',
            'Album kenangan, perjalanan kita, bucket list, dan amplop "buka saat"',
            'Game pasangkan foto 3 baris ke bawah dan game "jalan menuju kamu" dengan foto bulat kalian berdua',
            'Pesan suara, surat cinta, dan tombol "Buka kejutan" saat mendarat',
        ];
    }

    /**
     * Skema form pengisian untuk customer.
     *
     * Setiap "field" disimpan ke website_personalizations.component_configs.custom_fields.<field>.
     *
     * Sudah ditangani form bawaan, jadi TIDAK diulang di sini:
     *   sender_name, recipient_name, gift_title, message_content (= isi surat),
     *   media_gallery (foto album, maks. 6), nomor WhatsApp.
     *
     * Tipe yang dipakai: text, date, textarea, file.
     * sender_photo / recipient_photo bertipe 'file' (upload). Bila form Anda menamai tipe upload
     * dengan kata lain (mis. 'image'), ganti nilai 'type' kedua field itu saja. View menerima
     * URL penuh, path storage, JSON, maupun array hasil upload.
     */
    private function formSchema(): array
    {
        return [
            // --- Kota & waktu ---
            ['field' => 'sender_city', 'label' => 'Kota Kamu', 'type' => 'text', 'required' => true, 'placeholder' => 'Contoh: Bandung'],
            ['field' => 'recipient_city', 'label' => 'Kota Pasangan', 'type' => 'text', 'required' => true, 'placeholder' => 'Contoh: Tokyo'],
            [
                'field' => 'sender_coords', 'label' => 'Koordinat Kotamu (opsional)', 'type' => 'text', 'required' => false,
                'placeholder' => '-6.92,107.61',
                'help' => 'Isi hanya jika jarak atau peta tidak muncul. Format: lat,lon',
            ],
            [
                'field' => 'recipient_coords', 'label' => 'Koordinat Kota Pasangan (opsional)', 'type' => 'text', 'required' => false,
                'placeholder' => '35.68,139.69',
                'help' => 'Isi hanya jika jarak atau peta tidak muncul. Format: lat,lon',
            ],
            [
                'field' => 'sender_timezone', 'label' => 'Zona Waktu Kotamu (opsional)', 'type' => 'text', 'required' => false,
                'placeholder' => 'Asia/Jakarta',
                'help' => 'Format IANA. Isi jika kotamu tidak dikenali otomatis, agar jam di dua kota tampil.',
            ],
            [
                'field' => 'recipient_timezone', 'label' => 'Zona Waktu Kota Pasangan (opsional)', 'type' => 'text', 'required' => false,
                'placeholder' => 'Asia/Tokyo',
                'help' => 'Format IANA. Isi jika kota pasangan tidak dikenali otomatis.',
            ],

            // --- Foto untuk peta & game jalan (avatar bulat) ---
            [
                'field' => 'sender_photo', 'label' => 'Foto Kamu (pin peta & foto bulat game jalan)', 'type' => 'file', 'accept' => 'image/*', 'required' => false,
                'help' => 'Dipakai di pin peta jarak dan avatar bulat di game Jalan Menuju Kamu. Kosongkan untuk memakai huruf awal namamu.',
            ],
            [
                'field' => 'recipient_photo', 'label' => 'Foto Pasangan (pin peta & foto bulat game jalan)', 'type' => 'file', 'accept' => 'image/*', 'required' => false,
                'help' => 'Dipakai di pin peta jarak dan avatar bulat di game Jalan Menuju Kamu. Kosongkan untuk memakai huruf awal namanya.',
            ],

            // --- Pertemuan & tiket ---
            ['field' => 'reunion_date', 'label' => 'Tanggal Rencana Bertemu (untuk Hitung Mundur)', 'type' => 'date', 'required' => true],
            [
                'field' => 'reunion_time', 'label' => 'Jam Bertemu (opsional)', 'type' => 'text', 'required' => false,
                'placeholder' => '19:30', 'help' => 'Format 24 jam. Kosong = 00:00.',
            ],
            [
                'field' => 'reunion_timezone', 'label' => 'Zona Waktu Pertemuan (opsional)', 'type' => 'text', 'required' => false,
                'placeholder' => 'Asia/Jakarta', 'help' => 'Kosong = Asia/Jakarta.',
            ],
            ['field' => 'reunion_place', 'label' => 'Tempat Bertemu (opsional)', 'type' => 'text', 'required' => false, 'placeholder' => 'Bandara Soekarno-Hatta'],
            ['field' => 'flight_no', 'label' => 'Nomor Penerbangan di Tiket (opsional)', 'type' => 'text', 'required' => false, 'placeholder' => 'LD 214'],
            ['field' => 'gate', 'label' => 'Gerbang di Tiket (opsional)', 'type' => 'text', 'required' => false, 'placeholder' => 'B7'],
            ['field' => 'ticket_note', 'label' => 'Catatan Kecil di Tiket (opsional)', 'type' => 'text', 'required' => false, 'placeholder' => 'Kursi 14A, sebelah jendela'],
            [
                'field' => 'road_voucher', 'label' => 'Judul Voucher / Kejutan Akhir Game Jalan (opsional)', 'type' => 'text', 'required' => false,
                'placeholder' => 'Voucher: 1× pelukan terlama, berlaku saat kita bertemu ♥',
                'help' => 'Muncul pada kartu kejutan setelah foto kalian bertemu di game Jalan Menuju Kamu.',
            ],
            [
                'field' => 'surprise_message', 'label' => 'Pesan Kejutan Saat Mendarat', 'type' => 'textarea', 'required' => false,
                'placeholder' => 'Pesan yang muncul setelah tombol "Buka kejutan" diklik...',
            ],

            // --- Lagu ---
            [
                'field' => 'song_url', 'label' => 'Link Lagu Spotify', 'type' => 'text', 'required' => false,
                'placeholder' => 'https://open.spotify.com/track/...',
                'help' => 'Hanya tautan open.spotify.com. Kosong = babak lagu dilewati.',
            ],
            ['field' => 'song_note', 'label' => 'Pesan Singkat untuk Lagu (opsional)', 'type' => 'text', 'required' => false, 'placeholder' => 'Lagu ini menemaniku setiap kali kangen kamu.'],

            // --- Kenangan (media_gallery) ---
            [
                'field' => 'photo_captions', 'label' => 'Keterangan Foto Galeri (satu per baris, urut sesuai media_gallery)', 'type' => 'textarea', 'required' => false,
                'placeholder' => "Hari kita berpisah di bandara\nVideo call sampai ketiduran",
                'help' => 'Foto dari media_gallery dipakai di Album Kenangan, Game Pasangkan Foto (3 baris), dan pop-up kotak checkpoint game jalan.',
            ],
            ['field' => 'together_since', 'label' => 'Tanggal Jadian (opsional)', 'type' => 'date', 'required' => false, 'help' => 'Dipakai untuk judul "… hari bersama".'],
            [
                'field' => 'milestones', 'label' => 'Perjalanan Kita (satu per baris: tanggal | cerita)', 'type' => 'textarea', 'required' => false,
                'placeholder' => "2024-02-14 | Pertama kali bertemu\n2024-06-01 | Resmi jadi kita",
                'help' => 'Format tanggal YYYY-MM-DD. Maksimal 6 baris. 3 baris pertama juga dipakai sebagai teks di checkpoint game jalan.',
            ],
            [
                'field' => 'bucket_list', 'label' => 'Bucket List Saat Bertemu (satu per baris)', 'type' => 'textarea', 'required' => false,
                'placeholder' => "Makan malam di tempat favoritmu\nNonton film berdua seharian",
                'help' => 'Maksimal 6 baris. Pilihan pasangan bisa dikirim lewat WhatsApp.',
            ],
            [
                'field' => 'open_when', 'label' => 'Amplop "Buka Saat…" (satu per baris: judul | isi pesan)', 'type' => 'textarea', 'required' => false,
                'placeholder' => "Buka saat kangen | Pejamkan mata, tarik napas. Sebentar lagi aku di sana.\nBuka saat sedih | Telepon aku, apa pun jamnya.",
                'help' => 'Maksimal 4 baris.',
            ],
            [
                'field' => 'daily_questions', 'label' => 'Pertanyaan Harian untuk Pasangan (satu pertanyaan per baris)', 'type' => 'textarea', 'required' => false,
                'placeholder' => "Apa hal kecil yang bikin kamu senyum hari ini?\nTempat pertama yang mau kita datangi saat ketemu?",
                'help' => 'Bila diisi, babak pertanyaan aktif. Jawaban dikirim lewat WhatsApp.',
            ],

            // --- Suara ---
            [
                'field' => 'voice_url', 'label' => 'Link Pesan Suara (MP3/audio)', 'type' => 'text', 'required' => false,
                'placeholder' => 'https://.../pesan-suara.mp3', 'help' => 'Kosongkan jika tidak ingin memakai pesan suara.',
            ],
            ['field' => 'voice_transcript', 'label' => 'Teks Isi Pesan Suara (opsional)', 'type' => 'textarea', 'required' => false, 'placeholder' => 'Tulis isi pesan suaramu di sini...'],

            // --- Pengaturan lanjutan ---
            [
                'field' => 'modules', 'label' => 'Modul Tambahan (opsional)', 'type' => 'text', 'required' => false,
                'placeholder' => 'ask, bucket, open, game, road',
                'help' => 'Pisahkan dengan koma. game butuh minimal 3 foto di media_gallery. road aktif otomatis bila foto kamu/pasangan diisi.',
            ],
            [
                'field' => 'stage_order', 'label' => 'Urutan Babak Kustom (opsional)', 'type' => 'text', 'required' => false,
                'placeholder' => 'music, boarding, clocks, route, album, letter',
                'help' => 'Pisahkan dengan koma. Babak "landing" selalu terakhir.',
            ],
            [
                'field' => 'bg_theme', 'label' => 'Tema Langit Tetap (opsional)', 'type' => 'text', 'required' => false,
                'placeholder' => 'awan / malam / senja',
                'help' => 'Kosongkan agar langit berubah otomatis mengikuti babak.',
            ],
            [
                'field' => 'unlock_at', 'label' => 'Kunci Sampai Waktu Tertentu (opsional)', 'type' => 'text', 'required' => false,
                'placeholder' => '2027-02-14 07:00',
                'help' => 'Sebelum waktu ini, penerima hanya melihat hitung mundur pembuka.',
            ],
            ['field' => 'unlock_timezone', 'label' => 'Zona Waktu Kunci (opsional)', 'type' => 'text', 'required' => false, 'placeholder' => 'Asia/Jakarta'],

            // --- Teks yang bisa diubah ---
            ['field' => 'copy_music_title', 'label' => 'Judul Babak Lagu (opsional)', 'type' => 'text', 'required' => false, 'placeholder' => 'Lagu pilihan di penerbangan ini'],
            ['field' => 'copy_boarding_title', 'label' => 'Judul Babak Tiket (opsional)', 'type' => 'text', 'required' => false, 'placeholder' => 'Check-in dulu, ya'],
            ['field' => 'copy_boarding_hint', 'label' => 'Petunjuk Tiket (opsional)', 'type' => 'text', 'required' => false, 'placeholder' => 'Ketuk tiketnya untuk check-in.'],
            ['field' => 'copy_landing_title', 'label' => 'Judul Babak Mendarat (opsional)', 'type' => 'text', 'required' => false, 'placeholder' => 'Sampai kita bertemu'],
            ['field' => 'copy_landing_button', 'label' => 'Teks Tombol Kejutan (opsional)', 'type' => 'text', 'required' => false, 'placeholder' => 'Buka kejutan'],
        ];
    }

    // -------------------------------------------------------------------
    // Helper
    // -------------------------------------------------------------------

    private function json(mixed $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** updateOrInsert yang mengisi created_at hanya saat INSERT. */
    private function upsert(string $table, array $where, array $values): void
    {
        $now    = now();
        $exists = DB::table($table)->where($where)->exists();

        DB::table($table)->updateOrInsert(
            $where,
            $values + ['updated_at' => $now] + ($exists ? [] : ['created_at' => $now])
        );
    }
}