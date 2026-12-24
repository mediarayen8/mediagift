@php
    /*
    | Template ulang tahun "SUPER BIRTHDAY" v3 (kartun superhero + maskot hero "Bobo")
    | Data sama seperti v2 (personalization, component_configs.custom_fields.*, $trackUrl opsional).
    | theme: hero (biru-merah) | night (gelap-kuning) | sunset (oranye). Nilai lama arcade/rpg/racing tetap dipetakan.
    | Alur: Loading > Start > Kartu Pahlawan > Panel Komik > Kekuatan Super > Quiz (bila diisi) > Terbang > Pukul Penjahat > Tiup lilin > Hadiah
    */
    $p = $personalization ?? null;
    $demo = blank($p);
    $trackUrl = $trackUrl ?? null;
    $J = fn ($v) => \Illuminate\Support\Js::from($v);
    $arr = function ($v) { for ($i = 0; $i < 3 && is_string($v); $i++) { $v = json_decode($v, true); } return is_array($v) ? $v : []; };
    $toList = function ($v) {
        for ($i = 0; $i < 4 && is_string($v); $i++) {
            $t = trim($v); if ($t === '') return [];
            $d = json_decode($t, true);
            if (json_last_error() !== JSON_ERROR_NONE) return preg_split('/\R/', $t, -1, PREG_SPLIT_NO_EMPTY);
            $v = $d;
        }
        return is_array($v) ? $v : [];
    };
    $lines = fn ($v) => array_values(array_filter(array_map(fn ($x) => trim((string) (is_array($x) ? implode(' ', $x) : $x)), $toList($v)), 'strlen'));
    $toUrl = function ($item) {
        $u = trim((string) (is_array($item) ? ($item['path'] ?? $item['url'] ?? $item['src'] ?? '') : $item));
        if ($u === '') return null;
        if (preg_match('#^(https?:)?//|^data:#', $u) || str_starts_with($u, '/')) return $u;
        return asset('storage/' . preg_replace('#^(public/|storage/)#', '', $u));
    };
    $cc = $arr(data_get($p, 'component_configs'));
    $cf = $arr($cc['custom_fields'] ?? []);
    $pick = fn ($k, $d = '') => filled($cf[$k] ?? null) ? $cf[$k] : $d;

    $wa = preg_replace('/\D+/', '', (string) ($cc['whatsapp_number'] ?? ($demo ? '6281395122015' : '')));
    if (str_starts_with($wa, '0')) { $wa = '62' . substr($wa, 1); }

    $age = $demo ? 25 : (int) preg_replace('/\D+/', '', (string) $pick('age', '0'));
    $th = strtolower((string) $pick('theme', 'hero'));
    $th = ['arcade' => 'hero', 'rpg' => 'sunset', 'racing' => 'night', 'storm' => 'sunset'][$th] ?? $th;
    $theme = in_array($th, ['hero', 'night', 'sunset'], true) ? $th : 'hero';
    $tone = $demo ? 'lucu' : (str_contains(strtolower((string) $pick('tone', 'lucu')), 'tulus') ? 'tulus' : 'lucu');
    $mascot = trim((string) $pick('mascot_name', 'Bobo')) ?: 'Bobo';

    if ($demo) {
        $photos = [
            ['url' => 'https://images.unsplash.com/photo-1522673607200-164d1b6ce486?auto=format&fit=crop&w=700&q=70', 'caption' => 'Episode 1: kita bertemu'],
            ['url' => 'https://images.unsplash.com/photo-1516589178581-6cd7833ae3b2?auto=format&fit=crop&w=700&q=70', 'caption' => 'Misi tersulit: nunggu kamu dandan'],
        ];
    } else {
        $caps = $lines($cf['photo_captions'] ?? []);
        $photos = [];
        foreach (array_values($toList(data_get($p, 'media_gallery'))) as $i => $item) {
            $u = $toUrl($item);
            if ($u) $photos[] = ['url' => $u, 'caption' => $caps[$i] ?? ''];
        }
        $photos = array_slice($photos, 0, 8);
    }

    $stats = [];
    foreach ($lines($cf['stats'] ?? []) as $l) {
        [$k, $v] = array_pad(explode(':', $l, 2), 2, '');
        $k = trim($k); $v = (int) preg_replace('/\D+/', '', $v);
        if ($k !== '') $stats[] = ['k' => $k, 'v' => max(5, min(100, $v ?: 80))];
    }
    $stats = array_slice($stats, 0, 5) ?: [['k' => 'Kesabaran', 'v' => 95], ['k' => 'Kegantengan', 'v' => 88], ['k' => 'Humor receh', 'v' => 99], ['k' => 'Kemampuan masak', 'v' => 40]];
    $reasons = array_slice($lines($cf['reasons'] ?? []), 0, 8) ?: ['Selalu ada saat dibutuhkan', 'Humor receh yang bikin ketawa', 'Tahan nunggu lama', 'Pendengar terbaik'];
    $letter = $demo ? "Selamat ulang tahun!\n\nTerima kasih sudah jadi pahlawan yang selalu bisa diandalkan. Semoga tahun ini kekuatanmu naik terus, rezekimu lancar, dan sehat selalu.\n\nPS: traktirannya jangan lupa 😄" : (data_get($p, 'message_content') ?: 'Selamat ulang tahun! Semoga semua targetmu tercapai tahun ini.');
    $wish = $demo ? 'Semoga semua targetmu tercapai tahun ini.' : (string) $pick('wish_text', 'Semoga semua targetmu tercapai tahun ini.');

    $quiz = [];
    for ($i = 1; $i <= 3; $i++) {
        $q = trim((string) ($cf["quiz{$i}_question"] ?? '')); $c = trim((string) ($cf["quiz{$i}_correct"] ?? ''));
        $w = array_slice(array_values(array_filter(array_map('trim', explode('|', (string) ($cf["quiz{$i}_wrong"] ?? ''))), 'strlen')), 0, 2);
        if ($q !== '' && $c !== '' && $w) $quiz[] = ['q' => $q, 'c' => $c, 'w' => $w, 'f' => trim((string) ($cf["quiz{$i}_feedback"] ?? ''))];
    }
    if ($demo) $quiz = [['q' => 'Makanan favoritku apa?', 'c' => 'Nasi goreng', 'w' => ['Sushi', 'Pizza'], 'f' => 'Yap, kamu hafal banget!']];

    $voucher = null;
    if ($demo) {
        $voucher = ['title' => 'Voucher Traktir Makan', 'value' => '1x makan bebas pilih', 'note' => 'Berlaku untuk 2 orang, tinggal bilang kapan.', 'code' => 'SUPER25', 'until' => ''];
    } elseif (filled($cf['voucher_title'] ?? null)) {
        $until = '';
        try { if (filled($cf['voucher_valid_until'] ?? null)) $until = \Carbon\Carbon::parse($cf['voucher_valid_until'])->format('d M Y'); } catch (\Throwable $e) {}
        $voucher = ['title' => (string) $cf['voucher_title'], 'value' => (string) ($cf['voucher_value'] ?? ''), 'note' => (string) ($cf['voucher_note'] ?? ''), 'code' => (string) ($cf['voucher_code'] ?? ''), 'until' => $until];
    }

    $defaultYoutube = 'https://youtu.be/i9WYZ49mH6Q';
    $ytParse = fn ($u) => preg_match('~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/|live/|v/))([A-Za-z0-9_-]{11})~i', trim((string) $u), $m) ? $m[1] : null;
    $spParse = fn ($u) => preg_match('~open\.spotify\.com/(?:intl-[a-z]{2}(?:-[a-z]{2})?/)?(?:embed/)?(track|album|playlist|episode|show)/([A-Za-z0-9]{10,30})~i', trim((string) $u), $m) ? ['type' => strtolower($m[1]), 'id' => $m[2]] : null;
    $songUrl = $demo ? '' : (string) $pick('song_url');
    $ytId = $ytParse($songUrl);
    $sp = $ytId ? null : $spParse($songUrl);
    if ($sp) {
        $music = ['provider' => 'spotify', 'id' => $sp['id'], 'src' => 'https://open.spotify.com/embed/' . $sp['type'] . '/' . $sp['id'] . '?utm_source=generator',
                  'open' => 'https://open.spotify.com/' . $sp['type'] . '/' . $sp['id'], 'h' => in_array($sp['type'], ['track', 'episode'], true) ? 80 : 152];
    } else {
        $ytId = $ytId ?: $ytParse($defaultYoutube);
        $music = ['provider' => 'youtube', 'id' => $ytId, 'open' => 'https://www.youtube.com/watch?v=' . $ytId, 'h' => 0];
    }

    $ogTitle = data_get($p, 'gift_title') ?: 'Ada kejutan ulang tahun untukmu!';
    $ogImg = null;
    if (! $demo && ! empty($photos)) { $u0 = $photos[0]['url']; $ogImg = preg_match('#^https?://#', $u0) ? $u0 : url($u0); }
@endphp
<!DOCTYPE html>
<html lang="id" data-theme="{{ $theme }}">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="robots" content="noindex">
<meta name="referrer" content="strict-origin-when-cross-origin">
<meta name="theme-color" content="#1e3a8a">
<title>{{ $ogTitle }}</title>
<meta property="og:type" content="website">
<meta property="og:title" content="{{ $ogTitle }}">
<meta property="og:description" content="Ada kejutan ulang tahun untuk {{ data_get($p, 'recipient_name') ?: 'kamu' }}. Buka dan mainkan!">
@if($ogImg)<meta property="og:image" content="{{ $ogImg }}">@endif
<meta name="twitter:card" content="summary_large_image">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
@if($music['provider'] === 'youtube')
<link rel="preconnect" href="https://www.youtube.com">
@else
<link rel="preconnect" href="https://open.spotify.com">
@endif
<link href="https://fonts.googleapis.com/css2?family=Bangers&family=Nunito:wght@600;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
<style>
:root{--hd:'Bangers',Impact,'Arial Narrow',sans-serif;--ui:'Nunito',system-ui,-apple-system,sans-serif;--top:56px;--mas:clamp(84px,13dvh,116px);--ink:#111;--cream:#fff7e0}
[data-theme=hero]{--a:#e11d48;--on:#fff;--b:#fbbf24;--c:#2563eb;--s1:#60a5fa;--s2:#1e3a8a;--mc:#e11d48}
[data-theme=night]{--a:#facc15;--on:#111;--b:#a78bfa;--c:#3b3b5c;--s1:#3b3470;--s2:#0d0b1a;--mc:#facc15}
[data-theme=sunset]{--a:#f97316;--on:#fff;--b:#fde047;--c:#0ea5e9;--s1:#fdba74;--s2:#9a3412;--mc:#f97316}
*{box-sizing:border-box;margin:0;padding:0;-webkit-tap-highlight-color:transparent}
html,body{height:100%;overflow:hidden;overscroll-behavior:none}
body{position:fixed;inset:0;font:800 15px var(--ui);color:#fff;background:linear-gradient(var(--s1),var(--s2));touch-action:manipulation}
body::before{content:'';position:fixed;inset:0;pointer-events:none;background:radial-gradient(rgba(0,0,0,.14) 1.6px,transparent 1.8px) 0 0/14px 14px}
.city{position:fixed;left:0;right:0;bottom:0;height:20dvh;background:rgba(0,0,0,.35);clip-path:polygon(0 100%,0 60%,6% 60%,6% 35%,12% 35%,12% 55%,18% 55%,18% 20%,25% 20%,25% 50%,32% 50%,32% 30%,40% 30%,40% 62%,47% 62%,47% 25%,54% 25%,54% 48%,61% 48%,61% 15%,68% 15%,68% 52%,75% 52%,75% 33%,83% 33%,83% 58%,90% 58%,90% 28%,96% 28%,96% 50%,100% 50%,100% 100%)}
.cl{position:fixed;left:-120px;width:90px;height:26px;border-radius:20px;background:#fff;opacity:.75;animation:drift 38s linear infinite}
.cl::before{content:'';position:absolute;left:18px;top:-14px;width:40px;height:40px;border-radius:50%;background:#fff}
.cl:nth-of-type(1){top:16%}.cl:nth-of-type(2){top:34%;animation-duration:52s;animation-delay:-20s;transform:scale(.7)}.cl:nth-of-type(3){top:62%;animation-duration:44s;animation-delay:-8s;transform:scale(1.2);opacity:.5}
@keyframes drift{to{translate:calc(100vw + 260px)}}
.hidden{display:none!important}.inv{visibility:hidden}
#ytHost{position:fixed;left:-9999px;top:0;width:256px;height:256px;opacity:0;pointer-events:none;overflow:hidden}
#ytHost iframe{width:100%;height:100%;border:0}
#conf{position:fixed;inset:0;width:100%;height:100%;z-index:80;pointer-events:none}
#dark{position:fixed;inset:0;z-index:78;background:#000;opacity:0;pointer-events:none;transition:opacity .5s}
.hs{display:block;width:100%;height:100%;overflow:visible}
#fly{position:fixed;left:0;top:30%;width:78px;height:78px;z-index:75;pointer-events:none;opacity:0}
#fly svg{transform:rotate(80deg)}
#fly::before{content:'';position:absolute;right:80%;top:42%;width:34vw;height:12px;border-radius:6px;background:linear-gradient(90deg,transparent,#fff)}
#fly.go{animation:fly 1.1s ease-in-out}
@keyframes fly{0%{transform:translate(-40vw,40px);opacity:1}100%{transform:translate(125vw,-110px);opacity:1}}

.top{position:fixed;top:0;left:0;right:0;z-index:70;height:calc(var(--top) + env(safe-area-inset-top,0px));padding:env(safe-area-inset-top,0px) 10px 0;display:grid;grid-template-columns:44px 1fr 92px;align-items:center;transition:opacity .4s}
body.booting .top{opacity:0;pointer-events:none}
.dots{display:flex;gap:5px;justify-content:center}
.dots i{width:18px;height:10px;border:2px solid var(--ink);border-radius:6px;background:rgba(255,255,255,.35);transition:background .3s}
.dots i.done{background:var(--b)}.dots i.on{background:var(--a);transform:scale(1.2)}
.rt{display:flex;gap:6px;justify-content:flex-end}
.ib{width:42px;height:42px;border:3px solid var(--ink);border-radius:50%;background:var(--cream);color:var(--ink);font:800 16px var(--ui);cursor:pointer;display:grid;place-items:center;box-shadow:0 3px 0 var(--ink)}
.ib:active{transform:translateY(3px);box-shadow:none}.ib.on{background:var(--b)}

.step{position:absolute;z-index:10;left:0;right:0;top:calc(var(--top) + env(safe-area-inset-top,0px));bottom:calc(var(--mas) + 6px + env(safe-area-inset-bottom,0px));padding:0 20px;display:none;flex-direction:column;align-items:center;justify-content:center;gap:clamp(8px,1.8dvh,16px);text-align:center;min-height:0}
.step.active{display:flex;animation:in .45s cubic-bezier(.2,1.4,.4,1) both}
#s_load{top:0;bottom:0}
@keyframes in{from{opacity:0;transform:scale(.9) translateY(14px)}to{opacity:1;transform:none}}
h1,h2,.logo{font:400 clamp(28px,5.6dvh,42px)/1 var(--hd);letter-spacing:.04em;color:var(--b);-webkit-text-stroke:2px var(--ink);paint-order:stroke fill;text-shadow:3px 3px 0 var(--ink);text-wrap:balance}
h2:focus,#t_start:focus{outline:0}
.sub{font-size:14px;line-height:1.5;max-width:36ch;text-shadow:1px 1px 0 rgba(0,0,0,.6)}
.btn{border:3px solid var(--ink);border-radius:12px;cursor:pointer;font:400 clamp(18px,3dvh,22px) var(--hd);letter-spacing:.06em;padding:11px 22px;color:var(--on);background:var(--a);box-shadow:0 5px 0 var(--ink);text-decoration:none;display:inline-block;min-width:180px}
.btn:active{transform:translateY(4px);box-shadow:0 1px 0 var(--ink)}.btn:disabled{opacity:.5}
.btn.alt{background:var(--b);color:var(--ink)}
.btn.ghost{background:var(--cream);color:var(--ink);min-width:0;padding:7px 14px;font-size:16px}
button:focus-visible,a:focus-visible{outline:3px solid #fff;outline-offset:3px}
.card{background:var(--cream);color:var(--ink);border:4px solid var(--ink);border-radius:16px;box-shadow:6px 6px 0 var(--ink);padding:16px;width:100%;max-width:420px}

.masrow{position:fixed;left:0;right:0;bottom:0;z-index:30;height:calc(var(--mas) + env(safe-area-inset-bottom,0px));padding:0 10px env(safe-area-inset-bottom,0px);display:flex;align-items:flex-end;gap:8px;pointer-events:none;transition:opacity .4s}
body.booting .masrow{opacity:0}
#mas{pointer-events:auto;flex:none;width:var(--mas);height:var(--mas);border:0;background:none;cursor:pointer}
.bob{animation:bobY 2s ease-in-out infinite}
#mas.talk .bob{animation-duration:.5s}
#mas.cheer .hs{animation:jump .55s ease-out}
@keyframes bobY{50%{transform:translateY(-6px) rotate(-3deg)}}
@keyframes jump{30%{transform:translateY(-26px) rotate(-8deg)}60%{transform:none}}
.cape{transform-origin:60px 66px;animation:flap .8s ease-in-out infinite alternate}
@keyframes flap{to{transform:skewX(-7deg) scaleY(1.04)}}
.eyes{transform-origin:60px 50px;animation:blink 4s infinite}
@keyframes blink{0%,94%,100%{transform:scaleY(1)}97%{transform:scaleY(.1)}}
.bub{pointer-events:none;position:relative;margin-bottom:calc(var(--mas) * .3);max-width:min(380px,calc(100vw - var(--mas) - 36px));background:var(--cream);color:var(--ink);border:3px solid var(--ink);border-radius:16px;padding:8px 12px;font:800 13px/1.4 var(--ui);box-shadow:3px 3px 0 var(--ink)}
.bub::before{content:'';position:absolute;left:-13px;bottom:14px;border:8px solid transparent;border-right-color:var(--ink);border-left:0}
.bub small{display:block;font:400 14px var(--hd);letter-spacing:.06em;color:var(--a)}

.bar{width:min(300px,76vw);height:26px;border:4px solid var(--ink);border-radius:14px;background:var(--cream);overflow:hidden}
.bar i{display:block;height:100%;width:0;background:repeating-linear-gradient(-45deg,var(--a) 0 10px,var(--b) 10px 20px)}
.pct{font:400 22px var(--hd);letter-spacing:.06em;text-shadow:2px 2px 0 var(--ink)}
.ldh{width:84px;height:84px;animation:hov 1.2s ease-in-out infinite}.ldh svg{transform:rotate(80deg)}
@keyframes hov{50%{transform:translate(8px,-10px)}}

.logo{font-size:clamp(40px,9dvh,68px);line-height:.95}
.bigh{width:clamp(90px,19dvh,150px);height:clamp(90px,19dvh,150px);animation:float 2.4s ease-in-out infinite}
@keyframes float{50%{transform:translateY(-12px) rotate(4deg)}}
.disc{width:46px;height:46px;border-radius:50%;border:3px solid var(--ink);background:var(--b);font-size:22px;cursor:pointer;box-shadow:0 3px 0 var(--ink);animation:spin 5s linear infinite;animation-play-state:paused}
.disc.playing{animation-play-state:running}
@keyframes spin{to{transform:rotate(360deg)}}
.msg{font-size:12px;min-height:16px}.msg a{color:var(--b)}
.spslot{width:100%;max-width:380px}.spslot iframe{width:100%;border:0;display:block}

.avatar{width:clamp(56px,11dvh,84px);height:clamp(56px,11dvh,84px);margin:0 auto}
.lvl{font:400 clamp(28px,5.6dvh,40px) var(--hd);color:var(--a);letter-spacing:.05em;font-variant-numeric:tabular-nums}
.stat{display:grid;grid-template-columns:104px 1fr 34px;gap:8px;align-items:center;font-size:12px;text-align:left;margin:6px 0}
.stat .tr{height:14px;background:#fff;border:3px solid var(--ink);border-radius:8px;overflow:hidden}
.stat .tr i{display:block;height:100%;width:0;background:var(--a);transition:width 1s cubic-bezier(.2,.8,.2,1)}
.stat:nth-child(even) .tr i{background:var(--c)}

.qbox{position:relative;width:min(280px,72vw);aspect-ratio:4/5;max-height:40dvh;border:4px solid var(--ink);border-radius:6px;background:var(--cream);cursor:pointer;display:grid;place-items:center;font-size:60px;overflow:hidden;transform:rotate(-2deg);box-shadow:6px 6px 0 var(--ink)}
.qbox.sw{animation:swap .35s}
@keyframes swap{from{transform:rotate(5deg) scale(.9);opacity:.3}}
.qbox img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.qcap{position:absolute;left:0;right:0;bottom:0;padding:7px 10px;background:var(--b);border-top:4px solid var(--ink);font:400 17px/1.2 var(--hd);letter-spacing:.04em;color:var(--ink)}
.qn{font:400 20px var(--hd);letter-spacing:.06em;text-shadow:2px 2px 0 var(--ink)}

.ag{display:grid;grid-template-columns:1fr 1fr;gap:9px;width:100%;max-width:440px}
.ac{min-height:60px;padding:9px;border:3px solid var(--ink);border-radius:12px;background:rgba(255,255,255,.3);color:#fff;font:800 12px/1.4 var(--ui);cursor:pointer;text-align:left;box-shadow:0 3px 0 var(--ink)}
.ac.on{background:var(--cream);color:var(--ink);animation:pop .45s}
@keyframes pop{40%{transform:scale(1.12) rotate(-3deg)}}

.qq{font:800 18px/1.4 var(--ui);max-width:30ch;text-shadow:1px 1px 0 #000}
.opts{display:flex;flex-direction:column;gap:10px;width:100%;max-width:340px}
.opt{border:3px solid var(--ink);border-radius:12px;background:var(--cream);color:var(--ink);font:800 15px var(--ui);padding:12px;cursor:pointer;box-shadow:0 4px 0 var(--ink)}
.opt.ok{background:#86efac}.opt.bad{background:#fca5a5;opacity:.7;animation:shake .35s}
@keyframes shake{25%{transform:translateX(-7px)}75%{transform:translateX(7px)}}
.qf{font:800 13px var(--ui);min-height:18px}

.hud{display:flex;gap:14px;align-items:center;font:400 24px var(--hd);letter-spacing:.05em;text-shadow:2px 2px 0 var(--ink)}
.gbar{width:min(300px,76vw);height:14px;border:3px solid var(--ink);border-radius:8px;background:var(--cream);overflow:hidden}
.gbar i{display:block;height:100%;width:100%;background:var(--a)}
.garea{position:relative;width:min(420px,92vw);height:min(44dvh,330px);border:4px solid var(--ink);border-radius:16px;background:linear-gradient(#7dd3fc,#e0f2fe);overflow:hidden;touch-action:none;cursor:ns-resize;box-shadow:6px 6px 0 var(--ink)}
.garea.shk{animation:shake .35s}
.garea::after{content:'';position:absolute;left:0;right:0;bottom:0;height:22%;background:rgba(30,58,138,.35);clip-path:polygon(0 100%,0 50%,10% 50%,10% 15%,22% 15%,22% 60%,34% 60%,34% 25%,48% 25%,48% 55%,60% 55%,60% 10%,74% 10%,74% 50%,86% 50%,86% 30%,100% 30%,100% 100%)}
.gh{position:absolute;left:12%;top:0;width:56px;height:56px;z-index:3}.gh svg{transform:rotate(80deg)}
.it{position:absolute;left:0;top:0;font-size:34px;line-height:1;z-index:2;will-change:transform}
.gover{position:absolute;inset:0;z-index:5;display:grid;place-items:center;background:rgba(0,0,0,.25)}
.gres{font:400 22px var(--hd);letter-spacing:.05em;text-shadow:2px 2px 0 var(--ink);min-height:24px}
.acts{display:flex;flex-wrap:wrap;gap:8px;justify-content:center}

.parea{position:relative;width:min(380px,92vw);height:min(34dvh,250px);display:flex;align-items:center;justify-content:center;gap:6px}
#ph{width:clamp(80px,16dvh,110px);height:clamp(80px,16dvh,110px)}
#ph.lunge{animation:lunge .25s}
@keyframes lunge{50%{transform:translateX(38px) scale(1.12)}}
.vil{border:0;background:none;font-size:clamp(90px,20dvh,150px);line-height:1;cursor:pointer;user-select:none;-webkit-user-select:none}
.vil.hit{animation:shake .2s}
.vil.ko{animation:ko 1s ease-in forwards;pointer-events:none}.vil.run{animation:run .9s ease-in forwards;pointer-events:none}
@keyframes ko{to{transform:translate(160px,-220px) rotate(720deg) scale(.2);opacity:0}}
@keyframes run{to{transform:translateX(220px);opacity:0}}
.pow{position:absolute;font:400 38px var(--hd);color:var(--b);-webkit-text-stroke:2px var(--ink);paint-order:stroke fill;text-shadow:3px 3px 0 var(--ink);pointer-events:none;animation:pw .55s ease-out forwards}
@keyframes pw{0%{transform:scale(.3) rotate(-12deg);opacity:1}100%{transform:scale(1.4) rotate(8deg) translateY(-24px);opacity:0}}

.cdl{display:flex;gap:clamp(12px,4vw,22px);align-items:flex-end}
.cd{border:0;background:none;cursor:pointer;display:flex;flex-direction:column;align-items:center}
.cd .fl{font-size:clamp(24px,5dvh,38px);line-height:1;animation:flick .45s ease-in-out infinite alternate;transition:opacity .3s,transform .3s}
.cd .dg{min-width:clamp(46px,9dvh,64px);padding:6px;font:400 clamp(30px,6.5dvh,46px)/1 var(--hd);color:var(--on);background:var(--a);border:3px solid var(--ink);border-radius:8px;box-shadow:4px 4px 0 var(--ink)}
.cd.off .fl{opacity:0;transform:translateY(-8px) scale(.4);animation:none}
@keyframes flick{from{transform:rotate(-5deg) scale(1)}to{transform:rotate(5deg) scale(1.1)}}
.cake{font-size:clamp(60px,12dvh,96px);line-height:1}

.chest{border:0;background:none;font-size:clamp(76px,15dvh,110px);line-height:1;cursor:pointer;animation:bob 1.4s ease-in-out infinite}
@keyframes bob{50%{transform:translateY(-8px) rotate(-3deg)}}
.loot{width:100%;max-width:440px;flex:1;min-height:0;overflow-y:auto;display:flex;flex-direction:column;gap:10px;align-items:center;padding:4px 2px}
.wish{font:400 22px/1.2 var(--hd);letter-spacing:.04em;max-width:30ch;text-shadow:2px 2px 0 var(--ink)}
.vt{width:100%;padding:12px 14px;background:var(--cream);color:var(--ink);border:3px dashed var(--a);border-radius:12px;text-align:left}
.vt b{display:block;font:400 20px var(--hd);letter-spacing:.05em;color:var(--a)}
.vt span{display:block;font:800 16px var(--ui);margin:4px 0}
.vt small{display:block;font-size:12px;line-height:1.45}
.vc{display:flex;gap:8px;align-items:center;margin-top:6px}
.vc code{flex:1;font:800 15px var(--ui);letter-spacing:.12em;padding:6px 8px;background:#fff;border:2px solid var(--ink)}
.paper{width:100%;max-height:34dvh;overflow-y:auto;text-align:left;white-space:pre-line;padding:14px;background:var(--cream);color:#2a2418;border:3px solid var(--ink);border-radius:6px;font:600 15px/1.65 var(--ui);box-shadow:5px 5px 0 var(--ink);flex:none}

.demobar{position:fixed;left:8px;top:calc(var(--top) + env(safe-area-inset-top,0px) + 2px);z-index:72;display:flex;flex-wrap:wrap;gap:4px;max-width:calc(100vw - 16px);padding:4px;background:rgba(0,0,0,.65)}
.demobar button{border:1px solid #fff;background:none;color:#fff;padding:3px 7px;font:800 10px var(--ui);cursor:pointer}
.demobar button.on{background:var(--b);color:#111}

@media (max-height:600px){:root{--top:50px}.btn{padding:8px 14px}.sub{font-size:13px}}
@media (min-width:900px){.step{padding-left:48px;padding-right:48px}}
@media (prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:.01ms!important;animation-iteration-count:1!important;transition-duration:.01ms!important}}
</style>
</head>
<body class="booting">
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><symbol id="hero" viewBox="0 0 120 120">
  <g class="cape"><path d="M34 66Q8 96 22 114L98 114Q112 96 86 66Z" fill="var(--a)" stroke="#111" stroke-width="4" stroke-linejoin="round"/></g>
  <path d="M40 84Q20 82 14 62" stroke="#111" stroke-width="13" stroke-linecap="round" fill="none"/><path d="M40 84Q20 82 14 62" stroke="var(--c)" stroke-width="7" stroke-linecap="round" fill="none"/>
  <path d="M80 86Q100 90 104 100" stroke="#111" stroke-width="13" stroke-linecap="round" fill="none"/><path d="M80 86Q100 90 104 100" stroke="var(--c)" stroke-width="7" stroke-linecap="round" fill="none"/>
  <rect x="40" y="78" width="40" height="32" rx="14" fill="var(--c)" stroke="#111" stroke-width="4"/>
  <path d="M60 86l3 6 7 1-5 5 1 7-6-3-6 3 1-7-5-5 7-1z" fill="var(--b)" stroke="#111" stroke-width="2" stroke-linejoin="round"/>
  <circle cx="60" cy="50" r="30" fill="#ffd9b3" stroke="#111" stroke-width="4"/>
  <path d="M31 44Q60 30 89 44L88 60Q60 52 32 60Z" fill="var(--a)" stroke="#111" stroke-width="3.5" stroke-linejoin="round"/>
  <g class="eyes"><ellipse cx="47" cy="50" rx="7" ry="6" fill="#fff"/><ellipse cx="73" cy="50" rx="7" ry="6" fill="#fff"/><circle cx="49" cy="51" r="3" fill="#111"/><circle cx="75" cy="51" r="3" fill="#111"/></g>
  <circle cx="40" cy="68" r="4" fill="#ff8fb1" opacity=".7"/><circle cx="80" cy="68" r="4" fill="#ff8fb1" opacity=".7"/>
  <path d="M50 68Q60 78 70 68" stroke="#111" stroke-width="3.5" fill="none" stroke-linecap="round"/>
</symbol></svg>
@if($music['provider'] === 'youtube')
<div id="ytHost" aria-hidden="true"><iframe id="ytFrame" title="Lagu" tabindex="-1" allow="autoplay; encrypted-media" referrerpolicy="strict-origin-when-cross-origin"></iframe></div>
<script>document.getElementById('ytFrame').src='https://www.youtube.com/embed/{{ $music['id'] }}?playsinline=1&rel=0&controls=0&modestbranding=1&loop=1&playlist={{ $music['id'] }}&enablejsapi=1&origin='+encodeURIComponent(location.origin);</script>
@endif
<i class="cl"></i><i class="cl"></i><i class="cl"></i><div class="city" aria-hidden="true"></div>
<canvas id="conf" aria-hidden="true"></canvas>
<div id="dark" aria-hidden="true"></div>
<div id="fly" aria-hidden="true"><svg class="hs"><use href="#hero"/></svg></div>

<header class="top">
  <button class="ib inv" id="back" type="button" aria-label="Kembali">◀</button>
  <div class="dots" id="dots" aria-hidden="true"></div>
  <div class="rt">
    <button class="ib inv" id="sfxBtn" type="button" aria-label="Efek suara" aria-pressed="false">🔇</button>
    <button class="ib inv" id="fab" type="button" aria-label="Putar atau jeda lagu">♪</button>
  </div>
</header>

<section class="step" id="s_load" role="status">
  <div class="ldh"><svg class="hs"><use href="#hero"/></svg></div>
  <div class="logo" style="font-size:clamp(30px,6dvh,44px)">BERSIAP TERBANG…</div>
  <div class="bar"><i id="lbar"></i></div><div class="pct"><span id="lp">0</span>%</div>
</section>

<section class="step" id="s_start">
  <div class="logo" tabindex="-1" id="t_start">SUPER<br>BIRTHDAY!</div>
  <div class="bigh"><svg class="hs"><use href="#hero"/></svg></div>
  <div class="sub" id="forwho"></div>
  <button class="disc" id="disc" type="button" aria-label="Putar atau jeda lagu">🎵</button>
  @if($music['provider'] === 'spotify')
  <div class="spslot"><iframe title="Pemutar Spotify" src="{{ $music['src'] }}" height="{{ $music['h'] }}" allow="autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture" loading="eager"></iframe></div>
  @endif
  <div class="sub hidden" id="note"></div>
  <div class="msg" id="msg" role="status"></div>
  <button class="btn" id="bStart" type="button">MULAI MISI!</button>
</section>

<section class="step" id="s_profile">
  <h2 tabindex="-1">KARTU PAHLAWAN</h2>
  <div class="card">
    <div class="avatar"><svg class="hs"><use href="#hero"/></svg></div>
    <div style="font:800 20px var(--ui);margin:6px 0 2px" id="pname"></div>
    <div class="lvl" id="lvl"></div>
    <div id="stats" style="margin-top:10px"></div>
  </div>
  <button class="btn" data-next="profile" type="button">LANJUT ▶</button>
</section>

<section class="step" id="s_quest">
  <h2 tabindex="-1">PANEL KOMIK</h2>
  <button class="qbox" id="qbox" type="button" aria-label="Lihat panel berikutnya"></button>
  <div class="qn" id="qn"></div>
  <div class="sub">Tap panel untuk episode berikutnya.</div>
  <button class="btn" data-next="quest" type="button">LANJUT ▶</button>
</section>

<section class="step" id="s_ach">
  <h2 tabindex="-1">KEKUATAN SUPER</h2>
  <div class="ag" id="ag"></div>
  <div class="sub" id="ac">Tap kartu untuk membuka kekuatan.</div>
  <button class="btn hidden" id="bAch" data-next="ach" type="button">LANJUT ▶</button>
</section>

<section class="step" id="s_quiz">
  <h2 tabindex="-1">TANTANGAN VILLAIN</h2>
  <div class="qn" id="qno"></div>
  <div class="qq" id="qq"></div>
  <div class="opts" id="qo"></div>
  <div class="qf" id="qf" role="status"></div>
</section>

<section class="step" id="s_fly">
  <h2 tabindex="-1">SELAMATKAN KOTA!</h2>
  <div class="hud"><span id="fLv">❤️❤️❤️</span><span>⭐ <span id="fSc">0</span></span></div>
  <div class="gbar"><i id="fBar"></i></div>
  <div class="garea" id="garea">
    <div class="gh" id="gh"><svg class="hs"><use href="#hero"/></svg></div>
    <div class="gover" id="fGoWrap"><button class="btn" id="fGo" type="button">MULAI TERBANG!</button></div>
  </div>
  <div class="sub" id="fHint">Geser jarimu naik-turun. Ambil ⭐, hindari ☄️ selama 20 detik.</div>
  <div class="gres" id="fRes" role="status"></div>
  <div class="acts"><button class="btn hidden" id="bFly" data-next="fly" type="button">LANJUT ▶</button><button class="btn ghost hidden" id="fAgain" type="button">COBA LAGI</button></div>
</section>

<section class="step" id="s_punch">
  <h2 tabindex="-1">HAJAR PENJAHAT!</h2>
  <div class="sub" id="pHint">Tap penjahatnya sekuat tenaga selama 10 detik!</div>
  <div class="gbar"><i id="vBar"></i></div>
  <div class="parea" id="parea"><div id="ph"><svg class="hs"><use href="#hero"/></svg></div><button class="vil" id="vil" type="button" aria-label="Pukul penjahat">🦹</button></div>
  <div class="gbar"><i id="pBar"></i></div>
  <div class="gres" id="pRes" role="status"></div>
  <div class="acts"><button class="btn hidden" id="bPunch" data-next="punch" type="button">LANJUT ▶</button><button class="btn ghost hidden" id="pAgain" type="button">COBA LAGI</button></div>
</section>

<section class="step" id="s_cake">
  <h2 tabindex="-1">TIUP LILINNYA!</h2>
  <div class="cdl" id="cdl"></div>
  <div class="cake" aria-hidden="true">🎂</div>
  <div class="sub" id="cmsg">Ketuk lilin untuk memadamkan, atau tiup beneran lewat mikrofon.</div>
  <div class="acts"><button class="btn alt" id="mic" type="button">🎤 TIUP BENERAN</button><button class="btn hidden" id="bCake" data-next="cake" type="button">BUKA HADIAH ▶</button></div>
</section>

<section class="step" id="s_chest">
  <h2 tabindex="-1" id="chT">KAPSUL HADIAH</h2>
  <button class="chest" id="chest" type="button" aria-label="Buka kapsul hadiah">🎁</button>
  <div class="sub" id="chint">Ketuk kapsul untuk membukanya.</div>
  <div class="loot hidden" id="loot">
    <div class="wish" id="wish"></div>
    <div class="vt hidden" id="vt"><b id="vtT"></b><span id="vtV"></span><small id="vtN"></small><div class="vc hidden" id="vtCw"><code id="vtC"></code><button class="btn ghost" id="vtCopy" type="button">SALIN</button></div><small id="vtU"></small></div>
    <div class="paper" id="paper" tabindex="0"></div>
    <div class="acts">
      <button class="btn" id="saveCard" type="button">SIMPAN KARTU</button>
      <a class="btn alt hidden" id="wa" href="#" target="_blank" rel="noopener">KABARI <span id="wan"></span></a>
      <button class="btn ghost" id="again" type="button">MAIN LAGI</button>
    </div>
  </div>
</section>

<div class="masrow" aria-live="polite">
  <button id="mas" type="button" aria-label="Ketuk maskot"><div class="bob"><svg class="hs"><use href="#hero"/></svg></div></button>
  <div class="bub"><small id="masName"></small><span id="bubTxt"></span></div>
</div>

<div class="demobar hidden" id="demoBar" role="group" aria-label="Pratinjau demo">
  <button type="button" data-th="hero" class="on">Hero</button><button type="button" data-th="night">Night</button><button type="button" data-th="sunset">Sunset</button>
  <button type="button" data-tn="lucu" class="on">Lucu</button><button type="button" data-tn="tulus">Tulus</button>
</div>

<script>
const cfg = {
  demo: {{ $J($demo) }}, theme: {{ $J($theme) }}, tone: {{ $J($tone) }}, mascot: {{ $J($mascot) }},
  sender: {{ $J(data_get($p, 'sender_name') ?: ($demo ? 'Pengirim' : '')) }},
  recipient: {{ $J(data_get($p, 'recipient_name') ?: ($demo ? 'Player One' : 'Pahlawan')) }},
  whatsapp: {{ $J($wa) }}, age: {{ $J($age) }},
  stats: {{ $J($stats) }}, reasons: {{ $J($reasons) }}, photos: {{ $J($photos) }},
  quiz: {{ $J($quiz) }}, voucher: {{ $J($voucher) }},
  letter: {{ $J($letter) }}, wish: {{ $J($wish) }},
  songNote: {{ $J($demo ? 'Lagu buat nemenin hari spesialmu.' : (string) $pick('song_note')) }},
  music: {{ $J($music) }}, trackUrl: {{ $J($trackUrl) }}
};
const $ = id => document.getElementById(id), rnd = (a, b) => a + Math.random() * (b - a), clamp = (v, a, b) => Math.max(a, Math.min(b, v));
const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
const LITE = matchMedia('(pointer: coarse)').matches || innerWidth < 720 || (navigator.hardwareConcurrency || 8) <= 4;
const buzz = ms => { try { navigator.vibrate && navigator.vibrate(ms); } catch (e) {} };
const state = {score: 0, rank: ''};

function track(ev, extra) {
  if (!cfg.trackUrl) return;
  try {
    const body = JSON.stringify(Object.assign({event: ev, step: cur}, extra || {}));
    if (navigator.sendBeacon) navigator.sendBeacon(cfg.trackUrl, new Blob([body], {type: 'application/json'}));
    else fetch(cfg.trackUrl, {method: 'POST', body, keepalive: true, headers: {'Content-Type': 'application/json'}});
  } catch (e) {}
}

/* ===== Efek suara (mati secara bawaan) ===== */
let sfxOn = false, AC = null;
const SFX = {tap: [[660, .05]], unlock: [[523, .08], [659, .08], [784, .12]], ok: [[659, .1], [880, .16]], bad: [[160, .2, 'sawtooth']], win: [[523, .1], [659, .1], [784, .1], [1047, .25]], chest: [[392, .1], [523, .1], [659, .1], [784, .1], [1047, .3]]};
function sfx(n) {
  if (!sfxOn) return;
  try {
    AC = AC || new (window.AudioContext || window.webkitAudioContext)(); if (AC.state === 'suspended') AC.resume();
    let t = AC.currentTime; (SFX[n] || []).forEach(([f, d, w]) => {
      const o = AC.createOscillator(), g = AC.createGain(); o.type = w || 'square'; o.frequency.value = f;
      g.gain.setValueAtTime(.06, t); g.gain.exponentialRampToValueAtTime(.001, t + d); o.connect(g); g.connect(AC.destination); o.start(t); o.stop(t + d); t += d * .9;
    });
  } catch (e) {}
}
$('sfxBtn').onclick = () => { sfxOn = !sfxOn; $('sfxBtn').textContent = sfxOn ? '🔊' : '🔇'; $('sfxBtn').classList.toggle('on', sfxOn); $('sfxBtn').setAttribute('aria-pressed', sfxOn); sfx('ok'); };

/* ===== Konfeti ===== */
const CV = $('conf'), cx = CV.getContext('2d'); let CW = 0, CH = 0, parts = [], raf = 0;
function sizeCV() { const d = LITE ? 1 : Math.min(2, devicePixelRatio || 1); CW = innerWidth; CH = innerHeight; CV.width = CW * d; CV.height = CH * d; cx.setTransform(d, 0, 0, d, 0, 0); }
let rz = 0; addEventListener('resize', () => { clearTimeout(rz); rz = setTimeout(sizeCV, 150); }); sizeCV();
function confetti(n) {
  if (reduce || n <= 0) return; n = LITE ? Math.ceil(n * .55) : n;
  const s = getComputedStyle(document.documentElement), cs = [s.getPropertyValue('--a').trim() || '#e11d48', s.getPropertyValue('--b').trim() || '#fbbf24', s.getPropertyValue('--c').trim() || '#2563eb', '#fff', '#ff5d8f'];
  for (let i = 0; i < n && parts.length < (LITE ? 200 : 500); i++) {
    const left = i % 2, a = (left ? -1.05 : -Math.PI + 1.05) + rnd(-.5, .5), sp = rnd(.3, 1) * Math.min(26, CH * .035);
    parts.push({x: left ? 0 : CW, y: CH, vx: Math.cos(a) * sp, vy: Math.sin(a) * sp, w: rnd(6, 11), h: rnd(8, 14), r: rnd(0, 6), vr: rnd(-.3, .3), c: cs[Math.random() * cs.length | 0], l: 0, m: rnd(150, 260)});
  }
  if (!raf) raf = requestAnimationFrame(loop);
}
function loop() {
  cx.clearRect(0, 0, CW, CH);
  parts = parts.filter(p => {
    p.vx *= .985; p.vy = (p.vy + .17) * .99; p.x += p.vx; p.y += p.vy; p.r += p.vr; p.l++;
    if (p.y > CH + 20 || p.l > p.m) return false;
    cx.save(); cx.translate(p.x, p.y); cx.rotate(p.r); cx.fillStyle = p.c; cx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h); cx.restore(); return true;
  });
  raf = parts.length ? requestAnimationFrame(loop) : 0; if (!raf) cx.clearRect(0, 0, CW, CH);
}

/* ===== Pahlawan terbang melintas (dipakai tiap pindah tahap) ===== */
function flyby() { if (reduce) return; const f = $('fly'); f.style.top = rnd(16, 52) + '%'; f.classList.remove('go'); void f.offsetWidth; f.classList.add('go'); }

/* ===== Maskot ===== */
const SAY = {
  lucu: {
    start: ['Halo {n}! Aku {m}, sidekick-mu hari ini. Tekan MULAI MISI!'],
    profile: ['Stat kamu mencurigakan semua. Pasti ada yang nyontek 😏', 'Level naik terus. Sayangnya kolesterol juga.'],
    quest: ['Ini arsip rahasia. Aku cuma saksi ya.', 'Banyak aib eh kenangan di panel ini!'],
    ach: ['Buka semua kekuatanmu! Resmi disahkan.', 'Kekuatan terbesar: bertahan jadi temanku.'],
    quiz: ['Villain menyerang dengan kuis. Santai, kamu pasti bisa.'],
    fly: ['Seret jarimu, terbang! Jangan nabrak meteor ya.', 'Kota butuh kamu. Ambil bintangnya!'],
    punch: ['Penjahatnya nongol! Hajar sampai KO!'],
    cake: ['Tiup! Jangan lupa permintaan, yang masuk akal ya.'],
    chest: ['Kapsul ini isinya bukan zonk. Aku jamin... mungkin.'],
    right: ['Mantap! Kamu emang paham.', 'Benar! Otak kamu on fire.'], wrong: ['Hampir! Coba lagi, aku nggak bilang siapa-siapa.', 'Yah salah. Villain-nya baik hati kok.'],
    poke: ['Hei, geli!', 'Jangan colek, aku lagi jaga kota!', 'Ketuk lagi, aku nggak marah.'], win: ['Selamat ulang tahun, pahlawan! 🎉']
  },
  tulus: {
    start: ['Hai {n}, aku {m}. Ada kejutan kecil yang disiapkan khusus untukmu.'],
    profile: ['Ini sekilas tentangmu, dari orang yang menyayangimu.', 'Kamu pahlawan di mata banyak orang.'],
    quest: ['Lihat kenangan-kenangan ini. Semuanya berharga.', 'Tap panel untuk melihat momen berikutnya.'],
    ach: ['Ini hal-hal yang membuatmu istimewa.', 'Semoga kamu tahu betapa berartinya dirimu.'],
    quiz: ['Beberapa pertanyaan kecil tentang kita.'],
    fly: ['Terbang sebentar ya, biar suasananya ceria.', 'Santai saja, ini cuma untuk senang-senang.'],
    punch: ['Sedikit seru-seruan, kalahkan penjahatnya ya.'],
    cake: ['Pejamkan mata, buat satu permintaan, lalu tiup.'],
    chest: ['Ada pesan khusus di dalam. Semoga kamu suka.'],
    right: ['Tepat sekali, kamu memang mengenalnya.', 'Benar. Terima kasih sudah memperhatikan.'], wrong: ['Belum tepat. Coba sekali lagi ya.', 'Pelan-pelan saja.'],
    poke: ['Aku di sini menemanimu.', 'Semoga harimu menyenangkan.', 'Terima kasih sudah mampir.'], win: ['Selamat ulang tahun, semoga bahagia selalu. 💛']
  }
};
let sayT = 0;
function say(t, mood) {
  const m = $('mas'); $('bubTxt').textContent = t.replace(/\{n\}/g, cfg.recipient).replace(/\{m\}/g, cfg.mascot).replace(/\{s\}/g, cfg.sender || 'dia');
  m.classList.add('talk'); if (mood === 'cheer') { m.classList.remove('cheer'); void m.offsetWidth; m.classList.add('cheer'); }
  clearTimeout(sayT); sayT = setTimeout(() => m.classList.remove('talk', 'cheer'), Math.min(2800, 700 + t.length * 32));
}
const line = k => { const a = SAY[cfg.tone][k] || SAY.lucu[k] || ['']; return a[Math.random() * a.length | 0]; };
$('masName').textContent = cfg.mascot.toUpperCase();
$('mas').onclick = () => { say(line('poke'), 'cheer'); sfx('tap'); buzz(10); };

/* ===== Navigasi ===== */
const ORDER = ['start', 'profile', 'quest', 'ach'].concat(cfg.quiz.length ? ['quiz'] : [], ['fly', 'punch', 'cake', 'chest']); let cur = null;
const nx = n => ORDER[ORDER.indexOf(n) + 1];
ORDER.forEach(() => $('dots').appendChild(document.createElement('i')));
function go(n) {
  stopGames();
  if (cur) $('s_' + cur).classList.remove('active');
  cur = n; document.body.classList.toggle('booting', n === 'load'); $('s_' + n).classList.add('active');
  const i = ORDER.indexOf(n);
  [...$('dots').children].forEach((d, k) => { d.className = k === i ? 'on' : k < i ? 'done' : ''; });
  $('back').classList.toggle('inv', !(i > 0)); updateFab(); $('sfxBtn').classList.toggle('inv', n === 'load');
  if (n === 'profile') showProfile(); if (n === 'quest') showQuest(); if (n === 'ach') resetAch(); if (n === 'quiz') { qz = 0; showQuiz(); }
  if (n === 'fly') resetFly(); if (n === 'punch') resetPunch(); if (n === 'cake') resetCake(); if (n === 'chest') resetChest();
  if (n !== 'load') { say(line(n)); track('step'); flyby(); }
  const h = $('s_' + n).querySelector('h2,#t_start'); if (h) h.focus({preventScroll: true});
}
$('back').onclick = () => { const i = ORDER.indexOf(cur); if (i > 0) go(ORDER[i - 1]); };
document.querySelectorAll('[data-next]').forEach(b => b.onclick = () => go(nx(b.dataset.next)));

/* ===== Loading ===== */
(function boot() {
  const t0 = performance.now(), MIN = reduce ? 400 : 1500; let ready = false, done = false;
  const f = document.fonts && document.fonts.load ? Promise.all([document.fonts.load('20px Bangers'), document.fonts.load('800 14px Nunito')].map(p => p.catch(() => {}))) : Promise.resolve();
  Promise.race([f, new Promise(r => setTimeout(r, 3000))]).then(() => ready = true);
  (function tick(t) {
    const p = Math.min(1, (t - t0) / MIN), s = ready ? p : Math.min(p, .9);
    $('lbar').style.width = s * 100 + '%'; $('lp').textContent = Math.round(s * 100);
    if (s >= 1) { if (!done) { done = true; setTimeout(() => go('start'), 250); } return; }
    requestAnimationFrame(tick);
  })(t0);
})();

/* ===== Musik: YouTube via postMessage; Spotify = pemutar tersemat ===== */
const YT = cfg.music.provider === 'youtube';
const M = {ready: false, plain: false, playing: false, pend: false, state: -1, hs: 0, to: 0, wt: 0};
const yf = () => $('ytFrame'), send = o => { try { yf().contentWindow.postMessage(JSON.stringify(o), '*'); } catch (e) {} };
const cmd = f => send({event: 'command', func: f, args: []});
function setPlay(on) { M.playing = on; $('disc').classList.toggle('playing', on); $('fab').textContent = on ? '❚❚' : '♪'; if (on) { $('msg').textContent = ''; M.pend = false; } }
function updateFab() { $('fab').classList.toggle('inv', !(YT && cur && cur !== 'load' && !M.plain)); }
function plain() {
  if (M.ready || M.plain) return; M.plain = true; M.pend = false; clearInterval(M.hs); clearTimeout(M.to);
  const h = $('ytHost'); if (h) h.remove(); updateFab();
  const m = $('msg'); m.textContent = 'Lagu tidak bisa diputar di sini. ';
  const a = document.createElement('a'); a.href = cfg.music.open; a.target = '_blank'; a.rel = 'noopener'; a.textContent = 'Buka di YouTube'; m.appendChild(a);
}
if (YT) {
  const ready = () => { if (M.ready) return; M.ready = true; clearInterval(M.hs); clearTimeout(M.to); updateFab(); if (M.pend) { M.pend = false; cmd('playVideo'); } };
  addEventListener('message', e => {
    if (!/^https:\/\/www\.youtube(-nocookie)?\.com$/.test(e.origin) || !yf() || e.source !== yf().contentWindow) return;
    let d = e.data; if (typeof d === 'string') { try { d = JSON.parse(d); } catch (x) { return; } } if (!d || typeof d !== 'object') return;
    if (d.event === 'onError') return plain();
    if (['onReady', 'initialDelivery', 'infoDelivery', 'onStateChange'].includes(d.event)) ready();
    const st = d.event === 'onStateChange' ? d.info : (d.info && d.info.playerState);
    if (typeof st === 'number') { M.state = st; if (st === 1) setPlay(true); else if (st === 0 || st === 2) setPlay(false); }
  });
  const hs = () => send({event: 'listening', id: 1, channel: 'widget'}); hs(); M.hs = setInterval(hs, 350);
  setTimeout(() => clearInterval(M.hs), 10000); M.to = setTimeout(plain, 9000);
}
function toggleMusic() {
  if (!YT) { $('msg').textContent = 'Ketuk tombol putar pada pemutar Spotify untuk mendengarkan.'; return; }
  if (M.plain) return;
  if (!M.ready) { M.pend = true; $('msg').textContent = 'Menyiapkan lagu, sebentar ya…'; return; }
  cmd(M.state === 1 || M.state === 3 ? 'pauseVideo' : 'playVideo');
  clearTimeout(M.wt); M.wt = setTimeout(() => { if (!M.playing) $('msg').textContent = 'Belum berbunyi? Ketuk sekali lagi.'; }, 3500);
}
$('disc').onclick = toggleMusic; $('fab').onclick = toggleMusic;

/* ===== Start & kartu pahlawan ===== */
$('forwho').textContent = 'Untuk ' + cfg.recipient + (cfg.sender ? ' · dari ' + cfg.sender : '');
if (cfg.songNote) { $('note').textContent = cfg.songNote; $('note').classList.remove('hidden'); }
$('bStart').onclick = () => { buzz(20); sfx('ok'); track('start'); go('profile'); };
function showProfile() {
  $('pname').textContent = cfg.recipient;
  const L = $('lvl'), end = cfg.age;
  if (end > 0) { const t0 = performance.now(); (function f(t) { const k = Math.min(1, (t - t0) / (reduce ? 1 : 1100)); L.textContent = 'LEVEL ' + Math.round(end * k); if (k < 1) requestAnimationFrame(f); })(t0); }
  else L.textContent = 'LEVEL UP!';
  const box = $('stats'); box.innerHTML = '';
  cfg.stats.forEach(s => { const r = document.createElement('div'); r.className = 'stat'; r.innerHTML = '<span></span><div class="tr"><i></i></div><b>' + s.v + '</b>'; r.firstChild.textContent = s.k; box.appendChild(r); });
  setTimeout(() => [...box.querySelectorAll('.tr i')].forEach((el, i) => el.style.width = cfg.stats[i].v + '%'), 80);
}

/* ===== Panel komik (foto) ===== */
const FALL = ['💥', '🦸', '🏙️', '⚡'], CAPS = ['Misi selesai!', 'Aksi pertama', 'Momen langka', 'Markas kita'];
let qi = 0; const qItems = () => cfg.photos.length ? cfg.photos : FALL.map(e => ({emoji: e}));
function paintQuest() {
  const items = qItems(), p = items[qi], b = $('qbox'); b.innerHTML = '';
  if (p.url) { const im = new Image(); im.alt = 'Kenangan'; im.decoding = 'async'; im.src = p.url; im.onerror = () => { im.remove(); b.insertBefore(document.createTextNode('📷'), b.firstChild); }; b.appendChild(im); } else b.textContent = p.emoji;
  const c = document.createElement('div'); c.className = 'qcap'; c.textContent = p.caption || CAPS[qi % CAPS.length]; b.appendChild(c);
  $('qn').textContent = 'EPISODE ' + (qi + 1) + ' / ' + items.length;
  b.classList.remove('sw'); void b.offsetWidth; b.classList.add('sw');
}
function showQuest() { qi = 0; paintQuest(); }
$('qbox').onclick = () => { if (qItems().length < 2) return; buzz(10); sfx('tap'); qi = (qi + 1) % qItems().length; paintQuest(); };

/* ===== Kekuatan super ===== */
let unlocked = 0;
function resetAch() {
  unlocked = 0; const g = $('ag'); g.innerHTML = ''; $('bAch').classList.add('hidden'); $('ac').textContent = 'Tap kartu untuk membuka kekuatan.';
  cfg.reasons.forEach(r => {
    const b = document.createElement('button'); b.type = 'button'; b.className = 'ac'; b.textContent = '🔒 ???';
    b.onclick = () => { if (b.classList.contains('on')) return; b.classList.add('on'); b.textContent = '⚡ ' + r; buzz(15); sfx('unlock'); unlocked++;
      $('ac').textContent = unlocked + ' / ' + cfg.reasons.length + ' terbuka';
      if (unlocked >= cfg.reasons.length) { $('bAch').classList.remove('hidden'); confetti(30); flyby(); say(line('right'), 'cheer'); } };
    g.appendChild(b);
  });
}

/* ===== Quiz ===== */
let qz = 0;
function showQuiz() {
  const q = cfg.quiz[qz]; $('qq').textContent = q.q; $('qno').textContent = 'SOAL ' + (qz + 1) + ' / ' + cfg.quiz.length; $('qf').textContent = '';
  const o = $('qo'); o.innerHTML = '';
  [q.c].concat(q.w).sort(() => Math.random() - .5).forEach(t => {
    const b = document.createElement('button'); b.type = 'button'; b.className = 'opt'; b.textContent = t;
    b.onclick = () => {
      if (t === q.c) {
        o.querySelectorAll('.opt').forEach(x => x.disabled = true); b.classList.add('ok'); $('qf').textContent = q.f || 'Benar!'; sfx('ok'); say(line('right'), 'cheer'); confetti(16); buzz(20);
        setTimeout(() => { if (cur !== 'quiz') return; qz++; if (qz < cfg.quiz.length) showQuiz(); else go(nx('quiz')); }, 1500);
      } else { b.disabled = true; b.classList.add('bad'); sfx('bad'); say(line('wrong')); buzz(40); }
    };
    o.appendChild(b);
  });
}

/* ===== Game 1: Selamatkan Kota (terbang, kumpulkan bintang, hindari meteor) ===== */
const FA = $('garea'), GH = $('gh'), FD = 20000; let G = {}, pT = 0, P = {};
function stopGames() { if (G.raf) cancelAnimationFrame(G.raf); G.on = 0; clearInterval(pT); }
const hearts = () => $('fLv').textContent = '❤️'.repeat(G.lv) + '🖤'.repeat(3 - G.lv);
const putHero = () => GH.style.transform = 'translateY(' + G.y + 'px)';
function resetFly() {
  stopGames(); FA.querySelectorAll('.it').forEach(e => e.remove()); G = {on: 0, sc: 0, lv: 3, items: []};
  G.y = G.ty = FA.clientHeight / 2 - 28; putHero(); hearts(); $('fSc').textContent = '0'; $('fBar').style.width = '100%'; $('fRes').textContent = '';
  $('fGoWrap').classList.remove('hidden'); $('bFly').classList.add('hidden'); $('fAgain').classList.add('hidden'); $('fHint').classList.remove('hidden');
}
FA.addEventListener('pointermove', e => { if (G.on) G.ty = clamp(e.clientY - FA.getBoundingClientRect().top - 28, 0, FA.clientHeight - 56); });
FA.addEventListener('pointerdown', e => { if (G.on) G.ty = clamp(e.clientY - FA.getBoundingClientRect().top - 28, 0, FA.clientHeight - 56); });
$('fGo').onclick = () => { $('fGoWrap').classList.add('hidden'); $('fHint').classList.add('hidden'); G.on = 1; G.t0 = G.sp = G.l = performance.now(); sfx('ok'); G.raf = requestAnimationFrame(floop); };
function floop(t) {
  if (!G.on) return; const dt = Math.min(40, t - G.l), W = FA.clientWidth, H = FA.clientHeight, k = 1 - (t - G.t0) / FD; G.l = t;
  $('fBar').style.width = Math.max(0, k * 100) + '%';
  G.y += (G.ty - G.y) * Math.min(1, dt * .014); putHero();
  if (t - G.sp > 680) {
    G.sp = t; const el = document.createElement('div'), star = Math.random() < .62; el.className = 'it'; el.textContent = star ? '⭐' : '☄️'; FA.appendChild(el);
    G.items.push({el, star, x: W, y: rnd(6, H - 44), v: W / 1500 * rnd(.9, 1.25)});
  }
  G.items.forEach(it => {
    it.x -= it.v * dt; it.el.style.transform = 'translate(' + it.x + 'px,' + it.y + 'px)';
    if (!it.dead && Math.abs(it.x + 17 - W * .12 - 28) < 30 && Math.abs(it.y + 17 - G.y - 28) < 30) {
      it.dead = 1;
      if (it.star) { G.sc++; $('fSc').textContent = G.sc; sfx('ok'); buzz(8); }
      else { G.lv--; hearts(); sfx('bad'); buzz(40); FA.classList.remove('shk'); void FA.offsetWidth; FA.classList.add('shk'); }
    }
  });
  G.items = G.items.filter(it => { if (it.dead || it.x < -40) { it.el.remove(); return false; } return true; });
  if (k <= 0 || G.lv <= 0) return endFly();
  G.raf = requestAnimationFrame(floop);
}
function endFly() {
  G.on = 0; const s = G.sc, r = s >= 14 ? 'S' : s >= 9 ? 'A' : s >= 5 ? 'B' : 'C';
  state.rank = r; state.score = s; $('fRes').textContent = '⭐ ' + s + ' · RANK ' + r;
  $('bFly').classList.remove('hidden'); $('fAgain').classList.remove('hidden'); sfx('win'); confetti(r === 'C' ? 0 : r === 'B' ? 25 : 50); buzz(60);
  say(cfg.tone === 'lucu' ? (r === 'S' ? 'Rank S! Kota resmi aman berkatmu.' : r === 'C' ? 'Rank C. Meteornya licin, ya.' : 'Lumayan! Kota selamat.') : (r === 'C' ? 'Tidak apa-apa, yang penting senang.' : 'Hebat! Kamu terbang dengan indah.'), 'cheer');
}
$('fAgain').onclick = resetFly;

/* ===== Game 2: Hajar Penjahat (tap cepat, efek POW!) ===== */
function resetPunch() {
  stopGames(); P = {hp: 100, on: 0, over: 0}; $('vBar').style.width = '100%'; $('pBar').style.width = '100%'; $('vil').className = 'vil'; $('pRes').textContent = '';
  $('bPunch').classList.add('hidden'); $('pAgain').classList.add('hidden'); $('pHint').textContent = 'Tap penjahatnya sekuat tenaga selama 10 detik!';
}
$('vil').onclick = () => {
  if (P.over) return;
  if (!P.on) { P.on = 1; const t0 = performance.now(); pT = setInterval(() => { const k = Math.max(0, 1 - (performance.now() - t0) / 10000); $('pBar').style.width = k * 100 + '%'; if (k <= 0) endPunch(false); }, 80); }
  P.hp -= 3.5; $('vBar').style.width = Math.max(0, P.hp) + '%'; sfx('tap'); buzz(10);
  const v = $('vil'), h = $('ph'), s = document.createElement('span'); s.className = 'pow'; s.textContent = ['POW!', 'BAM!', 'ZAP!', 'WHAM!'][Math.random() * 4 | 0];
  s.style.left = rnd(35, 62) + '%'; s.style.top = rnd(8, 50) + '%'; $('parea').appendChild(s); setTimeout(() => s.remove(), 560);
  [v, h].forEach((e, i) => { const c = i ? 'lunge' : 'hit'; e.classList.remove(c); void e.offsetWidth; e.classList.add(c); });
  if (P.hp <= 0) endPunch(true);
};
function endPunch(ko) {
  clearInterval(pT); P.over = 1; $('vil').classList.add(ko ? 'ko' : 'run'); $('pRes').textContent = ko ? 'VILLAIN KO!' : 'PENJAHAT KABUR!';
  $('bPunch').classList.remove('hidden'); $('pAgain').classList.remove('hidden'); sfx('win'); confetti(ko ? 60 : 15); buzz(60);
  say(cfg.tone === 'lucu' ? (ko ? 'KO! Penjahatnya minta ampun.' : 'Dia kabur, tapi nyalinya ciut!') : (ko ? 'Hebat, penjahatnya kalah!' : 'Tidak apa-apa, dia sudah kapok.'), 'cheer');
}
$('pAgain').onclick = resetPunch;

/* ===== Lilin angka umur ===== */
let lit = 0, micStop = null;
function resetCake() {
  if (micStop) micStop(); const d = $('cdl'); d.innerHTML = ''; $('bCake').classList.add('hidden'); $('mic').classList.remove('hidden'); $('dark').style.opacity = 0;
  $('cmsg').textContent = 'Ketuk lilin untuk memadamkan, atau tiup beneran lewat mikrofon.';
  const digits = cfg.age > 0 ? String(cfg.age).slice(0, 3).split('') : ['', '', '']; lit = digits.length;
  digits.forEach((g, i) => {
    const b = document.createElement('button'); b.type = 'button'; b.className = 'cd'; b.setAttribute('aria-label', 'Lilin ' + (i + 1));
    b.innerHTML = '<span class="fl">🔥</span><span class="dg">' + (g || '♥') + '</span>'; b.onclick = () => snuff(b); d.appendChild(b);
  });
}
function snuff(b) { if (b.classList.contains('off')) return; b.classList.add('off'); buzz(20); sfx('tap'); if (--lit <= 0) allOut(); }
function allOut() {
  if (micStop) micStop(); $('mic').classList.add('hidden'); document.querySelectorAll('#cdl .cd').forEach(b => b.classList.add('off')); lit = 0;
  const dk = $('dark'); dk.style.opacity = reduce ? 0 : .93; $('cmsg').textContent = 'Buat permintaanmu…';
  setTimeout(() => { dk.style.opacity = 0; if (cur !== 'cake') return; $('cmsg').textContent = 'Permintaanmu sudah terbang ke langit 🌟'; $('bCake').classList.remove('hidden'); confetti(80); flyby(); sfx('win'); say(line('win'), 'cheer'); }, reduce ? 0 : 1300);
}
$('mic').onclick = async () => {
  if (micStop) return;
  try {
    const st = await navigator.mediaDevices.getUserMedia({audio: true}), ac = new (window.AudioContext || window.webkitAudioContext)(), an = ac.createAnalyser(); an.fftSize = 512;
    ac.createMediaStreamSource(st).connect(an); const buf = new Uint8Array(an.fftSize); let loud = 0, run = true;
    micStop = () => { run = false; st.getTracks().forEach(t => t.stop()); ac.close().catch(() => {}); micStop = null; };
    $('cmsg').textContent = 'Mikrofon aktif. Tiup ke arah HP-mu!'; say(cfg.tone === 'lucu' ? 'Tarik napas dalam-dalam… TIUP!' : 'Tarik napas, lalu tiup pelan.');
    (function tick() {
      if (!run) return; if (cur !== 'cake') return micStop();
      an.getByteTimeDomainData(buf); let s = 0; for (const v of buf) { const x = (v - 128) / 128; s += x * x; }
      loud = Math.sqrt(s / buf.length) > .16 ? loud + 1 : Math.max(0, loud - 1);
      if (loud > 9) { allOut(); return; } requestAnimationFrame(tick);
    })();
  } catch (e) { $('cmsg').textContent = 'Mikrofon tidak aktif. Ketuk lilinnya saja ya.'; micStop = null; }
};

/* ===== Kapsul hadiah ===== */
$('wan').textContent = cfg.sender || 'dia'; $('wish').textContent = cfg.wish; $('paper').textContent = cfg.letter;
if (cfg.whatsapp) $('wa').classList.remove('hidden');
$('wa').addEventListener('click', () => { $('wa').href = 'https://wa.me/' + cfg.whatsapp + '?text=' + encodeURIComponent('Makasih ya buat kejutannya! 🎂 — ' + cfg.recipient); track('wa_click'); });
if (cfg.voucher) {
  const v = cfg.voucher; $('vtT').textContent = '🎟 ' + v.title.toUpperCase(); $('vtV').textContent = v.value; $('vtN').textContent = v.note;
  if (!v.value) $('vtV').classList.add('hidden'); if (!v.note) $('vtN').classList.add('hidden');
  if (v.code) { $('vtC').textContent = v.code; $('vtCw').classList.remove('hidden'); }
  $('vtU').textContent = v.until ? 'Berlaku sampai ' + v.until : ''; if (!v.until) $('vtU').classList.add('hidden'); $('vt').classList.remove('hidden');
  $('vtCopy').onclick = () => { try { navigator.clipboard.writeText(v.code); $('vtCopy').textContent = 'TERSALIN'; setTimeout(() => $('vtCopy').textContent = 'SALIN', 1600); } catch (e) {} };
}
function resetChest() { $('chest').classList.remove('hidden'); $('chint').classList.remove('hidden'); $('loot').classList.add('hidden'); $('chT').textContent = 'KAPSUL HADIAH'; }
$('chest').onclick = () => {
  buzz(40); confetti(90); flyby(); sfx('chest'); track('done'); $('chest').classList.add('hidden'); $('chint').classList.add('hidden');
  $('chT').textContent = 'HADIAH DIDAPAT!'; $('loot').classList.remove('hidden'); $('paper').scrollTop = 0; say(line('win'), 'cheer');
};
$('again').onclick = () => go('start');

/* ===== Kartu ucapan (PNG yang bisa disimpan / dibagikan) ===== */
function wrapText(g, text, x, y, maxW, lh, maxLines) {
  const words = String(text).split(/\s+/); let ln = '', n = 0;
  for (let i = 0; i < words.length; i++) {
    const t = ln ? ln + ' ' + words[i] : words[i];
    if (g.measureText(t).width > maxW && ln) { g.fillText(ln, x, y); y += lh; ln = words[i]; if (++n >= maxLines) return y; } else ln = t;
  }
  g.fillText(ln, x, y); return y + lh;
}
function makeCard() {
  const css = getComputedStyle(document.documentElement), col = n => css.getPropertyValue(n).trim(), c = document.createElement('canvas'); c.width = 1080; c.height = 1350;
  const g = c.getContext('2d'), A = col('--a'), B = col('--b'), S1 = col('--s1'), S2 = col('--s2'), hd = s => s + 'px Bangers, Impact, sans-serif';
  g.textAlign = 'center'; const bg = g.createLinearGradient(0, 0, 0, 1350); bg.addColorStop(0, S1); bg.addColorStop(1, S2); g.fillStyle = bg; g.fillRect(0, 0, 1080, 1350);
  g.fillStyle = 'rgba(0,0,0,.14)'; for (let x = 0; x < 1080; x += 28) for (let y = 0; y < 1350; y += 28) { g.beginPath(); g.arc(x, y, 3, 0, 7); g.fill(); }
  g.fillStyle = '#fff7e0'; g.fillRect(70, 90, 940, 1170); g.lineWidth = 12; g.strokeStyle = '#111'; g.strokeRect(70, 90, 940, 1170);
  g.fillStyle = A; g.fillRect(70, 90, 940, 150); g.strokeRect(70, 90, 940, 150);
  g.fillStyle = '#fff'; g.font = hd(96); g.fillText('SUPER BIRTHDAY!', 540, 205);
  g.font = '170px serif'; g.fillStyle = '#111'; g.fillText('🦸', 540, 470);
  g.fillStyle = A; g.font = hd(cfg.age > 0 ? 150 : 110); g.fillText(cfg.age > 0 ? 'LEVEL ' + cfg.age : 'LEVEL UP!', 540, 640);
  g.fillStyle = '#111'; g.font = '800 64px Nunito, system-ui, sans-serif'; wrapText(g, cfg.recipient, 540, 740, 820, 76, 2);
  g.fillStyle = '#3a3a4a'; g.font = '600 40px Nunito, system-ui, sans-serif'; wrapText(g, cfg.wish, 540, 870, 780, 56, 4);
  if (state.rank) { g.fillStyle = B; g.strokeStyle = '#111'; g.lineWidth = 8; g.font = hd(70); g.strokeText('RANK ' + state.rank + ' PENYELAMAT KOTA', 540, 1100); g.fillText('RANK ' + state.rank + ' PENYELAMAT KOTA', 540, 1100); }
  g.fillStyle = A; g.font = hd(56); g.fillText(cfg.sender ? 'DARI ' + cfg.sender.toUpperCase() : 'HAPPY BIRTHDAY!', 540, 1200);
  return c;
}
$('saveCard').onclick = () => {
  track('card_saved');
  makeCard().toBlob(b => {
    if (!b) return; const f = new File([b], 'kartu-ulang-tahun.png', {type: 'image/png'});
    if (navigator.canShare && navigator.canShare({files: [f]})) { navigator.share({files: [f], title: 'Kartu ulang tahun'}).catch(() => {}); return; }
    const a = document.createElement('a'); a.href = URL.createObjectURL(b); a.download = 'kartu-ulang-tahun.png'; document.body.appendChild(a); a.click(); a.remove(); setTimeout(() => URL.revokeObjectURL(a.href), 4000);
  }, 'image/png');
};

/* ===== Panel demo ===== */
if (cfg.demo) {
  const bar = $('demoBar'); bar.classList.remove('hidden');
  const sync = () => bar.querySelectorAll('button').forEach(b => b.classList.toggle('on', b.dataset.th ? b.dataset.th === cfg.theme : b.dataset.tn === cfg.tone));
  bar.querySelectorAll('button').forEach(b => b.onclick = () => {
    if (b.dataset.th) { cfg.theme = b.dataset.th; document.documentElement.dataset.theme = cfg.theme; }
    if (b.dataset.tn) { cfg.tone = b.dataset.tn; say(line(cur === 'load' ? 'start' : cur)); }
    sync();
  });
  sync();
}

say(line('start')); go('load');
</script>
</body>
</html>