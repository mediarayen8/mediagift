@php
    /*
    | TEMPLATE: Gacha Kapsul Hadiah
    |
    | Sumber data:
    |  website_personalizations : sender_name, recipient_name, gift_title,
    |                             message_content (= pesan penutup), media_gallery (foto)
    |  component_configs        : whatsapp_number, max_photos / max_capsules (opsional)
    |  component_configs.custom_fields.* : occasion, welcome_text, capsules,
    |                                      grand_title, grand_text, theme, song_url
    |
    | Variabel opsional dari controller:
    |  $maxPhotos   : batas foto (default 6, maks 12)
    |  $maxCapsules : batas kapsul biasa (default 8, 3-8)
    |  $orderUrl    : tujuan tombol "Buat gacha kamu sendiri" pada mode demo
    |
    | Format isi kapsul (satu baris = satu kapsul):
    |  pesan|Judul|Isi pesan
    |  kupon|Judul|Syarat / keterangan
    |  foto|Keterangan foto        (memakai foto galeri sesuai urutan)
    |  Judul|Isi                   (tanpa jenis = pesan)
    */
    $p = $personalization ?? null;
    $demo = blank($p);
    $J = fn ($v) => \Illuminate\Support\Js::from($v);
    $arr = function ($v) { if (is_string($v)) { $v = json_decode($v, true); } return is_array($v) ? $v : []; };
    $cc = $arr(data_get($p, 'component_configs'));
    $cf = $arr($cc['custom_fields'] ?? []);
    $pick = fn ($k, $d = '') => filled($cf[$k] ?? null) ? $cf[$k] : $d;
    $lines = function ($v) {
        if (is_string($v)) { $v = preg_split('/\r\n|\r|\n/', $v); }
        return array_values(array_filter(array_map(fn ($s) => trim((string) $s), (array) $v), 'strlen'));
    };
    $toUrl = fn ($x) => filter_var($x, FILTER_VALIDATE_URL) ? $x : asset('storage/' . ltrim($x, '/'));

    $senderName    = data_get($p, 'sender_name')    ?: ($demo ? 'Rian'  : '');
    $recipientName = data_get($p, 'recipient_name') ?: ($demo ? 'Kezia' : '');
    $giftTitle     = data_get($p, 'gift_title') ?: 'Gacha Kapsul Hadiah';
    $orderUrl      = (string) ($orderUrl ?? url('/'));

    // WhatsApp: di demo tidak ada (diganti tombol ajakan beli)
    $wa = preg_replace('/\D+/', '', (string) ($cc['whatsapp_number'] ?? ''));
    if (str_starts_with($wa, '0')) { $wa = '62' . substr($wa, 1); }

    $maxPhotos   = max(1, min(12, (int) ($maxPhotos ?? ($cc['max_photos'] ?? 6))));
    $maxCapsules = max(3, min(8, (int) ($maxCapsules ?? ($cc['max_capsules'] ?? 8))));

    $t = strtolower($pick('theme', 'permen'));
    $theme = str_contains($t, 'arcade') ? 'arcade' : (str_contains($t, 'emas') ? 'emas' : 'permen');
    if ($demo && in_array(request('theme'), ['permen', 'arcade', 'emas'], true)) { $theme = request('theme'); }

    $heads = ['ultah' => 'Selamat Ulang Tahun', 'jadian' => 'Selamat Hari Jadi', 'sahabat' => 'Untuk Sahabatku', 'terima_kasih' => 'Terima Kasih', 'lainnya' => 'Kejutan Untukmu'];
    $headline = $heads[$pick('occasion', 'ultah')] ?? $heads['lainnya'];

    // ----- data contoh (hanya tampil di mode demo) -----
    $demoCaps = "pesan|Surat kecil|Terima kasih sudah jadi orang yang selalu ada. Kamu bikin hari-hariku lebih ringan.\nkupon|Traktir boba|Satu gelas boba favoritmu, aku yang bayar. Berlaku kapan saja.\nfoto|Hari yang selalu kuingat\nkupon|Pijat 15 menit|Berlaku kapan saja kamu lagi capek.\npesan|Doa untukmu|Semoga semua rencanamu tahun ini berjalan, dan senyummu makin sering muncul.\nkupon|Kamu yang pilih film|Pilih film apa pun malam ini, aku temani sampai habis.";
    $demoMsg  = "Semoga hadiah-hadiah kecil ini bikin harimu menyenangkan.\n\nAku sayang kamu, apa pun yang terjadi.";

    $photos = collect($arr(data_get($p, 'media_gallery')))->filter()->map(fn ($i) => $toUrl($i))->take($maxPhotos)->values()->all();

    // isi kapsul
    $types = ['pesan', 'kupon', 'foto'];
    $caps = collect($lines($cf['capsules'] ?? ($demo ? $demoCaps : [])))->map(function ($l) use ($types) {
        $r = array_map('trim', explode('|', $l));
        $ty = strtolower($r[0] ?? '');
        if (in_array($ty, $types, true)) { array_shift($r); } else { $ty = 'pesan'; }
        if ($ty === 'foto') { return ['t' => 'foto', 'h' => ($r[0] ?? '') !== '' ? $r[0] : 'Kenangan kita', 'x' => '', 'u' => null]; }
        return ['t' => $ty, 'h' => $r[0] ?? '', 'x' => $r[1] ?? '', 'u' => null];
    })->filter(fn ($c) => $c['h'] !== '')->take($maxCapsules)->values()->all();

    if (count($caps) === 0) {
        $caps = [
            ['t' => 'pesan', 'h' => 'Pesan kecil', 'x' => 'Terima kasih sudah menjadi bagian dari hari-hariku.', 'u' => null],
            ['t' => 'pesan', 'h' => 'Doaku untukmu', 'x' => 'Semoga semua hal baik datang padamu.', 'u' => null],
            ['t' => 'pesan', 'h' => 'Satu hal pasti', 'x' => 'Kamu berharga, dan aku bersyukur mengenalmu.', 'u' => null],
        ];
    }
    $pi = 0;
    foreach ($caps as &$c) { if ($c['t'] === 'foto') { $c['u'] = $photos[$pi++] ?? null; } }
    unset($c);

    $grandTitle = $pick('grand_title', $demo ? 'Makan malam berdua' : 'Hadiah Utama');
    $grandText  = $pick('grand_text', $demo ? 'Satu malam di tempat pilihanmu. Aku yang jemput, aku yang bayar.' : 'Surprise! Hadiah terbesar ini hanya untukmu.');

    // musik latar: tautan YouTube atau file audio langsung
    $songRaw = trim((string) ($cf['song_url'] ?? data_get($cc, 'sections.music.song_url', '')));
    $music = null;
    if ($songRaw !== '' && filter_var($songRaw, FILTER_VALIDATE_URL)) {
        if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/))([\w-]{11})~i', $songRaw, $m)) {
            $music = ['t' => 'yt', 's' => $m[1]];
        } elseif (preg_match('/\.(mp3|m4a|ogg|wav|aac)$/i', (string) parse_url($songRaw, PHP_URL_PATH))) {
            $music = ['t' => 'audio', 's' => $songRaw];
        }
    }

    $ogDesc = $headline . ($recipientName ? ', ' . $recipientName : '') . '! Putar mesin gacha dan buka kapsul hadiahmu' . ($senderName ? ' dari ' . $senderName : '') . '.';
@endphp
<!DOCTYPE html>
<html lang="id" data-theme="{{ $theme }}">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="theme-color" content="#0b0b16">
<title>{{ $giftTitle }}</title>
<meta name="description" content="{{ $ogDesc }}">
<meta property="og:type" content="website">
<meta property="og:title" content="{{ $giftTitle }}">
<meta property="og:description" content="{{ $ogDesc }}">
@if (! empty($photos))
<meta property="og:image" content="{{ $photos[0] }}">
<meta name="twitter:card" content="summary_large_image">
@endif
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Nunito:wght@600;700;800&family=Caveat:wght@600&display=swap" rel="stylesheet">
<style>
:root,[data-theme=permen]{--bg1:#ffd6e8;--bg2:#c9f0ff;--body:#ff7aa8;--body2:#ff5c93;--ac:#ff5c93;--bt:#fff;--fg:#3b1d3a;--p0:#ff7aa8;--p1:#ffd166;--p2:#6ee7b7;--p3:#7dd3fc;--p4:#c4b5fd}
[data-theme=arcade]{--bg1:#1a0b3d;--bg2:#0b3b5e;--body:#7c3aed;--body2:#5b21b6;--ac:#22d3ee;--bt:#0b1030;--fg:#fff;--p0:#22d3ee;--p1:#f472b6;--p2:#a3e635;--p3:#facc15;--p4:#fb923c}
[data-theme=emas]{--bg1:#3a0d14;--bg2:#7a2a1a;--body:#d4a017;--body2:#a8780c;--ac:#ffd166;--bt:#3a0d14;--fg:#fff8e7;--p0:#f6c453;--p1:#e8a33d;--p2:#d97757;--p3:#f2e3b3;--p4:#c0392b}
*{box-sizing:border-box;margin:0;padding:0;-webkit-tap-highlight-color:transparent}
[hidden]{display:none!important}
body{min-height:100vh;min-height:100dvh;background:#0b0b16;display:grid;place-items:center;font-family:'Nunito',system-ui,sans-serif;color:var(--fg)}
body::before{content:"";position:fixed;inset:0;z-index:-1;pointer-events:none;opacity:.55;background:radial-gradient(70vmax 70vmax at 12% 8%,var(--bg2),transparent 65%),radial-gradient(70vmax 70vmax at 92% 96%,var(--ac),transparent 65%)}
#fx{position:fixed;inset:0;pointer-events:none;z-index:60;overflow:hidden}
.app{position:relative;width:min(100vw,520px);height:100vh;height:100dvh;overflow:hidden;isolation:isolate;background:linear-gradient(160deg,var(--bg1),var(--bg2));user-select:none;-webkit-user-select:none;touch-action:manipulation}
.app::before{content:"";position:absolute;inset:-20%;z-index:-1;opacity:.5;background:radial-gradient(circle at 20% 15%,rgba(255,255,255,.4),transparent 45%),radial-gradient(circle at 85% 90%,var(--ac),transparent 50%)}
@media (min-width:560px){.app{height:min(94dvh,860px);border-radius:28px;box-shadow:0 30px 90px #000c}}
.dhint{display:none}
@media (min-width:900px) and (hover:hover){.dhint{display:block;position:fixed;left:0;right:0;bottom:10px;text-align:center;font:700 12px 'Nunito',sans-serif;color:rgba(255,255,255,.55);pointer-events:none}}

/* bar atas */
.top{position:absolute;z-index:20;top:max(10px,env(safe-area-inset-top));left:12px;right:12px;display:flex;align-items:center;gap:6px;pointer-events:none}
.top>*{pointer-events:auto}
.dlbl{font:700 11px 'Nunito',sans-serif;padding:5px 10px;border-radius:99px;background:rgba(0,0,0,.35);color:#fff;margin-right:auto;pointer-events:none}
.chip{border:0;border-radius:99px;padding:6px 11px;font:800 11px 'Nunito',sans-serif;cursor:pointer;background:rgba(0,0,0,.35);color:#fff}
.chip[aria-pressed=true]{background:#fff;color:#231a2e}
.sbtn{margin-left:auto;width:36px;height:36px;border-radius:50%;border:0;cursor:pointer;font-size:16px;line-height:36px;text-align:center;background:rgba(0,0,0,.35);color:#fff}
button:focus-visible,a:focus-visible{outline:3px solid #ffd23f;outline-offset:3px}

/* layar */
.screen{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:64px 22px 28px;overflow-y:auto;gap:12px}
.btn{display:block;width:100%;max-width:360px;border:0;border-radius:99px;cursor:pointer;background:var(--ac);color:var(--bt);font:800 16px 'Nunito',sans-serif;padding:14px 18px;text-align:center;text-decoration:none;margin-top:6px;box-shadow:0 10px 20px -10px var(--ac)}
.btn.ghost{background:transparent;color:inherit;border:2px solid currentColor;box-shadow:none}
.btn.big{font-size:18px;padding:16px 22px}

/* intro */
.stack{display:flex;margin-bottom:6px}
.stack .cap{width:clamp(56px,17vw,84px);aspect-ratio:1;margin:0 -6px;animation:bob 2.4s ease-in-out infinite alternate}
.stack .cap:nth-child(1){--c:var(--p0);rotate:-14deg}.stack .cap:nth-child(2){--c:var(--p1);animation-delay:-.8s;margin-top:-18px}.stack .cap:nth-child(3){--c:var(--p3);rotate:12deg;animation-delay:-1.6s}
.intro h1{font:700 clamp(34px,10vw,50px)/1.1 'Fredoka',system-ui,sans-serif;animation:up .7s both}
.intro .to{font:700 22px 'Fredoka',system-ui,sans-serif;animation:up .7s .15s both}
.intro .fr{font-weight:800;opacity:.85;animation:up .7s .25s both}
.intro .wel{font-weight:700;line-height:1.55;max-width:30ch;white-space:pre-line;animation:up .7s .35s both}
.intro .btn{animation:up .7s .5s both,beat 1.8s 1.4s ease-in-out infinite}

/* mesin */
.play{gap:10px}
.machine{--m:min(72vw,40dvh,340px);position:relative;width:var(--m);height:calc(var(--m)*1.5);flex:none}
.dome{position:absolute;left:7%;top:0;width:86%;aspect-ratio:1;border-radius:50%;overflow:hidden;border:3px solid rgba(255,255,255,.7);background:radial-gradient(circle at 30% 25%,rgba(255,255,255,.7),rgba(255,255,255,.2) 38%,rgba(255,255,255,.12));box-shadow:inset 0 -10px 24px rgba(0,0,0,.12),0 10px 24px -12px #0005}
.bal{position:absolute;width:23%;aspect-ratio:1;animation:bob var(--d,2.2s) ease-in-out var(--dl,0s) infinite alternate}
.dome.shake .bal{animation:jig .12s linear infinite alternate}
.base{position:absolute;left:0;right:0;top:47%;bottom:0;border-radius:26px 26px 20px 20px;background:linear-gradient(180deg,var(--body),var(--body2));box-shadow:0 18px 30px -12px #0007,inset 0 4px 0 rgba(255,255,255,.35)}
.base .lbl{position:absolute;top:5%;left:0;right:0;font:700 clamp(13px,4vw,18px) 'Fredoka',system-ui,sans-serif;letter-spacing:3px;color:#fff;text-shadow:0 2px 0 rgba(0,0,0,.2)}
.dial{position:absolute;left:50%;top:20%;width:38%;aspect-ratio:1;border-radius:50%;border:0;cursor:grab;touch-action:none;transform:translateX(-50%) rotate(var(--rot,0deg));transition:transform .8s cubic-bezier(.3,1.3,.5,1);background:radial-gradient(circle at 35% 30%,#fff,#e8e8f0 55%,#b9b9cc);box-shadow:0 8px 14px -4px #0007,inset 0 -4px 8px #0003}
.dial::before{content:"";position:absolute;left:12%;right:12%;top:43%;height:14%;border-radius:99px;background:var(--body2);box-shadow:inset 0 2px 3px #0004}
.dial.hint{animation:ping 1.6s ease-out infinite}
.chute{position:absolute;left:50%;bottom:4%;width:36%;height:20%;transform:translateX(-50%);border-radius:14px 14px 18px 18px;background:rgba(0,0,0,.42);box-shadow:inset 0 6px 10px rgba(0,0,0,.4)}
.drop{position:absolute;left:50%;bottom:3%;width:22%;aspect-ratio:1;z-index:3;transform:translateX(-50%);animation:out .7s cubic-bezier(.3,1.3,.5,1) both,beat 1.2s .8s ease-in-out infinite}
.drop.grand{width:26%;filter:drop-shadow(0 0 14px #ffd166)}
.drop.opening{animation:none}

/* kapsul */
.cap{position:relative;border-radius:50%;border:0;padding:0;background:none;box-shadow:0 8px 14px -6px #0006;--c:var(--p0)}
button.cap{cursor:pointer}
.cap .top,.cap .bot{position:absolute;inset:0;border-radius:50%;transition:transform .45s,opacity .45s}
.cap .top{background:var(--c);clip-path:inset(0 0 50% 0)}
.cap .bot{background:#fff;clip-path:inset(50% 0 0 0)}
.cap::before{content:"";position:absolute;left:0;right:0;top:calc(50% - 2px);height:4px;background:rgba(0,0,0,.12);z-index:1}
.cap::after{content:"";position:absolute;left:18%;top:14%;width:26%;height:16%;border-radius:50%;background:rgba(255,255,255,.75);transform:rotate(-30deg);z-index:2}
.cap.opening .top{transform:translateY(-80%) rotate(-30deg);opacity:0}
.cap.opening .bot{transform:translateY(70%);opacity:0}

/* status + tray */
.info{display:flex;flex-direction:column;align-items:center;gap:10px;width:100%}
.status{font:700 15px/1.4 'Nunito',sans-serif;min-height:42px;max-width:30ch}
.counter{font:700 13px 'Nunito',sans-serif;opacity:.8}
.tray{display:flex;gap:8px;flex-wrap:wrap;justify-content:center;max-width:300px}
.slot{width:30px;height:30px;border-radius:50%;border:2px dashed currentColor;opacity:.45;padding:0;background:none}
.slot.on{border:0;opacity:1;cursor:pointer;animation:pop .45s cubic-bezier(.3,1.6,.5,1) both}
.slot.on .cap{position:absolute;inset:0;box-shadow:none}
.slot.on{position:relative}

/* kartu hadiah (modal) */
.modal{position:absolute;inset:0;z-index:30;display:grid;place-items:center;padding:18px;background:rgba(10,6,24,.55);backdrop-filter:blur(4px);-webkit-backdrop-filter:blur(4px);animation:fade .25s both}
.card{width:min(100%,400px);max-height:90%;overflow-y:auto;background:#fff;color:#231a2e;border-radius:26px;padding:24px 22px 20px;text-align:center;box-shadow:0 30px 60px -10px #0008;animation:pop .55s cubic-bezier(.3,1.5,.5,1) both}
.card .badge{font-size:52px;line-height:1;margin-bottom:6px}
.card .tag{display:inline-block;font:800 11px 'Nunito',sans-serif;letter-spacing:2px;padding:4px 11px;border-radius:99px;background:var(--ac);color:var(--bt);margin-bottom:10px}
.card h2{font:700 25px/1.25 'Fredoka',system-ui,sans-serif;margin-bottom:8px}
.card p{font:700 16px/1.6 'Nunito',sans-serif;color:#4b3f58;white-space:pre-line;margin-bottom:14px}
.card .perf{border-top:2px dashed #d9cfe6;margin:4px -6px 12px}
.card.c-kupon{border-top:10px solid var(--ac)}
.card.c-grand{background:linear-gradient(160deg,#fff8dc,#ffe9a8);box-shadow:0 0 0 4px #ffd166,0 0 60px 10px #ffd16699}
.card.c-grand .badge{animation:beat 1s ease-in-out infinite}
.pola{background:#fff;padding:10px 10px 4px;box-shadow:0 14px 30px -10px #0006;transform:rotate(-2deg);margin:2px auto 14px;width:min(80%,260px);border:1px solid #eee}
.pola img{display:block;width:100%;aspect-ratio:1/1.05;object-fit:cover}
.pfb{position:relative;display:grid;place-items:center;aspect-ratio:1/1.05;font-size:72px;background:linear-gradient(160deg,var(--p1),var(--p0))}
.pfb small{position:absolute;left:0;right:0;bottom:8px;font:800 12px 'Nunito',sans-serif;color:#fff;text-shadow:0 1px 6px #0007}
.card.c-foto h2{font:600 28px/1.2 'Caveat',cursive;margin-bottom:12px}

/* finale */
.fin{justify-content:flex-start;padding-top:70px}
.fin h1{font:700 clamp(26px,7vw,34px)/1.2 'Fredoka',system-ui,sans-serif}
.msgbox{background:#fff;color:#231a2e;border-radius:22px;padding:18px;text-align:left;font:700 17px/1.65 'Nunito',sans-serif;white-space:pre-line;width:100%;max-width:400px;box-shadow:0 16px 30px -14px #0006}
.cl{width:100%;max-width:400px;display:flex;flex-direction:column;gap:8px;text-align:left}
.cl h3{font:700 15px 'Fredoka',system-ui,sans-serif;opacity:.9}
.row{display:flex;align-items:center;justify-content:space-between;gap:10px;background:rgba(255,255,255,.92);color:#231a2e;border-radius:16px;padding:10px 14px;font-weight:800}
.row small{display:block;font-weight:700;color:#6b5f78}
.mini{border:0;border-radius:99px;padding:8px 14px;background:var(--ac);color:var(--bt);font:800 13px 'Nunito',sans-serif;text-decoration:none;white-space:nowrap;cursor:pointer}
.acts{width:100%;display:flex;flex-direction:column;align-items:center;margin-top:4px}

.cf{position:absolute;left:var(--x);top:var(--y);font-size:22px;animation:burst 1.7s cubic-bezier(.15,.8,.3,1) forwards}
.cf.sq{width:10px;height:14px;border-radius:3px}
@keyframes up{from{opacity:0;transform:translateY(24px)}to{opacity:1;transform:none}}
@keyframes fade{from{opacity:0}to{opacity:1}}
@keyframes pop{from{opacity:0;transform:scale(.5)}to{opacity:1;transform:none}}
@keyframes bob{from{transform:translateY(0)}to{transform:translateY(-9%)}}
@keyframes jig{from{transform:translate(-12%,-9%) rotate(-14deg)}to{transform:translate(12%,9%) rotate(14deg)}}
@keyframes beat{50%{scale:1.07}}
@keyframes ping{0%{box-shadow:0 8px 14px -4px #0007,0 0 0 0 var(--ac)}80%,100%{box-shadow:0 8px 14px -4px #0007,0 0 0 18px transparent}}
@keyframes out{0%{transform:translate(-50%,40%) scale(.2);opacity:0}30%{opacity:1}65%{transform:translate(-50%,-16%) scale(1.15)}100%{transform:translate(-50%,0) scale(1)}}
@keyframes burst{to{transform:translate(var(--dx),var(--dy)) rotate(var(--rot));opacity:0}}

/* HP landscape (layar pendek) */
@media (max-height:500px) and (orientation:landscape){
  .screen{padding:46px 18px 12px}
  .play{flex-direction:row;gap:26px}
  .machine{--m:min(30vw,43dvh)}
  .info{max-width:300px}
  .intro h1{font-size:30px}.stack{display:none}
  .card{padding:16px 18px}.card .badge{font-size:38px}.card h2{font-size:21px}.card p{font-size:14px;margin-bottom:8px}
  .pola{width:min(46%,150px)}
  .fin{padding-top:52px}
}
@media (prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:.01ms!important;animation-iteration-count:1!important;transition-duration:.01ms!important}}
</style>
</head>
<body>
<div id="fx" aria-hidden="true"></div>
<div class="app" id="app">
  <div class="top">
    @if ($demo)
    <span class="dlbl" aria-hidden="true">Contoh tampilan</span>
    <button type="button" class="chip" data-th="permen" aria-pressed="false">Permen</button>
    <button type="button" class="chip" data-th="arcade" aria-pressed="false">Arcade</button>
    <button type="button" class="chip" data-th="emas" aria-pressed="false">Emas</button>
    @endif
    <button type="button" class="sbtn" id="sbtn" aria-pressed="true" aria-label="Matikan suara">🔊</button>
  </div>

  <section class="screen intro" id="intro">
    <div class="stack" aria-hidden="true">
      <div class="cap"><i class="top"></i><i class="bot"></i></div>
      <div class="cap"><i class="top"></i><i class="bot"></i></div>
      <div class="cap"><i class="top"></i><i class="bot"></i></div>
    </div>
    <h1 id="ihead"></h1>
    <div class="to" id="ito"></div>
    <div class="fr" id="ifrom"></div>
    <p class="wel" id="iwel"></p>
    <button type="button" class="btn big" id="start">Mulai Main 🎁</button>
  </section>

  <section class="screen play" id="play" hidden>
    <div class="machine" id="machine">
      <div class="dome" id="dome"></div>
      <div class="base">
        <div class="lbl" aria-hidden="true">GACHA</div>
        <button type="button" class="dial hint" id="dial" aria-label="Putar tuas gacha"></button>
        <div class="chute" aria-hidden="true"></div>
      </div>
      <button type="button" class="drop cap" id="drop" aria-label="Ketuk untuk membuka kapsul" hidden><i class="top"></i><i class="bot"></i></button>
    </div>
    <div class="info">
      <p class="status" id="status" aria-live="polite"></p>
      <div class="tray" id="tray"></div>
      <div class="counter" id="counter"></div>
    </div>
  </section>

  <section class="screen fin" id="finale" hidden>
    <h1 id="fhead" tabindex="-1">Semua hadiah sudah terbuka! 🎉</h1>
    <div class="msgbox" id="fmsg"></div>
    <div class="cl" id="fcl" hidden></div>
    <div class="acts" id="facts"></div>
  </section>

  <div class="modal" id="modal" hidden role="dialog" aria-modal="true" aria-labelledby="mtitle">
    <div class="card" id="mcard"></div>
  </div>
</div>
<div class="dhint" aria-hidden="true">Klik tuas atau tekan Spasi untuk memutar · Esc untuk menutup kartu</div>

<script>
const cfg = {
  sender:    {{ $J($senderName) }},
  recipient: {{ $J($recipientName) }},
  whatsapp:  {{ $J($wa) }},
  headline:  {{ $J($headline) }},
  welcome:   {{ $J($pick('welcome_text', '')) }},
  items:     {{ $J($caps) }},
  grand:     {{ $J(['t' => 'grand', 'h' => $grandTitle, 'x' => $grandText]) }},
  music:     {{ $J($music) }},
  demo:      {{ $J($demo) }},
  orderUrl:  {{ $J($orderUrl) }},
  message:   {{ $J(data_get($p, 'message_content') ?: ($demo ? $demoMsg : 'Semoga hadiah-hadiah kecil ini membuat harimu menyenangkan.')) }}
};

const $ = s => document.querySelector(s);
const mk = (t, c, x) => { const e = document.createElement(t); if (c) e.className = c; if (x != null) e.textContent = x; return e; };
const rnd = (a, b) => a + Math.random() * (b - a);
const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
const root = document.documentElement;
const intro = $('#intro'), play = $('#play'), fin = $('#finale'), modal = $('#modal'), mcard = $('#mcard');
const dome = $('#dome'), dial = $('#dial'), drop = $('#drop'), statusEl = $('#status'), tray = $('#tray'), counter = $('#counter'), sbtn = $('#sbtn');

let soundOn = true, busy = false, pending = null, started = false, rot = 0, lastFocus = null, closeThen = null;
let queue = [], opened = [];
const TOTAL = cfg.items.length;

// ===== tema (hanya terlihat di demo) =====
function applyTheme(n) {
  root.dataset.theme = n;
  document.querySelectorAll('.chip').forEach(c => c.setAttribute('aria-pressed', c.dataset.th === n ? 'true' : 'false'));
}
applyTheme(root.dataset.theme);
document.querySelectorAll('.chip').forEach(c => c.onclick = () => applyTheme(c.dataset.th));

// ===== suara: efek singkat (WebAudio) + musik latar =====
let ac;
function tone(f, t = 0, d = .12, type = 'sine', v = .07) {
  if (!soundOn) return;
  try {
    ac = ac || new (window.AudioContext || window.webkitAudioContext)();
    const o = ac.createOscillator(), g = ac.createGain(), s = ac.currentTime + t;
    o.type = type; o.frequency.setValueAtTime(f, s); g.gain.setValueAtTime(v, s); g.gain.exponentialRampToValueAtTime(.0001, s + d);
    o.connect(g); g.connect(ac.destination); o.start(s); o.stop(s + d + .02);
  } catch (e) {}
}
const SFX = {
  pull: () => [0, 1, 2, 3, 4, 5].forEach(i => tone(180 + i * 30, i * .1, .07, 'square', .035)),
  drop: () => { tone(220, 0, .12, 'triangle', .1); tone(140, .1, .14, 'triangle', .1); },
  pop:  () => [523, 659, 784, 1047].forEach((f, i) => tone(f, i * .07, .16, 'sine', .08)),
  win:  () => [523, 659, 784, 1047, 1319].forEach((f, i) => tone(f, i * .11, .3, 'triangle', .08))
};
const sfx = n => SFX[n] && SFX[n]();
const vib = ms => { try { navigator.vibrate && navigator.vibrate(ms); } catch (e) {} };

let mEl = null;
function mPlay(on) {
  if (!cfg.music) return;
  const yt = cfg.music.t === 'yt';
  if (!mEl) {
    if (!on) return;
    if (yt) {
      mEl = document.createElement('iframe');
      mEl.allow = 'autoplay'; mEl.tabIndex = -1; mEl.setAttribute('aria-hidden', 'true'); mEl.title = 'Musik latar';
      mEl.style.cssText = 'position:fixed;left:-9px;top:-9px;width:1px;height:1px;opacity:0;pointer-events:none;border:0';
      mEl.src = `https://www.youtube.com/embed/${cfg.music.s}?autoplay=1&loop=1&playlist=${cfg.music.s}&controls=0&playsinline=1&enablejsapi=1`;
      document.body.appendChild(mEl);
    } else { mEl = new Audio(cfg.music.s); mEl.loop = true; }
  }
  if (yt) { if (mEl.contentWindow) mEl.contentWindow.postMessage(JSON.stringify({event: 'command', func: on ? 'playVideo' : 'pauseVideo', args: []}), '*'); }
  else if (on) mEl.play().catch(() => {}); else mEl.pause();
}
sbtn.onclick = () => {
  soundOn = !soundOn;
  sbtn.textContent = soundOn ? '🔊' : '🔇';
  sbtn.setAttribute('aria-pressed', soundOn ? 'true' : 'false');
  sbtn.setAttribute('aria-label', soundOn ? 'Matikan suara' : 'Nyalakan suara');
  if (started) mPlay(soundOn);
};

// ===== efek visual =====
const COL = ['#ff5ea8', '#ffd166', '#ffffff', '#4cc9f0', '#9b5de5'];
function burst(x, y, n) {
  if (reduce) return;
  for (let i = 0; i < n; i++) {
    const s = mk('span', 'cf' + (i % 3 ? '' : ' sq')), a = rnd(0, 6.28), d = rnd(80, 280);
    if (i % 3) s.textContent = ['✨', '💛', '🎉', '⭐', '🎁'][i % 5]; else s.style.background = COL[i % 5];
    s.style.cssText += `--x:${x}px;--y:${y}px;--dx:${Math.cos(a) * d}px;--dy:${Math.sin(a) * d + rnd(0, 120)}px;--rot:${rnd(-540, 540)}deg`;
    $('#fx').appendChild(s); setTimeout(() => s.remove(), 1800);
  }
}
const burstAt = (el, n) => { const r = el.getBoundingClientRect(); burst(r.left + r.width / 2, r.top + r.height / 2, n); };

// kapsul: dua belahan, warna lewat --c
function capEl(tag, color) { const c = mk(tag, 'cap'); c.style.setProperty('--c', color); c.append(mk('i', 'top'), mk('i', 'bot')); return c; }

// isi kubah dengan bola-bola
(function () {
  for (let i = 0; i < 11; i++) {
    const b = capEl('div', `var(--p${i % 5})`); b.classList.add('bal');
    b.style.left = rnd(6, 70) + '%'; b.style.top = rnd(34, 70) + '%';
    b.style.setProperty('--d', rnd(1.6, 3) + 's'); b.style.setProperty('--dl', '-' + rnd(0, 3) + 's');
    b.style.rotate = rnd(-40, 40) + 'deg';
    dome.appendChild(b);
  }
})();

// ===== data permainan =====
function shuffle(a) { a = a.slice(); for (let i = a.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [a[i], a[j]] = [a[j], a[i]]; } return a; }
function reset() {
  queue = shuffle(cfg.items).map((it, i) => Object.assign({}, it, {ci: i % 5})).concat([cfg.grand]);
  opened = []; pending = null; busy = false;
  drop.hidden = true; drop.classList.remove('opening');
}
const normalOpened = () => opened.filter(x => x.t !== 'grand');

function updateUI() {
  const got = normalOpened().length;
  tray.replaceChildren();
  for (let i = 0; i < TOTAL; i++) {
    const it = normalOpened()[i];
    if (it) {
      const b = mk('button', 'slot on'); b.type = 'button'; b.setAttribute('aria-label', 'Lihat lagi: ' + it.h);
      b.append(capEl('span', `var(--p${it.ci})`)); b.onclick = () => showCard(it, false); tray.appendChild(b);
    } else tray.appendChild(mk('span', 'slot'));
  }
  counter.textContent = `Terkumpul ${got} dari ${TOTAL}`;
  dial.classList.toggle('hint', !pending && !busy);
  statusEl.textContent = pending ? 'Ketuk kapsulnya untuk membuka! 👆'
    : queue.length === 1 ? 'Tinggal satu lagi: HADIAH UTAMA! Putar tuasnya 🏆'
    : got === 0 ? 'Putar tuas untuk mengambil kapsul pertamamu 🎰' : 'Putar lagi, masih ada kapsul lainnya! 🎰';
}

// ===== aksi utama =====
function pull() {
  if (busy || !modal.hidden || !queue.length) return;
  if (pending) { drop.focus({preventScroll: true}); return; }
  busy = true; updateUI(); sfx('pull'); vib(15);
  rot += 180; dial.style.setProperty('--rot', rot + 'deg');
  dome.classList.add('shake');
  setTimeout(dropCapsule, reduce ? 60 : 900);
}
function dropCapsule() {
  dome.classList.remove('shake');
  const it = queue[0]; pending = it; busy = false;
  drop.className = 'drop cap' + (it.t === 'grand' ? ' grand' : '');
  drop.style.setProperty('--c', it.t === 'grand' ? '#ffd166' : `var(--p${it.ci})`);
  drop.hidden = false; sfx('drop'); vib(25); updateUI();
  drop.focus({preventScroll: true});
}
function openDrop() {
  if (!pending || busy) return;
  busy = true; drop.classList.add('opening'); sfx('pop'); vib(30);
  const it = pending, r = drop.getBoundingClientRect();
  burst(r.left + r.width / 2, r.top + r.height / 2, it.t === 'grand' ? 70 : 22);
  setTimeout(() => {
    drop.hidden = true; queue.shift(); pending = null; busy = false; opened.push(it);
    updateUI(); showCard(it, true);
  }, reduce ? 0 : 480);
}

// dial: ketuk atau seret
let dx0 = 0, dy0 = 0, dDown = false, dMoved = false;
dial.addEventListener('pointerdown', e => { dDown = true; dMoved = false; dx0 = e.clientX; dy0 = e.clientY; });
dial.addEventListener('pointermove', e => { if (dDown && !dMoved && Math.hypot(e.clientX - dx0, e.clientY - dy0) > 28) { dMoved = true; pull(); } });
addEventListener('pointerup', () => { dDown = false; });
dial.addEventListener('click', () => { if (!dMoved) pull(); dMoved = false; });
drop.addEventListener('click', openDrop);

// ===== kartu hadiah =====
function showCard(it, fresh) {
  lastFocus = document.activeElement;
  mcard.replaceChildren(); mcard.className = 'card c-' + it.t;
  const icon = {pesan: '💌', kupon: '🎟️', foto: '📸', grand: '🏆'}[it.t];
  const h = mk('h2', '', it.h); h.id = 'mtitle';
  if (it.t === 'foto') {
    const po = mk('div', 'pola'); let im;
    if (it.u) { im = new Image(); im.alt = it.h; im.src = it.u; im.onerror = () => im.replaceWith(mk('div', 'pfb', '📷')); }
    else { im = mk('div', 'pfb', cfg.demo ? '🌅' : '📷'); if (cfg.demo) im.append(mk('small', '', 'Foto kamu di sini')); }
    po.appendChild(im); mcard.append(po, h);
  } else {
    if (it.t === 'kupon') mcard.append(mk('div', 'tag', 'KUPON'));
    else if (it.t === 'grand') mcard.append(mk('div', 'tag', 'HADIAH UTAMA'));
    mcard.append(mk('div', 'badge', icon), h);
    if (it.x) mcard.append(mk('p', '', it.x));
    if (it.t === 'kupon' || it.t === 'grand') {
      mcard.append(mk('div', 'perf'));
      if (cfg.whatsapp && fresh) mcard.append(claimLink(it, 'btn'));
    }
  }
  const last = fresh && it.t === 'grand';
  const label = !fresh ? 'Tutup' : last ? 'Lihat pesan terakhir 💌' : queue.length === 1 ? 'Putar hadiah utama 🏆' : 'Lanjut putar 🎰';
  const go = mk('button', 'btn' + ((cfg.whatsapp && fresh && (it.t === 'kupon' || it.t === 'grand')) ? ' ghost' : ''), label); go.type = 'button'; go.id = 'mgo';
  go.onclick = () => closeCard(last);
  mcard.append(go);
  closeThen = last; modal.hidden = false; go.focus({preventScroll: true});
  if (fresh && it.t === 'grand') { sfx('win'); const r = mcard.getBoundingClientRect(); setTimeout(() => burst(innerWidth / 2, innerHeight * .35, 80), 200); }
}
function claimLink(it, cls) {
  const a = mk('a', cls, 'Klaim lewat WhatsApp 🎁'); a.target = '_blank'; a.rel = 'noopener';
  a.href = `https://wa.me/${cfg.whatsapp}?text=${encodeURIComponent(`Aku klaim hadiah: ${it.h} 🎁`)}`; return a;
}
function closeCard(toFinale) {
  modal.hidden = true; mcard.replaceChildren();
  if (toFinale) { showFinale(); return; }
  updateUI();
  const t = pending ? drop : (lastFocus && document.contains(lastFocus) ? lastFocus : dial);
  t.focus({preventScroll: true});
}
modal.addEventListener('keydown', e => {
  if (e.key === 'Escape') { e.preventDefault(); const g = $('#mgo'); g && g.click(); }
  if (e.key === 'Tab') {
    const f = [...mcard.querySelectorAll('a,button')]; if (!f.length) return;
    const i = f.indexOf(document.activeElement);
    if (e.shiftKey && i <= 0) { e.preventDefault(); f[f.length - 1].focus(); }
    else if (!e.shiftKey && i === f.length - 1) { e.preventDefault(); f[0].focus(); }
  }
});

// ===== penutup =====
function showFinale() {
  play.hidden = true; fin.hidden = false;
  $('#fmsg').textContent = cfg.message;
  const prizes = opened.filter(x => x.t === 'kupon' || x.t === 'grand');
  const cl = $('#fcl'); cl.replaceChildren();
  if (prizes.length) {
    cl.hidden = false; cl.append(mk('h3', '', 'Kupon & hadiahmu'));
    prizes.forEach(it => {
      const row = mk('div', 'row'), left = mk('div'); left.append(document.createTextNode((it.t === 'grand' ? '🏆 ' : '🎟️ ') + it.h));
      if (it.x) left.append(mk('small', '', it.x));
      row.append(left); if (cfg.whatsapp) row.append(claimLink(it, 'mini')); cl.appendChild(row);
    });
  } else cl.hidden = true;
  const a = $('#facts'); a.replaceChildren();
  if (cfg.demo) { const o = mk('a', 'btn', 'Buat gacha kamu sendiri'); o.href = cfg.orderUrl; a.appendChild(o); }
  else if (cfg.whatsapp) {
    const w = mk('a', 'btn', `Balas ke ${cfg.sender || 'dia'} 💛`); w.target = '_blank'; w.rel = 'noopener';
    w.href = `https://wa.me/${cfg.whatsapp}?text=${encodeURIComponent('Aku sudah buka semua hadiahnya, makasih ya 💛')}`; a.appendChild(w);
  }
  const again = mk('button', 'btn ghost', 'Main lagi'); again.type = 'button'; again.onclick = replay; a.appendChild(again);
  sfx('win'); burst(innerWidth / 2, innerHeight * .25, 70);
  $('#fhead').focus({preventScroll: true});
}
function replay() { fin.hidden = true; play.hidden = false; reset(); updateUI(); dial.focus({preventScroll: true}); }

// ===== intro =====
$('#ihead').textContent = cfg.headline + '!';
$('#ito').textContent = cfg.recipient ? `untuk ${cfg.recipient} 🎁` : 'untukmu 🎁';
$('#ifrom').textContent = cfg.sender ? `dari ${cfg.sender}` : '';
$('#iwel').textContent = cfg.welcome || 'Ada mesin gacha kecil berisi kejutan. Putar tuasnya dan buka kapsulnya satu per satu!';
$('#start').onclick = () => {
  started = true; intro.hidden = true; play.hidden = false;
  if (soundOn) mPlay(true);
  sfx('pop'); reset(); updateUI(); dial.focus({preventScroll: true});
};

// pintasan keyboard
addEventListener('keydown', e => {
  if (e.key !== ' ' || e.target.closest('a,button') || !modal.hidden || play.hidden) return;
  e.preventDefault(); pending ? openDrop() : pull();
});

reset();
</script>
</body>
</html>