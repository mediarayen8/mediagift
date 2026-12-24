<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder template "Super Birthday" (slug: birthday-levelup), template ulang tahun bertema kartun superhero.
 *
 * View : resources/views/templates/birthday-levelup/index.blade.php  (file: birthday-super-hero.blade.php)
 * Jalankan: php artisan db:seed --class=BirthdayLevelUpSeeder
 *
 * Idempotent: template dicocokkan lewat slug, paket lewat nama paket.
 * Template yang sudah ada di-update (bukan diduplikasi), dan kategorinya tidak dipindahkan.
 * Memakai query builder + json_encode agar tidak bergantung pada $casts model.
 * Seluruh proses dibungkus transaksi: bila ada yang gagal, tidak ada data setengah jadi.
 *
 * Nama field di form_schema HARUS sama dengan yang dibaca view (component_configs.custom_fields).
 * Field standar (sender_name, recipient_name, gift_title, message_content, media_gallery, whatsapp_number)
 * diambil dari form dasar builder, bukan dari form_schema ini.
 *
 * Catatan: tipe field "select" (dengan "options") dan "date" mengikuti konvensi umum form builder.
 * Bila builder Anda memakai nama tipe lain, sesuaikan di $formSchema.
 */
class BirthdayLevelUpSeeder extends Seeder
{
    private const SLUG = 'birthday-levelup';
    private const PACKAGE = 'Paket Level Up Ulang Tahun';

    public function run(): void
    {
        DB::transaction(function () {
            $now = now();

            // 1) Kategori (pakai yang sudah ada; buat bila belum)
            $category = DB::table('categories')->where('slug', 'ulang-tahun')->first();
            $categoryId = $category?->id ?? DB::table('categories')->insertGetId([
                'name'        => 'Ulang Tahun',
                'slug'        => 'ulang-tahun',
                'description' => 'Template kejutan ulang tahun meriah.',
                'icon'        => null,
                'is_active'   => 1,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);

            // 2) Skema form -> disimpan ke component_configs.custom_fields oleh GiftBuilderController
            $formSchema = [
                // Tampilan
                ['field' => 'theme', 'label' => 'Warna Tema', 'type' => 'select', 'required' => false, 'default' => 'hero',
                    'options' => [
                        'hero'   => 'Hero (biru dan merah)',
                        'night'  => 'Night (gelap dan kuning)',
                        'sunset' => 'Sunset (oranye)',
                    ],
                    'help' => 'Warna kartun superhero. Kosong = Hero.'],

                ['field' => 'tone', 'label' => 'Gaya Bahasa Maskot', 'type' => 'select', 'required' => false, 'default' => 'lucu',
                    'options' => ['lucu' => 'Lucu dan jail', 'tulus' => 'Tulus dan hangat'],
                    'help' => 'Menentukan gaya dialog maskot sepanjang permainan.'],

                ['field' => 'mascot_name', 'label' => 'Nama Maskot Pahlawan', 'type' => 'text', 'required' => false, 'max' => 20,
                    'placeholder' => 'Contoh: Bobo',
                    'help' => 'Kosongkan untuk memakai nama "Bobo".'],

                // Profil dan konten
                ['field' => 'age', 'label' => 'Umur yang Dirayakan', 'type' => 'number', 'required' => false,
                    'help' => 'Dipakai sebagai "LEVEL" di Kartu Pahlawan dan angka lilin. Kosongkan untuk teks "LEVEL UP!".'],

                ['field' => 'stats', 'label' => 'Stat Pahlawan (format Nama: angka 0-100)', 'type' => 'repeater', 'required' => false, 'max' => 5,
                    'placeholder' => 'Contoh: Kesabaran: 95',
                    'help' => 'Satu stat per baris, angka 0-100. Maksimal 5. Kosongkan untuk stat bawaan yang lucu.'],

                ['field' => 'reasons', 'label' => 'Kekuatan Super / Alasan Spesial (satu per baris)', 'type' => 'repeater', 'required' => false, 'max' => 8,
                    'placeholder' => 'Contoh: Tahan nonton drama 3 jam',
                    'help' => 'Tampil sebagai kartu "Kekuatan Super" yang dibuka satu per satu. Maksimal 8.'],

                ['field' => 'photo_captions', 'label' => 'Keterangan Panel Komik (satu per foto, urut sesuai foto)', 'type' => 'repeater', 'required' => false, 'max' => 8,
                    'placeholder' => 'Contoh: Misi tersulit: nunggu kamu dandan'],

                ['field' => 'wish_text', 'label' => 'Kalimat Harapan Singkat', 'type' => 'text', 'required' => false, 'max' => 160,
                    'placeholder' => 'Contoh: Semoga semua targetmu tercapai tahun ini.',
                    'help' => 'Tampil singkat di atas surat saat kapsul hadiah dibuka.'],

                // Tantangan Villain (quiz, opsional, maksimal 3 soal; tahap tampil hanya bila ada soal lengkap)
                ['field' => 'quiz1_question', 'label' => 'Quiz 1: Pertanyaan', 'type' => 'text', 'required' => false, 'max' => 120,
                    'placeholder' => 'Contoh: Makanan favoritku apa?',
                    'help' => 'Soal dihitung bila pertanyaan, jawaban benar, dan jawaban salah terisi. Kosongkan semua soal untuk melewati tahap quiz.'],
                ['field' => 'quiz1_correct', 'label' => 'Quiz 1: Jawaban Benar', 'type' => 'text', 'required' => false, 'max' => 60],
                ['field' => 'quiz1_wrong', 'label' => 'Quiz 1: Jawaban Salah (pisahkan dengan |, maksimal 2)', 'type' => 'text', 'required' => false, 'max' => 120,
                    'placeholder' => 'Contoh: Sushi|Pizza'],
                ['field' => 'quiz1_feedback', 'label' => 'Quiz 1: Komentar Saat Benar', 'type' => 'text', 'required' => false, 'max' => 120],

                ['field' => 'quiz2_question', 'label' => 'Quiz 2: Pertanyaan', 'type' => 'text', 'required' => false, 'max' => 120],
                ['field' => 'quiz2_correct', 'label' => 'Quiz 2: Jawaban Benar', 'type' => 'text', 'required' => false, 'max' => 60],
                ['field' => 'quiz2_wrong', 'label' => 'Quiz 2: Jawaban Salah (pisahkan dengan |, maksimal 2)', 'type' => 'text', 'required' => false, 'max' => 120],
                ['field' => 'quiz2_feedback', 'label' => 'Quiz 2: Komentar Saat Benar', 'type' => 'text', 'required' => false, 'max' => 120],

                ['field' => 'quiz3_question', 'label' => 'Quiz 3: Pertanyaan', 'type' => 'text', 'required' => false, 'max' => 120],
                ['field' => 'quiz3_correct', 'label' => 'Quiz 3: Jawaban Benar', 'type' => 'text', 'required' => false, 'max' => 60],
                ['field' => 'quiz3_wrong', 'label' => 'Quiz 3: Jawaban Salah (pisahkan dengan |, maksimal 2)', 'type' => 'text', 'required' => false, 'max' => 120],
                ['field' => 'quiz3_feedback', 'label' => 'Quiz 3: Komentar Saat Benar', 'type' => 'text', 'required' => false, 'max' => 120],

                // Voucher di kapsul hadiah (opsional; tampil bila judul voucher diisi)
                ['field' => 'voucher_title', 'label' => 'Voucher: Judul', 'type' => 'text', 'required' => false, 'max' => 60,
                    'placeholder' => 'Contoh: Voucher Traktir Makan',
                    'help' => 'Kosongkan bila tidak ingin menampilkan voucher.'],
                ['field' => 'voucher_value', 'label' => 'Voucher: Isi / Nilai', 'type' => 'text', 'required' => false, 'max' => 80,
                    'placeholder' => 'Contoh: 1x makan bebas pilih'],
                ['field' => 'voucher_note', 'label' => 'Voucher: Catatan', 'type' => 'text', 'required' => false, 'max' => 160,
                    'placeholder' => 'Contoh: Berlaku untuk 2 orang, tinggal bilang kapan.'],
                ['field' => 'voucher_code', 'label' => 'Voucher: Kode', 'type' => 'text', 'required' => false, 'max' => 30,
                    'placeholder' => 'Contoh: SUPER25'],
                ['field' => 'voucher_valid_until', 'label' => 'Voucher: Berlaku Sampai', 'type' => 'date', 'required' => false],

                // Lagu: YouTube (bawaan) atau Spotify
                ['field' => 'song_url', 'label' => 'Lagu (Tautan YouTube atau Spotify)', 'type' => 'url', 'required' => false, 'max' => 300,
                    'placeholder' => 'https://youtu.be/...',
                    'help' => 'Tautan YouTube atau Spotify. Kosongkan untuk memakai lagu bawaan.'],
                ['field' => 'song_note', 'label' => 'Catatan Lagu', 'type' => 'text', 'required' => false, 'max' => 120,
                    'placeholder' => 'Contoh: Lagu buat nemenin hari spesialmu.'],
            ];

            $features = [
                'Tema kartun superhero berwarna-warni dengan 3 pilihan warna, mulus di HP dan PC',
                'Maskot pahlawan berjubah yang bisa dinamai dan punya dialog lucu atau tulus',
                'Pahlawan terbang melintas setiap pindah tahap, lengkap dengan loading dan pemutar musik',
                'Kartu Pahlawan: level umur dan bar stat yang bisa dikustom',
                'Panel komik dari foto kenangan dengan keterangan per foto',
                'Kekuatan Super: alasan spesial yang dibuka satu per satu',
                'Tantangan Villain: quiz tentang kalian (opsional, sampai 3 soal)',
                'Game "Selamatkan Kota": terbang, kumpulkan bintang, hindari meteor, dapat rank',
                'Game "Hajar Penjahat": tap cepat dengan efek POW! sampai villain KO',
                'Tiup lilin angka umur (ketuk atau tiup lewat mikrofon) dengan konfeti',
                'Kapsul hadiah berisi harapan, voucher opsional, surat, dan kartu ucapan yang bisa disimpan',
                'Tombol balasan langsung ke WhatsApp',
            ];

            // 3) Template (update bila slug sudah ada)
            $payload = [
                'category_id'   => $categoryId,
                'title'         => 'Birthday Level Up: Super Hero',
                'description'   => 'Kejutan ulang tahun bertema kartun superhero: kartu pahlawan, panel komik, kekuatan super, quiz villain, game terbang dan hajar penjahat, tiup lilin, dan kapsul hadiah berisi surat.',
                'features'      => json_encode($features, JSON_UNESCAPED_UNICODE),
                'form_schema'   => json_encode($formSchema, JSON_UNESCAPED_UNICODE),
                'preview_image' => 'images/templates/birthday-levelup.jpg',
                'demo_url'      => '/gift/demo/' . self::SLUG,
                'is_active'     => 1,
                'updated_at'    => $now,
            ];

            $existing = DB::table('templates')->where('slug', self::SLUG)->first();

            if ($existing) {
                // Jangan pindahkan kategori template yang sudah ada
                $payload['category_id'] = $existing->category_id;
                DB::table('templates')->where('id', $existing->id)->update($payload);
                $templateId = $existing->id;
            } else {
                $templateId = DB::table('templates')->insertGetId(
                    $payload + ['slug' => self::SLUG, 'created_at' => $now]
                );
            }

            // 4) Paket
            $limits = json_encode(
                ['max_photos' => 8, 'achievements' => 8, 'stats' => 5, 'quiz' => 3],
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
                    'price'          => 35000,
                    'duration_days'  => 30,
                    'features_limit' => $limits,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
            }

            $this->command?->info('Template "' . self::SLUG . '" berhasil di-seed (ID ' . $templateId . ').');
        });
    }
}