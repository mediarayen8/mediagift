@php
    /*
    | Template ulang tahun cowok: "ORIGIN STORY" (komik superhero orisinal, 4 tipe hero)
    | custom_fields: hero_type (sky|swing|night|volt), hero_name, villain_name, weakness, catchphrase, age, reasons,
    |   photo_captions, tone (lucu|tulus), song_url (YouTube), song_note, quiz1..3_question/_correct/_wrong(pisah |)/_feedback
    | Standar: sender_name, recipient_name, gift_title, message_content (surat), media_gallery, whatsapp_number
    | Opsional: $trackUrl. Tanpa personalisasi = MODE DEMO (ganti hero & nada di panel).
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
        return asset('storage/' . preg_replace('#^(public/|storage/)#', '', $u));
    };
    $cc = $arr(data_get($p, 'component_configs'));
    $cf = $arr($cc['custom_fields'] ?? []);
    $pick = fn ($k, $d = '') => filled($cf[$k] ?? null) ? $cf[$k] : $d;

    $wa = preg_replace('/\D+/', '', (string) ($cc['whatsapp_number'] ?? ($demo ? '6281395122015' : '')));
    if (str_starts_with($wa, '0')) { $wa = '62' . substr($wa, 1); }

    $age = $demo ? 25 : (int) preg_replace('/\D+/', '', (string) $pick('age', '0'));
    $hero = in_array($h = strtolower((string) $pick('hero_type', 'sky')), ['sky', 'swing', 'night', 'volt'], true) ? $h : 'sky';
    $tone = $demo ? 'lucu' : (str_contains(strtolower((string) $pick('tone', 'lucu')), 'tulus') ? 'tulus' : 'lucu');
    $heroName = trim((string) $pick('hero_name', $demo ? 'Kapten Nasi Goreng' : '')) ?: '';
    $villain = trim((string) $pick('villain_name', 'Dr. Mager')) ?: 'Dr. Mager';
    $weak = trim((string) $pick('weakness', $demo ? 'Kalah sama sambal pedas' : '')) ?: 'Gampang lapar';
    $catch = trim((string) $pick('catchphrase', $demo ? 'Tidak ada misi yang terlalu receh!' : '')) ?: 'Semoga semua targetmu tercapai tahun ini.';

    if ($demo) {
        $photos = [
            ['url' => 'https://images.unsplash.com/photo-1522673607200-164d1b6ce486?auto=format&fit=crop&w=700&q=70', 'caption' => 'Suatu hari, takdir mempertemukan kami.'],
            ['url' => 'https://images.unsplash.com/photo-1516589178581-6cd7833ae3b2?auto=format&fit=crop&w=700&q=70', 'caption' => 'Misi tersulit: menunggu dia bersiap.'],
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

    $reasons = array_slice($lines($cf['reasons'] ?? []), 0, 8) ?: ['Selalu ada saat dibutuhkan', 'Humor receh yang bikin ketawa', 'Tahan nunggu lama', 'Pendengar terbaik'];
    $letter = $demo ? "Selamat ulang tahun!\n\nTerima kasih sudah jadi pahlawan yang selalu bisa diandalkan. Semoga tahun ini kekuatanmu naik terus, rezekimu lancar, dan sehat selalu.\n\nPS: traktirannya jangan lupa 😄" : (data_get($p, 'message_content') ?: 'Selamat ulang tahun! Semoga semua targetmu tercapai tahun ini.');

    $quiz = [];
    for ($i = 1; $i <= 3; $i++) {
        $q = trim((string) ($cf["quiz{$i}_question"] ?? '')); $c = trim((string) ($cf["quiz{$i}_correct"] ?? ''));
        $w = array_slice(array_values(array_filter(array_map('trim', explode('|', (string) ($cf["quiz{$i}_wrong"] ?? ''))), 'strlen')), 0, 2);
        if ($q !== '' && $c !== '' && $w) $quiz[] = ['q' => $q, 'c' => $c, 'w' => $w, 'f' => trim((string) ($cf["quiz{$i}_feedback"] ?? ''))];
    }
    if ($demo) $quiz = [['q' => 'Makanan favoritku apa?', 'c' => 'Nasi goreng', 'w' => ['Sushi', 'Pizza'], 'f' => 'Yap, kamu hafal banget!']];

    $ytParse = fn ($u) => preg_match('~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/|live/|v/))([A-Za-z0-9_-]{11})~i', trim((string) $u), $m) ? $m[1] : null;
    $ytId = $ytParse($demo ? '' : (string) $pick('song_url')) ?: $ytParse('https://youtu.be/i9WYZ49mH6Q');

    $ogTitle = data_get($p, 'gift_title') ?: 'Ada kejutan ulang tahun untukmu!';
    $ogImg = null;
    if (! $demo && ! empty($photos)) { $u0 = $photos[0]['url']; $ogImg = preg_match('#^https?://#', $u0) ? $u0 : url($u0); }
@endphp
<!DOCTYPE html>
<html lang="id" data-hero="{{ $hero }}">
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
<link rel="preconnect" href="https://www.youtube.com">
<link href="https://fonts.googleapis.com/css2?family=Bangers&family=Nunito:wght@600;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
<style>
:root{--hd:'Bangers',Impact,'Arial Narrow',sans-serif;--ui:'Nunito',system-ui,sans-serif;--top:54px;--nar:86px;--ink:#111;--cream:#fff7e0}
[data-hero=sky]{--a:#e11d48;--b:#fbbf24;--c:#2563eb;--on:#fff;--s1:#fb923c;--s2:#1e3a8a;--g1:#7dd3fc;--g2:#fde68a;--cape:1;--e1:inline}
[data-hero=swing]{--a:#dc2626;--b:#60a5fa;--c:#1d4ed8;--on:#fff;--s1:#f87171;--s2:#1e1b4b;--g1:#bfdbfe;--g2:#fecaca;--cape:0;--e2:inline}
[data-hero=night]{--a:#3b3b5c;--b:#facc15;--c:#1f1f33;--on:#fff;--s1:#4c1d95;--s2:#07060f;--g1:#312e81;--g2:#0f172a;--cape:1;--e3:inline}
[data-hero=volt]{--a:#f59e0b;--b:#fde047;--c:#dc2626;--on:#111;--s1:#22d3ee;--s2:#312e81;--g1:#a5f3fc;--g2:#ddd6fe;--cape:0;--e4:inline}
*{box-sizing:border-box;margin:0;padding:0;-webkit-tap-highlight-color:transparent}
html,body{height:100%;overflow:hidden;overscroll-behavior:none}
body{position:fixed;inset:0;font:800 15px var(--ui);color:#fff;background:linear-gradient(var(--s1),var(--s2));touch-action:manipulation}
body::before{content:'';position:fixed;inset:0;pointer-events:none;background:radial-gradient(rgba(0,0,0,.15) 1.6px,transparent 1.8px) 0 0/14px 14px}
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
.cape{transform-origin:60px 66px;animation:flap .8s ease-in-out infinite alternate}
@keyframes flap{to{transform:skewX(-7deg) scaleY(1.04)}}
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
.bigh.civ{--a:#94a3b8;--b:#e2e8f0;--c:#cbd5e1;--cape:0}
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
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><symbol id="hero" viewBox="0 0 120 120">
  <g class="cape" style="opacity:var(--cape,1)"><path d="M34 66Q8 96 22 114L98 114Q112 96 86 66Z" fill="var(--a)" stroke="#111" stroke-width="4" stroke-linejoin="round"/></g>
  <path d="M40 84Q20 82 14 62" stroke="#111" stroke-width="13" stroke-linecap="round" fill="none"/><path d="M40 84Q20 82 14 62" stroke="var(--c)" stroke-width="7" stroke-linecap="round" fill="none"/>
  <path d="M80 86Q100 90 104 100" stroke="#111" stroke-width="13" stroke-linecap="round" fill="none"/><path d="M80 86Q100 90 104 100" stroke="var(--c)" stroke-width="7" stroke-linecap="round" fill="none"/>
  <rect x="40" y="78" width="40" height="32" rx="14" fill="var(--c)" stroke="#111" stroke-width="4"/>
  <g style="display:var(--e1,none)"><path d="M60 86l3 6 7 1-5 5 1 7-6-3-6 3 1-7-5-5 7-1z" fill="var(--b)" stroke="#111" stroke-width="2" stroke-linejoin="round"/></g>
  <g style="display:var(--e2,none)"><circle cx="60" cy="94" r="8" fill="none" stroke="var(--b)" stroke-width="3"/><path d="M60 84V104M50 94H70" stroke="var(--b)" stroke-width="2.5"/></g>
  <g style="display:var(--e3,none)"><path d="M60 85L71 94L60 103L49 94Z" fill="var(--b)" stroke="#111" stroke-width="2.5" stroke-linejoin="round"/></g>
  <g style="display:var(--e4,none)"><path d="M64 84L52 96H60L56 106L70 92H62Z" fill="var(--b)" stroke="#111" stroke-width="2" stroke-linejoin="round"/></g>
  <circle cx="60" cy="50" r="30" fill="#ffd9b3" stroke="#111" stroke-width="4"/>
  <path d="M31 44Q60 30 89 44L88 60Q60 52 32 60Z" fill="var(--a)" stroke="#111" stroke-width="3.5" stroke-linejoin="round"/>
  <g class="eyes"><ellipse cx="47" cy="50" rx="7" ry="6" fill="#fff"/><ellipse cx="73" cy="50" rx="7" ry="6" fill="#fff"/><circle cx="49" cy="51" r="3" fill="#111"/><circle cx="75" cy="51" r="3" fill="#111"/></g>
  <circle cx="40" cy="68" r="4" fill="#ff8fb1" opacity=".7"/><circle cx="80" cy="68" r="4" fill="#ff8fb1" opacity=".7"/>
  <path d="M50 68Q60 78 70 68" stroke="#111" stroke-width="3.5" fill="none" stroke-linecap="round"/>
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
  <h2 tabindex="-1">ORIGIN STORY</h2>
  <button class="qbox" id="qbox" type="button" aria-label="Lihat panel berikutnya"></button>
  <div class="qn" id="qn"></div>
  <button class="btn" data-next="origin" type="button">LANJUT ▶</button>
</section>

<section class="step" id="s_powers">
  <h2 tabindex="-1">KEKUATAN SUPER</h2>
  <div class="ag" id="ag"></div>
  <div class="sub" id="ac">Tap kartu untuk membuka kekuatan.</div>
  <button class="btn hidden" id="bAch" data-next="powers" type="button">LANJUT ▶</button>
</section>

<section class="step" id="s_mission">
  <h2 tabindex="-1" id="mT"></h2>
  <div class="hud"><span id="fLv">❤️❤️❤️</span><span><span id="fIc">⭐</span> <span id="fSc">0</span></span></div>
  <div class="gbar"><i id="fBar"></i></div>
  <div class="garea" id="garea">
    <div class="gh" id="gh"><svg class="hs"><use href="#hero"/></svg></div>
    <div class="gover" id="fGoWrap"><button class="btn" id="fGo" type="button">MULAI!</button></div>
  </div>
  <div class="sub" id="fHint">Geser jarimu naik-turun. Ambil bonus, hindari rintangan selama 20 detik.</div>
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
  <button type="button" data-h="sky" class="on">Sky</button><button type="button" data-h="swing">Swing</button><button type="button" data-h="night">Night</button><button type="button" data-h="volt">Volt</button>
  <button type="button" data-tn="lucu" class="on">Lucu</button><button type="button" data-tn="tulus">Tulus</button>
</div>

<script>
const cfg = {
  demo: {{ $J($demo) }}, hero: {{ $J($hero) }}, tone: {{ $J($tone) }},
  heroName: {{ $J($heroName) }}, villain: {{ $J($villain) }}, weak: {{ $J($weak) }}, catchp: {{ $J($catch) }},
  sender: {{ $J(data_get($p, 'sender_name') ?: ($demo ? 'Pengirim' : '')) }},
  recipient: {{ $J(data_get($p, 'recipient_name') ?: ($demo ? 'Player One' : 'Pahlawan')) }},
  whatsapp: {{ $J($wa) }}, age: {{ $J($age) }}, reasons: {{ $J($reasons) }}, photos: {{ $J($photos) }},
  quiz: {{ $J($quiz) }}, letter: {{ $J($letter) }}, trackUrl: {{ $J($trackUrl) }}
};
const HT = {
  sky: {n: 'SKY GUARDIAN', t: 'SELAMATKAN KOTA!', g: ['⭐', '☄️'], s: 'Penjaga langit'},
  swing: {n: 'SWING RANGER', t: 'AYUN ANTAR GEDUNG!', g: ['💎', '🏢'], s: 'Pengayun kota'},
  night: {n: 'NIGHT SHADE', t: 'MENYUSUP DI MALAM HARI!', g: ['🔑', '🧱'], s: 'Penjaga malam'},
  volt: {n: 'VOLT RACER', t: 'LARI SECEPAT KILAT!', g: ['⚡', '🚧'], s: 'Pelari kilat'}
};
const $ = id => document.getElementById(id), rnd = (a, b) => a + Math.random() * (b - a), clamp = (v, a, b) => Math.max(a, Math.min(b, v));
const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches, SMALL = innerWidth < 720;
const buzz = ms => { try { navigator.vibrate && navigator.vibrate(ms); } catch (e) {} };
const state = {rank: ''};
const heroTitle = () => cfg.heroName || HT[cfg.hero].n;

function track(ev, extra) {
  if (!cfg.trackUrl) return;
  try {
    const body = JSON.stringify(Object.assign({event: ev, step: cur}, extra || {}));
    if (navigator.sendBeacon) navigator.sendBeacon(cfg.trackUrl, new Blob([body], {type: 'application/json'}));
    else fetch(cfg.trackUrl, {method: 'POST', body, keepalive: true, headers: {'Content-Type': 'application/json'}});
  } catch (e) {}
}

/* konfeti */
const CV = $('conf'), cx = CV.getContext('2d'); let CW = 0, CH = 0, parts = [], raf = 0;
function sizeCV() { const d = SMALL ? 1 : Math.min(2, devicePixelRatio || 1); CW = innerWidth; CH = innerHeight; CV.width = CW * d; CV.height = CH * d; cx.setTransform(d, 0, 0, d, 0, 0); }
let rz = 0; addEventListener('resize', () => { clearTimeout(rz); rz = setTimeout(sizeCV, 150); }); sizeCV();
function confetti(n) {
  if (reduce || n <= 0) return; n = SMALL ? Math.ceil(n * .55) : n;
  const s = getComputedStyle(document.documentElement), cs = [s.getPropertyValue('--a').trim(), s.getPropertyValue('--b').trim(), s.getPropertyValue('--c').trim(), '#fff', '#ff5d8f'];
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
function pow(x, y) { const s = document.createElement('span'); s.className = 'pow'; s.textContent = ['POW!', 'BAM!', 'ZAP!', 'WHAM!'][Math.random() * 4 | 0]; s.style.left = clamp(x - 40, 0, innerWidth - 110) + 'px'; s.style.top = clamp(y - 30, 0, innerHeight - 60) + 'px'; document.body.appendChild(s); setTimeout(() => s.remove(), 620); }

/* narator */
const SAY = {
  lucu: {
    cover: ['Di balik baju biasa ini, tersembunyi seorang legenda… yang suka rebahan.'],
    origin: ['Kisah asal-usul. Aku cuma narator, jangan salahkan aku soal fotonya.', 'Tap panelnya! Banyak aib eh kenangan di sini.'],
    powers: ['Buka semua kekuatannya. Awas, ada satu kelemahan memalukan di akhir!'],
    mission: ['Seret jarimu dan terbang! Jangan nabrak rintangan ya.', 'Kota butuh kamu. Kumpulkan bonusnya!'],
    boss: ['Villain muncul! Kalahkan dia!'],
    charge: ['Isi energi terakhir. Padamkan lilinnya dan buat permintaan.'],
    finale: ['Misi selesai. Hadiah pahlawan menanti.'],
    right: ['Telak! Villain-nya goyah.', 'Benar! Serangan kritis!'], wrong: ['Meleset! Villain-nya ketawa jahat.', 'Salah. Tenang, pahlawan boleh gagal.'],
    poke: ['Hei, geli!', 'Aku narator, bukan mainan!'], win: ['Selamat ulang tahun, pahlawan! 🎉']
  },
  tulus: {
    cover: ['Di balik sosok biasa, ada orang yang sangat berarti bagi banyak orang.'],
    origin: ['Inilah kisah kita. Setiap panelnya berharga.', 'Tap panel untuk momen berikutnya.'],
    powers: ['Ini hal-hal yang membuatmu istimewa.'],
    mission: ['Terbanglah sebentar. Santai saja, ini untuk senang-senang.'],
    boss: ['Satu tantangan lagi sebelum hadiahnya.'],
    charge: ['Pejamkan mata, buat satu permintaan, lalu padamkan lilinnya.'],
    finale: ['Ada pesan khusus di dalam. Semoga kamu suka.'],
    right: ['Tepat sekali, kamu memang mengenalnya.', 'Benar. Terima kasih sudah memperhatikan.'], wrong: ['Belum tepat. Coba sekali lagi ya.', 'Pelan-pelan saja.'],
    poke: ['Aku di sini menemanimu.', 'Semoga harimu menyenangkan.'], win: ['Selamat ulang tahun, semoga bahagia selalu. 💛']
  }
};
let sayT = 0;
function say(t, cheer) {
  $('bubTxt').textContent = t; $('nar').classList.add('talk');
  if (cheer) { const m = $('mas'); m.animate([{transform: 'translateY(0)'}, {transform: 'translateY(-22px) rotate(-8deg)'}, {transform: 'none'}], {duration: 500}); }
  clearTimeout(sayT); sayT = setTimeout(() => $('nar').classList.remove('talk'), Math.min(2800, 700 + t.length * 32));
}
const line = k => { const a = SAY[cfg.tone][k] || SAY.lucu[k] || ['']; return a[Math.random() * a.length | 0]; };
$('masName').textContent = 'NARATOR';
$('mas').onclick = () => { say(line('poke'), 1); buzz(10); };

/* navigasi */
const ORDER = ['cover', 'origin', 'powers', 'mission', 'boss', 'charge', 'finale']; let cur = null;
const nx = n => ORDER[ORDER.indexOf(n) + 1];
ORDER.forEach(() => $('dots').appendChild(document.createElement('i')));
function go(n) {
  stopGames();
  if (cur) $('s_' + cur).classList.remove('active');
  cur = n; document.body.classList.toggle('booting', n === 'load'); $('s_' + n).classList.add('active');
  const i = ORDER.indexOf(n);
  [...$('dots').children].forEach((d, k) => { d.className = k === i ? 'on' : k < i ? 'done' : ''; });
  $('back').classList.toggle('inv', !(i > 0)); updateFab();
  if (n === 'cover') resetCover(); if (n === 'origin') showOrigin(); if (n === 'powers') resetPowers(); if (n === 'mission') resetFly();
  if (n === 'boss') resetBoss(); if (n === 'charge') resetCake(); if (n === 'finale') resetFin();
  if (n !== 'load') { say(line(n)); track('step'); if (n !== 'cover') flyby(); }
  const h = $('s_' + n).querySelector('h1,h2'); if (h) h.focus({preventScroll: true});
}
$('back').onclick = () => { const i = ORDER.indexOf(cur); if (i > 0) go(ORDER[i - 1]); };
document.querySelectorAll('[data-next]').forEach(b => b.onclick = () => go(nx(b.dataset.next)));

(function boot() {
  const t0 = performance.now(), MIN = reduce ? 400 : 1500; let ready = false, done = false;
  const f = document.fonts && document.fonts.load ? Promise.all([document.fonts.load('20px Bangers'), document.fonts.load('800 14px Nunito')].map(p => p.catch(() => {}))) : Promise.resolve();
  Promise.race([f, new Promise(r => setTimeout(r, 3000))]).then(() => ready = true);
  (function tick(t) {
    const p = Math.min(1, (t - t0) / MIN), s = ready ? p : Math.min(p, .9);
    $('lbar').style.width = s * 100 + '%';
    if (s >= 1) { if (!done) { done = true; setTimeout(() => go('cover'), 250); } return; }
    requestAnimationFrame(tick);
  })(t0);
})();

/* musik YouTube */
const M = {ready: false, plain: false, playing: false, pend: false, state: -1, hs: 0, to: 0, wt: 0};
const yf = () => $('ytFrame'), send = o => { try { yf().contentWindow.postMessage(JSON.stringify(o), '*'); } catch (e) {} };
const cmd = f => send({event: 'command', func: f, args: []});
function setPlay(on) { M.playing = on; $('disc').classList.toggle('playing', on); $('fab').textContent = on ? '❚❚' : '♪'; if (on) { $('msg').textContent = ''; M.pend = false; } }
function updateFab() { $('fab').classList.toggle('inv', !(cur && cur !== 'load' && !M.plain)); }
function plain() {
  if (M.ready || M.plain) return; M.plain = true; M.pend = false; clearInterval(M.hs); clearTimeout(M.to);
  const h = $('ytHost'); if (h) h.remove(); updateFab();
  const m = $('msg'); m.textContent = 'Lagu tidak bisa diputar di sini. ';
  const a = document.createElement('a'); a.href = 'https://www.youtube.com/watch?v={{ $ytId }}'; a.target = '_blank'; a.rel = 'noopener'; a.textContent = 'Buka di YouTube'; m.appendChild(a);
}
const ready = () => { if (M.ready) return; M.ready = true; clearInterval(M.hs); clearTimeout(M.to); updateFab(); if (M.pend) { M.pend = false; cmd('playVideo'); } };
addEventListener('message', e => {
  if (!/^https:\/\/www\.youtube(-nocookie)?\.com$/.test(e.origin) || !yf() || e.source !== yf().contentWindow) return;
  let d = e.data; if (typeof d === 'string') { try { d = JSON.parse(d); } catch (x) { return; } } if (!d || typeof d !== 'object') return;
  if (d.event === 'onError') return plain();
  if (['onReady', 'initialDelivery', 'infoDelivery', 'onStateChange'].includes(d.event)) ready();
  const st = d.event === 'onStateChange' ? d.info : (d.info && d.info.playerState);
  if (typeof st === 'number') { M.state = st; if (st === 1) setPlay(true); else if (st === 0 || st === 2) setPlay(false); }
});
const hsk = () => send({event: 'listening', id: 1, channel: 'widget'}); hsk(); M.hs = setInterval(hsk, 350);
setTimeout(() => clearInterval(M.hs), 10000); M.to = setTimeout(plain, 9000);
function toggleMusic() {
  if (M.plain) return;
  if (!M.ready) { M.pend = true; $('msg').textContent = 'Menyiapkan lagu, sebentar ya…'; return; }
  cmd(M.state === 1 || M.state === 3 ? 'pauseVideo' : 'playVideo');
  clearTimeout(M.wt); M.wt = setTimeout(() => { if (!M.playing) $('msg').textContent = 'Belum berbunyi? Ketuk sekali lagi.'; }, 3500);
}
$('disc').onclick = toggleMusic; $('fab').onclick = toggleMusic;

/* cover + transformasi */
function resetCover() {
  $('iss').textContent = 'ISSUE #' + (cfg.age > 0 ? cfg.age : '1') + ' · ' + HT[cfg.hero].n;
  $('hname').textContent = 'SEORANG MANUSIA BIASA…'; $('bh').classList.add('civ'); $('bMorph').classList.remove('hidden'); $('bStart').classList.add('hidden');
  $('forwho').textContent = 'Untuk ' + cfg.recipient + (cfg.sender ? ' · dari ' + cfg.sender : '');
}
$('bMorph').onclick = () => {
  buzz(40); flash(); confetti(30); const b = $('bh'); b.classList.remove('civ', 'pop'); void b.offsetWidth; b.classList.add('pop');
  $('hname').textContent = heroTitle().toUpperCase(); $('bMorph').classList.add('hidden'); $('bStart').classList.remove('hidden');
  say(cfg.tone === 'lucu' ? 'TRANSFORMASI! ' + cfg.recipient + ' resmi jadi ' + heroTitle() + '!' : cfg.recipient + ', hari ini kamulah pahlawannya.', 1); track('morph');
};
$('bStart').onclick = () => { buzz(20); track('start'); go('origin'); };

/* origin: panel komik */
const FALL = ['💥', '🦸', '🏙️', '⚡'], CAPS = ['Suatu hari…', 'Lalu semuanya berubah.', 'Momen yang tak terlupakan.', 'Dan kisah berlanjut.'];
let qi = 0; const qItems = () => cfg.photos.length ? cfg.photos : FALL.map(e => ({emoji: e}));
function paintQuest() {
  const items = qItems(), p = items[qi], b = $('qbox'); b.innerHTML = '';
  if (p.url) { const im = new Image(); im.alt = 'Kenangan'; im.decoding = 'async'; im.src = p.url; im.onerror = () => { im.remove(); b.insertBefore(document.createTextNode('📷'), b.firstChild); }; b.appendChild(im); } else b.textContent = p.emoji;
  const c = document.createElement('div'); c.className = 'qcap'; c.textContent = p.caption || CAPS[qi % CAPS.length]; b.appendChild(c);
  $('qn').textContent = 'PANEL ' + (qi + 1) + ' / ' + items.length;
  b.classList.remove('sw'); void b.offsetWidth; b.classList.add('sw');
}
function showOrigin() { qi = 0; paintQuest(); }
$('qbox').onclick = () => { if (qItems().length < 2) return; buzz(10); qi = (qi + 1) % qItems().length; paintQuest(); };

/* kekuatan + kelemahan */
let unlocked = 0, totalP = 0;
function resetPowers() {
  unlocked = 0; const g = $('ag'); g.innerHTML = ''; $('bAch').classList.add('hidden'); $('ac').textContent = 'Tap kartu untuk membuka kekuatan.';
  const items = cfg.reasons.map(r => ({t: '⚡ ' + r, w: 0})).concat([{t: '💀 KELEMAHAN: ' + cfg.weak, w: 1}]); totalP = items.length;
  items.forEach(it => {
    const b = document.createElement('button'); b.type = 'button'; b.className = 'ac' + (it.w ? ' weak' : ''); b.textContent = it.w ? '🔒 KELEMAHAN ???' : '🔒 ???';
    b.onclick = () => {
      if (b.classList.contains('on')) return; b.classList.add('on'); b.textContent = it.t; buzz(15); unlocked++; $('ac').textContent = unlocked + ' / ' + totalP + ' terbuka';
      if (it.w) say(cfg.tone === 'lucu' ? 'Nah, ketahuan juga kelemahannya. 😆' : 'Tidak ada pahlawan yang sempurna.', 1);
      if (unlocked >= totalP) { $('bAch').classList.remove('hidden'); confetti(30); flyby(); }
    };
    g.appendChild(b);
  });
}

/* misi: terbang / ayun / menyusup / lari (satu mekanik, tampilan beda per hero) */
const FA = $('garea'), GH = $('gh'), FD = 20000; let G = {};
function stopGames() { if (G.raf) cancelAnimationFrame(G.raf); G.on = 0; }
const hearts = () => $('fLv').textContent = '❤️'.repeat(G.lv) + '🖤'.repeat(3 - G.lv);
const putHero = () => GH.style.transform = 'translateY(' + G.y + 'px)';
function resetFly() {
  stopGames(); FA.querySelectorAll('.it').forEach(e => e.remove()); G = {on: 0, sc: 0, lv: 3, items: []};
  $('mT').textContent = HT[cfg.hero].t; $('fIc').textContent = HT[cfg.hero].g[0];
  G.y = G.ty = FA.clientHeight / 2 - 28; putHero(); hearts(); $('fSc').textContent = '0'; $('fBar').style.width = '100%'; $('fRes').textContent = '';
  $('fGoWrap').classList.remove('hidden'); $('bFly').classList.add('hidden'); $('fAgain').classList.add('hidden'); $('fHint').classList.remove('hidden');
}
const aim = e => { if (G.on) G.ty = clamp(e.clientY - FA.getBoundingClientRect().top - 28, 0, FA.clientHeight - 56); };
FA.addEventListener('pointermove', aim); FA.addEventListener('pointerdown', aim);
$('fGo').onclick = () => { $('fGoWrap').classList.add('hidden'); $('fHint').classList.add('hidden'); G.on = 1; G.t0 = G.sp = G.l = performance.now(); G.raf = requestAnimationFrame(floop); };
function floop(t) {
  if (!G.on) return; const dt = Math.min(40, t - G.l), W = FA.clientWidth, H = FA.clientHeight, k = 1 - (t - G.t0) / FD, g = HT[cfg.hero].g; G.l = t;
  $('fBar').style.width = Math.max(0, k * 100) + '%';
  G.y += (G.ty - G.y) * Math.min(1, dt * .014); putHero();
  if (t - G.sp > 680) {
    G.sp = t; const el = document.createElement('div'), good = Math.random() < .62; el.className = 'it'; el.textContent = good ? g[0] : g[1]; FA.appendChild(el);
    G.items.push({el, good, x: W, y: rnd(6, H - 44), v: W / 1500 * rnd(.9, 1.25)});
  }
  G.items.forEach(it => {
    it.x -= it.v * dt; it.el.style.transform = 'translate(' + it.x + 'px,' + it.y + 'px)';
    if (!it.dead && Math.abs(it.x + 17 - W * .12 - 28) < 30 && Math.abs(it.y + 17 - G.y - 28) < 30) {
      it.dead = 1;
      if (it.good) { G.sc++; $('fSc').textContent = G.sc; buzz(8); }
      else { G.lv--; hearts(); buzz(40); FA.classList.remove('shk'); void FA.offsetWidth; FA.classList.add('shk'); }
    }
  });
  G.items = G.items.filter(it => { if (it.dead || it.x < -40) { it.el.remove(); return false; } return true; });
  if (k <= 0 || G.lv <= 0) return endFly();
  G.raf = requestAnimationFrame(floop);
}
function endFly() {
  G.on = 0; const s = G.sc, r = s >= 14 ? 'S' : s >= 9 ? 'A' : s >= 5 ? 'B' : 'C'; state.rank = r; $('fRes').textContent = HT[cfg.hero].g[0] + ' ' + s + ' · RANK ' + r;
  $('bFly').classList.remove('hidden'); $('fAgain').classList.remove('hidden'); confetti(r === 'C' ? 0 : r === 'B' ? 25 : 50); buzz(60);
  say(cfg.tone === 'lucu' ? (r === 'S' ? 'Rank S! Kota resmi aman berkatmu.' : r === 'C' ? 'Rank C. Rintangannya licin, ya.' : 'Lumayan! Misi selesai.') : (r === 'C' ? 'Tidak apa-apa, yang penting senang.' : 'Hebat! Kamu bergerak dengan indah.'), 1);
}
$('fAgain').onclick = resetFly;

/* boss fight: quiz bila diisi, bila tidak tap villain */
let B = {}, qz = 0;
function resetBoss() {
  B = {hp: 100, hits: 0, over: 0}; qz = 0; const v = $('vil'); v.className = 'vil'; $('vname').textContent = cfg.villain.toUpperCase(); $('vBar').style.width = '100%'; $('qf').textContent = '';
  const quiz = cfg.quiz.length > 0; $('qq').classList.toggle('hidden', !quiz); $('qo').classList.toggle('hidden', !quiz); $('qf').classList.toggle('hidden', !quiz);
  if (quiz) showQuiz(); else { $('qq').textContent = ''; say('Tap villain-nya sekuat tenaga!'); }
}
function hurt(pct, x, y) {
  B.hp = Math.max(0, B.hp - pct); $('vBar').style.width = B.hp + '%'; pow(x, y); const v = $('vil'); v.classList.remove('hit'); void v.offsetWidth; v.classList.add('hit'); buzz(15);
  if (B.hp <= 0 && !B.over) koBoss();
}
function koBoss() {
  B.over = 1; $('vil').classList.add('ko'); confetti(60); say(cfg.tone === 'lucu' ? cfg.villain + ' KO! Minta ampun dia.' : cfg.villain + ' kalah. Kamu hebat!', 1);
  setTimeout(() => { if (cur === 'boss') go('charge'); }, 1600);
}
$('vil').onclick = e => { if (B.over || cfg.quiz.length) return; hurt(100 / 18, e.clientX, e.clientY); };
function showQuiz() {
  const q = cfg.quiz[qz]; $('qq').textContent = q.q; $('qf').textContent = '';
  const o = $('qo'); o.innerHTML = '';
  [q.c].concat(q.w).sort(() => Math.random() - .5).forEach(t => {
    const b = document.createElement('button'); b.type = 'button'; b.className = 'opt'; b.textContent = t;
    b.onclick = e => {
      if (t === q.c) {
        o.querySelectorAll('.opt').forEach(x => x.disabled = true); b.classList.add('ok'); $('qf').textContent = q.f || 'Benar!'; say(line('right'), 1);
        qz++; hurt(qz >= cfg.quiz.length ? 100 : 100 / cfg.quiz.length, e.clientX, e.clientY);
        if (qz < cfg.quiz.length) setTimeout(() => { if (cur === 'boss') showQuiz(); }, 1400);
      } else { b.disabled = true; b.classList.add('bad'); say(line('wrong')); buzz(40); }
    };
    o.appendChild(b);
  });
}

/* power-up: lilin angka umur */
let lit = 0, tot = 0, micStop = null;
function resetCake() {
  if (micStop) micStop(); const d = $('cdl'); d.innerHTML = ''; $('bCake').classList.add('hidden'); $('mic').classList.remove('hidden'); $('dark').style.opacity = 0; $('eBar').style.width = '0';
  $('cmsg').textContent = 'Ketuk lilin untuk memadamkan, atau tiup beneran lewat mikrofon.';
  const digits = cfg.age > 0 ? String(cfg.age).slice(0, 3).split('') : ['', '', '']; lit = tot = digits.length;
  digits.forEach((g, i) => {
    const b = document.createElement('button'); b.type = 'button'; b.className = 'cd'; b.setAttribute('aria-label', 'Lilin ' + (i + 1));
    b.innerHTML = '<span class="fl">🔥</span><span class="dg">' + (g || '♥') + '</span>'; b.onclick = () => snuff(b); d.appendChild(b);
  });
}
function snuff(b) { if (b.classList.contains('off')) return; b.classList.add('off'); buzz(20); lit--; $('eBar').style.width = (tot - lit) / tot * 100 + '%'; if (lit <= 0) allOut(); }
function allOut() {
  if (micStop) micStop(); $('mic').classList.add('hidden'); document.querySelectorAll('#cdl .cd').forEach(b => b.classList.add('off')); lit = 0; $('eBar').style.width = '100%';
  const dk = $('dark'); dk.style.opacity = reduce ? 0 : .93; $('cmsg').textContent = 'Buat permintaanmu…';
  setTimeout(() => { dk.style.opacity = 0; if (cur !== 'charge') return; flash(); $('cmsg').textContent = 'ENERGI PENUH! Permintaanmu terbang ke langit 🌟'; $('bCake').classList.remove('hidden'); confetti(70); flyby(); say(line('win'), 1); }, reduce ? 0 : 1300);
}
$('mic').onclick = async () => {
  if (micStop) return;
  try {
    const st = await navigator.mediaDevices.getUserMedia({audio: true}), ac = new (window.AudioContext || window.webkitAudioContext)(), an = ac.createAnalyser(); an.fftSize = 512;
    ac.createMediaStreamSource(st).connect(an); const buf = new Uint8Array(an.fftSize); let loud = 0, run = true;
    micStop = () => { run = false; st.getTracks().forEach(t => t.stop()); ac.close().catch(() => {}); micStop = null; };
    $('cmsg').textContent = 'Mikrofon aktif. Tiup ke arah HP-mu!';
    (function tick() {
      if (!run) return; if (cur !== 'charge') return micStop();
      an.getByteTimeDomainData(buf); let s = 0; for (const v of buf) { const x = (v - 128) / 128; s += x * x; }
      loud = Math.sqrt(s / buf.length) > .16 ? loud + 1 : Math.max(0, loud - 1);
      if (loud > 9) { allOut(); return; } requestAnimationFrame(tick);
    })();
  } catch (e) { $('cmsg').textContent = 'Mikrofon tidak aktif. Ketuk lilinnya saja ya.'; micStop = null; }
};

/* finale */
$('wan').textContent = cfg.sender || 'dia'; $('wish').textContent = '“' + cfg.catchp + '”'; $('paper').textContent = cfg.letter;
if (cfg.whatsapp) $('wa').classList.remove('hidden');
$('wa').addEventListener('click', () => { $('wa').href = 'https://wa.me/' + cfg.whatsapp + '?text=' + encodeURIComponent('Makasih ya buat kejutannya! 🎂 — ' + cfg.recipient); track('wa_click'); });
function resetFin() { $('chest').classList.remove('hidden'); $('chint').classList.remove('hidden'); $('loot').classList.add('hidden'); $('chT').textContent = 'HADIAH PAHLAWAN'; }
$('chest').onclick = () => {
  buzz(40); confetti(90); flash(); flyby(); track('done'); $('chest').classList.add('hidden'); $('chint').classList.add('hidden');
  $('chT').textContent = 'MISI SELESAI!'; $('loot').classList.remove('hidden'); $('paper').scrollTop = 0; say(line('win'), 1);
};
$('again').onclick = () => go('cover');

/* kartu simpan */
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
  const g = c.getContext('2d'), A = col('--a'), B2 = col('--b'), hd = s => s + 'px Bangers, Impact, sans-serif';
  g.textAlign = 'center'; const bg = g.createLinearGradient(0, 0, 0, 1350); bg.addColorStop(0, col('--s1')); bg.addColorStop(1, col('--s2')); g.fillStyle = bg; g.fillRect(0, 0, 1080, 1350);
  g.fillStyle = 'rgba(0,0,0,.15)'; for (let x = 0; x < 1080; x += 28) for (let y = 0; y < 1350; y += 28) { g.beginPath(); g.arc(x, y, 3, 0, 7); g.fill(); }
  g.fillStyle = '#fff7e0'; g.fillRect(70, 90, 940, 1170); g.lineWidth = 12; g.strokeStyle = '#111'; g.strokeRect(70, 90, 940, 1170);
  g.fillStyle = A; g.fillRect(70, 90, 940, 150); g.strokeRect(70, 90, 940, 150);
  g.fillStyle = '#fff'; g.font = hd(80); g.fillText('ISSUE #' + (cfg.age > 0 ? cfg.age : '1') + ': ORIGIN STORY', 540, 200);
  g.font = '170px serif'; g.fillStyle = '#111'; g.fillText('🦸', 540, 440);
  g.fillStyle = A; g.font = hd(96); wrapText(g, heroTitle().toUpperCase(), 540, 590, 880, 100, 2);
  g.fillStyle = '#111'; g.font = '800 56px Nunito, system-ui, sans-serif'; wrapText(g, cfg.recipient, 540, 780, 820, 70, 2);
  g.fillStyle = '#3a3a4a'; g.font = '600 40px Nunito, system-ui, sans-serif'; wrapText(g, '“' + cfg.catchp + '”', 540, 900, 780, 56, 4);
  if (state.rank) { g.fillStyle = B2; g.strokeStyle = '#111'; g.lineWidth = 8; g.font = hd(70); g.strokeText('MISI RANK ' + state.rank, 540, 1100); g.fillText('MISI RANK ' + state.rank, 540, 1100); }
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

/* panel demo */
if (cfg.demo) {
  const bar = $('demoBar'); bar.classList.remove('hidden');
  const sync = () => bar.querySelectorAll('button').forEach(b => b.classList.toggle('on', b.dataset.h ? b.dataset.h === cfg.hero : b.dataset.tn === cfg.tone));
  bar.querySelectorAll('button').forEach(b => b.onclick = () => {
    if (b.dataset.h) { cfg.hero = b.dataset.h; document.documentElement.dataset.hero = cfg.hero; if (cur === 'cover') resetCover(); if (cur === 'mission') resetFly(); }
    if (b.dataset.tn) { cfg.tone = b.dataset.tn; say(line(cur === 'load' ? 'cover' : cur)); }
    sync();
  });
  sync();
}

say(line('cover')); go('load');
</script>
</body>
</html>