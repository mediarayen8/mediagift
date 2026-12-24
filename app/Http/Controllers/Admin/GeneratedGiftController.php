<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GeneratedWebsite; // Sesuaikan dengan nama model kado pelanggan Anda
use Illuminate\Http\Request;

class GeneratedGiftController extends Controller
{
    // Menampilkan daftar seluruh kado yang dibuat pelanggan
    public function index()
    {
        // Mengambil data kado beserta relasi user dan template
        // Jika model belum ada, gunakan array kosong agar halaman tetap bisa diakses
        $generatedGifts = class_exists(GeneratedWebsite::class) 
            ? GeneratedWebsite::with(['user', 'template'])->latest()->get() 
            : [];

        return view('admin.generated-gifts.index', compact('generatedGifts'));
    }
}
