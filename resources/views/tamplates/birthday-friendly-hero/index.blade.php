@php
    /*
    | Template ulang tahun cowok: "FRIENDLY HERO" (komik Spider-Man / pahlawan lingkungan sekitar, 3 gaya)
    | custom_fields: hero_style (friendly|verse|noir), hero_name, villain_name, weakness, catchphrase, age,
    |   reasons, photo_captions, tone (lucu|tulus), song_url (YouTube), song_note, quiz1..3_question/_correct/_wrong(pisah |)/_feedback
    | Standar: sender_name, recipient_name, gift_title, message_content (surat), media_gallery, whatsapp_number
    | Opsional: $trackUrl. Tanpa personalisasi = MODE DEMO (ganti gaya & nada di panel).
    | Alur: Cover > Origin (foto) > Kekuatan & Kelemahan > Misi (game) > Boss > Power-up (lilin) > Finale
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
        return asset('uploads/' . preg_replace('#^(public/|uploads/|storage/)#', '', $u));
    };
    $cc = $arr(data_get($p, 'component_configs'));
    $cf = $arr($cc['custom_fields'] ?? []);
    $pick = fn ($k, $d = '') => filled($cf[$k] ?? null) ? $cf[$k] : $d;

    $wa = preg_replace('/\D+/', '', (string) ($cc['whatsapp_number'] ?? ($demo ? '6281395122015' : '')));
    if (str_starts_with($wa, '0')) { $wa = '62' . substr($wa, 1); }

    $age = $demo ? 24 : (int) preg_replace('/\D+/', '', (string) $pick('age', '0'));
    $style = in_array($h = strtolower((string) $pick('hero_style', 'friendly')), ['friendly', 'verse', 'noir'], true) ? $h : 'friendly';
    $tone = $demo ? 'lucu' : (str_contains(strtolower((string) $pick('tone', 'lucu')), 'tulus') ? 'tulus' : 'lucu');
    $heroName = trim((string) $pick('hero_name', $demo ? 'Friendly Spidey' : '')) ?: '';
    $villain = trim((string) $pick('villain_name', 'Dr. Mager')) ?: 'Dr. Mager';
    $weak = trim((string) $pick('weakness', $demo ? 'Tumbang kalau disuruh pilih tempat makan' : '')) ?: 'Gampang ngantuk';
    $catch = trim((string) $pick('catchphrase', $demo ? 'Tetap ramah di setiap patroli!' : '')) ?: 'Semoga semua targetmu tercapai tahun ini.';

    if ($demo) {
        $photos = [
            ['url' => 'https://images.unsplash.com/photo-1534809027769-b00d750a6bac?auto=format&fit=crop&w=700&q=70', 'caption' => 'Patroli sore di sudut kota favorit.'],
            ['url' => 'https://images.unsplash.com/photo-1635805737707-575885ab0820?auto=format&fit=crop&w=700&q=70', 'caption' => 'Misi paling seru selalu bareng kamu.'],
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

    $reasons = array_slice($lines($cf['reasons'] ?? []), 0, 8) ?: ['Selalu ada saat dibutuhkan', 'Humor receh yang bikin suasana cair', 'Refleks cepat kasih kabar', 'Pendengar terbaik'];
    $letter = $demo ? "Selamat ulang tahun!\n\nTerima kasih sudah jadi pahlawan lingkungan sekitar yang paling hangat dan seru. Semoga tahun ini kekuatanmu makin naik, rezekimu lancar, dan selalu sehat.\n\nPS: jangan lupa klaim voucher traktirannya 😄" : (data_get($p, 'message_content') ?: 'Selamat ulang tahun! Semoga semua targetmu tercapai tahun ini.');

    $quiz = [];
    for ($i = 1; $i <= 3; $i++) {
        $q = trim((string) ($cf["quiz{$i}_question"] ?? '')); $c = trim((string) ($cf["quiz{$i}_correct"] ?? ''));
        $w = array_slice(array_values(array_filter(array_map('trim', explode('|', (string) ($cf["quiz{$i}_wrong"] ?? ''))), 'strlen')), 0, 2);
        if ($q !== '' && $c !== '' && $w) $quiz[] = ['q' => $q, 'c' => $c, 'w' => $w, 'f' => trim((string) ($cf["quiz{$i}_feedback"] ?? ''))];
    }
    if ($demo) $quiz = [['q' => 'Apa kelemahan utama pahlawan ini?', 'c' => 'Bingung milih tempat makan', 'w' => ['Takut kucing', 'Alergi libur'], 'f' => 'Spider-Sense akurat! Tepat sasaran!']];

    $ytParse = fn ($u) => preg_match('~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/|live/|v/))([A-Za-z0-9_-]{11})~i', trim((string) $u), $m) ? $m[1] : null;
    $ytId = $ytParse($demo ? '' : (string) $pick('song_url')) ?: $ytParse('https://youtu.be/i9WYZ49mH6Q');

    $ogTitle = data_get($p, 'gift_title') ?: 'Ada kejutan ulang tahun untukmu!';
    $ogImg = null;
    if (! $demo && ! empty($photos)) { $u0 = $photos[0]['url']; $ogImg = preg_match('#^https?://#', $u0) ? $u0 : url($u0); }
@endphp
<!DOCTYPE html>
<html lang="id" data-style="{{ $style }}">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="robots" content="noindex">
<meta name="referrer" content="strict-origin-when-cross-origin">
<meta name="theme-color" content="#dc2626">
<title>{{ $ogTitle }}</title>
<meta property="og:type" content="website">
<meta property="og:title" content="{{ $ogTitle }}">
<meta property="og:description" content="Ada kejutan ulang tahun untuk {{ data_get($p, 'recipient_name') ?: 'kamu' }}. Buka dan mainkan!">
@if($ogImg)<meta property="og:image" content="{{ $ogImg }}">@endif
<meta name="twitter:card" content="summary_large_image">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preconnect" href="https://www.youtube.com">
<link href="https://fonts.googleapis.com/css2?family=Bangers&family=Nunito:wght@600;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
<style>
:root{--hd:'Bangers',Impact,'Arial Narrow',sans-serif;--ui:'Nunito',system-ui,sans-serif;--top:54px;--nar:86px;--ink:#111;--cream:#fff7e0}
[data-style=friendly]{--a:#dc2626;--b:#facc15;--c:#1d4ed8;--on:#fff;--s1:#2563eb;--s2:#0f172a;--g1:#ef4444;--g2:#1e3a8a;--web:rgba(255,255,255,.16)}
[data-style=verse]{--a:#e11d48;--b:#22d3ee;--c:#7c3aed;--on:#fff;--s1:#c026d3;--s2:#090d16;--g1:#22d3ee;--g2:#f43f5e;--web:rgba(34,211,238,.22)}
[data-style=noir]{--a:#b91c1c;--b:#fde047;--c:#111827;--on:#fff;--s1:#1f2937;--s2:#030712;--g1:#991b1b;--g2:#111827;--web:rgba(255,255,255,.11)}
*{box-sizing:border-box;margin:0;padding:0;-webkit-tap-highlight-color:transparent}
html,body{height:100%;overflow:hidden;overscroll-behavior:none}
body{position:fixed;inset:0;font:800 15px var(--ui);color:#fff;background:linear-gradient(var(--s1),var(--s2));touch-action:manipulation}
body::before{content:'';position:fixed;inset:0;pointer-events:none;background:radial-gradient(rgba(0,0,0,.15) 1.6px,transparent 1.8px) 0 0/14px 14px}
.web-overlay{position:fixed;inset:0;pointer-events:none;z-index:2;background:radial-gradient(circle at 100% 0,transparent 0 70px,var(--web) 71px 72.5px,transparent 73.5px 140px,var(--web) 141px 142.5px,transparent 143.5px 210px,var(--web) 211px 212.5px,transparent 213.5px)}
.city{position:fixed;left:0;right:0;bottom:0;height:22dvh;background:rgba(0,0,0,.4);clip-path:polygon(0 100%,0 60%,6% 60%,6% 35%,12% 35%,12% 55%,18% 55%,18% 20%,25% 20%,25% 50%,32% 50%,32% 30%,40% 30%,40% 62%,47% 62%,47% 25%,54% 25%,54% 48%,61% 48%,61% 15%,68% 15%,68% 52%,75% 52%,75% 33%,83% 33%,83% 58%,90% 58%,90% 28%,96% 28%,96% 50%,100% 50%,100% 100%)}
.cl{position:fixed;left:-120px;width:90px;height:26px;border-radius:20px;background:#fff;opacity:.6;animation:drift 40s linear infinite}
.cl::before{content:'';position:absolute;left:18px;top:-14px;width:40px;height:40px;border-radius:50%;background:#fff}
.cl:nth-of-type(2){top:34%;animation-duration:55s;animation-delay:-20s;transform:scale(.7)}.cl:nth-of-type(1){top:16%}
@keyframes drift{to{translate:calc(100vw + 260px)}}
.hidden{display:none!important}.inv{visibility:hidden}
#ytHost{position:fixed;left:-9999px;top:0;width:256px;height:256px;opacity:0;pointer-events:none;overflow:hidden}
#ytHost iframe{width:100%;height:100%;border:0}
#conf{position:fixed;inset:0;width:100%;height:100%;z-index:80;pointer-events:none}
#dark{position:fixed;inset:0;z-index:78;background:#000;opacity:0;pointer-events:none;transition:opacity .5s}
#flash{position:fixed;inset:0;z-index:79;background:#fff;opacity:0;pointer-events:none}
#flash.go{animation:fl .7s ease-out}
@keyframes fl{0%{opacity:1}100%{opacity:0}}
.hs{display:block;width:100%;height:100%;overflow:visible}
#fly{position:fixed;left:0;top:30%;width:78px;height:78px;z-index:75;pointer-events:none;opacity:0}
#fly svg{transform:rotate(80deg)}
#fly::before{content:'';position:absolute;right:80%;top:42%;width:34vw;height:12px;border-radius:6px;background:linear-gradient(90deg,transparent,#fff)}
#fly.go{animation:fly 1.1s ease-in-out}
@keyframes fly{0%{transform:translate(-40vw,40px);opacity:1}100%{transform:translate(125vw,-110px);opacity:1}}

.top{position:fixed;top:0;left:0;right:0;z-index:70;height:calc(var(--top) + env(safe-area-inset-top,0px));padding:env(safe-area-inset-top,0px) 10px 0;display:grid;grid-template-columns:44px 1fr 44px;align-items:center;transition:opacity .4s}
body.booting .top{opacity:0;pointer-events:none}
.dots{display:flex;gap:5px;justify-content:center}
.dots i{width:18px;height:10px;border:2px solid var(--ink);border-radius:6px;background:rgba(255,255,255,.35)}
.dots i.done{background:var(--b)}.dots i.on{background:var(--a);transform:scale(1.2)}
.ib{width:42px;height:42px;border:3px solid var(--ink);border-radius:50%;background:var(--cream);color:var(--ink);font:800 16px var(--ui);cursor:pointer;display:grid;place-items:center;box-shadow:0 3px 0 var(--ink)}
.ib:active{transform:translateY(3px);box-shadow:none}

.step{position:absolute;z-index:10;left:0;right:0;top:calc(var(--top) + env(safe-area-inset-top,0px));bottom:calc(var(--nar) + env(safe-area-inset-bottom,0px));padding:0 18px;display:none;flex-direction:column;align-items:center;justify-content:center;gap:clamp(8px,1.7dvh,14px);text-align:center;min-height:0}
.step.active{display:flex;animation:in .45s cubic-bezier(.2,1.4,.4,1) both}
#s_load{top:0;bottom:0}
@keyframes in{from{opacity:0;transform:scale(.9) translateY(14px)}to{opacity:1;transform:none}}
h1,h2,.logo{font:400 clamp(28px,5.6dvh,42px)/1 var(--hd);letter-spacing:.04em;color:var(--b);-webkit-text-stroke:2px var(--ink);paint-order:stroke fill;text-shadow:3px 3px 0 var(--ink);text-wrap:balance}
h2:focus,h1:focus{outline:0}
.sub{font-size:14px;line-height:1.5;max-width:36ch;text-shadow:1px 1px 0 rgba(0,0,0,.6)}
.btn{border:3px solid var(--ink);border-radius:12px;cursor:pointer;font:400 clamp(18px,3dvh,22px) var(--hd);letter-spacing:.06em;padding:11px 22px;color:var(--on);background:var(--a);box-shadow:0 5px 0 var(--ink);text-decoration:none;display:inline-block;min-width:180px}
.btn:active{transform:translateY(4px);box-shadow:0 1px 0 var(--ink)}
.btn.alt{background:var(--b);color:var(--ink)}
.btn.ghost{background:var(--cream);color:var(--ink);min-width:0;padding:7px 14px;font-size:16px}
button:focus-visible,a:focus-visible{outline:3px solid #fff;outline-offset:3px}

/* narator komik */
.nar{position:fixed;left:0;right:0;bottom:0;z-index:30;height:calc(var(--nar) + env(safe-area-inset-bottom,0px));padding:0 12px env(safe-area-inset-bottom,0px);display:flex;align-items:center;gap:10px;pointer-events:none;transition:opacity .4s}
body.booting .nar{opacity:0}
.nav{flex:none;width:64px;height:64px;animation:bobY 2s ease-in-out infinite}
.nar.talk .nav{animation-duration:.5s}
@keyframes bobY{50%{transform:translateY(-6px) rotate(-3deg)}}
.nbox{flex:1;max-width:520px;background:#fde047;color:var(--ink);border:3px solid var(--ink);padding:8px 12px;font:800 13px/1.4 var(--ui);box-shadow:4px 4px 0 var(--ink)}
.nbox small{display:block;font:400 14px var(--hd);letter-spacing:.06em;color:var(--a)}
.eyes{transform-origin:60px 50px;animation:blink 4s infinite}
@keyframes blink{0%,94%,100%{transform:scaleY(1)}97%{transform:scaleY(.1)}}

.bar{width:min(300px,76vw);height:26px;border:4px solid var(--ink);border-radius:14px;background:var(--cream);overflow:hidden}
.bar i{display:block;height:100%;width:0;background:repeating-linear-gradient(-45deg,var(--a) 0 10px,var(--b) 10px 20px)}
.ldh{width:84px;height:84px;animation:hov 1.2s ease-in-out infinite}.ldh svg{transform:rotate(80deg)}
@keyframes hov{50%{transform:translate(8px,-10px)}}

/* cover */
.mag{width:min(340px,88vw);background:var(--cream);color:var(--ink);border:5px solid var(--ink);box-shadow:8px 8px 0 var(--ink);padding:0 0 12px;overflow:hidden}
.mag .iss{background:var(--a);color:var(--on);font:400 22px var(--hd);letter-spacing:.08em;padding:6px;border-bottom:5px solid var(--ink)}
.mag h1{font-size:clamp(30px,6.4dvh,46px);margin:8px 8px 0;color:var(--a);-webkit-text-stroke:2px var(--ink)}
.mag .bg{position:relative;margin:8px 12px;height:clamp(120px,26dvh,200px);border:4px solid var(--ink);background:repeating-conic-gradient(var(--g1) 0 10deg,var(--g2) 10deg 20deg);display:grid;place-items:center;overflow:hidden}
.bigh{width:clamp(100px,22dvh,170px);height:clamp(100px,22dvh,170px);animation:float 2.4s ease-in-out infinite}
.bigh.civ{--a:#94a3b8;--b:#e2e8f0;--c:#cbd5e1}
.bigh.pop{animation:popin .6s ease-out}
@keyframes float{50%{transform:translateY(-10px) rotate(3deg)}}
@keyframes popin{0%{transform:scale(.3) rotate(-30deg)}60%{transform:scale(1.25) rotate(8deg)}100%{transform:none}}
.mag .tag{font:800 13px var(--ui);padding:0 12px}
.disc{width:44px;height:44px;border-radius:50%;border:3px solid var(--ink);background:var(--b);font-size:20px;cursor:pointer;box-shadow:0 3px 0 var(--ink);animation:spin 5s linear infinite;animation-play-state:paused}
.disc.playing{animation-play-state:running}
@keyframes spin{to{transform:rotate(360deg)}}
.msg{font-size:12px;min-height:16px}.msg a{color:var(--b)}

/* origin */
.qbox{position:relative;width:min(290px,74vw);aspect-ratio:4/5;max-height:42dvh;border:5px solid var(--ink);background:var(--cream);cursor:pointer;display:grid;place-items:center;font-size:60px;overflow:hidden;transform:rotate(-2deg);box-shadow:7px 7px 0 var(--ink);clip-path:polygon(0 0,100% 2%,98% 100%,2% 98%)}
.qbox.sw{animation:swap .35s}
@keyframes swap{from{transform:rotate(6deg) scale(.88);opacity:.3}}
.qbox img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.qcap{position:absolute;left:0;top:0;max-width:86%;padding:6px 10px;background:#fde047;border:3px solid var(--ink);border-width:0 3px 3px 0;font:800 12px/1.35 var(--ui);color:var(--ink);text-align:left}
.qn{font:400 20px var(--hd);letter-spacing:.06em;text-shadow:2px 2px 0 var(--ink)}

/* kekuatan */
.ag{display:grid;grid-template-columns:1fr 1fr;gap:9px;width:100%;max-width:440px}
.ac{min-height:60px;padding:9px;border:3px solid var(--ink);border-radius:12px;background:rgba(255,255,255,.3);color:#fff;font:800 12px/1.4 var(--ui);cursor:pointer;text-align:left;box-shadow:0 3px 0 var(--ink)}
.ac.on{background:var(--cream);color:var(--ink);animation:pop .45s}
.ac.weak{grid-column:1/-1;border-style:dashed}.ac.weak.on{background:#fecaca}
@keyframes pop{40%{transform:scale(1.12) rotate(-3deg)}}

/* game */
.hud{display:flex;gap:14px;align-items:center;font:400 24px var(--hd);letter-spacing:.05em;text-shadow:2px 2px 0 var(--ink)}
.gbar{width:min(300px,76vw);height:14px;border:3px solid var(--ink);border-radius:8px;background:var(--cream);overflow:hidden}
.gbar i{display:block;height:100%;width:100%;background:var(--a)}
.garea{position:relative;width:min(420px,92vw);height:min(42dvh,320px);border:4px solid var(--ink);border-radius:16px;background:linear-gradient(var(--g1),var(--g2));overflow:hidden;touch-action:none;cursor:ns-resize;box-shadow:6px 6px 0 var(--ink)}
.garea.shk{animation:shake .35s}
.garea::after{content:'';position:absolute;left:0;right:0;bottom:0;height:22%;background:rgba(0,0,0,.25);clip-path:polygon(0 100%,0 50%,10% 50%,10% 15%,22% 15%,22% 60%,34% 60%,34% 25%,48% 25%,48% 55%,60% 55%,60% 10%,74% 10%,74% 50%,86% 50%,86% 30%,100% 30%,100% 100%)}
.gh{position:absolute;left:12%;top:0;width:56px;height:56px;z-index:3}.gh svg{transform:rotate(80deg)}
.it{position:absolute;left:0;top:0;font-size:34px;line-height:1;z-index:2;will-change:transform}
.gover{position:absolute;inset:0;z-index:5;display:grid;place-items:center;background:rgba(0,0,0,.25)}
.gres{font:400 22px var(--hd);letter-spacing:.05em;text-shadow:2px 2px 0 var(--ink);min-height:24px}
.acts{display:flex;flex-wrap:wrap;gap:8px;justify-content:center}
@keyframes shake{25%{transform:translateX(-7px)}75%{transform:translateX(7px)}}

/* boss */
.vil{border:0;background:none;font-size:clamp(80px,17dvh,130px);line-height:1;cursor:pointer;user-select:none;-webkit-user-select:none}
.vil.hit{animation:shake .25s}.vil.ko{animation:ko 1s ease-in forwards;pointer-events:none}
@keyframes ko{to{transform:translate(160px,-220px) rotate(720deg) scale(.2);opacity:0}}
.vname{font:400 22px var(--hd);letter-spacing:.06em;text-shadow:2px 2px 0 var(--ink)}
.pow{position:fixed;font:400 40px var(--hd);color:var(--b);-webkit-text-stroke:2px var(--ink);paint-order:stroke fill;text-shadow:3px 3px 0 var(--ink);pointer-events:none;z-index:60;animation:pw .6s ease-out forwards}
@keyframes pw{0%{transform:scale(.3) rotate(-12deg);opacity:1}100%{transform:scale(1.4) rotate(8deg) translateY(-26px);opacity:0}}
.qq{font:800 17px/1.4 var(--ui);max-width:30ch;text-shadow:1px 1px 0 #000}
.opts{display:flex;flex-direction:column;gap:9px;width:100%;max-width:340px}
.opt{border:3px solid var(--ink);border-radius:12px;background:var(--cream);color:var(--ink);font:800 15px var(--ui);padding:11px;cursor:pointer;box-shadow:0 4px 0 var(--ink)}
.opt.ok{background:#86efac}.opt.bad{background:#fca5a5;opacity:.7;animation:shake .35s}
.qf{font:800 13px var(--ui);min-height:18px}

/* lilin */
.eng{width:min(300px,76vw);height:22px;border:4px solid var(--ink);border-radius:12px;background:var(--cream);overflow:hidden}
.eng i{display:block;height:100%;width:0;background:linear-gradient(90deg,var(--b),var(--a));transition:width .5s}
.cdl{display:flex;gap:clamp(12px,4vw,22px);align-items:flex-end}
.cd{border:0;background:none;cursor:pointer;display:flex;flex-direction:column;align-items:center}
.cd .fl{font-size:clamp(24px,5dvh,38px);line-height:1;animation:flick .45s ease-in-out infinite alternate;transition:opacity .3s,transform .3s}
.cd .dg{min-width:clamp(46px,9dvh,64px);padding:6px;font:400 clamp(30px,6.5dvh,46px)/1 var(--hd);color:var(--on);background:var(--a);border:3px solid var(--ink);border-radius:8px;box-shadow:4px 4px 0 var(--ink)}
.cd.off .fl{opacity:0;transform:translateY(-8px) scale(.4);animation:none}
@keyframes flick{from{transform:rotate(-5deg) scale(1)}to{transform:rotate(5deg) scale(1.1)}}
.cake{font-size:clamp(56px,11dvh,90px);line-height:1}

/* finale */
.chest{border:0;background:none;font-size:clamp(76px,15dvh,110px);line-height:1;cursor:pointer;animation:bob 1.4s ease-in-out infinite}
@keyframes bob{50%{transform:translateY(-8px) rotate(-3deg)}}
.loot{width:100%;max-width:440px;flex:1;min-height:0;overflow-y:auto;display:flex;flex-direction:column;gap:10px;align-items:center;padding:4px 2px}
.wish{font:400 24px/1.15 var(--hd);letter-spacing:.04em;max-width:26ch;text-shadow:2px 2px 0 var(--ink)}
.paper{width:100%;max-height:34dvh;overflow-y:auto;text-align:left;white-space:pre-line;padding:14px;background:var(--cream);color:#2a2418;border:3px solid var(--ink);font:600 15px/1.65 var(--ui);box-shadow:5px 5px 0 var(--ink);flex:none}

.demobar{position:fixed;left:8px;top:calc(var(--top) + env(safe-area-inset-top,0px) + 2px);z-index:72;display:flex;flex-wrap:wrap;gap:4px;max-width:calc(100vw - 16px);padding:4px;background:rgba(0,0,0,.65)}
.demobar button{border:1px solid #fff;background:none;color:#fff;padding:3px 7px;font:800 10px var(--ui);cursor:pointer}
.demobar button.on{background:var(--b);color:#111}
@media (max-height:600px){:root{--top:48px}.btn{padding:8px 14px}.sub{font-size:13px}}
@media (prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:.01ms!important;animation-iteration-count:1!important;transition-duration:.01ms!important}}
</style>
</head>
<body class="booting">
<div class="web-overlay" aria-hidden="true"></div>
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><symbol id="hero" viewBox="0 0 120 120">
  <path d="M40 84Q18 76 12 52" stroke="#111" stroke-width="13" stroke-linecap="round" fill="none"/><path d="M40 84Q18 76 12 52" stroke="var(--a)" stroke-width="7" stroke-linecap="round" fill="none"/>
  <path d="M80 86Q102 82 108 62" stroke="#111" stroke-width="13" stroke-linecap="round" fill="none"/><path d="M80 86Q102 82 108 62" stroke="var(--a)" stroke-width="7" stroke-linecap="round" fill="none"/>
  <rect x="40" y="78" width="40" height="32" rx="14" fill="var(--c)" stroke="#111" stroke-width="4"/>
  <circle cx="60" cy="94" r="7" fill="var(--a)" stroke="#111" stroke-width="2.5"/>
  <circle cx="60" cy="50" r="30" fill="var(--a)" stroke="#111" stroke-width="4"/>
  <path d="M60 20V80M30 50H90M39 29L81 71M81 29L39 71" stroke="#111" stroke-width="1.6" opacity=".45"/>
  <g class="eyes">
    <path d="M35 46Q46 40 54 50Q45 57 35 53Z" fill="#fff" stroke="#111" stroke-width="3" stroke-linejoin="round"/>
    <path d="M85 46Q74 40 66 50Q75 57 85 53Z" fill="#fff" stroke="#111" stroke-width="3" stroke-linejoin="round"/>
  </g>
  <path d="M51 67Q60 74 69 67" stroke="#111" stroke-width="3" fill="none" stroke-linecap="round"/>
</symbol></svg>
<div id="ytHost" aria-hidden="true"><iframe id="ytFrame" title="Lagu" tabindex="-1" allow="autoplay; encrypted-media" referrerpolicy="strict-origin-when-cross-origin"></iframe></div>
<script>document.getElementById('ytFrame').src='https://www.youtube.com/embed/{{ $ytId }}?playsinline=1&rel=0&controls=0&modestbranding=1&loop=1&playlist={{ $ytId }}&enablejsapi=1&origin='+encodeURIComponent(location.origin);</script>
<i class="cl"></i><i class="cl"></i><div class="city" aria-hidden="true"></div>
<canvas id="conf" aria-hidden="true"></canvas>
<div id="dark" aria-hidden="true"></div><div id="flash" aria-hidden="true"></div>
<div id="fly" aria-hidden="true"><svg class="hs"><use href="#hero"/></svg></div>

<header class="top">
  <button class="ib inv" id="back" type="button" aria-label="Kembali">◀</button>
  <div class="dots" id="dots" aria-hidden="true"></div>
  <button class="ib inv" id="fab" type="button" aria-label="Putar atau jeda lagu">♪</button>
</header>

<section class="step" id="s_load" role="status">
  <div class="ldh"><svg class="hs"><use href="#hero"/></svg></div>
  <div class="logo" style="font-size:clamp(28px,6dvh,42px)">MENCETAK KOMIK…</div>
  <div class="bar"><i id="lbar"></i></div>
</section>

<section class="step" id="s_cover">
  <div class="mag">
    <div class="iss" id="iss"></div>
    <h1 id="hname" tabindex="-1"></h1>
    <div class="bg"><div class="bigh civ" id="bh"><svg class="hs"><use href="#hero"/></svg></div></div>
    <div class="tag" id="forwho"></div>
  </div>
  <button class="disc" id="disc" type="button" aria-label="Putar atau jeda lagu">🎵</button>
  <div class="msg" id="msg" role="status"></div>
  <button class="btn" id="bMorph" type="button">UBAH WUJUD!</button>
  <button class="btn alt hidden" id="bStart" type="button">MULAI MISI ▶</button>
</section>

<section class="step" id="s_origin">
  <h2 tabindex="-1">WEB OF MEMORIES</h2>
  <button class="qbox" id="qbox" type="button" aria-label="Lihat panel berikutnya"></button>
  <div class="qn" id="qn"></div>
  <button class="btn" data-next="origin" type="button">LANJUT ▶</button>
</section>

<section class="step" id="s_powers">
  <h2 tabindex="-1">KEKUATAN & KELEMAHAN</h2>
  <div class="ag" id="ag"></div>
  <div class="sub" id="ac">Tap kartu untuk membuka kekuatan.</div>
  <button class="btn hidden" id="bAch" data-next="powers" type="button">LANJUT ▶</button>
</section>

<section class="step" id="s_mission">
  <h2 tabindex="-1" id="mT"></h2>
  <div class="hud"><span id="fLv">❤️❤️❤️</span><span><span id="fIc">🕸️</span> <span id="fSc">0</span></span></div>
  <div class="gbar"><i id="fBar"></i></div>
  <div class="garea" id="garea">
    <div class="gh" id="gh"><svg class="hs"><use href="#hero"/></svg></div>
    <div class="gover" id="fGoWrap"><button class="btn" id="fGo" type="button">MULAI!</button></div>
  </div>
  <div class="sub" id="fHint">Geser jarimu naik-turun. Tangkap jaring/bonus, hindari rintangan selama 20 detik.</div>
  <div class="gres" id="fRes" role="status"></div>
  <div class="acts"><button class="btn hidden" id="bFly" data-next="mission" type="button">LANJUT ▶</button><button class="btn ghost hidden" id="fAgain" type="button">COBA LAGI</button></div>
</section>

<section class="step" id="s_boss">
  <h2 tabindex="-1">BOSS FIGHT!</h2>
  <div class="vname" id="vname"></div>
  <div class="gbar"><i id="vBar"></i></div>
  <button class="vil" id="vil" type="button" aria-label="Pukul villain">🦹</button>
  <div class="qq" id="qq"></div>
  <div class="opts" id="qo"></div>
  <div class="qf" id="qf" role="status"></div>
</section>

<section class="step" id="s_charge">
  <h2 tabindex="-1">ISI ENERGI!</h2>
  <div class="eng"><i id="eBar"></i></div>
  <div class="cdl" id="cdl"></div>
  <div class="cake" aria-hidden="true">🎂</div>
  <div class="sub" id="cmsg">Ketuk lilin untuk memadamkan, atau tiup beneran lewat mikrofon.</div>
  <div class="acts"><button class="btn alt" id="mic" type="button">🎤 TIUP BENERAN</button><button class="btn hidden" id="bCake" data-next="charge" type="button">BUKA HADIAH ▶</button></div>
</section>

<section class="step" id="s_finale">
  <h2 tabindex="-1" id="chT">HADIAH PAHLAWAN</h2>
  <button class="chest" id="chest" type="button" aria-label="Buka hadiah">🎁</button>
  <div class="sub" id="chint">Ketuk untuk membukanya.</div>
  <div class="loot hidden" id="loot">
    <div class="wish" id="wish"></div>
    <div class="paper" id="paper" tabindex="0"></div>
    <div class="acts">
      <button class="btn" id="saveCard" type="button">SIMPAN KARTU</button>
      <a class="btn alt hidden" id="wa" href="#" target="_blank" rel="noopener">KABARI <span id="wan"></span></a>
      <button class="btn ghost" id="again" type="button">MAIN LAGI</button>
    </div>
  </div>
</section>

<div class="nar" id="nar" aria-live="polite">
  <button class="nav" id="mas" type="button" aria-label="Narator" style="pointer-events:auto;border:0;background:none"><svg class="hs"><use href="#hero"/></svg></button>
  <div class="nbox"><small id="masName"></small><span id="bubTxt"></span></div>
</div>

<div class="demobar hidden" id="demoBar" role="group" aria-label="Pratinjau demo">
  <button type="button" data-st="friendly" class="on">Friendly</button><button type="button" data-st="verse">Verse</button><button type="button" data-st="noir">Noir</button>
  <button type="button" data-tn="lucu" class="on">Lucu</button><button type="button" data-tn="tulus">Tulus</button>
</div>

<script>
const cfg = {
  demo: {{ $J($demo) }}, style: {{ $J($style) }}, tone: {{ $J($tone) }},
  heroName: {{ $J($heroName) }}, villain: {{ $J($villain) }}, weak: {{ $J($weak) }}, catchp: {{ $J($catch) }},
  sender: {{ $J(data_get($p, 'sender_name') ?: ($demo ? 'Pengirim' : '')) }},
  recipient: {{ $J(data_get($p, 'recipient_name') ?: ($demo ? 'Spidey' : 'Pahlawan')) }},
  whatsapp: {{ $J($wa) }}, age: {{ $J($age) }}, reasons: {{ $J($reasons) }}, photos: {{ $J($photos) }},
  quiz: {{ $J($quiz) }}, letter: {{ $J($letter) }}, trackUrl: {{ $J($trackUrl) }}
};
const ST = {
  friendly: {n: 'FRIENDLY NEIGHBORHOOD', t: 'PATROLI KOTA!', g: ['🕸️', '🚕'], s: 'Asisten Lingkungan'},
  verse: {n: 'MULTIVERSE HERO', t: 'LINTAS DIMENSI!', g: ['🕷️', '🌀'], s: 'Pemantau Semesta'},
  noir: {n: 'NIGHT PATROL', t: 'JARING MALAM!', g: ['🔦', '🌧️'], s: 'Asisten Malam'}
};
const $ = id => document.getElementById(id), rnd = (a, b) => a + Math.random() * (b - a), clamp = (v, a, b) => Math.max(a, Math.min(b, v));
const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches, SMALL = innerWidth < 720;
const buzz = ms => { try { navigator.vibrate && navigator.vibrate(ms); } catch (e) {} };
const state = {rank: ''};
const heroTitle = () => cfg.heroName || ST[cfg.style].n;

function track(ev, extra) {
  if (!cfg.trackUrl) return;
  try {
    const body = JSON.stringify(Object.assign({event: ev, step: cur}, extra || {}));
    if (navigator.sendBeacon) navigator.sendBeacon(cfg.trackUrl, new Blob([body], {type: 'application/json'}));
    else fetch(cfg.trackUrl, {method: 'POST', body, keepalive: true, headers: {'Content-Type': 'application/json'}});
  } catch (e) {}
}

/* konfeti & efek visual */
const CV = $('conf'), cx = CV.getContext('2d'); let CW = 0, CH = 0, parts = [], raf = 0;
function sizeCV() { const d = SMALL ? 1 : Math.min(2, devicePixelRatio || 1); CW = innerWidth; CH = innerHeight; CV.width = CW * d; CV.height = CH * d; cx.setTransform(d, 0, 0, d, 0, 0); }
let rz = 0; addEventListener('resize', () => { clearTimeout(rz); rz = setTimeout(sizeCV, 150); }); sizeCV();
function confetti(n) {
  if (reduce || n <= 0) return; n = SMALL ? Math.ceil(n * .55) : n;
  const s = getComputedStyle(document.documentElement), cs = [s.getPropertyValue('--a').trim(), s.getPropertyValue('--b').trim(), s.getPropertyValue('--c').trim(), '#fff'];
  for (let i = 0; i < n && parts.length < (SMALL ? 200 : 450); i++) {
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
function flyby() { if (reduce) return; const f = $('fly'); f.style.top = rnd(16, 52) + '%'; f.classList.remove('go'); void f.offsetWidth; f.classList.add('go'); }
function flash() { if (reduce) return; const f = $('flash'); f.classList.remove('go'); void f.offsetWidth; f.classList.add('go'); }
function pow(x, y, t) {
  if (reduce) return;
  const el = document.createElement('div'); el.className = 'pow'; el.textContent = t || 'THWIP!';
  el.style.left = clamp(x, 24, CW - 90) + 'px'; el.style.top = clamp(y, 24, CH - 60) + 'px';
  document.body.appendChild(el); setTimeout(() => el.remove(), 620);
}

/* audio & youtube */
let AC = 0;
function ctx() { return AC = AC || new (AudioContext || webkitAudioContext)(); }
function tone(f, d, type, v) {
  if (reduce) return;
  try {
    const c = ctx(), o = c.createOscillator(), g = c.createGain();
    o.type = type || 'square'; o.frequency.value = f;
    g.gain.setValueAtTime(v || .06, c.currentTime);
    g.gain.exponentialRampToValueAtTime(.0001, c.currentTime + d);
    o.connect(g); g.connect(c.destination); o.start(); o.stop(c.currentTime + d);
  } catch (e) {}
}
const sfx = {
  tap: () => tone(520, .06, 'triangle', .05),
  ok: () => { tone(587, .08, 'triangle', .07); setTimeout(() => tone(880, .14, 'triangle', .08), 80); },
  bad: () => { tone(220, .12, 'sawtooth', .06); setTimeout(() => tone(150, .18, 'sawtooth', .06), 100); },
  boom: () => { tone(130, .25, 'sawtooth', .1); flash(); buzz(90); },
  win: () => { [523, 659, 784, 1046].forEach((n, i) => setTimeout(() => tone(n, .16, 'triangle', .08), i * 110)); }
};

const ytFrame = $('ytFrame'); let wantPlay = 0, playing = 0;
const ytCmd = (f, a) => { try { ytFrame.contentWindow.postMessage(JSON.stringify({event: 'command', func: f, args: a || []}), '*'); } catch (e) {} };
addEventListener('message', e => {
  if (e.source !== ytFrame.contentWindow) return;
  try {
    const d = typeof e.data === 'string' ? JSON.parse(e.data) : e.data;
    if (d.event === 'onReady' && wantPlay) ytCmd('playVideo');
    if (d.event === 'infoDelivery' && d.info && typeof d.info.playerState === 'number') {
      playing = d.info.playerState === 1; syncPlayUI();
    }
  } catch (err) {}
});
function syncPlayUI() {
  $('disc').classList.toggle('playing', playing);
  $('fab').textContent = playing ? '❚❚' : '♪';
}
function toggleMusic() {
  wantPlay = !playing ? 1 : 0;
  if (wantPlay) { ytCmd('unMute'); ytCmd('setVolume', [80]); ytCmd('playVideo'); playing = 1; }
  else { ytCmd('pauseVideo'); playing = 0; }
  syncPlayUI();
}
$('disc').onclick = $('fab').onclick = () => { sfx.tap(); toggleMusic(); };

/* narator & navigasi */
const LINES = {
  cover: {
    lucu: ['Patroli harian rehat dulu! Waktunya rayain ulang tahun pahlawan lingkungan sekitar.', 'Klik UBAH WUJUD dulu biar kostum pahlawannya resmi aktif!'],
    tulus: ['Selamat bertambah usia. Semoga setiap langkahmu selalu dijaga dan dimudahkan.', 'Tekan UBAH WUJUD lalu mulai ceritanya pelan-pelan ya.']
  },
  origin: {
    lucu: ['Ini arsip Web of Memories! Ketuk kotaknya buat pindah panel.', 'Ada foto yang bikin kangen nggak tuh?'],
    tulus: ['Setiap foto menyimpan cerita yang bikin hari-hari terasa lebih hangat.', 'Ketuk foto untuk melihat momen berikutnya.']
  },
  powers: {
    lucu: ['Buka semua kartu kekuatan—dan jangan lupa cek kelemahan recehnya!', 'Tap terus sampai semuanya kebuka.'],
    tulus: ['Hal-hal kecil tentangmu yang selalu bikin aku bersyukur.', 'Ketuk tiap kartu untuk membacanya satu per satu.']
  },
  mission: {
    lucu: ['Geser naik-turun, ambil jaring/bonus, hindari rintangannya!', 'Refleks pahlawan lingkungan sekitar diuji di sini!'],
    tulus: ['Nikmati permainannya dan kumpulkan poin sebanyak mungkin.', 'Geser pelan untuk mengarahkan pahlawan.']
  },
  boss: {
    lucu: [`${cfg.villain} muncul! Jawab kuisnya atau tap terus sampai KO!`, 'Ayo buktikan ingatanmu soal kita!'],
    tulus: ['Satu tantangan singkat sebelum masuk ke kejutan lilin.', 'Pilih jawaban yang paling tepat ya.']
  },
  charge: {
    lucu: ['Tiup lilinnya—bisa diketuk atau tiup beneran lewat mic!', 'Jangan lupa bikin permohonan dulu!'],
    tulus: ['Pejamkan mata sebentar, lalu padamkan lilinnya dengan doa terbaik.', 'Ketuk lilin atau gunakan tombol mikrofon.']
  },
  finale: {
    lucu: ['Kotak hadiah sudah siap dibuka! Jangan lupa kabari lewat WA!', 'Klaim hak traktirannya kalau ada ya 😄'],
    tulus: ['Ada pesan dan kejutan kecil yang sudah disiapkan untukmu.', 'Ketuk kotaknya untuk membuka isinya.']
  }
};
let talkTimer = 0;
function say(txt) {
  $('masName').textContent = ST[cfg.style].s.toUpperCase();
  $('bubTxt').textContent = txt;
  $('nar').classList.add('talk');
  clearTimeout(talkTimer);
  talkTimer = setTimeout(() => $('nar').classList.remove('talk'), 2200);
}
$('mas').onclick = () => {
  sfx.tap();
  const stName = STEPS[cur].replace('s_', '');
  const pool = (LINES[stName] && LINES[stName][cfg.tone]) || ['Semangat terus ya!'];
  say(pool[Math.random() * pool.length | 0]);
};

const STEPS = ['s_load', 's_cover', 's_origin', 's_powers', 's_mission', 's_boss', 's_charge', 's_finale'];
let cur = 0, maxReached = 1;
const dotsEl = $('dots');
STEPS.slice(1).forEach(() => { const d = document.createElement('i'); dotsEl.appendChild(d); });

function go(idx) {
  idx = clamp(idx, 0, STEPS.length - 1);
  if (idx > maxReached) return;
  cur = idx;
  document.querySelectorAll('.step').forEach((s, i) => s.classList.toggle('active', i === cur));
  $('back').classList.toggle('inv', cur <= 1);
  $('fab').classList.toggle('inv', cur === 0);
  dotsEl.querySelectorAll('i').forEach((d, i) => {
    const sIdx = i + 1;
    d.classList.toggle('done', sIdx < cur);
    d.classList.toggle('on', sIdx === cur);
  });
  const stName = STEPS[cur].replace('s_', '');
  const pool = (LINES[stName] && LINES[stName][cfg.tone]) || [];
  if (pool.length) say(pool[0]);
  track('step_enter', {step_name: stName});
}
$('back').onclick = () => { sfx.tap(); go(cur - 1); };
document.querySelectorAll('[data-next]').forEach(b => {
  b.onclick = () => { sfx.tap(); flyby(); go(cur + 1); };
});

/* boot & cover */
function applyStyle() {
  document.documentElement.setAttribute('data-style', cfg.style);
  $('iss').textContent = (cfg.age > 0 ? `ISSUE #${cfg.age} • ` : '') + ST[cfg.style].n;
  $('hname').textContent = heroTitle();
  $('forwho').textContent = `UNTUK: ${cfg.recipient.toUpperCase()}` + (cfg.sender ? ` • DARI: ${cfg.sender.toUpperCase()}` : '');
  $('mT').textContent = ST[cfg.style].t;
  $('fIc').textContent = ST[cfg.style].g[0];
  $('vname').textContent = cfg.villain.toUpperCase();
  $('masName').textContent = ST[cfg.style].s.toUpperCase();
}
applyStyle();

if (cfg.demo) {
  $('demoBar').classList.remove('hidden');
  $('demoBar').querySelectorAll('[data-st]').forEach(b => {
    b.onclick = () => {
      cfg.style = b.dataset.st;
      $('demoBar').querySelectorAll('[data-st]').forEach(x => x.classList.toggle('on', x === b));
      applyStyle(); sfx.tap();
    };
  });
  $('demoBar').querySelectorAll('[data-tn]').forEach(b => {
    b.onclick = () => {
      cfg.tone = b.dataset.tn;
      $('demoBar').querySelectorAll('[data-tn]').forEach(x => x.classList.toggle('on', x === b));
      sfx.tap();
    };
  });
}

(function boot() {
  go(0);
  let pct = 0;
  const iv = setInterval(() => {
    pct = Math.min(100, pct + rnd(18, 34));
    $('lbar').style.width = pct + '%';
    if (pct >= 100) {
      clearInterval(iv);
      setTimeout(() => {
        document.body.classList.remove('booting');
        go(1);
      }, 250);
    }
  }, 110);
})();

$('bMorph').onclick = () => {
  sfx.win(); confetti(55);
  const bh = $('bh');
  bh.classList.remove('civ', 'pop'); void bh.offsetWidth;
  bh.classList.add('pop');
  $('bMorph').classList.add('hidden');
  $('bStart').classList.remove('hidden');
  maxReached = Math.max(maxReached, 2);
  say(cfg.tone === 'lucu' ? 'Kostum aktif! Siap beraksi!' : 'Wujud pahlawan siap menemani petualangan hari ini.');
};
$('bStart').onclick = () => {
  sfx.tap();
  if (!playing) toggleMusic();
  go(2);
};

/* origin */
let pIdx = 0;
function renderPhoto() {
  const box = $('qbox');
  box.classList.remove('sw'); void box.offsetWidth; box.classList.add('sw');
  if (!cfg.photos.length) {
    box.innerHTML = '<span>🕸️</span>';
    $('qn').textContent = 'PANEL 1 / 1';
    return;
  }
  const item = cfg.photos[pIdx % cfg.photos.length];
  box.innerHTML = `<img src="${item.url}" alt="Foto kenangan">` + (item.caption ? `<div class="qcap">${item.caption}</div>` : '');
  $('qn').textContent = `PANEL ${(pIdx % cfg.photos.length) + 1} / ${cfg.photos.length}`;
}
renderPhoto();
$('qbox').onclick = () => { sfx.tap(); pIdx++; renderPhoto(); };

/* kekuatan & kelemahan */
const ag = $('ag'), opened = new Set();
const cards = [...cfg.reasons.slice(0, 8), {weak: 1, text: `Kelemahan: ${cfg.weak}`}];
cards.forEach((c, i) => {
  const btn = document.createElement('button');
  btn.type = 'button';
  btn.className = 'ac' + (c.weak ? ' weak' : '');
  btn.textContent = c.weak ? '⚠️ ??? (Kelemahan Rahasia)' : `⚡ Kekuatan #${i + 1}`;
  btn.onclick = () => {
    if (opened.has(i)) return;
    opened.add(i);
    btn.classList.add('on');
    btn.textContent = c.weak ? `⚠️ ${c.text}` : `⚡ ${c.text}`;
    sfx.ok();
    $('ac').textContent = `Terbuka ${opened.size} dari ${cards.length} kartu.`;
    if (opened.size >= cards.length) {
      $('bAch').classList.remove('hidden');
      maxReached = Math.max(maxReached, 4);
      confetti(40);
    }
  };
  ag.appendChild(btn);
});

/* misi mini game 20 detik */
let gTimer = 0, gLoop = 0, gLeft = 20, gScore = 0, gHp = 3, gY = 110, gItems = [], gRunning = false;
const garea = $('garea'), gh = $('gh');
function setHeroY(y) {
  const maxY = Math.max(20, garea.clientHeight - gh.offsetHeight - 10);
  gY = clamp(y, 10, maxY);
  gh.style.transform = `translateY(${gY}px)`;
}
setHeroY(110);
garea.addEventListener('pointermove', e => {
  if (!gRunning) return;
  const r = garea.getBoundingClientRect();
  setHeroY(e.clientY - r.top - gh.offsetHeight / 2);
});
function spawnItem() {
  const isGood = Math.random() < 0.62;
  const el = document.createElement('div');
  el.className = 'it';
  el.textContent = isGood ? ST[cfg.style].g[0] : ST[cfg.style].g[1];
  const x = garea.clientWidth + 10;
  const y = rnd(14, Math.max(30, garea.clientHeight - 48));
  el.style.transform = `translate(${x}px, ${y}px)`;
  garea.appendChild(el);
  gItems.push({el, x, y, good: isGood, sp: rnd(3.2, 5.4)});
}
function finishGame(won) {
  gRunning = false;
  clearInterval(gTimer); cancelAnimationFrame(gLoop);
  gItems.forEach(o => o.el.remove()); gItems = [];
  state.rank = gScore >= 80 ? 'S' : (gScore >= 40 ? 'A' : 'B');
  $('fRes').textContent = `Selesai! Skor ${gScore} • Rank ${state.rank}`;
  $('bFly').classList.remove('hidden');
  $('fAgain').classList.remove('hidden');
  maxReached = Math.max(maxReached, 5);
  if (won) { sfx.win(); confetti(60); }
}
$('fGo').onclick = () => {
  sfx.tap();
  $('fGoWrap').classList.add('hidden');
  $('bFly').classList.add('hidden');
  $('fAgain').classList.add('hidden');
  $('fRes').textContent = '';
  gLeft = 20; gScore = 0; gHp = 3; gRunning = true;
  $('fSc').textContent = '0'; $('fLv').textContent = '❤️❤️❤️'; $('fBar').style.width = '100%';
  let spTick = 0;
  gTimer = setInterval(() => {
    gLeft--;
    $('fBar').style.width = Math.max(0, (gLeft / 20) * 100) + '%';
    if (gLeft <= 0) finishGame(true);
  }, 1000);
  const tick = () => {
    if (!gRunning) return;
    spTick++;
    if (spTick % 26 === 0) spawnItem();
    const hr = gh.getBoundingClientRect();
    gItems = gItems.filter(o => {
      o.x -= o.sp;
      o.el.style.transform = `translate(${o.x}px, ${o.y}px)`;
      const ir = o.el.getBoundingClientRect();
      const hit = !(ir.right < hr.left + 8 || ir.left > hr.right - 8 || ir.bottom < hr.top + 8 || ir.top > hr.bottom - 8);
      if (hit) {
        o.el.remove();
        if (o.good) {
          gScore += 15; $('fSc').textContent = gScore; sfx.ok();
        } else {
          gHp--; $('fLv').textContent = '❤️'.repeat(Math.max(0, gHp)) || '💔';
          sfx.bad(); garea.classList.add('shk'); setTimeout(() => garea.classList.remove('shk'), 350);
          if (gHp <= 0) { finishGame(false); return false; }
        }
        return false;
      }
      if (o.x < -50) { o.el.remove(); return false; }
      return true;
    });
    gLoop = requestAnimationFrame(tick);
  };
  gLoop = requestAnimationFrame(tick);
};
$('fAgain').onclick = () => { $('fGoWrap').classList.remove('hidden'); $('fGo').click(); };

/* boss fight */
let qIdx = 0, bossHp = 100;
function renderBoss() {
  $('vBar').style.width = Math.max(0, bossHp) + '%';
  if (bossHp <= 0 || qIdx >= cfg.quiz.length) {
    $('vil').classList.add('ko');
    $('qq').textContent = `${cfg.villain} tumbang!`;
    $('qo').innerHTML = '';
    $('qf').textContent = 'Misi Boss selesai!';
    sfx.win(); confetti(70);
    maxReached = Math.max(maxReached, 6);
    setTimeout(() => go(6), 1100);
    return;
  }
  const item = cfg.quiz[qIdx];
  $('qq').textContent = item.q;
  $('qf').textContent = '';
  const choices = [item.c, ...item.w].sort(() => Math.random() - 0.5);
  $('qo').innerHTML = '';
  choices.forEach(ch => {
    const b = document.createElement('button');
    b.type = 'button'; b.className = 'opt'; b.textContent = ch;
    b.onclick = () => {
      if (ch === item.c) {
        b.classList.add('ok'); sfx.ok();
        bossHp = Math.max(0, bossHp - Math.ceil(100 / cfg.quiz.length));
        $('vBar').style.width = bossHp + '%';
        $('qf').textContent = item.f || 'Serangan telak!';
        qIdx++;
        setTimeout(renderBoss, 750);
      } else {
        b.classList.add('bad'); sfx.bad();
        $('vil').classList.add('hit'); setTimeout(() => $('vil').classList.remove('hit'), 260);
        $('qf').textContent = 'Belum kena, coba lagi!';
      }
    };
    $('qo').appendChild(b);
  });
}
$('vil').onclick = e => {
  if (bossHp <= 0) return;
  pow(e.clientX, e.clientY, 'THWIP!');
  sfx.tap();
  if (!cfg.quiz.length) {
    bossHp = Math.max(0, bossHp - 25);
    renderBoss();
  }
};
renderBoss();

/* lilin & mikrofon */
const cdlEl = $('cdl'), digits = cfg.age > 0 ? String(cfg.age).split('') : ['🎂'];
let blown = 0;
digits.forEach(dg => {
  const b = document.createElement('button');
  b.type = 'button'; b.className = 'cd';
  b.innerHTML = `<span class="fl">🔥</span><span class="dg">${dg}</span>`;
  b.onclick = () => {
    if (b.classList.contains('off')) return;
    b.classList.add('off'); blown++; sfx.ok();
    $('eBar').style.width = Math.min(100, (blown / digits.length) * 100) + '%';
    if (blown >= digits.length) {
      $('bCake').classList.remove('hidden');
      $('cmsg').textContent = 'Semua lilin padam! Waktunya buka hadiah!';
      maxReached = Math.max(maxReached, 7);
      confetti(90); sfx.win();
    }
  };
  cdlEl.appendChild(b);
});
$('mic').onclick = async () => {
  try {
    const stream = await navigator.mediaDevices.getUserMedia({audio: true});
    const ac = ctx(), src = ac.createMediaStreamSource(stream), an = ac.createAnalyser();
    an.fftSize = 256; src.connect(an);
    const data = new Uint8Array(an.frequencyBinCount);
    $('cmsg').textContent = 'Tiup ke arah mic sekarang…';
    const watch = setInterval(() => {
      an.getByteFrequencyData(data);
      const avg = data.reduce((a, b) => a + b, 0) / data.length;
      if (avg > 55) {
        clearInterval(watch);
        stream.getTracks().forEach(t => t.stop());
        cdlEl.querySelectorAll('.cd:not(.off)').forEach(el => el.click());
      }
    }, 90);
  } catch (e) {
    $('cmsg').textContent = 'Mikrofon tidak diizinkan—ketuk langsung lilinnya ya!';
  }
};

/* finale & simpan kartu */
$('chest').onclick = () => {
  sfx.win(); confetti(100);
  $('chest').classList.add('hidden');
  $('chint').classList.add('hidden');
  $('loot').classList.remove('hidden');
  $('wish').textContent = cfg.catchp;
  $('paper').textContent = cfg.letter + (cfg.sender ? `\n\n— ${cfg.sender}` : '');
  if (cfg.whatsapp) {
    $('wa').classList.remove('hidden');
    $('wan').textContent = cfg.sender ? cfg.sender.toUpperCase() : 'PENGIRIM';
    const txt = encodeURIComponent(`Halo ${cfg.sender || ''}, kejutan ulang tahunnya seru banget! Rank-ku: ${state.rank || 'S'}.`);
    $('wa').href = `https://wa.me/${cfg.whatsapp}?text=${txt}`;
  }
};
$('saveCard').onclick = () => {
  sfx.tap();
  const c = document.createElement('canvas'); c.width = 720; c.height = 900;
  const g = c.getContext('2d'), s = getComputedStyle(document.documentElement);
  g.fillStyle = s.getPropertyValue('--s2').trim() || '#0f172a'; g.fillRect(0, 0, 720, 900);
  g.fillStyle = '#fff7e0'; g.fillRect(48, 48, 624, 804);
  g.strokeStyle = '#111'; g.lineWidth = 8; g.strokeRect(48, 48, 624, 804);
  g.fillStyle = '#111'; g.font = 'bold 36px sans-serif';
  g.fillText(`FOR: ${cfg.recipient}`, 84, 125);
  g.font = 'bold 24px sans-serif';
  g.fillText(heroTitle(), 84, 170);
  g.font = '22px sans-serif';
  let y = 230;
  cfg.letter.split('\n').forEach(line => {
    const words = line.split(' '); let row = '';
    words.forEach(w => {
      const test = row + w + ' ';
      if (g.measureText(test).width > 540) { g.fillText(row, 84, y); y += 34; row = w + ' '; }
      else row = test;
    });
    g.fillText(row, 84, y); y += 38;
  });
  const a = document.createElement('a');
  a.download = 'kartu-ulang-tahun.png';
  a.href = c.toDataURL('image/png');
  a.click();
};
$('again').onclick = () => { sfx.tap(); location.reload(); };
</script>
</body>
</html>