<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\GeneratedWebsite;
use Illuminate\Support\Facades\Auth;

/**
 * Halaman publik kado untuk penerima (route: gift.show).
 * Hanya kado berstatus "published" dan belum kedaluwarsa yang tampil.
 * Draft: pemilik/admin dialihkan ke pratinjau, orang lain melihat halaman "belum aktif".
 * Suspended dan kedaluwarsa: halaman penjelasan, bukan error bawaan.
 */
class GiftViewerController extends Controller
{
    /** Sesuaikan dengan nama view "Kado Belum Aktif" yang sudah kamu buat. */
    private const PENDING_VIEW     = 'customer.pending';
    private const UNAVAILABLE_VIEW = 'customer.unavailable';

    public function show(string $slug)
    {
        $site = GeneratedWebsite::with(['template', 'personalization'])
            ->where('slug', $slug)
            ->firstOrFail();

        // Kado yang belum dibayar/aktif
        if ($site->status === 'draft') {
            $user    = Auth::user();
            $isOwner = $user && (int) $site->user_id === (int) $user->id;
            $isAdmin = $user && ($user->role ?? null) === 'admin';

            if ($isOwner || $isAdmin) {
                return redirect()->route('gift.preview', $site->slug);
            }

            return $this->page(self::PENDING_VIEW, ['generatedWebsite' => $site], 200);
        }

        // Dinonaktifkan admin
        if ($site->status === 'suspended') {
            return $this->page(self::UNAVAILABLE_VIEW, ['reason' => 'suspended'], 403);
        }

        // Kedaluwarsa: status expired, atau tanggal kedaluwarsa sudah lewat
        $isExpired = $site->status === 'expired'
            || ($site->expired_at && $site->expired_at->isPast());

        if ($isExpired) {
            return $this->page(self::UNAVAILABLE_VIEW, [
                'reason'    => 'expired',
                'expiredAt' => $site->expired_at,
            ], 410);
        }

        $template = $site->template;
        $view     = $template ? "tamplates.{$template->slug}.index" : 'tamplates.default.index';

        if (! view()->exists($view)) {
            $view = 'tamplates.default.index';
        }

        abort_unless(view()->exists($view), 404, 'Tampilan template belum tersedia.');

        return response(
            view($view, [
                'generatedWebsite' => $site,
                'website'          => $site,
                'template'         => $template,
                'personalization'  => $site->personalization,
            ])->render()
        )->withHeaders([
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    /** Halaman status (bukan kado) tetap tidak boleh diindeks mesin pencari. */
    private function page(string $view, array $data, int $status)
    {
        return response()
            ->view($view, $data, $status)
            ->withHeaders(['X-Robots-Tag' => 'noindex, nofollow']);
    }
}