<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Template;
use App\Models\TemplatePackage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class KadoArcadeTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Kategori Serbaguna
        $catGeneral = Category::firstOrCreate(
            ['slug' => Str::slug('Serbaguna')],
            ['name' => 'Serbaguna', 'description' => 'Template kado untuk berbagai momen spesial.', 'is_active' => true]
        );

        // Template: Kado Arcade (4 mini game + roda hadiah + voucher)
        $tmplArcade = Template::updateOrCreate(
            ['slug' => 'kado-arcade'],
            [
                'category_id' => $catGeneral->id,
                'title' => 'Kado Arcade',
                'description' => 'Kado berbentuk pesta mini game: pecahkan balon, kartu gosok, cocokkan kartu, dan roda hadiah dengan voucher yang bisa diklaim lewat WhatsApp.',
                'preview_image' => 'images/templates/kado-arcade.jpg',
                'demo_url' => '/gift/demo/kado-arcade',
                'is_active' => true,
                'features' => [
                    '4 mini game berbeda yang seru & tidak membosankan',
                    'Pecahkan balon untuk membuka pesan rahasia',
                    'Kartu gosok & game cocokkan kartu memakai foto kenangan',
                    'Roda hadiah dengan voucher buatan pengirim',
                    'Musik menyala dari awal sampai akhir',
                    'Klaim hadiah instan langsung ke WhatsApp',
                    'Tampil mulus di HP maupun PC'
                ],
                // Konfigurasi form dinamis yang diatur admin untuk template ini
                'form_schema' => [
                    [
                        'field' => 'occasion',
                        'label' => 'Momen Kado',
                        'type' => 'select',
                        'required' => true,
                        'options' => [
                            'birthday' => 'Ulang Tahun',
                            'anniversary' => 'Anniversary',
                            'thanks' => 'Ucapan Terima Kasih',
                            'sorry' => 'Minta Maaf',
                            'congrats' => 'Selamat / Pencapaian'
                        ]
                    ],
                    [
                        'field' => 'balloon_messages',
                        'label' => 'Pesan di Dalam Balon (3-6 pesan)',
                        'type' => 'repeater',
                        'required' => true,
                        'min' => 3,
                        'max' => 6
                    ],
                    [
                        'field' => 'scratch_text',
                        'label' => 'Tulisan di Kartu Gosok (muncul di atas foto)',
                        'type' => 'text',
                        'required' => false,
                        'max' => 120
                    ],
                    [
                        'field' => 'wheel_prizes',
                        'label' => 'Hadiah Roda (3-8 hadiah, contoh: Traktir bakso)',
                        'type' => 'repeater',
                        'required' => true,
                        'min' => 3,
                        'max' => 8
                    ],
                    [
                        'field' => 'theme_color',
                        'label' => 'Warna Tema',
                        'type' => 'color',
                        'required' => false
                    ],
                    [
                        'field' => 'song_url',
                        'label' => 'Lagu (Tautan File mp3, bukan Spotify/YouTube)',
                        'type' => 'url',
                        'required' => false
                    ]
                ]
            ]
        );

        TemplatePackage::updateOrCreate(
            ['template_id' => $tmplArcade->id],
            [
                'name' => 'Paket Kado Arcade',
                'price' => 49000,
                'duration_days' => 30,
                'features_limit' => json_encode(['max_photos' => 6, 'games' => 4, 'prize_wheel' => true]),
            ]
        );
    }
}