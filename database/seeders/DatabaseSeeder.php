<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;
use App\Models\Template;
use App\Models\TemplatePackage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {


        // 3. Kategori LDR
        $catLdr = Category::firstOrCreate(
            ['slug' => Str::slug('LDR Couple')],
            ['name' => 'LDR & Relationship', 'description' => 'Template khusus pasangan jarak jauh.', 'is_active' => true]
        );

        // Template 3: LDR Heartconnect (Dilengkapi form schema counter tanggal jadian)
        $tmplLdr = Template::updateOrCreate(
            ['slug' => 'ldr-heartconnect'],
            [
                'category_id' => $catLdr->id,
                'title' => 'LDR Heartconnect',
                'description' => 'Bertema twilight senja, penghitung waktu jarak jauh (counter), dan surat rindu.',
                'preview_image' => 'images/templates/ldr.jpg',
                'demo_url' => '/gift/demo/ldr-heartconnect',
                'is_active' => true,
                'features' => [
                    'Desain estetis & mulus di semua perangkat HP',
                    'Pemutar musik piringan hitam (vinyl) interaktif',
                    'Surat rindu jarak jauh & galeri polaroid',
                    'Tombol balasan instan langsung ke WhatsApp',
                    'Fitur Spesial: Penghitung hari LDR (Time Counter) otomatis',
                ],
                'form_schema' => [
                    [
                        'field' => 'anniversary_date',
                        'label' => 'Tanggal Jadian / Mulai Hubungan (Untuk Counter)',
                        'type' => 'date',
                        'required' => true
                    ]
                ]
            ]
        );

        TemplatePackage::updateOrCreate(
            ['template_id' => $tmplLdr->id],
            [
                'name' => 'Paket Premium LDR',
                'price' => 35000,
                'duration_days' => 30,
                'features_limit' => json_encode(['max_photos' => 6, 'counter' => true]),
            ]
        );

// Contoh memperbarui template dengan slug tertentu
Template::where('slug', 'memory-journey-voucher')->update([
    'form_schema' => json_encode([
        [
            "field" => "crossword",
            "label" => "Teka-Teki Silang (TTS) Kenangan",
            "type" => "repeater",
            "required" => true,
            "min" => 2,
            "max" => 4,
            "help" => "Buat pertanyaan dan jawaban rahasia untuk pasanganmu."
        ],
        // Anda bisa menambahkan field lain di sini jika ada (misal: main_letter, special_date, dll)
    ], JSON_UNESCAPED_UNICODE)
]);
        $this->call([
        PaymentSettingSeeder::class,
    ]);
    $this->call([
        AdminUserSeeder::class,
    ]);

    $this->call([
        // Seeder lain jika ada...
        SecretAdmirerTemplateSeeder::class,
    ]);

    $this->call([
        // seeder lain yang sudah ada...
        BirthdaySurpriseSeeder::class,
    ]);
{
    $this->call([
        ScrapbookTemplateSeeder::class, // Seeder templatenya
    ]);
}

    $this->call([
        // seeder lain yang sudah ada...
        Milesaparttemplateseeder ::class,
    ]);

    $this->call([
        // seeder lain yang sudah ada...
        WillYouBeMineTemplateSeeder ::class,
    ]);

    $this->call([
        // seeder lain yang sudah ada...
        SeberapaKenalAkuTemplateSeeder ::class,
    ]);

    $this->call([
        // seeder lain yang sudah ada...
        YearRecapTemplateSeeder ::class,
    ]);

    $this->call([
        // seeder lain yang sudah ada...
        GachaCapsuleTemplateSeeder ::class,
    ]);

    $this->call([
        // seeder lain yang sudah ada...
        Birthdaygachatemplateseeder ::class,
    ]);

    $this->call([
        // seeder lain yang sudah ada...
        GraduationAchievementSeeder ::class,
    ]);

    $this->call([
        // seeder lain yang sudah ada...
        ApologySincerityTemplateSeeder ::class,
    ]);

    $this->call([
        // seeder lain yang sudah ada...
        BirthdayLoveTemplateSeeder ::class,
    ]);
    }
    
}
