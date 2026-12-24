<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\GeneratedWebsite;
use Illuminate\Support\Facades\Auth;

/**
 * Pratinjau gift yang masih draft. Hanya untuk pemilik gift (dan admin).
 * Memakai tampilan template yang sama dengan halaman penerima, lalu menempelkan
 * watermark "PREVIEW" dan bilah tombol langsung dari server.
 */
class GiftPreviewController extends Controller
{
    public function show(string $slug)
    {
        $site = GeneratedWebsite::with(['template', 'personalization', 'user'])
            ->where('slug', $slug)
            ->firstOrFail();

        $user    = Auth::user();
        $isOwner = $user && (int) $site->user_id === (int) $user->id;
        $isAdmin = $user && ($user->role ?? null) === 'admin';

        // Orang lain mendapat 404, bukan 403, supaya keberadaan gift tidak terbongkar
        abort_unless($isOwner || $isAdmin, 404);

        // Preview hanya untuk gift yang belum aktif. Sisanya ke halaman gift biasa.
        if ($site->status !== 'draft') {
            return redirect()->route('gift.show', $site->slug);
        }

        $template = $site->template;
        $view     = $template ? "tamplates.{$template->slug}.index" : 'tamplates.default.index';

        if (! view()->exists($view)) {
            $view = 'tamplates.default.index';
        }

        abort_unless(view()->exists($view), 404, 'Tampilan template belum tersedia.');

        $html = view($view, [
            'generatedWebsite' => $site,
            'website'          => $site,
            'template'         => $template,
            'personalization'  => $site->personalization,
        ])->render();

        $overlay = $this->overlay(
            route('gift.checkout', $site->slug),
            $template ? route('gift.create', $template->slug) : route('home')
        );

        // Tempel sebelum </body> terakhir; jika tidak ada, taruh di akhir
        $pos  = strripos($html, '</body>');
        $html = $pos !== false
            ? substr($html, 0, $pos) . $overlay . substr($html, $pos)
            : $html . $overlay;

        return response($html)->withHeaders([
            'X-Robots-Tag'  => 'noindex, nofollow',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    private function overlay(string $checkoutUrl, string $formUrl): string
    {
        $svg = rawurlencode(
            "<svg xmlns='http://www.w3.org/2000/svg' width='260' height='180'>"
            . "<text x='50%' y='50%' text-anchor='middle' font-family='Arial,sans-serif' font-size='34' "
            . "font-weight='700' fill='rgba(120,120,120,0.22)' transform='rotate(-25 130 90)'>PREVIEW</text></svg>"
        );

        $checkout = e($checkoutUrl);
        $form     = e($formUrl);

        $btn = 'display:inline-block;padding:9px 14px;border-radius:999px;font:600 13px/1 system-ui,sans-serif;text-decoration:none;';

        return <<<HTML

<div id="gp-wm" aria-hidden="true" style="position:fixed;inset:0;z-index:2147483646;pointer-events:none;background-image:url('data:image/svg+xml,{$svg}');background-repeat:repeat"></div>
<div id="gp-bar" style="position:fixed;left:0;right:0;bottom:0;z-index:2147483647;display:flex;flex-direction:column;align-items:center;gap:6px;padding:0 10px calc(10px + env(safe-area-inset-bottom));pointer-events:none">
  <div id="gp-content" style="pointer-events:auto;display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:8px;padding:10px 12px;border-radius:18px;background:rgba(20,20,30,.93);color:#fff;font:600 13px/1.3 system-ui,sans-serif;max-width:100%">
    <span>Pratinjau. Kado belum aktif.</span>
    <a href="{$form}" style="{$btn}background:#ffffff22;color:#fff">Kembali ke form</a>
    <a href="{$checkout}" style="{$btn}background:#fff;color:#111">Lanjut ke pembayaran</a>
  </div>
  <button id="gp-min" type="button" style="pointer-events:auto;border:0;border-radius:999px;padding:6px 12px;background:rgba(20,20,30,.93);color:#fff;font:600 12px/1 system-ui,sans-serif;cursor:pointer">Sembunyikan bilah</button>
</div>
<script>
(function(){
  var c=document.getElementById('gp-content'),m=document.getElementById('gp-min');
  if(!c||!m)return;
  m.addEventListener('click',function(){
    var hidden=c.style.display==='none';
    c.style.display=hidden?'flex':'none';
    m.textContent=hidden?'Sembunyikan bilah':'Tampilkan bilah';
  });
})();
</script>

HTML;
    }
}