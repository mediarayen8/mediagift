@php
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

    $recipient = $txt($p?->recipient_name, 'Sayang');
    $sender    = $txt($p?->sender_name, 'Seseorang yang menyayangimu');
    $giftTitle = $txt($p?->gift_title, 'Happy Birthday!');
    $letter    = $txt($p?->message_content, $demo ? "Selamat ulang tahun, sayang!\nSemoga semua doa baikmu terkabul, dan aku selalu jadi orang yang menemanimu." : '');
    $welcome   = $txt($cf['welcome_text'] ?? '');
    $finaleMsg = $txt($cf['finale_message'] ?? '');
    $cardTitle = $txt($cf['card_title'] ?? '', 'Selamat Ulang Tahun');
    $age       = (int) ($cf['age'] ?? 0);
    $candles   = $age >= 1 && $age <= 9 ? $age : 5;
    $wa        = preg_replace('/\D+/', '', (string) ($cfg['whatsapp_number'] ?? ''));

    // ---------- Foto polaroid ----------
    $captions = array_values($json($cf['photo_captions'] ?? []));
    $photos = [];
    foreach (array_values($json($p?->media_gallery)) as $i => $path) {
        if (! is_string($path) || $path === '') continue;
        $photos[] = ['url' => preg_match('~^https?://~i', $path) ? $path : Storage::disk('public')->url($path), 'caption' => $txt($captions[$i] ?? '')];
    }

    // Demo: foto contoh (gambar SVG bawaan, tanpa file eksternal) supaya halaman Kenangan ikut tampil
    if ($demo && ! $photos) {
        foreach ([['#E4678A', '#F2B8A2', '🎂', 'Hari yang kita tunggu-tunggu'], ['#8B5CF6', '#E4678A', '💖', 'Selalu bahagia bersamamu'], ['#D98E75', '#EF4444', '🎈', 'Tertawa tanpa alasan'], ['#0EA5E9', '#8B5CF6', '✨', 'Kenangan yang tak terlupa']] as [$c1, $c2, $em, $cap]) {
            $svg = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 400 400'><defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'><stop offset='0' stop-color='$c1'/><stop offset='1' stop-color='$c2'/></linearGradient></defs><rect width='400' height='400' fill='url(#g)'/><text x='200' y='235' font-size='150' text-anchor='middle'>$em</text></svg>";
            $photos[] = ['url' => 'data:image/svg+xml;utf8,' . rawurlencode($svg), 'caption' => $cap];
        }
    }

    // ---------- Gacha: voucher biasa + hadiah utama ----------
    $vouchers = [];
    foreach ($pairs($cf['vouchers'] ?? ($demo ? ['Traktir Makan Malam 🍜 | Pilih restoran favoritmu!', 'Voucher Pelukan 🤗 | Berlaku kapan saja, tanpa batas.', 'Nonton Bareng 🎬 | Satu tiket film pilihanmu.', 'Es Krim Gratis 🍦 | Rasa apa pun yang kamu mau.'] : [])) as [$a, $b]) {
        $vouchers[] = ['title' => $a, 'desc' => $b !== '' ? $b : 'Hadiah spesial untukmu!'];
    }
    $grandTitle = $txt($cf['grand_prize_title'] ?? '', $demo ? 'Liburan Berdua ✈️' : '');
    $grand = $grandTitle !== '' ? ['title' => $grandTitle, 'desc' => $txt($cf['grand_prize_desc'] ?? '', 'Hadiah utama, khusus untukmu!')] : null;
    $pulls = (int) ($cf['gacha_pulls'] ?? 3);
    if (! in_array($pulls, [3, 4, 5], true)) $pulls = 3;

    // ---------- Tema & musik ----------
    $hex = ltrim($txt($cf['theme_color'] ?? ''), '#');
    if (! preg_match('/^[0-9a-f]{6}$/i', $hex)) $hex = '8B7CF6';
    [$r, $g, $b] = array_map('hexdec', str_split($hex, 2));
    $mix  = fn ($c, $to, $t) => (int) round($c * (1 - $t) + $to * $t);
    if ((0.299 * $r + 0.587 * $g + 0.114 * $b) > 180) [$r, $g, $b] = [$mix($r, 0, .35), $mix($g, 0, .35), $mix($b, 0, .35)];
    $tone = fn ($to, $t) => $mix($r, $to, $t) . ' ' . $mix($g, $to, $t) . ' ' . $mix($b, $to, $t);
    $vars = ['b50' => $tone(255, .93), 'b100' => $tone(255, .85), 'b200' => $tone(255, .7), 'b500' => "$r $g $b", 'b600' => $tone(0, .12), 'b700' => $tone(0, .28)];
    $accent = sprintf('#%02X%02X%02X', $r, $g, $b);

    $music = ['kind' => 'none', 'src' => ''];
    $song  = $txt($cf['song_url'] ?? '') ?: $txt($cfg['sections']['music']['song_url'] ?? '');
    if (preg_match('~^https?://~i', $song)) {
        if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/))([A-Za-z0-9_-]{11})~', $song, $m)) {
            $music = ['kind' => 'youtube', 'src' => 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?autoplay=1&loop=1&playlist=' . $m[1]];
        } elseif (preg_match('~\.(mp3|ogg|wav|m4a|aac)(\?.*)?$~i', $song)) {
            $music = ['kind' => 'audio', 'src' => $song];
        } else {
            $music = ['kind' => 'link', 'src' => $song];
        }
    }

    $slides = array_values(array_filter([
        'intro', ($music['kind'] !== 'none' || $demo) ? 'song' : null, $photos ? 'polaroid' : null, $letter !== '' ? 'card' : null, 'candles',
        ($vouchers || $grand) ? 'gacha' : null, 'finale',
    ]));
    $payload = [
        'slug' => $gw->slug ?? 'demo', 'slides' => $slides, 'photos' => $photos, 'vouchers' => $vouchers, 'grand' => $grand,
        'demo' => $demo, 'pulls' => $pulls, 'candles' => $candles, 'music' => $music, 'wa' => $wa, 'sender' => $sender, 'recipient' => $recipient,
        'letter' => $letter, 'colors' => [$accent, '#FFFFFF', '#F2B8A2'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#070b16">
    <title>{{ $giftTitle }} untuk {{ $recipient }} 🎂</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@600&family=Fraunces:ital,opsz,wght@0,9..144,500;0,9..144,700;1,9..144,400;1,9..144,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>:root { @foreach($vars as $k => $v) --{{ $k }}: {{ $v }}; @endforeach }</style>
    <script>
        const c = (n) => `rgb(var(--${n}) / <alpha-value>)`;
        tailwind.config = { theme: { extend: {
            fontFamily: { sans: ['"Plus Jakarta Sans"', 'sans-serif'], display: ['Fraunces', 'serif'], hand: ['Caveat', 'cursive'] },
            colors: { amber: { 50: '#FFF3EE', 100: '#FFE9DF', 200: '#FAD0BE', 300: '#F2B8A2', 400: '#E8A38A', 500: '#D98E75', 600: '#C0735A', 800: '#7A3F2E' },
                ink: '#2D2640', muted: '#6F6884', canvas: '#FFF8FA', gold: '#F2B8A2',
                blush: { 50: c('b50'), 100: c('b100'), 200: c('b200'), 500: c('b500'), 600: c('b600'), 700: c('b700') },
                lilac: { 50: '#F9F5FF', 100: '#F0E6FF', 200: '#DDC9FA' } },
            boxShadow: { romantic: '0 20px 40px -15px rgb(var(--b600) / .45)' },
        } } };
    </script>
    <style>
        html, body { height: 100%; overflow: hidden; overscroll-behavior: none; touch-action: manipulation; }
        body { background: #070b16; }
        @keyframes spinSlow { to { transform: rotate(360deg); } }
        @keyframes flicker { 0%,100% { transform: scale(1) rotate(-2deg); } 50% { transform: scale(1.12, .92) rotate(2deg); } }
        @keyframes shake { 0%,100% { transform: translateX(0); } 20% { transform: translateX(-6px) rotate(-2deg); } 40% { transform: translateX(6px) rotate(2deg); } 60% { transform: translateX(-4px); } 80% { transform: translateX(4px); } }
        @keyframes drop { 0% { transform: translateY(-90px); opacity: 0; } 60% { transform: translateY(6px); opacity: 1; } 100% { transform: translateY(0); } }
        @keyframes popIn { from { transform: scale(.7); opacity: 0; } to { transform: scale(1); opacity: 1; } }
        @keyframes floatUp { 0% { transform: translateY(0) scale(.8); opacity: 0; } 50% { opacity: .5; } 100% { transform: translateY(-110vh) scale(1.2); opacity: 0; } }
        @keyframes blobMove { to { transform: translate(40px, -60px) scale(1.25); } }
        @keyframes rise { from { opacity: 0; transform: translateY(26px); filter: blur(6px); } to { opacity: 1; transform: none; filter: none; } }
        @keyframes smokeUp { from { opacity: .8; transform: translate(-50%, 0) scale(.6); } to { opacity: 0; transform: translate(-50%, -46px) scale(1.7); } }
        @keyframes jig { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-5px); } }
        @keyframes knobSpin { to { transform: rotate(360deg); } }
        @keyframes blink { 50% { opacity: .25; } }
        @keyframes sheen { to { transform: translateX(100%); } }
        @keyframes eq { 0%,100% { height: 20%; } 50% { height: 100%; } }
        @keyframes breathe { 0%,100% { transform: scale(1); opacity: .7; } 50% { transform: scale(1.12); opacity: 1; } }
        @keyframes countPop { 0% { transform: scale(.4); opacity: 0; filter: blur(12px); } 35% { transform: scale(1.08); opacity: 1; filter: none; } 100% { transform: scale(1); opacity: 1; } }
        @keyframes ringOut { from { transform: scale(.6); opacity: .8; } to { transform: scale(1.9); opacity: 0; } }

        .vinyl { animation: spinSlow 8s linear infinite; } .paused { animation-play-state: paused; }
        .flame { animation: flicker .5s ease-in-out infinite; transform-origin: bottom; }
        .shake { animation: shake .45s ease-in-out infinite; } .dropin { animation: drop .6s ease-out both; } .pop { animation: popIn .5s cubic-bezier(.175,.885,.32,1.275) both; }
        .heart { position: absolute; bottom: -20px; animation: floatUp 9s linear infinite; pointer-events: none; }
        .blob { position: absolute; border-radius: 50%; filter: blur(70px); opacity: .4; background: rgb(var(--b500)); animation: blobMove 14s ease-in-out infinite alternate; }
        .aurora { position: absolute; inset: -30%; background: conic-gradient(from 0deg at 50% 50%, rgb(var(--b500) / .28), transparent 25%, #F2B8A226 50%, transparent 75%, rgb(var(--b500) / .28)); filter: blur(70px); animation: spinSlow 48s linear infinite; }
        .smoke { position: absolute; left: 50%; top: -4px; animation: smokeUp 1.4s ease-out forwards; pointer-events: none; }
        .jig { animation: jig .18s linear infinite; }
        .spin { animation: knobSpin 1.1s ease-in-out; }
        .bulb { animation: blink 1s steps(1) infinite; }
        .caret::after { content: '▍'; margin-left: 1px; color: rgb(var(--b500)); animation: blink 1s steps(1) infinite; }
        .shimmer { position: relative; overflow: hidden; }
        .shimmer::after { content: ''; position: absolute; inset: 0; background: linear-gradient(110deg, transparent 30%, rgb(255 255 255 / .55) 50%, transparent 70%); transform: translateX(-100%); animation: sheen 2.6s infinite; }
        .rays { background: conic-gradient(#F2B8A266 0 8%, transparent 8% 17%, #F2B8A266 17% 25%, transparent 25% 33%, #F2B8A266 33% 42%, transparent 42% 50%, #F2B8A266 50% 58%, transparent 58% 67%, #F2B8A266 67% 75%, transparent 75% 83%, #F2B8A266 83% 92%, transparent 92%); animation: spinSlow 8s linear infinite; -webkit-mask-image: radial-gradient(circle, #000 35%, transparent 70%); mask-image: radial-gradient(circle, #000 35%, transparent 70%); }
        .stars::before { content: ''; position: absolute; inset: 0; pointer-events: none; background-image: radial-gradient(1.5px 1.5px at 20px 30px, #fff, transparent), radial-gradient(1.5px 1.5px at 90px 70px, #fffa, transparent), radial-gradient(2px 2px at 160px 20px, #fff, transparent), radial-gradient(1.5px 1.5px at 240px 100px, #fff9, transparent); background-size: 300px 140px; }
        [x-cloak] { display: none !important; }

        /* ---- tampilan gold foil luxe ---- */
        .stage-bg { background: radial-gradient(100% 60% at 50% -10%, rgb(var(--b700) / .85), transparent 62%), radial-gradient(70% 50% at 0% 100%, #1d2a5577, transparent), linear-gradient(180deg, #0d1626, #070b16); }
        .grain { position: absolute; inset: 0; pointer-events: none; opacity: .09; mix-blend-mode: overlay; background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='160' height='160'><filter id='n'><feTurbulence type='fractalNoise' baseFrequency='.9' numOctaves='2' stitchTiles='stitch'/></filter><rect width='100%' height='100%' filter='url(%23n)'/></svg>"); }
        .vignette { position: absolute; inset: 0; pointer-events: none; background: radial-gradient(ellipse at center, transparent 55%, rgb(0 0 0 / .55)); }
        .spot { position: absolute; width: 70vmax; height: 70vmax; border-radius: 50%; background: radial-gradient(circle, rgb(var(--b500) / .24), transparent 65%); transition: transform 1.4s cubic-bezier(.2,.8,.2,1); pointer-events: none; }
        .frame { position: absolute; inset: 10px; border: 1px solid rgb(242 184 162 / .32); border-radius: 1.25rem; pointer-events: none; z-index: 20; }
        .frame::before { content: ''; position: absolute; inset: 5px; border: 1px solid rgb(242 184 162 / .12); border-radius: 1rem; }
        .frame i { position: absolute; width: 16px; height: 16px; border: 2px solid #F2B8A2; }
        .frame .tl { top: -1px; left: -1px; border-right: 0; border-bottom: 0; border-top-left-radius: 1.25rem; }
        .frame .tr { top: -1px; right: -1px; border-left: 0; border-bottom: 0; border-top-right-radius: 1.25rem; }
        .frame .bl { bottom: -1px; left: -1px; border-right: 0; border-top: 0; border-bottom-left-radius: 1.25rem; }
        .frame .br { bottom: -1px; right: -1px; border-left: 0; border-top: 0; border-bottom-right-radius: 1.25rem; }
        .scene { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: .5rem 1.25rem; gap: clamp(.6rem, 2.2dvh, 1.2rem); overflow: hidden; }
        .scene > * { animation: rise .85s cubic-bezier(.2,.8,.2,1) both; }
        .scene > *:nth-child(2) { animation-delay: .12s; } .scene > *:nth-child(3) { animation-delay: .24s; } .scene > *:nth-child(4) { animation-delay: .36s; }
        .scene > *:nth-child(5) { animation-delay: .48s; } .scene > *:nth-child(6) { animation-delay: .6s; } .scene > *:nth-child(7) { animation-delay: .72s; }
        .eyebrow { font-size: 10px; font-weight: 700; letter-spacing: .34em; text-transform: uppercase; color: rgb(242 184 162 / .9); }
        .orn { display: flex; align-items: center; gap: .6rem; justify-content: center; color: #F2B8A2; font-size: 10px; }
        .orn::before, .orn::after { content: ''; height: 1px; width: 2.5rem; background: linear-gradient(90deg, transparent, #F2B8A2); }
        .orn::after { transform: scaleX(-1); }
        .headline { font-family: Fraunces, serif; font-style: italic; font-weight: 600; line-height: 1.02; letter-spacing: -.02em; }
        .gold { background: linear-gradient(100deg, #fff0e8, #F2B8A2 38%, #fff0e8 58%, #c07860); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .glass { background: rgb(255 255 255 / .07); border: 1px solid rgb(242 184 162 / .22); backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px); }
        .btn { min-height: 50px; border-radius: 999px; padding: 0 1.75rem; font-size: .8rem; font-weight: 800; letter-spacing: .05em; color: #3a1a10; background: linear-gradient(100deg, #ffe3d6, #F2B8A2 50%, #d98e75); box-shadow: 0 14px 30px -10px rgb(242 184 162 / .6), inset 0 1px 0 rgb(255 255 255 / .6); transition: transform .25s; }
        .btn:hover { transform: translateY(-2px) scale(1.02); } .btn:active { transform: scale(.97); }
        .noscroll { scrollbar-width: none; } .noscroll::-webkit-scrollbar { display: none; }
        .eqbar { width: 4px; border-radius: 2px; background: #F2B8A2; animation: eq 1s ease-in-out infinite; }
        .eqoff .eqbar { animation-play-state: paused; height: 20% !important; }
        .countnum { animation: countPop .8s cubic-bezier(.2,.8,.2,1) both; }
        .ringout { position: absolute; inset: 0; border-radius: 9999px; border: 1px solid #F2B8A2; animation: ringOut .85s ease-out infinite; }
        @media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation: none !important; transition: none !important; } }
    </style>
</head>
<body class="font-sans text-white antialiased">

<script>window.__GIFT__ = @json($payload);</script>

<div x-data="birthday()" class="stage-bg fixed inset-0 overflow-hidden">

    {{-- latar sinematik --}}
    <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
        <span class="aurora"></span>
        <span class="spot -left-1/4 -top-1/4" :style="`transform: translate(${(i % 3) * 22}%, ${(i % 2) * 28}%)`"></span>
        <span class="blob" style="width:260px;height:260px;left:-80px;top:8%"></span>
        <span class="blob" style="width:300px;height:300px;right:-100px;top:55%;animation-delay:-5s;background:#F2B8A2;opacity:.18"></span>
        @foreach([['🎈', 6, 0], ['💖', 26, 2], ['✨', 48, 4], ['🎀', 70, 1], ['🎈', 90, 3]] as [$h, $left, $delay])
            <span class="heart text-2xl" style="left: {{ $left }}%; animation-delay: {{ $delay }}s;">{{ $h }}</span>
        @endforeach
        <div class="grain"></div><div class="vignette"></div>
    </div>
    <div class="frame" aria-hidden="true"><i class="tl"></i><i class="tr"></i><i class="bl"></i><i class="br"></i></div>

    {{-- HITUNG MUNDUR SINEMATIK --}}
    <div x-show="counting" x-cloak x-transition.opacity.duration.500ms @click="skipCountdown()" class="stage-bg fixed inset-0 z-40 flex cursor-pointer flex-col items-center justify-center gap-5 text-center">
        <div class="grain"></div>
        <p class="eyebrow">Kejutan dimulai dalam</p>
        <div class="relative grid h-52 w-52 place-items-center">
            <span class="ringout"></span><span class="ringout" style="animation-delay:.4s"></span>
            <div class="absolute inset-3 rounded-full border border-gold/40"></div>
            <template x-for="k in [count]" :key="k"><div class="countnum headline gold text-[7.5rem] leading-none" x-text="count > 0 ? count : '🎉'"></div></template>
        </div>
        <p class="headline text-xl text-white/80">untuk {{ $recipient }}</p>
        <p class="text-[10px] tracking-widest text-white/40">KETUK UNTUK MELEWATI</p>
    </div>

    {{-- LOADING SCREEN --}}
    <div x-show="loading" x-transition.opacity.duration.700ms class="stage-bg fixed inset-0 z-50 flex flex-col items-center justify-center gap-6 px-8 text-center">
        <div class="grain"></div>
        <div class="relative grid h-32 w-32 place-items-center">
            <div class="rays absolute -inset-8 opacity-70"></div>
            <div class="absolute inset-0 rounded-full border border-gold/40" style="animation: breathe 2.2s ease-in-out infinite"></div>
            <div class="vinyl relative grid h-24 w-24 place-items-center rounded-full bg-gradient-to-tr from-black to-purple-950 ring-2 ring-gold/40">
                <div class="grid h-10 w-10 place-items-center rounded-full bg-gradient-to-tr from-amber-300 to-gold text-lg">🎁</div>
            </div>
        </div>
        <div class="space-y-2">
            <p class="eyebrow">Sebuah kejutan menunggu</p>
            <h1 class="headline gold text-3xl">{{ $giftTitle }}</h1>
            <p class="text-xs text-white/60">Menyiapkan kado untuk {{ $recipient }}…</p>
        </div>
        <div class="w-48 space-y-2">
            <div class="h-1 overflow-hidden rounded-full bg-white/15"><div class="h-full rounded-full bg-gradient-to-r from-amber-200 to-gold transition-all duration-200" :style="`width:${progress}%`"></div></div>
            <p class="text-[10px] font-bold tracking-[.3em] text-white/50" x-text="Math.round(progress) + '%'"></p>
        </div>
    </div>

    <div class="relative z-10 mx-auto flex h-full w-full max-w-lg flex-col px-6" style="padding-top: max(1.5rem, env(safe-area-inset-top)); padding-bottom: max(1.5rem, env(safe-area-inset-bottom));">

        <header class="relative z-20 flex shrink-0 items-center justify-between gap-3">
            <div class="min-w-0 flex-1">
                <p class="eyebrow truncate" x-text="roman + ' — ' + chapter"></p>
                <div class="mt-1.5 flex gap-1" role="progressbar" :aria-valuenow="i + 1" :aria-valuemax="slides.length">
                    <template x-for="n in slides.length" :key="n"><div class="h-[3px] flex-1 rounded-full transition-all duration-700" :class="i >= n - 1 ? 'bg-gradient-to-r from-amber-200 to-gold' : 'bg-white/15'"></div></template>
                </div>
            </div>
            <template x-if="music.kind === 'audio' || music.kind === 'youtube'">
                <button @click="toggleMusic()" type="button" class="glass flex shrink-0 items-center gap-1.5 rounded-full px-3.5 py-1.5 text-[11px] font-semibold active:scale-95">
                    <span class="inline-block h-2 w-2 rounded-full" :class="playing ? 'animate-ping bg-gold' : 'bg-white/40'"></span><span x-text="playing ? 'Musik ON' : 'Putar 🎵'"></span>
                </button>
            </template>
            <template x-if="music.kind === 'link'"><a :href="music.src" target="_blank" rel="noopener noreferrer" class="glass shrink-0 rounded-full px-3.5 py-1.5 text-[11px] font-semibold">Buka lagu ↗</a></template>
        </header>
        <audio x-ref="audio" loop :src="music.kind === 'audio' ? music.src : null"></audio>
        <template x-if="ytOn"><iframe title="Musik latar" class="fixed -left-[9999px] h-px w-px" allow="autoplay" :src="music.src"></iframe></template>

        <main class="relative min-h-0 flex-1">

            {{-- INTRO --}}
            <section x-show="slide === 'intro'" x-transition.opacity.duration.600ms class="scene">
                <div class="orn">✦ &nbsp;SEBUAH KEJUTAN UNTUK&nbsp; ✦</div>
                <div class="relative grid h-32 w-32 place-items-center">
                    <div class="rays absolute -inset-10 opacity-60"></div>
                    <div class="absolute inset-0 rounded-full border border-gold/50" style="animation: breathe 3s ease-in-out infinite"></div>
                    <div class="absolute inset-3 rounded-full border border-gold/25"></div>
                    <div class="glass grid h-20 w-20 place-items-center rounded-full text-4xl">🎂</div>
                </div>
                <h1 class="headline gold text-[clamp(2.6rem,13vw,4.2rem)]">Hai,<br>{{ $recipient }}!</h1>
                <span class="glass rounded-full px-4 py-1.5 text-[11px] font-bold tracking-wide">🎂 {{ $giftTitle }}@if($age) · ke-{{ $age }}@endif</span>
                @if($welcome)<p class="max-w-xs whitespace-pre-line text-xs leading-relaxed text-white/70">{{ $welcome }}</p>
                @else<p class="max-w-xs text-xs leading-relaxed text-white/70">Ada kejutan ulang tahun yang disiapkan khusus oleh <strong class="text-gold">{{ $sender }}</strong>. Siap?</p>@endif
                <button @click="start()" class="btn shimmer mt-1">Buka Kado Sekarang 🎁</button>
            </section>

            {{-- LAGU --}}
            @if(in_array('song', $slides, true))
            <section x-show="slide === 'song'" x-transition.opacity.duration.600ms style="display:none" class="scene">
                <div class="orn">✦ &nbsp;LAGU UNTUKMU&nbsp; ✦</div>
                <div class="relative">
                    <div class="absolute -inset-6 rounded-full bg-gold/20 blur-2xl" :class="playing ? 'opacity-100' : 'opacity-30'"></div>
                    <div class="vinyl relative grid h-[min(15rem,34dvh)] w-[min(15rem,34dvh)] place-items-center rounded-full ring-4 ring-gold/25 shadow-2xl" :class="playing ? '' : 'paused'" style="background: repeating-radial-gradient(circle, #080d1a 0 2px, #16223a 2px 4px)">
                        <div class="absolute inset-0 rounded-full" style="background: conic-gradient(from 20deg, transparent 0 20%, rgb(255 255 255 / .12) 25%, transparent 30% 70%, rgb(255 255 255 / .12) 75%, transparent 80%)"></div>
                        <div class="grid h-1/3 w-1/3 place-items-center rounded-full bg-gradient-to-tr from-amber-200 to-gold text-2xl ring-4 ring-black/30">🎵</div>
                    </div>
                    <div class="absolute -right-4 -top-3 h-[55%] w-1.5 origin-top rounded bg-gradient-to-b from-amber-100 to-gold/40 transition-transform duration-700" :style="playing ? 'transform: rotate(24deg)' : 'transform: rotate(-6deg)'"></div>
                </div>
                <h2 class="headline text-[clamp(1.6rem,7vw,2.2rem)]">Putar lagunya,<br><span class="gold">rasakan momennya.</span></h2>
                <div class="flex h-6 items-end gap-1" :class="playing ? '' : 'eqoff'" aria-hidden="true">
                    <template x-for="n in 7" :key="n"><span class="eqbar" :style="`height:${30 + (n * 37) % 70}%; animation-delay:${n * 0.12}s`"></span></template>
                </div>
                <template x-if="music.kind === 'audio' || music.kind === 'youtube'">
                    <button @click="toggleMusic()" type="button" class="btn shimmer" x-text="playing ? '⏸ Jeda Lagu' : '▶ Putar Lagu'"></button>
                </template>
                <template x-if="music.kind === 'link'">
                    <a :href="music.src" target="_blank" rel="noopener noreferrer" class="btn inline-flex items-center">Buka Lagu ↗</a>
                </template>
                <p x-show="music.kind === 'none'" class="max-w-xs text-xs text-white/60">@if($demo)Pratinjau: di sini lagu pilihan customer akan diputar (link YouTube atau file audio).@else Belum ada lagu yang dipilih. Lanjutkan saja ke momen berikutnya.@endif</p>
            </section>
            @endif

            {{-- POLAROID --}}
            @if($photos)
            <section x-show="slide === 'polaroid'" x-transition.opacity.duration.600ms style="display:none" class="scene">
                <div><div class="orn">✦ &nbsp;ALBUM KENANGAN&nbsp; ✦</div><h2 class="headline mt-1.5 text-3xl">Kita, dalam <span class="gold">bingkai</span> 📸</h2></div>
                <div class="relative h-[min(25rem,50dvh)] w-[min(17rem,68vw)]">
                    <div class="absolute inset-0 rotate-[6deg] bg-white/10 ring-1 ring-gold/30"></div>
                    <div class="absolute inset-0 -rotate-[4deg] bg-white/15 ring-1 ring-gold/30"></div>
                    <template x-for="(ph, n) in photos" :key="n">
                        <figure x-show="photoIdx === n" x-transition.opacity @click="photoIdx = (photoIdx + 1) % photos.length" class="absolute inset-0 flex cursor-pointer flex-col bg-white p-3 pb-3 text-ink shadow-2xl" :style="`transform: rotate(${n % 2 ? 2.5 : -2.5}deg)`">
                            <span class="absolute -top-3 left-1/2 h-5 w-16 -translate-x-1/2 rotate-2 bg-amber-200/80"></span>
                            <img :src="ph.url" alt="Kenangan" loading="lazy" class="min-h-0 w-full flex-1 bg-blush-50 object-cover">
                            <figcaption class="mt-2 shrink-0 text-center font-hand text-xl leading-tight" x-text="ph.caption || ' '"></figcaption>
                        </figure>
                    </template>
                </div>
                <div class="flex items-center gap-3">
                    <button type="button" @click="photoIdx = (photoIdx - 1 + photos.length) % photos.length" class="glass grid h-8 w-8 place-items-center rounded-full text-sm" aria-label="Sebelumnya">←</button>
                    <div class="flex items-center gap-1.5"><template x-for="(ph, n) in photos" :key="n"><span class="h-1.5 rounded-full transition-all" :class="photoIdx === n ? 'w-5 bg-gold' : 'w-1.5 bg-white/25'"></span></template></div>
                    <button type="button" @click="photoIdx = (photoIdx + 1) % photos.length" class="glass grid h-8 w-8 place-items-center rounded-full text-sm" aria-label="Berikutnya">→</button>
                </div>
                <p class="text-[11px] text-white/50">Ketuk foto untuk melihat yang berikutnya</p>
            </section>
            @endif

            {{-- KARTU UCAPAN: amplop + efek mengetik --}}
            @if($letter !== '')
            <section x-show="slide === 'card'" x-transition.opacity.duration.600ms style="display:none" class="scene">
                <div x-show="!cardOpen" @click="openCard()" class="flex cursor-pointer flex-col items-center gap-4">
                    <div class="orn">✦ &nbsp;SEBUAH SURAT&nbsp; ✦</div>
                    <div class="relative grid h-44 w-64 place-items-center rounded-2xl bg-gradient-to-br from-amber-100 to-gold shadow-2xl ring-1 ring-white/40" style="animation: breathe 3s ease-in-out infinite">
                        <div class="absolute inset-x-0 top-0 h-1/2 origin-top rounded-t-2xl bg-gradient-to-b from-white/50 to-transparent" style="clip-path: polygon(0 0, 100% 0, 50% 100%)"></div>
                        <div class="relative grid h-14 w-14 place-items-center rounded-full bg-blush-700 text-2xl shadow-lg ring-2 ring-white/50">💌</div>
                    </div>
                    <h2 class="headline text-2xl">Ada surat <span class="gold">untukmu</span></h2>
                    <p class="text-xs text-white/60">Ketuk untuk membuka amplopnya</p>
                </div>
                <div x-show="cardOpen" x-cloak class="pop w-full max-w-sm space-y-3">
                    <div class="text-center"><div class="orn">✦ &nbsp;UNTUKMU&nbsp; ✦</div><h2 class="headline gold mt-1.5 text-[clamp(1.4rem,6vw,1.9rem)]">{{ $cardTitle }}, {{ $recipient }}!</h2></div>
                    <div @click="skipTyping()" class="noscroll max-h-[44dvh] overflow-y-auto rounded-sm bg-[#fffaf3] p-5 text-left text-sm font-medium text-ink shadow-2xl ring-1 ring-gold/40" style="background-image: repeating-linear-gradient(transparent 0 27px, rgb(var(--b200) / .35) 27px 28px); line-height: 28px">
                        <div class="relative">
                            <p class="invisible whitespace-pre-line" aria-hidden="true">{{ $letter }}</p>
                            <p class="absolute inset-0 whitespace-pre-line" :class="typing ? 'caret' : ''" x-text="typed"></p>
                        </div>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <button x-show="typing" type="button" @click="skipTyping()" class="glass rounded-full px-3 py-1 text-[10px] font-bold">Lewati ⏭</button>
                        <span x-show="!typing"></span>
                        <p x-show="!typing" class="pop text-right font-hand text-3xl text-gold">— {{ $sender }}</p>
                    </div>
                </div>
            </section>
            @endif

            {{-- TIUP LILIN --}}
            <section x-show="slide === 'candles'" x-transition.opacity.duration.600ms style="display:none" class="scene stars">
                <div x-show="!blown" class="pointer-events-none absolute inset-x-0 top-1/4 h-1/2 bg-[radial-gradient(circle_at_50%_50%,rgba(251,191,36,.22),transparent_65%)]"></div>
                <div class="relative">
                    <div class="orn" x-text="blown ? '✦ HARAPANMU TERKIRIM ✦' : '✦ MAKE A WISH ✦'"></div>
                    <h2 class="headline mt-1.5 text-[clamp(1.5rem,6.5vw,2.1rem)]" x-text="blown ? 'Semoga Semua Harapanmu Terkabul! 🌟' : 'Pejamkan mata, lalu tiup lilinnya'"></h2>
                    <p class="mx-auto mt-1 max-w-xs text-xs text-white/65" x-text="blown ? 'Lilinnya sudah padam. Yuk lanjut ke permainan hadiah!' : 'Tiup ke arah mikrofon, atau ketuk tiap lilin untuk memadamkannya.'"></p>
                </div>
                <div class="relative w-[min(15rem,36dvh)]">
                    <div class="absolute left-[23.4%] top-0 z-10 flex h-[37.9%] w-[53.1%] items-end justify-evenly">
                        <template x-for="(on, n) in flames" :key="n">
                            <button type="button" @click="snuff(n)" class="relative flex flex-col items-center" :aria-label="'Padamkan lilin ' + (n + 1)">
                                <span class="flame mb-0.5 block h-5 w-3 rounded-[50%_50%_50%_50%/65%_65%_35%_35%] bg-gradient-to-t from-[#ff8a2b] via-[#ffc857] to-[#fff4c9] shadow-[0_0_16px_6px_rgba(251,191,36,.65)] transition-opacity duration-500" :class="on ? 'opacity-100' : 'opacity-0'"></span>
                                <span x-show="!on" class="smoke">💨</span>
                                <span class="block h-11 w-2 rounded-t-sm" style="background: repeating-linear-gradient(45deg, #fff 0 4px, rgb(var(--b200)) 4px 8px)"></span>
                            </button>
                        </template>
                    </div>
                    <svg viewBox="0 0 256 232" class="relative block w-full drop-shadow-xl" aria-hidden="true">
                        <defs>
                            <linearGradient id="tb" x1="0" y1="0" x2="0" y2="1"><stop offset="0" style="stop-color: rgb(var(--b500))"/><stop offset="1" style="stop-color: rgb(var(--b700))"/></linearGradient>
                            <linearGradient id="tm" x1="0" y1="0" x2="0" y2="1"><stop offset="0" style="stop-color: rgb(var(--b200))"/><stop offset="1" style="stop-color: rgb(var(--b500))"/></linearGradient>
                        </defs>
                        <ellipse cx="128" cy="220" rx="124" ry="9" fill="#000" opacity=".2"/><ellipse cx="128" cy="214" rx="124" ry="11" fill="#fff"/>
                        <rect x="16" y="150" width="224" height="62" rx="12" fill="url(#tb)"/><path fill="#fff" d="M16 150H240V156a14.00 14.00 0 0 1-28.00 0a14.00 14.00 0 0 1-28.00 0a14.00 14.00 0 0 1-28.00 0a14.00 14.00 0 0 1-28.00 0a14.00 14.00 0 0 1-28.00 0a14.00 14.00 0 0 1-28.00 0a14.00 14.00 0 0 1-28.00 0a14.00 14.00 0 0 1-28.00 0Z"/>
                        <text x="128" y="188" text-anchor="middle" font-size="25" fill="#fff" style="font-family: Caveat, cursive; font-weight: 600">Happy Birthday</text><circle cx="28" cy="203" r="3.2" fill="#fff" opacity=".9"/><circle cx="48" cy="203" r="3.2" fill="#fff" opacity=".9"/><circle cx="68" cy="203" r="3.2" fill="#fff" opacity=".9"/><circle cx="88" cy="203" r="3.2" fill="#fff" opacity=".9"/><circle cx="108" cy="203" r="3.2" fill="#fff" opacity=".9"/><circle cx="128" cy="203" r="3.2" fill="#fff" opacity=".9"/><circle cx="148" cy="203" r="3.2" fill="#fff" opacity=".9"/><circle cx="168" cy="203" r="3.2" fill="#fff" opacity=".9"/><circle cx="188" cy="203" r="3.2" fill="#fff" opacity=".9"/><circle cx="208" cy="203" r="3.2" fill="#fff" opacity=".9"/><circle cx="228" cy="203" r="3.2" fill="#fff" opacity=".9"/>
                        <rect x="36" y="112" width="184" height="42" rx="10" fill="url(#tm)"/><path fill="#fff" d="M36 112H220V118a13.14 13.14 0 0 1-26.29 0a13.14 13.14 0 0 1-26.29 0a13.14 13.14 0 0 1-26.29 0a13.14 13.14 0 0 1-26.29 0a13.14 13.14 0 0 1-26.29 0a13.14 13.14 0 0 1-26.29 0a13.14 13.14 0 0 1-26.29 0Z"/><rect x="60" y="126" width="7" height="2.4" rx="1.2" transform="rotate(30 60 126)" fill="#F2B8A2"/><rect x="92" y="138" width="7" height="2.4" rx="1.2" transform="rotate(-40 92 138)" fill="#fff"/><rect x="120" y="128" width="7" height="2.4" rx="1.2" transform="rotate(70 120 128)" fill="#7DD3FC"/><rect x="150" y="140" width="7" height="2.4" rx="1.2" transform="rotate(10 150 140)" fill="#F2B8A2"/><rect x="180" y="126" width="7" height="2.4" rx="1.2" transform="rotate(-30 180 126)" fill="#fff"/><rect x="204" y="138" width="7" height="2.4" rx="1.2" transform="rotate(50 204 138)" fill="#A7F3D0"/><rect x="76" y="142" width="7" height="2.4" rx="1.2" transform="rotate(-10 76 142)" fill="#fff"/><rect x="168" y="132" width="7" height="2.4" rx="1.2" transform="rotate(80 168 132)" fill="#FFE3D6"/>
                        <rect x="60" y="88" width="136" height="30" rx="9" fill="#FFE8C2"/><path fill="#fff" d="M60 88H196V94a13.60 13.60 0 0 1-27.20 0a13.60 13.60 0 0 1-27.20 0a13.60 13.60 0 0 1-27.20 0a13.60 13.60 0 0 1-27.20 0a13.60 13.60 0 0 1-27.20 0Z"/><ellipse cx="128" cy="88" rx="68" ry="6" fill="#fff"/>
                        <circle cx="44" cy="108" r="8" fill="#E11D48"/><circle cx="41" cy="105" r="2.5" fill="#fff" opacity=".6"/><ellipse cx="46" cy="99" rx="5" ry="2.4" fill="#22C55E"/>
                        <circle cx="212" cy="108" r="8" fill="#E11D48"/><circle cx="209" cy="105" r="2.5" fill="#fff" opacity=".6"/><ellipse cx="214" cy="99" rx="5" ry="2.4" fill="#22C55E"/>
                    </svg>
                </div>
                <div x-show="!blown" class="flex flex-col items-center gap-2">
                    <button x-show="!micOn" @click="enableMic()" type="button" class="glass min-h-[44px] rounded-full px-5 text-xs font-bold">🎤 Aktifkan Mikrofon untuk Meniup</button>
                    <p x-show="micOn" class="text-xs font-semibold text-amber-200">🎤 Mikrofon aktif, tiup sekarang!</p>
                    <p x-show="micError" class="text-[11px] text-white/60" x-text="micError"></p>
                </div>
            </section>

            {{-- GACHA + SCRATCH CARD --}}
            @if($vouchers || $grand)
            <section x-show="slide === 'gacha'" x-transition.opacity.duration.600ms style="display:none" class="scene">
                <div>
                    <span class="glass rounded-full px-3.5 py-1 text-[11px] font-bold text-amber-200">🎰 Gacha Hadiah · sisa <span x-text="outcomes.length - used"></span> tarikan</span>
                    <h2 class="headline mt-2 text-[clamp(1.6rem,7vw,2.1rem)]">Putar Mesin <span class="gold">Gacha!</span></h2>
                    @if($grand)<p class="mt-0.5 text-xs text-white/65">Ada <strong class="text-gold">hadiah utama</strong> yang tersembunyi di salah satu kapsul 👀</p>@endif
                </div>

                {{-- mesin --}}
                <div x-show="phase !== 'revealed'" @click="tapMachine()" @keydown.enter.prevent="tapMachine()" @keydown.space.prevent="tapMachine()" :role="canPull ? 'button' : null" :tabindex="canPull ? 0 : null" aria-label="Putar mesin gacha" class="relative w-[min(13rem,32dvh)] select-none" :class="[phase === 'shaking' ? 'shake' : '', canPull ? 'cursor-pointer transition-transform active:scale-[.98]' : '']">
                    <svg viewBox="0 0 240 300" class="block w-full drop-shadow-xl" aria-hidden="true">
                        <defs>
                            <linearGradient id="bodyG" x1="0" y1="0" x2="0" y2="1"><stop offset="0" style="stop-color: rgb(var(--b500))"/><stop offset="1" style="stop-color: rgb(var(--b700))"/></linearGradient>
                            <linearGradient id="goldG" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#FFE3D6"/><stop offset="1" stop-color="#D98E75"/></linearGradient>
                            <radialGradient id="glass" cx=".35" cy=".3" r=".8"><stop offset="0" stop-color="#fff" stop-opacity=".8"/><stop offset="1" stop-color="#BAE6FD" stop-opacity=".25"/></radialGradient>
                            <g id="cap"><circle r="15" fill="currentColor"/><path d="M-15 0a15 15 0 0 0 30 0Z" fill="#fff" opacity=".88"/><circle cx="-5" cy="-6" r="4.5" fill="#fff" opacity=".55"/></g>
                        </defs>
                        <rect x="30" y="284" width="180" height="10" rx="5" fill="#2D2640"/>
                        <circle cx="120" cy="100" r="84" fill="url(#glass)"/>
                        <g :class="phase === 'shaking' ? 'jig' : ''"><use href="#cap" x="78" y="128" style="color: #F472B6"/><use href="#cap" x="104" y="134" style="color: #FBBF24"/><use href="#cap" x="130" y="136" style="color: #38BDF8"/><use href="#cap" x="156" y="130" style="color: #34D399"/><use href="#cap" x="92" y="108" style="color: #A78BFA"/><use href="#cap" x="118" y="112" style="color: #FB7185"/><use href="#cap" x="144" y="110" style="color: #FB923C"/><use href="#cap" x="168" y="112" style="color: #38BDF8"/><use href="#cap" x="100" y="86" style="color: #34D399"/><use href="#cap" x="126" y="88" style="color: #F472B6"/><use href="#cap" x="152" y="86" style="color: #FBBF24"/><use href="#cap" x="114" y="64" style="color: #A78BFA"/><use href="#cap" x="138" y="64" style="color: #FB923C"/></g>
                        <circle cx="120" cy="100" r="84" fill="none" stroke="#fff" stroke-width="4" opacity=".75"/>
                        <path d="M62 62a68 68 0 0 1 40-30" stroke="#fff" stroke-width="6" stroke-linecap="round" fill="none" opacity=".75"/>
                        <rect x="94" y="8" width="52" height="14" rx="7" fill="url(#goldG)"/>
                        <rect x="24" y="150" width="192" height="134" rx="22" fill="url(#bodyG)"/>
                        <rect x="70" y="158" width="100" height="18" rx="9" fill="#fff" opacity=".92"/>
                        <text x="120" y="171" text-anchor="middle" font-size="9" font-weight="800" style="fill: rgb(var(--b700)); letter-spacing: .12em">BIRTHDAY GACHA</text><circle class="bulb" cx="42" cy="167" r="4" fill="#FFE3D6" style="animation-delay: 0s"/><circle class="bulb" cx="54" cy="167" r="4" fill="#FFE3D6" style="animation-delay: 0.5s"/><circle class="bulb" cx="186" cy="167" r="4" fill="#FFE3D6" style="animation-delay: 0.25s"/><circle class="bulb" cx="198" cy="167" r="4" fill="#FFE3D6" style="animation-delay: 0.75s"/>
                        <rect x="44" y="184" width="152" height="58" rx="14" fill="#fff" opacity=".16"/>
                        <rect x="60" y="200" width="34" height="9" rx="4.5" fill="#2D2640"/><text x="77" y="224" text-anchor="middle" font-size="8" font-weight="700" fill="#fff" opacity=".85">KOIN</text>
                        <circle cx="150" cy="213" r="22" fill="url(#goldG)" stroke="#fff" stroke-width="3"/>
                        <g :class="phase === 'shaking' ? 'spin' : ''" style="transform-origin: 150px 213px"><rect x="132" y="208" width="36" height="10" rx="5" fill="#2D2640"/><circle cx="150" cy="213" r="6" fill="#fff"/></g>
                        <rect x="80" y="250" width="80" height="30" rx="12" fill="#1f1836"/><rect x="86" y="256" width="68" height="18" rx="8" fill="#000" opacity=".35"/>
                    </svg>
                    <div class="absolute inset-x-0 top-[79%] flex justify-center">
                        <button x-show="phase === 'dropped'" x-cloak @click.stop="openCapsule()" type="button" class="dropin block h-14 w-14 rounded-full shadow-lg ring-2 ring-white" style="background: linear-gradient(to bottom, rgb(var(--b500)) 50%, #fff 50%)" aria-label="Buka kapsul"></button>
                    </div>
                </div>
                <p x-show="canPull" class="animate-pulse text-xs font-semibold text-amber-200">👆 Ketuk mesinnya untuk memutar!</p>
                <p x-show="phase === 'dropped'" class="text-xs font-semibold text-amber-200">Ketuk kapsul untuk membukanya!</p>
                <button x-show="phase === 'idle' && used < outcomes.length" @click="pull()" type="button" class="btn shimmer">Putar Gacha 🎰</button>

                {{-- hasil: kartu gosok --}}
                <div x-show="phase === 'revealed'" x-cloak class="pop w-full max-w-xs space-y-3">
                    <div class="relative overflow-hidden rounded-3xl">
                        <div class="relative isolate space-y-2 overflow-hidden rounded-3xl p-6 ring-2" :class="result.grand ? 'bg-gradient-to-br from-amber-200/25 to-yellow-100/10 ring-gold' : 'glass ring-gold/30'">
                            <div x-show="result.grand" class="rays pointer-events-none absolute -inset-10 -z-10"></div>
                            <span class="inline-block rounded-full bg-white px-3 py-1 text-[10px] font-bold uppercase tracking-widest" :class="result.grand ? 'text-amber-600' : 'text-blush-600'" x-text="result.grand ? '👑 Hadiah Utama!' : 'Voucher Didapat ✨'"></span>
                            <h3 class="headline text-2xl" x-text="result.title"></h3>
                            <p class="text-xs font-medium text-white/70" x-text="result.desc"></p>
                        </div>
                        <canvas x-ref="scratch" x-show="!scratched" x-transition.opacity.duration.500ms class="absolute inset-0 h-full w-full cursor-pointer rounded-3xl" style="touch-action: none"
                            @pointerdown="scratchDown($event)" @pointermove="scratchMove($event)" @pointerup="scratchUp()" @pointercancel="scratchUp()" @pointerleave="scratchUp()"></canvas>
                    </div>
                    <p x-show="!scratched" class="text-xs font-semibold text-amber-200">🪙 Gosok kartunya dengan jari atau kursor!</p>
                    <button x-show="!scratched" type="button" @click="revealScratch()" class="text-[11px] font-semibold text-white/50 underline underline-offset-2">Buka langsung</button>
                    <button x-show="scratched && used < outcomes.length" @click="phase = 'idle'; scratched = false" type="button" class="glass min-h-[44px] w-full rounded-full text-xs font-bold">Tarik Lagi 🎰</button>
                </div>

                <div x-show="visibleWon.length" x-cloak class="flex max-h-[14dvh] flex-wrap justify-center gap-1.5 overflow-hidden border-t border-gold/20 pt-2">
                    <template x-for="(w, n) in visibleWon" :key="n"><span class="rounded-full px-2.5 py-1 text-[11px] font-bold ring-1" :class="w.grand ? 'bg-amber-300/20 text-amber-200 ring-amber-300/40' : 'bg-white/10 text-white/90 ring-white/20'" x-text="w.title"></span></template>
                </div>
            </section>
            @endif

            {{-- FINALE --}}
            <section x-show="slide === 'finale'" x-transition.opacity.duration.600ms style="display:none" class="scene">
                <div class="relative grid h-20 w-20 place-items-center"><div class="rays absolute -inset-8 opacity-60"></div><div class="relative text-6xl" x-text="won.length ? '🏆' : '💖'"></div></div>
                <div class="space-y-1.5">
                    <div class="orn">✦ &nbsp;EPILOG&nbsp; ✦</div>
                    <h2 class="headline gold text-[clamp(1.7rem,7.5vw,2.4rem)]" x-text="won.length ? 'Voucher Kamu Siap Ditukar!' : 'Selamat Ulang Tahun, ' + recipient + '!'"></h2>
                    @if($finaleMsg)<p class="mx-auto max-w-xs whitespace-pre-line text-xs leading-relaxed text-white/70">{{ $finaleMsg }}</p>@endif
                    <p x-show="won.length" class="mx-auto max-w-xs text-xs font-semibold text-gold">Ketuk tombol hijau untuk mengirim semua vouchermu ke WhatsApp {{ $sender }}.</p>
                </div>
                <ul x-show="won.length" class="noscroll max-h-[32dvh] w-full max-w-sm space-y-2 overflow-y-auto text-left">
                    <template x-for="(w, n) in won" :key="n">
                        <li class="flex items-center gap-3 rounded-2xl border border-dashed p-3" :class="w.grand ? 'border-gold/70 bg-amber-300/10' : 'border-gold/30 bg-white/5'">
                            <div class="min-w-0 flex-1"><p class="truncate text-sm font-bold" x-text="(w.grand ? '👑 ' : '') + w.title"></p><p class="truncate text-[11px] text-white/60" x-text="w.desc"></p></div>
                            <a :href="waLink([w])" target="_blank" rel="noopener noreferrer" class="shrink-0 rounded-full bg-emerald-500 px-3 py-2 text-[11px] font-bold text-white">Tukar 💬</a>
                        </li>
                    </template>
                </ul>
                <div class="flex w-full max-w-sm flex-col items-center gap-2.5">
                    <a :href="waLink(won)" target="_blank" rel="noopener noreferrer" class="shimmer flex min-h-[52px] w-full items-center justify-center rounded-full bg-gradient-to-r from-emerald-600 to-emerald-500 px-6 text-sm font-bold text-white shadow-lg shadow-emerald-500/30 hover:scale-[1.02]" x-text="won.length ? 'Kirim Voucher ke WhatsApp 💬' : 'Balas Lewat WhatsApp 💬'"></a>
                    <p x-show="!wa && won.length" class="text-[11px] text-white/60">Pilih kontak {{ $sender }} di WhatsApp, pesan berisi vouchermu sudah terisi otomatis.</p>
                    <button @click="restart()" class="glass min-h-[42px] w-full rounded-full text-xs font-bold hover:bg-white/15">Putar Ulang Kado ↺</button>
                </div>
            </section>
        </main>

        <footer x-show="i > 0 && !isLast" class="relative z-20 flex shrink-0 items-center justify-between gap-3 pt-3">
            <button @click="prev()" type="button" class="glass min-h-[46px] rounded-full px-5 text-xs font-bold active:scale-95">← Kembali</button>
            <button @click="next()" type="button" :disabled="blocked" :class="blocked ? 'cursor-not-allowed bg-white/10 text-white/50' : 'btn'" class="flex min-h-[46px] flex-1 items-center justify-center rounded-full px-6 text-xs font-bold transition" x-text="blockedText"></button>
        </footer>
    </div>
</div>

<script>
function birthday() {
    const G = window.__GIFT__, KEY = 'gacha:' + G.slug;
    const LABELS = { intro: 'Prolog', song: 'Lagu Kita', polaroid: 'Kenangan', card: 'Surat', candles: 'Harapan', gacha: 'Kejutan', finale: 'Epilog' };
    const ROMAN = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII'];
    return {
        slides: G.slides, i: 0, music: G.music, wa: G.wa, recipient: G.recipient,
        loading: true, progress: 0, counting: false, count: 3, _cd: null,
        playing: false, ytOn: false, wasPlaying: false,
        photos: G.photos, photoIdx: 0, cardOpen: false, typed: '', typing: false, _tt: null,
        flames: Array(G.candles).fill(true), blown: false, micOn: false, micError: '', _mic: null,
        outcomes: [], used: 0, won: [], phase: 'idle', result: { title: '', desc: '', grand: false },
        scratched: false, _down: false, _moves: 0,

        get slide() { return this.slides[this.i]; },
        get chapter() { return LABELS[this.slide] || ''; },
        get roman() { return ROMAN[this.i] || String(this.i + 1); },
        get isLast() { return this.i === this.slides.length - 1; },
        get visibleWon() { return (this.phase === 'revealed' && !this.scratched) ? this.won.slice(0, -1) : this.won; },
        get blocked() {
            return (this.slide === 'candles' && !this.blown)
                || (this.slide === 'gacha' && (this.used < this.outcomes.length || (this.phase === 'revealed' && !this.scratched)));
        },
        get blockedText() {
            if (this.slide === 'candles' && !this.blown) return 'Tiup Lilinnya Dulu 🕯️';
            if (this.slide === 'gacha' && this.phase === 'revealed' && !this.scratched) return 'Gosok Kartunya Dulu 🪙';
            if (this.slide === 'gacha' && this.used < this.outcomes.length) return 'Habiskan Tarikan Gacha Dulu 🎰';
            return 'Lanjut →';
        },

        get canPull() { return this.phase === 'idle' && this.used < this.outcomes.length; },
        tapMachine() { if (this.canPull) this.pull(); },
        init() {
            this.buildOutcomes();
            // loading screen -> hitung mundur sinematik -> intro
            const fontsReady = (document.fonts && document.fonts.ready) ? document.fonts.ready.catch(() => {}) : Promise.resolve();
            const t = setInterval(() => { this.progress = Math.min(96, this.progress + 3 + Math.random() * 5); }, 120);
            Promise.all([fontsReady, new Promise(r => setTimeout(r, 2400))]).then(() => {
                clearInterval(t); this.progress = 100;
                setTimeout(() => { this.loading = false; this.startCountdown(); }, 450);
            });
        },
        pop(n = 90, spread = 70) { if (typeof confetti === 'function') confetti({ particleCount: n, spread, origin: { y: .65 }, colors: G.colors }); },
        next() { if (!this.blocked && !this.isLast) this.i++; },
        prev() { if (this.i > 0) this.i--; },
        start() { this.i = Math.min(1, this.slides.length - 1); this.playMusic(); this.pop(60, 60); },
        restart() { this.i = 0; this.cardOpen = false; clearInterval(this._tt); this.typed = ''; this.typing = false; this.photoIdx = 0; this.flames = Array(G.candles).fill(true); this.blown = false; this.phase = 'idle'; this.scratched = false;
            if (G.demo) { this.used = 0; this.won = []; this.buildOutcomes(); } // demo: gacha bisa dicoba lagi
        },

        // ---------- Hitung mundur ----------
        startCountdown() {
            this.counting = true; this.count = 3;
            this._cd = setInterval(() => { this.count--; if (this.count < 0) this.skipCountdown(); }, 850);
        },
        skipCountdown() { clearInterval(this._cd); this.counting = false; },

        // ---------- Surat: efek mengetik ----------
        openCard() { this.cardOpen = true; this.typeLetter(); },
        typeLetter() {
            const chars = Array.from(G.letter || ''), step = Math.max(1, Math.ceil(chars.length / 150));
            clearInterval(this._tt); this.typed = ''; this.typing = true; let n = 0;
            this._tt = setInterval(() => { n += step; this.typed = chars.slice(0, n).join(''); if (n >= chars.length) this.skipTyping(); }, 30);
        },
        skipTyping() { clearInterval(this._tt); this.typed = G.letter || ''; this.typing = false; },

        // ---------- Musik ----------
        playMusic() {
            if (this.music.kind === 'audio') this.$refs.audio.play().then(() => this.playing = true).catch(() => {});
            else if (this.music.kind === 'youtube') { this.ytOn = true; this.playing = true; }
        },
        pauseMusic() { this.$refs.audio.pause(); this.ytOn = false; this.playing = false; },
        toggleMusic() { this.playing ? this.pauseMusic() : this.playMusic(); },

        // ---------- Tiup lilin (mikrofon atau ketuk) ----------
        snuff(n) {
            if (this.blown || !this.flames[n]) return;
            this.flames[n] = false;
            if (!this.flames.some(Boolean)) this.finishBlow();
        },
        finishBlow() {
            this.blown = true; this.stopMic(); this.pop(140, 90);
            if (this.wasPlaying) this.playMusic();
        },
        async enableMic() {
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                const ctx = new (window.AudioContext || window.webkitAudioContext)(), an = ctx.createAnalyser();
                an.fftSize = 512; ctx.createMediaStreamSource(stream).connect(an);
                this._mic = { stream, ctx }; this.micOn = true; this.micError = '';
                this.wasPlaying = this.playing; if (this.playing) this.pauseMusic(); // agar musik tidak ikut "tertiup"
                const data = new Uint8Array(an.fftSize); let last = 0;
                const loop = () => {
                    if (!this.micOn || this.blown) return;
                    an.getByteTimeDomainData(data);
                    let sum = 0; for (const v of data) { const x = (v - 128) / 128; sum += x * x; }
                    if (Math.sqrt(sum / data.length) > 0.22 && Date.now() - last > 250) {
                        last = Date.now();
                        const n = this.flames.findIndex(Boolean); if (n >= 0) this.snuff(n);
                    }
                    requestAnimationFrame(loop);
                };
                loop();
            } catch (e) { this.micError = 'Mikrofon tidak tersedia. Ketuk lilinnya satu per satu ya!'; }
        },
        stopMic() { this.micOn = false; this._mic?.stream.getTracks().forEach(t => t.stop()); this._mic?.ctx.close().catch(() => {}); this._mic = null; },

        // ---------- Gacha (hasil disimpan agar tidak bisa diulang dengan refresh) ----------
        buildOutcomes() {
            if (!G.demo) try { const s = JSON.parse(localStorage.getItem(KEY)); if (s && s.o && s.o.length) { this.outcomes = s.o; this.used = s.u; this.won = s.o.slice(0, s.u); return; } } catch (e) {}
            const outs = [...G.vouchers].sort(() => Math.random() - .5).slice(0, Math.max(0, G.pulls - (G.grand ? 1 : 0))).map(v => ({ ...v, grand: false }));
            if (G.grand) outs.splice(outs.length - Math.floor(Math.random() * 2), 0, { ...G.grand, grand: true }); // hadiah utama di tarikan terakhir atau kedua terakhir
            this.outcomes = outs;
        },
        save() { if (G.demo) return; try { localStorage.setItem(KEY, JSON.stringify({ o: this.outcomes, u: this.used })); } catch (e) {} },
        pull() { if (this.used >= this.outcomes.length) return; this.phase = 'shaking'; setTimeout(() => this.phase = 'dropped', 1100); },
        openCapsule() {
            this.result = this.outcomes[this.used]; this.won.push(this.result); this.used++; this.save();
            this.scratched = false; this.phase = 'revealed';
            this.$nextTick(() => requestAnimationFrame(() => this.initScratch()));
        },

        // ---------- Kartu gosok ----------
        initScratch() {
            const cv = this.$refs.scratch; if (!cv) return;
            const dpr = Math.min(2, window.devicePixelRatio || 1), box = cv.getBoundingClientRect();
            cv.width = Math.max(1, Math.round(box.width * dpr)); cv.height = Math.max(1, Math.round(box.height * dpr));
            const ctx = cv.getContext('2d'), w = cv.width, h = cv.height;
            ctx.globalCompositeOperation = 'source-over';
            const g = ctx.createLinearGradient(0, 0, w, h);
            g.addColorStop(0, '#ffe1d3'); g.addColorStop(.35, '#e3a48b'); g.addColorStop(.6, '#fff0e8'); g.addColorStop(1, '#b8745c');
            ctx.fillStyle = g; ctx.fillRect(0, 0, w, h);
            ctx.fillStyle = 'rgba(255,255,255,.35)';
            for (let k = 0; k < 70; k++) { ctx.beginPath(); ctx.arc(Math.random() * w, Math.random() * h, (Math.random() * 1.8 + .4) * dpr, 0, 7); ctx.fill(); }
            ctx.fillStyle = 'rgba(80,36,24,.75)'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.font = `800 ${15 * dpr}px "Plus Jakarta Sans", sans-serif`; ctx.fillText('✦ GOSOK DI SINI ✦', w / 2, h / 2);
            this._moves = 0; this._down = false;
        },
        scratchDown(e) { this._down = true; try { e.target.setPointerCapture(e.pointerId); } catch (x) {} this.scratchAt(e); },
        scratchMove(e) { if (this._down) this.scratchAt(e); },
        scratchUp() { if (this._down) { this._down = false; this.checkScratch(); } },
        scratchAt(e) {
            const cv = this.$refs.scratch; if (!cv || this.scratched) return;
            const r = cv.getBoundingClientRect(), sx = cv.width / r.width, ctx = cv.getContext('2d');
            ctx.globalCompositeOperation = 'destination-out';
            ctx.beginPath(); ctx.arc((e.clientX - r.left) * sx, (e.clientY - r.top) * (cv.height / r.height), 24 * sx, 0, 7); ctx.fill();
            if (++this._moves % 8 === 0) this.checkScratch();
        },
        checkScratch() {
            const cv = this.$refs.scratch; if (!cv || this.scratched) return;
            const d = cv.getContext('2d').getImageData(0, 0, cv.width, cv.height).data, w = cv.width, step = 14;
            let clear = 0, total = 0;
            for (let y = 0; y < cv.height; y += step) for (let x = 0; x < w; x += step) { total++; if (d[(y * w + x) * 4 + 3] < 40) clear++; }
            if (total && clear / total > 0.5) this.revealScratch();
        },
        revealScratch() {
            if (this.scratched) return;
            this.scratched = true; this._down = false;
            this.pop(this.result.grand ? 220 : 90, this.result.grand ? 110 : 70);
        },

        waLink(list) {
            const names = list.map((w, n) => (n + 1) + '. ' + (w.grand ? '👑 ' : '') + w.title + (w.desc ? ' — ' + w.desc : '')).join('\n');
            const msg = list.length
                ? `Halo ${G.sender}, aku ${G.recipient}. Aku sudah selesai buka kado ulang tahunnya, dan ini voucher yang aku dapat:\n${names}\nBoleh diatur kapan aku bisa menukarnya? 💖`
                : `Halo ${G.sender}, aku ${G.recipient}. Aku sudah buka kado ulang tahunnya. Makasih banyak ya! 💖`;
            return 'https://wa.me/' + (this.wa || '') + '?text=' + encodeURIComponent(msg); // tanpa nomor: pilih kontak sendiri di WhatsApp
        },
    };
}
</script>
</body>
</html>