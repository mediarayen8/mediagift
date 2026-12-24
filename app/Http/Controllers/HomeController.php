<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Template;
use Illuminate\Http\Request;
use App\Models\GeneratedWebsite;

class HomeController extends Controller
{
    public function index()
    {
        $categories = Category::where('is_active', true)->get();
        $templates = Template::with(['category', 'packages'])
            ->where('is_active', true)
            ->get();

        return view('home', compact('categories', 'templates'));
    }

    // Halaman Detail Produk & Pilihan Paket
    public function show($slug)
    {
        $template = Template::with(['category', 'packages'])->where('slug', $slug)->where('is_active', true)->firstOrFail();
        return view('customer.product-detail', compact('template'));
    }

    // Halaman Demo Hasil Jadi Produk

public function demo($slug)
{
    // 1. Ambil data template berdasarkan slug dari URL
    $template = Template::where('slug', $slug)->where('is_active', true)->firstOrFail();

    // 2. Buat objek tiruan (dummy) GeneratedWebsite beserta data 3 voucher
    $generatedWebsite = new GeneratedWebsite([
        'recipient_name' => 'Sayangku',
        'slug' => 'demo-kado',
        'status' => 'active',
        'content' => [
            'sender_name' => 'Riyan',
            'recipient_name' => 'Sayangku',
            'special_date' => '2024-01-01',
            'whatsapp_number' => '6281234567890',
            'music_url' => 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3',
            
            // Tambahan data 3 Pilihan Voucher Hadiah
            'vouchers' => [
                ['title' => 'Voucher Traktiran Makanan 🍜', 'desc' => 'Bebas pilih menu makan malam apa saja sepuasnya!'],
                ['title' => 'Voucher Pelukan Hangat 🤗', 'desc' => 'Berlaku kapanpun saat kamu butuh semangat ekstra.'],
                ['title' => 'Voucher Wishlist Spesial 🎁', 'desc' => 'Satu barang impian yang sedang kamu inginkan bakal dikabulkan.']
            ],

            'crossword' => [
                ['clue' => 'Bulan pertama kali kita jadian?', 'answer' => 'OKTOBER'],
                ['clue' => 'Makanan favorit kita?', 'answer' => 'SEBLAK'],
                ['clue' => 'Panggilan sayang?', 'answer' => 'BEE']
            ],
            'main_letter' => 'Terima kasih sudah selalu ada di setiap langkahku. Semoga semua impianmu tercapai!',
            'photos' => [
                ['url' => 'https://images.unsplash.com/photo-1518199266791-5375a83190b7?w=600', 'caption' => 'Momen indah bersama'],
                ['url' => 'https://images.unsplash.com/photo-1522673607200-164d1b6ce486?w=600', 'caption' => 'Kenangan terindah']
            ]
        ]
    ]);
    
    // Hubungkan relasi template ke objek dummy
    $generatedWebsite->setRelation('template', $template);

    // 3. Kembalikan view dengan mencocokkan folder 'tamplates' Anda
    return view('tamplates.' . $template->slug . '.index', compact('generatedWebsite'));
}
}