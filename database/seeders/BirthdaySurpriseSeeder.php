<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder template "Birthday Surprise Ultimate" (slug: birthday-surprise).
 *
 * View : resources/views/templates/birthday-surprise/index.blade.php
 * Jalankan: php artisan db:seed --class=BirthdaySurpriseSeeder
 *
 * Idempotent: template dicocokkan lewat slug, paket lewat nama paket.
 * Template yang sudah ada di-update (bukan diduplikasi), dan kategorinya tidak dipindahkan.
 * Memakai query builder + json_encode agar tidak bergantung pada $casts model.
 * Seluruh proses dibungkus transaksi: bila ada yang gagal, tidak ada data setengah jadi.
 *
 * Nama field di form_schema HARUS sama dengan yang dibaca view (component_configs.custom_fields).
 */
class BirthdaySurpriseSeeder extends Seeder
{
    private const SLUG = 'birthday-surprise';
    private const PACKAGE = 'Paket Ultimate Ulang Tahun';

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
            $wrongHelp = 'Isi 1 atau 2 jawaban salah, pisahkan dengan tanda | (contoh: Bali | Lombok). Lebih dari 2 jawaban akan diabaikan.';

            $formSchema = [
                // Tahap pembuka
                ['field' => 'age', 'label' => 'Umur yang Dirayakan', 'type' => 'number', 'required' => false,
                    'help' => 'Dipakai untuk lilin angka di kue dan judul ucapan (maksimal 3 digit).'],
                ['field' => 'welcome_text', 'label' => 'Kalimat Pembuka', 'type' => 'textarea', 'required' => false, 'max' => 300],
                ['field' => 'song_url', 'label' => 'Lagu (Tautan Spotify)', 'type' => 'url', 'required' => false, 'max' => 300,
                    'placeholder' => 'https://open.spotify.com/track/...',
                    'help' => 'Hanya tautan lagu Spotify (bentuk .../track/...). Kosongkan untuk memakai musik romantis bawaan. Penerima yang belum login Spotify hanya mendengar cuplikan 30 detik.'],

                // Kuis 1 (wajib), kuis 2 & 3 (opsional). Soal hanya tampil bila pertanyaan, jawaban benar, dan jawaban salah terisi.
                ['field' => 'quiz1_question', 'label' => 'Kuis 1: Pertanyaan untuk Penerima', 'type' => 'text', 'required' => true, 'max' => 200],
                ['field' => 'quiz1_correct', 'label' => 'Kuis 1: Jawaban Benar', 'type' => 'text', 'required' => true, 'max' => 120],
                ['field' => 'quiz1_wrong', 'label' => 'Kuis 1: Jawaban Salah', 'type' => 'text', 'required' => true, 'max' => 240, 'help' => $wrongHelp],
                ['field' => 'quiz1_feedback', 'label' => 'Kuis 1: Ucapan Saat Jawaban Benar', 'type' => 'text', 'required' => false, 'max' => 160],

                ['field' => 'quiz2_question', 'label' => 'Kuis 2: Pertanyaan untuk Penerima', 'type' => 'text', 'required' => false, 'max' => 200],
                ['field' => 'quiz2_correct', 'label' => 'Kuis 2: Jawaban Benar', 'type' => 'text', 'required' => false, 'max' => 120],
                ['field' => 'quiz2_wrong', 'label' => 'Kuis 2: Jawaban Salah', 'type' => 'text', 'required' => false, 'max' => 240, 'help' => $wrongHelp],
                ['field' => 'quiz2_feedback', 'label' => 'Kuis 2: Ucapan Saat Jawaban Benar', 'type' => 'text', 'required' => false, 'max' => 160],

                ['field' => 'quiz3_question', 'label' => 'Kuis 3: Pertanyaan untuk Penerima', 'type' => 'text', 'required' => false, 'max' => 200],
                ['field' => 'quiz3_correct', 'label' => 'Kuis 3: Jawaban Benar', 'type' => 'text', 'required' => false, 'max' => 120],
                ['field' => 'quiz3_wrong', 'label' => 'Kuis 3: Jawaban Salah', 'type' => 'text', 'required' => false, 'max' => 240, 'help' => $wrongHelp],
                ['field' => 'quiz3_feedback', 'label' => 'Kuis 3: Ucapan Saat Jawaban Benar', 'type' => 'text', 'required' => false, 'max' => 160],

                // Galeri (foto diunggah di bagian galeri; urutan keterangan mengikuti urutan foto)
                ['field' => 'photo_captions', 'label' => 'Keterangan Foto Kenangan (satu per foto, urut sesuai foto)', 'type' => 'repeater', 'required' => false, 'max' => 6,
                    'placeholder' => 'Contoh: Pertama kali kita jalan bareng'],

                // Puzzle foto: easy dan normal sama-sama 3x3, hard 4x4
                ['field' => 'game_level', 'label' => 'Tingkat Kesulitan Puzzle Foto', 'type' => 'select', 'required' => false,
                    'options' => ['easy' => 'Santai (puzzle 3×3)', 'normal' => 'Normal (puzzle 3×3)', 'hard' => 'Menantang (puzzle 4×4)']],

                // Grand finale: ucapan + hadiah voucher
                ['field' => 'finale_message', 'label' => 'Ucapan Ulang Tahun Penutup', 'type' => 'textarea', 'required' => false, 'max' => 600,
                    'help' => 'Tampil di layar akhir, tepat sebelum hadiah voucher dibuka, dan ikut tercetak di kartu ucapan yang bisa disimpan penerima.'],
                ['field' => 'voucher_title', 'label' => 'Hadiah: Nama Voucher', 'type' => 'text', 'required' => true, 'max' => 80,
                    'placeholder' => 'Contoh: Voucher Traktir Makan Malam'],
                ['field' => 'voucher_value', 'label' => 'Hadiah: Nilai / Bentuk Voucher', 'type' => 'text', 'required' => false, 'max' => 60,
                    'placeholder' => 'Contoh: Rp200.000 atau 1x Nonton Bareng'],
                ['field' => 'voucher_note', 'label' => 'Hadiah: Keterangan & Syarat', 'type' => 'textarea', 'required' => false, 'max' => 300,
                    'placeholder' => 'Contoh: Berlaku untuk 2 orang, tinggal bilang kapan.'],
                ['field' => 'voucher_code', 'label' => 'Hadiah: Kode Voucher (opsional)', 'type' => 'text', 'required' => false, 'max' => 30],
                ['field' => 'voucher_valid_until', 'label' => 'Hadiah: Berlaku Sampai (opsional)', 'type' => 'date', 'required' => false],

                // Kunci waktu (opsional)
                ['field' => 'unlock_at', 'label' => 'Kunci Kado Sampai (opsional)', 'type' => 'datetime-local', 'required' => false,
                    'placeholder' => '2026-12-25 07:00',
                    'help' => 'Kosongkan agar kado langsung bisa dibuka. Bila diisi, penerima hanya melihat hitung mundur sampai waktu itu; isi kado belum dikirim ke browser mereka.'],
                ['field' => 'unlock_timezone', 'label' => 'Zona Waktu Kunci Kado', 'type' => 'select', 'required' => false, 'default' => 'WIB',
                    'options' => ['WIB' => 'WIB (Jakarta)', 'WITA' => 'WITA (Makassar)', 'WIT' => 'WIT (Jayapura)']],

                // Tampilan
                ['field' => 'theme_color', 'label' => 'Warna Tema', 'type' => 'color', 'required' => false, 'default' => '#e06d75'],
            ];

            $features = [
                'Desain editorial sinematik, mulus di semua perangkat HP',
                'Layar loading dan pemutar musik piringan hitam (vinyl) interaktif, mendukung lagu Spotify',
                'Kuis interaktif 1–3 soal dengan pilihan jawaban acak',
                'Galeri polaroid kenangan dan surat dalam amplop dengan efek mengetik',
                'Puzzle geser dari fotomu sendiri (3×3 atau 4×4)',
                'Tiup lilin virtual dengan lilin angka umur, lewat mikrofon atau ketukan, plus efek layar gelap dramatis',
                'Grand finale: ucapan ulang tahun + hadiah voucher yang dibuka dari kado',
                'Kartu ucapan yang bisa disimpan atau dibagikan penerima',
                'Kunci kado sampai waktu tertentu dengan hitung mundur',
                'Tombol klaim hadiah langsung ke WhatsApp',
            ];

            // 3) Template (update bila slug sudah ada)
            $payload = [
                'category_id'   => $categoryId,
                'title'         => 'Birthday Surprise Ultimate',
                'description'   => '8 tahap interaktif lengkap: kuis, galeri polaroid, surat, puzzle foto, tiup lilin efek blackout, dan hadiah voucher di akhir. Bisa dikunci sampai hari-H.',
                'features'      => json_encode($features, JSON_UNESCAPED_UNICODE),
                'form_schema'   => json_encode($formSchema, JSON_UNESCAPED_UNICODE),
                'preview_image' => 'images/templates/birthday.jpg',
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
                ['max_photos' => 6, 'quiz' => true, 'voucher' => true],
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
                    'price'          => 45000,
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