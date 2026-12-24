{{--
    TEMPLATE PENERIMA: Birthday Surprise (slug: birthday-surprise)  —  REDESIGN "Cinematic Editorial"
    Lokasi: resources/views/templates/birthday-surprise/index.blade.php
    (dimuat sebagai view "templates.birthday-surprise.index")

    Alur: Pembuka + musik, Kotak hadiah, Kuis (1-3 soal, 2-3 pilihan), Galeri kenangan (dilewati bila tidak ada foto),
          Surat, Game Puzzle Foto, Tiup lilin, lalu Grand Finale (ucapan ulang tahun + hadiah voucher).
    Musik dinyalakan di layar pembuka (ketukan pertama) dan terus berputar sampai akhir.

    Variabel (opsional, semuanya boleh tidak ada):
      $personalization  WebsitePersonalization, atau
      $website          GeneratedWebsite dengan relasi personalization
    Jika tidak ada data kado sama sekali (halaman demo), dipakai data contoh.

    Isi dinamis dari form_schema (custom_fields): age, welcome_text, quiz1_* .. quiz3_*,
    photo_captions, finale_message, voucher_title, voucher_value, voucher_note, voucher_code,
    voucher_valid_until, game_level, theme_color, song_url (link lagu Spotify; kosong = lagu YouTube default),
    unlock_at (opsional, kado terkunci sampai waktu itu), unlock_timezone (WIB/WITA/WIT, default WIB)
    + data umum: sender_name, recipient_name, gift_title, message_content, media_gallery, whatsapp_number.

    Kuis: quizN_wrong boleh berisi lebih dari satu jawaban salah, dipisah tanda "|" (maks. 2 jawaban salah).

    CATATAN REVISI:
      - Blok PHP di atas dan logika data tidak diubah (selain urusan lagu). Tidak memakai CSS grid (semua layout memakai flexbox).
      - HALAMAN TERKUNCI SATU LAYAR: semua tahap muat satu layar dan tidak bisa digulir, KECUALI tahap Galeri kenangan.
        Teks panjang (kalimat pembuka, pesan penutup, surat, catatan voucher) digulir di dalam kotaknya sendiri.
        Finale dipecah jadi dua layar: ucapan, lalu hadiah voucher.
      - LAGU: bila song_url berisi link Spotify, dipakai Spotify. Bila kosong (dan di halaman demo), dipakai lagu default
        dari YouTube (ID: Qa4ugJ42CwE). Bila YouTube gagal dimuat / tidak bisa di-embed, otomatis pindah ke musik bawaan.
        Lagu dimulai sekali di layar pembuka. Mode mikrofon menurunkan volume (YouTube & musik bawaan), lalu naik lagi setelah tiup lilin.
        Lagu Spotify: volumenya tidak bisa diatur dari halaman (batasan embed Spotify).
      - ANTI-LAG: tanpa mix-blend-mode / backdrop-filter / blur animasi, animasi kilau tombol memakai transform,
        jumlah kelopak/balon/confetti dikurangi, dan ada "mode ringan" otomatis untuk HP berspesifikasi rendah.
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
    $pick = fn ($key, $default) => filled($cf[$key] ?? null) ? $cf[$key] : $default;

    // ---------- Data umum ----------
    $senderName    = $get('sender_name', $isDemo ? 'Nama Pengirim' : 'Seseorang');
    $recipientName = $get('recipient_name', $isDemo ? 'Nama Penerima' : 'Kamu');
    $giftTitle     = $get('gift_title');
    $messageText   = $get('message_content', $isDemo
        ? "Dear Nama Penerima,\n\nTerima kasih sudah hadir dan membawa warna terindah dalam hari-hariku. Hari ini adalah tentang merayakan dirimu yang sangat berharga.\n\nSelamat ulang tahun ya, semoga semua impianmu tercapai!"
        : null);
    $messageText   = filled($messageText) ? $messageText : 'Selamat ulang tahun! Semoga harimu menyenangkan.';

    // ---------- Warna tema (turunan dari satu warna) ----------
    $accent = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($cf['theme_color'] ?? '')) ? $cf['theme_color'] : '#e06d75';
    $rgb    = [hexdec(substr($accent, 1, 2)), hexdec(substr($accent, 3, 2)), hexdec(substr($accent, 5, 2))];
    $mix    = fn ($t) => sprintf('#%02x%02x%02x', ...array_map(fn ($c) => (int) round($c + (255 - $c) * $t), $rgb));
    $primary2 = $mix(.2);
    $soft     = $mix(.88);
    $soft2    = $mix(.62);
    $bg1      = $mix(.95);
    $bg2      = $mix(.89);

    // ---------- Isi form ----------
    $age = isset($cf['age']) && is_numeric($cf['age']) ? (int) $cf['age'] : null;
    $welcome = $pick('welcome_text', 'Seseorang telah menyiapkan perjalanan penuh cinta khusus untuk merayakan hari istimewamu.');
    $finale  = $pick('finale_message', 'Semoga di usia yang baru ini, kebahagiaan, kesehatan, dan senyuman tidak pernah lepas dari harimu. You are so special to me.');

    $levels = ['easy' => 12, 'normal' => 20, 'hard' => 30];
    $target = $levels[$cf['game_level'] ?? 'normal'] ?? 20;

    // ---------- Kuis ----------
    // Hanya soal yang benar-benar diisi (pertanyaan + jawaban benar + min. 1 jawaban salah) yang ditampilkan.
    // Jawaban salah boleh lebih dari satu, dipisah "|" atau baris baru. Urutan pilihan diacak di JavaScript.
    $splitWrong = fn ($v) => array_values(array_filter(array_map('trim', preg_split('/[|\n]/', (string) $v)), fn ($x) => $x !== ''));
    $quiz = [];
    foreach ([1, 2, 3] as $n) {
        $q   = trim((string) ($cf["quiz{$n}_question"] ?? ''));
        $ok  = trim((string) ($cf["quiz{$n}_correct"] ?? ''));
        $bad = $splitWrong($cf["quiz{$n}_wrong"] ?? '');
        if ($q !== '' && $ok !== '' && $bad) {
            $quiz[] = [
                'question' => $q,
                'options'  => array_merge([$ok], array_slice($bad, 0, 2)), // indeks 0 = jawaban benar
                'feedback' => (string) $pick("quiz{$n}_feedback", 'Yeay! Benar sekali! 💖'),
            ];
        }
    }
    if (! $quiz && $isDemo) {
        $quiz = [
            ['question' => 'Siapa orang yang paling tulus sayang sama kamu hari ini?', 'options' => ['Tentu saja yang kirim kado ini 😄', 'Tokoh dalam novel romantis', 'Barista langganan kamu'], 'feedback' => 'Yeay! Benar sekali! 💖'],
            ['question' => 'Apa yang paling aku harapkan di ulang tahunmu?', 'options' => ['Kamu bahagia hari ini 🌸', 'Kamu sibuk kerja terus'], 'feedback' => 'Tepat! Hari ini giliran kamu dimanja. 🥰'],
        ];
    }

    // ---------- Voucher hadiah ----------
    $vTitle = trim((string) $pick('voucher_title', $isDemo ? 'Voucher Traktir Makan Malam' : ''));
    $vValue = trim((string) $pick('voucher_value', $isDemo ? 'Rp200.000' : ''));
    $vNote  = trim((string) $pick('voucher_note', $isDemo ? 'Berlaku untuk 2 orang di restoran pilihanmu. Tinggal bilang kapan, aku yang atur dan aku yang traktir. 🍽️' : ''));
    $vCode  = trim((string) $pick('voucher_code', $isDemo ? 'HBD-' . now()->year : ''));
    $vUntil = '';
    try {
        $vu = trim((string) ($cf['voucher_valid_until'] ?? ''));
        if ($vu !== '') $vUntil = \Carbon\Carbon::parse($vu)->locale('id')->translatedFormat('d F Y');
    } catch (\Throwable $e) { $vUntil = ''; }
    $hasVoucher = $vTitle !== '' || $vValue !== '';
    $voucher = $hasVoucher ? [
        'title' => $vTitle !== '' ? $vTitle : 'Hadiah Ulang Tahun',
        'value' => $vValue, 'note' => $vNote, 'code' => $vCode, 'until' => $vUntil,
    ] : null;

    // ---------- Foto: gabungkan semua kemungkinan sumber ----------
    $gallery = collect([$get('media_gallery'), $get('gallery_photos'), $cf['gallery_photos'] ?? null])
        ->flatMap(fn ($v) => $toList($v))
        ->map($toUrl)->filter()->unique()->values()->all();

    $captions = array_values((array) ($cf['photo_captions'] ?? []));
    $photos = [];
    foreach ($gallery as $i => $url) {
        $photos[] = ['url' => $url, 'caption' => $captions[$i] ?? ''];
    }
    if ($isDemo && ! $photos) {
        $photos = [
            ['url' => 'https://images.unsplash.com/photo-1518199266791-5375a83190b7?q=80&w=600&auto=format&fit=crop', 'caption' => 'Momen terindah kita ✨'],
            ['url' => 'https://images.unsplash.com/photo-1516589178581-6cd7833ae3b2?q=80&w=600&auto=format&fit=crop', 'caption' => 'Senyuman favoritku 💖'],
        ];
    }

    // ---------- Musik ----------
    // Link Spotify di song_url = pakai Spotify. Kosong / tidak valid (dan halaman demo) = lagu default YouTube.
    // Bila YouTube gagal dimuat, JavaScript otomatis pindah ke musik bawaan.
    $songUrl   = trim((string) ($cf['song_url'] ?? ''));
    $spotifyId = '';
    if (preg_match('#open\.spotify\.com/(?:intl-[a-z]+/)?track/([A-Za-z0-9]+)#', $songUrl, $m)) {
        $spotifyId = $m[1];
    }
    $youtubeId = $spotifyId === '' ? 'Qa4ugJ42CwE' : '';   // lagu default + demo

    // ---------- Font: pakai file lokal (public/fonts) bila lengkap, jika tidak pakai Google Fonts ----------
    $fontFiles = [];
    foreach ([500, 600, 700] as $w) {
        $fontFiles[] = ['Cormorant Garamond', $w, 'normal', "cormorant-garamond-latin-{$w}-normal"];
        $fontFiles[] = ['Cormorant Garamond', $w, 'italic', "cormorant-garamond-latin-{$w}-italic"];
    }
    foreach ([400, 500, 600, 700, 800] as $w) {
        $fontFiles[] = ['Plus Jakarta Sans', $w, 'normal', "plus-jakarta-sans-latin-{$w}-normal"];
    }
    foreach ([500, 700] as $w) {
        $fontFiles[] = ['Caveat', $w, 'normal', "caveat-latin-{$w}-normal"];
    }
    $selfFonts = collect($fontFiles)->every(fn ($f) => file_exists(public_path("fonts/{$f[3]}.woff2")));
    $fontBase  = rtrim(asset('fonts'), '/');
    $fontCss   = '';
    foreach ($fontFiles as $f) {
        $fontCss .= "@font-face{font-family:'{$f[0]}';font-style:{$f[2]};font-weight:{$f[1]};font-display:swap;src:url('{$fontBase}/{$f[3]}.woff2') format('woff2')}\n";
    }
    $fontPreload = ['plus-jakarta-sans-latin-400-normal', 'cormorant-garamond-latin-600-italic', 'caveat-latin-700-normal'];

    // ---------- WhatsApp ----------
    $wa = preg_replace('/\D/', '', (string) ($cfg['whatsapp_number'] ?? $get('whatsapp_number', '')));
    if ($wa === '' && $isDemo) {
        $wa = '6281395122015';
    }
    $waMessage = $hasVoucher
        ? 'Hai ' . $senderName . '! Terima kasih banyak atas kado ulang tahunnya. Aku mau klaim hadiahku: ' . $voucher['title']
            . ($voucher['value'] !== '' ? ' (' . $voucher['value'] . ')' : '')
            . ($voucher['code'] !== '' ? ', kode ' . $voucher['code'] : '') . ' 🎁❤️'
        : 'Hai ' . $senderName . '! Terima kasih banyak atas kado digitalnya, aku suka sekali ❤️';

    // ---------- Konfigurasi untuk JavaScript ----------
    $js = [
        'senderName'      => (string) $senderName,
        'recipientName'   => (string) $recipientName,
        'giftTitle'       => (string) ($giftTitle ?? ''),
        'age'             => $age,
        'whatsappNumber'  => $wa,
        'whatsappMessage' => $waMessage,
        'spotifyTrackId'  => $spotifyId,
        'youtubeId'       => $youtubeId,
        'welcome'         => (string) $welcome,
        'letter'          => (string) $messageText,
        'finale'          => (string) $finale,
        'voucher'         => $voucher,
        'photos'          => $photos,
        'quiz'            => $quiz,
        'game'            => [
            'target'     => $target,
            'size'       => $target >= 30 ? 4 : 3,   // ukuran puzzle: 3x3 (easy/normal), 4x4 (hard)
            'lives'      => 3,
            'milestones' => ['Satu hati untuk senyummu ❤️', 'Separuh jalan! Semangat 🌟', 'Sedikit lagi, kejutannya menunggu 🎁'],
        ],
    ];

    // ---------- Kunci waktu (opsional): isi asli TIDAK dikirim ke browser sebelum waktunya ----------
    $unlockRaw = trim((string) ($cf['unlock_at'] ?? ''));
    $tzIn      = trim((string) ($cf['unlock_timezone'] ?? ''));
    $tzMap     = ['WIB' => 'Asia/Jakarta', 'WITA' => 'Asia/Makassar', 'WIT' => 'Asia/Jayapura'];
    $unlockTz  = $tzMap[strtoupper($tzIn)] ?? (in_array($tzIn, timezone_identifiers_list(), true) ? $tzIn : 'Asia/Jakarta');
    $locked = false; $unlockTs = 0; $unlockLabel = '';
    if (! $isDemo && $unlockRaw !== '') {
        try {
            $u = \Carbon\Carbon::parse($unlockRaw, $unlockTz);
            if ($u->getTimestamp() > time()) {
                $locked      = true;
                $unlockTs    = $u->getTimestamp();
                $unlockLabel = $u->locale('id')->translatedFormat('l, d F Y') . ' pukul ' . $u->format('H.i') . ' ' . $u->format('T');
            }
        } catch (\Throwable $e) { $locked = false; }
    }
    $js['locked'] = false;
    $js['accent'] = $accent;
    if ($locked) {
        $js = [
            'locked' => true, 'unlockAt' => $unlockTs * 1000, 'serverNow' => time() * 1000, 'unlockLabel' => $unlockLabel,
            'accent' => $accent, 'senderName' => (string) $senderName, 'recipientName' => (string) $recipientName,
            'giftTitle' => (string) ($giftTitle ?? ''), 'age' => null, 'whatsappNumber' => '', 'whatsappMessage' => '',
            'spotifyTrackId' => '', 'youtubeId' => '', 'welcome' => '', 'letter' => '', 'finale' => '', 'voucher' => null,
            'photos' => [], 'quiz' => [],
            'game' => ['target' => $target, 'size' => 3, 'lives' => 3, 'milestones' => []],
        ];
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="robots" content="noindex">
<meta name="referrer" content="strict-origin-when-cross-origin">
<meta name="theme-color" content="{{ $accent }}">
<title>{{ $giftTitle ?: 'Birthday Surprise' }}</title>
@if ($selfFonts)
@foreach ($fontPreload as $pf)
<link rel="preload" href="{{ $fontBase }}/{{ $pf }}.woff2" as="font" type="font/woff2" crossorigin>
@endforeach
<style>
{!! $fontCss !!}</style>
@else
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500;1,600;1,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Caveat:wght@500;700&display=swap" rel="stylesheet">
@endif
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
<style>
/* =====================================================================
   TEMA: Soft Romance — editorial & cinematic
   - Palet lembut (blush, krem, lavender, peach, sage) yang berganti tiap "bab"
   - Butiran film, vignet halus, kebocoran cahaya hangat, subtitle ala film
   - Judul serif editorial, label bab, kolofon; tanpa CSS grid (flexbox saja)
   - Halaman terkunci satu layar (kecuali galeri kenangan)
   ===================================================================== */
:root{
  --primary:{{ $accent }};--primary2:{{ $primary2 }};--prgb:{{ implode(',', $rgb) }};
  --soft:{{ $soft }};--soft2:{{ $soft2 }};--bg1:{{ $bg1 }};--bg2:{{ $bg2 }};
  --gold:#b08445;--gold-l:#e8c98f;--gold-d:#9a6f35;--cream:#fff1d6;
  --btn1:color-mix(in srgb,var(--primary) 72%,#5b2a38);--btn2:color-mix(in srgb,var(--primary) 90%,#7b3a48);
  --serif:'Cormorant Garamond',Georgia,serif;--sans:'Plus Jakarta Sans',system-ui,sans-serif;--hand:'Caveat',cursive;
  --ease:cubic-bezier(.16,1,.3,1)
}
*{box-sizing:border-box;margin:0;padding:0;font-family:var(--sans)}
html{-webkit-text-size-adjust:100%;text-size-adjust:100%;height:100%;overflow:hidden;overscroll-behavior:none}
body{
  --ink:#3d2c31;--text:#5c4a50;--muted:#7d6a71;--line:rgba(var(--prgb),.22);
  --g:radial-gradient(70vmax 50vmax at 92% -10%,rgba(var(--prgb),.24),transparent 60%),radial-gradient(60vmax 50vmax at 0% 105%,rgba(232,201,143,.34),transparent 60%);--c:#fbf1ea;
  background-image:var(--g);background-color:var(--c);
  color:var(--text);height:100%;height:100dvh;overflow:hidden;overscroll-behavior:none;transition:background-color 1.2s
}
/* warna latar berganti tiap bab */
body[data-stage=gift]{--g:radial-gradient(60vmax 50vmax at 50% 8%,rgba(190,170,228,.42),transparent 62%),radial-gradient(50vmax 40vmax at 100% 100%,rgba(var(--prgb),.16),transparent 60%);--c:#f5eefa}
body[data-stage=quiz]{--g:radial-gradient(65vmax 50vmax at 0% 0%,rgba(255,192,150,.46),transparent 60%),radial-gradient(50vmax 40vmax at 100% 100%,rgba(var(--prgb),.18),transparent 60%);--c:#fdf0e8}
body[data-stage=gallery]{--g:radial-gradient(65vmax 50vmax at 100% 0%,rgba(168,204,178,.46),transparent 60%),radial-gradient(50vmax 40vmax at 0% 100%,rgba(232,201,143,.3),transparent 60%);--c:#f4f4ea}
body[data-stage=letter]{--g:radial-gradient(60vmax 50vmax at 50% 0%,rgba(var(--prgb),.3),transparent 60%),radial-gradient(50vmax 40vmax at 0% 100%,rgba(232,201,143,.26),transparent 60%);--c:#fbeeee}
body[data-stage=game]{--g:radial-gradient(60vmax 50vmax at 82% 0%,rgba(160,172,238,.46),transparent 60%),radial-gradient(50vmax 40vmax at 0% 100%,rgba(var(--prgb),.16),transparent 60%);--c:#eef0fa}
body[data-stage=candle]{--g:radial-gradient(60vmax 50vmax at 50% 78%,rgba(255,190,110,.5),transparent 62%),radial-gradient(50vmax 40vmax at 100% 0%,rgba(var(--prgb),.18),transparent 60%);--c:#fdf0e0}
body[data-stage=finale]{--g:radial-gradient(70vmax 55vmax at 50% -10%,rgba(232,201,143,.6),transparent 60%),radial-gradient(60vmax 50vmax at 100% 100%,rgba(var(--prgb),.32),transparent 60%);--c:#fdeff0}
/* saat lilin padam: adegan malam yang lembut */
body.dark-blackout{--ink:#fff3e6;--text:#e5d9e8;--muted:#b9abc4;--line:rgba(255,255,255,.18);--g:radial-gradient(60vmax 50vmax at 50% 70%,rgba(120,100,170,.3),transparent 62%);--c:#1d1627}
body.dark-blackout .btn-ghost{color:#f3dcae;border-color:rgba(243,220,174,.4)}
body.dark-blackout .badge-step{color:#f3dcae}
/* cahaya bocor hangat (statis, ringan) + butiran film + vignet (tanpa blend-mode supaya tidak berat) */
body::before{content:"";position:fixed;inset:0;z-index:0;pointer-events:none;background:radial-gradient(45vmax 45vmax at 12% 8%,rgba(255,214,170,.35),transparent 60%),radial-gradient(40vmax 40vmax at 92% 85%,rgba(var(--prgb),.14),transparent 60%);transition:opacity 1.2s}
body::after{content:"";position:fixed;inset:0;z-index:2;pointer-events:none;background:radial-gradient(130% 100% at 50% 40%,transparent 62%,rgba(120,70,70,.16) 100%),url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='160' height='160'><filter id='n'><feTurbulence type='fractalNoise' baseFrequency='.9' numOctaves='2' stitchTiles='stitch'/><feColorMatrix values='0 0 0 0 .35  0 0 0 0 .22  0 0 0 0 .22  0 0 0 .5 0'/></filter><rect width='100%25' height='100%25' filter='url(%23n)'/></svg>");opacity:.22}
body.dark-blackout::before{opacity:0}
body.dark-blackout #petals{display:none}
body.dark-blackout::after{display:none}
button{touch-action:manipulation}

#petals{position:fixed;inset:0;z-index:1;pointer-events:none;overflow:hidden;transition:opacity 1.2s}
.petal{position:absolute;bottom:-40px;color:var(--primary);opacity:0;animation:floatUp linear infinite;will-change:transform,opacity}
@keyframes floatUp{0%{transform:translateY(0) rotate(0);opacity:0}10%{opacity:.28}90%{opacity:.16}100%{transform:translateY(-115vh) rotate(360deg);opacity:0}}

.experience-container{position:fixed;inset:0;width:100%;z-index:10;overflow:hidden;transition:opacity .9s}
body.is-loading .experience-container,body.is-loading .floating-audio-btn,body.is-loading .progress{opacity:0}
.gift-section{display:none;width:100%;height:100%}
.gift-section.active{display:block;animation:fadeInUp .7s var(--ease) both}
.text-center{text-align:center}

/* ---------- Adegan satu layar penuh (bukan kartu): isi di tengah, bingkai tipis ala halaman majalah ---------- */
.glass-card{--col:440px;position:relative;display:flex;flex-direction:column;justify-content:center;height:100%;min-height:0;overflow-x:hidden;overflow-y:auto;scrollbar-width:none;
  padding-block:max(64px,calc(env(safe-area-inset-top) + 52px)) max(40px,calc(env(safe-area-inset-bottom) + 28px));
  padding-inline:max(24px,calc((100% - var(--col))/2));background:none;border:none;border-radius:0;box-shadow:none}
.glass-card::-webkit-scrollbar{display:none}
@supports (justify-content:safe center){.glass-card{justify-content:safe center}}
.glass-card::before{content:"";position:absolute;inset:max(10px,env(safe-area-inset-top)) 10px max(10px,env(safe-area-inset-bottom));border:1px solid rgba(var(--prgb),.16);border-radius:22px;pointer-events:none;transition:border-color .8s}
/* pembuka: jendela lengkung seperti poster film */
#s-opening .glass-card{padding-top:max(70px,calc(env(safe-area-inset-top) + 58px))}
#s-opening .glass-card::before{inset:max(14px,env(safe-area-inset-top)) auto max(14px,env(safe-area-inset-bottom)) 50%;width:min(calc(100% - 28px),400px);transform:translateX(-50%);border-radius:999px 999px 22px 22px;border-color:rgba(var(--prgb),.26)}
/* cahaya lembut di belakang kado & finale */
#s-gift .glass-card::after,#s-finale .glass-card::after{content:"";position:absolute;left:50%;top:40%;width:min(90vw,460px);aspect-ratio:1;transform:translate(-50%,-50%);background:radial-gradient(circle,rgba(255,255,255,.75),transparent 66%);pointer-events:none;z-index:-1}
body.dark-blackout .glass-card::before{border-color:rgba(255,255,255,.12)}
.badge,.badge-step{align-self:flex-start}
.text-center .badge,.text-center .badge-step,.sender-tag{align-self:center}

/* ---------- Tipografi editorial ---------- */
h1,h2{font-family:var(--serif);color:var(--ink);font-weight:600;letter-spacing:-.005em;margin-bottom:8px;transition:color .8s}
h1{font-size:clamp(27px,7.4vw,34px);line-height:1.05}
h2{font-size:clamp(21px,5.6vw,27px);line-height:1.12;font-style:italic}
h2.q-title{font-size:clamp(20px,5.2vw,24px);line-height:1.22;margin-top:4px}
p{color:var(--muted);font-size:clamp(13px,3.4vw,14px);line-height:1.7;margin-bottom:16px;transition:color .8s}
.name-script{font-family:var(--hand);font-style:normal;font-size:1.3em;font-weight:700;color:var(--primary);display:inline-block;line-height:1.05}
.badge,.badge-step{display:inline-flex;align-items:center;gap:9px;font-size:9.5px;font-weight:700;letter-spacing:.22em;text-transform:uppercase;color:var(--gold);background:none;border:none;padding:0;margin-bottom:14px;transition:color .8s}
.badge::before,.badge::after,.badge-step::before,.badge-step::after{content:"";display:block;width:18px;height:1px;background:currentColor;opacity:.5}
.sender-tag{font-size:11.5px;color:var(--muted);margin-bottom:16px;padding:9px 14px;border-top:1px solid var(--line);border-bottom:1px solid var(--line);display:inline-block;letter-spacing:.04em}
.sender-tag strong{color:var(--primary);font-weight:700}
/* subtitle ala film di ujung tiap bab, dan kolofon majalah di pembuka */
.film-cap{margin-top:18px;padding-top:12px;border-top:1px solid var(--line);font-family:var(--serif);font-style:italic;font-size:14px;line-height:1.4;color:var(--muted);text-align:center}
.film-cap::before{content:"“ ";color:var(--gold)}.film-cap::after{content:" ”";color:var(--gold)}
.masthead{display:flex;align-items:center;justify-content:center;gap:10px;margin-top:18px;font-size:9px;letter-spacing:.24em;text-transform:uppercase;color:var(--muted)}
.masthead i{width:26px;height:1px;background:var(--line)}

/* ---------- Tombol ---------- */
.btn-primary,.btn-ghost{width:100%;display:block;border:none;font-weight:700;padding:14px 18px;min-height:46px;border-radius:999px;cursor:pointer;transition:transform .3s var(--ease),box-shadow .3s,background .3s;font-size:11.5px;letter-spacing:.12em;text-transform:uppercase;text-align:center;text-decoration:none}
.btn-primary{position:relative;overflow:hidden;background:linear-gradient(135deg,var(--btn1),var(--btn2));color:#fff;box-shadow:0 12px 22px -10px rgba(var(--prgb),.75),0 0 0 1px rgba(255,255,255,.25) inset}
.btn-primary::after{content:"";position:absolute;top:0;left:0;width:40%;height:100%;background:linear-gradient(100deg,transparent,rgba(255,255,255,.4),transparent);transform:translateX(-150%) skewX(-20deg);animation:shine 4.5s ease-in-out infinite;pointer-events:none}
@keyframes shine{0%,60%{transform:translateX(-150%) skewX(-20deg)}100%{transform:translateX(350%) skewX(-20deg)}}
.btn-primary:active{transform:scale(.98)}
.btn-ghost{background:rgba(255,255,255,.4);color:var(--btn1);border:1px solid var(--line);margin-top:10px;padding:12px 16px}
.btn-ghost:active{transform:scale(.98)}
@media (hover:hover){.btn-primary:hover{transform:translateY(-2px);box-shadow:0 18px 28px -12px rgba(var(--prgb),.85)}.btn-ghost:hover{background:rgba(var(--prgb),.1)}.giftbox:hover{transform:scale(1.05)}}
button:focus-visible,a:focus-visible,.candle:focus-visible,.vinyl-wrapper:focus-visible,.envelope:focus-visible,.pz-tile:focus-visible{outline:3px solid #d98a1f;outline-offset:3px}
.link-skip,.gskip{margin-top:12px;background:none;border:none;color:var(--muted);font-size:11.5px;letter-spacing:.05em;text-decoration:underline;text-underline-offset:4px;cursor:pointer}
.hidden{display:none!important}
.floating-audio-btn{position:fixed;top:max(12px,env(safe-area-inset-top));right:max(12px,env(safe-area-inset-right));z-index:1000;background:rgba(255,250,245,.95);border:1px solid var(--line);color:var(--ink);padding:8px 14px;border-radius:999px;font-size:10.5px;font-weight:700;letter-spacing:.08em;cursor:pointer;display:flex;align-items:center;gap:7px;box-shadow:0 10px 22px rgba(var(--prgb),.2)}
#yt-holder{position:fixed;left:0;bottom:0;width:200px;height:200px;opacity:0;pointer-events:none;z-index:-1;overflow:hidden}

/* ---------- Prolog: poster berbingkai lengkung ---------- */
.vinyl-wrapper{position:relative;display:flex;justify-content:center;margin:0 0 14px;cursor:pointer}
.vinyl-wrapper::before{content:"";position:absolute;top:50%;left:50%;width:clamp(168px,46vw,196px);height:clamp(168px,46vw,196px);transform:translate(-50%,-50%);border-radius:50%;border:1px solid rgba(var(--prgb),.3);box-shadow:0 0 0 10px rgba(var(--prgb),.06),0 0 36px rgba(255,200,170,.6)}
.vinyl-disc{position:relative;width:clamp(124px,34vw,146px);height:clamp(124px,34vw,146px);background:radial-gradient(circle,#4a3b40 0 30%,#2a2023 31% 100%);border-radius:50%;box-shadow:0 14px 26px rgba(90,50,60,.45);display:flex;align-items:center;justify-content:center;border:3px solid #5a484e;animation:spin 5s linear infinite;animation-play-state:paused}
.vinyl-disc.playing{animation-play-state:running}
.vinyl-label{width:36%;height:36%;background:linear-gradient(135deg,var(--primary),var(--primary2));border-radius:50%;border:2px solid var(--gold-l);display:flex;align-items:center;justify-content:center;font-size:16px}
.vinyl-grooves{position:absolute;width:84%;height:84%;border-radius:50%;border:1px dashed rgba(255,255,255,.22)}
.tonearm{position:absolute;top:-2px;right:calc(50% - clamp(62px,17vw,73px) - 12px);width:6px;height:clamp(78px,21vw,92px);background:linear-gradient(#f0e6da,#b4a89c);border-radius:6px;transform-origin:50% 5px;transform:rotate(-28deg);transition:transform .9s cubic-bezier(.4,0,.2,1);pointer-events:none;z-index:2;box-shadow:0 4px 8px rgba(90,50,60,.3)}
.tonearm::before{content:"";position:absolute;top:-5px;left:-5px;width:16px;height:16px;border-radius:50%;background:var(--gold-l)}
.tonearm::after{content:"";position:absolute;bottom:-5px;left:-3px;width:12px;height:17px;border-radius:3px;background:#6a565c}
.vinyl-disc.playing ~ .tonearm{transform:rotate(8deg)}
.music-status{font-size:10px;letter-spacing:.12em;text-transform:uppercase;color:var(--primary);font-weight:700;margin-bottom:16px}
.music-hint{font-size:11.5px;color:var(--muted);margin-bottom:16px;font-style:italic}
#welcome-title{font-size:clamp(25px,6.8vw,31px);font-weight:500;line-height:1.05}
#welcome-title .name-script{font-size:1.5em}
#welcome-subtitle{font-family:var(--serif);font-size:clamp(15px,4vw,17px);font-style:italic;line-height:1.5;color:var(--text);max-width:32ch;margin:8px auto 18px}

/* ---------- Bab I: kotak misteri ---------- */
.giftbox{position:relative;display:block;width:104px;height:104px;margin:16px auto 22px;background:none;border:none;cursor:pointer;animation:wiggle 3s ease-in-out infinite;transition:transform .3s}
.giftbox::after{content:"";position:absolute;left:50%;bottom:-14px;width:96px;height:12px;margin-left:-48px;background:radial-gradient(ellipse,rgba(90,50,60,.3),transparent 70%)}
.gb-body{position:absolute;left:8px;right:8px;bottom:0;height:64px;border-radius:5px 5px 10px 10px;background:linear-gradient(135deg,var(--primary),var(--primary2));box-shadow:0 12px 22px -8px rgba(var(--prgb),.55)}
.gb-rib{position:absolute;left:50%;bottom:0;width:18px;height:64px;margin-left:-9px;background:linear-gradient(90deg,#d9b66f,var(--gold-l),#d9b66f);z-index:1}
.gb-lid{position:absolute;left:1px;right:1px;bottom:58px;height:28px;border-radius:7px;background:linear-gradient(135deg,var(--primary2),var(--primary));transform-origin:0 100%;transition:transform .7s cubic-bezier(.3,1.4,.5,1);z-index:2}
.gb-lid::before{content:"";position:absolute;left:50%;top:-17px;width:30px;height:21px;margin-left:-15px;border-radius:50% 50% 0 50%;border:6px solid var(--gold-l);transform:rotate(-20deg)}
.gb-lid::after{content:"";position:absolute;left:50%;width:18px;top:0;bottom:0;margin-left:-9px;background:linear-gradient(90deg,#d9b66f,var(--gold-l),#d9b66f)}
.giftbox.open{animation:none}
.giftbox.open .gb-lid{transform:translate(-5px,-38px) rotate(-28deg)}
@keyframes wiggle{0%,86%,100%{transform:rotate(0)}90%{transform:rotate(-5deg)}94%{transform:rotate(5deg)}98%{transform:rotate(-3deg)}}

/* ---------- Bab II: kuis (rata kiri, pilihan berhuruf) ---------- */
#quiz-progress{display:flex;gap:6px;align-items:center}
.qd{width:18px;height:3px;border-radius:3px;background:rgba(var(--prgb),.2);transition:.4s}
.qd.now{background:var(--primary);width:28px}
.qd.done{background:var(--gold-l)}
#quiz-options{counter-reset:opt;margin-top:16px!important}
.btn-primary.quiz-opt{counter-increment:opt;display:flex;align-items:center;gap:12px;text-align:left;text-transform:none;letter-spacing:0;font-family:var(--serif);font-size:16.5px;font-weight:600;background:rgba(255,255,255,.75);color:var(--ink);border:1px solid var(--line);border-radius:14px 14px 14px 4px;box-shadow:0 8px 16px -12px rgba(120,70,80,.4);margin:9px 0;padding:11px 14px;min-height:0}
.btn-primary.quiz-opt::before{content:counter(opt,upper-alpha);flex:0 0 28px;height:28px;border-radius:50%;border:1px solid var(--primary);color:var(--primary);display:flex;align-items:center;justify-content:center;font-family:var(--sans);font-size:11px;font-weight:800;transition:.3s}
.quiz-opt::after{display:none}
@media (hover:hover){.btn-primary.quiz-opt:not(:disabled):hover{transform:translateX(5px);background:#fff}}
.quiz-opt.wrong{animation:hit .4s;background:#fdf0f0!important;color:#8e2b2b!important;border-color:#f1c2c2!important}
.quiz-opt.wrong::before{border-color:#c25a5a;color:#c25a5a}
.quiz-opt.right{background:#eefaf3!important;color:#0f5a40!important;border-color:#7fd3ae!important;box-shadow:0 0 0 3px rgba(16,185,129,.16)!important}
.quiz-opt.right::before{background:#10b981;border-color:#10b981;color:#fff}
.quiz-opt:disabled{cursor:default}
.quiz-opt:disabled:not(.right){opacity:.5}
#quiz-feedback{margin-top:14px;padding:13px;border-radius:14px;font-size:12.5px;text-align:center;border:1px solid transparent;font-weight:500}
#quiz-feedback.ok{background:#eefaf3;color:#0f5a40;border-color:#bfe9d4}
#quiz-feedback.bad{background:#fdf0f0;color:#8e2b2b;border-color:#f1c2c2}
#quiz-options .quiz-opt{animation:stag .5s var(--ease) backwards}
#quiz-options .quiz-opt:nth-child(2){animation-delay:.1s}
#quiz-options .quiz-opt:nth-child(3){animation-delay:.2s}
#quiz-options .quiz-opt.wrong{animation:hit .4s}

/* ---------- Bab III: galeri (flex, tanpa grid) — satu-satunya halaman yang boleh digulir ---------- */
#s-gallery{overflow-y:auto;overflow-x:hidden;overscroll-behavior:contain;-webkit-overflow-scrolling:touch;scrollbar-width:none}
#s-gallery::-webkit-scrollbar{display:none}
#s-gallery .glass-card{height:auto;min-height:100%;overflow:visible}
#s-gallery .glass-card::before{position:fixed}
#s-gallery h2{text-align:left;font-size:clamp(25px,6.8vw,31px);line-height:1;margin-bottom:2px}
#s-gallery h2::after{content:"Potongan kecil yang paling kuingat.";display:block;font-family:var(--sans);font-style:normal;font-size:11.5px;font-weight:500;color:var(--muted);margin-top:8px}
.polaroid-grid{display:flex;flex-direction:column;gap:4px;margin:20px 0 20px;padding:0 2px}
.polaroid-item{position:relative;cursor:zoom-in;background:#fff;padding:8px 8px 16px;border-radius:3px;box-shadow:0 16px 26px -14px rgba(120,70,80,.45);width:66%;align-self:flex-start;transform:rotate(-2.2deg);animation:popIn .7s var(--ease) backwards;animation-delay:calc(var(--i,0)*.14s);transition:transform .4s var(--ease),box-shadow .4s}
.polaroid-item:nth-child(even){align-self:flex-end;width:60%;transform:rotate(2.4deg);margin-top:-10px}
.polaroid-item:nth-child(3n){align-self:center;width:76%;transform:rotate(-.8deg);margin-top:2px}
.polaroid-item img,.photo-fallback{width:100%;aspect-ratio:1;object-fit:cover;border-radius:2px;display:block}
.polaroid-item:nth-child(3n+1) img,.polaroid-item:nth-child(3n+1) .photo-fallback{aspect-ratio:4/5}
.polaroid-item:nth-child(3n) img,.polaroid-item:nth-child(3n) .photo-fallback{aspect-ratio:5/4}
.photo-fallback{background:linear-gradient(135deg,var(--soft),var(--soft2));display:flex;align-items:center;justify-content:center;font-size:30px}
.polaroid-caption{font-family:var(--hand);color:#5c4a4d;font-size:clamp(16px,4vw,19px);text-align:center;margin-top:6px;line-height:1.15}
.tape{position:absolute;top:-9px;left:50%;width:48px;height:16px;margin-left:-24px;background:rgba(232,201,143,.7);transform:rotate(-3deg);box-shadow:0 1px 3px rgba(0,0,0,.12);z-index:1}
@media (hover:hover){.polaroid-item:hover{transform:rotate(0) scale(1.03);z-index:3}}
@keyframes popIn{from{opacity:0;translate:0 24px;scale:.9}}
.lightbox{position:fixed;inset:0;z-index:2000;background:rgba(40,24,30,.92);display:flex;align-items:center;justify-content:center;padding:20px;animation:fadeIn .25s;cursor:zoom-out}
.lightbox figure{background:#fff;padding:10px 10px 18px;border-radius:3px;max-width:min(92vw,480px);transform:rotate(-1deg);box-shadow:0 30px 80px rgba(0,0,0,.5)}
.lightbox img{display:block;max-width:100%;max-height:70vh;border-radius:2px;margin:0 auto}
.lightbox figcaption{font-family:var(--hand);text-align:center;font-size:21px;color:#5c4a4d;margin-top:8px}
@keyframes fadeIn{from{opacity:0}}

/* ---------- Bab IV: surat ---------- */
.envelope{position:relative;width:min(210px,70%);aspect-ratio:8/5;margin:14px auto 8px;cursor:pointer;filter:drop-shadow(0 14px 16px rgba(var(--prgb),.3));transition:transform .5s}
.envelope:active{transform:scale(.97)}
.env-body{position:absolute;inset:0;border-radius:6px;background:linear-gradient(160deg,#fff,var(--soft))}
.env-body::before{content:"";position:absolute;inset:0;border-radius:6px;background:linear-gradient(to top right,transparent 49.4%,rgba(var(--prgb),.2) 50%,transparent 50.6%),linear-gradient(to top left,transparent 49.4%,rgba(var(--prgb),.2) 50%,transparent 50.6%)}
.env-flap{position:absolute;left:0;right:0;top:0;height:58%;background:linear-gradient(var(--soft2),var(--soft));clip-path:polygon(0 0,100% 0,50% 100%);transform-origin:50% 0;transition:transform .6s ease,opacity .6s;z-index:2}
.env-seal{position:absolute;left:50%;top:50%;width:34px;height:34px;margin:-17px 0 0 -17px;border-radius:50%;background:radial-gradient(circle at 35% 30%,var(--primary2),var(--primary));display:flex;align-items:center;justify-content:center;font-size:16px;z-index:3;box-shadow:0 5px 12px rgba(var(--prgb),.5),0 0 0 2px rgba(232,201,143,.8) inset;transition:opacity .3s;animation:pulse 2.5s infinite}
.envelope.open .env-flap{transform:rotateX(180deg);opacity:.3}
.envelope.open .env-seal{opacity:0}
.env-hint{margin-bottom:4px;font-family:var(--serif);font-style:italic;font-size:15px}
.letter-paper{--lh:1.6em;background-color:#fffdf8;background-image:linear-gradient(transparent calc(var(--lh) - 1px),rgba(var(--prgb),.18) 0);background-size:100% var(--lh);background-attachment:local;color:#4a3b3d;padding:18px 18px 18px 32px;border-radius:4px 12px 12px 4px;font-family:var(--hand);font-size:clamp(19px,4.8vw,22px);line-height:var(--lh);max-height:min(46vh,340px);overflow-y:auto;text-align:left;white-space:pre-line;border:1px solid rgba(var(--prgb),.14);border-left:3px double rgba(var(--prgb),.4);box-shadow:0 16px 28px -20px rgba(120,70,80,.5);margin:14px 0 18px;-webkit-overflow-scrolling:touch}

.type-hint{font-size:11px;letter-spacing:.04em;font-style:italic;color:var(--muted);text-align:center;margin:-8px 0 8px}
/* ---------- Bab V: puzzle foto (tile posisi absolut, tanpa grid) ---------- */
#game-heading{margin-bottom:4px}
.pz-lead{font-size:12.5px;margin-bottom:12px}
.pz-stats{display:flex;justify-content:center;gap:22px;margin-bottom:10px;font-size:10.5px;letter-spacing:.14em;text-transform:uppercase;color:var(--muted)}
.pz-stats b{color:var(--primary);font-size:13px;margin-left:4px;letter-spacing:.04em}
.pz-board{position:relative;width:100%;max-width:340px;aspect-ratio:1;margin:0 auto 14px;border-radius:16px;background:rgba(255,255,255,.55);box-shadow:0 0 0 1px rgba(176,132,69,.45),0 0 0 6px rgba(255,255,255,.6),0 22px 34px -22px rgba(90,70,130,.6);overflow:hidden;user-select:none;-webkit-user-select:none;touch-action:manipulation}
.pz-board.done{box-shadow:0 0 0 2px var(--gold-l),0 0 30px rgba(232,201,143,.8)}
.pz-tile{position:absolute;padding:2px;cursor:pointer;transition:left .22s var(--ease),top .22s var(--ease),opacity .6s}
.pz-tile>i{display:block;width:100%;height:100%;border-radius:7px;background-repeat:no-repeat;box-shadow:0 0 0 1px rgba(255,255,255,.5) inset,0 4px 10px rgba(90,60,80,.28)}
.pz-tile:active>i{filter:brightness(1.1)}
.pz-tile.gap{opacity:0;pointer-events:none}
.pz-board.done .pz-tile>i{border-radius:0;box-shadow:none}
.pz-board.done .pz-tile{padding:0;cursor:default}
.pz-preview,.pz-intro{position:absolute;inset:0;z-index:5;background-size:cover;background-position:center}
.pz-intro{display:flex;align-items:flex-end;justify-content:center;padding:16px}
.pz-intro-in{width:100%;text-align:center}
.pz-intro p{color:#fff;margin-bottom:10px;font-size:12.5px;text-shadow:0 2px 10px rgba(0,0,0,.7)}
.pz-intro .btn-primary:disabled{opacity:.6}
.pz-tools{display:flex;gap:8px}
.pz-tools .btn-ghost{flex:1;margin-top:0;padding:11px 8px;font-size:10.5px;letter-spacing:.08em}
.stage{box-shadow:0 0 0 1px var(--line)}

/* ---------- 7. Kue & lilin ---------- */
.stage{position:relative;height:236px;margin:0 0 10px;display:flex;align-items:flex-end;justify-content:center;border-radius:18px;overflow:hidden;background:radial-gradient(circle at 50% 36%,rgba(255,190,80,calc(.5*var(--lit,1))),transparent 64%);transition:background 1s}
.stage.dark{background:radial-gradient(circle at 50% 40%,rgba(160,180,255,.12),transparent 62%)}
.star{position:absolute;width:3px;height:3px;border-radius:50%;background:#fff;opacity:0;transition:opacity 1.4s}
.star::after{content:"";position:absolute;inset:0;border-radius:50%;background:#fff;animation:twinkle 2.4s ease-in-out infinite;animation-delay:var(--d)}
.stage.dark .star{opacity:.9}
.cake{position:relative;width:230px;height:215px;transform:scale(.88);transform-origin:50% 100%;transition:filter 1.2s;margin-bottom:2px}
.stage.dark .cake{filter:brightness(.55) saturate(.8)}
.plate{position:absolute;bottom:0;left:-24px;right:-24px;height:16px;border-radius:50%;background:linear-gradient(#fff,#e6d3d6);box-shadow:0 10px 16px rgba(0,0,0,.3)}
.layer{position:absolute;left:50%;transform:translateX(-50%);border-radius:14px 14px 10px 10px}
.l1{bottom:10px;width:220px;height:74px;background:linear-gradient(#f6b8c1,#e48896)}
.l2{bottom:84px;width:156px;height:62px;background:linear-gradient(#fde3e7,#f5bcc5)}
.layer::before{content:"";position:absolute;top:0;left:0;right:0;height:26px;border-radius:14px 14px 0 0;background:radial-gradient(circle at 13px 15px,#fff 10px,transparent 11px) 0 0/26px 26px repeat-x,linear-gradient(#fff,#fff) 0 0/100% 15px no-repeat}
.l1::after{content:"🍓 🍓 🍓";position:absolute;bottom:8px;left:0;right:0;font-size:15px;letter-spacing:10px;text-align:center}
.candles{position:absolute;bottom:144px;left:0;right:0;display:flex;justify-content:center;gap:34px;z-index:3}
.candle{position:relative;width:26px;height:78px;cursor:pointer;background:none;border:none}
.stick{position:absolute;bottom:0;left:8px;width:10px;height:38px;border-radius:3px;background:repeating-linear-gradient(135deg,#fff 0 6px,#ef6a7c 6px 12px)}
.wick{position:absolute;bottom:38px;left:12px;width:2px;height:8px;background:#3d2f31}
.flame{position:absolute;bottom:44px;left:50%;width:16px;height:30px;margin-left:-8px;border-radius:50% 50% 50% 50%/64% 64% 36% 36%;background:radial-gradient(ellipse at 50% 78%,#fff7c8 0,#ffd24a 38%,#ff8a1f 100%);box-shadow:0 0 20px 9px rgba(255,170,50,.55);transform-origin:50% 100%;animation:flick .2s ease-in-out infinite alternate;transition:opacity .3s,transform .3s}
.stage.wind .candle:not(.out) .flame{animation:lean .5s ease-in-out}
.candle.out .flame{opacity:0;transform:scale(.2);animation:none}
.smoke{position:absolute;bottom:48px;left:50%;width:9px;height:9px;margin-left:-4px;border-radius:50%;background:rgba(210,210,215,.8);filter:blur(3px);opacity:0}
.candle.out .smoke{animation:smoke 2.4s ease-out forwards}
.candle.num{width:40px;height:84px}
.candle.num .wick{bottom:46px;left:19px}
.candle.num .flame{bottom:52px}
.candle.num .smoke{bottom:56px}
.numbody{position:absolute;bottom:0;left:0;right:0;height:46px;border-radius:12px;background:linear-gradient(#fff,#ffd9de);border:2px solid #ef6a7c;display:flex;align-items:center;justify-content:center;font-family:var(--serif);font-weight:700;font-size:32px;color:#ef6a7c}
.cake-name{position:absolute;left:50%;bottom:92px;transform:translateX(-50%);max-width:140px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-family:var(--hand);font-weight:700;font-size:23px;line-height:1;color:#c4475b;z-index:2}
.toast{font-size:11.5px;color:var(--gold);min-height:16px;margin:-6px 0 10px}
.candle-dots{display:flex;justify-content:center;gap:9px;margin:0 0 12px}
.dot{width:9px;height:9px;border-radius:50%;background:var(--gold);box-shadow:0 0 10px var(--gold);transition:.4s}
.dot.off{background:#d9cdcf;box-shadow:none}

/* ---------- 8. Finale ---------- */
.icon-box{width:68px;height:68px;background:radial-gradient(circle at 50% 30%,#fff,var(--soft));border:1px solid var(--line);border-radius:50% 50% 8px 8px;display:flex;align-items:center;justify-content:center;font-size:32px;margin:0 auto 16px;box-shadow:0 14px 24px -14px rgba(var(--prgb),.7)}
#finale-title{font-size:clamp(23px,6.2vw,30px);line-height:1.08;background:linear-gradient(135deg,var(--ink),var(--primary) 75%);-webkit-background-clip:text;background-clip:text;color:transparent;-webkit-text-fill-color:transparent}
#finale-message{white-space:pre-line;font-family:var(--serif);font-style:italic;font-size:clamp(16px,4.2vw,18px);color:var(--text);line-height:1.5}
.finale-greet{font-weight:600;color:var(--ink);margin-bottom:12px;font-size:12.5px}
.fw{opacity:0;animation:fwIn .6s forwards}
@keyframes fwIn{to{opacity:1}}
.gift-intro{font-family:var(--hand);font-size:23px;font-weight:700;color:var(--gold);margin:10px 0 0}
.gift-area{animation:fadeInUp .7s var(--ease) both}
.voucher{position:relative;text-align:left;background:linear-gradient(135deg,var(--primary),var(--primary2) 60%,var(--gold));color:#fff;border-radius:16px 16px 16px 4px;padding:18px 20px;margin:8px 0 16px;box-shadow:0 22px 36px -16px rgba(var(--prgb),.7);overflow:hidden;animation:voucherIn .8s cubic-bezier(.2,1.2,.3,1) both}
.voucher::before{content:"🎁";position:absolute;right:-6px;top:-10px;font-size:68px;opacity:.15;transform:rotate(14deg)}
.voucher::after{content:"";position:absolute;inset:7px;border:1px solid rgba(255,255,255,.4);border-radius:11px 11px 11px 2px;pointer-events:none}
.v-label{font-size:9.5px;font-weight:800;letter-spacing:.26em;opacity:.92}
.v-title{font-family:var(--serif);font-size:clamp(19px,5vw,23px);font-weight:700;margin:6px 0 2px;line-height:1.15;color:#fff}
.v-value{font-family:var(--hand);font-size:clamp(31px,8vw,38px);font-weight:700;color:var(--cream);line-height:1.1}
.v-div{border-top:2px dashed rgba(255,255,255,.55);margin:12px 0 10px}
.voucher p.v-note{color:rgba(255,255,255,.96);font-size:12px;line-height:1.55;margin:0 0 10px;text-align:left;white-space:pre-line}
.v-meta{display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between;font-size:11px}
.v-code{background:rgba(255,255,255,.2);border:1px dashed rgba(255,255,255,.8);color:#fff;font-weight:800;letter-spacing:1.5px;padding:7px 11px;border-radius:9px;cursor:pointer;font-size:11.5px}
.v-until{opacity:.94}
@keyframes voucherIn{from{opacity:0;transform:scale(.7) rotate(-4deg)}}
#balloons{position:fixed;inset:0;z-index:5;pointer-events:none;overflow:hidden}
.balloon{position:absolute;bottom:-90px;width:40px;height:52px;border-radius:50% 50% 48% 48%;opacity:.92;animation:rise linear both;will-change:transform}
.balloon::after{content:"";position:absolute;left:50%;top:100%;width:1.5px;height:44px;background:rgba(90,50,60,.22)}
@keyframes rise{from{transform:translateY(0) scale(var(--s,1))}to{transform:translateY(-125vh) scale(var(--s,1))}}

/* ---------- Progres & transisi ---------- */
.progress{position:fixed;top:max(16px,env(safe-area-inset-top));left:50%;transform:translateX(-50%);display:flex;gap:5px;width:min(40vw,200px);z-index:900;pointer-events:none}
.progress i{flex:1;height:3px;border-radius:9px;background:rgba(var(--prgb),.2);transition:background .5s}
.progress i.on{background:linear-gradient(90deg,var(--primary),var(--gold))}
.gift-section.leaving{position:absolute;left:0;right:0;top:0;pointer-events:none;animation:leaveOut .32s ease both}
@keyframes leaveOut{to{opacity:0;transform:translateY(-14px) scale(.96)}}
:where(.gift-section.active .glass-card > *){animation:stag .6s var(--ease) backwards;animation-delay:.12s}
:where(.gift-section.active .glass-card > :nth-child(1)){animation-delay:.04s}
:where(.gift-section.active .glass-card > :nth-child(2)){animation-delay:.1s}
:where(.gift-section.active .glass-card > :nth-child(3)){animation-delay:.16s}
:where(.gift-section.active .glass-card > :nth-child(4)){animation-delay:.22s}
:where(.gift-section.active .glass-card > :nth-child(5)){animation-delay:.28s}
:where(.gift-section.active .glass-card > :nth-child(6)){animation-delay:.34s}
:where(.gift-section.active .glass-card > :nth-child(n+7)){animation-delay:.4s}
@keyframes stag{from{opacity:0;transform:translateY(14px)}}
@keyframes flick{from{transform:scale(1,1) rotate(-2deg)}to{transform:scale(.94,1.1) rotate(2deg)}}
@keyframes lean{40%{transform:rotate(-30deg) scaleY(.75)}}
@keyframes smoke{0%{opacity:.85;transform:translate(0,0) scale(.6)}100%{opacity:0;transform:translate(12px,-80px) scale(3.2)}}
@keyframes twinkle{0%,100%{transform:scale(1);opacity:1}50%{transform:scale(2.4);opacity:.3}}
@keyframes spin{to{transform:rotate(360deg)}}
@keyframes fadeInUp{from{opacity:0;transform:translateY(20px) scale(.98)}to{opacity:1;transform:none}}
@keyframes pulse{0%,100%{transform:scale(1)}50%{transform:scale(1.05)}}
@keyframes hit{20%,60%{transform:translateX(-6px)}40%,80%{transform:translateX(6px)}}
.pulse{animation:pulse 2.5s infinite}

/* ---------- PC: tetap ringkas, hanya sedikit lebih lega ---------- */
@media (min-width:768px){.stage{height:250px}.glass-card{--col:460px}}
@media (min-width:1100px){.glass-card{--col:480px}}
@media (max-width:360px){.candles{gap:22px}}
@media (max-height:700px){
  .glass-card{padding-block:max(52px,calc(env(safe-area-inset-top) + 44px)) max(24px,calc(env(safe-area-inset-bottom) + 16px))}
  .stage{height:196px;margin-bottom:6px}
  .cake{transform:scale(.7)}
  #s-candle h2{font-size:clamp(19px,4.8vw,23px);margin-bottom:4px}
  #s-candle p{margin-bottom:10px;line-height:1.5}
  #s-candle .film-cap{margin-top:10px;padding-top:8px}
}
@media (max-height:560px){.stage{height:170px}.cake{transform:scale(.6)}}
@media (max-width:520px){#audio-text{display:none}.floating-audio-btn{padding:9px 12px}}
@media (prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:.01ms!important;animation-iteration-count:1!important;transition-duration:.01ms!important}#petals{display:none}}

/* ---------- Mode ringan (otomatis untuk HP berspesifikasi rendah) ---------- */
.lite #petals,.lite #balloons{display:none}
.lite body::before{display:none}
.lite .btn-primary::after{animation:none}
.lite .star::after{animation:none}

/* ---------- Segel kado (kunci waktu) & aksi kartu ucapan ---------- */
body[data-stage=lock]{--g:radial-gradient(60vmax 50vmax at 50% 15%,rgba(190,170,228,.5),transparent 62%),radial-gradient(50vmax 40vmax at 100% 100%,rgba(var(--prgb),.2),transparent 60%);--c:#f3ecf7}
.lk-date{font-family:var(--serif);font-style:italic;font-size:17px;color:var(--ink);margin:-6px 0 18px;line-height:1.35}
.cd-row{display:flex;gap:8px;margin:0 0 18px}
.cd{flex:1;padding:12px 2px 9px;text-align:center;border:1px solid var(--line);border-radius:14px;background:rgba(255,255,255,.55)}
.cd b{display:block;font-family:var(--serif);font-size:clamp(26px,8vw,34px);line-height:1;color:var(--ink);font-variant-numeric:tabular-nums}
.cd small{display:block;margin-top:6px;font-size:8.5px;letter-spacing:.2em;text-transform:uppercase;color:var(--muted)}
.lk-note{font-family:var(--serif);font-style:italic;font-size:14px}
.act-row{display:flex;gap:8px;margin-top:2px}
.act-row .btn-ghost{flex:1;margin-top:0;padding:11px 8px;font-size:10.5px;letter-spacing:.08em}

/* ---------- Layar loading: tirai sinematik yang terbelah ---------- */
.loader{position:fixed;inset:0;z-index:5000}
.ld-top,.ld-bot{position:absolute;left:0;right:0;height:50.6%;background-color:#fbf1ea;transition:transform 1s cubic-bezier(.77,0,.18,1) .4s}
.ld-top{top:0;background-image:radial-gradient(90vmax 60vmax at 50% 100%,rgba(var(--prgb),.24),transparent 70%)}
.ld-bot{bottom:0;background-image:radial-gradient(90vmax 60vmax at 50% 0%,rgba(232,201,143,.45),transparent 70%)}
.ld-center{position:absolute;inset:0;z-index:2;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:24px;transition:opacity .45s}
.loader.out .ld-center{opacity:0}
.loader.out .ld-top{transform:translateY(-101%)}
.loader.out .ld-bot{transform:translateY(101%)}
.loader.out{pointer-events:none}
.ld-kicker{font-size:9.5px;font-weight:700;letter-spacing:.3em;text-transform:uppercase;color:var(--gold);margin-bottom:22px}
.ld-heart{position:relative;width:64px;height:64px;display:flex;align-items:center;justify-content:center;font-size:28px;margin-bottom:20px;color:var(--primary);animation:beat 1.3s ease-in-out infinite}
.ld-heart::before,.ld-heart::after{content:"";position:absolute;inset:0;border-radius:50%;border:1px solid rgba(var(--prgb),.35);animation:ring 2.2s ease-out infinite}
.ld-heart::after{animation-delay:1.1s}
.ld-for{font-family:var(--serif);font-style:italic;font-size:17px;color:var(--muted)}
.ld-name{font-family:var(--hand);font-weight:700;font-size:clamp(36px,10vw,48px);line-height:1.1;color:var(--primary);margin:2px 0 26px;max-width:80vw;overflow-wrap:anywhere}
.ld-track{width:min(62vw,230px);height:2px;background:rgba(var(--prgb),.18);border-radius:2px;overflow:hidden}
.ld-bar{height:100%;width:0;background:linear-gradient(90deg,var(--primary),var(--gold-l));border-radius:2px}
.ld-pct{margin-top:10px;font-size:10.5px;letter-spacing:.2em;color:var(--muted);font-weight:700}
.ld-msg{margin-top:14px;font-family:var(--serif);font-style:italic;font-size:14px;color:var(--muted);min-height:20px}
@keyframes beat{0%,100%{transform:scale(1)}14%{transform:scale(1.16)}28%{transform:scale(1)}42%{transform:scale(1.1)}70%{transform:scale(1)}}
@keyframes ring{from{transform:scale(.6);opacity:.9}to{transform:scale(1.9);opacity:0}}

/* =====================================================================
   KUNCI SATU HALAMAN — semua tahap muat satu layar, tidak bisa digulir.
   Satu-satunya pengecualian: tahap Galeri kenangan (#s-gallery).
   Teks panjang digulir di dalam kotaknya sendiri, bukan di halaman.
   ===================================================================== */
.fin-panel{display:flex;flex-direction:column}
#fin-actions{display:flex;flex-direction:column;margin-top:4px}
#fin-actions .btn-primary{margin-bottom:8px!important}
#finale-message{max-height:26dvh;overflow-y:auto;scrollbar-width:none}
#finale-message::-webkit-scrollbar{display:none}
#welcome-subtitle{max-height:15dvh;overflow-y:auto;scrollbar-width:none}
#welcome-subtitle::-webkit-scrollbar{display:none}
.voucher p.v-note{max-height:14dvh;overflow-y:auto;scrollbar-width:none}
.voucher p.v-note::-webkit-scrollbar{display:none}
.pz-board{max-width:min(340px,42dvh)}
.letter-paper{max-height:clamp(110px,40dvh,340px)}
#quiz-question{max-height:24dvh;overflow-y:auto;scrollbar-width:none}
#quiz-question::-webkit-scrollbar{display:none}
@media (max-height:780px){
  .glass-card{padding-block:max(50px,calc(env(safe-area-inset-top) + 42px)) max(18px,calc(env(safe-area-inset-bottom) + 12px))}
  #s-opening .glass-card{padding-top:max(52px,calc(env(safe-area-inset-top) + 44px))}
  .film-cap,.masthead,.music-hint{display:none}
  p{margin-bottom:10px;line-height:1.55}
  .badge,.badge-step{margin-bottom:8px}
  .vinyl-wrapper{transform:scale(.74);margin:-20px 0 -4px}
  .music-status{margin-bottom:8px}
  #welcome-title{font-size:clamp(22px,6vw,27px)}
  #welcome-subtitle{margin:6px auto 10px}
  .sender-tag{margin-bottom:10px;padding:7px 12px}
  .btn-primary{padding:12px 16px;min-height:44px}
  .link-skip,.gskip{margin-top:8px}
  #spotify-wrap{margin-top:8px!important}
  .giftbox{margin:10px auto 18px}
  .btn-primary.quiz-opt{padding:9px 12px;margin:6px 0;font-size:15.5px}
  #quiz-options{margin-top:10px!important}
  #quiz-feedback{margin-top:8px;padding:9px}
  .envelope{width:min(190px,62%);margin:8px auto 6px}
  .pz-lead{font-size:11.5px;margin-bottom:6px}
  .pz-stats{margin-bottom:6px}
  .pz-board{margin-bottom:10px}
  .cd-row{margin-bottom:12px}
  .icon-box{width:54px;height:54px;font-size:26px;margin-bottom:10px}
  .finale-greet{margin-bottom:8px}
  .voucher{padding:14px 16px;margin:4px 0 10px}
  .v-div{margin:8px 0 6px}
}
@media (max-height:640px){
  .icon-box{display:none}
  .vinyl-wrapper{transform:scale(.6);margin:-32px 0 -10px}
  h1{font-size:clamp(22px,6.4vw,27px)}
  h2{font-size:clamp(19px,5vw,23px)}
  .gift-intro{font-size:20px;margin-top:4px}
  .giftbox{transform:scale(.85);margin:2px auto 12px}
  @media (hover:hover){.giftbox:hover{transform:scale(.9)}}
}
</style>
</head>
<body id="main-body" data-stage="opening" class="is-loading">

<!-- LAYAR LOADING -->
<div id="loader" class="loader" role="status" aria-live="polite">
  <div class="ld-top"></div><div class="ld-bot"></div>
  <div class="ld-center">
    <div class="ld-kicker">A Birthday Story</div>
    <div class="ld-heart" aria-hidden="true">♥</div>
    <div class="ld-for">Sebuah kisah untuk</div>
    <div class="ld-name" id="ld-name">kamu</div>
    <div class="ld-track" aria-hidden="true"><div class="ld-bar" id="ld-bar"></div></div>
    <div class="ld-pct" id="ld-pct">0%</div>
    <div class="ld-msg" id="ld-msg">Menyiapkan kejutan…</div>
  </div>
</div>

<div id="petals" aria-hidden="true"></div>

<button id="audio-control" class="floating-audio-btn hidden" onclick="toggleAudio()" aria-label="Putar atau jeda musik">
  <span id="mini-vinyl">💿</span><span id="audio-text">Putar musik</span>
</button>

<div id="progress" class="progress hidden" aria-hidden="true"></div>
<div id="balloons" aria-hidden="true"></div>
<div id="lightbox" class="lightbox hidden" onclick="closeLightbox()" role="dialog" aria-label="Foto diperbesar"><figure><img id="lb-img" alt=""><figcaption id="lb-cap"></figcaption></figure></div>

<!-- Pemutar YouTube tersembunyi (hanya dipakai bila tidak ada link Spotify) -->
<div id="yt-holder" aria-hidden="true"><div id="yt-player"></div></div>

<main class="experience-container">

<!-- PEMBUKA + MUSIK -->
<section id="s-opening" class="gift-section active">
  <div class="glass-card text-center">
    <span class="badge" id="badge-welcome">Prolog · Spesial hari ini ✨</span>
    <div class="vinyl-wrapper" onclick="toggleAudio()" role="button" tabindex="0" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();toggleAudio()}" aria-label="Putar atau jeda lagu">
      <div class="vinyl-disc" id="vinyl-element"><div class="vinyl-grooves"></div><div class="vinyl-label">💿</div></div>
      <div class="tonearm" aria-hidden="true"></div>
    </div>
    <div class="music-status" id="vinyl-status">👉 Ketuk piringan untuk memutar lagu</div>
    <h1 id="welcome-title">Happy Birthday!</h1>
    <p id="welcome-subtitle"></p>
    <div class="sender-tag">Dari: <strong id="lbl-sender"></strong> &bull; Untuk: <strong id="lbl-recipient"></strong></div>
    <div class="music-hint">🎧 Nyalakan suara dan pakai headset biar makin syahdu</div>
    <button class="btn-primary" onclick="startExperience(true)">Putar lagu &amp; mulai kejutan 💖</button>
    <button class="link-skip" type="button" onclick="startExperience(false)">Lanjut tanpa musik</button>
    <div id="spotify-wrap" class="hidden" style="margin-top:10px"><div id="spotify-embed"></div></div>
    <div class="masthead"><span>Edisi Spesial</span><i></i><span id="mast-date"></span></div>
  </div>
</section>

<!-- SEGEL KADO: tampil hanya bila kado dikunci sampai waktu tertentu -->
<section id="s-lock" class="gift-section">
  <div class="glass-card text-center">
    <span class="badge">Segel kado</span>
    <div class="icon-box pulse">🔒</div>
    <h1 id="lk-title">Belum waktunya…</h1>
    <p id="lk-text"></p>
    <div class="lk-date" id="lk-date"></div>
    <div class="cd-row" id="cd-row">
      <div class="cd"><b id="cd-d">0</b><small>hari</small></div>
      <div class="cd"><b id="cd-h">0</b><small>jam</small></div>
      <div class="cd"><b id="cd-m">0</b><small>menit</small></div>
      <div class="cd"><b id="cd-s">0</b><small>detik</small></div>
    </div>
    <p class="lk-note" id="lk-note">Sabar ya, kejutannya sedang menunggu di dalam.</p>
    <button type="button" id="lk-open" class="btn-primary hidden" onclick="location.reload()">Buka kado sekarang 🎁</button>
  </div>
</section>

<section id="s-gift" class="gift-section">
  <div class="glass-card text-center">
    <span class="badge-step" data-s="gift">Tahap 1</span>
    <button class="giftbox" id="giftbox" onclick="openGiftBox()" aria-label="Buka kado"><span class="gb-body"></span><span class="gb-rib"></span><span class="gb-lid"></span></button>
    <h2>Sebuah kotak misteri</h2>
    <p>Ketuk kado untuk membuka hadiah spesial untukmu.</p>
    <button class="btn-primary" onclick="openGiftBox()">Buka kotak hadiah 🔓</button>
  </div>
</section>

<section id="s-quiz" class="gift-section">
  <div class="glass-card">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
      <span class="badge-step" data-s="quiz" style="margin:0">Tahap 2</span>
      <span id="quiz-progress" style="font-size:12px;color:var(--muted)"></span>
    </div>
    <h2 class="q-title" id="quiz-question"></h2>
    <div id="quiz-options" style="margin-top:15px"></div>
    <div id="quiz-feedback" class="hidden" role="status" aria-live="polite"></div>
  </div>
</section>

<!-- GALERI: satu-satunya halaman yang boleh digulir ke bawah -->
<section id="s-gallery" class="gift-section">
  <div class="glass-card">
    <span class="badge-step" data-s="gallery">Tahap 3</span>
    <h2 class="text-center">Galeri kenangan kita 📸</h2>
    <div class="polaroid-grid" id="polaroid-gallery"></div>
    <button class="btn-primary" onclick="go('letter')">Baca surat spesial ➔</button>
  </div>
</section>

<section id="s-letter" class="gift-section">
  <div class="glass-card">
    <span class="badge-step" data-s="letter">Tahap 4</span>
    <h2 class="text-center">Surat dari hati 💌</h2>
    <div class="envelope" id="envelope" onclick="openEnvelope()" role="button" tabindex="0" aria-label="Buka amplop surat" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();openEnvelope()}">
      <div class="env-body"></div><div class="env-flap"></div><div class="env-seal">💌</div>
    </div>
    <p class="text-center env-hint" id="env-hint">Ketuk amplop untuk membuka surat</p>
    <div class="letter-paper hidden" id="secret-letter-content"></div>
    <p class="type-hint hidden" id="type-hint">Ketuk surat untuk melewati ⏭</p>
    <button class="btn-primary hidden" id="btn-letter-next" onclick="go('game')">Lanjut main game 🎮</button>
  </div>
</section>

<!-- GAME PUZZLE FOTO -->
<section id="s-game" class="gift-section">
  <div class="glass-card text-center">
    <span class="badge-step" data-s="game">Tahap 5</span>
    <h2 id="game-heading">Puzzle Kenangan 🧩</h2>
    <p class="pz-lead" id="g-intro-text"></p>
    <div class="pz-stats"><span>Langkah <b id="pz-moves">0</b></span><span>Waktu <b id="pz-time">0:00</b></span></div>
    <div class="pz-board" id="pz-board" aria-label="Papan puzzle foto">
      <div class="pz-preview hidden" id="pz-preview"></div>
      <div class="pz-intro" id="g-intro">
        <div class="pz-intro-in">
          <p>Susun potongan foto ini sampai utuh kembali</p>
          <button type="button" class="btn-primary" id="g-start" disabled>Mulai menyusun</button>
        </div>
      </div>
    </div>
    <div class="pz-tools">
      <button type="button" class="btn-ghost" id="pz-peek">👁 Intip foto</button>
      <button type="button" class="btn-ghost" id="pz-shuffle">🔀 Acak ulang</button>
    </div>
    <button type="button" class="gskip" onclick="go('candle')">Lewati puzzle</button>
  </div>
</section>

<!-- TIUP LILIN -->
<section id="s-candle" class="gift-section">
  <div class="glass-card text-center">
    <span class="badge-step" data-s="candle">Tahap 6</span>
    <div class="stage" id="stage">
      <div id="stars"></div>
      <div class="cake">
        <div class="candles" id="candles"></div>
        <div class="layer l2"></div><div class="layer l1"></div><div class="plate"></div>
        <div class="cake-name" id="cake-name"></div>
      </div>
    </div>
    <h2 id="cake-title">Tiup lilin ulang tahunmu!</h2>
    <p id="cake-subtitle">Cukup satu tiupan: ketuk lilin atau tombol tiup, atau nyalakan mikrofon lalu tiup sekali, semua lilin padam sekaligus.</p>
    <div class="candle-dots" id="candle-dots"></div>
    <div class="toast" id="toast" role="status"></div>
    <button id="btn-blow" class="btn-primary" type="button" onclick="blow()">💨 Tiup semua lilin</button>
    <button id="btn-mic" class="btn-ghost" onclick="startMic()">🎤 Tiup lewat mikrofon</button>
    <button id="btn-next" class="btn-primary hidden" onclick="go('finale')">✨ Buka kejutan puncak ➔</button>
  </div>
</section>

<!-- GRAND FINALE: layar 1 = ucapan ulang tahun, layar 2 = hadiah voucher -->
<section id="s-finale" class="gift-section">
  <div class="glass-card text-center">

    <div id="fin-a" class="fin-panel">
      <div class="icon-box pulse">🎂</div>
      <span class="badge">Epilog</span>
      <h1 id="finale-title"></h1>
      <p class="finale-greet" id="finale-greeting"></p>
      <p id="finale-message"></p>
      <button class="btn-primary hidden" id="btn-fin-next" type="button" onclick="showGiftPanel()">🎁 Buka hadiahmu</button>
    </div>

    <div id="fin-b" class="fin-panel hidden">
      <div id="gift-area" class="gift-area">
        <p class="gift-intro" id="gift-intro"></p>
        <button class="giftbox" id="gift-teaser" type="button" onclick="openVoucherGift()" aria-label="Buka hadiah ulang tahun"><span class="gb-body"></span><span class="gb-rib"></span><span class="gb-lid"></span></button>
        <p id="gift-hint">Ketuk kado untuk membuka hadiahmu 🎁</p>
        <div class="voucher hidden" id="voucher">
          <div class="v-label">🎁 HADIAH ULANG TAHUN</div>
          <div class="v-title" id="v-title"></div>
          <div class="v-value" id="v-value"></div>
          <div class="v-div"></div>
          <p class="v-note" id="v-note"></p>
          <div class="v-meta">
            <button type="button" class="v-code hidden" id="v-code" onclick="copyVoucherCode()" aria-label="Salin kode voucher"></button>
            <span class="v-until hidden" id="v-until"></span>
          </div>
        </div>
      </div>
    </div>

    <div id="fin-actions" class="hidden">
      <a id="whatsapp-btn" href="#" target="_blank" rel="noopener" class="btn-primary" style="background:#25d366;box-shadow:0 10px 25px rgba(37,211,102,.3);margin-bottom:8px">💬 Balas pesan ke pengirim via WhatsApp</a>
      <div class="act-row">
        <button type="button" class="btn-ghost" id="btn-card-save" onclick="saveCard(false)">💌 Simpan kartu ucapan</button>
        <button type="button" class="btn-ghost hidden" id="btn-card-share" onclick="saveCard(true)">📤 Bagikan</button>
      </div>
      <button class="btn-ghost" onclick="location.reload()">🔄 Ulangi kejutan</button>
    </div>

  </div>
</section>

</main>

<script>
// ===== KONFIGURASI (dari database lewat Blade; Js::from membuat teks aman dari karakter khusus / XSS) =====
const cfg = {{ \Illuminate\Support\Js::from($js) }};

// Lilin angka mengikuti umur (field "age"); tanpa umur dipakai 3 lilin biasa
const AGE_DIGITS = (cfg.age && cfg.age > 0 && cfg.age < 1000) ? String(cfg.age).split('') : null;
const TOTAL = AGE_DIGITS ? AGE_DIGITS.length : 3;
const HAS_PHOTOS = cfg.photos.length > 0;
const HAS_QUIZ = cfg.quiz.length > 0;
const ORDER = ['opening', 'gift', 'quiz', 'gallery', 'letter', 'game', 'candle', 'finale'];
let current = 'opening', extinguished = 0, quizIdx = 0, wrongTries = 0, audio = null, mic = null, finished = false, musicWanted = false, micUntil = 0, blowing = false;
const $ = id => document.getElementById(id);
// Tahap yang benar-benar tampil (kuis & galeri dilewati bila tidak ada isinya)
const STEPS = ORDER.slice(1, -1).filter(n => (n !== 'gallery' || HAS_PHOTOS) && (n !== 'quiz' || HAS_QUIZ));
const reduceMotion = () => matchMedia('(prefers-reduced-motion:reduce)').matches;
// Mode ringan: HP dengan CPU/RAM kecil mendapat efek lebih sedikit supaya tetap mulus
const LITE = (navigator.hardwareConcurrency || 8) <= 4 || (navigator.deviceMemory || 8) <= 3;
if (LITE) document.documentElement.classList.add('lite');

function shuffle(a) {
  for (let i = a.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [a[i], a[j]] = [a[j], a[i]]; }
  return a;
}
// Urutan pilihan kuis diacak; jawaban benar ditandai ok (selalu indeks 0 dari server)
cfg.quiz.forEach(q => { q.items = shuffle(q.options.map((t, i) => ({t, ok: i === 0}))); });

// ===== KADO TERKUNCI: hitung mundur memakai jam server (bukan jam perangkat) =====
function startLock() {
  $('s-opening').classList.remove('active'); $('s-lock').classList.add('active');
  current = 'lock'; document.body.dataset.stage = 'lock';
  $('lk-text').innerText = `Kado spesial dari ${cfg.senderName} untuk ${cfg.recipientName} akan terbuka pada`;
  $('lk-date').innerText = cfg.unlockLabel;
  const skew = cfg.serverNow - Date.now(), pad = n => String(n).padStart(2, '0');
  const tick = () => {
    const left = cfg.unlockAt - (Date.now() + skew);
    if (left <= 0) {
      clearInterval(t);
      ['d', 'h', 'm', 's'].forEach(k => $('cd-' + k).innerText = '0');
      $('lk-title').innerText = 'Waktunya tiba! 🎉';
      $('lk-note').innerText = 'Kadonya sudah bisa dibuka.';
      $('lk-open').classList.remove('hidden'); confetti1(); return;
    }
    const sec = Math.floor(left / 1000);
    $('cd-d').innerText = Math.floor(sec / 86400);
    $('cd-h').innerText = pad(Math.floor(sec % 86400 / 3600));
    $('cd-m').innerText = pad(Math.floor(sec % 3600 / 60));
    $('cd-s').innerText = pad(sec % 60);
  };
  const t = setInterval(tick, 500); tick();
}

// ===== KARTU UCAPAN: dibuat di browser (canvas), bisa disimpan atau dibagikan =====
function initShare() {
  try {
    const f = new File(['x'], 'a.png', {type: 'image/png'});
    if (navigator.canShare && navigator.canShare({files: [f]})) $('btn-card-share').classList.remove('hidden');
  } catch (e) {}
}
async function makeCard() {
  const W = 1080, H = 1350, c = document.createElement('canvas'); c.width = W; c.height = H;
  const x = c.getContext('2d'), ac = /^#[0-9a-f]{6}$/i.test(cfg.accent || '') ? cfg.accent : '#e06d75';
  const rgba = a => `rgba(${parseInt(ac.slice(1, 3), 16)},${parseInt(ac.slice(3, 5), 16)},${parseInt(ac.slice(5, 7), 16)},${a})`;
  try {
    await Promise.all(['italic 600 60px "Cormorant Garamond"', 'italic 500 40px "Cormorant Garamond"', '700 100px Caveat', '700 20px "Plus Jakarta Sans"'].map(f => document.fonts.load(f)));
  } catch (e) {}
  // latar lembut + cahaya aksen
  let g = x.createLinearGradient(0, 0, W, H); g.addColorStop(0, '#fff8f0'); g.addColorStop(.55, '#fdecec'); g.addColorStop(1, '#f8dfe3');
  x.fillStyle = g; x.fillRect(0, 0, W, H);
  g = x.createRadialGradient(W * .9, 0, 0, W * .9, 0, 760); g.addColorStop(0, rgba(.28)); g.addColorStop(1, rgba(0)); x.fillStyle = g; x.fillRect(0, 0, W, H);
  g = x.createRadialGradient(0, H, 0, 0, H, 760); g.addColorStop(0, 'rgba(232,201,143,.55)'); g.addColorStop(1, 'rgba(232,201,143,0)'); x.fillStyle = g; x.fillRect(0, 0, W, H);
  // hati & kilau acak (selalu sama untuk nama yang sama)
  let seed = [...(cfg.recipientName + cfg.senderName)].reduce((a, ch) => (a * 31 + ch.charCodeAt(0)) >>> 0, 7);
  const rnd = () => (seed = (seed * 1664525 + 1013904223) >>> 0) / 4294967296;
  x.textAlign = 'center'; x.textBaseline = 'middle';
  for (let i = 0; i < 30; i++) { x.font = `${22 + rnd() * 46}px serif`; x.fillStyle = rgba(.07 + rnd() * .12); x.fillText(['♥', '✦', '♡'][i % 3], rnd() * W, rnd() * H); }
  // bingkai ganda
  const rr = (x0, y0, w, h, r) => { x.beginPath(); x.moveTo(x0 + r, y0); x.arcTo(x0 + w, y0, x0 + w, y0 + h, r); x.arcTo(x0 + w, y0 + h, x0, y0 + h, r); x.arcTo(x0, y0 + h, x0, y0, r); x.arcTo(x0, y0, x0 + w, y0, r); x.closePath(); };
  x.strokeStyle = rgba(.4); x.lineWidth = 3; rr(44, 44, W - 88, H - 88, 40); x.stroke();
  x.strokeStyle = rgba(.18); x.lineWidth = 1.5; rr(66, 66, W - 132, H - 132, 28); x.stroke();
  const fit = (txt, tpl, size, maxW) => { let sz = size; for (; sz > 30; sz -= 4) { x.font = tpl.replace('{s}', sz); if (x.measureText(txt).width <= maxW) break; } x.font = tpl.replace('{s}', sz); };
  const spaced = (t, cx, y, sp) => {
    const ch = [...t], ws = ch.map(k => x.measureText(k).width), tot = ws.reduce((a, b) => a + b, 0) + sp * (ch.length - 1);
    let px = cx - tot / 2; x.textAlign = 'left'; ch.forEach((k, i) => { x.fillText(k, px, y); px += ws[i] + sp; }); x.textAlign = 'center';
  };
  // kicker + ornamen
  x.fillStyle = '#b08445'; x.font = '700 22px "Plus Jakarta Sans", sans-serif'; spaced('A BIRTHDAY STORY', W / 2, 170, 7);
  x.strokeStyle = 'rgba(176,132,69,.5)'; x.lineWidth = 2; x.beginPath(); x.moveTo(W / 2 - 230, 222); x.lineTo(W / 2 - 34, 222); x.moveTo(W / 2 + 34, 222); x.lineTo(W / 2 + 230, 222); x.stroke();
  x.fillStyle = ac; x.font = '34px serif'; x.fillText('♥', W / 2, 224);
  // judul + nama
  x.fillStyle = '#3d2c31'; fit('Selamat Ulang Tahun', 'italic 600 {s}px "Cormorant Garamond", Georgia, serif', 100, 860); x.fillText('Selamat Ulang Tahun', W / 2, 330);
  let y = 330;
  if (cfg.age) { y = 410; x.fillStyle = ac; x.font = 'italic 500 58px "Cormorant Garamond", Georgia, serif'; x.fillText(`ke-${cfg.age}`, W / 2, y); }
  x.fillStyle = ac; fit(cfg.recipientName, '700 {s}px Caveat, cursive', 200, 860); x.fillText(cfg.recipientName, W / 2, y + 150);
  // pesan
  const text = (cfg.finale || '').trim(), words = text.replace(/\n+/g, ' \n ').split(/\s+/), maxW = 820, lines = []; let cur = '';
  x.font = 'italic 500 44px "Cormorant Garamond", Georgia, serif';
  words.forEach(w => {
    if (w === '\n') { lines.push(cur); cur = ''; return; }
    const t = cur ? cur + ' ' + w : w;
    if (x.measureText(t).width > maxW && cur) { lines.push(cur); cur = w; } else cur = t;
  });
  if (cur) lines.push(cur);
  const MAXL = 7, shown = lines.slice(0, MAXL); if (lines.length > MAXL) shown[MAXL - 1] = shown[MAXL - 1].replace(/\s*\S*$/, '') + '…';
  x.fillStyle = '#5c4a50'; x.font = 'italic 500 44px "Cormorant Garamond", Georgia, serif';
  const top = y + 290; shown.forEach((ln, i) => x.fillText(ln, W / 2, top + i * 62));
  // penutup
  x.fillStyle = ac; fit('— ' + cfg.senderName, '700 {s}px Caveat, cursive', 72, 760); x.fillText('— ' + cfg.senderName, W / 2, H - 190);
  if (cfg.giftTitle) { x.fillStyle = '#7d6a71'; x.font = '600 20px "Plus Jakarta Sans", sans-serif'; spaced(cfg.giftTitle.toUpperCase().slice(0, 40), W / 2, H - 118, 4); }
  return c;
}
async function saveCard(share) {
  const btn = $(share ? 'btn-card-share' : 'btn-card-save'), old = btn.innerText;
  btn.disabled = true; btn.innerText = 'Menyiapkan kartu…';
  const back = t => { btn.innerText = t; setTimeout(() => { btn.innerText = old; btn.disabled = false; }, 1800); };
  try {
    const c = await makeCard(), blob = await new Promise(res => c.toBlob(res, 'image/png'));
    if (!blob) throw new Error('blob');
    const slug = (cfg.recipientName || 'kamu').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'kamu';
    const name = `kartu-ulang-tahun-${slug}.png`, file = new File([blob], name, {type: 'image/png'});
    if (share && navigator.canShare && navigator.canShare({files: [file]})) {
      try { await navigator.share({files: [file], title: 'Kartu ulang tahun', text: `Dari ${cfg.senderName} 💖`}); back('Terkirim ✓'); }
      catch (e) { btn.innerText = old; btn.disabled = false; }   // dibatalkan pengguna
      return;
    }
    const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = name;
    document.body.appendChild(a); a.click(); a.remove(); setTimeout(() => URL.revokeObjectURL(a.href), 4000);
    back('Tersimpan ✓');
  } catch (e) { back('Gagal, coba lagi'); }
}

// ===== LAYAR LOADING: memuat font & foto lebih dulu, lalu tirai terbelah =====
function runLoader() {
  const L = $('loader'); if (!L) return;
  $('ld-name').innerText = cfg.recipientName;
  const bar = $('ld-bar'), pct = $('ld-pct'), msg = $('ld-msg');
  const msgs = ['Menyiapkan panggung…', 'Merapikan kenangan…', 'Menyalakan lilin…', 'Hampir siap…'];
  const urls = cfg.photos.slice(0, 6).map(p => p.url);
  const total = urls.length + 1, t0 = performance.now(), MIN = reduceMotion() ? 300 : 2600;
  let done = 0, shown = 0, closed = false;
  const bump = () => { done++; };
  urls.forEach(u => { const im = new Image(); im.onload = im.onerror = bump; im.src = u; });
  (document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve()).then(bump, bump);
  (function tick() {
    const el = performance.now() - t0;
    const real = el > 6500 ? 1 : done / total;                 // jangan menunggu selamanya bila ada foto yang macet
    shown += (Math.min(real, el / MIN) - shown) * .12;
    bar.style.width = (shown * 100).toFixed(1) + '%';
    pct.innerText = Math.min(100, Math.round(shown * 100)) + '%';
    msg.innerText = msgs[Math.min(msgs.length - 1, Math.floor(shown * msgs.length))];
    if (shown > .995 && !closed) {
      closed = true; pct.innerText = '100%';
      setTimeout(() => {
        L.classList.add('out');
        document.body.classList.remove('is-loading');
        const s = $('s-' + current); s.classList.remove('active'); void s.offsetWidth; s.classList.add('active');   // ulangi animasi masuk adegan pertama
        setTimeout(() => L.remove(), 1700);
      }, 350);
      return;
    }
    requestAnimationFrame(tick);
  })();
}

document.addEventListener('DOMContentLoaded', () => {
  runLoader();
  if (cfg.locked) startLock();
  const wt = $('welcome-title'); wt.innerText = 'Happy Birthday,';
  const nm = document.createElement('span'); nm.className = 'name-script'; nm.innerText = `${cfg.recipientName}! 🌸`;
  wt.append(document.createElement('br'), nm);
  $('welcome-subtitle').innerText = cfg.welcome;
  if (cfg.giftTitle) $('badge-welcome').innerText = cfg.giftTitle;
  $('lbl-sender').innerText = cfg.senderName;
  $('lbl-recipient').innerText = cfg.recipientName;
  $('secret-letter-content').innerText = `${cfg.letter}\n\n— ${cfg.senderName}`;
  buildFinale();
  $('g-intro-text').innerText = `Ketuk potongan di sebelah petak kosong untuk menggesernya. Susun fotonya untuk lanjut ke kejutan dari ${cfg.senderName}.`;

  // Nomor tahap menyesuaikan: kuis/galeri dilewati bila kosong
  // Penamaan bab ala buku/film + subtitle di ujung tiap bab
  const ROMAN = ['I','II','III','IV','V','VI','VII'];
  const CH = {gift: 'Kotak Misteri', quiz: 'Tebak Rasa', gallery: 'Kenangan', letter: 'Surat', game: 'Puzzle', candle: 'Harapan'};
  const CAP = {gift: 'Ada sesuatu yang menunggumu di dalam…', quiz: 'Seberapa dalam kamu mengenalku?', gallery: 'Potongan kenangan yang tak ingin kulupa.', letter: 'Kata-kata yang lama kusimpan untukmu.', game: 'Susun lagi, potongan demi potongan.', candle: 'Pejamkan mata, buat satu harapan.'};
  document.querySelectorAll('.badge-step[data-s]').forEach(b => {
    const k = b.dataset.s, i = STEPS.indexOf(k);
    if (i > -1) b.innerText = `Bab ${ROMAN[i]} · ${CH[k] || ''}`;
    const card = b.closest('.glass-card');
    if (card && CAP[k]) { const c = document.createElement('div'); c.className = 'film-cap'; c.innerText = CAP[k]; card.appendChild(c); }
  });
  try { $('mast-date').innerText = new Date().toLocaleDateString('id-ID', {day: 'numeric', month: 'long', year: 'numeric'}); } catch (e) {}

  audio = initMusic();
  if (HAS_QUIZ) initQuiz();
  initGallery(); initStars(); initGame(); initPetals(); initProgress(); initCandles(); initShare();
});

function go(name) {
  if (name === 'quiz' && !HAS_QUIZ) name = 'gallery';
  if (name === 'gallery' && !HAS_PHOTOS) name = 'letter';
  const prev = $(`s-${current}`);
  if (prev && current !== name) {
    if (reduceMotion()) prev.classList.remove('active');
    else { prev.classList.add('leaving'); setTimeout(() => prev.classList.remove('active', 'leaving'), 320); }
  }
  if (current === 'candle') stopMic();
  if (current === 'game') running = false;
  current = name;
  document.body.dataset.stage = name;
  const sec = $(`s-${name}`);
  sec.classList.add('active');
  sec.scrollTop = 0; const cd = sec.querySelector('.glass-card'); if (cd) cd.scrollTop = 0;
  window.scrollTo(0, 0);
  // Musik TIDAK dijeda di tahap mana pun; tombol melayang selalu tersedia setelah layar pembuka
  $('audio-control').classList.toggle('hidden', name === 'opening');
  updateProgress(name);
  if (name === 'finale') { document.body.classList.remove('dark-blackout'); celebrate(); fireworks(); launchBalloons(); revealFinale(); }
  else if (name === 'game') prepareGame();
  else if (name === 'gift') confetti1();
}
function confetti1() {
  if (typeof confetti === 'function') confetti({particleCount: LITE ? 50 : 80, spread: 70, origin: {y: .6}, colors: ['#e06d75', '#f7a8b8', '#ffccd5', '#ffffff']});
}
function celebrate() {
  if (typeof confetti !== 'function') return;
  const end = Date.now() + 1800, colors = ['#e06d75','#f7a8b8','#ffd24a','#ffffff'], n = LITE ? 2 : 3;
  (function f(){
    confetti({particleCount: n, angle: 60, spread: 60, origin: {x: 0, y: .8}, colors});
    confetti({particleCount: n, angle: 120, spread: 60, origin: {x: 1, y: .8}, colors});
    if (Date.now() < end) requestAnimationFrame(f);
  })();
}
function openGiftBox() {
  const g = $('giftbox');
  if (g.classList.contains('open')) return;
  g.classList.add('open'); confetti1();
  setTimeout(() => go('quiz'), reduceMotion() ? 0 : 900);
}

// Ketukan pertama = izin browser untuk memutar suara, jadi musik dimulai di sini (hanya sekali)
function startExperience(withMusic) {
  if (withMusic) { musicWanted = true; startPlayback(); }
  go('gift');
}

// ===== HATI MELAYANG DI LATAR (ringan: tanpa blur, jumlah dikurangi) =====
function initPetals() {
  const wrap = $('petals'), icons = ['♥', '✦', '♡', '✿'], count = LITE ? 0 : 10;
  for (let i = 0; i < count; i++) {
    const s = document.createElement('span'); s.className = 'petal'; s.textContent = icons[i % icons.length];
    const sz = 10 + Math.random() * 26, far = sz < 18;   // kecil = jauh (lambat), besar = dekat
    s.style.cssText = `left:${Math.random() * 100}%;font-size:${sz}px;animation-duration:${far ? 22 + Math.random() * 12 : 12 + Math.random() * 8}s;animation-delay:${-Math.random() * 20}s`;
    wrap.appendChild(s);
  }
}

// ===== MUSIK ROMANTIS BAWAAN (dibuat langsung di browser, tanpa file; berputar tanpa henti) =====
function createSynth() {
  let ctx, master, bus, timer, nextT = 0, step = 0, playing = false, vol = 1;
  const EIGHTH = 60 / 68 / 2;
  const chords = [
    [146.83,[293.66,369.99,440,587.33]], [110,[277.18,329.63,440,554.37]],
    [123.47,[293.66,369.99,493.88,587.33]], [92.5,[277.18,369.99,440,554.37]],
    [98,[293.66,392,493.88,587.33]], [146.83,[293.66,369.99,440,587.33]],
    [98,[293.66,392,493.88,587.33]], [110,[277.18,329.63,440,554.37]]
  ];
  const pat = [0,1,2,3,2,1,2,1];
  function tone(f, t, dur, g, att = .01, harm = .25) {
    const e = ctx.createGain(), o = ctx.createOscillator(), o2 = ctx.createOscillator(), h = ctx.createGain();
    o.frequency.value = f; o2.frequency.value = f * 2; h.gain.value = harm;
    e.gain.setValueAtTime(0, t);
    e.gain.linearRampToValueAtTime(g, t + att);
    e.gain.exponentialRampToValueAtTime(.0001, t + dur);
    o.connect(e); o2.connect(h); h.connect(e); e.connect(bus);
    o.start(t); o2.start(t); o.stop(t + dur + .1); o2.stop(t + dur + .1);
  }
  function schedule() {
    while (nextT < ctx.currentTime + .4) {
      const [bass, tones] = chords[Math.floor(step / 8) % chords.length], k = step % 8;
      if (k === 0) { tone(bass, nextT, 3, .2, .02, .1); tones.slice(0, 3).forEach(f => tone(f / 2, nextT, 3.4, .035, .5, 0)); }
      tone(tones[pat[k]], nextT, 1.8, k === 0 ? .15 : .1);
      nextT += EIGHTH; step++;
    }
  }
  function build() {
    ctx = new (window.AudioContext || window.webkitAudioContext)();
    master = ctx.createGain(); master.gain.value = 0; master.connect(ctx.destination);
    bus = ctx.createGain(); bus.connect(master);
    const d = ctx.createDelay(1), fb = ctx.createGain(), lp = ctx.createBiquadFilter();
    d.delayTime.value = .34; fb.gain.value = .38; lp.type = 'lowpass'; lp.frequency.value = 2400;
    bus.connect(d); d.connect(lp); lp.connect(fb); fb.connect(d); lp.connect(master);
  }
  return {
    kind: 'synth',
    // dianggap "jeda" juga bila browser menangguhkan audio (mis. layar terkunci di iPhone)
    get paused() { return !playing || (ctx && ctx.state !== 'running'); },
    set volume(v) { vol = v; if (master) master.gain.setTargetAtTime(playing ? v * .9 : 0, ctx.currentTime, .1); },
    play() {
      if (!ctx) build();
      return ctx.resume().then(() => {
        if (playing) return;
        playing = true; nextT = ctx.currentTime + .1;
        master.gain.setTargetAtTime(vol * .9, ctx.currentTime, .3);
        timer = setInterval(schedule, 100);
      });
    },
    pause() {
      playing = false; clearInterval(timer);
      if (master) master.gain.setTargetAtTime(0, ctx.currentTime, .15);
    }
  };
}

// ===== LAGU DEFAULT & DEMO: YouTube (pemutar tersembunyi, kualitas video dibuat minimal supaya hemat CPU) =====
function createYouTube() {
  let player = null, ready = false, state = -1, vol = 100, pending = false, dead = false;
  // YouTube gagal dimuat / video tidak bisa di-embed -> pindah ke musik bawaan
  const fail = () => {
    if (dead) return; dead = true;
    try { if (player && player.destroy) player.destroy(); } catch (e) {}
    audio = createSynth(); if (musicWanted) startPlayback();
  };
  window.onYouTubeIframeAPIReady = () => {
    player = new YT.Player('yt-player', {
      width: 200, height: 200, videoId: cfg.youtubeId,
      playerVars: {playsinline: 1, controls: 0, disablekb: 1, fs: 0, rel: 0, modestbranding: 1, iv_load_policy: 3, origin: location.origin},
      events: {
        onReady: () => {
          ready = true;
          try { player.setPlaybackQuality('tiny'); player.setVolume(vol); } catch (e) {}
          if (pending) player.playVideo();
        },
        onStateChange: e => {
          state = e.data;
          if (state === 0) { player.seekTo(0); player.playVideo(); }   // lagu diulang dari awal bila selesai
          setPlayingUI(state === 1 || state === 3);
        },
        onError: fail
      }
    });
  };
  const sc = document.createElement('script');
  sc.src = 'https://www.youtube.com/iframe_api'; sc.async = true; sc.onerror = fail;
  document.body.appendChild(sc);
  setTimeout(() => { if (!ready) fail(); }, 9000);
  return {
    kind: 'youtube',
    get paused() { return !(ready && (state === 1 || state === 3)); },
    set volume(v) { vol = Math.round(v * 100); if (ready) { try { player.setVolume(vol); } catch (e) {} } },
    play() { if (!ready) { pending = true; return Promise.resolve(); } player.playVideo(); return Promise.resolve(); },
    pause() { pending = false; if (ready) player.pauseVideo(); }
  };
}

function initMusic() {
  // Lagu dari link Spotify (bila customer mengisi song_url). Catatan: embed Spotify hanya memutar cuplikan 30 detik bila penonton belum login Spotify.
  // Lagu dimulai SEKALI di layar pembuka. Tidak ada pemutaran ulang otomatis (termasuk setelah tiup lilin / mode mikrofon).
  if (cfg.spotifyTrackId) {
    let ctrl = null, isPaused = true, started = false, lastPos = 0, dur = 0;
    const adapter = {
      kind: 'spotify',
      get paused() { return isPaused; },
      // Embed Spotify tidak menyediakan kontrol volume, jadi tidak ada yang bisa dilakukan di sini.
      // Lagu tidak pernah dijeda atau dinyalakan ulang oleh mode mikrofon.
      set volume(v) {},
      // play() Spotify = mulai dari AWAL; resume() = lanjut dari posisi terakhir. Karena itu setelah lagu pernah main, selalu pakai resume().
      play() {
        if (!ctrl) return Promise.reject();
        if (started) { if (dur && lastPos >= dur - 1000) ctrl.seek(0); ctrl.resume(); } else { ctrl.play(); started = true; }
        return Promise.resolve();
      },
      pause() { if (ctrl) ctrl.pause(); }
    };
    const fallback = () => { if (ctrl) return; audio = createSynth(); if (musicWanted) startPlayback(); };   // Spotify gagal dimuat -> musik bawaan
    window.onSpotifyIframeApiReady = api => {
      api.createController($('spotify-embed'), {uri:'spotify:track:' + cfg.spotifyTrackId, width:'100%', height:80}, c => {
        ctrl = c; $('spotify-wrap').classList.remove('hidden');
        c.addListener('playback_update', e => {
          const d = e.data || {};
          isPaused = !!d.isPaused; dur = d.duration || dur;
          if (!isPaused) { started = true; lastPos = d.position || 0; }
          setPlayingUI(!isPaused);
          // Bila sistem HP menjeda lagu saat mikrofon aktif (bukan pengguna), lanjutkan dari posisi terakhir, BUKAN dari awal.
          if (isPaused && started && musicWanted && dur && lastPos < dur - 1500 && (mic || Date.now() < micUntil)) {
            setTimeout(() => { if (ctrl && isPaused && musicWanted) { ctrl.seek(Math.floor(lastPos / 1000)); ctrl.resume(); } }, 350);
          }
        });
      });
    };
    const sc = document.createElement('script');
    sc.src = 'https://open.spotify.com/embed/iframe-api/v1'; sc.async = true;
    sc.onerror = fallback;
    document.body.appendChild(sc);
    setTimeout(fallback, 9000);
    return adapter;
  }
  // Tanpa link Spotify: lagu default YouTube (cadangan: musik romantis bawaan)
  if (cfg.youtubeId) return createYouTube();
  return createSynth();
}

function setPlayingUI(on) {
  $('audio-text').innerText = on ? 'Jeda musik' : 'Putar musik';
  $('mini-vinyl').style.animation = on ? 'spin 2s linear infinite' : 'none';
  $('vinyl-element').classList.toggle('playing', on);
  $('vinyl-status').innerText = on ? '🎶 Memutar lagu romantis...' : '⏸️ Dijeda. Ketuk piringan untuk memutar lagi';
}
function startPlayback() {
  return Promise.resolve(audio.play()).then(() => setPlayingUI(true))
    .catch(() => { $('vinyl-status').innerText = '⚠️ Lagu belum siap. Coba ketuk piringan sekali lagi.'; });
}
function toggleAudio() {
  if (audio.paused) { musicWanted = true; startPlayback(); }
  else { musicWanted = false; audio.pause(); setPlayingUI(false); }
}
// Musik bawaan & YouTube disambung otomatis bila browser menangguhkannya (tab disembunyikan, layar terkunci).
// Lagu Spotify TIDAK PERNAH diputar ulang otomatis; pemutaran ulang hanya lewat tombol musik / piringan.
function resumeIfWanted() {
  if (musicWanted && audio && (audio.kind === 'synth' || audio.kind === 'youtube') && audio.paused) startPlayback();
}
document.addEventListener('visibilitychange', () => { if (!document.hidden) resumeIfWanted(); });
document.addEventListener('pointerdown', resumeIfWanted, {passive: true});

// ===== POLES TAMBAHAN =====
function initProgress() {
  const p = $('progress');
  STEPS.forEach(() => p.appendChild(document.createElement('i')));
}
function updateProgress(name) {
  const p = $('progress'), idx = STEPS.indexOf(name);
  p.classList.toggle('hidden', idx < 0);
  [...p.children].forEach((c, i) => c.classList.toggle('on', i <= idx));
}

// Surat dalam amplop + efek mengetik (ketuk kertas untuk melewati)
let typer = null;
function openEnvelope() {
  const e = $('envelope');
  if (e.classList.contains('open')) return;
  e.classList.add('open'); $('env-hint').classList.add('hidden');
  setTimeout(() => {
    e.classList.add('hidden');
    const l = $('secret-letter-content'); l.classList.remove('hidden');
    typeLetter(l, `${cfg.letter}\n\n— ${cfg.senderName}`);
  }, reduceMotion() ? 0 : 800);
}
function typeLetter(el, text) {
  const nxt = $('btn-letter-next'), hint = $('type-hint');
  clearTimeout(typer);
  const done = () => { clearTimeout(typer); el.onclick = null; el.innerText = text; hint.classList.add('hidden'); nxt.classList.remove('hidden'); };
  if (reduceMotion()) { done(); return; }
  // Satu huruf per ketukan, pelan seperti diketik tangan. Surat yang sangat panjang dipercepat sedikit (maks. sekitar 35 detik).
  const chars = Array.from(text), base = Math.max(28, Math.min(55, 32000 / chars.length));
  let i = 0; el.innerText = ''; el.onclick = done; hint.classList.remove('hidden');
  (function step() {
    i++; el.innerText = chars.slice(0, i).join(''); el.scrollTop = el.scrollHeight;
    if (i >= chars.length) { done(); return; }
    const c = chars[i - 1];
    const pause = /[.!?]/.test(c) ? 380 : c === ',' ? 180 : c === '\n' ? 320 : 0;   // jeda napas di tanda baca dan ganti baris
    typer = setTimeout(step, base + pause);
  })();
}

// Lightbox galeri
function openLightbox(p) { $('lb-img').src = p.url; $('lb-cap').innerText = p.caption || ''; $('lightbox').classList.remove('hidden'); }
function closeLightbox() { $('lightbox').classList.add('hidden'); }
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeLightbox(); });

// Kue: lilin (angka bila ada umur) + nama penerima
function initCandles() {
  const wrap = $('candles');
  for (let i = 0; i < TOTAL; i++) {
    const b = document.createElement('button');
    b.className = 'candle' + (AGE_DIGITS ? ' num' : '');
    b.setAttribute('aria-label', `Tiup lilin ${i + 1}`); b.onclick = () => blow();
    b.innerHTML = '<div class="flame"></div><div class="smoke"></div><div class="wick"></div>'
      + (AGE_DIGITS ? `<div class="numbody">${AGE_DIGITS[i]}</div>` : '<div class="stick"></div>');
    wrap.appendChild(b);
    const d = document.createElement('span'); d.className = 'dot'; $('candle-dots').appendChild(d);
  }
  $('btn-blow').innerText = '💨 Tiup semua lilin';
  $('cake-name').innerText = cfg.recipientName;
}

// ===== GRAND FINALE: layar 1 = ucapan, layar 2 = hadiah voucher =====
function buildFinale() {
  const v = cfg.voucher;
  $('finale-title').innerText = `SELAMAT ULANG TAHUN${cfg.age ? ' KE-' + cfg.age : ''}! 🎂`;
  $('finale-greeting').innerText = `Untuk ${cfg.recipientName} tersayang: semoga panjang umur, sehat selalu, bahagia tanpa henti, dan semua harapan baikmu satu per satu jadi nyata.`;
  $('finale-message').innerText = cfg.finale;

  const wb = $('whatsapp-btn');
  if (!cfg.whatsappNumber) wb.classList.add('hidden');
  else {
    wb.href = `https://wa.me/${cfg.whatsappNumber}?text=${encodeURIComponent(cfg.whatsappMessage)}`;
    if (v) wb.innerText = '🎁 Klaim hadiah via WhatsApp';   // tombol aksi baru muncul setelah kado dibuka
  }
  if (!v) return;

  $('gift-intro').innerText = `Dan ini hadiah ulang tahunmu dari ${cfg.senderName} 🎁`;
  $('v-title').innerText = v.title;
  const val = $('v-value'); if (v.value) val.innerText = v.value; else val.classList.add('hidden');
  const note = $('v-note'); if (v.note) note.innerText = v.note; else note.classList.add('hidden');
  if (v.code) { const c = $('v-code'); c.innerText = `Kode: ${v.code}`; c.classList.remove('hidden'); }
  if (v.until) { const u = $('v-until'); u.innerText = `Berlaku s/d ${v.until}`; u.classList.remove('hidden'); }
}
function revealFinale() {
  const el = $('finale-message');
  const words = cfg.finale.match(/\S+\s*/g) || [];
  let wait = 300;
  if (reduceMotion()) el.innerText = cfg.finale;
  else {
    el.innerText = '';
    words.forEach((w, i) => {
      const s = document.createElement('span'); s.className = 'fw'; s.innerText = w;
      s.style.animationDelay = (.4 + i * .12) + 's'; el.appendChild(s);
    });
    wait = (.4 + words.length * .12) * 1000 + 500;
  }
  // Setelah ucapan selesai: ada voucher -> tombol menuju layar hadiah; tanpa voucher -> tombol aksi langsung muncul
  setTimeout(() => {
    if (cfg.voucher) $('btn-fin-next').classList.remove('hidden');
    else $('fin-actions').classList.remove('hidden');
  }, wait);
}
function showGiftPanel() {
  $('fin-a').classList.add('hidden');
  $('fin-b').classList.remove('hidden');
  confetti1();
}
function openVoucherGift() {
  const t = $('gift-teaser');
  if (t.classList.contains('open')) return;
  t.classList.add('open'); confetti1();
  setTimeout(() => {
    t.classList.add('hidden'); $('gift-hint').classList.add('hidden'); $('gift-intro').classList.add('hidden');
    $('voucher').classList.remove('hidden');
    $('fin-actions').classList.remove('hidden');
    celebrate();
  }, reduceMotion() ? 0 : 800);
}
function copyVoucherCode() {
  const c = $('v-code'), code = cfg.voucher && cfg.voucher.code;
  if (!code) return;
  const ok = () => { c.innerText = 'Tersalin ✓'; setTimeout(() => { c.innerText = `Kode: ${code}`; }, 1600); };
  if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(code).then(ok).catch(() => {});
  else ok();
}
function launchBalloons() {
  if (reduceMotion() || LITE) return;
  const wrap = $('balloons'), cols = ['#ff6b81', '#ffd27d', '#9ad0ff', '#c8b6f0', '#8fe3b0'];
  wrap.innerHTML = '';
  for (let i = 0; i < 8; i++) {
    const b = document.createElement('i'); b.className = 'balloon';
    b.style.cssText = `left:${5 + Math.random() * 90}%;background:${cols[i % cols.length]};animation-duration:${7 + Math.random() * 5}s;animation-delay:${Math.random() * 2.5}s;--s:${(.7 + Math.random() * .6).toFixed(2)}`;
    wrap.appendChild(b);
  }
}
function fireworks() {
  if (typeof confetti !== 'function' || reduceMotion() || LITE) return;
  let n = 0;
  const t = setInterval(() => {
    confetti({particleCount: 40, startVelocity: 28, spread: 360, ticks: 70, gravity: .7, decay: .92, scalar: .9,
      origin: {x: .15 + Math.random() * .7, y: .15 + Math.random() * .35}, colors: ['#ff6b81', '#ffd27d', '#ffffff', '#9ad0ff']});
    if (++n >= 4) clearInterval(t);
  }, 420);
}

// ===== KUIS =====
function initQuiz() {
  const q = cfg.quiz[quizIdx];
  wrongTries = 0;
  $('quiz-progress').innerHTML = cfg.quiz.map((_, k) => `<i class="qd${k < quizIdx ? ' done' : k === quizIdx ? ' now' : ''}"></i>`).join('');
  $('quiz-progress').setAttribute('aria-label', `Pertanyaan ${quizIdx + 1} dari ${cfg.quiz.length}`);
  $('quiz-question').innerText = q.question;
  const fb = $('quiz-feedback'); fb.className = 'hidden'; fb.innerHTML = '';
  const box = $('quiz-options'); box.innerHTML = '';
  q.items.forEach(item => {
    const b = document.createElement('button');
    b.type = 'button'; b.className = 'btn-primary quiz-opt'; b.innerText = item.t;
    b.onclick = () => answer(item, q, b);
    box.appendChild(b);
  });
}
function answer(item, q, btn) {
  const fb = $('quiz-feedback');
  fb.className = '';
  if (item.ok) {
    confetti1(); btn.classList.add('right');
    document.querySelectorAll('.quiz-opt').forEach(b => b.disabled = true);
    fb.classList.add('ok'); fb.innerHTML = '';
    fb.append(`✅ ${q.feedback}`, document.createElement('br'));
    const n = document.createElement('button');
    n.type = 'button'; n.className = 'btn-primary'; n.style.marginTop = '12px';
    n.innerText = quizIdx + 1 < cfg.quiz.length ? 'Pertanyaan berikutnya ➔' : 'Lanjut ➔';
    n.onclick = () => { quizIdx++; quizIdx < cfg.quiz.length ? initQuiz() : go('gallery'); };
    fb.appendChild(n);
  } else {
    wrongTries++;
    btn.classList.add('wrong'); btn.disabled = true;
    fb.classList.add('bad');
    fb.innerText = wrongTries > 1 ? '❌ Masih belum tepat, pikirkan lagi pelan-pelan ya 🤔' : '❌ Belum tepat, coba pilihan yang lain ya!';
  }
}

// ===== GALERI =====
function initGallery() {
  const wrap = $('polaroid-gallery');
  cfg.photos.forEach((p, idx) => {
    const item = document.createElement('div'); item.className = 'polaroid-item'; item.style.setProperty('--i', idx);
    const tape = document.createElement('span'); tape.className = 'tape'; item.appendChild(tape);
    item.onclick = () => openLightbox(p);
    const img = document.createElement('img'); img.src = p.url; img.alt = p.caption || 'Foto kenangan'; img.loading = 'lazy'; img.decoding = 'async';
    img.onerror = () => { const f = document.createElement('div'); f.className = 'photo-fallback'; f.innerText = '💖'; img.replaceWith(f); };
    item.appendChild(img);
    if (p.caption) {
      const cap = document.createElement('div'); cap.className = 'polaroid-caption'; cap.innerText = p.caption;
      item.appendChild(cap);
    }
    wrap.appendChild(item);
  });
}

// ===== GAME PUZZLE FOTO (geser potongan ke petak kosong; tile diposisikan absolut, tanpa grid) =====
let running = false;
const PZ = {n: Math.max(3, Math.min(4, cfg.game.size || 3)), cells: [], els: [], empty: 0, moves: 0, sec: 0, timer: null, img: '', r: 1, ready: false, peekT: 0};
let ac = null;
function sfx(f, d = .15, type = 'sine', v = .12, f2) {
  try {
    ac = ac || new (window.AudioContext || window.webkitAudioContext)();
    const o = ac.createOscillator(), g = ac.createGain(), t = ac.currentTime;
    o.type = type; o.frequency.setValueAtTime(f, t);
    if (f2) o.frequency.exponentialRampToValueAtTime(f2, t + d);
    g.gain.setValueAtTime(v, t); g.gain.exponentialRampToValueAtTime(.0001, t + d);
    o.connect(g); g.connect(ac.destination); o.start(); o.stop(t + d);
  } catch (e) {}
}
// Gambar cadangan (dibuat di browser) bila tidak ada foto / foto gagal dimuat
function pzArt() {
  const c = document.createElement('canvas'); c.width = c.height = 600; const x = c.getContext('2d');
  const pr = (getComputedStyle(document.documentElement).getPropertyValue('--primary') || '#e06d75').trim();
  const g = x.createLinearGradient(0, 0, 600, 600); g.addColorStop(0, '#2b1230'); g.addColorStop(.6, pr); g.addColorStop(1, '#f3d9a6');
  x.fillStyle = g; x.fillRect(0, 0, 600, 600);
  x.textAlign = 'center'; x.textBaseline = 'middle'; x.fillStyle = 'rgba(255,255,255,.22)';
  for (let i = 0; i < 14; i++) { x.font = (30 + (i * 37) % 50) + 'px serif'; x.fillText('♥', (i * 97) % 600, (i * 151) % 600); }
  x.fillStyle = '#fff'; x.font = 'italic 600 54px Georgia, serif'; x.fillText('Happy Birthday', 300, 250);
  x.fillStyle = '#ffe3a6'; x.font = '700 92px "Caveat", cursive'; x.fillText(cfg.recipientName.slice(0, 14), 300, 360);
  return c.toDataURL('image/jpeg', .9);
}
function pzPick() {
  return new Promise(res => {
    const load = u => { const im = new Image(); im.onload = () => res({url: u, r: (im.naturalWidth / im.naturalHeight) || 1}); im.onerror = () => { const a = pzArt(); res({url: a, r: 1}); }; im.src = u; };
    if (!cfg.photos.length) { load(pzArt()); return; }
    load(cfg.photos[Math.floor(Math.random() * cfg.photos.length)].url);
  });
}
function pzFmt(s) { return `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`; }
function pzPaint() {
  const b = $('pz-board'), n = PZ.n, B = b.clientWidth; if (!B) return;
  const t = B / n, iw = PZ.r >= 1 ? B * PZ.r : B, ih = PZ.r >= 1 ? B : B / PZ.r, ox = (iw - B) / 2, oy = (ih - B) / 2;
  const done = b.classList.contains('done'), pad = done ? 0 : 2;
  PZ.els.forEach((el, id) => {
    const col = id % n, row = Math.floor(id / n), i = el.firstChild;
    i.style.backgroundImage = `url("${PZ.img}")`;
    i.style.backgroundSize = `${iw}px ${ih}px`;
    i.style.backgroundPosition = `${-(col * t + ox - pad)}px ${-(row * t + oy - pad)}px`;
  });
}
function pzPlace(id) {
  const n = PZ.n, pos = PZ.cells.indexOf(id), el = PZ.els[id];
  el.style.left = (pos % n) * 100 / n + '%'; el.style.top = Math.floor(pos / n) * 100 / n + '%';
}
function pzBuild() {
  const b = $('pz-board'), n = PZ.n, N = n * n;
  PZ.els.forEach(e => e.remove()); PZ.els = [];
  b.classList.remove('done');
  for (let id = 0; id < N; id++) {
    const el = document.createElement('div'); el.className = 'pz-tile'; el.setAttribute('role', 'button');
    el.setAttribute('aria-label', `Potongan ${id + 1}`);
    el.style.width = el.style.height = 100 / n + '%';
    el.appendChild(document.createElement('i'));
    el.onclick = () => pzMove(PZ.cells.indexOf(id));
    b.appendChild(el); PZ.els.push(el);
  }
  PZ.els[N - 1].classList.add('gap');
  pzShuffle(); pzPaint();
}
function pzNeighbors(pos) {
  const n = PZ.n, r = Math.floor(pos / n), c = pos % n, a = [];
  if (r > 0) a.push(pos - n); if (r < n - 1) a.push(pos + n); if (c > 0) a.push(pos - 1); if (c < n - 1) a.push(pos + 1);
  return a;
}
function pzShuffle() {
  const N = PZ.n * PZ.n;
  PZ.cells = Array.from({length: N}, (_, i) => i); PZ.empty = N - 1;
  let prev = -1;
  for (let k = 0; k < N * 40 || PZ.cells.every((v, i) => v === i); k++) {   // gerakan acak yang sah = pasti bisa diselesaikan
    const opts = pzNeighbors(PZ.empty).filter(p => p !== prev), p = opts[Math.floor(Math.random() * opts.length)];
    PZ.cells[PZ.empty] = PZ.cells[p]; PZ.cells[p] = N - 1; prev = PZ.empty; PZ.empty = p;
  }
  PZ.els.forEach((_, id) => pzPlace(id));
  PZ.moves = 0; PZ.sec = 0; $('pz-moves').innerText = '0'; $('pz-time').innerText = '0:00';
}
function pzMove(pos) {
  if (!running || pos < 0 || !pzNeighbors(PZ.empty).includes(pos)) return;
  const N = PZ.n * PZ.n, id = PZ.cells[pos];
  PZ.cells[PZ.empty] = id; PZ.cells[pos] = N - 1; PZ.empty = pos;
  pzPlace(id); PZ.moves++; $('pz-moves').innerText = PZ.moves;
  sfx(420 + (PZ.moves % 5) * 40, .08, 'triangle', .07);
  if (navigator.vibrate) navigator.vibrate(8);
  if (PZ.cells.every((v, i) => v === i)) pzSolved();
}
function pzSolved() {
  running = false; clearInterval(PZ.timer);
  const b = $('pz-board'); b.classList.add('done'); PZ.els[PZ.n * PZ.n - 1].classList.remove('gap'); pzPaint();
  [523, 659, 784, 1047].forEach((f, i) => setTimeout(() => sfx(f, .5, 'triangle', .14), i * 140));
  if (typeof confetti === 'function') confetti({particleCount: LITE ? 80 : 120, spread: 100, origin: {y: .55}, colors: ['#e6c789', '#ffffff', '#ff6b81', '#c8b6f0']});
  $('g-intro-text').innerText = `Puzzle selesai dalam ${PZ.moves} langkah! 🎉`;
  setTimeout(() => { if (current === 'game') go('candle'); }, 2200);
}
function pzStart() {
  if (!PZ.ready) return;
  $('g-intro').classList.add('hidden'); running = true;
  clearInterval(PZ.timer);
  PZ.timer = setInterval(() => { if (running) { PZ.sec++; $('pz-time').innerText = pzFmt(PZ.sec); } }, 1000);
}
function initGame() {
  // resize dibatasi (debounce) supaya tidak menghitung ulang puzzle berkali-kali saat layar berubah ukuran
  let rz = 0; window.addEventListener('resize', () => { clearTimeout(rz); rz = setTimeout(pzPaint, 120); });
  window.addEventListener('keydown', e => {
    if (current !== 'game' || !running) return;
    const n = PZ.n, em = PZ.empty, c = em % n;
    const src = {ArrowLeft: c < n - 1 ? em + 1 : -1, ArrowRight: c > 0 ? em - 1 : -1, ArrowUp: em + n, ArrowDown: em - n}[e.key];
    if (src !== undefined && src >= 0 && src < n * n) { e.preventDefault(); pzMove(src); }
  });
  $('g-start').onclick = pzStart;
  $('pz-shuffle').onclick = () => { if (!PZ.ready) return; pzShuffle(); if (!running && $('g-intro').classList.contains('hidden')) pzStart(); };
  $('pz-peek').onclick = () => {
    const p = $('pz-preview'); p.classList.remove('hidden'); clearTimeout(PZ.peekT);
    PZ.peekT = setTimeout(() => p.classList.add('hidden'), 2000);
  };
}
function prepareGame() {
  running = false; clearInterval(PZ.timer);
  $('g-start').disabled = true; PZ.ready = false;
  $('g-intro').classList.remove('hidden'); $('pz-preview').classList.add('hidden');
  pzPick().then(p => {
    PZ.img = p.url; PZ.r = p.r; PZ.ready = true;
    $('g-intro').style.backgroundImage = `linear-gradient(rgba(10,6,14,.1),rgba(10,6,14,.72)),url("${p.url}")`;
    $('pz-preview').style.backgroundImage = `url("${p.url}")`;
    pzBuild(); $('g-start').disabled = false;
  });
}

// ===== TIUP LILIN =====
function initStars() {
  const wrap = $('stars'), count = LITE ? 12 : 20;
  for (let i = 0; i < count; i++) {
    const s = document.createElement('span'); s.className = 'star';
    s.style.cssText = `left:${Math.random()*96}%;top:${Math.random()*70}%;--d:${(Math.random()*2.4).toFixed(2)}s`;
    wrap.appendChild(s);
  }
}
function toast(t) { $('toast').innerText = t; }

function blow() {
  // Satu tiupan (ketukan lilin, tombol tiup, atau tiupan lewat mikrofon) memadamkan SEMUA lilin sekaligus
  if (finished || blowing) return;
  blowing = true;
  const stage = $('stage'), dots = document.querySelectorAll('.dot');
  const lit = [...document.querySelectorAll('.candle:not(.out)')], gap = reduceMotion() ? 0 : 110;
  stage.classList.remove('wind'); void stage.offsetWidth; stage.classList.add('wind');
  $('cake-title').innerText = 'Fuuuh! 🌬️';
  lit.forEach((c, k) => setTimeout(() => {      // padam berurutan dengan jeda singkat supaya terlihat tertiup angin
    c.classList.add('out'); extinguished++;
    if (dots[extinguished - 1]) dots[extinguished - 1].classList.add('off');
    stage.style.setProperty('--lit', Math.max(0, TOTAL - extinguished) / TOTAL);
    if (extinguished >= TOTAL) finish();
  }, k * gap));
}

function finish() {
  finished = true; stopMic();
  document.body.classList.add('dark-blackout');
  $('stage').classList.add('dark');
  $('btn-blow').classList.add('hidden'); $('btn-mic').classList.add('hidden'); $('candle-dots').classList.add('hidden'); toast('');
  $('cake-title').innerText = 'Buat permintaan... 🌠';
  $('cake-subtitle').innerText = 'Pejamkan mata dan ucapkan satu harapan dalam hati.';
  setTimeout(() => {
    $('cake-title').innerText = `Selamat ulang tahun, ${cfg.recipientName}! 🌸`;
    $('cake-subtitle').innerText = cfg.voucher ? 'Semoga harapanmu terkabul. Masih ada hadiah terakhir menunggumu.' : 'Semoga harapanmu terkabul. Masih ada satu kejutan terakhir.';
    $('btn-next').classList.remove('hidden');
    try { celebrate(); } catch (e) {}
  }, 2400);
}

async function startMic() {
  if (mic || finished) return;
  try {
    const stream = await navigator.mediaDevices.getUserMedia({audio: {echoCancellation: false, noiseSuppression: false, autoGainControl: false}});   // tanpa pemrosesan suara: volume lagu di HP tidak ikut ditekan
    const ctx = new (window.AudioContext || window.webkitAudioContext)();
    const an = ctx.createAnalyser(); an.fftSize = 512;
    ctx.createMediaStreamSource(stream).connect(an);
    mic = {stream, ctx}; const buf = new Uint8Array(an.fftSize); let lastBlow = 0;
    if (audio) audio.volume = .2;   // musik bawaan & YouTube dipelankan; lagu Spotify dibiarkan berjalan apa adanya (tidak dijeda / diputar ulang)
    $('btn-mic').innerText = '🎤 Mikrofon aktif, tiup sekarang!';
    toast('Tiup ke arah mikrofon ponselmu 💨');
    (function loop() {
      if (!mic) return;
      an.getByteTimeDomainData(buf);
      let s = 0; for (const v of buf) { const d = (v - 128) / 128; s += d * d; }
      const now = performance.now();
      // ambang sedikit lebih tinggi bila lagu (Spotify/YouTube) sedang terdengar, supaya musik tidak dikira tiupan
      const thr = (audio && audio.kind !== 'synth' && !audio.paused) ? .3 : .2;
      if (Math.sqrt(s / buf.length) > thr && now - lastBlow > 900) { lastBlow = now; blow(); }
      requestAnimationFrame(loop);
    })();
  } catch (e) {
    toast('Mikrofon tidak bisa dipakai. Ketuk lilin saja ya 😊');
  }
}
function stopMic() {
  if (!mic) return;
  mic.stream.getTracks().forEach(t => t.stop()); mic.ctx.close(); mic = null;
  micUntil = Date.now() + 3000;   // beberapa detik setelah mikrofon mati, jeda paksa dari sistem masih dilanjutkan dari posisi terakhir
  if (audio) audio.volume = 1;    // musik bawaan & YouTube kembali ke volume penuh
}
</script>
</body>
</html>