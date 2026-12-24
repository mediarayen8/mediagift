<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TemplatePackage;
use App\Models\Template;
use Illuminate\Http\Request;

class PackageController extends Controller
{
    // Menampilkan daftar seluruh paket harga
    public function index()
    {
        $packages = TemplatePackage::with('template')->latest()->get();
        return view('admin.packages.index', compact('packages'));
    }

    // Menampilkan form tambah paket baru
    public function create()
    {
        $templates = Template::all();
        return view('admin.packages.create', compact('templates'));
    }

    // Menyimpan paket baru ke database
    public function store(Request $request)
    {
        $request->validate([
            'template_id' => 'required|exists:templates,id',
            'name' => 'required|string|max:255',
            'duration_days' => 'required|integer|min:1',
            'price' => 'required|numeric|min:0',
        ]);

        TemplatePackage::create([
            'template_id' => $request->template_id,
            'name' => $request->name,
            'duration_days' => $request->duration_days,
            'price' => $request->price,
        ]);

        return redirect()->route('admin.packages.index')
                         ->with('success', 'Paket harga berhasil ditambahkan!');
    }
}