@php
    use Carbon\Carbon;
    use Illuminate\Support\Facades\Storage;

    // ---------- Data dari website_personalizations ----------
    $gw   = $generatedWebsite;
    $p    = $gw->personalization ?? \App\Models\WebsitePersonalization::where('generated_website_id', $gw->id ?? 0)->first();
    $demo = $p === null; // pratinjau/demo: pakai contoh isi
    $json = function ($v) { for ($i = 0; $i < 3 && is_string($v); $i++) { $v = json_decode($v, true); } return is_array($v) ? $v : []; };
    $txt  = fn ($v, $d = '') => is_string($v) && trim($v) !== '' ? trim($v) : $d;
    $pairs = function ($items) use ($json) { // "Judul | Deskripsi"
        $out = [];
        foreach ($json($items) as $it) {
            [$a, $b] = array_pad(explode('|', (string) (is_array($it) ? implode('|', $it) : $it), 2), 2, '');
            if (trim($a) !== '') $out[] = [trim($a), trim($b)];
        }
        return $out;
    };

    $cfg = $json($p?->component_configs);
    $cf  = $json($cfg['custom_fields'] ?? []);

    $recipient = $txt($p?->recipient_name, 'Wisudawan');
    $sender    = $txt($p?->sender_name, 'Seseorang yang bangga padamu');
    $giftTitle = $txt($p?->gift_title, 'Selamat Wisuda!');
    $letter    = $txt($p?->message_content, $demo ? "Kamu sudah melewati begitu banyak malam panjang dan revisi tanpa akhir.\nHari ini semuanya terbayar. Aku bangga banget sama kamu!" : '');
    $welcome   = $txt($cf['welcome_text'] ?? '');
    $finaleMsg = $txt($cf['finale_message'] ?? '', $demo ? 'Level berikutnya: dunia kerja. Semoga semua boss di depan sana kamu kalahkan!' : '');
    $univ      = $txt($cf['university'] ?? '', $demo ? 'Universitas Impian' : '');
    $degree    = $txt($cf['degree'] ?? '', $demo ? 'Sarjana Komputer (S.Kom.)' : '');
    $honor     = $txt($cf['honor'] ?? '', $demo ? 'Pejuang Skripsi' : '');
    $wa        = preg_replace('/\D+/', '', (string) ($cfg['whatsapp_number'] ?? ''));
    if (str_starts_with($wa, '0')) { $wa = '62' . substr($wa, 1); }      // 0812... -> 62812...
    elseif (str_starts_with($wa, '8')) { $wa = '62' . $wa; }             // 812...  -> 62812...
    try {
        $gd = $txt($cf['grad_date'] ?? '');
        $gradDate = $gd !== '' ? Carbon::parse($gd)->locale('id')->translatedFormat('d F Y') : ($demo ? now()->locale('id')->translatedFormat('d F Y') : '');
    } catch (\Throwable $e) { $gradDate = ''; }

    // ---------- Pencapaian ("Judul 🎓 | Deskripsi"; emoji di akhir judul jadi ikon) ----------
    $cycle = ['🎓', '📚', '☕', '🌙', '🔥', '💡', '🎯', '⭐', '💪', '🚀'];
    $achievements = [];
    foreach ($pairs($cf['achievements'] ?? ($demo ? [
        'Lulus Sidang Skripsi 🎓 | Dosen penguji sampai kehabisan pertanyaan.',
        'Begadang 100 Malam 🌙 | Kopi jadi sahabat setia, tidur jadi mitos.',
        'Revisi Tanpa Akhir ✍️ | Bab 4 diedit lebih sering dari status WhatsApp.',
        'Bimbingan 27 Kali 📚 | Dosen pembimbing sampai hafal wajahmu.',
        'Pantang Menyerah 💪 | Setiap ingin berhenti, kamu memilih lanjut.',
        'Resmi Sarjana 👑 | Level tertinggi: gelar di belakang nama.',
    ] : [])) as $n => [$a, $b]) {
        $icon = $cycle[$n % count($cycle)];
        if (preg_match('/\s*(\p{Extended_Pictographic}[\x{FE0F}\x{200D}\p{Extended_Pictographic}]*)\s*$/u', $a, $m)) { $icon = $m[1]; $a = trim(preg_replace('/\s*\p{Extended_Pictographic}[\x{FE0F}\x{200D}\p{Extended_Pictographic}]*\s*$/u', '', $a)); }
        $achievements[] = ['title' => $a, 'desc' => $b !== '' ? $b : 'Pencapaian luar biasa!', 'icon' => $icon, 'pts' => 50, 'last' => false];
    }
    $achievements = array_slice($achievements, 0, 10);
    if ($achievements) { $achievements[count($achievements) - 1]['pts'] = 150; $achievements[count($achievements) - 1]['last'] = true; }

    // ---------- Ucapan orang terdekat ("Nama | Ucapan") ----------
    $wishes = [];
    foreach ($pairs($cf['wishes'] ?? ($demo ? [
        'Mama | Nak, Mama bangga banget. Jangan lupa istirahat ya.',
        'Rina (Sahabat) | Akhirnya! Traktirannya jangan lupa wkwk.',
        'Pak Budi (Dosen) | Selamat, teruslah belajar dan berkarya.',
        'Adik | Kak, nanti ajarin aku skripsi ya!',
    ] : [])) as [$a, $b]) {
        if ($b !== '') $wishes[] = ['name' => $a, 'text' => $b, 'hue' => crc32($a) % 360, 'initial' => mb_strtoupper(mb_substr($a, 0, 1))];
    }
    $wishes = array_slice($wishes, 0, 8);

    // ---------- Foto ----------
    $captions = array_values($json($cf['photo_captions'] ?? ($demo ? ['Hari pertama kuliah', 'Malam sebelum sidang', 'Hari yang dinanti'] : [])));
    $photos = [];
    $gallery = $json($p?->media_gallery);
    if (! $gallery) $gallery = $json($cf['photos'] ?? []); // cadangan bila foto tersimpan di custom_fields
    foreach (array_values($gallery) as $i => $path) {
        if (! is_string($path) || $path === '') continue;
        $photos[] = ['url' => preg_match('~^https?://~i', $path) ? $path : Storage::disk('public')->url(ltrim($path, '/')), 'caption' => $txt($captions[$i] ?? '')];
    }
    if ($demo && ! $photos) { // pratinjau: foto contoh agar slide foto tetap terlihat
        foreach ([['#3b2f8f', '#c2538f'], ['#1f5f8f', '#43c0b3'], ['#8f4a1f', '#f5b83d']] as $i => [$c1, $c2]) {
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 1200"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="' . $c1 . '"/><stop offset="1" stop-color="' . $c2 . '"/></linearGradient></defs><rect width="800" height="1200" fill="url(#g)"/><text x="400" y="640" font-size="220" text-anchor="middle" fill="rgba(255,255,255,.55)">✦</text></svg>';
            $photos[] = ['url' => 'data:image/svg+xml;utf8,' . rawurlencode($svg), 'caption' => $txt($captions[$i] ?? '')];
        }
    }

    // ---------- Tema (aksen terang di atas latar gelap) & musik ----------
    $hex = ltrim($txt($cf['theme_color'] ?? ''), '#');
    if (! preg_match('/^[0-9a-f]{6}$/i', $hex)) $hex = '5B8CFF';
    [$r, $g, $b] = array_map('hexdec', str_split($hex, 2));
    $mix = fn ($c, $to, $t) => (int) round($c * (1 - $t) + $to * $t);
    if ((0.299 * $r + 0.587 * $g + 0.114 * $b) < 90) [$r, $g, $b] = [$mix($r, 255, .4), $mix($g, 255, .4), $mix($b, 255, .4)];
    $tone = fn ($to, $t) => $mix($r, $to, $t) . ' ' . $mix($g, $to, $t) . ' ' . $mix($b, $to, $t);
    $vars = ['a300' => $tone(255, .45), 'a500' => "$r $g $b", 'a700' => $tone(0, .35)];
    $accent = sprintf('#%02X%02X%02X', $r, $g, $b);

    // ---------- Musik: YouTube (bawaan) atau Spotify ----------
    $ytDefaultId = 'y4zdDXPYo0I'; // https://youtu.be/y4zdDXPYo0I
    $spotifyParse = function (string $u) {
        $u = trim($u);
        if (preg_match('~open\.spotify\.com/(?:intl-[a-z]{2}(?:-[a-z]{2})?/)?(?:embed/)?(track|album|playlist|artist|episode|show)/([A-Za-z0-9]{10,30})~i', $u, $mm)
            || preg_match('~^spotify:(track|album|playlist|artist|episode|show):([A-Za-z0-9]{10,30})$~i', $u, $mm)) {
            return ['type' => strtolower($mm[1]), 'id' => $mm[2]];
        }
        return null;
    };

    $song = $txt($cf['song_url'] ?? '') ?: $txt($cfg['sections']['music']['song_url'] ?? '');
    if ($demo) $song = ''; // pratinjau: lagu bawaan

    $ytId = null; $sp = null;
    if ($song !== '') {
        if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?(?:[^\s]*&)?v=|embed/|shorts/|live/))([A-Za-z0-9_-]{11})~i', $song, $ym)) {
            $ytId = $ym[1];
        } else {
            $sp = $spotifyParse($song);
        }
    }
    if (! $ytId && ! $sp) $ytId = $ytDefaultId; // kosong / link tak dikenali: lagu bawaan

    if ($ytId) {
        $music = ['kind' => 'youtube', 'id' => $ytId, 'open' => 'https://www.youtube.com/watch?v=' . $ytId, 'src' => '', 'h' => 0];
    } else {
        $music = [
            'kind' => 'spotify',
            'src'  => 'https://open.spotify.com/embed/' . $sp['type'] . '/' . $sp['id'] . '?utm_source=generator&theme=0',
            'open' => 'https://open.spotify.com/' . $sp['type'] . '/' . $sp['id'],
            'uri'  => 'spotify:' . $sp['type'] . ':' . $sp['id'],
            'h'    => in_array($sp['type'], ['track', 'episode'], true) ? 152 : 352,
        ];
    }

    // ---------- Boss fight (field opsional) ----------
    $bossName = $txt($cf['boss_name'] ?? '', 'Revisi Tanpa Akhir');

    // ---------- Bagian lagu (field opsional; kalau kosong pakai teks bawaan) ----------
    $songNote   = $txt($cf['song_note'] ?? '', $demo ? 'Lagu yang menemani malam-malam panjangmu.' : '');
    $labelPhoto = $photos[0]['url'] ?? '';

    // Urutan slide: lagu & foto dipindah ke awal, tepat setelah intro
    $slides = array_values(array_filter([
        'intro', $music['kind'] !== 'none' ? 'song' : null, $photos ? 'photos' : null,
        $achievements ? 'achievements' : null, 'boss', 'certificate', $wishes ? 'wishes' : null, 'finale', 'capsule',
    ]));
    $payload = [
        'slides' => $slides, 'achievements' => $achievements, 'wishes' => $wishes, 'photos' => $photos,
        'music' => $music, 'wa' => $wa, 'sender' => $sender, 'recipient' => $recipient,
        'colors' => [$accent, '#FFFFFF', '#F5B83D'],
    ];

    // Kalimat sertifikat dibuat di PHP agar tidak memakai @if inline (Blade tidak mengenali @if yang menempel pada huruf).
    $certText = 'atas ketekunan, begadang, dan semangat pantang menyerah dalam menyelesaikan studi'
        . ($univ !== '' ? ' di <strong>' . e($univ) . '</strong>' : '') . '.';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#050816">
    <meta name="color-scheme" content="dark">
    <title>{{ $giftTitle }} · {{ $recipient }} 🎓</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@600&family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500;1,600;1,700&family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Press+Start+2P&display=swap" rel="stylesheet">
    <style>:root { @foreach($vars as $k => $v) --{{ $k }}: {{ $v }}; @endforeach }</style>
    <script>
        const c = (n) => `rgb(var(--${n}) / <alpha-value>)`;
        tailwind.config = { theme: { extend: {
            fontFamily: { sans: ['"Plus Jakarta Sans"', 'sans-serif'], display: ['Fraunces', 'serif'], serif: ['"Cormorant Garamond"', 'Georgia', 'serif'], hand: ['Caveat', 'cursive'], pixel: ['"Press Start 2P"', 'monospace'] },
            colors: { gold: '#F5B83D', acc: { 300: c('a300'), 500: c('a500'), 700: c('a700') } },
        } } };
    </script>
    <style>
        [x-cloak] { display: none !important; }
        /* Satu halaman penuh: tidak ada scroll sama sekali */
        /* Latar gelap juga dipasang di html + color-scheme dark agar tidak ada kilatan putih (iframe / repaint) */
        html { background: #050816; color-scheme: dark; }
        html, body { height: 100%; overflow: hidden; overscroll-behavior: none; }
        /* pan-y: gerakan horizontal diserahkan ke halaman (geser antar-section), bukan ke gestur "kembali" browser */
        body { background: #050816; -webkit-user-select: none; user-select: none; touch-action: pan-y pinch-zoom; }
        textarea { -webkit-user-select: text; user-select: text; }
        .screen { height: 100vh; height: 100svh; width: 100%; overflow: hidden; display: flex; align-items: center; justify-content: center; }
        .pad-mid { padding: 4.5rem 1.25rem 5rem; }
        .pad-edge { padding: 4rem 1.25rem 1.5rem; }
        [data-fit] { transform-origin: center center; }

        /* ---------- Langit malam ---------- */
        .stage-bg { position: fixed; inset: 0; z-index: 0; pointer-events: none;
            background:
                radial-gradient(ellipse 85% 50% at 50% -10%, rgb(var(--a500) / .34), transparent 62%),
                radial-gradient(ellipse 70% 45% at 100% 105%, rgb(var(--a700) / .55), transparent 64%),
                radial-gradient(ellipse 45% 35% at 0% 80%, rgb(245 184 61 / .1), transparent 62%),
                linear-gradient(118deg, transparent 34%, rgb(255 255 255 / .035) 50%, transparent 66%),
                linear-gradient(180deg, #070a1f, #0a0d2b 55%, #050816); }
        #sky { position: fixed; inset: 0; z-index: 1; width: 100%; height: 100%; pointer-events: none; will-change: transform; }
        .vignette { position: fixed; inset: 0; z-index: 2; pointer-events: none; background: radial-gradient(ellipse at center, transparent 55%, rgb(0 0 0 / .6)); }

        /* ---------- Tipografi & ornamen ---------- */
        .eyebrow { font-family: 'Plus Jakarta Sans', sans-serif; font-size: 10px; font-weight: 600; letter-spacing: .42em; text-transform: uppercase; color: rgb(245 184 61 / .9); }
        .gold-text { background: linear-gradient(100deg, rgb(var(--a300)), #fff 42%, #F5B83D); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .glow { text-shadow: 0 0 22px rgb(var(--a500) / .8), 0 0 4px rgb(var(--a300)); }
        .orn { display: flex; align-items: center; justify-content: center; gap: 14px; color: rgb(245 184 61 / .85); font-size: 10px; }
        .orn::before, .orn::after { content: ''; height: 1px; width: 64px; background: linear-gradient(90deg, transparent, rgb(245 184 61 / .7)); }
        .orn::after { transform: scaleX(-1); }

        /* ---------- Bintang & rasi ---------- */
        .sky-map { position: relative; width: 100%; height: 34vh; height: clamp(190px, 34svh, 360px); }
        .sky-map svg { position: absolute; inset: 0; width: 100%; height: 100%; overflow: visible; }
        .star-btn { position: absolute; transform: translate(-50%, -50%); display: grid; place-items: center; border-radius: 9999px; transition: all .7s cubic-bezier(.2,.8,.2,1); }
        .star-off { width: 10px; height: 10px; background: rgb(255 255 255 / .3); box-shadow: 0 0 8px rgb(255 255 255 / .25); cursor: default; }
        .star-on { width: 44px; height: 44px; font-size: 21px; cursor: pointer; background: radial-gradient(circle, rgb(245 184 61 / .4), rgb(var(--a500) / .22) 62%, transparent 72%); box-shadow: 0 0 26px rgb(245 184 61 / .6), 0 0 2px #fff inset; border: 1px solid rgb(245 184 61 / .7); animation: ignite .8s cubic-bezier(.175,.885,.32,1.275) both; }
        .star-on.is-last { width: 58px; height: 58px; font-size: 27px; box-shadow: 0 0 46px rgb(245 184 61 / .9), 0 0 90px rgb(245 184 61 / .35); }
        .star-sel { outline: 1px dashed rgb(255 255 255 / .6); outline-offset: 6px; }
        .toga-ghost { position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%) scale(.6); font-size: 10rem; opacity: 0; transition: all 1.4s ease; filter: blur(2px); pointer-events: none; }
        .toga-ghost.on { opacity: .09; transform: translate(-50%, -50%) scale(1); }

        /* ---------- Piringan hitam (bagian lagu) ---------- */
        /* will-change + translateZ(0): piringan dijadikan layer GPU sendiri supaya tidak ada kotak putih saat pertama digambar di HP */
        .disc { position: relative; border-radius: 9999px; background: repeating-radial-gradient(circle at center, #07070d 0 2px, #13131f 2px 3.5px); box-shadow: 0 12px 30px rgb(0 0 0 / .6), 0 0 0 2px rgb(255 255 255 / .06), 0 0 40px rgb(var(--a500) / .3); animation: spinSlow 7s linear infinite; will-change: transform; transform: translateZ(0); backface-visibility: hidden; }
        .disc::before { content: ''; position: absolute; inset: 0; border-radius: inherit; background: conic-gradient(from 20deg, transparent 0 12%, rgb(255 255 255 / .14) 18%, transparent 26% 62%, rgb(255 255 255 / .1) 70%, transparent 78%); }
        .disc-label { position: absolute; inset: 31%; border-radius: 9999px; background: linear-gradient(135deg, rgb(var(--a500)), #F5B83D); background-size: cover; background-position: center; box-shadow: 0 0 0 3px #0b0b12, 0 0 0 4px rgb(245 184 61 / .6); display: grid; place-items: center; font-size: 1.6rem; }
        .disc-hole { position: absolute; inset: 47%; border-radius: 9999px; background: #050816; box-shadow: 0 0 0 2px rgb(255 255 255 / .2); }
        .paused { animation-play-state: paused; }
        .arm { position: absolute; right: -4%; top: 2%; width: 50%; height: 6px; border-radius: 6px; background: linear-gradient(90deg, #9a9aa8, #f0f0f5); transform-origin: 94% 50%; transform: rotate(-4deg); transition: transform 1s cubic-bezier(.4,0,.2,1); will-change: transform; }
        .arm.on { transform: rotate(-26deg); }
        .arm::after { content: ''; position: absolute; left: -8px; top: -4px; width: 16px; height: 14px; border-radius: 3px; background: #F5B83D; box-shadow: 0 0 12px rgb(245 184 61 / .7); }
        .arm::before { content: ''; position: absolute; right: -10px; top: -9px; width: 24px; height: 24px; border-radius: 9999px; background: radial-gradient(circle at 35% 30%, #fff, #8a8a99); }

        /* ---------- Bingkai pemutar Spotify ---------- */
        .spot-frame { position: relative; border-radius: 1.6rem; padding: 6px; background: linear-gradient(135deg, rgb(245 184 61 / .6), rgb(var(--a500) / .35) 55%, rgb(245 184 61 / .25)); box-shadow: 0 0 50px rgb(var(--a500) / .35), 0 20px 60px rgb(0 0 0 / .6); }
        .spot-frame iframe { display: block; width: 100%; border: 0; border-radius: 1.25rem; background: #121212; color-scheme: dark; }

        /* ---------- Mini game: boss, bintang jatuh, lempar toga ---------- */
        .hp-bar { background: linear-gradient(90deg, #ef4444, #f59e0b); box-shadow: 0 0 14px rgb(239 68 68 / .6); transition: width .25s ease-out; }
        .dmg { position: absolute; font-family: 'Press Start 2P', monospace; font-size: 14px; color: #ffd166; text-shadow: 0 2px 0 #7a1d1d, 0 0 10px rgb(0 0 0 / .8); pointer-events: none; animation: dmgUp .9s ease-out forwards; }
        .fall-star { position: absolute; top: -70px; width: 60px; height: 60px; margin-left: -30px; display: grid; place-items: center; font-size: 2.3rem; line-height: 1; color: #fff; text-shadow: 0 0 18px #F5B83D, 0 0 38px rgb(var(--a500)); cursor: pointer; animation: fallDown linear forwards; }
        .fall-star::before { content: ''; position: absolute; bottom: 50%; left: 50%; width: 2px; height: 80px; transform: translateX(-50%); background: linear-gradient(transparent, rgb(245 184 61 / .75)); pointer-events: none; }
        .toga-fly { position: absolute; left: 50%; top: 0; z-index: 30; font-size: 2.4rem; line-height: 1; pointer-events: none; animation: toss 1.5s cubic-bezier(.2,.7,.3,1) forwards; }
        @keyframes dmgUp { from { transform: translateY(0) scale(.8); opacity: 1; } to { transform: translateY(-80px) scale(1.3); opacity: 0; } }
        @keyframes fallDown { 0% { transform: translateY(0) rotate(0) scale(.8); opacity: 0; } 8% { opacity: 1; } 100% { transform: translateY(calc(100vh + 140px)) rotate(240deg) scale(1.1); opacity: .9; } }
        @keyframes shake { 0%,100% { transform: translateX(0) rotate(0); } 25% { transform: translateX(-12px) rotate(-4deg); } 75% { transform: translateX(12px) rotate(4deg); } }
        @keyframes toss { 0% { transform: translate(-50%, 0) rotate(0) scale(1); opacity: 1; } 100% { transform: translate(calc(-50% + var(--dx)), -75vh) rotate(var(--rot)) scale(.4); opacity: 0; } }
        .shake { animation: shake .18s linear; }

        /* ---------- Petunjuk geser ---------- */
        .swipe-chip { font-size: 11px; font-weight: 600; letter-spacing: .25em; text-transform: uppercase; color: rgb(255 255 255 / .6); padding: .55rem 1.1rem; border-radius: 9999px; border: 1px solid rgb(255 255 255 / .15); background: rgb(5 8 22 / .8); transition: all .3s; text-align: center; }
        .swipe-chip.locked { color: #F5B83D; border-color: rgb(245 184 61 / .5); }
        .swipe-chip.nudge { animation: shake .5s linear; color: #fff; border-color: #F5B83D; box-shadow: 0 0 24px rgb(245 184 61 / .6); }
        .swipe-arrow { font-size: 30px; line-height: 1; color: #F5B83D; text-shadow: 0 0 12px rgb(245 184 61 / .8); animation: arrowL 1.6s ease-in-out infinite; transition: opacity .3s; }
        .swipe-arrow.right { animation-name: arrowR; }
        @keyframes arrowL { 0%,100% { transform: translateX(0); opacity: .5; } 50% { transform: translateX(-7px); opacity: 1; } }
        @keyframes arrowR { 0%,100% { transform: translateX(0); opacity: .5; } 50% { transform: translateX(7px); opacity: 1; } }

        /* ---------- Zona ketuk tepi layar (tak terlihat) ---------- */
        .edge-zone { position: fixed; top: 4rem; bottom: 0; width: 14vw; min-width: 44px; max-width: 110px; z-index: 30; transition: background .3s; -webkit-tap-highlight-color: transparent; }
        .edge-left { left: 0; cursor: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='40' height='40'><circle cx='20' cy='20' r='18' fill='rgba(5,8,22,.65)' stroke='%23F5B83D' stroke-width='2'/><path d='M23 12l-8 8 8 8' fill='none' stroke='%23F5B83D' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'/></svg>") 20 20, w-resize; }
        .edge-right { right: 0; cursor: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='40' height='40'><circle cx='20' cy='20' r='18' fill='rgba(5,8,22,.65)' stroke='%23F5B83D' stroke-width='2'/><path d='M17 12l8 8-8 8' fill='none' stroke='%23F5B83D' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'/></svg>") 20 20, e-resize; }
        @media (hover: hover) {
            .edge-left:hover { background: linear-gradient(90deg, rgb(245 184 61 / .12), transparent); }
            .edge-right:hover { background: linear-gradient(270deg, rgb(245 184 61 / .12), transparent); }
        }

        /* ---------- Tombol panah samping (khusus PC / mouse) ---------- */
        .nav-arrow { position: fixed; top: 50%; transform: translateY(-50%); z-index: 44; width: 54px; height: 54px; border-radius: 9999px; display: grid; place-items: center; color: #F5B83D; background: rgb(10 13 43 / .85); border: 1px solid rgb(245 184 61 / .45); box-shadow: 0 0 24px rgb(245 184 61 / .25); transition: transform .25s cubic-bezier(.2,.8,.2,1), background .25s, opacity .3s, box-shadow .3s; cursor: pointer; }
        .nav-arrow svg { width: 26px; height: 26px; }
        .nav-prev { left: max(14px, 2vw); }
        .nav-next { right: max(14px, 2vw); }
        .nav-arrow:hover { background: rgb(40 36 60 / .92); box-shadow: 0 0 34px rgb(245 184 61 / .5); }
        .nav-prev:hover { transform: translateY(-50%) translateX(-3px); }
        .nav-next:hover { transform: translateY(-50%) translateX(3px); }
        .nav-arrow:active { transform: translateY(-50%) scale(.92); }
        .nav-arrow:focus-visible { outline: 2px solid #F5B83D; outline-offset: 4px; }
        /* denyut hanya memakai transform + opacity (tidak memicu repaint) */
        .nav-next.is-ready::after { content: ''; position: absolute; inset: 0; border-radius: 9999px; border: 2px solid rgb(245 184 61 / .6); animation: ringPulse 2.2s ease-out infinite; pointer-events: none; }
        .nav-arrow.is-locked { opacity: .5; }
        @keyframes ringPulse { from { transform: scale(1); opacity: .8; } to { transform: scale(1.5); opacity: 0; } }
        @media (hover: hover) and (pointer: fine) {
            .hint-side { display: none; }   /* di PC, panah samping sudah jadi petunjuk */
        }
        /* HP & tablet: tombol panah di pojok bawah agar tidak menutupi isi, dan mudah dijangkau ibu jari */
        @media (hover: none), (pointer: coarse) {
            .nav-arrow { top: auto; bottom: calc(16px + env(safe-area-inset-bottom, 0px)); width: 54px; height: 54px; transform: none; background: rgb(10 13 43 / .9); }
            .nav-prev { left: 16px; }
            .nav-next { right: 16px; }
            .nav-prev:hover, .nav-next:hover { transform: none; }
            .nav-arrow:active { transform: scale(.9); background: rgb(80 62 30 / .95); }
            .pad-edge { padding-bottom: 5.25rem; }
        }

        /* ---------- Layar loading (penuh satu layar) ---------- */
        .loader { position: fixed; top: 0; right: 0; bottom: 0; left: 0; width: 100vw; height: 100vh; height: 100dvh; z-index: 60; display: flex; align-items: center; justify-content: center; padding: 1.5rem; text-align: center;
            background: radial-gradient(ellipse 80% 55% at 50% 0%, rgb(var(--a500) / .32), transparent 65%), radial-gradient(ellipse 60% 40% at 50% 100%, rgb(245 184 61 / .12), transparent 65%), #050816; }
        .orbit { position: absolute; inset: -16px; animation: spinSlow 2.8s linear infinite; }
        .orbit::before { content: '✦'; position: absolute; left: 50%; top: -8px; transform: translateX(-50%); color: #F5B83D; font-size: 14px; text-shadow: 0 0 12px #F5B83D; }

        /* ---------- Animasi ---------- */
        .scene { animation: fadeIn .35s ease both; }
        .rise { animation: rise 1s cubic-bezier(.2,.8,.2,1) both; animation-delay: var(--d, 0s); }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        @keyframes rise { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: none; } }
        @keyframes popIn { from { transform: scale(.5) rotate(-8deg); opacity: 0; } to { transform: scale(1) rotate(0); opacity: 1; } }
        @keyframes ignite { 0% { transform: translate(-50%, -50%) scale(.2); opacity: 0; } 60% { transform: translate(-50%, -50%) scale(1.3); opacity: 1; } 100% { transform: translate(-50%, -50%) scale(1); } }
        @keyframes toastIn { from { transform: translate(-50%, -140%); opacity: 0; } to { transform: translate(-50%, 0); opacity: 1; } }
        @keyframes sheen { to { transform: translateX(100%); } }
        @keyframes spinSlow { to { transform: rotate(360deg); } }
        @keyframes bob { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }
        @keyframes pulse { 0% { transform: scale(.75); opacity: .9; } 100% { transform: scale(1.6); opacity: 0; } }
        @keyframes kb { from { transform: scale(1.14) translate(1.2%, 1%); } to { transform: scale(1) translate(0, 0); } }
        @keyframes lensIn { from { opacity: 0; } to { opacity: 1; } }
        @keyframes drop { from { opacity: 0; transform: translateY(-60px) rotate(-2.5deg) scale(.96); } to { opacity: 1; transform: none; } }
        @keyframes twinkle { 0%,100% { opacity: .4; transform: scale(.85); } 50% { opacity: 1; transform: scale(1.15); } }
        .pop { animation: popIn .6s cubic-bezier(.175,.885,.32,1.275) both; }
        .toast { animation: toastIn .55s cubic-bezier(.2,.9,.3,1.2) both; }
        .shimmer { position: relative; overflow: hidden; }
        .shimmer::after { content: ''; position: absolute; inset: 0; background: linear-gradient(110deg, transparent 30%, rgb(255 255 255 / .55) 50%, transparent 70%); transform: translateX(-100%); animation: sheen 2.6s infinite; }
        .bob { animation: bob 3.2s ease-in-out infinite; }
        .tw { animation: twinkle 2.8s ease-in-out infinite; }
        .halo { position: absolute; inset: 0; border-radius: 9999px; border: 1px solid rgb(245 184 61 / .5); box-shadow: 0 0 50px rgb(245 184 61 / .22), inset 0 0 36px rgb(var(--a500) / .25); animation: pulse 3.4s ease-out infinite; }
        .halo2 { animation-delay: 1.7s; }
        .ring { position: absolute; inset: -12px; border-radius: 9999px; border: 1px dashed rgb(245 184 61 / .35); animation: spinSlow 26s linear infinite; }
        .moon { background: radial-gradient(circle at 34% 30%, #fff7d6, #f5d98a 38%, rgb(var(--a500) / .55) 78%, transparent 80%); box-shadow: 0 0 70px rgb(245 184 61 / .45), 0 0 140px rgb(var(--a500) / .35); }
        .kb { animation: kb 14s ease-out both; }
                .photo-bg { filter: blur(28px) saturate(1.1); transform: scale(1.15); }
        .photo-main { animation: lensIn 1s ease-out both; }
        .lens { animation: lensIn 1.1s ease-out both, kb 14s ease-out both; will-change: transform; }
        .paper-in { animation: drop 1.2s cubic-bezier(.2,.9,.3,1.1) both; }
        .paper { background:
            radial-gradient(circle at 15% 12%, rgb(245 184 61 / .16), transparent 40%),
            radial-gradient(circle at 88% 92%, rgb(245 184 61 / .16), transparent 40%),
            repeating-linear-gradient(45deg, rgb(138 106 31 / .035) 0 2px, transparent 2px 9px), #fffaf0; }
        .seal { background: radial-gradient(circle at 30% 28%, #fff3b0, #F5B83D 55%, #b9821b); box-shadow: 0 6px 18px rgb(120 80 10 / .45), inset 0 0 0 3px rgb(255 255 255 / .55); }
        @media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation: none !important; transition: none !important; } }
    </style>
</head>
<body class="relative font-sans text-white antialiased">

{{-- langit malam: latar, kanvas bintang, vignette --}}
<div class="stage-bg" aria-hidden="true"></div>
<canvas id="sky" aria-hidden="true"></canvas>
<div class="vignette" aria-hidden="true"></div>

<script>window.__GIFT__ = @json($payload);</script>

<div x-data="graduation()" class="relative z-10 h-full w-full" @touchstart.passive="swStart($event)" @touchend.passive="swEnd($event)" @mousedown="swStart($event)" @mouseup="swEnd($event)" @keydown.window="onKey($event)">

    {{-- ============ LOADING SCREEN ============ --}}
    <div x-show="loading" x-transition:leave="transition-opacity duration-700 ease-in" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" role="status" aria-live="polite" class="loader">
        <div class="w-full max-w-sm">
            <div class="relative mx-auto grid h-40 w-40 place-items-center">
                <span class="halo"></span><span class="orbit"></span>
                <span class="moon absolute inset-2 rounded-full"></span>
                <span class="bob relative text-6xl">🎓</span>
            </div>
            <p class="eyebrow mt-10">{{ $giftTitle }}</p>
            <p class="mt-3 font-serif text-5xl font-semibold italic leading-tight text-white/90">Untuk {{ $recipient }}</p>
            <div class="mx-auto mt-8 h-[3px] w-full overflow-hidden rounded-full bg-white/12"><div class="h-full rounded-full bg-gradient-to-r from-acc-500 to-gold" :style="`width:${pct}%`"></div></div>
            <div class="mt-3 flex items-center justify-between">
                <p class="font-serif text-base italic text-white/60" x-text="loadMsg"></p>
                <p class="font-pixel text-[9px] text-gold" x-text="Math.round(pct) + '%'"></p>
            </div>
        </div>
    </div>

    {{-- toast pencapaian ala konsol game --}}
    <div x-show="toast.show" x-cloak class="toast fixed left-1/2 top-16 z-50 flex w-[92%] max-w-sm items-center gap-3 rounded-full border border-gold/50 bg-[#0a0d2b]/95 py-2.5 pl-3 pr-5 shadow-[0_0_40px_rgba(245,184,61,.4)]">
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-gold/20 text-2xl" x-text="toast.icon"></span>
        <div class="min-w-0"><p class="font-pixel text-[7px] uppercase text-gold">Achievement Unlocked</p><p class="truncate font-serif text-lg font-semibold italic leading-tight" x-text="toast.title"></p></div>
        <span class="ml-auto font-pixel text-[9px] text-gold" x-text="'+' + toast.pts + 'G'"></span>
    </div>

    {{-- header: progres --}}
    <header class="fixed inset-x-0 top-0 z-40 bg-gradient-to-b from-black/60 via-black/20 to-transparent px-5 pb-8 pt-5">
        <div class="mx-auto flex max-w-3xl items-center gap-5">
            <div class="flex flex-1 gap-1.5" role="progressbar" :aria-valuenow="i + 1" :aria-valuemax="slides.length">
                <template x-for="n in slides.length" :key="n"><div class="h-[3px] flex-1 overflow-hidden rounded-full bg-white/15"><div class="h-full rounded-full bg-gradient-to-r from-acc-500 to-gold transition-all duration-700" :style="i >= n - 1 ? 'width:100%' : 'width:0%'"></div></div></template>
            </div>
        </div>
    </header>

    <main class="relative h-full w-full">

        {{-- ============ INTRO: bulan & langit malam ============ --}}
        <section x-show="slide === 'intro' && !loading" x-cloak class="scene screen pad-edge text-center">
            <div data-fit class="relative mx-auto w-full max-w-2xl">
                <p class="eyebrow rise" style="--d:.1s">{{ $giftTitle }}</p>

                <div class="rise relative mx-auto my-8 grid h-36 w-36 place-items-center" style="--d:.3s">
                    <span class="halo"></span><span class="halo halo2"></span><span class="ring"></span>
                    <span class="moon absolute inset-3 rounded-full"></span>
                    <span class="bob relative text-6xl drop-shadow-[0_0_20px_rgba(0,0,0,.4)]">🏆</span>
                    <span class="tw absolute -left-6 top-2 text-gold">✦</span><span class="tw absolute -right-5 bottom-4 text-lg text-white" style="animation-delay:.9s">✦</span><span class="tw absolute right-0 -top-3 text-xs text-gold" style="animation-delay:1.7s">✦</span>
                </div>

                <p class="rise font-pixel text-[9px] uppercase leading-relaxed tracking-[.3em] text-gold glow" style="--d:.5s">Achievement Unlocked</p>
                <p class="rise mt-5 text-[10px] font-semibold uppercase tracking-[.55em] text-white/45" style="--d:.65s">Player 1</p>
                <h1 class="rise gold-text px-1 py-2 font-serif text-6xl font-semibold italic leading-[.98] sm:text-8xl" style="--d:.8s">{{ $recipient }}</h1>

                <div class="rise orn mt-4" style="--d:1s">✦</div>

                <div class="rise mx-auto mt-5 max-w-md" style="--d:1.15s">
                    @if($welcome)
                        <p class="whitespace-pre-line font-serif text-xl italic leading-relaxed text-white/80">{{ $welcome }}</p>
                    @else
                        <p class="font-serif text-xl italic leading-relaxed text-white/80">Perjuanganmu selama kuliah dirangkum jadi sebuah game oleh <strong class="font-semibold not-italic text-gold">{{ $sender }}</strong>. Siap melihat semua pencapaianmu?</p>
                    @endif
                    @if($univ !== '')
                        <p class="mt-3 text-[10px] font-semibold uppercase tracking-[.3em] text-white/40">{{ $univ }}@if($gradDate !== '') · {{ $gradDate }}@endif</p>
                    @endif
                </div>

                <button @click="start()" class="rise shimmer mt-8 min-h-[56px] w-full max-w-xs rounded-full bg-gradient-to-r from-acc-500 via-acc-300 to-gold px-8 font-pixel text-[10px] font-bold uppercase tracking-wider text-[#14112e] shadow-[0_0_40px_rgb(var(--a500)/.55)] transition hover:scale-[1.03] active:scale-95" style="--d:1.35s">▶ PRESS START</button>
            </div>
        </section>

        {{-- ============ PENCAPAIAN: nyalakan bintang, bentuk rasi ============ --}}
        @if($achievements)
        <section x-show="slide === 'achievements'" x-cloak class="scene screen pad-mid text-center">
            <div data-fit class="w-full max-w-3xl">
                <p class="eyebrow">Rasi Bintangmu</p>
                <h2 class="mt-1 font-serif text-3xl font-semibold italic leading-tight text-white/90 sm:text-4xl">Nyalakan satu per satu</h2>

                <div class="sky-map mt-2">
                    <span class="toga-ghost" :class="levelUp ? 'on' : ''" aria-hidden="true">🎓</span>
                    <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true" x-html="lines"></svg>
                    <template x-for="(s, n) in stars" :key="n">
                        <button type="button" class="star-btn" :class="[n < unlocked ? 'star-on' : 'star-off', (n < unlocked && s.last) ? 'is-last' : '', (n < unlocked && sel === n) ? 'star-sel' : '']" :style="`left:${s.x}%;top:${s.y}%`" :aria-label="n < unlocked ? achievements[n].title : 'Bintang terkunci'" @click="pick(n)">
                            <span x-text="n < unlocked ? achievements[n].icon : ''"></span>
                        </button>
                    </template>
                </div>

                <div class="mx-auto w-full max-w-xl">
                    <div class="mx-auto max-w-xs space-y-1.5">
                        <div class="flex justify-between font-pixel text-[8px]"><span class="text-white/60" x-text="unlocked + '/' + achievements.length + ' BINTANG'"></span><span class="text-gold" x-text="score + ' G'"></span></div>
                        <div class="h-[3px] overflow-hidden rounded-full bg-white/12"><div class="h-full rounded-full bg-gradient-to-r from-acc-500 to-gold transition-all duration-700" :style="`width: ${unlocked / achievements.length * 100}%`"></div></div>
                    </div>

                    <div class="mt-4 min-h-[140px]">
                        <div x-show="unlocked === 0" class="pt-3">
                            <p class="font-serif text-2xl italic text-white/65">Setiap kemenangan layak jadi bintang.<br>Nyalakan yang pertama.</p>
                        </div>
                        <template x-for="f in focus" :key="f.k + '-' + f.title">
                            <div class="rise" style="--d:0s">
                                <p class="eyebrow" x-text="'Bintang ' + String(f.k + 1).padStart(2, '0') + ' / ' + String(achievements.length).padStart(2, '0')"></p>
                                <h3 class="gold-text mt-1.5 py-1 font-serif text-3xl font-semibold italic leading-tight sm:text-4xl" x-text="f.title"></h3>
                                <p class="mx-auto mt-1.5 max-w-md text-sm leading-relaxed text-white/65" x-text="f.desc"></p>
                                <p class="mt-2 font-pixel text-[10px] text-gold" x-text="'+' + f.pts + ' G'"></p>
                            </div>
                        </template>
                    </div>

                    <button x-show="unlocked < achievements.length" @click="unlockNext()" type="button" class="shimmer mt-3 min-h-[52px] w-full max-w-sm rounded-full bg-gradient-to-r from-acc-500 via-acc-300 to-gold px-8 font-pixel text-[9px] uppercase tracking-wider text-[#14112e] shadow-[0_0_35px_rgb(var(--a500)/.55)] transition active:scale-[.97]" x-text="unlocked === 0 ? '🔓 BUKA PENCAPAIAN PERTAMA' : '🔓 BUKA BERIKUTNYA (' + (achievements.length - unlocked) + ')'"></button>

                    <div x-show="levelUp" x-cloak class="pop mx-auto mt-3 max-w-sm border-y border-gold/40 py-3">
                        <p class="font-pixel text-[10px] text-gold glow">★ LEVEL UP! ★</p>
                        <p class="mt-1.5 font-serif text-lg italic text-white/75">Rasimu lengkap. Saatnya menerima sertifikatmu.</p>
                    </div>
                </div>
            </div>
        </section>
        @endif

        {{-- ============ BOSS FIGHT ============ --}}
        <section x-show="slide === 'boss'" x-cloak class="scene screen pad-mid text-center">
            <div data-fit class="w-full max-w-md">
                <p class="eyebrow">Boss Terakhir</p>
                <h2 class="gold-text mt-1 py-1 font-serif text-4xl font-semibold italic leading-tight sm:text-5xl">{{ $bossName }}</h2>

                <div class="mx-auto mt-3 max-w-xs">
                    <div class="mb-1 flex justify-between font-pixel text-[8px]"><span class="text-rose-300">HP</span><span class="text-white/70" x-text="bossHp + ' / 100'"></span></div>
                    <div class="h-3 overflow-hidden rounded-full bg-white/10 ring-1 ring-white/15"><div class="hp-bar h-full rounded-full" :style="`width:${bossHp}%`"></div></div>
                </div>

                <div class="relative mx-auto my-5 h-48 w-48">
                    <span class="halo"></span><span class="ring"></span>
                    <button type="button" @click="hitBoss()" :disabled="bossDown" aria-label="Serang bos" class="relative grid h-full w-full select-none place-items-center rounded-full text-[6.5rem] leading-none transition active:scale-90" :class="shake ? 'shake' : (bossDown ? 'opacity-70' : 'bob')" x-text="bossDown ? '💥' : '👾'"></button>
                    <template x-for="h in hits" :key="h.id"><span class="dmg" :style="`left:${h.x}%;top:${h.y}%`" x-text="'-' + h.dmg"></span></template>
                </div>

                <p x-show="!bossDown" class="font-serif text-xl italic text-white/70">Ketuk bos sekuat tenaga!</p>
                <div x-show="bossDown" x-cloak class="pop mx-auto max-w-sm border-y border-gold/40 py-3">
                    <p class="font-pixel text-[10px] text-gold glow">★ BOSS DIKALAHKAN! +200G ★</p>
                    <p class="mt-1.5 font-serif text-lg italic text-white/75">Sertifikatmu sudah menunggu.</p>
                </div>
            </div>
        </section>

        {{-- ============ SERTIFIKAT: piagam turun dari langit ============ --}}
        <section x-show="slide === 'certificate'" x-cloak class="scene screen pad-mid text-center">
            <div data-fit class="flex w-full max-w-2xl flex-col items-center">
                <p class="eyebrow mb-3 sm:mb-5">Dianugerahkan Untukmu</p>
                <div class="paper-in paper relative w-full rounded-md p-2 text-[#3b2f1d] shadow-[0_30px_90px_-10px_rgba(0,0,0,.85),0_0_70px_-5px_rgba(245,184,61,.5)] sm:p-2.5">
                    <div class="relative space-y-2 rounded border-[3px] border-double border-gold px-4 py-5 sm:space-y-3 sm:border-4 sm:px-14 sm:py-10">
                        <span class="absolute left-3 top-2 text-lg text-gold">✦</span><span class="absolute right-3 top-2 text-lg text-gold">✦</span><span class="absolute bottom-2 left-3 text-lg text-gold">✦</span><span class="absolute bottom-2 right-3 text-lg text-gold">✦</span>
                        <p class="font-display text-[10px] font-bold uppercase tracking-[.5em] text-[#8a6a1f]">Sertifikat Kelulusan</p>
                        <div class="text-3xl sm:text-4xl">🎓</div>
                        <p class="font-serif text-base italic text-[#6b5a3a] sm:text-lg">Dengan bangga diberikan kepada</p>
                        <h2 class="break-words font-serif text-4xl font-bold italic leading-tight text-[#2b2110] sm:text-6xl">{{ $recipient }}</h2>
                        <div class="mx-auto h-px w-40 bg-gradient-to-r from-transparent via-[#c9a14a] to-transparent"></div>
                        @if($degree)
                            <p class="font-display text-sm font-semibold text-[#8a6a1f] sm:text-base">{{ $degree }}</p>
                        @endif
                        <p class="mx-auto max-w-md font-serif text-[15px] leading-snug text-[#6b5a3a] sm:text-lg sm:leading-relaxed">{!! $certText !!}</p>
                        @if($honor)
                            <span class="inline-block rounded-full border border-gold bg-gold/20 px-4 py-1.5 font-display text-xs font-bold text-[#8a6a1f]">🏅 {{ $honor }}</span>
                        @endif
                        <div class="flex items-end justify-between gap-2 px-1 pt-2 sm:pt-4">
                            <div class="text-left"><p class="font-hand text-2xl leading-none text-[#2b2110] sm:text-3xl">{{ $sender }}</p><p class="mt-1 border-t border-[#c9b98f] pt-1 text-[9px] uppercase tracking-wider text-[#8a7a58]">Yang bangga padamu</p></div>
                            <div class="seal grid h-12 w-12 shrink-0 place-items-center rounded-full text-xl sm:h-16 sm:w-16 sm:text-2xl">🏅</div>
                            @if($gradDate)
                                <div class="text-right"><p class="font-display text-xs font-semibold">{{ $gradDate }}</p><p class="mt-1 border-t border-[#c9b98f] pt-1 text-[9px] uppercase tracking-wider text-[#8a7a58]">Tanggal</p></div>
                            @endif
                        </div>
                    </div>
                </div>
                <p class="mt-3 font-serif text-sm italic text-white/55 sm:mt-5 sm:text-base">📸 Screenshot sertifikat ini untuk kenang-kenangan</p>
            </div>
        </section>

        {{-- ============ UCAPAN: tangkap bintang jatuh ============ --}}
        @if($wishes)
        <section x-show="slide === 'wishes'" x-cloak class="scene screen pad-mid relative text-center">
            {{-- bintang yang jatuh dari langit --}}
            <div class="pointer-events-none absolute inset-0 z-20 overflow-hidden">
                <template x-for="st in falling" :key="st.id">
                    <button type="button" class="fall-star pointer-events-auto" :style="`left:${st.x}%; animation-duration:${st.dur}s`" @click="catchStar(st.id)" aria-label="Tangkap bintang">✦</button>
                </template>
            </div>

            <div data-fit class="relative w-full max-w-md">
                <p class="eyebrow">Bintang Jatuh Untukmu</p>
                <h2 class="mt-1 font-serif text-3xl font-semibold italic leading-tight text-white/90 sm:text-4xl">Tangkap bintangnya</h2>

                {{-- bintang yang sudah tertangkap: ketuk untuk membaca ulang --}}
                <div class="mt-4 flex items-center justify-center gap-3">
                    <template x-for="(w, n) in wishes" :key="'st' + n">
                        <button type="button" :disabled="n >= caught.length" @click="wishView = n" class="rounded-full transition-all duration-500" :class="n < caught.length ? 'h-7 w-7' : 'h-3 w-3 bg-white/25'" :style="n < caught.length ? `background:hsl(${w.hue} 80% 70%); box-shadow:0 0 22px hsl(${w.hue} 80% 65% / .9)` : ''" :aria-label="n < caught.length ? 'Baca pesan dari ' + w.name : 'Bintang belum tertangkap'"></button>
                    </template>
                </div>
                <p class="mt-3 font-pixel text-[8px] text-gold" x-text="caught.length + ' / ' + wishes.length + ' BINTANG TERTANGKAP'"></p>

                <div class="relative mt-4 min-h-[260px]">
                    <div x-show="wishView === null && caught.length < wishes.length" class="pt-14">
                        <p class="font-serif text-2xl italic text-white/65">Ketuk bintang yang jatuh dari langit.<br>Setiap bintang membawa satu pesan.</p>
                    </div>
                    <div x-show="wishView === null && caught.length >= wishes.length" x-cloak class="pt-14">
                        <p class="gold-text py-1 font-serif text-3xl italic">Semua bintang sudah kamu tangkap 💌</p>
                        <p class="mt-2 text-[11px] text-white/50">Ketuk bintang di atas untuk membaca ulang.</p>
                    </div>
                    <template x-for="w in viewWish" :key="wishView">
                        <div class="rise relative" style="--d:0s">
                            <div class="pointer-events-none absolute -inset-6 -z-10" :style="`background: radial-gradient(ellipse 70% 60% at 50% 45%, hsl(${w.hue} 70% 52% / .3), transparent 72%)`"></div>
                            <p class="select-none font-serif text-[5rem] leading-[.6] text-gold/40" aria-hidden="true">“</p>
                            <p class="font-serif text-2xl font-medium italic leading-snug text-white sm:text-3xl" x-text="w.text"></p>
                            <div class="mt-4 flex items-center justify-center gap-3">
                                <span class="h-px w-8 bg-gold/60"></span>
                                <span class="grid h-10 w-10 place-items-center rounded-full text-base font-bold text-white ring-2 ring-white/30" :style="`background: hsl(${w.hue} 70% 55%)`" x-text="w.initial"></span>
                                <p class="font-hand text-3xl text-gold" x-text="w.name"></p>
                                <span class="h-px w-8 bg-gold/60"></span>
                            </div>
                            <button type="button" @click="closeWish()" class="mt-5 min-h-[46px] rounded-full border border-gold/50 px-7 text-xs font-semibold uppercase tracking-[.2em] text-gold transition hover:bg-gold/10 active:scale-95" x-text="caught.length >= wishes.length ? 'Selesai ✦' : 'Tangkap lagi ✦'"></button>
                        </div>
                    </template>
                </div>
            </div>
        </section>
        @endif

        {{-- ============ LAGU: piringan hitam + pemutar (YouTube / Spotify) ============ --}}
        @if($music['kind'] !== 'none')
        <section x-show="slide === 'song'" x-cloak class="scene screen pad-mid text-center">
            <div data-fit class="w-full max-w-md">
                <p class="eyebrow">Soundtrack Kita</p>
                <h2 class="gold-text mt-1 py-1 font-serif text-4xl font-semibold italic leading-tight sm:text-5xl">Lagu Untukmu</h2>

                <div class="relative mx-auto my-5" style="width:min(44vw,19vh,180px);height:min(44vw,19vh,180px);width:min(44vw,19svh,180px);height:min(44vw,19svh,180px);">
                    <div class="disc h-full w-full" :class="discOn ? '' : 'paused'">
                        <div class="disc-label" @if($labelPhoto !== '') style="background-image:url('{{ $labelPhoto }}')" @endif>@if($labelPhoto === '')🎵@endif</div>
                        <div class="disc-hole"></div>
                    </div>
                    <div class="arm" :class="discOn ? 'on' : ''" aria-hidden="true"></div>
                </div>

                {{-- tombol putar / jeda lagu --}}
                <button type="button" x-show="musicMode !== 'plain'" @click="toggleMusic()" class="shimmer mx-auto mb-4 flex min-h-[52px] w-full max-w-xs items-center justify-center rounded-full bg-gradient-to-r from-acc-500 via-acc-300 to-gold px-8 font-pixel text-[10px] uppercase tracking-wider text-[#14112e] shadow-[0_0_35px_rgb(var(--a500)/.55)] transition active:scale-95" x-text="musicPlaying ? '⏸ JEDA LAGU' : '▶ PUTAR LAGU'"></button>
                <p x-show="musicMsg" x-cloak class="mb-3 font-serif text-base italic leading-snug text-gold" x-text="musicMsg"></p>

                {{-- pemutar Spotify resmi dalam bingkai emas (hanya bila lagunya dari Spotify) --}}
                @if($music['kind'] === 'spotify')
                <div class="spot-frame">
                    <span class="absolute -top-2.5 left-5 text-xs text-gold" aria-hidden="true">✦</span><span class="absolute -bottom-2.5 right-5 text-xs text-gold" aria-hidden="true">✦</span>
                    <div x-ref="spSlot" class="grid place-items-center rounded-[1.25rem] bg-[#121212] text-xs text-white/40" :style="'min-height:' + music.h + 'px'"><span>Memuat pemutar…</span></div>
                </div>
                @endif

                @if($songNote !== '')
                    <p class="mx-auto mt-4 max-w-sm font-serif text-lg italic leading-relaxed text-white/70">{{ $songNote }}</p>
                @endif
                <p class="mt-3 text-[11px] text-white/45">Tekan tombol di atas untuk memutar lagu · <a href="{{ $music['open'] }}" target="_blank" rel="noopener noreferrer" class="underline decoration-gold/50 underline-offset-2 hover:text-gold">{{ $music['kind'] === 'youtube' ? 'Buka di YouTube' : 'Buka di Spotify' }} ↗</a></p>
            </div>
        </section>
        @endif

        {{-- ============ FOTO: teleskop kenangan layar penuh ============ --}}
                {{-- ============ FOTO: tampil utuh, tidak terpotong, tanpa zoom ============ --}}
        @if($photos)
        <section x-show="slide === 'photos'" x-cloak x-transition.opacity.duration.700ms @click="swiped || (photoIdx = (photoIdx + 1) % photos.length)" class="fixed inset-0 z-10 cursor-pointer select-none overflow-hidden bg-[#050816]">
            <template x-for="(ph, n) in photos" :key="n">
                <div x-show="photoIdx === n" x-transition.opacity.duration.900ms class="absolute inset-0 overflow-hidden">
                    {{-- latar: foto yang sama diperbesar & diburamkan, hanya pengisi sisi kosong --}}
                    <img :src="ph.url" alt="" aria-hidden="true" loading="lazy" decoding="async" class="photo-bg absolute inset-0 h-full w-full object-cover">
                    <div class="pointer-events-none absolute inset-0 bg-[#050816]/45"></div>

                    {{-- foto utama: utuh, proporsi asli, tidak di-crop --}}
                    <div class="absolute inset-x-0 top-16 bottom-36 flex items-center justify-center px-5 sm:px-16">
                        <img :src="ph.url" alt="Kenangan" loading="lazy" decoding="async" class="photo-main max-h-full max-w-full rounded-xl object-contain shadow-[0_20px_70px_rgba(0,0,0,.7)] ring-1 ring-gold/40">
                    </div>

                    {{-- keterangan di bawah foto --}}
                    <div class="pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#050816]/90 via-[#050816]/50 to-transparent px-8 pb-28 pt-10 text-center sm:px-16">
                        <p class="eyebrow" x-text="'Teleskop Kenangan · ' + String(n + 1).padStart(2, '0')"></p>
                        <p x-show="ph.caption" class="mx-auto mt-2 max-w-2xl font-hand text-3xl leading-tight text-white drop-shadow-[0_2px_14px_rgba(0,0,0,.8)] sm:text-5xl" x-text="ph.caption"></p>
                    </div>
                </div>
            </template>
            {{-- siku jendela teleskop --}}
            <div class="pointer-events-none absolute inset-5 sm:inset-8" aria-hidden="true">
                <span class="absolute left-0 top-0 h-6 w-6 border-l border-t border-gold/60"></span><span class="absolute right-0 top-0 h-6 w-6 border-r border-t border-gold/60"></span>
                <span class="absolute bottom-0 left-0 h-6 w-6 border-b border-l border-gold/60"></span><span class="absolute bottom-0 right-0 h-6 w-6 border-b border-r border-gold/60"></span>
            </div>
            <div class="pointer-events-none absolute inset-x-0 bottom-24 flex items-center justify-between px-8 text-[11px] font-semibold uppercase tracking-[.3em] text-white/60 sm:px-16">
                <span x-text="String(photoIdx + 1).padStart(2, '0') + ' / ' + String(photos.length).padStart(2, '0')"></span>
                <span>Ketuk atau geser →</span>
            </div>
        </section>
        @endif

        {{-- ============ FINALE: lempar toga ============ --}}
        <section x-show="slide === 'finale'" x-cloak class="scene screen pad-mid text-center">
            <div data-fit class="mx-auto flex w-full max-w-xl flex-col items-center">
                <p class="font-pixel text-[10px] uppercase leading-relaxed tracking-[.25em] text-white glow">Game Completed!</p>
                <h2 class="gold-text mt-2 py-1 font-serif text-4xl font-semibold italic leading-[1.02] sm:text-6xl">{{ $giftTitle }}</h2>
                @if($achievements)
                    <div class="mt-2 flex flex-wrap items-center justify-center gap-2.5">
                        <template x-for="(a, n) in achievements" :key="n"><span class="tw text-lg" :style="`animation-delay:${n * .3}s`" x-text="a.icon"></span></template>
                    </div>
                    <p class="mt-1.5 font-pixel text-[9px] text-gold" x-text="achievements.length + ' PENCAPAIAN · ' + (score || totalScore) + ' G'"></p>
                @endif

                @if($letter !== '')
                <div class="mt-4 w-full text-left">
                    <p class="eyebrow">Pesan dari {{ $sender }}</p>
                    <div class="mt-2 border-l-2 border-gold/60 pl-5">
                        <p class="whitespace-pre-line font-serif text-lg font-medium italic leading-relaxed text-white/95 sm:text-2xl">{{ $letter }}</p>
                        <p class="mt-2 font-hand text-3xl text-gold">— {{ $sender }}</p>
                    </div>
                </div>
                @endif
                @if($finaleMsg)
                    <p class="mt-3 max-w-md whitespace-pre-line font-serif text-base italic leading-relaxed text-white/65 sm:text-lg">{{ $finaleMsg }}</p>
                @endif

                {{-- lempar topi toga --}}
                <div class="relative mt-4 w-full">
                    <template x-for="t in flying" :key="t.id"><span class="toga-fly" :style="`--dx:${t.dx}px; --rot:${t.rot}deg`">🎓</span></template>
                    <button type="button" @click="tossToga($event)" aria-label="Lempar topi toga" class="mx-auto grid h-16 w-16 place-items-center rounded-full border border-gold/60 bg-gold/10 text-3xl shadow-[0_0_30px_rgba(245,184,61,.5)] transition active:scale-75">🎓</button>
                    <p class="mt-2 text-[11px] font-semibold uppercase tracking-[.25em] text-white/55" x-text="togas === 0 ? 'Ketuk untuk melempar topi togamu!' : (togas >= 10 ? 'Wisuda resmi dirayakan! 🎉' : togas + ' toga terlempar')"></p>
                </div>

            </div>
        </section>

        {{-- ============ KAPSUL WAKTU ============ --}}
        <section x-show="slide === 'capsule'" x-cloak class="scene screen pad-edge text-center">
            <div data-fit class="mx-auto w-full max-w-md">
                <p class="eyebrow">Kapsul Waktu</p>
                <h2 class="gold-text mt-1 py-1 font-serif text-4xl font-semibold italic leading-tight sm:text-5xl">Surat untuk dirimu sendiri</h2>
                <p class="mx-auto mt-1 max-w-sm font-serif text-lg italic leading-snug text-white/70">Tulis apa yang ingin kamu ingat hari ini, lalu bukalah <span x-text="years"></span> tahun lagi.</p>

                <div class="mt-3 flex justify-center gap-2">
                    <template x-for="y in [1, 3, 5]" :key="y"><button type="button" @click="years = y" class="rounded-full px-4 py-1.5 text-xs font-semibold transition" :class="years === y ? 'bg-gold text-[#14112e]' : 'border border-white/25 text-white/75'" x-text="y + ' tahun lagi'"></button></template>
                </div>

                <textarea x-model="capsuleText" @input="capsuleMsg = ''" rows="5" maxlength="600" placeholder="Halo aku di masa depan, hari ini aku baru saja lulus dan rasanya…" class="mt-3 w-full resize-none rounded-2xl border border-gold/30 bg-white/5 p-4 text-left font-hand text-2xl leading-snug text-white placeholder-white/30 outline-none focus:border-gold/70"></textarea>
                <p class="mt-1 text-right text-[10px] text-white/40" x-text="capsuleText.length + ' / 600'"></p>

                <div class="mt-2 space-y-2.5">
                    <button type="button" @click="saveCapsule()" :disabled="!capsuleText.trim()" class="shimmer min-h-[50px] w-full rounded-full bg-gradient-to-r from-acc-500 via-acc-300 to-gold px-6 text-sm font-bold text-[#14112e] shadow-[0_0_30px_rgb(var(--a500)/.5)] transition active:scale-95 disabled:cursor-not-allowed disabled:opacity-40">💾 Simpan di Perangkat</button>
                    <a :href="capsuleText.trim() ? capWaLink : null" target="_blank" rel="noopener noreferrer" class="flex min-h-[50px] w-full items-center justify-center rounded-full bg-gradient-to-r from-emerald-500 to-emerald-400 px-6 text-sm font-bold text-[#052e1a] shadow-[0_0_30px_rgba(16,185,129,.45)] transition active:scale-95" :class="capsuleText.trim() ? '' : 'pointer-events-none opacity-40'" x-text="wa ? 'Kirim ke Pengirim via WhatsApp 💬' : 'Bagikan via WhatsApp 💬'"></a>
                </div>
                <p x-show="capsuleMsg" x-cloak class="mt-2 font-serif text-base italic text-gold" x-text="capsuleMsg"></p>

                <div class="mt-3 flex items-center justify-center">
                    <button type="button" @click="restart()" class="text-[11px] font-semibold uppercase tracking-[.2em] text-white/55 transition hover:text-gold">Main Lagi ↺</button>
                </div>
            </div>
        </section>
    </main>

    {{-- zona ketuk tepi layar (tak terlihat): kiri = kembali, kanan = lanjut --}}
    <div x-show="edgeOn" x-cloak class="edge-zone edge-left" @click="swiped || go(-1)" aria-hidden="true"></div>
    <div x-show="edgeOn && !isLast" x-cloak class="edge-zone edge-right" @click="swiped || go(1)" aria-hidden="true"></div>

    {{-- tombol panah samping: kiri = bagian sebelumnya, kanan = bagian berikutnya --}}
    <button type="button" x-show="!loading && i > 0" x-cloak x-transition.opacity data-noswipe @click="go(-1)" class="nav-arrow nav-prev" aria-label="Kembali ke bagian sebelumnya" title="Sebelumnya (←)">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
    </button>
    <button type="button" x-show="!loading && !isLast" x-cloak x-transition.opacity data-noswipe @click="go(1)" class="nav-arrow nav-next" :class="blocked ? 'is-locked' : 'is-ready'" :aria-label="blocked ? 'Selesaikan bagian ini dulu sebelum lanjut' : 'Lanjut ke bagian berikutnya'" :title="blocked ? 'Selesaikan bagian ini dulu' : 'Berikutnya (→)'">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>
    </button>

    {{-- petunjuk sekali saja di perangkat ini --}}
    <div x-show="edgeHint" x-cloak x-transition.opacity.duration.500ms class="pointer-events-none fixed inset-0 z-[45]" aria-hidden="true">
        <div class="hint-side absolute left-3 top-1/2 -translate-y-1/2"><span class="swipe-arrow" style="font-size:52px">‹</span></div>
        <div class="hint-side absolute right-3 top-1/2 -translate-y-1/2"><span class="swipe-arrow right" style="font-size:52px">›</span></div>
        <div class="absolute inset-x-0 bottom-24 flex justify-center px-6"><span class="swipe-chip" x-text="hintText"></span></div>
    </div>

    {{-- pesan singkat bila mencoba lanjut padahal slide masih terkunci --}}
    <div x-show="nudging" x-cloak x-transition.opacity class="pointer-events-none fixed inset-x-0 bottom-24 z-[45] flex justify-center px-6" aria-live="polite">
        <span class="swipe-chip nudge" x-text="blockText"></span>
    </div>
</div>

<script>
/* Kanvas langit berbintang (dekoratif, ringan: fps dibatasi, bintang sedikit, berhenti saat tab tersembunyi) */
(function () {
    const cv = document.getElementById('sky'); if (!cv) return;
    const ctx = cv.getContext('2d');
    const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const LITE = innerWidth < 700 || (navigator.hardwareConcurrency || 8) <= 4;
    const FRAME = LITE ? 1000 / 24 : 1000 / 40;
    let W = 0, H = 0, stars = [], shoots = [], nextShoot = 2500, last = 0, rt = 0;
    window.__skyOn = true;
    function size() {
        const d = Math.min(devicePixelRatio || 1, LITE ? 1 : 1.5);
        W = innerWidth; H = innerHeight;
        cv.width = W * d; cv.height = H * d; ctx.setTransform(d, 0, 0, d, 0, 0);
        const n = Math.min(LITE ? 70 : 160, Math.round(W * H / (LITE ? 9000 : 7000)));
        stars = Array.from({ length: n }, () => ({ x: Math.random() * W, y: Math.random() * H, r: Math.random() * 1.3 + .25, p: Math.random() * 6.28, s: Math.random() * 1.4 + .4, g: Math.random() < .12 }));
        if (still) draw(0, 16);
    }
    function dot(s, t) {
        ctx.globalAlpha = still ? .7 : .3 + .7 * Math.abs(Math.sin(t / 1000 * s.s + s.p));
        if (s.r > 1) { ctx.beginPath(); ctx.arc(s.x, s.y, s.r, 0, 6.283); ctx.fill(); }
        else ctx.fillRect(s.x, s.y, s.r * 2, s.r * 2);
    }
    function draw(t, dt) {
        ctx.clearRect(0, 0, W, H);
        ctx.fillStyle = '#FFFFFF'; for (const s of stars) if (!s.g) dot(s, t);
        ctx.fillStyle = '#F5B83D'; for (const s of stars) if (s.g) dot(s, t);
        if (!still) {
            if (t > nextShoot) { shoots.push({ x: W * (.35 + Math.random() * .65), y: Math.random() * H * .45, l: 0 }); nextShoot = t + 6000 + Math.random() * 6000; }
            shoots = shoots.filter((s) => s.l < 1);
            const k = dt / 16.7;
            for (const s of shoots) {
                s.l += .018 * k; s.x -= 9 * k; s.y += 5 * k;
                const g = ctx.createLinearGradient(s.x, s.y, s.x + 90, s.y - 50);
                g.addColorStop(0, 'rgba(255,255,255,' + Math.max(0, 1 - s.l) + ')'); g.addColorStop(1, 'rgba(255,255,255,0)');
                ctx.globalAlpha = 1; ctx.strokeStyle = g; ctx.lineWidth = 1.6;
                ctx.beginPath(); ctx.moveTo(s.x, s.y); ctx.lineTo(s.x + 90, s.y - 50); ctx.stroke();
            }
        }
        ctx.globalAlpha = 1;
    }
    function frame(t) {
        requestAnimationFrame(frame);
        if (still || document.hidden || !window.__skyOn || t - last < FRAME) return;
        const dt = t - last; last = t; draw(t, Math.min(dt, 100));
    }
    size();
    addEventListener('resize', () => { clearTimeout(rt); rt = setTimeout(() => { if (innerWidth !== W || Math.abs(innerHeight - H) > 120) size(); }, 200); });
    requestAnimationFrame(frame);
})();

function graduation() {
    const G = window.__GIFT__;
    let yt = null; // pemutar YouTube disimpan di luar objek Alpine supaya tidak dibungkus proxy reaktif
    const LITE = innerWidth < 700 || (navigator.hardwareConcurrency || 8) <= 4;
    return {
        slides: G.slides, i: 0, music: G.music, wa: G.wa, achievements: G.achievements, wishes: G.wishes, photos: G.photos,
        unlocked: 0, score: 0, levelUp: false, photoIdx: 0, sel: null,
        // boss fight
        bossHp: 100, bossDown: false, shake: false, hits: [],
        // tangkap bintang jatuh
        falling: [], caught: [], wishView: null, _fall: null, _id: 0,
        // navigasi geser
        nudging: false, swiped: false, _sx: 0, _sy: 0, _sok: false, _tt: 0, edgeHint: false, hintSeen: false,
        // lempar toga & kapsul waktu
        togas: 0, flying: [], capsuleText: '', years: 5, capsuleMsg: '',
        loading: true, pct: 0, target: 0, _fitQ: false,
        // musik (YouTube / Spotify)
        musicMode: 'loading', musicPlaying: false, musicMsg: '', _spApi: null, _spCtl: null, _spWant: false, _spMounting: false, _spTo: null, _mt: null, _musicInit: false,
        toast: { show: false, title: '', icon: '', pts: 0 }, _t: null,

        init() {
            // setiap perubahan tampilan: pastikan isi slide selalu muat dalam satu layar
            ['i', 'unlocked', 'sel', 'wishView', 'caught.length', 'bossDown', 'togas', 'capsuleMsg', 'loading', 'levelUp'].forEach((k) => this.$watch(k, () => { this.fit(); setTimeout(() => this.fit(), 450); }));
            this.$watch('i', () => this.onSlide());
            this.loadCapsule();
            // initMusic() sengaja TIDAK dipanggil di sini: dipanggil setelah loading selesai (lihat boot())
            // agar skrip YouTube/Spotify tidak membebani HP saat halaman pertama dimuat dan slide lagu tidak putih.
            try { this.hintSeen = !!localStorage.getItem('gift-edge-hint'); } catch (e) {}
            let rz; window.addEventListener('resize', () => { clearTimeout(rz); rz = setTimeout(() => this.fit(), 150); });
            window.addEventListener('orientationchange', () => setTimeout(() => this.fit(), 250));
            this.boot();
        },

        // loading screen: tunggu font + foto selesai dimuat (minimal ~2,4 dtk, maksimal ~8 dtk)
        boot() {
            console.info('[gift] slide:', this.slides.join(' > '), '| foto:', this.photos.length, '| lagu:', this.music.kind);
            const t0 = performance.now();
            const tasks = [(document.fonts && document.fonts.ready) ? document.fonts.ready.catch(() => {}) : Promise.resolve()];
            this.photos.forEach((ph) => tasks.push(new Promise((res) => { const im = new Image(); im.onload = im.onerror = res; im.src = ph.url; })));
            let done = 0;
            tasks.forEach((p) => Promise.resolve(p).then(() => { done++; this.target = Math.round(done / tasks.length * 100); }));
            const tick = setInterval(() => {
                const el = performance.now() - t0;
                const goal = el > 8000 ? 100 : Math.min(this.target, el / 2400 * 100);
                if (this.pct < goal) this.pct = Math.min(goal, this.pct + Math.max(.8, (goal - this.pct) * .15));
                if (this.pct >= 100) {
                    clearInterval(tick); this.pct = 100;
                    setTimeout(() => {
                        this.loading = false;
                        // muat pemutar musik saat pengguna masih di intro (setelah layar sudah tergambar)
                        setTimeout(() => this.initMusic(), 800);
                    }, 400);
                }
            }, 40);
        },
        get loadMsg() {
            return this.pct < 30 ? 'Menata langit malam…' : this.pct < 60 ? 'Menyalakan bintang-bintang…' : this.pct < 90 ? 'Merapikan kenangan…' : 'Hampir siap ✦';
        },

        // skala otomatis agar isi slide tidak pernah melebihi layar (tanpa scroll); panggilan beruntun digabung jadi satu
        fit() {
            if (this._fitQ) return; this._fitQ = true;
            this.$nextTick(() => {
                this._fitQ = false;
                this.$root.querySelectorAll('[data-fit]').forEach((box) => {
                    if (box.offsetParent === null) return;
                    box.style.transform = 'none';
                    const sec = box.parentElement, cs = getComputedStyle(sec);
                    const aw = sec.clientWidth - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight);
                    const ah = sec.clientHeight - parseFloat(cs.paddingTop) - parseFloat(cs.paddingBottom);
                    const s = Math.max(.4, Math.min(1, ah / box.offsetHeight, aw / box.offsetWidth));
                    box.style.transform = s < 1 ? `scale(${s})` : '';
                });
            });
        },

        get slide() { return this.slides[this.i]; },
        get discOn() { return this.musicMode === 'plain' || this.musicPlaying; },
        get isLast() { return this.i === this.slides.length - 1; },
        get totalScore() { return this.achievements.reduce((s, a) => s + a.pts, 0); },
        get blocked() {
            return (this.slide === 'achievements' && this.unlocked < this.achievements.length)
                || (this.slide === 'boss' && !this.bossDown)
                || (this.slide === 'wishes' && this.caught.length < this.wishes.length);
        },
        get blockText() {
            return this.slide === 'boss' ? 'Kalahkan Bos Dulu ⚔️' : this.slide === 'wishes' ? 'Tangkap Semua Bintang Dulu ✦' : 'Buka Semua Pencapaian Dulu 🔒';
        },
        // zona ketuk tepi layar aktif, kecuali di slide yang isinya menyentuh tepi (lagu, kapsul, bintang jatuh yang masih berjalan)
        get edgeOn() {
            if (this.loading || this.i === 0) return false;
            if (['song', 'capsule'].includes(this.slide)) return false;
            if (this.slide === 'wishes' && this.caught.length < this.wishes.length) return false;
            return true;
        },
        get hintText() {
            return window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches
                ? 'Tekan ← → di keyboard atau klik panah di samping'
                : 'Ketuk panah di bawah atau geser untuk pindah';
        },
        get viewWish() { return this.wishView !== null && this.wishes[this.wishView] ? [this.wishes[this.wishView]] : []; },
        get openDate() { const d = new Date(); d.setFullYear(d.getFullYear() + this.years); return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }); },
        get capKey() { return 'gift-capsule:' + location.pathname; },
        get capWaLink() {
            return 'https://wa.me/' + (this.wa || '') + '?text=' + encodeURIComponent(`Halo ${G.sender}, ini surat Kapsul Waktuku untuk ${this.years} tahun lagi 💌\n\n"${this.capsuleText.trim()}"\n\n— ${G.recipient} 🎓⏳`);
        },
        get waLink() {
            return 'https://wa.me/' + (this.wa || '') + '?text=' + encodeURIComponent(`Halo ${G.sender}, aku sudah buka kado wisudanya. Makasih banyak ya, aku terharu banget! 🎓💖`);
        },

        // posisi bintang dalam peta langit (persen), zig-zag lembut dari kiri ke kanan
        get stars() {
            const n = this.achievements.length;
            return this.achievements.map((a, k) => ({
                x: n === 1 ? 50 : 10 + 80 * k / (n - 1),
                y: 50 + (k % 2 === 0 ? -1 : 1) * (12 + (k * 11) % 16) * (k === n - 1 ? .3 : 1),
                last: a.last,
            }));
        },
        // garis penghubung rasi (SVG), menyala bila kedua bintangnya sudah terbuka
        get lines() {
            const s = this.stars; let out = '';
            for (let k = 0; k < s.length - 1; k++) {
                const on = k + 2 <= this.unlocked;
                out += `<line x1="${s[k].x}" y1="${s[k].y}" x2="${s[k + 1].x}" y2="${s[k + 1].y}" vector-effect="non-scaling-stroke" stroke="${on ? 'rgba(245,184,61,.9)' : 'rgba(255,255,255,.14)'}" stroke-width="${on ? 1.6 : 1}" ${on ? '' : 'stroke-dasharray="3 6"'} stroke-linecap="round" style="transition: stroke .8s"/>`;
            }
            return out;
        },
        // pencapaian yang sedang ditampilkan (terbaru, atau bintang yang diketuk)
        get focus() {
            const k = this.sel !== null ? this.sel : this.unlocked - 1;
            return k >= 0 && this.achievements[k] ? [{ ...this.achievements[k], k }] : [];
        },
        pick(n) { if (n < this.unlocked) this.sel = n; },

        // ---- navigasi: geser (HP), keyboard & panah samping (PC) ----
        go(dir) {
            if (this.loading) return;
            if (this.slide === 'photos') {
                if (dir > 0 && this.photoIdx < this.photos.length - 1) { this.photoIdx++; return; }
                if (dir < 0 && this.photoIdx > 0) { this.photoIdx--; return; }
            }
            if (dir > 0) {
                if (this.slide === 'intro') { this.start(); return; }
                if (this.blocked) { this.nudge(); return; }
                this.next();
            } else this.prev();
        },
        nudge() { this.nudging = true; clearTimeout(this._nt); this._nt = setTimeout(() => { this.nudging = false; }, 1800); },
        showHint() {
            this.hintSeen = true;
            try { localStorage.setItem('gift-edge-hint', '1'); } catch (e) {}
            this.edgeHint = true; setTimeout(() => { this.edgeHint = false; }, 4200);
        },
        swStart(e) {
            if (e.type === 'touchstart') this._tt = Date.now();
            else if (Date.now() - this._tt < 800) return; // abaikan mouse tiruan setelah sentuhan
            const t = e.touches ? e.touches[0] : e;
            this._sx = t.clientX; this._sy = t.clientY;
            this._sok = !e.target.closest('textarea, input, iframe, [data-noswipe]');
        },
        swEnd(e) {
            if (!this._sok) return;
            if (e.type === 'mouseup' && Date.now() - this._tt < 800) return;
            this._sok = false;
            const t = e.changedTouches ? e.changedTouches[0] : e;
            const dx = t.clientX - this._sx, dy = t.clientY - this._sy;
            if (Math.abs(dx) > 60 && Math.abs(dx) > Math.abs(dy) * 1.4) {
                this.swiped = true; setTimeout(() => { this.swiped = false; }, 80);
                this.go(dx < 0 ? 1 : -1);
            }
        },
        // keyboard: panah kanan/bawah/PageDown = lanjut, panah kiri/atas/PageUp = kembali
        onKey(e) {
            if (e.repeat || e.metaKey || e.ctrlKey || e.altKey) return;
            if (['TEXTAREA', 'INPUT', 'SELECT'].includes(e.target.tagName)) return;
            if (['ArrowRight', 'ArrowDown', 'PageDown'].includes(e.key)) { e.preventDefault(); this.go(1); }
            else if (['ArrowLeft', 'ArrowUp', 'PageUp'].includes(e.key)) { e.preventDefault(); this.go(-1); }
        },

        onSlide() {
            window.__skyOn = this.slide !== 'photos'; // foto layar penuh menutupi langit: hentikan kanvas
            if (this.slide === 'wishes') this.startFall(); else this.stopFall();
            if (this.slide === 'song') this.$nextTick(() => this.mountMusic());
            if (this.i === 1 && !this.hintSeen) this.showHint();
        },

        // ---- musik: YouTube (pemutar tersembunyi) atau Spotify (iFrame API) ----
        initMusic() {
            if (this._musicInit) return; this._musicInit = true; // cegah dobel pemanggilan
            if (this.music.kind === 'youtube') { this.initYT(); return; }
            if (this.music.kind !== 'spotify' || !this.music.uri) { this.musicMode = 'plain'; return; }
            window.onSpotifyIframeApiReady = (api) => { this._spApi = api; if (this._spWant) this.mountMusic(); };
            const sc = document.createElement('script'); sc.src = 'https://open.spotify.com/embed/iframe-api/v1'; sc.async = true;
            sc.onerror = () => this.musicPlain();
            document.body.appendChild(sc);
        },
        initYT() {
            const id = this.music.id;
            const host = document.createElement('div');
            host.style.cssText = 'position:fixed;left:-9999px;top:0;width:240px;height:135px;pointer-events:none';
            host.innerHTML = '<div id="ytp"></div>'; document.body.appendChild(host);
            window.onYouTubeIframeAPIReady = () => {
                yt = new window.YT.Player('ytp', {
                    videoId: id, width: 240, height: 135,
                    playerVars: { playsinline: 1, controls: 0, loop: 1, playlist: id, rel: 0, origin: location.origin },
                    events: {
                        onReady: () => { this.musicMode = 'api'; },
                        onStateChange: (e) => { this.musicPlaying = e.data === 1; if (this.musicPlaying) this.musicMsg = ''; },
                        onError: () => { this.musicMsg = 'Video ini tidak bisa diputar di sini (pemilik melarang embed). Coba link YouTube lain ya.'; }
                    }
                });
            };
            const s = document.createElement('script'); s.src = 'https://www.youtube.com/iframe_api'; s.async = true;
            s.onerror = () => { this.musicMsg = 'Pemutar YouTube gagal dimuat. Cek koneksi internetmu.'; };
            document.body.appendChild(s);
        },
        mountMusic() {
            if (this.music.kind !== 'spotify') return;
            if (this._spCtl || this._spMounting || this.musicMode === 'plain') return;
            const slot = this.$refs.spSlot; if (!slot) return;
            if (!this._spApi) {
                this._spWant = true;
                this.initMusic(); // jaga-jaga bila pengguna sudah di slide lagu sebelum musik sempat diinisialisasi
                clearTimeout(this._spTo); this._spTo = setTimeout(() => { if (!this._spCtl) this.musicPlain(); }, 8000);
                return;
            }
            this._spMounting = true;
            slot.innerHTML = '';
            const el = document.createElement('div'); slot.appendChild(el);
            try {
                this._spApi.createController(el, { uri: this.music.uri, width: '100%', height: this.music.h }, (ctl) => {
                    this._spCtl = ctl; this._spMounting = false; this.musicMode = 'api'; clearTimeout(this._spTo);
                    ctl.addListener('playback_update', (e) => {
                        const d = (e && e.data) || {};
                        this.musicPlaying = d.isPaused === false;
                        if (this.musicPlaying) this.musicMsg = '';
                    });
                });
            } catch (err) { this._spMounting = false; this.musicPlain(); }
        },
        // cadangan bila Spotify iFrame API gagal dimuat: pemutar biasa, tombol sendiri disembunyikan
        musicPlain() {
            if (this._spCtl) return;
            this.musicMode = 'plain'; this._spMounting = false; clearTimeout(this._spTo);
            const slot = this.$refs.spSlot; if (!slot) return;
            slot.innerHTML = '';
            const f = document.createElement('iframe');
            f.title = 'Pemutar Spotify'; f.src = this.music.src; f.height = this.music.h;
            f.allow = 'autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture';
            slot.appendChild(f);
        },
        toggleMusic() {
            if (this.music.kind === 'youtube') {
                if (!yt || !yt.getPlayerState) { this.musicMsg = 'Pemutar sedang dimuat, coba lagi sebentar ya…'; this.initMusic(); return; }
                yt.getPlayerState() === 1 ? yt.pauseVideo() : yt.playVideo();
                return;
            }
            if (!this._spCtl) { this.musicMsg = 'Pemutar sedang dimuat, coba lagi sebentar ya…'; this.mountMusic(); return; }
            try { this._spCtl.togglePlay(); } catch (e) {}
            clearTimeout(this._mt);
            this._mt = setTimeout(() => { if (!this.musicPlaying) this.musicMsg = 'Belum berbunyi? Ketuk ▶ di pemutar Spotify sekali, lalu coba lagi.'; }, 3500);
        },

        // ---- boss fight ----
        hitBoss() {
            if (this.bossDown) return;
            const dmg = 5 + Math.floor(Math.random() * 7);
            this.bossHp = Math.max(0, this.bossHp - dmg);
            const id = ++this._id;
            this.hits.push({ id, dmg, x: 25 + Math.random() * 50, y: 5 + Math.random() * 30 });
            setTimeout(() => { this.hits = this.hits.filter((h) => h.id !== id); }, 900);
            this.shake = true; setTimeout(() => { this.shake = false; }, 180);
            try { if (navigator.vibrate) navigator.vibrate(15); } catch (e) {}
            if (this.bossHp === 0) {
                this.bossDown = true; this.score += 200;
                this.toast = { show: true, title: 'Boss Dikalahkan!', icon: '🏆', pts: 200 };
                clearTimeout(this._t); this._t = setTimeout(() => this.toast.show = false, 2600);
                this.pop(200, 120);
            }
        },

        // ---- tangkap bintang jatuh ----
        startFall() { this.stopFall(); this.spawn(); this._fall = setInterval(() => this.spawn(), 950); },
        stopFall() { clearInterval(this._fall); this._fall = null; this.falling = []; },
        spawn() {
            if (this.slide !== 'wishes' || this.wishView !== null || this.caught.length >= this.wishes.length || this.falling.length >= 4) return;
            const id = ++this._id, dur = 6.5 + Math.random() * 2.5;
            this.falling.push({ id, x: 10 + Math.random() * 80, dur });
            setTimeout(() => { this.falling = this.falling.filter((s) => s.id !== id); }, (dur + .3) * 1000);
        },
        catchStar() {
            if (this.wishView !== null || this.caught.length >= this.wishes.length) return;
            const n = this.caught.length;
            this.caught.push(n); this.wishView = n; this.falling = [];
            this.pop(60, 80);
        },
        closeWish() {
            this.wishView = null;
            if (this.caught.length >= this.wishes.length) { this.stopFall(); this.pop(120, 100); }
        },

        // ---- lempar toga ----
        tossToga(e) {
            this.togas++;
            const id = ++this._id;
            this.flying.push({ id, dx: Math.round(Math.random() * 140 - 70), rot: Math.round(360 + Math.random() * 540) });
            setTimeout(() => { this.flying = this.flying.filter((t) => t.id !== id); }, 1600);
            if (typeof confetti === 'function') {
                const r = e.currentTarget.getBoundingClientRect();
                confetti({ particleCount: Math.round((this.togas % 5 === 0 ? 120 : 30) * (LITE ? .45 : 1)), spread: 70, startVelocity: 38, origin: { x: (r.left + r.width / 2) / window.innerWidth, y: r.top / window.innerHeight }, colors: G.colors, disableForReducedMotion: true });
            }
        },

        // ---- kapsul waktu ----
        saveCapsule() {
            const t = this.capsuleText.trim(); if (!t) return;
            try {
                localStorage.setItem(this.capKey, JSON.stringify({ text: t, years: this.years, at: Date.now() }));
                this.capsuleMsg = 'Tersimpan di perangkat ini ✓ Bukalah lagi mulai ' + this.openDate + '.';
                this.pop(60, 70);
            } catch (e) { this.capsuleMsg = 'Penyimpanan perangkat tidak tersedia. Kirim lewat WhatsApp saja ya.'; }
        },
        loadCapsule() {
            try {
                const d = JSON.parse(localStorage.getItem(this.capKey) || 'null');
                if (d && d.text) { this.capsuleText = d.text; this.years = d.years || 5; this.capsuleMsg = 'Suratmu yang tersimpan sudah dimuat ✓'; }
            } catch (e) {}
        },

        // jumlah konfeti dikurangi di HP / perangkat lemah
        pop(n = 90, spread = 70) { if (typeof confetti === 'function') confetti({ particleCount: Math.round(n * (LITE ? .45 : 1)), spread, origin: { y: .65 }, colors: G.colors, disableForReducedMotion: true }); },
        next() { if (!this.blocked && !this.isLast) { this.i++; if (this.slide === 'certificate') this.pop(160, 100); } },
        prev() { if (this.i > 0) this.i--; },
        start() { this.i = Math.min(1, this.slides.length - 1); this.pop(70, 70); },
        restart() {
            this.i = 0; this.unlocked = 0; this.score = 0; this.levelUp = false; this.photoIdx = 0; this.sel = null;
            this.bossHp = 100; this.bossDown = false; this.hits = [];
            this.caught = []; this.wishView = null; this.falling = []; this.togas = 0; this.flying = [];
        },

        unlockNext() {
            if (this.unlocked >= this.achievements.length) return;
            const a = this.achievements[this.unlocked++];
            this.sel = null;
            this.score += a.pts;
            this.toast = { show: true, title: a.title, icon: a.icon, pts: a.pts };
            clearTimeout(this._t); this._t = setTimeout(() => this.toast.show = false, 2600);
            this.pop(a.last ? 140 : 50, a.last ? 100 : 60);
            if (this.unlocked === this.achievements.length) setTimeout(() => { this.levelUp = true; this.pop(180, 110); }, 700);
        },
    };
}
</script>
</body>
</html>
