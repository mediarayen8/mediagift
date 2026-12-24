{{--
    TEMPLATE PENERIMA: Kado Arcade (slug: kado-arcade)
    Lokasi: resources/views/templates/kado-arcade/index.blade.php
    (ikuti nama folder yang dipakai view() di controller, mis. "tamplates" bila itu yang dipakai)

    Alur: Pembuka + musik -> Game 1 Pecahkan balon -> Game 2 Kartu gosok -> Game 3 Cocokkan kartu
          -> Game 4 Roda hadiah -> Finale (surat + voucher hadiah + klaim via WhatsApp).
    Musik dinyalakan di ketukan pertama dan berputar terus sampai akhir.

    Variabel (opsional, semuanya boleh tidak ada):
      $personalization  WebsitePersonalization, atau
      $website          GeneratedWebsite dengan relasi personalization
    Jika tidak ada data kado sama sekali (halaman demo), dipakai data contoh.

    Isi dinamis dari form_schema (custom_fields): occasion, balloon_messages, scratch_text,
    wheel_prizes, theme_color, song_url
    + data umum: sender_name, recipient_name, gift_title, message_content (surat penutup),
      media_gallery (foto: dipakai di kartu gosok & game cocokkan kartu), whatsapp_number.
--}}
@php
    // ---------- Sumber data ----------
    $src = $personalization ?? (isset($website) ? (data_get($website, 'personalization') ?? $website) : null);
    $get = fn ($key, $default = null) => $src === null ? $default : (data_get($src, $key) ?? $default);

    $decode = fn ($v) => is_string($v) ? (json_decode($v, true) ?: []) : (is_array($v) ? $v : (is_object($v) ? (array) $v : []));

    // Nilai apa pun (JSON, string path tunggal, array, objek) -> list
    $toList = function ($v) use ($decode) {
        if (is_string($v)) {
            $t = trim($v);
            if ($t === '') return [];
            $j = json_decode($t, true);
            return is_array($j) ? $j : [$t];
        }
        return $decode($v);
    };

    // Path/array foto -> URL yang bisa dibuka browser
    $toUrl = function ($item) {
        $path = is_array($item) ? ($item['path'] ?? $item['url'] ?? $item['src'] ?? '') : $item;
        $path = trim((string) $path);
        if ($path === '') return null;
        if (preg_match('#^(https?:)?//|^data:#', $path) || str_starts_with($path, '/')) return $path;
        $path = preg_replace('#^(public/|storage/)#', '', $path);
        return asset('storage/' . $path);
    };

    $cfg = $decode($get('component_configs', []));
    $cf  = $decode($cfg['custom_fields'] ?? []);
    $isDemo = $src === null;
    $texts = fn ($v) => array_values(array_filter(array_map(fn ($x) => trim((string) $x), (array) $v), fn ($x) => $x !== ''));

    // ---------- Data umum ----------
    $senderName    = $get('sender_name', $isDemo ? 'Rian' : 'Seseorang');
    $recipientName = $get('recipient_name', $isDemo ? 'Kezia' : 'Kamu');
    $giftTitle     = $get('gift_title');
    $messageText   = $get('message_content', $isDemo
        ? "Terima kasih sudah hadir dan membawa warna terindah dalam hari-hariku. Semoga semua hal baik selalu menghampirimu."
        : null);
    $messageText   = filled($messageText) ? $messageText : 'Terima kasih sudah bermain sampai akhir. Semoga kamu suka kejutannya!';

    // ---------- Momen ----------
    $occasions = [
        'birthday'    => ['emoji' => '🎂', 'title' => 'Selamat Ulang Tahun', 'intro' => 'Ada pesta mini untukmu'],
        'anniversary' => ['emoji' => '💞', 'title' => 'Selamat Anniversary',  'intro' => 'Ada permainan kecil untuk kita'],
        'thanks'      => ['emoji' => '🙏', 'title' => 'Terima Kasih',           'intro' => 'Ada kejutan kecil sebagai tanda terima kasih'],
        'sorry'       => ['emoji' => '🥺', 'title' => 'Maafin Aku ya',          'intro' => 'Aku bikin permainan kecil biar kamu mau memaafkanku'],
        'congrats'    => ['emoji' => '🏆', 'title' => 'Selamat, Kamu Hebat',    'intro' => 'Ada perayaan kecil untuk pencapaianmu'],
    ];
    $occ = $occasions[$cf['occasion'] ?? 'birthday'] ?? $occasions['birthday'];

    // ---------- Warna tema (turunan dari satu warna) ----------
    $accent = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($cf['theme_color'] ?? '')) ? $cf['theme_color'] : '#ff6b8b';
    $rgb    = [hexdec(substr($accent, 1, 2)), hexdec(substr($accent, 3, 2)), hexdec(substr($accent, 5, 2))];
    $mix    = fn ($t) => sprintf('#%02x%02x%02x', ...array_map(fn ($c) => (int) round($c + (255 - $c) * $t), $rgb));
    $shade  = fn ($t) => sprintf('#%02x%02x%02x', ...array_map(fn ($c) => (int) round($c * (1 - $t)), $rgb));
    $primary2 = $mix(.22);
    $dark     = $shade(.4);
    $soft     = $mix(.88);
    $bg1      = $mix(.94);
    $bg2      = $mix(.84);
    $palette  = [$accent, $mix(.5), '#ffd27d', $mix(.75), '#ff9eb0', '#8ecae6'];

    // ---------- Balon, hadiah, foto ----------
    $balloons = $texts($cf['balloon_messages'] ?? []);
    if (count($balloons) < 3) {
        $balloons = array_slice(array_merge($balloons, [
            'Kamu orang paling sabar yang kukenal 🌸',
            'Senyummu bikin hariku cerah ☀️',
            'Makasih sudah selalu ada 💖',
            'Kamu lebih keren dari yang kamu kira ✨',
        ]), 0, max(3, count($balloons)));
    }
    $balloons = array_slice($balloons, 0, 6);

    $prizes = $texts($cf['wheel_prizes'] ?? []);
    if (count($prizes) < 3) {
        $prizes = array_merge($prizes, array_slice([
            'Traktir makan 🍜', 'Pijat 15 menit 💆', 'Pilih film malam ini 🎬',
            'Peluk gratis 🤗', 'Es krim bareng 🍦', 'Satu permintaan bebas ✨',
        ], 0, 6 - count($prizes)));
    }
    $prizes = array_slice($prizes, 0, 8);

    $gallery = collect([$get('media_gallery'), $get('gallery_photos'), $cf['gallery_photos'] ?? null])
        ->flatMap(fn ($v) => $toList($v))
        ->map($toUrl)->filter()->unique()->values()->all();
    if ($isDemo && ! $gallery) {
        $gallery = [
            'https://images.unsplash.com/photo-1518199266791-5375a83190b7?q=80&w=600&auto=format&fit=crop',
            'https://images.unsplash.com/photo-1516589178581-6cd7833ae3b2?q=80&w=600&auto=format&fit=crop',
        ];
    }

    $scratchText = filled($cf['scratch_text'] ?? null) ? $cf['scratch_text'] : 'Ini kamu, yang paling bikin aku tersenyum 💖';

    // ---------- Musik: hanya tautan file (mp3 dsb). Spotify/YouTube diabaikan karena hanya memutar cuplikan ----------
    $songUrl = trim((string) ($cf['song_url'] ?? ''));
    if ($songUrl !== '' && (! preg_match('#^https?://#i', $songUrl) || preg_match('#(spotify\.com|youtube\.com|youtu\.be)#i', $songUrl))) {
        $songUrl = '';
    }

    // ---------- WhatsApp ----------
    $wa = preg_replace('/\D/', '', (string) ($cfg['whatsapp_number'] ?? $get('whatsapp_number', '')));
    if ($wa === '' && $isDemo) {
        $wa = '6281234567890';
    }

    // ---------- Konfigurasi untuk JavaScript ----------
    $js = [
        'senderName'     => (string) $senderName,
        'recipientName'  => (string) $recipientName,
        'giftTitle'      => (string) ($giftTitle ?? ''),
        'occ'            => $occ,
        'balloons'       => $balloons,
        'scratchText'    => (string) $scratchText,
        'scratchPhoto'   => $gallery[0] ?? null,
        'memoryPhotos'   => array_slice($gallery, 0, 6),
        'prizes'         => $prizes,
        'letter'         => (string) $messageText,
        'whatsappNumber' => $wa,
        'musicUrl'       => $songUrl,
        'palette'        => $palette,
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="robots" content="noindex">
<meta name="theme-color" content="{{ $accent }}">
<title>{{ $giftTitle ?: 'Kado Arcade' }}</title>
<link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700;800&family=Nunito:wght@500;600;700;800&family=Caveat:wght@500;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
<style>
:root{--primary:{{ $accent }};--primary2:{{ $primary2 }};--dark:{{ $dark }};--prgb:{{ implode(',', $rgb) }};--soft:{{ $soft }};--bg1:{{ $bg1 }};--bg2:{{ $bg2 }};--border:rgba(var(--prgb),.2);--text:#3b2f3a;--muted:#7b6a77;--gold:#ffc83d;--head:'Baloo 2','Nunito',sans-serif}
*{box-sizing:border-box;margin:0;padding:0;font-family:'Nunito',sans-serif}
html{-webkit-text-size-adjust:100%;text-size-adjust:100%}
body{background:linear-gradient(160deg,var(--bg1),var(--bg2));background-attachment:fixed;color:var(--text);min-height:100vh;min-height:100dvh;display:flex;align-items:center;justify-content:center;overflow-x:hidden;padding:max(16px,env(safe-area-inset-top)) max(16px,env(safe-area-inset-right)) max(16px,env(safe-area-inset-bottom)) max(16px,env(safe-area-inset-left))}
body::before{content:"";position:fixed;inset:0;z-index:0;pointer-events:none;background:radial-gradient(55vmax 55vmax at 0% 0%,rgba(var(--prgb),.22),transparent 60%),radial-gradient(50vmax 50vmax at 100% 100%,rgba(255,200,61,.25),transparent 60%)}
button{touch-action:manipulation;font-family:inherit}
#floaties{position:fixed;inset:0;z-index:1;pointer-events:none;overflow:hidden}
.floaty{position:absolute;bottom:-50px;opacity:0;animation:floatUp linear infinite}
@keyframes floatUp{0%{transform:translateY(0) rotate(0);opacity:0}10%{opacity:.5}90%{opacity:.3}100%{transform:translateY(-115vh) rotate(300deg);opacity:0}}

.experience-container{width:100%;max-width:480px;position:relative;z-index:10;margin:auto}
.hud{display:flex;justify-content:center;gap:10px;margin-bottom:12px}
.hud i{font-style:normal;font-size:30px;line-height:1;color:#d3c9d0;transition:color .3s}
.hud i.on{color:var(--gold);animation:starPop .7s cubic-bezier(.2,1.6,.4,1);text-shadow:0 2px 10px rgba(255,200,61,.6)}
@keyframes starPop{0%{transform:scale(.3) rotate(-40deg)}100%{transform:scale(1) rotate(0)}}
.gift-section{display:none;width:100%}
.gift-section.active{display:block;animation:fadeInUp .55s cubic-bezier(.16,1,.3,1) both}
.card{background:rgba(255,255,255,.93);border:2px solid var(--border);border-radius:30px;padding:clamp(22px,5.5vw,38px) clamp(18px,5vw,34px);box-shadow:0 8px 0 rgba(var(--prgb),.2),0 26px 50px -22px rgba(var(--prgb),.5)}
.text-center{text-align:center}
.badge{background:var(--soft);color:var(--dark);font-size:11.5px;font-weight:800;padding:6px 16px;border-radius:50px;letter-spacing:.5px;border:1px solid var(--border);display:inline-block;margin-bottom:14px}
.badge-step{background:#fff3cf;color:#a8650a;font-size:11.5px;font-weight:800;padding:5px 14px;border-radius:50px;border:1px solid rgba(217,150,6,.25);display:inline-block;margin-bottom:12px}
h1,h2{font-family:var(--head);color:#2e2330;font-weight:800;margin-bottom:8px;line-height:1.15}
h1{font-size:clamp(26px,7vw,38px)}
h2{font-size:clamp(21px,5.6vw,28px)}
p{color:var(--muted);font-size:clamp(14px,3.7vw,15.5px);line-height:1.65;margin-bottom:16px;font-weight:600}
.btn,.btn-ghost{width:100%;display:block;border:none;font-family:var(--head);font-weight:800;font-size:clamp(16px,4.4vw,18px);padding:13px 16px;min-height:52px;border-radius:18px;cursor:pointer;text-align:center;text-decoration:none;transition:transform .12s,box-shadow .12s,filter .2s}
.btn{background:linear-gradient(180deg,var(--primary2),var(--primary));color:#fff;box-shadow:0 5px 0 var(--dark),0 14px 22px -10px rgba(var(--prgb),.7);text-shadow:0 1px 0 rgba(0,0,0,.18)}
.btn:active:not(:disabled){transform:translateY(4px);box-shadow:0 1px 0 var(--dark)}
.btn:disabled{opacity:.5;filter:grayscale(.55);cursor:not-allowed}
.btn.pulse:not(:disabled){animation:btnPulse 1.4s ease-in-out infinite}
.btn.wa{background:linear-gradient(180deg,#3be07d,#1fbf61);box-shadow:0 5px 0 #138a45,0 14px 22px -10px rgba(31,191,97,.7);margin-bottom:12px}
.btn-ghost{background:rgba(var(--prgb),.1);color:var(--dark);border:2px solid var(--border);margin-top:10px;font-size:15px;min-height:46px}
@media (hover:hover){.btn:hover:not(:disabled){transform:translateY(-2px)}}
.link-skip{display:block;margin:12px auto 0;background:none;border:none;color:var(--muted);font-size:12.5px;font-weight:700;text-decoration:underline;cursor:pointer}
button:focus-visible,a:focus-visible,[role=button]:focus-visible{outline:3px solid #f59e0b;outline-offset:3px}
.hidden{display:none!important}
@keyframes btnPulse{50%{transform:scale(1.03)}}
@keyframes fadeInUp{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:none}}
@keyframes bounce{0%,100%{transform:translateY(0)}50%{transform:translateY(-10px)}}
@keyframes slideIn{from{opacity:0;transform:translateX(-14px)}to{opacity:1;transform:none}}
.floating-audio-btn{position:fixed;top:max(14px,env(safe-area-inset-top));right:max(14px,env(safe-area-inset-right));z-index:1000;background:rgba(255,255,255,.95);border:2px solid var(--border);color:var(--text);padding:8px 15px;border-radius:50px;font-size:12px;font-weight:800;cursor:pointer;display:flex;align-items:center;gap:8px;box-shadow:0 4px 0 rgba(var(--prgb),.2)}

/* Pembuka */
.cover{width:clamp(104px,28vw,128px);height:clamp(104px,28vw,128px);margin:2px auto 12px;border-radius:50%;background:linear-gradient(135deg,var(--primary2),var(--primary));display:flex;align-items:center;justify-content:center;font-size:clamp(52px,14vw,66px);box-shadow:0 7px 0 var(--dark),0 20px 30px -12px rgba(var(--prgb),.7);animation:bounce 2.2s ease-in-out infinite}
.eq{display:flex;gap:4px;align-items:flex-end;justify-content:center;height:22px;margin:0 auto 6px}
.eq i{width:5px;height:6px;border-radius:3px;background:var(--primary);transition:height .2s}
.eq.on i{animation:eq 0.8s ease-in-out infinite}
.eq.on i:nth-child(2){animation-delay:.15s}.eq.on i:nth-child(3){animation-delay:.3s}.eq.on i:nth-child(4){animation-delay:.45s}
@keyframes eq{0%,100%{height:5px}50%{height:22px}}
.music-status{font-size:12.5px;color:var(--dark);font-weight:800;margin-bottom:12px}
.sender-tag{font-size:12.5px;color:var(--muted);font-weight:700;margin-bottom:16px;background:var(--soft);padding:9px 16px;border-radius:14px;border:1px solid var(--border);display:inline-block}
.sender-tag strong{color:var(--dark)}

/* Game 1: balon */
.sky{position:relative;height:clamp(240px,40vh,350px);border-radius:22px;background:linear-gradient(180deg,#bfe6ff,#eaf7ff 72%,#fff);overflow:hidden;margin:4px 0 12px;border:2px solid rgba(120,180,230,.35)}
.balloon{position:absolute;width:60px;height:94px;margin-left:-30px;border:none;background:none;cursor:pointer;padding:0;animation:bob var(--d) ease-in-out var(--dl) infinite}
.balloon .bl{display:block;width:60px;height:72px;border-radius:50% 50% 48% 48%/56% 56% 44% 44%;background:radial-gradient(circle at 30% 26%,rgba(255,255,255,.7),transparent 36%),var(--c);box-shadow:inset -7px -9px 14px rgba(0,0,0,.14)}
.balloon::after{content:"";position:absolute;left:50%;top:70px;width:2px;height:24px;background:rgba(0,0,0,.28);transform:translateX(-50%)}
.balloon.pop{animation:popAnim .3s forwards;pointer-events:none}
@keyframes bob{0%,100%{transform:translateY(0) rotate(-4deg)}50%{transform:translateY(-16px) rotate(4deg)}}
@keyframes popAnim{to{transform:scale(1.7);opacity:0}}
.progress-line{font-weight:800;color:var(--dark);font-size:14px;margin-bottom:10px}
#msg-list{max-height:clamp(96px,18vh,150px);overflow-y:auto;display:flex;flex-direction:column;gap:8px;margin-bottom:14px;text-align:left}
.msg{background:var(--soft);border:1px solid var(--border);border-radius:16px 16px 16px 4px;padding:10px 14px;font-weight:800;font-size:14.5px;color:#3b2f3a;animation:slideIn .4s}

/* Game 2: kartu gosok */
.scratch-wrap{position:relative;height:clamp(260px,44vh,380px);border-radius:22px;overflow:hidden;margin:4px 0 14px;border:3px solid var(--gold);box-shadow:0 5px 0 rgba(0,0,0,.12)}
.scratch-under{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;background:linear-gradient(135deg,var(--soft),#fff)}
.scratch-under img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.scratch-under .big{position:absolute;top:18%;font-size:72px}
.scratch-cap{position:relative;width:100%;padding:30px 18px 16px;text-align:center;font-family:'Caveat',cursive;font-weight:700;font-size:clamp(22px,6vw,28px);line-height:1.2;color:#fff;background:linear-gradient(transparent,rgba(0,0,0,.6));text-shadow:0 2px 8px rgba(0,0,0,.5)}
.scratch-under.noimg .scratch-cap{color:#3b2f3a;background:none;text-shadow:none}
#scratch-cv{position:absolute;inset:0;width:100%;height:100%;touch-action:none;cursor:crosshair;transition:opacity .6s}
#scratch-cv.gone{opacity:0;pointer-events:none}

/* Game 3: cocokkan kartu */
.memory-info{display:flex;justify-content:center;gap:18px;font-weight:800;color:var(--dark);font-size:14px;margin-bottom:12px}
.memory-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:clamp(6px,2vw,10px);margin-bottom:14px}
.mcard{aspect-ratio:1;perspective:700px;cursor:pointer;-webkit-tap-highlight-color:transparent}
.mi{position:relative;display:block;width:100%;height:100%;transform-style:preserve-3d;-webkit-transform-style:preserve-3d;transition:transform .45s}
.mcard.open .mi{transform:rotateY(180deg)}
.mf{position:absolute;inset:0;border-radius:14px;display:flex;align-items:center;justify-content:center;backface-visibility:hidden;-webkit-backface-visibility:hidden;overflow:hidden}
.mfront{background:linear-gradient(135deg,var(--primary2),var(--primary));color:rgba(255,255,255,.9);font-family:var(--head);font-weight:800;font-size:clamp(22px,6.5vw,32px);box-shadow:0 4px 0 var(--dark)}
.mback{background:#fff;transform:rotateY(180deg);font-size:clamp(26px,8vw,42px);border:2px solid var(--border)}
.mback img{width:100%;height:100%;object-fit:cover}
.mcard.matched .mback{box-shadow:0 0 0 3px var(--gold),0 0 18px rgba(255,200,61,.8)}

/* Game 4: roda */
.wheel-wrap{position:relative;width:min(82vw,330px);margin:10px auto 18px}
.wheel-cv{width:100%;aspect-ratio:1;display:block;border-radius:50%;box-shadow:0 8px 0 rgba(var(--prgb),.22),0 20px 34px -12px rgba(0,0,0,.35);will-change:transform}
.wheel-pointer{position:absolute;top:-10px;left:50%;transform:translateX(-50%);width:0;height:0;border-left:14px solid transparent;border-right:14px solid transparent;border-top:28px solid var(--dark);filter:drop-shadow(0 3px 2px rgba(0,0,0,.3));z-index:3}
.wheel-hub{position:absolute;left:50%;top:50%;transform:translate(-50%,-50%);width:21%;aspect-ratio:1;border-radius:50%;background:#fff;border:5px solid var(--primary);display:flex;align-items:center;justify-content:center;font-size:clamp(18px,5vw,26px);z-index:2;cursor:pointer;box-shadow:0 4px 0 var(--dark)}
.prize{background:linear-gradient(135deg,var(--soft),#fff);border:2px dashed var(--primary);border-radius:18px;padding:14px;margin-bottom:12px;animation:fadeInUp .5s both}
.prize small{display:block;font-size:12px;font-weight:800;color:var(--muted);letter-spacing:1px}
.prize b{display:block;font-family:var(--head);font-size:clamp(22px,6vw,28px);color:var(--dark);margin-top:2px;line-height:1.2}

/* Finale */
.big-emoji{font-size:clamp(52px,14vw,66px);animation:bounce 2s ease-in-out infinite}
.final-stars{font-size:clamp(28px,8vw,36px);letter-spacing:4px;margin-bottom:12px;color:var(--gold)}
.letter-paper{background:#fffdf9;color:#4a3b3d;padding:clamp(18px,4.5vw,26px);border-radius:18px;font-family:'Caveat',cursive;font-size:clamp(20px,5vw,24px);line-height:1.5;max-height:min(34vh,250px);overflow-y:auto;text-align:left;white-space:pre-line;border:1px solid var(--border);margin:6px 0 18px}
.voucher{position:relative;background:linear-gradient(135deg,var(--primary),var(--primary2));color:#fff;border-radius:22px;padding:22px 18px;text-align:center;margin:0 0 20px;box-shadow:0 8px 0 var(--dark),0 20px 30px -14px rgba(var(--prgb),.7)}
.voucher::before{content:"";position:absolute;inset:8px;border:2px dashed rgba(255,255,255,.7);border-radius:15px;pointer-events:none}
.v-label{font-size:12px;letter-spacing:3px;font-weight:800;opacity:.92}
.v-prize{font-family:var(--head);font-weight:800;font-size:clamp(24px,7vw,32px);margin:6px 0 12px;line-height:1.15;text-shadow:0 2px 0 rgba(0,0,0,.15)}
.v-meta{font-size:12.5px;font-weight:700;display:flex;gap:6px 16px;flex-wrap:wrap;justify-content:center;opacity:.97}

/* Tablet & PC */
@media (min-width:768px){
  .experience-container{max-width:600px}
  .card{border-radius:36px}
  .sky{height:380px}
  .scratch-wrap{height:400px}
  .wheel-wrap{width:370px}
  .memory-grid{gap:12px}
}
@media (min-width:1100px){.experience-container{max-width:660px}}
@media (max-width:520px){#audio-text{display:none}.floating-audio-btn{padding:9px 12px}}
@media (prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:.01ms!important;animation-iteration-count:1!important;transition-duration:.01ms!important}#floaties{display:none}}
</style>
</head>
<body>

<div id="floaties" aria-hidden="true"></div>

<button id="audio-control" class="floating-audio-btn hidden" onclick="toggleAudio()" aria-label="Putar atau jeda musik">
  <span id="mini-note">🎵</span><span id="audio-text">Putar musik</span>
</button>

<main class="experience-container">

<div class="hud hidden" id="hud" aria-label="Bintang yang terkumpul"><i>★</i><i>★</i><i>★</i><i>★</i></div>

<!-- PEMBUKA + MUSIK -->
<section id="s-opening" class="gift-section active">
  <div class="card text-center">
    <span class="badge" id="badge-open">Kado Arcade 🎮</span>
    <div class="cover" id="cover-emoji">🎁</div>
    <div class="eq" id="eq" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
    <div class="music-status" id="music-status">🎧 Nyalakan suara biar makin seru</div>
    <h1 id="open-title"></h1>
    <p id="open-sub"></p>
    <div class="sender-tag">Dari: <strong id="lbl-sender"></strong> &bull; Untuk: <strong id="lbl-recipient"></strong></div>
    <button class="btn pulse" type="button" onclick="startExperience(true)">🎮 Putar musik &amp; mulai main</button>
    <button class="link-skip" type="button" onclick="startExperience(false)">Main tanpa musik</button>
  </div>
</section>

<!-- GAME 1: BALON -->
<section id="s-balloon" class="gift-section">
  <div class="card text-center">
    <span class="badge-step" data-s="balloon">Game 1</span>
    <h2>Pecahkan balonnya! 🎈</h2>
    <p>Ketuk setiap balon untuk membuka pesan rahasia dari <span class="js-sender"></span>.</p>
    <div class="sky" id="sky"></div>
    <div class="progress-line" id="balloon-count"></div>
    <div id="msg-list" aria-live="polite"></div>
    <button class="btn" id="balloon-next" type="button" disabled onclick="go('scratch')">Lanjut ke game 2 ➔</button>
    <button class="link-skip" type="button" onclick="go('scratch')">Lewati game ini</button>
  </div>
</section>

<!-- GAME 2: KARTU GOSOK -->
<section id="s-scratch" class="gift-section">
  <div class="card text-center">
    <span class="badge-step" data-s="scratch">Game 2</span>
    <h2>Gosok kartunya! ✨</h2>
    <p>Gosok dengan jari atau mouse sampai gambarnya terlihat.</p>
    <div class="scratch-wrap" id="scratch-wrap">
      <div class="scratch-under" id="scratch-under"></div>
      <canvas id="scratch-cv" aria-label="Kartu gosok"></canvas>
    </div>
    <button class="btn" id="scratch-next" type="button" disabled onclick="go('memory')">Lanjut ke game 3 ➔</button>
    <button class="link-skip" type="button" onclick="finishScratch(); go('memory')">Lewati game ini</button>
  </div>
</section>

<!-- GAME 3: COCOKKAN KARTU -->
<section id="s-memory" class="gift-section">
  <div class="card text-center">
    <span class="badge-step" data-s="memory">Game 3</span>
    <h2>Cocokkan pasangannya! 🃏</h2>
    <p>Buka dua kartu sekaligus. Cari semua pasangan yang sama.</p>
    <div class="memory-info"><span>Langkah: <b id="memory-moves">0</b></span><span>Pasangan: <b id="memory-pairs">0/6</b></span></div>
    <div class="memory-grid" id="memory-grid"></div>
    <button class="btn" id="memory-next" type="button" disabled onclick="go('wheel')">Lanjut ke game 4 ➔</button>
    <button class="link-skip" type="button" onclick="go('wheel')">Lewati game ini</button>
  </div>
</section>

<!-- GAME 4: RODA HADIAH -->
<section id="s-wheel" class="gift-section">
  <div class="card text-center">
    <span class="badge-step" data-s="wheel">Game 4</span>
    <h2>Putar roda hadiah! 🎡</h2>
    <p>Satu putaran saja. Hadiahnya jadi voucher untukmu!</p>
    <div class="wheel-wrap">
      <div class="wheel-pointer" aria-hidden="true"></div>
      <canvas id="wheel" class="wheel-cv" aria-label="Roda hadiah"></canvas>
      <div class="wheel-hub" id="wheel-hub" role="button" tabindex="0" aria-label="Putar roda">GO</div>
    </div>
    <div class="prize hidden" id="prize-card"><small>KAMU MENDAPATKAN</small><b id="prize-text"></b></div>
    <button class="btn pulse" id="spin-btn" type="button">🎡 Putar roda!</button>
    <button class="btn hidden" id="wheel-next" type="button" onclick="go('finale')">🎟️ Lihat vouchermu ➔</button>
  </div>
</section>

<!-- FINALE -->
<section id="s-finale" class="gift-section">
  <div class="card text-center">
    <div class="big-emoji" id="final-emoji">🏆</div>
    <span class="badge">Semua level selesai!</span>
    <h1 id="finale-title"></h1>
    <div class="final-stars" id="final-stars"></div>
    <div class="letter-paper" id="letter"></div>
    <div class="voucher">
      <div class="v-label">🎟️ VOUCHER HADIAH</div>
      <div class="v-prize" id="v-prize"></div>
      <div class="v-meta"><span>Untuk: <b id="v-to"></b></span><span>Dari: <b id="v-from"></b></span><span>Kode: <b id="v-code"></b></span><span id="v-date"></span></div>
    </div>
    <a id="whatsapp-btn" href="#" target="_blank" rel="noopener" class="btn wa">💬 Klaim hadiah via WhatsApp</a>
    <button class="btn-ghost" type="button" onclick="location.reload()">🔄 Main lagi</button>
  </div>
</section>

</main>

<script>
// ===== KONFIGURASI (dari database lewat Blade; Js::from membuat teks aman dari karakter khusus / XSS) =====
const cfg = {{ \Illuminate\Support\Js::from($js) }};

const $ = id => document.getElementById(id);
let current = 'opening', audio = null, musicWanted = false;
const state = {stars: 3, prize: null, code: ''};
const vib = n => { try { if (navigator.vibrate) navigator.vibrate(n); } catch (e) {} };
const lum = hex => { const n = parseInt(hex.slice(1), 16); return .299 * (n >> 16) + .587 * ((n >> 8) & 255) + .114 * (n & 255); };
const shuffle = a => { for (let i = a.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [a[i], a[j]] = [a[j], a[i]]; } return a; };

// ----- efek suara singkat -----
let ac = null;
function sfx(f, d = .12, type = 'sine', v = .1, f2) {
  try {
    ac = ac || new (window.AudioContext || window.webkitAudioContext)();
    if (ac.state === 'suspended') ac.resume();
    const o = ac.createOscillator(), g = ac.createGain(), t = ac.currentTime;
    o.type = type; o.frequency.setValueAtTime(f, t);
    if (f2) o.frequency.exponentialRampToValueAtTime(f2, t + d);
    g.gain.setValueAtTime(v, t); g.gain.exponentialRampToValueAtTime(.0001, t + d);
    o.connect(g); g.connect(ac.destination); o.start(); o.stop(t + d);
  } catch (e) {}
}
function confettiAt(el, opts) {
  if (typeof confetti !== 'function') return;
  const r = el.getBoundingClientRect();
  confetti(Object.assign({particleCount: 30, spread: 70, startVelocity: 28,
    origin: {x: (r.left + r.width / 2) / innerWidth, y: (r.top + r.height / 2) / innerHeight}, colors: cfg.palette}, opts || {}));
}
function celebrate() {
  if (typeof confetti !== 'function') return;
  const end = Date.now() + 1800;
  (function f() {
    confetti({particleCount: 5, angle: 60, spread: 60, origin: {x: 0, y: .8}, colors: cfg.palette});
    confetti({particleCount: 5, angle: 120, spread: 60, origin: {x: 1, y: .8}, colors: cfg.palette});
    if (Date.now() < end) requestAnimationFrame(f);
  })();
}

document.addEventListener('DOMContentLoaded', () => {
  $('open-title').innerText = `${cfg.occ.title}, ${cfg.recipientName}!`;
  $('open-sub').innerText = `${cfg.occ.intro} dari ${cfg.senderName}. Mainkan 4 game singkat, kumpulkan bintang, lalu menangkan hadiahmu!`;
  $('cover-emoji').innerText = cfg.occ.emoji;
  if (cfg.giftTitle) $('badge-open').innerText = cfg.giftTitle;
  $('lbl-sender').innerText = cfg.senderName;
  $('lbl-recipient').innerText = cfg.recipientName;
  document.querySelectorAll('.js-sender').forEach(el => el.innerText = cfg.senderName);
  const steps = ['balloon', 'scratch', 'memory', 'wheel'];
  document.querySelectorAll('.badge-step[data-s]').forEach(b => { b.innerText = `Game ${steps.indexOf(b.dataset.s) + 1} dari ${steps.length}`; });

  audio = initMusic();
  initBalloons(); initScratchUI(); initMemory(); initWheelUI(); initFloaties();
});

function go(name) {
  $(`s-${current}`).classList.remove('active');
  current = name;
  $(`s-${name}`).classList.add('active');
  window.scrollTo(0, 0);
  // Musik TIDAK dijeda di tahap mana pun
  $('audio-control').classList.toggle('hidden', name === 'opening');
  $('hud').classList.toggle('hidden', name === 'opening');
  if (name === 'scratch') prepareScratch();
  else if (name === 'wheel') drawWheel();
  else if (name === 'finale') showFinale();
}
function markDone(n) { const s = $('hud').children[n - 1]; if (s) s.classList.add('on'); sfx(988, .18, 'triangle', .1, 1480); }

// Ketukan pertama = izin browser untuk memutar suara, jadi musik dimulai di sini
function startExperience(withMusic) {
  if (withMusic) { musicWanted = true; startPlayback(); }
  go('balloon');
}

function initFloaties() {
  const wrap = $('floaties'), icons = ['🎈', '⭐', '🎁', '💖', '✨', '🎉'];
  for (let i = 0; i < 12; i++) {
    const s = document.createElement('span'); s.className = 'floaty'; s.textContent = icons[i % icons.length];
    s.style.cssText = `left:${Math.random() * 100}%;font-size:${16 + Math.random() * 18}px;animation-duration:${14 + Math.random() * 14}s;animation-delay:${-Math.random() * 20}s`;
    wrap.appendChild(s);
  }
}

// ===== MUSIK =====
function createSynth() {
  let ctx, master, bus, timer, nextT = 0, step = 0, playing = false, vol = 1;
  const EIGHTH = 60 / 112 / 2;
  const chords = [
    [130.81, [261.63, 329.63, 392, 523.25]], [98, [246.94, 293.66, 392, 493.88]],
    [110, [261.63, 329.63, 440, 523.25]],    [87.31, [261.63, 349.23, 440, 523.25]]
  ];
  const pat = [0, 2, 1, 3, 2, 3, 1, 2];
  function tone(f, t, dur, g, type = 'triangle', f2) {
    const e = ctx.createGain(), o = ctx.createOscillator();
    o.type = type; o.frequency.setValueAtTime(f, t);
    if (f2) o.frequency.exponentialRampToValueAtTime(f2, t + dur);
    e.gain.setValueAtTime(0, t); e.gain.linearRampToValueAtTime(g, t + .01); e.gain.exponentialRampToValueAtTime(.0001, t + dur);
    o.connect(e); e.connect(bus); o.start(t); o.stop(t + dur + .05);
  }
  function schedule() {
    while (nextT < ctx.currentTime + .4) {
      const [bass, tones] = chords[Math.floor(step / 8) % chords.length], k = step % 8;
      if (k % 4 === 0) { tone(150, nextT, .14, .22, 'sine', 45); tone(bass, nextT, .5, .14, 'sine'); }
      tone(tones[pat[k]], nextT, .32, .07, 'triangle');
      if (k % 2 === 1) tone(tones[pat[k]] * 2, nextT, .12, .025, 'square');
      nextT += EIGHTH; step++;
    }
  }
  function build() {
    ctx = new (window.AudioContext || window.webkitAudioContext)();
    master = ctx.createGain(); master.gain.value = 0; master.connect(ctx.destination);
    bus = ctx.createGain(); bus.connect(master);
    const d = ctx.createDelay(1), fb = ctx.createGain(), lp = ctx.createBiquadFilter();
    d.delayTime.value = .27; fb.gain.value = .3; lp.type = 'lowpass'; lp.frequency.value = 2600;
    bus.connect(d); d.connect(lp); lp.connect(fb); fb.connect(d); lp.connect(master);
  }
  return {
    // dianggap "jeda" juga bila browser menangguhkan audio (mis. layar terkunci di iPhone)
    get paused() { return !playing || (ctx && ctx.state !== 'running'); },
    set volume(v) { vol = v; if (master) master.gain.setTargetAtTime(playing ? v * .8 : 0, ctx.currentTime, .1); },
    play() {
      if (!ctx) build();
      return ctx.resume().then(() => {
        if (playing) return;
        playing = true; nextT = ctx.currentTime + .1;
        master.gain.setTargetAtTime(vol * .8, ctx.currentTime, .3);
        timer = setInterval(schedule, 100);
      });
    },
    pause() { playing = false; clearInterval(timer); if (master) master.gain.setTargetAtTime(0, ctx.currentTime, .15); }
  };
}
function initMusic() {
  if (cfg.musicUrl) {
    const a = new Audio(cfg.musicUrl);
    a.loop = true; a.preload = 'auto';
    a.addEventListener('ended', () => { a.currentTime = 0; a.play().catch(() => {}); });
    a.addEventListener('error', () => { audio = createSynth(); if (musicWanted) startPlayback(); });
    return a;
  }
  return createSynth();
}
function setPlayingUI(on) {
  $('audio-text').innerText = on ? 'Jeda musik' : 'Putar musik';
  $('eq').classList.toggle('on', on);
  $('music-status').innerText = on ? '🎶 Musik menyala' : '⏸️ Musik dijeda';
}
function startPlayback() {
  return Promise.resolve(audio.play()).then(() => setPlayingUI(true))
    .catch(() => { $('music-status').innerText = '⚠️ Lagu belum siap. Coba ketuk tombol musik sekali lagi.'; });
}
function toggleAudio() {
  if (audio.paused) { musicWanted = true; startPlayback(); }
  else { musicWanted = false; audio.pause(); setPlayingUI(false); }
}
// Jaga musik tetap menyala: bila terhenti sendiri (tab disembunyikan, layar terkunci, dll.)
// padahal pengguna tidak menjedanya, nyalakan lagi saat kembali / saat layar disentuh
function resumeIfWanted() { if (musicWanted && audio && audio.paused) startPlayback(); }
document.addEventListener('visibilitychange', () => { if (!document.hidden) resumeIfWanted(); });
document.addEventListener('pointerdown', resumeIfWanted, {passive: true});

// ===== GAME 1: BALON =====
function initBalloons() {
  const sky = $('sky'), n = cfg.balloons.length; let popped = 0;
  $('balloon-count').innerText = `0/${n} balon`;
  cfg.balloons.forEach((msg, i) => {
    const color = cfg.palette[i % cfg.palette.length];
    const b = document.createElement('button');
    b.type = 'button'; b.className = 'balloon'; b.setAttribute('aria-label', `Balon ${i + 1}`);
    b.style.cssText = `left:${(i + .5) / n * 100 + (Math.random() * 8 - 4)}%;top:${6 + Math.random() * 44}%;--c:${color};--d:${(2.4 + Math.random() * 1.6).toFixed(2)}s;--dl:${(-Math.random() * 2).toFixed(2)}s`;
    b.innerHTML = '<span class="bl"></span>';
    b.addEventListener('click', () => {
      if (b.classList.contains('pop')) return;
      b.classList.add('pop');
      sfx(900, .12, 'square', .08, 180); vib(15);
      confettiAt(b, {particleCount: 18, spread: 80, startVelocity: 22, scalar: .8, colors: [color, '#fff']});
      const m = document.createElement('div'); m.className = 'msg'; m.innerText = msg;
      $('msg-list').prepend(m);
      popped++;
      $('balloon-count').innerText = `${popped}/${n} balon`;
      if (popped === n) {
        $('balloon-count').innerText = 'Semua balon pecah! 🎉';
        $('balloon-next').disabled = false; $('balloon-next').classList.add('pulse');
        markDone(1); celebrate();
      }
      setTimeout(() => b.remove(), 320);
    });
    sky.appendChild(b);
  });
}

// ===== GAME 2: KARTU GOSOK =====
const sc = {ctx: null, w: 0, h: 0, cols: 24, rows: 16, cells: null, cleared: 0, done: false, drawing: false, lx: 0, ly: 0};
function initScratchUI() {
  const under = $('scratch-under');
  if (cfg.scratchPhoto) {
    const im = document.createElement('img'); im.src = cfg.scratchPhoto; im.alt = ''; under.appendChild(im);
  } else {
    under.classList.add('noimg');
    const big = document.createElement('div'); big.className = 'big'; big.innerText = cfg.occ.emoji; under.appendChild(big);
  }
  const cap = document.createElement('div'); cap.className = 'scratch-cap'; cap.innerText = cfg.scratchText; under.appendChild(cap);

  const cv = $('scratch-cv');
  const pos = e => { const r = cv.getBoundingClientRect(); return [e.clientX - r.left, e.clientY - r.top]; };
  cv.addEventListener('pointerdown', e => {
    if (sc.done || !sc.ctx) return;
    sc.drawing = true; try { cv.setPointerCapture(e.pointerId); } catch (x) {}
    [sc.lx, sc.ly] = pos(e); scratchTo(sc.lx, sc.ly);
  });
  cv.addEventListener('pointermove', e => { if (sc.drawing) { const [x, y] = pos(e); scratchTo(x, y); } });
  ['pointerup', 'pointercancel'].forEach(t => cv.addEventListener(t, () => { sc.drawing = false; }));
}
function prepareScratch() {
  if (sc.done) return;
  const cv = $('scratch-cv'), r = $('scratch-wrap').getBoundingClientRect();
  if (!r.width) return;
  const dpr = Math.min(2, window.devicePixelRatio || 1);
  sc.w = r.width; sc.h = r.height; cv.width = r.width * dpr; cv.height = r.height * dpr;
  const c = cv.getContext('2d'); c.setTransform(dpr, 0, 0, dpr, 0, 0);
  sc.ctx = c; sc.cells = new Uint8Array(sc.cols * sc.rows); sc.cleared = 0;
  c.globalCompositeOperation = 'source-over';
  const g = c.createLinearGradient(0, 0, sc.w, sc.h);
  g.addColorStop(0, '#c9ced8'); g.addColorStop(.5, '#f3f5f9'); g.addColorStop(1, '#b3bac7');
  c.fillStyle = g; c.fillRect(0, 0, sc.w, sc.h);
  for (let i = 0; i < 160; i++) { c.fillStyle = `rgba(255,255,255,${Math.random() * .55})`; c.fillRect(Math.random() * sc.w, Math.random() * sc.h, 2 + Math.random() * 3, 2 + Math.random() * 3); }
  c.fillStyle = '#7d8696'; c.font = '800 22px Nunito, sans-serif'; c.textAlign = 'center'; c.textBaseline = 'middle';
  c.fillText('✨ Gosok di sini ✨', sc.w / 2, sc.h / 2);
}
function scratchTo(x, y) {
  const c = sc.ctx;
  c.globalCompositeOperation = 'destination-out'; c.lineWidth = 46; c.lineCap = 'round'; c.lineJoin = 'round';
  c.beginPath(); c.moveTo(sc.lx, sc.ly); c.lineTo(x, y); c.stroke();
  sc.lx = x; sc.ly = y;
  const cw = sc.w / sc.cols, ch = sc.h / sc.rows;
  const c0 = Math.max(0, Math.floor((x - 30) / cw)), c1 = Math.min(sc.cols - 1, Math.floor((x + 30) / cw));
  const r0 = Math.max(0, Math.floor((y - 30) / ch)), r1 = Math.min(sc.rows - 1, Math.floor((y + 30) / ch));
  for (let r = r0; r <= r1; r++) for (let q = c0; q <= c1; q++) {
    if (Math.hypot((q + .5) * cw - x, (r + .5) * ch - y) < 34) {
      const k = r * sc.cols + q; if (!sc.cells[k]) { sc.cells[k] = 1; sc.cleared++; }
    }
  }
  if (sc.cleared / (sc.cols * sc.rows) >= .5) finishScratch();
}
function finishScratch() {
  if (sc.done) return;
  sc.done = true; sc.drawing = false;
  $('scratch-cv').classList.add('gone');
  $('scratch-next').disabled = false; $('scratch-next').classList.add('pulse');
  markDone(2); vib([20, 40, 20]);
  confettiAt($('scratch-wrap'), {particleCount: 60, spread: 90});
}

// ===== GAME 3: COCOKKAN KARTU =====
const MEMOJI = ['💖', '🎁', '⭐', '🌸', '🎈', '🍰', '🎶', '🦋'];
let mFirst = null, mLock = false, mMoves = 0, mPairs = 0;
function initMemory() {
  const grid = $('memory-grid'), base = [];
  cfg.memoryPhotos.slice(0, 6).forEach(u => base.push({k: 'img', v: u}));
  let e = 0; while (base.length < 6) base.push({k: 'txt', v: MEMOJI[e++ % MEMOJI.length]});
  const deck = [];
  base.forEach((b, i) => { deck.push({id: i, k: b.k, v: b.v}); deck.push({id: i, k: b.k, v: b.v}); });
  shuffle(deck);
  deck.forEach((d, idx) => {
    const el = document.createElement('div');
    el.className = 'mcard'; el.setAttribute('role', 'button'); el.tabIndex = 0; el.setAttribute('aria-label', `Kartu ${idx + 1}`);
    el.innerHTML = '<span class="mi"><span class="mf mfront">?</span><span class="mf mback"></span></span>';
    const back = el.querySelector('.mback');
    if (d.k === 'img') { const im = document.createElement('img'); im.src = d.v; im.alt = ''; back.appendChild(im); } else back.textContent = d.v;
    el.addEventListener('click', () => flipCard(el, d));
    el.addEventListener('keydown', ev => { if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); flipCard(el, d); } });
    grid.appendChild(el);
  });
}
function flipCard(el, d) {
  if (mLock || el.classList.contains('open') || el.classList.contains('matched')) return;
  el.classList.add('open'); sfx(520, .08, 'triangle', .08); vib(8);
  if (!mFirst) { mFirst = {el, d}; return; }
  mMoves++; $('memory-moves').innerText = mMoves;
  const a = mFirst; mFirst = null;
  if (a.d.id === d.id) {
    a.el.classList.add('matched'); el.classList.add('matched'); mPairs++;
    $('memory-pairs').innerText = `${mPairs}/6`;
    sfx(880, .25, 'sine', .12, 1320); vib(20);
    confettiAt(el, {particleCount: 14, spread: 60, scalar: .7});
    if (mPairs === 6) winMemory();
  } else {
    mLock = true;
    setTimeout(() => { a.el.classList.remove('open'); el.classList.remove('open'); mLock = false; }, 800);
  }
}
function winMemory() {
  state.stars = mMoves <= 9 ? 3 : mMoves <= 14 ? 2 : 1;
  setTimeout(() => {
    markDone(3); celebrate();
    $('memory-next').disabled = false; $('memory-next').classList.add('pulse');
  }, 500);
}

// ===== GAME 4: RODA HADIAH =====
let wheelRot = 0, spinning = false, spun = false;
function initWheelUI() {
  $('spin-btn').addEventListener('click', spinWheel);
  const hub = $('wheel-hub');
  hub.addEventListener('click', spinWheel);
  hub.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); spinWheel(); } });
  window.addEventListener('resize', () => { if (current === 'wheel') drawWheel(); });
}
function drawWheel() {
  const cv = $('wheel'), size = cv.getBoundingClientRect().width;
  if (!size) return;
  const dpr = Math.min(2, window.devicePixelRatio || 1);
  cv.width = size * dpr; cv.height = size * dpr;
  const c = cv.getContext('2d'); c.setTransform(dpr, 0, 0, dpr, 0, 0);
  const n = cfg.prizes.length, seg = Math.PI * 2 / n, cx = size / 2, cy = size / 2, R = size / 2 - 8;
  const pal = cfg.palette, fs = Math.max(12, Math.min(17, size / 21)), maxChars = n <= 4 ? 20 : 15;
  c.clearRect(0, 0, size, size);
  for (let i = 0; i < n; i++) {
    let col = pal[i % pal.length];
    if (i === n - 1 && col === pal[0]) col = pal[(i + 3) % pal.length];
    const a0 = i * seg - Math.PI / 2;
    c.beginPath(); c.moveTo(cx, cy); c.arc(cx, cy, R, a0, a0 + seg); c.closePath();
    c.fillStyle = col; c.fill(); c.lineWidth = 3; c.strokeStyle = '#fff'; c.stroke();
    let label = cfg.prizes[i]; if (label.length > maxChars) label = label.slice(0, maxChars - 1) + '…';
    c.save(); c.translate(cx, cy); c.rotate(a0 + seg / 2);
    c.textAlign = 'right'; c.textBaseline = 'middle';
    c.fillStyle = lum(col) > 165 ? '#3b2f3a' : '#ffffff';
    c.font = `800 ${fs}px Nunito, sans-serif`; c.fillText(label, R - 20, 0); c.restore();
  }
  c.beginPath(); c.arc(cx, cy, R, 0, Math.PI * 2); c.lineWidth = 8; c.strokeStyle = '#fff'; c.stroke();
  for (let i = 0; i < n; i++) {
    const a = i * seg - Math.PI / 2;
    c.beginPath(); c.arc(cx + Math.cos(a) * R, cy + Math.sin(a) * R, 5, 0, Math.PI * 2);
    c.fillStyle = '#ffc83d'; c.fill();
  }
}
function spinWheel() {
  if (spinning || spun) return;
  spinning = true; $('spin-btn').disabled = true; $('spin-btn').classList.remove('pulse');
  const n = cfg.prizes.length, seg = 360 / n, w = Math.floor(Math.random() * n);
  const target = (w + .15 + Math.random() * .7) * seg;   // sudut penunjuk di dalam segmen pemenang
  const final = 360 * 5 + (360 - target);
  const dur = 5200, t0 = performance.now(), cv = $('wheel');
  let lastIdx = 0;
  (function frame(t) {
    const p = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - p, 3.4);
    wheelRot = final * e; cv.style.transform = `rotate(${wheelRot}deg)`;
    const idx = Math.floor(wheelRot / seg);
    if (idx !== lastIdx) { lastIdx = idx; sfx(760, .04, 'square', .05); vib(5); }
    if (p < 1) requestAnimationFrame(frame); else wheelDone(w);
  })(t0);
}
function wheelDone(w) {
  spinning = false; spun = true;
  state.prize = cfg.prizes[w];
  $('prize-text').innerText = state.prize; $('prize-card').classList.remove('hidden');
  $('spin-btn').classList.add('hidden'); $('wheel-next').classList.remove('hidden'); $('wheel-next').classList.add('pulse');
  [523, 659, 784, 1047].forEach((f, i) => setTimeout(() => sfx(f, .4, 'triangle', .13), i * 130));
  vib([30, 50, 30]); markDone(4); celebrate();
}

// ===== FINALE =====
function showFinale() {
  for (let i = 1; i <= 4; i++) markDone(i);
  const prize = state.prize || cfg.prizes[0];
  state.code = 'KD-' + Math.random().toString(36).slice(2, 7).toUpperCase();
  $('final-emoji').innerText = cfg.occ.emoji;
  $('finale-title').innerText = `${cfg.occ.title}, ${cfg.recipientName}!`;
  $('final-stars').innerText = '★'.repeat(state.stars) + '☆'.repeat(3 - state.stars);
  $('letter').innerText = `${cfg.letter}\n\n— ${cfg.senderName}`;
  $('v-prize').innerText = prize;
  $('v-to').innerText = cfg.recipientName; $('v-from').innerText = cfg.senderName; $('v-code').innerText = state.code;
  $('v-date').innerText = new Date().toLocaleDateString('id-ID', {day: 'numeric', month: 'long', year: 'numeric'});
  if (cfg.whatsappNumber) {
    const msg = `Hai ${cfg.senderName}! Aku menang "${prize}" di kado arcade-mu 🎟️ (kode ${state.code}). Kapan bisa aku klaim? 😄`;
    $('whatsapp-btn').href = `https://wa.me/${cfg.whatsappNumber}?text=${encodeURIComponent(msg)}`;
  } else {
    $('whatsapp-btn').classList.add('hidden');
  }
  celebrate();
}
</script>
</body>
</html>