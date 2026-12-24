<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TemplatePackage;
use App\Models\GeneratedWebsite;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

class PersonalizationController extends Controller
{
    // Menampilkan form personalisasi berdasarkan paket template yang dipilih
    public function create($packageId)
    {
        $package = TemplatePackage::with('template')->findOrFail($packageId);
        return view('personalization.create', compact('package'));
    }

    // Menyimpan data formulir ke database
    public function store(Request $request)
    {
        $request->validate([
            'template_package_id' => 'required|exists:template_packages,id',
            'recipient_name' => 'required|string|max:255',
            'sender_name' => 'required|string|max:255',
            'birth_date' => 'required|date',
            'message_content' => 'required|string',
            'secret_letter' => 'required|string',
            'spotify_url' => 'nullable|string',
            'theme_color' => 'required|string',
        ]);

        $package = TemplatePackage::findOrFail($request->template_package_id);

        // Kumpulkan seluruh data kustomisasi ke dalam array untuk disimpan sebagai JSON
        $contentData = [
            'recipient_name' => $request->recipient_name,
            'sender_name' => $request->sender_name,
            'birth_date' => $request->birth_date,
            'message_content' => $request->message_content,
            'secret_letter' => $request->secret_letter,
            'spotify_url' => $request->spotify_url,
            'theme_color' => $request->theme_color,
            // Data pendukung kuis & memori bisa ditambahkan di sini
            'quiz' => [
                'question' => $request->quiz_question ?? 'Kapan pertama kali kita kenal?',
                'options' => $request->quiz_options ?? ['Januari', 'Februari', 'Maret', 'April'],
                'correct' => $request->quiz_correct ?? 0,
            ]
        ];

        // Buat record website kado yang digenerate dengan UUID unik
        $generatedWebsite = GeneratedWebsite::create([
            'user_id' => Auth::id(),
            'template_id' => $package->template_id,
            'template_package_id' => $package->id,
            'uuid' => Str::uuid(),
            'content_data' => json_encode($contentData),
            'expired_at' => now()->addDays($package->duration_days),
        ]);

        // Arahkan ke halaman checkout / pembayaran
        return redirect()->route('checkout.index', $generatedWebsite->id)
                         ->with('success', 'Data kado berhasil disimpan! Silakan selesaikan pembayaran.');
    }
}