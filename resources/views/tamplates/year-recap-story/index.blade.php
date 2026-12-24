@php
    /*
    | Sumber data:
    |  website_personalizations : sender_name, recipient_name, gift_title,
    |                             message_content (= pesan), media_gallery (foto)
    |  component_configs        : whatsapp_number, max_photos (opsional)
    |  component_configs.custom_fields.* : year, stats, top_lists, photo_captions,
    |                                      next_year_wish, theme, song_url
    |
    | Variabel opsional dari controller:
    |  $maxPhotos : batas foto sesuai paket (default 6, maks 12)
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
    $giftTitle     = data_get($p, 'gift_title') ?: 'Rekap Tahun Kita';

    // tombol "Buat rekap kamu sendiri" di akhir demo (kirim $orderUrl dari controller, default ke beranda)
    $orderUrl = (string) ($orderUrl ?? url('/'));

    // di demo tidak ada tombol WhatsApp (diganti tombol ajakan beli)
    $wa = preg_replace('/\D+/', '', (string) ($cc['whatsapp_number'] ?? ''));
    if (str_starts_with($wa, '0')) { $wa = '62' . substr($wa, 1); }

    $year = (int) $pick('year', now()->year);
    if ($year < 2000 || $year > 2100) { $year = now()->year; }

    $t = strtolower($pick('theme', 'malam'));
    $theme = str_contains($t, 'senja') ? 'senja' : (str_contains($t, 'fajar') ? 'fajar' : 'malam');
    // di demo, tema bisa dipilih lewat ?theme=senja
    if ($demo && in_array(request('theme'), ['malam', 'senja', 'fajar'], true)) { $theme = request('theme'); }

    // batas foto: variabel controller -> component_configs.max_photos -> 6
    $maxPhotos = max(1, min(12, (int) ($maxPhotos ?? ($cc['max_photos'] ?? 6))));

    // "a | b | c" per baris -> array bagian, minimal $min bagian terisi
    $rows = fn ($v, $min) => collect($lines($v))
        ->map(fn ($l) => array_map('trim', explode('|', $l)))
        ->filter(fn ($r) => count($r) >= $min && $r[0] !== '' && $r[1] !== '')->values();

    // ----- data contoh (hanya tampil di mode demo) -----
    $demoStats = "Hari bersama|365|Tidak ada hari tanpa kamu\nKota yang kita datangi|12|Dari Bandung sampai Tokyo\nPesan yang kita kirim|1204|Dan aku masih mau baca semuanya\nFoto yang kita ambil|2480|Hampir semuanya kamu yang tertawa\nSecangkir kopi berdua|87|Dan satu kopi tumpah di jaketku";
    $demoTop   = "Tempat favorit|Kafe pojok|Pantai sore|Taman kota\nLagu yang sering kita putar|Lagu pertama kita|Lagu perjalanan malam|Lagu yang selalu diputar ulang\nMakanan favorit|Nasi goreng tengah malam|Mie ayam depan kampus|Es krim akhir pekan";
    $demoCaps  = "Kopi pertama kita\nSore di pantai itu\nLiburan yang tak direncanakan\nMakan malam favoritku";
    $demoMsg   = "Tahun ini banyak hal berubah, tapi kamu tetap jadi bagian paling menyenangkan dari semuanya.\n\nTerima kasih sudah sabar, sudah tertawa bersamaku, dan sudah tetap tinggal di hari-hari yang tidak mudah.";
    $demoWish  = 'Semoga tahun depan kita punya lebih banyak kota untuk didatangi dan lebih banyak cerita untuk diulang.';

    $stats = $rows($cf['stats'] ?? ($demo ? $demoStats : []), 2)->take(6)
        ->map(fn ($r) => ['l' => $r[0], 'v' => $r[1], 'n' => $r[2] ?? ''])->all();
    $tops = $rows($cf['top_lists'] ?? ($demo ? $demoTop : []), 3)->take(3)
        ->map(fn ($r) => ['t' => $r[0], 'i' => array_slice(array_values(array_filter(array_slice($r, 1), 'strlen')), 0, 5)])
        ->filter(fn ($x) => count($x['i']) >= 2)->values()->all();

    $photos = collect($arr(data_get($p, 'media_gallery')))->filter()->map(fn ($i) => $toUrl($i))->take($maxPhotos)->values()->all();

    // musik latar: tautan YouTube atau file audio langsung (mp3/m4a/ogg/wav/aac)
    $songRaw = trim((string) ($cf['song_url'] ?? data_get($cc, 'sections.music.song_url', '')));
    $music = null;
    if ($songRaw !== '' && filter_var($songRaw, FILTER_VALIDATE_URL)) {
        if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/))([\w-]{11})~i', $songRaw, $m)) {
            $music = ['t' => 'yt', 's' => $m[1]];
        } elseif (preg_match('/\.(mp3|m4a|ogg|wav|aac)$/i', (string) parse_url($songRaw, PHP_URL_PATH))) {
            $music = ['t' => 'audio', 's' => $songRaw];
        }
    }

    $ogDesc = 'Rekap ' . $year . ($senderName ? ' dari ' . $senderName : '') . ($recipientName ? ' untuk ' . $recipientName : '');
@endphp
<!DOCTYPE html>
<html lang="id">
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
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=Manrope:wght@500;700&family=Caveat:wght@600&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0;-webkit-tap-highlight-color:transparent}
body{min-height:100vh;min-height:100dvh;background:#0b0b16;display:grid;place-items:center;font-family:'Manrope',sans-serif}
/* latar ambient di layar lebar: warnanya mengikuti slide yang tampil */
body::before{content:"";position:fixed;inset:0;z-index:-1;pointer-events:none;opacity:.6;background:radial-gradient(70vmax 70vmax at 12% 8%,var(--a2,#6a2ccf),transparent 65%),radial-gradient(70vmax 70vmax at 92% 96%,var(--a1,#1b1464),transparent 65%)}
.stage{display:flex;align-items:center;justify-content:center;gap:28px}
.nav,.dhint{display:none}
#fx{position:fixed;inset:0;pointer-events:none;z-index:50;overflow:hidden}
.story{position:relative;width:min(100vw,430px);height:100vh;height:100dvh;max-height:820px;overflow:hidden;background:#111;color:var(--fg,#fff);user-select:none;-webkit-user-select:none;touch-action:manipulation}
/* tablet / PC: bingkai story ber-rasio ponsel, ikut tinggi jendela (maks. 880px) */
@media (min-width:500px){.story{border-radius:28px;max-height:none;height:min(94dvh,880px);width:min(100vw,max(430px,calc(min(94dvh,880px)*.56)));box-shadow:0 30px 90px #000c}}
@media (hover:hover){.story{cursor:pointer}}
/* PC dengan mouse: tombol panah di kiri-kanan + petunjuk keyboard */
@media (min-width:900px) and (hover:hover){
  .nav{display:grid;place-items:center;width:52px;height:52px;border-radius:50%;border:0;cursor:pointer;font-size:28px;line-height:1;background:rgba(255,255,255,.14);color:#fff;backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);transition:background .2s,transform .2s}
  .nav:hover{background:rgba(255,255,255,.28);transform:scale(1.08)}
  .dhint{display:block;position:fixed;left:0;right:0;bottom:10px;text-align:center;font:600 12px 'Manrope',sans-serif;color:rgba(255,255,255,.55);pointer-events:none}
}
.sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:pre-line}
.bars{position:absolute;z-index:20;top:max(10px,env(safe-area-inset-top));left:12px;right:12px;display:flex;gap:4px}
.bars i{flex:1;height:3px;border-radius:3px;background:rgba(128,128,128,.4);overflow:hidden}
.bars b{display:block;height:100%;width:0;background:var(--fg)}
.dbar{position:absolute;z-index:21;top:calc(max(10px,env(safe-area-inset-top)) + 14px);left:12px;right:12px;display:flex;align-items:center;gap:6px}
.dlbl{font:700 11px 'Manrope',sans-serif;padding:4px 9px;border-radius:99px;background:rgba(0,0,0,.35);color:#fff;margin-right:auto;pointer-events:none}
.chip{border:0;border-radius:99px;padding:5px 11px;font:700 11px 'Manrope',sans-serif;cursor:pointer;background:rgba(0,0,0,.35);color:#fff}
.chip[aria-pressed=true]{background:#fff;color:#1a1a2e}
.mbtn{position:absolute;z-index:21;top:calc(max(10px,env(safe-area-inset-top)) + 12px);right:12px;width:34px;height:34px;border-radius:50%;border:0;cursor:pointer;font-size:16px;line-height:34px;text-align:center;background:rgba(0,0,0,.35);color:#fff;backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px)}
.slide{position:absolute;inset:0;isolation:isolate;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:72px 28px 56px;overflow:hidden;animation:fin .45s both}
.slide::before{content:"";position:absolute;z-index:-1;left:-90px;top:-70px;width:340px;height:340px;border-radius:50%;background:var(--ac);filter:blur(80px);opacity:.38;animation:drift 9s ease-in-out infinite alternate}
@media (max-width:500px){.slide::before{filter:blur(56px)}}
.sp{position:absolute;z-index:-1;bottom:-12px;border-radius:50%;background:var(--fg);opacity:.5;animation:rise linear infinite}
.story.hold .slide *{animation-play-state:paused!important}
.k{font:700 18px 'Manrope',sans-serif;opacity:.9;margin-bottom:12px;animation:up .6s both}
.num{font:800 clamp(64px,22vw,112px)/1 'Syne',sans-serif;animation:pop .7s .15s cubic-bezier(.3,1.6,.5,1) both}
.note{font:700 19px/1.45 'Manrope',sans-serif;max-width:26ch;margin-top:18px;animation:up .7s 1s both}

/* sampul */
.ttl{display:flex}.ch{display:inline-block;font:800 clamp(42px,14vw,66px) 'Syne',sans-serif;animation:chr .7s cubic-bezier(.3,1.6,.5,1) both}
.yr{font:800 clamp(92px,34vw,150px)/1 'Syne',sans-serif;color:transparent;-webkit-text-stroke:2px var(--fg);animation:fill 1s .8s both}
.nm{font:700 20px 'Manrope',sans-serif;margin-top:16px;animation:up .7s 1.2s both}
.hint{position:absolute;bottom:34px;font-size:13px;opacity:.75;animation:up .6s 2s both}

/* foto */
.slide.ph{--fg:#fff}
.pbg{position:absolute;inset:-30px;z-index:-1;background-size:cover;background-position:center;filter:blur(26px) brightness(.55)}
.pola{width:min(74%,290px);background:#fff;padding:12px 12px 8px;box-shadow:0 24px 50px -10px #000a;transform:rotate(var(--r));animation:drop .9s cubic-bezier(.3,1.4,.5,1) both}
.pola img{display:block;width:100%;aspect-ratio:1/1.1;object-fit:cover}
.pfb{position:relative;aspect-ratio:1/1.1;display:grid;place-items:center;font-size:56px;background:#ffe3e8}
.pfb small{position:absolute;left:0;right:0;bottom:10px;font:700 12px 'Manrope',sans-serif;color:#fff;text-shadow:0 1px 6px #0007;letter-spacing:.3px}
.cap{font:600 27px/1.2 'Caveat',cursive;color:#222;padding:8px 4px 2px}

/* top */
.tl{list-style:none;width:100%;margin-top:6px}
.tl li{display:flex;align-items:center;gap:16px;text-align:left;font:800 22px/1.25 'Syne',sans-serif;padding:12px 0;border-bottom:2px solid rgba(128,128,128,.35);animation:left .6s both}
.tl b{font:800 40px 'Syne',sans-serif;min-width:40px;color:var(--ac)}

/* pesan + penutup */
.msg{background:rgba(255,255,255,.16);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);border-radius:22px;padding:22px;text-align:left;font:700 19px/1.6 'Manrope',sans-serif;white-space:pre-line;min-height:150px;width:100%;max-height:56vh;overflow-y:auto}
.recap{width:100%;background:rgba(255,255,255,.18);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);border:2px solid rgba(255,255,255,.35);border-radius:26px;padding:24px 18px;animation:pop .8s cubic-bezier(.3,1.5,.5,1) both}
.rk{font:800 34px 'Syne',sans-serif}.rn{font-weight:700;margin:4px 0 16px}
.rg{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:16px}
.rg div{background:rgba(255,255,255,.2);border-radius:14px;padding:10px 4px}
.rg b{display:block;font:800 24px 'Syne',sans-serif}.rg span{font-size:12px;font-weight:700;opacity:.9}
.rw{font-weight:700;font-size:16px;line-height:1.5;margin-bottom:10px}.ry{font:800 17px 'Syne',sans-serif}
.acts{width:100%;margin-top:16px;animation:up .6s 1s both}
.btn{display:block;width:100%;border:0;border-radius:99px;cursor:pointer;background:#fff;color:#1a1a2e;font:800 15px 'Manrope',sans-serif;padding:14px;text-decoration:none;text-align:center;margin-bottom:10px;box-shadow:0 8px 20px -8px #0006}
.btn.ghost{background:transparent;color:var(--fg);border:2px solid var(--fg);box-shadow:none}
button:focus-visible,a:focus-visible{outline:3px solid #ffd23f;outline-offset:3px}

.cf{position:absolute;left:var(--x);top:var(--y);font-size:22px;animation:burst 1.7s cubic-bezier(.15,.8,.3,1) forwards}
.cf.sq{width:10px;height:14px;border-radius:3px}
@keyframes fin{from{opacity:0;transform:scale(1.04)}to{opacity:1;transform:none}}
@keyframes drift{to{transform:translate(160px,260px) scale(1.3)}}
@keyframes rise{to{transform:translateY(-110vh)}}
@keyframes up{from{opacity:0;transform:translateY(24px)}to{opacity:1;transform:none}}
@keyframes left{from{opacity:0;transform:translateX(-50px)}to{opacity:1;transform:none}}
@keyframes pop{from{opacity:0;transform:scale(.4)}to{opacity:1;transform:none}}
@keyframes chr{from{opacity:0;transform:translateY(60px) rotate(12deg)}to{opacity:1;transform:none}}
@keyframes fill{from{color:transparent}to{color:var(--fg)}}
@keyframes drop{from{opacity:0;transform:translateY(-120%) rotate(-20deg)}to{opacity:1;transform:rotate(var(--r))}}
@keyframes burst{to{transform:translate(var(--dx),var(--dy)) rotate(var(--rot));opacity:0}}
/* HP posisi landscape (layar pendek): padat supaya semua muat */
@media (max-height:500px) and (orientation:landscape){
  .slide{padding:44px 20px 20px}
  .num{font-size:clamp(48px,16vh,80px)}
  .yr{font-size:clamp(64px,26vh,110px)}
  .ch{font-size:clamp(32px,11vh,52px)}
  .k{font-size:15px;margin-bottom:6px}
  .note{font-size:15px;margin-top:8px}
  .nm{font-size:16px;margin-top:8px}
  .pola{width:min(34%,170px)}
  .cap{font-size:20px}
  .tl li{font-size:17px;padding:6px 0}.tl b{font-size:28px}
  .msg{font-size:16px;padding:14px;max-height:60vh;min-height:0}
  .recap{padding:14px}.rk{font-size:26px}.rg{margin-bottom:8px}.rg b{font-size:19px}.rw{font-size:14px;margin-bottom:6px}
  .btn{padding:10px;margin-bottom:6px}.acts{margin-top:8px}
  .hint{bottom:12px}
}
@media (prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:.01ms!important;animation-iteration-count:1!important;transition-duration:.01ms!important}.slide::before{filter:blur(40px)}.sp{display:none}}
</style>
</head>
<body>
<div id="fx" aria-hidden="true"></div>
<div class="stage">
<button type="button" class="nav" id="nprev" aria-label="Slide sebelumnya">‹</button>
<div class="story" id="story" role="region" aria-label="Rekap tahun kita. Ketuk kanan untuk lanjut, ketuk kiri untuk kembali, tahan untuk jeda.">
  <div class="bars" id="bars" aria-hidden="true"></div>
  @if ($demo)
  <div class="dbar">
    <span class="dlbl">Contoh tampilan</span>
    <button type="button" class="chip" data-th="malam" aria-pressed="false">Malam</button>
    <button type="button" class="chip" data-th="senja" aria-pressed="false">Senja</button>
    <button type="button" class="chip" data-th="fajar" aria-pressed="false">Fajar</button>
  </div>
  @endif
  @if ($music)
  <button type="button" class="mbtn" id="mbtn" aria-label="Putar musik" aria-pressed="false">🔇</button>
  @endif
</div>
<button type="button" class="nav" id="nnext" aria-label="Slide berikutnya">›</button>
</div>
<div class="dhint" aria-hidden="true">← → atau Spasi untuk berpindah · tahan klik untuk jeda</div>

<script>
const cfg = {
  sender:    {{ $J($senderName) }},
  recipient: {{ $J($recipientName) }},
  whatsapp:  {{ $J($wa) }},
  year:      {{ $J($year) }},
  theme:     {{ $J($theme) }},
  stats:     {{ $J($stats) }},
  tops:      {{ $J($tops) }},
  photos:    {{ $J($photos) }},
  captions:  {{ $J($lines($cf['photo_captions'] ?? ($demo ? $demoCaps : []))) }},
  music:     {{ $J($music) }},
  demo:      {{ $J($demo) }},
  orderUrl:  {{ $J($orderUrl) }},
  message:   {{ $J(data_get($p, 'message_content') ?: ($demo ? $demoMsg : 'Terima kasih sudah menemani tahun ini.')) }},
  wish:      {{ $J($pick('next_year_wish', $demo ? $demoWish : 'Semoga tahun depan kita punya lebih banyak cerita.')) }}
};

const TH = {
  malam: {fg: '#ffffff', ac: '#ff5ea8', p: [['#1b1464', '#6a2ccf'], ['#0f2a6b', '#2b7fff'], ['#3a0f5e', '#d6336c'], ['#0a1f44', '#00b4d8']]},
  senja: {fg: '#ffffff', ac: '#ffd166', p: [['#ff7b54', '#b8236e'], ['#e8455d', '#7a2a86'], ['#c8325f', '#4b2a7a'], ['#ff8a5c', '#d6336c']]},
  fajar: {fg: '#1a2340', ac: '#ff7aa8', p: [['#a8edea', '#fed6e3'], ['#fddb92', '#d1fdff'], ['#e0c3fc', '#8ec5fc'], ['#ffecd2', '#fcb69f']]}
};
const story = document.getElementById('story'), bars = document.getElementById('bars');
let th = TH[cfg.theme] || TH.malam;
function applyTheme(name) {
  th = TH[name] || TH.malam;
  story.style.setProperty('--fg', th.fg); story.style.setProperty('--ac', th.ac);
  document.querySelectorAll('.chip').forEach(c => c.setAttribute('aria-pressed', c.dataset.th === name ? 'true' : 'false'));
}
applyTheme(cfg.theme);
// demo: pemilih tema (tombol di pojok atas)
document.querySelectorAll('.chip').forEach(c => c.onclick = () => { applyTheme(c.dataset.th); show(idx); });

// demo: bingkai foto contoh (tanpa foto asli) berupa ilustrasi emoji
const DEMO_PH = [
  {e: '☕', g: ['#f6d365', '#fda085']},
  {e: '🌅', g: ['#ff9a9e', '#a18cd1']},
  {e: '🎡', g: ['#84fab0', '#8fd3f4']},
  {e: '🍜', g: ['#fbc2eb', '#a6c1ee']}
];

const mk = (t, c, x) => { const e = document.createElement(t); if (c) e.className = c; if (x != null) e.textContent = x; return e; };
const rnd = (a, b) => a + Math.random() * (b - a);
const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
const names = [cfg.sender, cfg.recipient].filter(Boolean).join(' & ');
const CAP = ['Hari yang tak terlupa', 'Kita tertawa di sini', 'Momen favoritku', 'Kenangan yang kusimpan', 'Hari yang sempurna', 'Dan aku ingin mengulangnya'];
let tw = null;   // state efek ketik pesan (dijalankan oleh loop, jadi ikut berhenti saat jeda)
let idx = 0, elapsed = 0, last = performance.now(), paused = false, hold;

// muat semua foto lebih awal supaya polaroid tidak tampil kosong
cfg.photos.forEach(u => { new Image().src = u; });

// ===== susunan slide (statistik dan foto selang-seling) =====
const S = [{t: 'cover', d: 4500}];
// foto asli, atau bingkai contoh bila demo dan belum ada foto
const pics = cfg.photos.length ? cfg.photos.map(u => ({u})) : (cfg.demo ? DEMO_PH.map(ph => ({ph})) : []);
for (let i = 0; i < Math.max(cfg.stats.length, pics.length); i++) {
  if (cfg.stats[i]) S.push({t: 'stat', d: 5200, s: cfg.stats[i]});
  if (pics[i]) S.push({t: 'photo', d: 5000, ...pics[i], c: cfg.captions[i] || CAP[i % CAP.length]});
}
cfg.tops.forEach(x => S.push({t: 'top', d: 6000, x}));
// durasi slide pesan mengikuti panjang teks (8,5 dtk sampai 30 dtk)
S.push({t: 'msg', d: Math.min(30000, Math.max(8500, cfg.message.length * 70 + 2500))}, {t: 'end', d: 0});
S.forEach(() => { const i = mk('i'); i.appendChild(mk('b')); bars.appendChild(i); });

// ===== musik latar =====
const mBtn = document.getElementById('mbtn');
let mEl = null, mOn = false;
function mSync() {
  if (!mBtn) return;
  mBtn.textContent = mOn ? '🔊' : '🔇';
  mBtn.setAttribute('aria-pressed', mOn ? 'true' : 'false');
  mBtn.setAttribute('aria-label', mOn ? 'Matikan musik' : 'Putar musik');
}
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
  mOn = on;
  if (yt) {
    if (mEl.contentWindow) mEl.contentWindow.postMessage(JSON.stringify({event: 'command', func: on ? 'playVideo' : 'pauseVideo', args: []}), '*');
  } else if (on) { mEl.play().catch(() => { mOn = false; mSync(); }); }
  else mEl.pause();
  mSync();
}
if (mBtn) mBtn.onclick = () => mPlay(!mOn);

// ===== efek =====
const COL = ['#ff5ea8', '#ffd166', '#ffffff', '#4cc9f0', '#9b5de5'];
function burst(x, y, n) {
  if (reduce) return;
  for (let i = 0; i < n; i++) {
    const s = mk('span', 'cf' + (i % 3 ? '' : ' sq')), a = rnd(0, 6.28), d = rnd(80, 260);
    if (i % 3) s.textContent = ['✨', '💛', '🎉', '⭐'][i % 4]; else s.style.background = COL[i % 5];
    s.style.cssText += `--x:${x}px;--y:${y}px;--dx:${Math.cos(a) * d}px;--dy:${Math.sin(a) * d + rnd(0, 120)}px;--rot:${rnd(-540, 540)}deg`;
    document.getElementById('fx').appendChild(s); setTimeout(() => s.remove(), 1800);
  }
}
function sparks(sl) {
  if (reduce) return;
  for (let i = 0; i < 14; i++) { const s = mk('span', 'sp'), z = rnd(3, 8); s.style.cssText = `left:${rnd(0, 100)}%;width:${z}px;height:${z}px;animation-duration:${rnd(6, 12)}s;animation-delay:-${rnd(0, 10)}s`; sl.appendChild(s); }
}
// hitung naik: waktunya dihitung sendiri sehingga ikut berhenti saat jeda dan berhenti bila slide sudah diganti
function count(node, txt) {
  const m = /^(\D*?)(\d[\d.,]*)(.*)$/.exec(txt);
  if (!m || reduce) { node.textContent = txt; return; }
  const end = parseInt(m[2].replace(/[.,]/g, ''), 10), delay = 250, dur = 1400;
  let el = 0, prev = performance.now(); node.textContent = m[1] + '0' + m[3];
  (function f(t) {
    if (!node.isConnected) return;
    const dt = Math.min(100, t - prev); prev = t; if (!paused) el += dt;
    if (el >= delay) {
      const k = Math.min(1, (el - delay) / dur);
      node.textContent = m[1] + Math.round(end * (1 - Math.pow(1 - k, 3))).toLocaleString('id-ID') + m[3];
      if (k >= 1) return;
    }
    requestAnimationFrame(f);
  })(prev);
}

// ===== pembuat tiap jenis slide =====
const R = {
  cover(sl) {
    const t = mk('div', 'ttl'); [...'Rekap'].forEach((c, i) => { const s = mk('span', 'ch', c); s.style.animationDelay = i * .09 + 's'; t.appendChild(s); });
    sl.append(t, mk('div', 'yr', cfg.year), mk('div', 'nm', names), mk('div', 'hint', 'Ketuk untuk lanjut, tahan untuk jeda'));
  },
  stat(sl, s) {
    const n = mk('div', 'num'); sl.append(mk('div', 'k', s.s.l), n); if (s.s.n) sl.append(mk('div', 'note', s.s.n)); count(n, s.s.v);
  },
  photo(sl, s, i) {
    sl.classList.add('ph'); const bg = mk('div', 'pbg');
    const p = mk('div', 'pola'); p.style.setProperty('--r', ((i % 2 ? 3 : -3) + rnd(-2, 2)).toFixed(1) + 'deg');
    let im;
    if (s.ph) {   // bingkai contoh untuk demo
      const g = `linear-gradient(160deg,${s.ph.g[0]},${s.ph.g[1]})`;
      bg.style.backgroundImage = g;
      im = mk('div', 'pfb', s.ph.e); im.style.background = g; im.style.fontSize = '96px'; im.setAttribute('role', 'img'); im.setAttribute('aria-label', 'Contoh foto');
      im.append(mk('small', '', 'Foto kamu di sini'));
    } else {
      bg.style.backgroundImage = `url("${s.u.replace(/"/g, '%22')}")`;
      im = new Image(); im.alt = 'Momen kita'; im.src = s.u; im.onerror = () => im.replaceWith(mk('div', 'pfb', '📷'));
    }
    p.append(im, mk('div', 'cap', s.c)); sl.append(bg, p);
  },
  top(sl, s) {
    sl.append(mk('div', 'k', s.x.t)); const ol = mk('ol', 'tl');
    s.x.i.forEach((t, j) => { const li = mk('li'); li.style.animationDelay = (.5 + j * .45) + 's'; li.append(mk('b', '', j + 1), mk('span', '', t)); ol.appendChild(li); });
    sl.append(ol);
  },
  msg(sl) {
    sl.append(mk('div', 'k', cfg.sender ? `Dari ${cfg.sender}` : 'Satu pesan untukmu'));
    const b = mk('div', 'msg'), t = cfg.message;
    // pembaca layar membaca teks lengkap, bukan efek ketiknya
    b.setAttribute('aria-hidden', 'true'); sl.append(b, mk('div', 'sr', t));
    if (reduce) { b.textContent = t; return; }
    const chars = Array.from(t);
    tw = {b, c: chars, s: Math.max(1, Math.ceil(chars.length / 150)), i: 0, a: 0};
  },
  end(sl) {
    const c = mk('div', 'recap'); c.append(mk('div', 'rk', `Rekap ${cfg.year}`), mk('div', 'rn', names));
    if (cfg.stats.length) { const g = mk('div', 'rg'); cfg.stats.slice(0, 3).forEach(s => { const d = mk('div'); d.append(mk('b', '', s.v), mk('span', '', s.l)); g.appendChild(d); }); c.appendChild(g); }
    c.append(mk('div', 'rw', cfg.wish), mk('div', 'ry', `Sampai jumpa di ${cfg.year + 1}`));
    const a = mk('div', 'acts');
    if (cfg.demo) {   // demo: ajakan membeli, bukan balasan WhatsApp
      const o = mk('a', 'btn', 'Buat rekap kamu sendiri'); o.href = cfg.orderUrl; a.appendChild(o);
    } else if (cfg.whatsapp) {
      const w = mk('a', 'btn', `Balas ke ${cfg.sender || 'dia'}`); w.target = '_blank'; w.rel = 'noopener';
      w.href = `https://wa.me/${cfg.whatsapp}?text=${encodeURIComponent(`Aku sudah nonton rekap ${cfg.year} kita 💛`)}`; a.appendChild(w);
    }
    const r = mk('button', 'btn ghost', 'Putar ulang'); r.type = 'button'; r.onclick = () => show(0); a.appendChild(r);
    sl.append(c, a);
    setTimeout(() => { if (S[idx].t === 'end') burst(innerWidth / 2, innerHeight * .3, 60); }, 500);
  }
};
function build(i) {
  const s = S[i], p = th.p[i % th.p.length], sl = mk('div', 'slide');
  sl.style.background = `linear-gradient(${150 + i * 20}deg,${p[0]},${p[1]})`; R[s.t](sl, s, i); sparks(sl); return sl;
}

// ===== navigasi + progres =====
function show(i) {
  tw = null; idx = i; elapsed = 0;
  const pp = th.p[i % th.p.length]; document.body.style.setProperty('--a1', pp[0]); document.body.style.setProperty('--a2', pp[1]);
  const old = story.querySelector('.slide'); if (old) old.remove(); story.appendChild(build(i));
  [...bars.children].forEach((x, j) => x.firstChild.style.width = j < i || (j === i && !S[i].d) ? '100%' : '0%');
  window.scrollTo(0, 0);
}
const next = () => { if (idx < S.length - 1) show(idx + 1); };
const prev = () => show(Math.max(0, idx - 1));
function loop(t) {
  const dt = Math.min(100, t - last); last = t;
  if (!paused) {
    // efek ketik pesan: satu langkah tiap 30 ms, berhenti saat jeda
    if (tw) {
      tw.a += dt;
      while (tw.a >= 30 && tw.i < tw.c.length) { tw.a -= 30; tw.i += tw.s; tw.b.textContent = tw.c.slice(0, tw.i).join(''); }
    }
    if (S[idx].d) {
      elapsed += dt; bars.children[idx].firstChild.style.width = Math.min(100, elapsed / S[idx].d * 100) + '%';
      if (elapsed >= S[idx].d) next();
    }
  }
  requestAnimationFrame(loop);
}
story.addEventListener('pointerdown', e => {
  if (e.target.closest('a,button')) return;
  hold = setTimeout(() => { paused = true; story.classList.add('hold'); }, 220);
});
story.addEventListener('pointerup', e => {
  clearTimeout(hold); if (e.target.closest('a,button')) return;
  if (!mEl) mPlay(true);   // ketukan pertama = izin browser untuk memutar musik
  if (paused) { paused = false; story.classList.remove('hold'); return; }
  const r = story.getBoundingClientRect(); (e.clientX - r.left < r.width * .3) ? prev() : next();
});
story.addEventListener('pointercancel', () => { clearTimeout(hold); paused = false; story.classList.remove('hold'); });
addEventListener('keydown', e => {
  if (e.key === 'ArrowRight') next();
  else if (e.key === 'ArrowLeft') prev();
  else if (e.key === ' ' && !e.target.closest('a,button')) { e.preventDefault(); if (!mEl) mPlay(true); next(); }
});

// tombol panah (hanya tampil di PC)
document.getElementById('nprev').onclick = () => { if (!mEl) mPlay(true); prev(); };
document.getElementById('nnext').onclick = () => { if (!mEl) mPlay(true); next(); };

show(0); requestAnimationFrame(loop);
</script>
</body>
</html>