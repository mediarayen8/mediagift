<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Template "Film Tentang Kita" (slug: secret-admirer).
 * Memperbarui baris templates id 4 (slug sama) dan paketnya; aman dijalankan berulang.
 *
 * Jalankan: php artisan db:seed --class=SecretAdmirerTemplateSeeder
 *
 * Foto per halaman: recap_photos, collage_photos, film_photos, subtitle_photos (field 'file' multiple) + reveal_photo.
 * Bila salah satu kosong, view memakai galeri umum website_personalizations.media_gallery sebagai cadangan.
 */
class SecretAdmirerTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $json = fn ($v) => json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $categoryId = DB::table('categories')->where('slug', 'pengakuan-cinta')->value('id')
            ?: DB::table('categories')->insertGetId([
                'name' => 'Pengakuan Cinta', 'slug' => 'pengakuan-cinta',
                'description' => 'Template pengakuan perasaan secara manis dan misterius.',
                'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);

        $features = [
            'Desain bergaya bioskop: tiket, poster, dan kredit film',
            'Pilih genre (romantis, komedi, drama, petualangan) yang mengubah tema halaman',
            'Soundtrack Spotify, trailer petunjuk, dan hitung mundur 3-2-1',
            'Recap foto per bulan, kolase polaroid, dan rol film',
            'Surat pengakuan di adegan pasca-kredit dan pertanyaan puncak interaktif',
            'Tombol balasan instan ke WhatsApp',
            'Fitur Spesial: kunci waktu, halaman tersegel sampai hari yang dipilih',
        ];

        $formSchema = [
            ['field' => 'nickname', 'label' => 'Nama Panggilan untuk Penerima', 'type' => 'text', 'required' => true, 'max' => 50],
            ['field' => 'clues', 'label' => 'Adegan Trailer (Petunjuk Tentang Kamu)', 'type' => 'repeater', 'required' => true, 'min' => 2, 'max' => 5,
                'placeholder' => 'Contoh: Kita pernah duduk sebelahan di kelas', 'help' => 'Isi 2-5 kalimat pendek, dari yang samar sampai yang jelas. Tiap kalimat jadi satu adegan.'],
            ['field' => 'confession', 'label' => 'Surat Pengakuan (Adegan Pasca-Kredit)', 'type' => 'textarea', 'required' => true, 'max' => 3000],
            ['field' => 'proposal_question', 'label' => 'Pertanyaan Puncak', 'type' => 'text', 'required' => false, 'max' => 100,
                'placeholder' => 'Maukah kamu jadi bagian dari cerita berikutnya?', 'help' => 'Kosongkan untuk memakai kalimat bawaan.'],
            ['field' => 'reveal_photo', 'label' => 'Foto Pengirim (tampil di kredit film)', 'type' => 'file', 'required' => false, 'max' => 2048],
            ['field' => 'recap_photos', 'label' => 'Foto Halaman Recap Bulanan', 'type' => 'file', 'multiple' => true, 'required' => false, 'max' => 2048, 'max_files' => 6,
                'help' => 'Satu foto per bulan, urut dari yang paling awal. Halaman dilewati bila kosong.'],
            ['field' => 'collage_photos', 'label' => 'Foto Halaman Kolase Polaroid', 'type' => 'file', 'multiple' => true, 'required' => false, 'max' => 2048, 'max_files' => 6,
                'help' => 'Foto yang akan ditumpuk seperti polaroid. Halaman dilewati bila kosong.'],
            ['field' => 'film_photos', 'label' => 'Foto Halaman Rol Film (Kenangan)', 'type' => 'file', 'multiple' => true, 'required' => false, 'max' => 2048, 'max_files' => 6,
                'help' => 'Foto yang tampil bergantian seperti rol film. Halaman dilewati bila kosong.'],
            ['field' => 'subtitle_photos', 'label' => 'Foto Halaman Subtitle (3 foto)', 'type' => 'file', 'multiple' => true, 'required' => false, 'max' => 2048, 'max_files' => 3,
                'help' => 'Satu foto untuk tiap kalimat subtitle.'],
            ['field' => 'recap_labels', 'label' => 'Judul Tiap Foto di Recap (opsional)', 'type' => 'repeater', 'required' => false, 'max' => 6,
                'placeholder' => 'Contoh: Januari', 'help' => 'Urut sesuai foto recap. Kosong = Bulan 1, Bulan 2, dst.'],
            ['field' => 'recap_captions', 'label' => 'Kalimat di Bawah Tiap Foto Recap (opsional)', 'type' => 'repeater', 'required' => false, 'max' => 6,
                'placeholder' => 'Contoh: Pertama kali kita jalan bareng'],
            ['field' => 'reply_mood', 'label' => 'Suasana Halaman', 'type' => 'select', 'required' => true,
                'options' => ['romantic' => 'Romantis', 'playful' => 'Ceria (tombol "Nggak" kabur)', 'calm' => 'Tenang']],
            ['field' => 'extras', 'label' => 'Efek Tambahan', 'type' => 'checkbox',
                'options' => ['confetti' => 'Confetti', 'hearts' => 'Hujan hati', 'fireworks' => 'Kembang api']],
            ['field' => 'theme_color', 'label' => 'Warna Tema', 'type' => 'color', 'default' => '#ff7aa2'],
            ['field' => 'song_url', 'label' => 'Link Lagu Spotify (opsional)', 'type' => 'url', 'required' => false,
                'help' => 'Hanya link open.spotify.com (lagu, album, atau playlist). Kosong = lagu bawaan.'],
            ['field' => 'reply_options', 'label' => 'Pilihan Balasan WhatsApp (opsional)', 'type' => 'repeater', 'required' => false, 'max' => 4,
                'placeholder' => 'Contoh: Aku juga suka kamu', 'help' => 'Maksimal 4. Kosong = pilihan bawaan sesuai suasana.'],
            ['field' => 'unlock_at', 'label' => 'Buka Pada Tanggal & Jam (opsional)', 'type' => 'datetime-local', 'required' => false,
                'help' => 'Sebelum waktu ini penerima hanya melihat tiket tersegel dan hitung mundur.'],
            ['field' => 'unlock_timezone', 'label' => 'Zona Waktu', 'type' => 'select', 'required' => false, 'default' => 'Asia/Jakarta',
                'options' => ['Asia/Jakarta' => 'WIB', 'Asia/Makassar' => 'WITA', 'Asia/Jayapura' => 'WIT']],
        ];

        $values = [
            'category_id'   => $categoryId,
            'title'         => 'Film Tentang Kita — Love Confession',
            'description'   => 'Pengakuan cinta bergaya film: tiket bioskop, trailer, recap foto per bulan, kredit, dan adegan pasca-kredit.',
            'features'      => $json($features),
            'form_schema'   => $json($formSchema),
            'preview_image' => 'images/templates/secret-admirer.jpg',
            'demo_url'      => '/gift/demo/secret-admirer',
            'is_active'     => 1,
            'updated_at'    => $now,
        ];

        $template = DB::table('templates')->where('slug', 'secret-admirer')->first();
        if ($template) {
            DB::table('templates')->where('id', $template->id)->update($values);
            $templateId = $template->id;
        } else {
            $templateId = DB::table('templates')->insertGetId($values + ['slug' => 'secret-admirer', 'created_at' => $now]);
        }

        $package = [
            'price'          => 30000.00,
            'duration_days'  => 14,
            'features_limit' => $json(['max_photos' => 22, 'clues' => true, 'recap' => true, 'spotify' => true]),
            'updated_at'     => $now,
        ];
        $existing = DB::table('template_packages')->where('template_id', $templateId)->first();
        if ($existing) {
            DB::table('template_packages')->where('id', $existing->id)->update($package + ['name' => 'Paket Secret Admirer']);
        } else {
            DB::table('template_packages')->insert($package + ['template_id' => $templateId, 'name' => 'Paket Secret Admirer', 'created_at' => $now]);
        }
    }
}