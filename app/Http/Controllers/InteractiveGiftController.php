<?php

namespace App\Http\Controllers;

use App\Models\GeneratedWebsite;
use Illuminate\Http\Request;

class InteractiveGiftController extends Controller
{
    public function show($uuid)
    {
        // Jika diakses menggunakan link demo uji coba
        if ($uuid === 'demo-uuid-contoh') {
            $giftData = [
                'recipient_name' => 'Siti Rahma',
                'sender_name' => 'Rizky',
                'gift_title' => 'Selamat Ulang Tahun yang Spesial!',
                'message_content' => 'Semoga panjang umur, sehat selalu, dan semua impianmu tercapai di tahun ini!',
                'secret_letter' => 'Terima kasih sudah selalu ada di setiap waktu suka maupun duka. Kamu adalah anugerah terindah.',
                'spotify_url' => 'https://open.spotify.com/track/example',
            ];
            
            // Merender view 9 tahapan interaktif ulang tahun
            return view('templates.birthday-experience', compact('giftData'));
        }

        // Jika diakses oleh pembeli asli berdasarkan UUID database
        $website = GeneratedWebsite::where('uuid', $uuid)->firstOrFail();
        
        // Ubah data JSON di database menjadi array PHP
        $giftData = json_decode($website->content_data, true);

        return view('templates.birthday-experience', compact('website', 'giftData'));
    }
}
