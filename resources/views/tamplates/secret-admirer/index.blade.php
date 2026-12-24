{{--
    TEMPLATE PENERIMA: Film Tentang Kita — Love Confession (slug: secret-admirer)
    Lokasi: resources/views/templates/secret-admirer/index.blade.php

    Alur (satu layar penuh per tahap, tanpa scroll):
      Tiket > Poster "Kamu & Aku" > Genre > Soundtrack > Hitung mundur (lampu padam) > Trailer (clues)
      > Adegan + foto > Blooper > Ulasan > Kredit > Pasca-kredit (confession) > Klimaks > Epilog (balasan)

    Cahaya bioskop (class di <body>):
      tanpa class = lampu menyala (tiket, poster, genre, soundtrack, epilog)
      l-out       = gelap total (hitung mundur)
      l-film      = gelap + spotlight di tengah + berkas proyektor (trailer sampai klimaks)
      Lampu menyala lagi saat tombol jawaban di klimaks ditekan.

    Variabel: $personalization atau $website (model/stdClass/array). Semua opsional.
    Field custom_fields: nickname, clues, confession, reveal_photo, reply_mood, extras, theme_color,
    song_url (Spotify atau YouTube; kosong/tidak valid = YouTube default), unlock_at, unlock_timezone,
    reply_options, proposal_question (opsional).
    Kunci waktu: sebelum unlock_at, server hanya mengirim halaman tersegel; isi tidak ikut dikirim.
--}}
@php
    use Carbon\Carbon;

    $src = $personalization ?? (isset($website) ? (data_get($website, 'personalization') ?? $website) : null);
    $get = fn ($key, $default = null) => $src === null ? $default : (data_get($src, $key) ?? $default);
    $decode = function ($v) {
        for ($i = 0; $i < 3 && is_string($v); $i++) { $v = json_decode($v, true); }
        return is_array($v) ? $v : (is_object($v) ? (array) $v : []);
    };
    $txt = fn ($v, $d = '') => is_string($v) && trim($v) !== '' ? trim($v) : $d;

    $cfg = $decode($get('component_configs', []));
    $cf  = $decode($cfg['custom_fields'] ?? []);

    $demoCf = [
        'nickname'   => 'Kamu',
        'clues'      => ['Kita sering bertemu tanpa sengaja.', 'Aku selalu tersenyum saat kamu lewat.', 'Namaku ada di balik semua kejutan ini.'],
        'confession' => "Sudah lama aku ingin bilang ini.\nAku menyukaimu, dengan cara yang sederhana dan tulus.",
        'reply_mood' => 'romantic',
        'extras'     => ['hearts', 'confetti'],
        'theme_color'=> '#ff7aa2',
    ];
    $isDemo = empty($cf['clues']) && empty($cf['confession']);
    if ($isDemo) { $cf = array_merge($demoCf, array_filter($cf, fn ($v) => $v !== null && $v !== '' && $v !== [])); }

    $senderRaw     = $txt($get('sender_name', ''));
    $senderGiven   = $senderRaw !== '';
    $senderName    = $senderGiven ? $senderRaw : 'Pengagum Rahasia';
    $recipientName = $txt($get('recipient_name', ''), 'Kamu');
    $giftTitle     = $get('gift_title');
    $messageText   = $get('message_content', $isDemo ? 'Terima kasih sudah menonton sampai akhir.' : null);

    $toUrl = function ($path) {
        $p = trim((string) $path);
        if ($p === '') return null;
        if (preg_match('#^(https?:)?//|^data:|^/#i', $p)) return $p;
        $p = preg_replace('#^(public/|storage/)#', '', ltrim($p, '/'));
        return asset('storage/' . $p);
    };
    $rawGallery = $get('media_gallery') ?? $get('gallery_photos') ?? ($cf['gallery_photos'] ?? []);
    $gallery = collect($decode($rawGallery))->filter(fn ($v) => is_string($v))->map($toUrl)->filter()->values()->all();
    // Halaman demo: foto contoh (SVG) agar kredit, kenangan, dan potret pengirim tetap terlihat
    $demoImg = function ($c1, $c2, $glyph, $label) {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="1000" viewBox="0 0 800 1000"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="' . $c1 . '"/><stop offset="1" stop-color="' . $c2 . '"/></linearGradient></defs><rect width="800" height="1000" fill="url(#g)"/><text x="400" y="560" font-size="340" text-anchor="middle" fill="rgba(255,255,255,.75)">' . $glyph . '</text><text x="400" y="900" font-size="64" text-anchor="middle" fill="rgba(255,255,255,.9)" font-family="Georgia,serif" font-style="italic">' . $label . '</text></svg>';
        return 'data:image/svg+xml;utf8,' . rawurlencode($svg);
    };
    $demoSets = [
        'recap_photos'    => [['#8b4a6b', '#f2c26b', '&#9829;', 'Kamu &amp; Aku'], ['#2d1b69', '#ff6b9a', '&#9733;', 'Hari pertama'], ['#0c4a5a', '#7fd1b9', '&#9790;', 'Malam itu'], ['#7a3b12', '#ffd27a', '&#9728;', 'Sore yang hangat']],
        'collage_photos'  => [['#5b2a86', '#e86f9f', '&#9835;', 'Lagu kita'], ['#1d4e5f', '#f2c26b', '&#10048;', 'Taman'], ['#7a1f45', '#ffb3c8', '&#9825;', 'Tertawa'], ['#27496d', '#a7d8de', '&#9731;', 'Hujan'], ['#5c3d2e', '#e8c39e', '&#9749;', 'Kopi']],
        'film_photos'     => [['#16323a', '#e8d4a0', '&#9992;', 'Liburan'], ['#4a1238', '#ffc46b', '&#9835;', 'Karaoke'], ['#10382c', '#f4c95d', '&#9728;', 'Piknik'], ['#3a2a5e', '#c9a0dc', '&#9829;', 'Kita']],
        'subtitle_photos' => [['#2d1b69', '#ff6b9a', '&#9829;', 'Waktu itu'], ['#0c4a5a', '#7fd1b9', '&#9733;', 'Senyummu'], ['#8b4a6b', '#f2c26b', '&#9728;', 'Hari ini']],
    ];
    if ($isDemo) { foreach ($demoSets as $k => $defs) { $demoSets[$k] = array_map(fn ($d) => $demoImg(...$d), $defs); } }
    $rawReveal   = $get('reveal_photo') ?? ($cf['reveal_photo'] ?? null);
    $revealPhoto = $rawReveal ? $toUrl(is_array($rawReveal) ? reset($rawReveal) : $rawReveal) : ($gallery[0] ?? ($isDemo ? $demoSets['recap_photos'][0] : null));
    // Foto per halaman (field berbeda). Kosong = pakai galeri umum (media_gallery); keduanya kosong = halaman dilewati.
    $listOf = function ($key) use ($get, $cf, $decode, $toUrl) {
        $v = $get($key) ?? ($cf[$key] ?? null);
        if (is_string($v) && json_decode($v) === null) { $v = [$v]; }
        return collect($decode($v))->filter(fn ($x) => is_string($x))->map($toUrl)->filter()->values()->all();
    };
    $pick = fn ($key, $max) => array_slice($listOf($key) ?: ($gallery ?: ($isDemo ? $demoSets[$key] : [])), 0, $max);
    $recap = $pick('recap_photos', 6); $collage = $pick('collage_photos', 6); $film = $pick('film_photos', 6); $sub = $pick('subtitle_photos', 3);

    $wa = preg_replace('/\D/', '', (string) ($cfg['whatsapp_number'] ?? $get('whatsapp_number', '')));
    if (str_starts_with($wa, '0')) { $wa = '62' . substr($wa, 1); } elseif (str_starts_with($wa, '8')) { $wa = '62' . $wa; }

    $mood     = $cf['reply_mood'] ?? 'romantic';
    $accent   = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($cf['theme_color'] ?? '')) ? $cf['theme_color'] : '#ff7aa2';
    $clues    = array_values(array_filter(array_map(fn ($c) => is_string($c) ? trim($c) : '', (array) ($cf['clues'] ?? []))));
    $extras   = array_values((array) ($cf['extras'] ?? []));
    $nickname = $txt($cf['nickname'] ?? '', $recipientName);
    $question = $txt($cf['proposal_question'] ?? '', 'Maukah kamu jadi bagian dari cerita berikutnya?');
    $accentRgb = implode(',', [hexdec(substr($accent, 1, 2)), hexdec(substr($accent, 3, 2)), hexdec(substr($accent, 5, 2))]);

    // Palet bioskop: tirai beludru > gedung gelap > cahaya proyektor
    $palettes = [
        'romantic' => ['#3b0f1f', '#1a0a14', '#f2c26b'],
        'playful'  => ['#4a1238', '#160b26', '#ffc46b'],
        'calm'     => ['#16323a', '#0b1a20', '#e8d4a0'],
    ];
    [$velvet, $hall, $beam] = $palettes[$mood] ?? $palettes['romantic'];

    // Lagu: demo & default = YouTube. Link Spotify dari custom_fields.song_url tetap didukung.
    $ytDefault = 'https://youtu.be/kygrxgKPLCo?si=RIckiucpSxhZRqMd';
    $spotifyParse = function (string $u) {
        $u = trim($u);
        if (preg_match('~open\.spotify\.com/(?:intl-[a-z]{2}(?:-[a-z]{2})?/)?(?:embed/)?(track|album|playlist|artist|episode|show)/([A-Za-z0-9]{10,30})~i', $u, $mm)
            || preg_match('~^spotify:(track|album|playlist|artist|episode|show):([A-Za-z0-9]{10,30})$~i', $u, $mm)) {
            return ['type' => strtolower($mm[1]), 'id' => $mm[2]];
        }
        return null;
    };
    $ytParse = function (string $u) {
        if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/))([A-Za-z0-9_-]{11})~i', trim($u), $mm)) {
            return $mm[1];
        }
        return null;
    };
    $song = $txt($cf['song_url'] ?? '') ?: $txt(data_get($cfg, 'sections.music.song_url', ''));
    $sp   = $song !== '' ? $spotifyParse($song) : null;
    $ytId = $sp ? null : ($ytParse($song) ?: $ytParse($ytDefault));
    $isYt = $ytId !== null;
    if ($isYt) {
        $spEmbed = 'https://www.youtube.com/embed/' . $ytId . '?rel=0&playsinline=1&modestbranding=1';
        $spOpen  = 'https://www.youtube.com/watch?v=' . $ytId;
    } else {
        $spEmbed = 'https://open.spotify.com/embed/' . $sp['type'] . '/' . $sp['id'] . '?utm_source=generator&theme=0';
        $spOpen  = 'https://open.spotify.com/' . $sp['type'] . '/' . $sp['id'];
    }
    $spLabel = $isYt ? 'YouTube' : 'Spotify';

    $replyDefaults = [
        'romantic' => ['Aku juga suka kamu 💗', 'Beri aku waktu ya 🌙', 'Yuk ngobrol dulu ☕'],
        'playful'  => ['Aku juga naksir kamu! 😆💘', 'Hmm, kasih aku waktu mikir ya 🤔', 'Ketemuan yuk, ngobrol langsung! 🙈'],
        'calm'     => ['Terima kasih, aku juga merasakannya 🤍', 'Beri aku waktu untuk berpikir ya', 'Mari kita bicara dulu, pelan-pelan'],
    ];
    $replyOptions = collect($decode($cf['reply_options'] ?? []))
        ->map(fn ($o) => is_array($o) ? implode(' ', $o) : (string) $o)
        ->map(fn ($o) => mb_substr(trim($o), 0, 80))->filter()->take(4)->values()->all();
    if (! $replyOptions) $replyOptions = $replyDefaults[$mood] ?? $replyDefaults['romantic'];
    $waBase  = 'https://wa.me/' . $wa . '?text='; // nomor kosong: WhatsApp membuka pilihan kontak
    $replies = array_map(fn ($o) => ['label' => $o, 'url' => $waBase ? $waBase . rawurlencode('Hai ' . $senderName . ', aku sudah menonton filmnya. ' . $o) : null], $replyOptions);

    $locked = false; $unlockTs = 0; $unlockLabel = '';
    $unlockAt = $txt($cf['unlock_at'] ?? '');
    if (! $isDemo && $unlockAt !== '') {
        try {
            $tzRaw  = $txt($cf['unlock_timezone'] ?? '', 'Asia/Jakarta');
            $tzName = in_array($tzRaw, timezone_identifiers_list(), true) ? $tzRaw : 'Asia/Jakarta';
            $u = Carbon::parse($unlockAt, $tzName);
            if ($u->isFuture()) {
                $locked = true; $unlockTs = $u->getTimestamp();
                $unlockLabel = $u->locale('id')->translatedFormat('l, d F Y · H.i') . ' ' . $u->format('T');
            }
        } catch (\Throwable $e) { $locked = false; }
    }
    $serverNowMs = (int) round(microtime(true) * 1000);

    $chapters = [['Tiket', 'Satu kursi untukmu'], ['Poster', 'Kamu & Aku'], ['Genre', 'Pilih genre']];
    if ($spEmbed)         $chapters[] = ['Soundtrack', 'Lagu pilihan'];
    $chapters[] = ['Take 1', 'Tiga, dua, satu'];
    if (count($clues))    $chapters[] = ['Trailer', 'Cuplikan adegan'];
    if (count($recap))   array_push($chapters, ['Adegan 1', 'Awal mula'], ['Recap', 'Bulan demi bulan']);
    if (count($collage)) array_push($chapters, ['Adegan 2', 'Hal-hal kecil'], ['Kolase', 'Tumpukan polaroid']);
    if (count($film))    array_push($chapters, ['Adegan 3', 'Yang belum terucap'], ['Kenangan', 'Rekaman kita']);
    if (count($sub))     $chapters[] = ['Subtitle', 'Kata di balik foto'];
    $chapters[] = ['Adegan 4', 'Sebelum lampu menyala'];
    $chapters[] = ['Blooper', 'Adegan yang dipotong'];
    $chapters[] = ['Ulasan', 'Nilai filmnya'];
    $chapters[] = ['Kredit', 'Para pemeran'];
    $chapters[] = ['Pasca-kredit', 'Adegan tersembunyi'];
    $chapters[] = ['Klimaks', 'Satu pertanyaan'];
    $chapters[] = ['Epilog', 'Jawabanmu'];

    // Kartu adegan (teks sela) dan data recap per bulan. Opsional: recap_labels, recap_captions
    $sceneHtml = fn ($no, $title, $line) => '<section class="stage" data-k="scene"><div class="inner sc" data-fit><div class="clap"><span>' . e($no) . '</span></div><h1>' . e($title) . '</h1><p class="lead">' . e($line) . '</p><button class="btn ghost arrow skip" type="button" data-next aria-label="Lewati" title="Lewati"></button></div></section>';
    $capPool = ['Awal dari semuanya', 'Mulai terbiasa', 'Makin dekat', 'Tertawa tanpa alasan', 'Diam-diam bahagia', 'Sampai hari ini'];
    $clean = fn ($v) => array_values(array_filter(array_map(fn ($x) => is_string($x) ? trim($x) : '', $decode($v))));
    $rcL = $clean($cf['recap_labels'] ?? []); $rcC = $clean($cf['recap_captions'] ?? []);
    $rcLabels = []; $rcCaps = [];
    for ($i = 0; $i < count($recap); $i++) { $rcLabels[] = $rcL[$i] ?? ('Bulan ' . ($i + 1)); $rcCaps[] = $rcC[$i] ?? $capPool[$i % count($capPool)]; }

    $payload = [
        'extras'     => $extras,
        'clues'      => count($clues),
        'recap'      => $recap,
        'collage'    => $collage,
        'film'       => $film,
        'sub'        => $sub,
        'photo'      => $revealPhoto,
        'confession' => (string) ($cf['confession'] ?? ''),
        'ps'         => $messageText ? ((string) $messageText . "\n— " . $senderName) : '',
        'chapters'   => $chapters,
        'mood'       => $mood,
        'rcLabels'   => $rcLabels,
        'rcCaps'     => $rcCaps,
        'hall'       => $hall,
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="{{ $hall }}">
    <title>{{ $locked ? 'Pesan Rahasia' : ($giftTitle ?: 'Kamu & Aku') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:ital,wght@0,600;0,800;1,600;1,800&family=Courier+Prime:wght@400;700&family=Caveat:wght@500;700&display=swap" rel="stylesheet">
    <style>
        :root { --accent: {{ $accent }}; --arg: {{ $accentRgb }}; --velvet: {{ $velvet }}; --hall: {{ $hall }}; --beam: {{ $beam }};
                --paper: #efe3cc; --ink: #f6ecd8;
                --display: 'Bodoni Moda', Georgia, serif; --mono: 'Courier Prime', 'Courier New', monospace; --hand: 'Caveat', cursive; }
        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        html, body { height: 100%; margin: 0; overflow: hidden; overscroll-behavior: none; }
        body { font-family: var(--mono); font-size: 1.05rem; color: var(--ink); -webkit-user-select: none; user-select: none; background: var(--hall); }

        /* gedung bioskop: tirai di sisi, cahaya proyektor dari atas */
        .hall { position: fixed; inset: 0; z-index: 0; pointer-events: none;
            background: linear-gradient(90deg, var(--velvet) 0, transparent 14%, transparent 86%, var(--velvet) 100%),
                        radial-gradient(ellipse 60% 70% at 50% -10%, rgba(var(--arg), .28), transparent 70%); }
        .grain { position: fixed; inset: -50%; z-index: 40; pointer-events: none; opacity: .07; will-change: transform;
            background-image: repeating-radial-gradient(circle at 17% 32%, #fff 0, #fff 1px, transparent 1px, transparent 3px); animation: grain 1s steps(4) infinite; }
        @keyframes grain { 25% { transform: translate(-3%, 2%); } 50% { transform: translate(2%, -3%); } 75% { transform: translate(3%, 3%); } }
        #fx { position: fixed; inset: 0; pointer-events: none; z-index: 50; }

        /* lampu bioskop: lapisan di atas latar (.hall, .amb), di bawah konten (.app z-index 1) */
        .blackout, .spot, .beam { position: fixed; inset: 0; z-index: 0; pointer-events: none; opacity: 0; transition: opacity 1.8s ease; will-change: opacity; }
        .blackout { background: #020104; }
        .spot { background: radial-gradient(ellipse 75% 60% at 50% 46%, transparent 0, rgba(0, 0, 0, .35) 55%, rgba(0, 0, 0, .92) 100%); }
        .beam { background: linear-gradient(180deg, rgba(var(--arg), .22), rgba(var(--arg), 0) 75%);
                clip-path: polygon(47% 0, 53% 0, 92% 100%, 8% 100%); }
        body.l-out .blackout { opacity: .93; }
        body.l-film .blackout { opacity: .45; }
        body.l-film .spot, body.l-film .beam { opacity: 1; }

        .app { position: fixed; inset: 0; z-index: 1; }
        .stage { position: absolute; inset: 0; display: none; align-items: center; justify-content: center; padding: 4.4rem 1.4rem 3.4rem; text-align: center; animation: fadeIn .6s ease both; }
        .stage.on { display: flex; }
        .stage.leaving { display: flex; pointer-events: none; animation: leaveOut .3s ease both; }
        @keyframes fadeIn { from { opacity: 0; } }
        @keyframes leaveOut { to { opacity: 0; } }
        .inner { width: 100%; max-width: 420px; transform-origin: center center; }

        .chap { position: fixed; top: 16px; left: 0; right: 0; z-index: 6; text-align: center; pointer-events: none; font-size: .8rem; opacity: .75; }
        .chap b { font-weight: 700; color: var(--beam); margin-right: .6em; }
        .dots { position: fixed; bottom: 18px; left: 0; right: 0; display: flex; gap: 5px; justify-content: center; z-index: 5; pointer-events: none; }
        .dots i { width: 8px; height: 4px; background: rgba(255, 255, 255, .22); transition: .4s; }
        .dots i.on { background: var(--beam); width: 20px; }

        h1 { font-family: var(--display); font-weight: 800; font-size: clamp(1.7rem, 7vw, 2.3rem); line-height: 1.15; margin: 0 0 12px; }
        p.lead { margin: 0 0 24px; line-height: 1.55; font-size: 1.02rem; opacity: .9; }

        .btn { position: relative; font: inherit; font-weight: 700; border: 0; cursor: pointer; padding: 14px 30px; background: var(--beam); color: #2a1008; text-decoration: none; display: inline-block; border-radius: 3px; box-shadow: 0 0 36px rgba(var(--arg), .35); transition: transform .2s; }
        .btn:active { transform: scale(.96); }
        .btn:disabled { opacity: .35; cursor: not-allowed; }
        .btn.ghost { background: transparent; color: var(--ink); border: 1px solid rgba(255, 255, 255, .4); box-shadow: none; }
        .btn.link { background: none; box-shadow: none; color: rgba(255, 255, 255, .7); text-decoration: underline; text-underline-offset: 3px; font-weight: 400; padding: 10px 14px; }
        .btn:focus-visible, .music:focus-visible, .frame:focus-visible { outline: 3px solid #ffd166; outline-offset: 3px; }

        /* 1. tiket */
        .ticket { position: relative; width: 300px; max-width: 100%; margin: 0 auto 26px; background: var(--paper); color: #3a1c12; border-radius: 6px; display: flex; text-align: left; box-shadow: 0 20px 44px rgba(0, 0, 0, .6); transform: rotate(-3deg); transition: transform .5s; }
        .ticket .main { flex: 1; padding: 18px 16px; border-right: 2px dashed rgba(58, 28, 18, .4); }
        .ticket .main small { display: block; font-size: .72rem; opacity: .7; }
        .ticket .main strong { display: block; font-family: var(--display); font-size: 1.5rem; line-height: 1.1; margin: 4px 0 8px; }
        .ticket .stub { width: 76px; padding: 18px 8px; text-align: center; font-weight: 700; transition: transform .7s cubic-bezier(.5, 0, .3, 1), opacity .7s; transform-origin: 0 100%; }
        .ticket .stub span { display: block; font-family: var(--display); font-size: 1.6rem; }
        .ticket::before, .ticket::after { content: ""; position: absolute; right: 68px; width: 16px; height: 16px; border-radius: 50%; background: var(--hall); }
        .ticket::before { top: -8px; } .ticket::after { bottom: -8px; }
        .ticket.tear { transform: rotate(-3deg) translateY(-6px); }
        .ticket.tear .stub { transform: translate(40px, 120px) rotate(24deg); opacity: 0; }

        /* 2. poster */
        .poster { border: 2px solid rgba(255, 255, 255, .5); outline: 1px solid rgba(255, 255, 255, .25); outline-offset: 5px; padding: 28px 16px 22px; margin-bottom: 22px; background: linear-gradient(180deg, rgba(var(--arg), .22), rgba(0, 0, 0, .35)); }
        .poster .tag { font-style: italic; font-size: .95rem; margin: 0 0 16px; opacity: .85; }
        .poster h1 { font-size: clamp(2.5rem, 12vw, 3.6rem); font-style: italic; margin: 0 0 12px; text-shadow: 0 0 40px rgba(var(--arg), .8); }
        .poster .by { font-size: .85rem; opacity: .75; margin: 0; }

        /* 3. trailer */
        .clap { display: inline-block; font-weight: 700; font-size: .82rem; padding: 4px 14px; margin-bottom: 14px; color: #1a0a14; background: repeating-linear-gradient(115deg, #fff 0 14px, #1a0a14 14px 28px); }
        .clap span { background: #fff; padding: 0 6px; }
        .screen { min-height: 150px; display: flex; align-items: center; justify-content: center; padding: 22px; margin: 0 0 20px; border: 1px solid rgba(255, 255, 255, .3); background: rgba(0, 0, 0, .35); box-shadow: inset 0 0 60px rgba(0, 0, 0, .6); }
        .screen p { margin: 0; font-family: var(--display); font-style: italic; font-weight: 600; font-size: 1.45rem; line-height: 1.4; animation: scene .8s ease; }
        @keyframes scene { from { opacity: 0; filter: blur(8px); } }

        /* 4. kenangan */
        .frame { position: relative; width: min(66vw, 38vh, 270px); width: min(66vw, 38svh, 270px); aspect-ratio: 3 / 4; margin: 0 auto 16px; padding: 14px 0; background: #0c0608; cursor: pointer; border-left: 1px solid #000; }
        .frame::before, .frame::after { content: ""; position: absolute; left: 0; right: 0; height: 10px; background: repeating-linear-gradient(90deg, transparent 0 6px, rgba(239, 227, 204, .85) 6px 12px); opacity: .8; }
        .frame::before { top: 2px; } .frame::after { bottom: 2px; }
        .frame img { width: 100%; height: 100%; object-fit: cover; display: block; animation: kb 6s ease-out forwards; }
        @keyframes kb { from { transform: scale(1.12); opacity: .2; } 20% { opacity: 1; } }
        .count { font-size: .82rem; opacity: .8; margin: 0 0 16px; }

        /* 5. kredit */
        .credits { height: 260px; overflow: hidden; margin-bottom: 18px; -webkit-mask-image: linear-gradient(transparent, #000 18%, #000 82%, transparent); mask-image: linear-gradient(transparent, #000 18%, #000 82%, transparent); }
        .roll { animation: roll 11s linear forwards; padding-top: 240px; }
        @keyframes roll { to { transform: translateY(-110%); } }
        .roll h2 { font-family: var(--display); font-size: 1.5rem; margin: 0 0 4px; }
        .roll p { margin: 0 0 22px; font-size: .9rem; opacity: .85; }
        .roll .face { width: 84px; height: 84px; border-radius: 50%; object-fit: cover; border: 2px solid var(--beam); display: block; margin: 0 auto 8px; }
        .roll .big { font-family: var(--display); font-weight: 800; font-size: 1.9rem; color: var(--beam); display: block; margin-bottom: 20px; }

        /* 6. pasca-kredit: teks sinematik di layar gelap, tanpa kartu kertas */
        .letter { position: relative; isolation: isolate; padding: 30px 4px 26px; margin-bottom: 18px; text-align: center; cursor: pointer; }
        .letter::before { content: ""; position: absolute; inset: -30px -20px; z-index: -1; pointer-events: none; background: radial-gradient(ellipse 70% 60% at 50% 50%, rgba(var(--arg), .2), transparent 72%); animation: glow 4s ease-in-out infinite alternate; }
        @keyframes glow { to { opacity: .55; } }
        .pk-tag { display: inline-flex; align-items: center; gap: 8px; font-size: .72rem; letter-spacing: .28em; text-transform: uppercase; opacity: .8; margin-bottom: 18px; }
        .pk-tag i { width: 8px; height: 8px; border-radius: 50%; background: #ff4d4d; box-shadow: 0 0 10px #ff4d4d; animation: rec 1.2s steps(2) infinite; }
        @keyframes rec { 50% { opacity: .2; } }
        .letter h2 { font-family: var(--mono); font-weight: 400; font-size: .85rem; letter-spacing: .12em; margin: 0 0 18px; color: var(--beam); opacity: .9; }
        .letter .body, .letter .ps { white-space: pre-wrap; }
        .letter .body { font-family: var(--display); font-style: italic; font-weight: 600; font-size: 1.55rem; line-height: 1.5; color: #fff6e4; text-shadow: 0 0 30px rgba(var(--arg), .55), 0 2px 10px #000; }
        .letter .ps { position: relative; margin-top: 26px; padding-top: 22px; font-family: var(--hand); font-size: 1.6rem; line-height: 1.35; color: var(--beam); text-shadow: 0 2px 8px #000; }
        .letter .ps::before { content: ""; position: absolute; top: 0; left: 50%; width: 44px; height: 1px; margin-left: -22px; background: var(--beam); opacity: .7; }
        .w { display: inline-block; white-space: nowrap; }
        .ch { opacity: 0; filter: blur(4px); transition: opacity .35s, filter .35s; } .ch.v { opacity: 1; filter: none; }

        /* 7. epilog */
        .final-heart { font-size: 3.6rem; line-height: 1; color: var(--accent); text-shadow: 0 0 34px rgba(var(--arg), .9); animation: beat 1.2s ease-in-out infinite; margin-bottom: 8px; }
        @keyframes beat { 50% { transform: scale(1.15); } }
        .row { display: flex; flex-direction: column; gap: 10px; align-items: center; }
        .reply { width: 100%; max-width: 340px; }

        /* tambahan: hitung mundur, genre, blooper, ulasan, klimaks */
        .leader { position: relative; width: 170px; height: 170px; margin: 0 auto 22px; border: 3px solid var(--ink); border-radius: 50%; display: flex; align-items: center; justify-content: center; }
        .leader::before, .leader::after { content: ""; position: absolute; background: rgba(255, 255, 255, .35); }
        .leader::before { left: 50%; top: -14px; bottom: -14px; width: 1px; } .leader::after { top: 50%; left: -14px; right: -14px; height: 1px; }
        .leader b { position: relative; z-index: 1; font-family: var(--display); font-size: 5rem; line-height: 1; }
        .msg { min-height: 1.6em; margin: 12px 0 16px; font-style: italic; }
        .pick { width: 100%; max-width: 300px; }
        .pick.sel { background: var(--beam); color: #2a1008; border-color: var(--beam); }
        .takes { text-align: left; min-height: 230px; margin-bottom: 14px; line-height: 1.55; font-size: .95rem; }
        .takes p { margin: 0 0 10px; animation: scene .5s; }
        .takes p.cut { text-decoration: line-through; opacity: .45; transition: opacity .6s; }
        .takes p.keep { color: var(--beam); font-weight: 700; }
        .stars { display: flex; justify-content: center; gap: 4px; margin-bottom: 8px; }
        .stars button { font: inherit; font-size: 2.3rem; line-height: 1; background: none; border: 0; padding: 4px 6px; cursor: pointer; color: rgba(255, 255, 255, .28); transition: transform .2s, color .2s; }
        .stars button.on { color: var(--beam); text-shadow: 0 0 18px rgba(var(--arg), .8); transform: scale(1.12); }
        .stars button:focus-visible { outline: 3px solid #ffd166; outline-offset: 2px; }
        .qrow { display: flex; gap: 14px; justify-content: center; align-items: center; flex-wrap: wrap; min-height: 80px; }
        #yesBtn { padding: 18px 44px; font-size: 1.2rem; animation: beat 1.4s ease-in-out infinite; }

        /* soundtrack & tema genre */
        .vinyl { position: relative; width: 96px; height: 96px; margin: 0 auto 14px; border-radius: 50%; background: repeating-radial-gradient(circle, #0d0d0d 0 3px, #1e1e1e 3px 5px); box-shadow: 0 10px 30px rgba(0, 0, 0, .6); animation: spin 6s linear infinite; }
        .vinyl i { position: absolute; inset: 31px; border-radius: 50%; background: var(--beam); }
        @keyframes spin { to { transform: rotate(360deg); } }
        .slot { height: 196px; margin-bottom: 16px; }
        .sheet.dock { bottom: auto; padding: 0; transform: none; transition: none; }
        /* YouTube: video 16:9, bukan strip 152px seperti Spotify */
        .sheet.yt { width: min(94vw, 340px); }
        .sheet.yt iframe { height: auto; aspect-ratio: 16 / 9; }
        .slot.yt { height: auto; aspect-ratio: 16 / 9; max-width: 340px; margin: 0 auto 44px; }
        .amb { position: fixed; inset: 0; z-index: 0; pointer-events: none; overflow: hidden; opacity: .6; }
        .amb span { position: absolute; left: 0; top: 0; will-change: transform; }
        @keyframes rise { from { transform: translateY(105vh) rotate(-10deg); } to { transform: translateY(-15vh) rotate(12deg); } }
        @keyframes fall { from { transform: translateY(-15vh) rotate(0); } to { transform: translateY(105vh) rotate(300deg); } }
        @keyframes drift { from { transform: translateX(-10vw) rotate(-8deg); } to { transform: translateX(110vw) rotate(14deg); } }
        body.g-romantis { --velvet: #8c2a5c; --beam: #ffc2d4; --arg: 255, 138, 176; background: linear-gradient(180deg, #3a1030, #7a2a58 55%, #c25a85); }
        body.g-komedi { --velvet: #5a1f8a; --beam: #ffd23f; --arg: 255, 146, 43; background: linear-gradient(160deg, #2d1b69, #d6336c 72%, #ff922b); }
        body.g-komedi h1 { font-family: var(--hand); font-weight: 700; font-size: clamp(2.2rem, 9vw, 2.9rem); }
        body.g-drama { --velvet: #0b1220; --beam: #b9c7e6; --arg: 120, 150, 210; background: linear-gradient(180deg, #05070d, #18223a 60%, #2c3a55); }
        body.g-drama h1 { font-style: italic; font-weight: 600; }
        body.g-petualangan { --velvet: #10382c; --beam: #f4c95d; --arg: 244, 201, 93; background: linear-gradient(180deg, #0c2420, #1d4a3a 58%, #8a7a3a); }

        /* kartu adegan (halus: hanya opacity + transform), recap, kolase, subtitle */
        .sc { border-top: 1px solid rgba(255, 255, 255, .35); border-bottom: 1px solid rgba(255, 255, 255, .35); padding: 26px 8px; }
        .sc .clap, .sc h1, .sc .lead { opacity: 0; will-change: transform, opacity; animation: scIn 1.1s cubic-bezier(.22, .7, .2, 1) forwards; }
        .sc h1 { letter-spacing: .1em; text-wrap: balance; animation-delay: .25s; }
        .sc .lead { animation-delay: .75s; }
        @keyframes scIn { from { opacity: 0; transform: translate3d(0, 14px, 0) scale(.98); } to { opacity: 1; transform: none; } }
        .rcmonth { font-family: var(--display); font-weight: 800; font-size: 2.4rem; line-height: 1; margin: 0 0 4px; color: var(--beam); }
        .rccap { font-style: italic; margin: 0 0 14px; opacity: .9; min-height: 1.3em; }
        .pol { width: min(60vw, 34vh, 250px); width: min(60vw, 34svh, 250px); margin: 0 auto 14px; background: #fff; padding: 8px 8px 28px; box-shadow: 0 14px 34px rgba(0, 0, 0, .55); transform: rotate(-2deg); animation: pop .6s cubic-bezier(.34, 1.4, .64, 1); cursor: pointer; }
        .pol img { display: block; width: 100%; aspect-ratio: 1; object-fit: cover; }
        @keyframes pop { from { opacity: 0; transform: rotate(7deg) scale(.8) translateY(20px); } }
        .segs { display: flex; gap: 5px; justify-content: center; margin-bottom: 14px; }
        .segs i { width: 30px; height: 4px; background: rgba(255, 255, 255, .25); overflow: hidden; }
        .segs i.done { background: var(--beam); } .segs i b { display: block; height: 100%; background: var(--beam); animation: fillb 3.8s linear forwards; }
        @keyframes fillb { from { width: 0; } to { width: 100%; } }
        .collage { position: relative; height: 350px; margin: 0 auto 14px; }
        .collage figure { position: absolute; width: 38%; margin: 0; background: #fff; padding: 6px 6px 20px; box-shadow: 0 8px 20px rgba(0, 0, 0, .5); cursor: pointer; transition: transform .45s cubic-bezier(.34, 1.4, .64, 1); }
        .collage figure::before { content: ""; position: absolute; top: -7px; left: 50%; width: 36px; height: 13px; margin-left: -18px; background: rgba(255, 226, 170, .8); }
        .collage img { display: block; width: 100%; aspect-ratio: 1; object-fit: cover; }
        .wide { background: #000; padding: 22px 0; margin-bottom: 14px; overflow: hidden; }
        .wide img { display: block; width: 100%; height: 190px; object-fit: cover; animation: kb 6s ease-out forwards; }
        .sub { min-height: 3.2em; margin: 0 0 16px; font-family: var(--display); font-style: italic; font-size: 1.2rem; line-height: 1.4; text-shadow: 0 2px 8px #000; }

        /* navigasi panah */
        .btn.arrow { width: 58px; height: 58px; padding: 0; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; }
        .btn.arrow::before { content: '→'; font-size: 1.9rem; line-height: 1; animation: nudge 1.4s ease-in-out infinite; }
        .btn.arrow:disabled::before { animation: none; }
        .btn.arrow { transition: transform .2s, opacity .5s; }
        .stage:not(.ready) .btn.arrow:not(.skip), #genreNext:disabled, #rateNext:disabled { opacity: 0; visibility: hidden; pointer-events: none; }
        .btn.arrow.skip { width: 42px; height: 42px; }
        .btn.arrow.skip::before { content: '»'; font-size: 1.5rem; animation: none; }
        @keyframes nudge { 50% { transform: translateX(5px); } }
        .nav { position: fixed; top: 10px; left: 12px; z-index: 80; width: 44px; height: 44px; border-radius: 50%; border: 1px solid rgba(255, 255, 255, .45); background: rgba(0, 0, 0, .4); color: #fff; cursor: pointer; font-size: 1.4rem; display: flex; align-items: center; justify-content: center; }
        .nav[hidden] { display: none; }
        .nav:focus-visible { outline: 3px solid #ffd166; outline-offset: 3px; }

        /* musik */
        .music { position: fixed; top: 10px; right: 12px; z-index: 80; width: 44px; height: 44px; border-radius: 50%; border: 1px solid rgba(255, 255, 255, .45); background: rgba(0, 0, 0, .4); color: #fff; cursor: pointer; font-size: 1.2rem; }
        .music.pulse::after { content: ''; position: absolute; inset: -6px; border-radius: 50%; border: 1px solid var(--beam); animation: ping 1.8s ease-out infinite; }
        @keyframes ping { from { transform: scale(.85); opacity: 1; } to { transform: scale(1.5); opacity: 0; } }
        .sheet { position: fixed; left: 50%; bottom: 0; z-index: 70; width: min(94vw, 430px); padding: 0 0 16px; text-align: center; transform: translate(-50%, calc(100% + 30px)); transition: transform .5s cubic-bezier(.2, .8, .2, 1); }
        .sheet.open { transform: translate(-50%, 0); }
        .sheet .box { padding: 6px; background: var(--beam); border-radius: 1.4rem; box-shadow: 0 20px 60px rgba(0, 0, 0, .6); }
        .sheet iframe { display: block; width: 100%; height: 152px; border: 0; border-radius: 1.1rem; background: #121212; }
        .sheet .open-sp { display: inline-block; margin-top: 10px; color: #fff; font-size: .85rem; }

        .loader { position: fixed; inset: 0; z-index: 90; display: flex; align-items: center; justify-content: center; padding: 1.5rem; text-align: center; background: var(--hall); transition: opacity .8s; }
        .loader.done { opacity: 0; pointer-events: none; }
        .loader .bar { height: 3px; background: rgba(255, 255, 255, .18); margin: 20px auto 10px; max-width: 260px; }
        .loader .bar i { display: block; height: 100%; width: 0; background: var(--beam); transition: width .2s; }

        .lock { position: fixed; inset: 0; z-index: 1; display: flex; align-items: center; justify-content: center; padding: 1.5rem; text-align: center; }
        .cd { display: flex; justify-content: center; gap: 12px; margin-top: 8px; }
        .cd div { min-width: 62px; padding: 10px 6px; border-top: 1px solid rgba(255, 255, 255, .35); border-bottom: 1px solid rgba(255, 255, 255, .35); }
        .cd b { display: block; font-family: var(--display); font-size: 1.8rem; color: var(--beam); }
        .cd span { font-size: .72rem; opacity: .85; }

        /* epilog: tirai bioskop + tiket balasan */
        .curtain { position: absolute; top: 0; bottom: 0; width: 51%; z-index: 4; pointer-events: none; background-color: var(--velvet); filter: brightness(1.7);
            background-image: repeating-linear-gradient(90deg, rgba(0, 0, 0, .4) 0 2%, transparent 2% 8%, rgba(255, 255, 255, .07) 8% 10%, transparent 10% 16%), linear-gradient(180deg, rgba(255, 255, 255, .08), rgba(0, 0, 0, .55)); }
        .curtain.l { left: 0; transform: translateX(-100%); border-right: 2px solid var(--beam); box-shadow: 10px 0 40px rgba(0, 0, 0, .6); animation: cl 1.4s ease forwards; }
        .curtain.r { right: 0; transform: translateX(100%); border-left: 2px solid var(--beam); box-shadow: -10px 0 40px rgba(0, 0, 0, .6); animation: cr 1.4s ease forwards; }
        @keyframes cl { from { transform: translateX(-100%); } to { transform: none; } }
        @keyframes cr { from { transform: translateX(100%); } to { transform: none; } }
        @keyframes clo { from { transform: none; } to { transform: translateX(-102%); } }
        @keyframes cro { from { transform: none; } to { transform: translateX(102%); } }
        .stage.open .curtain.l { animation: clo 1.6s cubic-bezier(.6, 0, .3, 1) forwards; }
        .stage.open .curtain.r { animation: cro 1.6s cubic-bezier(.6, 0, .3, 1) forwards; }
        .fin { position: absolute; left: 0; right: 0; top: 50%; z-index: 5; margin-top: -1.2rem; pointer-events: none; font-family: var(--display); font-style: italic; font-size: 2.2rem; letter-spacing: .5em; text-indent: .5em; color: var(--beam); text-shadow: 0 0 30px rgba(var(--arg), .8); opacity: 0; animation: finIn 1s ease 1.2s forwards; }
        @keyframes finIn { to { opacity: 1; } }
        @keyframes finOut { from { opacity: 1; } to { opacity: 0; } }
        .stage.open .fin { animation: finOut .5s ease forwards; }
        .choose { margin: 0 0 12px; font-size: .8rem; letter-spacing: .2em; text-transform: uppercase; opacity: .75; }
        .tickets { display: flex; flex-direction: column; gap: 12px; width: 100%; max-width: 340px; margin: 0 auto 14px; }
        .tk { position: relative; display: flex; align-items: stretch; width: 100%; padding: 0; border: 0; font: inherit; text-align: left; text-decoration: none; color: #3a1c12; background: var(--paper); border-radius: 6px; cursor: pointer; box-shadow: 0 10px 24px rgba(0, 0, 0, .5); transition: transform .25s, background .25s; }
        .tk:nth-child(odd) { transform: rotate(-1.2deg); } .tk:nth-child(even) { transform: rotate(1deg); }
        .tk:hover, .tk:active { transform: rotate(0) scale(1.03); }
        .tk:focus-visible { outline: 3px solid #ffd166; outline-offset: 3px; }
        .tk .m { flex: 1; padding: 12px 14px; border-right: 2px dashed rgba(58, 28, 18, .4); }
        .tk .m small { display: block; font-size: .66rem; letter-spacing: .08em; opacity: .65; }
        .tk .m b { display: block; margin-top: 3px; font-family: var(--display); font-size: 1.02rem; line-height: 1.3; }
        .tk .s { width: 64px; display: flex; align-items: center; justify-content: center; text-align: center; font-weight: 700; font-size: .72rem; line-height: 1.5; }
        .tk::before, .tk::after { content: ""; position: absolute; right: 56px; width: 14px; height: 14px; border-radius: 50%; background: var(--hall); }
        .tk::before { top: -7px; } .tk::after { bottom: -7px; }
        .tk.sel { background: var(--beam); transform: rotate(0) scale(1.04); }
        .soon { margin: 0 0 4px; font-size: .72rem; letter-spacing: .25em; text-transform: uppercase; opacity: .6; }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
            .grain, .amb { display: none; }
        }
    </style>
</head>
<body>
<div class="hall" aria-hidden="true"></div>
<div class="grain" aria-hidden="true"></div>
<div class="amb" id="amb" aria-hidden="true"></div>

@if ($locked)
    <main class="lock">
        <div class="inner">
            <div class="ticket" style="margin-bottom:22px"><div class="main"><small>Pemutaran perdana</small><strong>Belum dibuka</strong><small>Tiketmu sudah menunggu</small></div><div class="stub"><span>🔒</span></div></div>
            <h1>Filmnya belum tayang</h1>
            <p class="lead">Tayang perdana pada<br><strong>{{ $unlockLabel }}</strong></p>
            <div class="cd" aria-live="off">
                <div><b id="cd-d">0</b><span>Hari</span></div><div><b id="cd-h">0</b><span>Jam</span></div>
                <div><b id="cd-m">0</b><span>Menit</span></div><div><b id="cd-s">0</b><span>Detik</span></div>
            </div>
        </div>
    </main>
    <script>
    (function () {
        var target = {{ $unlockTs }} * 1000, offset = {{ $serverNowMs }} - Date.now(), done = false;
        var el = { d: document.getElementById('cd-d'), h: document.getElementById('cd-h'), m: document.getElementById('cd-m'), s: document.getElementById('cd-s') };
        function tick() {
            var left = Math.max(0, target - (Date.now() + offset)), s = Math.floor(left / 1000);
            el.d.textContent = Math.floor(s / 86400); el.h.textContent = Math.floor(s % 86400 / 3600);
            el.m.textContent = Math.floor(s % 3600 / 60); el.s.textContent = s % 60;
            if (left <= 0 && !done) { done = true; setTimeout(function () { location.reload(); }, 1200); }
        }
        tick(); setInterval(tick, 1000);
    })();
    </script>
@else
<canvas id="fx"></canvas>

{{-- lampu bioskop: urutan DOM penting (setelah .hall dan .amb, sebelum .app) --}}
<div class="blackout" aria-hidden="true"></div>
<div class="spot" aria-hidden="true"></div>
<div class="beam" aria-hidden="true"></div>

<div class="loader" id="loader" role="status" aria-live="polite">
    <div>
        <h1 style="margin-bottom:0">Kamu &amp; Aku</h1>
        <div class="bar"><i id="loadBar"></i></div>
        <p id="loadNote" style="margin:0;opacity:.8">Memutar proyektor…</p>
    </div>
</div>

<div class="chap" id="chap" aria-hidden="true"><b></b><span></span></div>
<button class="nav" id="backBtn" type="button" aria-label="Kembali" title="Kembali" hidden>←</button>

@if ($spEmbed)
    <button class="music pulse" id="musicBtn" type="button" aria-label="Putar lagu" aria-expanded="false" title="Lagu">♪</button>
    <aside class="sheet {{ $isYt ? 'yt' : '' }}" id="sheet" aria-hidden="true">
        <div class="box"><iframe title="Pemutar {{ $spLabel }}" src="{{ $spEmbed }}" allow="autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture" @if ($isYt) allowfullscreen referrerpolicy="strict-origin-when-cross-origin" @endif></iframe></div>
        <a class="open-sp" href="{{ $spOpen }}" target="_blank" rel="noopener noreferrer">Buka di {{ $spLabel }} ↗</a>
    </aside>
@endif

<div class="app" id="app">

    {{-- 1. TIKET --}}
    <section class="stage" data-k="ticket">
        <div class="inner" data-fit>
            <div class="ticket" id="ticket">
                <div class="main"><small>Pemutaran khusus untuk {{ $nickname }}</small><strong>Kamu &amp; Aku</strong><small>Satu kursi · Baris tengah</small></div>
                <div class="stub"><span>1</span>Tiket</div>
            </div>
            <h1>Ada tiket untukmu</h1>
            <p class="lead">Seseorang membuat film pendek dan kamu satu-satunya penonton. Ketuk panah untuk menyobek tiketnya.</p>
            <button class="btn arrow" type="button" data-next data-tear aria-label="Sobek tiketnya" title="Sobek tiketnya"></button>
        </div>
    </section>

    {{-- 2. POSTER --}}
    <section class="stage" data-k="poster">
        <div class="inner" data-fit>
            <div class="poster">
                <p class="tag">Sebuah kisah yang sudah lama ingin diceritakan</p>
                <h1>Kamu &amp; Aku</h1>
                <p class="by">Dibintangi {{ $nickname }} dan {{ $senderGiven ? $senderName : 'seseorang yang diam-diam mengagumimu' }}</p>
            </div>
            <button class="btn arrow" type="button" data-next aria-label="Putar filmnya" title="Putar filmnya"></button>
        </div>
    </section>

    {{-- 2c. GENRE --}}
    <section class="stage" data-k="genre">
        <div class="inner" data-fit>
            <h1>Film ini genrenya apa?</h1>
            <p class="lead">Pilih satu. Penulis naskahnya penasaran.</p>
            <div class="row">
                <button class="btn ghost pick" type="button" data-g="0">Romantis</button>
                <button class="btn ghost pick" type="button" data-g="1">Komedi</button>
                <button class="btn ghost pick" type="button" data-g="2">Drama</button>
                <button class="btn ghost pick" type="button" data-g="3">Petualangan</button>
            </div>
            <p class="msg" id="genreMsg" aria-live="polite"></p>
            <button class="btn arrow" type="button" data-next id="genreNext" disabled aria-label="Lanjut" title="Lanjut"></button>
        </div>
    </section>

    {{-- 2d. SOUNDTRACK (pemutar YouTube/Spotify) --}}
    @if ($spEmbed)
    <section class="stage" data-k="sound">
        <div class="inner" data-fit>
            <div class="vinyl" aria-hidden="true"><i></i></div>
            <h1>Soundtrack filmnya</h1>
            <p class="lead">Ketuk ▶ di pemutar supaya lagunya mengiringi sisa film.</p>
            <div class="slot {{ $isYt ? 'yt' : '' }}" id="slot"></div>
            <button class="btn arrow" type="button" data-next aria-label="Lanjut nonton" title="Lanjut nonton"></button>
        </div>
    </section>
    @endif

    {{-- 2b. HITUNG MUNDUR (lampu padam) --}}
    <section class="stage" data-k="count">
        <div class="inner" data-fit>
            <div class="leader" aria-live="polite"><b id="cdNum">3</b></div>
            <p class="lead">Lampu bioskop dipadamkan…</p>
        </div>
    </section>

    {{-- 3. TRAILER --}}
    @if (count($clues))
    <section class="stage" data-k="trailer">
        <div class="inner" data-fit>
            <div class="clap"><span id="sceneNo">Adegan 1</span></div>
            <div class="screen" id="screen" aria-live="polite"><p id="sceneText"></p></div>
            <button class="btn arrow" type="button" id="sceneBtn" aria-label="Adegan berikutnya" title="Adegan berikutnya"></button>
        </div>
    </section>
    @endif

    {{-- FOTO: adegan + recap + kolase --}}
    @if (count($recap))
    {!! $sceneHtml('Adegan 1', 'Awal mula', 'Semua cerita bagus dimulai dari hal kecil yang tidak direncanakan.') !!}

    <section class="stage" data-k="recap">
        <div class="inner" data-fit>
            <p class="rcmonth" id="rcMonth"></p>
            <p class="rccap" id="rcCap"></p>
            <div id="rcWrap" aria-live="polite"></div>
            <div class="segs" id="rcSegs"></div>
            <button class="btn arrow" type="button" id="rcBtn" aria-label="Bulan berikutnya" title="Bulan berikutnya"></button>
        </div>
    </section>

    @endif

    @if (count($collage))
    {!! $sceneHtml('Adegan 2', 'Hal-hal kecil', 'Bukan hari besar yang kuingat, tapi cara kamu tertawa di hari biasa.') !!}

    <section class="stage" data-k="collage">
        <div class="inner" data-fit>
            <h1>Tumpukan polaroid</h1>
            <div class="collage" id="collage"></div>
            <p class="count">Ketuk foto untuk membawanya ke depan.</p>
            <button class="btn arrow" type="button" data-next aria-label="Lanjut" title="Lanjut"></button>
        </div>
    </section>

    @endif

    @if (count($film))
    {!! $sceneHtml('Adegan 3', 'Yang belum terucap', 'Banyak hal ingin kukatakan. Foto-foto ini sudah menyimpan sebagian.') !!}

    {{-- 4. KENANGAN --}}
    <section class="stage" data-k="memory">
        <div class="inner" data-fit>
            <h1>Rekaman kita</h1>
            <div class="frame" id="frame" role="button" tabindex="0" aria-label="Ketuk untuk foto berikutnya"><img id="frameImg" src="{{ $film[0] }}" alt=""></div>
            <p class="count" id="memCount"></p>
            <button class="btn arrow" type="button" id="memBtn" aria-label="Foto berikutnya" title="Foto berikutnya"></button>
        </div>
    </section>

    @endif

    @if (count($sub))
    <section class="stage" data-k="sub">
        <div class="inner" data-fit>
            <div class="wide"><img id="subImg" src="{{ $sub[0] }}" alt=""></div>
            <p class="sub" id="subText" aria-live="polite"></p>
            <button class="btn arrow" type="button" data-next aria-label="Lanjut" title="Lanjut"></button>
        </div>
    </section>
    @endif

    {!! $sceneHtml('Adegan 4', 'Sebelum lampu menyala', 'Tinggal sedikit lagi. Ada beberapa hal yang sempat kusimpan di belakang layar.') !!}

    {{-- 4b. BLOOPER --}}
    <section class="stage" data-k="blooper">
        <div class="inner" data-fit>
            <h1>Adegan yang dipotong</h1>
            <div class="takes" id="takes" aria-live="polite"></div>
            <button class="btn arrow" type="button" data-next aria-label="Lanjut" title="Lanjut"></button>
        </div>
    </section>

    {{-- 4c. ULASAN --}}
    <section class="stage" data-k="rating">
        <div class="inner" data-fit>
            <h1>Bagaimana filmnya sejauh ini?</h1>
            <p class="lead">Beri bintang. Kritikus sedang mencatat.</p>
            <div class="stars" id="stars">
                @for ($i = 1; $i <= 5; $i++)<button type="button" aria-label="{{ $i }} bintang">★</button>@endfor
            </div>
            <p class="msg" id="rateMsg" aria-live="polite"></p>
            <button class="btn arrow" type="button" data-next id="rateNext" disabled aria-label="Lihat kreditnya" title="Lihat kreditnya"></button>
        </div>
    </section>

    {{-- 5. KREDIT --}}
    <section class="stage" data-k="credits">
        <div class="inner" data-fit>
            <div class="credits" aria-label="Kredit film">
                <div class="roll" id="roll">
                    <h2>Pemeran</h2>
                    <p>Penonton utama</p><span class="big">{{ $nickname }}</span>
                    @if ($revealPhoto)<img class="face" src="{{ $revealPhoto }}" alt="">@endif
                    <p>Sebagai dirinya sendiri</p><span class="big">{{ $senderName }}</span>
                    <h2>Genre</h2><p id="genreName">Romantis, tentu saja</p>
                    <h2>Sutradara</h2><p>Hati yang gugup</p>
                    <h2>Musik</h2><p>Pilihan hati {{ $senderGiven ? $senderName : 'sang pengagum' }}</p>
                    <h2>Tidak ada yang terluka</h2><p>Hanya satu yang berdebar</p>
                    <h2>Tunggu dulu…</h2><p>Masih ada satu adegan lagi</p>
                </div>
            </div>
            <button class="btn ghost arrow skip" type="button" data-next aria-label="Lewati kredit" title="Lewati kredit"></button>
        </div>
    </section>

    {{-- 6. PASCA-KREDIT --}}
    <section class="stage" data-k="post">
        <div class="inner" data-fit>
            <div class="letter" id="letter" title="Ketuk untuk menampilkan semuanya">
                <div class="pk-tag"><i></i>Adegan pasca-kredit</div>
                @if ($giftTitle)<h2>{{ $giftTitle }}</h2>@endif
                <div class="body" id="letterBody"></div>
                <div class="ps" id="letterPs" style="display:none"></div>
            </div>
            <button class="btn arrow" type="button" data-next aria-label="Satu pertanyaan terakhir" title="Satu pertanyaan terakhir"></button>
        </div>
    </section>

    {{-- 6b. KLIMAKS (lampu menyala setelah dijawab) --}}
    <section class="stage" data-k="question">
        <div class="inner" data-fit>
            <div class="final-heart">♥</div>
            <h1>{{ $question }}</h1>
            <p class="lead">Satu pertanyaan sebelum lampu menyala.</p>
            <div class="qrow">
                <button class="btn" type="button" id="yesBtn">Mau</button>
                <button class="btn ghost" type="button" id="noBtn">{{ $mood === 'playful' ? 'Nggak' : 'Beri aku waktu' }}</button>
            </div>
            <p class="msg" id="qMsg" aria-live="polite"></p>
        </div>
    </section>

    {{-- 7. EPILOG: tirai menutup lalu terbuka lagi, balasan berupa tiket --}}
    <section class="stage" data-k="final">
        <div class="curtain l" aria-hidden="true"></div>
        <div class="curtain r" aria-hidden="true"></div>
        <div class="fin" aria-hidden="true">Tamat</div>
        <div class="inner" data-fit>
            <div class="final-heart" style="font-size:2.6rem">♥</div>
            <h1>Tirai ditutup, {{ $nickname }}</h1>
            <p class="lead" id="finalLead">Terima kasih sudah menonton sampai akhir.</p>
            <p class="choose">Pilih tiket balasanmu</p>
            <div class="tickets">
                @foreach ($replies as $r)
                    @if ($r['url'])
                        <a class="tk" href="{{ $r['url'] }}" target="_blank" rel="noopener noreferrer"><span class="m"><small>Tiket balasan No. {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</small><b>{{ $r['label'] }}</b></span><span class="s">Kirim<br>➜</span></a>
                    @else
                        <button class="tk" type="button" data-say="{{ $r['label'] }}"><span class="m"><small>Tiket balasan No. {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</small><b>{{ $r['label'] }}</b></span><span class="s">Pilih<br>➜</span></button>
                    @endif
                @endforeach
            </div>
            <p id="said" style="min-height:1.4em;margin:0 0 6px" aria-live="polite"></p>
            <p class="soon">Segera tayang · Kamu &amp; Aku 2</p>
            <button class="btn link" id="replay" type="button">Putar ulang ↺</button>
        </div>
    </section>
</div>

<div class="dots" id="dots"></div>

<script>
(function () {
    var D = @json($payload);
    var accent = getComputedStyle(document.documentElement).getPropertyValue('--accent').trim() || '#ff7aa2';
    var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
    var CLUES = @json($clues);

    var stages = Array.prototype.slice.call(document.querySelectorAll('.stage'));
    var dotsEl = document.getElementById('dots'), chapEl = document.getElementById('chap'), cur = 0, creditTimer = null, tmrs = [], ans = '';
    function later(fn, ms) { tmrs.push(setTimeout(fn, ms)); }
    function lbl(b, t) { b.setAttribute('aria-label', t); b.title = t; }
    var backBtn = document.getElementById('backBtn');
    function prevIdx() { for (var i = cur - 1; i >= 0; i--) { if (['count', 'scene'].indexOf(key(i)) < 0) return i; } return -1; }
    backBtn.addEventListener('click', function () { var i = prevIdx(); if (i >= 0) { blip(330, .08); show(i); } });
    stages.forEach(function () { dotsEl.appendChild(document.createElement('i')); });

    var ac = null;
    function blip(f, d, type) {
        var AC = window.AudioContext || window.webkitAudioContext; if (!AC) return;
        try {
            ac = ac || new AC(); var o = ac.createOscillator(), g = ac.createGain(), t = ac.currentTime;
            o.type = type || 'sine'; o.frequency.value = f;
            g.gain.setValueAtTime(.0001, t); g.gain.exponentialRampToValueAtTime(.05, t + .02); g.gain.exponentialRampToValueAtTime(.0001, t + d);
            o.connect(g); g.connect(ac.destination); o.start(t); o.stop(t + d + .03);
        } catch (e) {}
    }
    function buzz(p) { try { if (navigator.vibrate) navigator.vibrate(p); } catch (e) {} }

    /* lampu bioskop: 'on' | 'out' | 'film' */
    var CINEMA = ['trailer', 'scene', 'recap', 'collage', 'memory', 'sub', 'blooper', 'rating', 'credits', 'post', 'question'];
    var themeMeta = document.querySelector('meta[name="theme-color"]');
    function lights(mode) {
        document.body.classList.toggle('l-out', mode === 'out');
        document.body.classList.toggle('l-film', mode === 'film');
        if (themeMeta) themeMeta.setAttribute('content', mode === 'on' ? D.hall : '#020104');
    }

    /* skala otomatis: isi tahap selalu muat satu layar */
    function fit() {
        stages.forEach(function (s) {
            if (!s.classList.contains('on')) return;
            var b = s.querySelector('[data-fit]'); if (!b) return;
            b.style.transform = 'none';
            var cs = getComputedStyle(s);
            var aw = s.clientWidth - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight);
            var ah = s.clientHeight - parseFloat(cs.paddingTop) - parseFloat(cs.paddingBottom);
            var sc = Math.max(.45, Math.min(1, ah / b.offsetHeight, aw / b.offsetWidth));
            b.style.transform = sc < 1 ? 'scale(' + sc + ')' : '';
        });
    }
    addEventListener('resize', fit);
    addEventListener('orientationchange', function () { setTimeout(fit, 250); });

    function key(i) { return stages[i] ? stages[i].dataset.k : ''; }
    /* tombol panah baru muncul setelah isi halaman selesai */
    function setReady(v) { var s = stages[cur]; if (s) s.classList.toggle('ready', v); }
    function show(i) {
        var prev = stages[cur], next = Math.max(0, Math.min(i, stages.length - 1));
        if (prev && prev !== stages[next] && !reduce) {
            prev.classList.add('leaving');
            setTimeout(function () { prev.classList.remove('on', 'leaving'); }, 300);
        }
        cur = next;
        stages.forEach(function (s, k) {
            if (k === cur) { s.classList.remove('leaving'); s.classList.add('on'); }
            else if (s !== prev || reduce) { s.classList.remove('on'); }
        });
        Array.prototype.forEach.call(dotsEl.children, function (d, k) { d.classList.toggle('on', k === cur); });
        backBtn.hidden = prevIdx() < 0 || key(cur) === 'count';
        var ch = D.chapters[cur] || ['', ''];
        chapEl.querySelector('b').textContent = ch[0]; chapEl.querySelector('span').textContent = ch[1];
        requestAnimationFrame(fit); setTimeout(fit, 120);

        var k = key(cur);
        setReady(['trailer', 'recap', 'memory', 'sub', 'blooper', 'post'].indexOf(k) < 0);
        lights(k === 'count' ? 'out' : (CINEMA.indexOf(k) > -1 ? 'film' : 'on'));
        clearTimeout(creditTimer); tmrs.forEach(clearTimeout); tmrs = [];
        if (k === 'ticket') { var tk = document.getElementById('ticket'); tk.classList.remove('tear'); var tb = document.querySelector('[data-tear]'); if (tb) tb.disabled = false; }
        if (k === 'trailer') startTrailer();
        if (k === 'sound') later(function () { dockSheet(true); }, 220); else dockSheet(false);
        if (k === 'count') startCount();
        if (k === 'scene') later(function () { if (key(cur) === 'scene') show(cur + 1); }, reduce ? 2500 : 5500);
        if (k === 'recap') startRecap();
        if (k === 'collage') startCollage();
        if (k === 'sub') startSub();
        if (k === 'blooper') startTakes();
        if (k === 'rating') resetRating();
        if (k === 'question') startQuestion();
        if (k === 'memory') startMemory();
        if (k === 'credits') {
            var roll = document.getElementById('roll'); roll.style.animation = 'none'; void roll.offsetWidth; roll.style.animation = '';
            creditTimer = setTimeout(function () { if (key(cur) === 'credits') show(cur + 1); }, reduce ? 4000 : 11500);
        }
        if (k === 'post') startLetter(); else stopLetter();
        if (k === 'final') { setFinal(); startFinal(); } else { stopFinal(); fx.stop(); }
    }

    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-next]');
        if (!b || b.disabled) return;
        if (b.hasAttribute('data-tear') && !reduce) {
            document.getElementById('ticket').classList.add('tear'); b.disabled = true; blip(220, .2, 'triangle'); buzz(30);
            setTimeout(function () { show(cur + 1); }, 900);
            return;
        }
        show(cur + 1);
    });

    /* musik */
    var mBtn = document.getElementById('musicBtn'), sheet = document.getElementById('sheet');
    function sheetOpen(v) {
        if (!sheet) return;
        sheet.classList.toggle('open', v); sheet.setAttribute('aria-hidden', v ? 'false' : 'true');
        mBtn.setAttribute('aria-expanded', v ? 'true' : 'false'); if (v) mBtn.classList.remove('pulse');
    }
    if (mBtn) {
        mBtn.addEventListener('click', function (e) { e.stopPropagation(); sheetOpen(!sheet.classList.contains('open')); });
        document.addEventListener('click', function (e) { if (sheet.classList.contains('open') && !e.target.closest('#sheet')) sheetOpen(false); });
    }

    /* trailer: satu petunjuk = satu adegan */
    var scene = 0, sBtn = document.getElementById('sceneBtn');
    function renderScene() {
        if (!sBtn) return;
        document.getElementById('sceneNo').textContent = 'Adegan ' + (scene + 1) + ' dari ' + CLUES.length;
        var p = document.getElementById('sceneText'), c = p.cloneNode(false); c.textContent = CLUES[scene]; p.parentNode.replaceChild(c, p);
        lbl(sBtn, scene >= CLUES.length - 1 ? 'Lanjut ke kenangan' : 'Adegan berikutnya');
        setReady(false); later(function () { setReady(true); }, reduce ? 0 : 1000);
        fit();
    }
    function startTrailer() { scene = 0; renderScene(); }
    if (sBtn) sBtn.addEventListener('click', function () {
        blip(660, .15); buzz(15);
        if (scene >= CLUES.length - 1) { show(cur + 1); return; }
        scene++; renderScene();
    });

    /* kenangan: foto bergantian seperti rol film */
    var mi = 0, mImg = document.getElementById('frameImg'), mBtn2 = document.getElementById('memBtn'), mFrame = document.getElementById('frame');
    function renderMem() {
        if (!mImg) return;
        var c = mImg.cloneNode(false); c.src = D.film[mi]; mImg.parentNode.replaceChild(c, mImg); mImg = c;
        document.getElementById('memCount').textContent = 'Kenangan ' + (mi + 1) + ' dari ' + D.film.length;
        lbl(mBtn2, mi >= D.film.length - 1 ? 'Lanjut' : 'Foto berikutnya');
        setReady(false); later(function () { setReady(true); }, reduce ? 0 : 1100);
    }
    function startMemory() { mi = 0; renderMem(); }
    function memNext() { blip(480, .1, 'triangle'); buzz(10); if (mi >= D.film.length - 1) { show(cur + 1); return; } mi++; renderMem(); }
    if (mBtn2) {
        mBtn2.addEventListener('click', memNext);
        mFrame.addEventListener('click', function () { if (mi < D.film.length - 1) memNext(); });
        mFrame.addEventListener('keydown', function (e) { if ((e.key === 'Enter' || e.key === ' ') && mi < D.film.length - 1) { e.preventDefault(); memNext(); } });
    }

    /* pasca-kredit: surat diketik */
    var lBody = document.getElementById('letterBody'), lPs = document.getElementById('letterPs'), letter = document.getElementById('letter');
    var chars = [], typeTimer = null, typedAll = false;
    function wrapText(el, text) {
        el.innerHTML = '';
        text.split('\n').forEach(function (line, li) {
            if (li > 0) el.appendChild(document.createTextNode('\n'));
            line.split(/(\s+)/).forEach(function (part) {
                if (part === '') return;
                if (/^\s+$/.test(part)) { el.appendChild(document.createTextNode(part)); return; }
                var w = document.createElement('span'); w.className = 'w';
                Array.prototype.forEach.call(part, function (c) { var s = document.createElement('span'); s.className = 'ch'; s.textContent = c; w.appendChild(s); chars.push(s); });
                el.appendChild(w);
            });
        });
    }
    function finishTyping() { clearInterval(typeTimer); typeTimer = null; chars.forEach(function (c) { c.classList.add('v'); }); typedAll = true; if (key(cur) === 'post') setReady(true); }
    function startLetter() {
        stopLetter(); chars = []; typedAll = false;
        wrapText(lBody, D.confession);
        if (D.ps) { lPs.style.display = ''; wrapText(lPs, D.ps); } else { lPs.style.display = 'none'; }
        requestAnimationFrame(fit);
        if (reduce) { finishTyping(); return; }
        var idx = 0, chunk = Math.max(1, Math.ceil(chars.length / 300));
        typeTimer = setInterval(function () {
            for (var n = 0; n < chunk && idx < chars.length; n++) chars[idx++].classList.add('v');
            if (idx >= chars.length) finishTyping();
        }, 34);
    }
    function stopLetter() { clearInterval(typeTimer); typeTimer = null; }
    letter.addEventListener('click', function () { if (!typedAll) finishTyping(); });

    /* hitung mundur leader film: lampu padam */
    function startCount() {
        var n = document.getElementById('cdNum'), i = 3; n.textContent = i; blip(300, .2, 'triangle'); blip(90, .25, 'square');
        function step() { i--; if (i < 1) { show(cur + 1); return; } n.textContent = i; blip(300 + (3 - i) * 120, .2, 'triangle'); buzz(15); later(step, reduce ? 500 : 900); }
        later(step, reduce ? 500 : 900);
    }

    /* tema genre: warna latar + ikon berterbangan */
    var GT = [['romantis', ['💗', '💕', '💖', '🌹', '💌', '♥'], 'rise'], ['komedi', ['😆', '🎈', '🍿', '🎉', '⭐'], 'fall'], ['drama', ['💧', '🥀', '🌧️', '🎞️'], 'fall'], ['petualangan', ['🧭', '🗺️', '⛰️', '⭐', '🌿'], 'drift']];
    var amb = document.getElementById('amb');
    function setGenre(i) {
        GT.forEach(function (g) { document.body.classList.remove('g-' + g[0]); }); amb.innerHTML = '';
        if (i === null || !GT[i]) return;
        var g = GT[i], total = i === 0 ? 30 : 20; document.body.classList.add('g-' + g[0]);
        for (var n = 0; n < total; n++) {
            var s = document.createElement('span'), dur = 8 + Math.random() * 10, pos = (Math.random() * 100).toFixed(1) + '%';
            s.textContent = g[1][n % g[1].length];
            s.style.cssText = (g[2] === 'drift' ? 'top:' + pos : 'left:' + pos) + ';font-size:' + Math.round(14 + Math.random() * 22) + 'px;animation:' + g[2] + ' ' + dur.toFixed(1) + 's linear ' + (-Math.random() * dur).toFixed(1) + 's infinite';
            amb.appendChild(s);
        }
    }

    /* soundtrack: satu pemutar, diparkir di halaman ini lalu kembali jadi panel */
    function dockSheet(on) {
        if (!sheet) return;
        if (on) {
            var r = document.getElementById('slot').getBoundingClientRect();
            sheet.classList.add('dock'); sheet.style.left = r.left + 'px'; sheet.style.top = r.top + 'px'; sheet.style.width = r.width + 'px';
            sheet.setAttribute('aria-hidden', 'false'); mBtn.classList.remove('pulse');
        } else {
            sheet.classList.remove('dock'); sheet.style.left = sheet.style.top = sheet.style.width = '';
            sheet.setAttribute('aria-hidden', sheet.classList.contains('open') ? 'false' : 'true');
        }
    }
    addEventListener('resize', function () { if (sheet && sheet.classList.contains('dock')) dockSheet(true); });

    /* recap per bulan: foto bergantian otomatis, bisa diketuk */
    var rc = 0;
    function renderRc() {
        var n = D.recap.length, w = document.getElementById('rcWrap'), f = document.createElement('figure'), im = new Image(), sg = document.getElementById('rcSegs');
        f.className = 'pol'; im.src = D.recap[rc]; im.alt = ''; f.appendChild(im); w.innerHTML = ''; w.appendChild(f);
        document.getElementById('rcMonth').textContent = D.rcLabels[rc]; document.getElementById('rcCap').textContent = D.rcCaps[rc];
        sg.innerHTML = '';
        for (var i = 0; i < n; i++) { var g = document.createElement('i'); if (i < rc) g.className = 'done'; else if (i === rc) g.appendChild(document.createElement('b')); sg.appendChild(g); }
        lbl(document.getElementById('rcBtn'), rc >= n - 1 ? 'Lanjut' : 'Bulan berikutnya'); setReady(rc >= n - 1); fit();
    }
    function rcNext() {
        tmrs.forEach(clearTimeout); tmrs = [];
        if (rc >= D.recap.length - 1) { show(cur + 1); return; }
        rc++; blip(500 + rc * 50, .1); buzz(10); renderRc(); later(rcNext, reduce ? 2500 : 3800);
    }
    function startRecap() { rc = 0; renderRc(); later(rcNext, reduce ? 2500 : 3800); }
    var rcBtn = document.getElementById('rcBtn');
    if (rcBtn) { rcBtn.addEventListener('click', rcNext); document.getElementById('rcWrap').addEventListener('click', rcNext); }

    /* kolase polaroid */
    var CPOS = [[3, 2, -6], [52, 0, 5], [8, 30, 4], [47, 28, -4], [26, 50, -2], [58, 52, 6]], cz = 10;
    function startCollage() {
        var c = document.getElementById('collage'); c.innerHTML = ''; cz = 10;
        D.collage.slice(0, 6).forEach(function (u, i) {
            var f = document.createElement('figure'), p = CPOS[i % 6], im = new Image(); im.src = u; im.alt = ''; f.appendChild(im);
            f.style.cssText = 'left:' + p[0] + '%;top:' + p[1] + '%;transform:rotate(' + p[2] + 'deg);z-index:' + (i + 1);
            f.addEventListener('click', function () {
                f.style.zIndex = ++cz; f.style.transform = 'rotate(0deg) scale(1.12)'; blip(420, .08); buzz(10);
                setTimeout(function () { f.style.transform = 'rotate(' + p[2] + 'deg)'; }, 900);
            });
            c.appendChild(f);
        });
        fit();
    }

    /* subtitle: foto layar lebar dengan kata-kata di bawahnya */
    var SUBS = ['\u201CWaktu itu aku bingung harus bilang apa.\u201D', '\u201CTapi senyummu membuat semuanya terasa mudah.\u201D', '\u201CDan aku mau lebih banyak hari seperti ini.\u201D'];
    function startSub() {
        var img = document.getElementById('subImg'), t = document.getElementById('subText'); t.textContent = '';
        SUBS.forEach(function (line, i) {
            later(function () {
                var c = img.cloneNode(false); c.src = D.sub[i % D.sub.length]; img.parentNode.replaceChild(c, img); img = c;
                t.textContent = line; blip(380 + i * 80, .1);
            }, i * (reduce ? 600 : 3000));
        });
        later(function () { setReady(true); }, (SUBS.length - 1) * (reduce ? 600 : 3000) + (reduce ? 300 : 1200));
    }

    /* genre */
    var GENRES = [['Romantis', 'Pilihan yang tepat. Memang itu yang kutulis.'], ['Komedi', 'Boleh. Tapi akhirnya tetap manis, aku janji.'], ['Drama', 'Tenang, tidak ada yang menangis. Mungkin sedikit.'], ['Petualangan', 'Berani juga. Semoga kamu siap sampai akhir.']];
    document.querySelectorAll('.pick').forEach(function (b) {
        b.addEventListener('click', function () {
            var g = GENRES[+b.dataset.g];
            document.querySelectorAll('.pick').forEach(function (x) { x.classList.toggle('sel', x === b); });
            document.getElementById('genreMsg').textContent = g[1]; document.getElementById('genreName').textContent = g[0]; setGenre(+b.dataset.g);
            document.getElementById('genreNext').disabled = false; blip(587, .12); buzz(12); fit();
        });
    });

    /* blooper: percobaan pengakuan yang gagal */
    var TAKES = ['\u201CHai, aku mau bilang sesuatu. Eh, bukan, lupa.\u201D', '\u201CMenurut survei, kamu orang paling menyenangkan.\u201D', '\u201CAku lewat depan rumahmu. Kebetulan. (Bukan.)\u201D', '\u201CMaukah kamu\u2026 eh, tunggu, belum.\u201D', 'Dipakai. Yang ini sungguhan.'];
    function startTakes() {
        var box = document.getElementById('takes'); box.innerHTML = '';
        TAKES.forEach(function (t, i) {
            later(function () {
                var p = document.createElement('p'); p.textContent = 'Take ' + (i + 1) + ': ' + t; box.appendChild(p); blip(400 + i * 60, .08); fit();
                if (i < TAKES.length - 1) later(function () { p.className = 'cut'; }, reduce ? 200 : 900); else p.className = 'keep';
            }, i * (reduce ? 300 : 1500));
        });
        later(function () { setReady(true); }, (TAKES.length - 1) * (reduce ? 300 : 1500) + (reduce ? 400 : 1200));
    }

    /* ulasan bintang */
    var stars = document.querySelectorAll('#stars button');
    function resetRating() { stars.forEach(function (s) { s.classList.remove('on'); }); document.getElementById('rateMsg').textContent = ''; document.getElementById('rateNext').disabled = true; }
    stars.forEach(function (s, i) {
        s.addEventListener('click', function () {
            stars.forEach(function (x, k) { x.classList.toggle('on', k <= i); });
            document.getElementById('rateMsg').textContent = i === 4 ? 'Lima bintang. Kritikus sepakat: film terbaik tahun ini, untuk satu penonton.' : 'Dicatat. Sutradara akan mengejar bintang sisanya di bagian akhir.';
            document.getElementById('rateNext').disabled = false; blip(600 + i * 60, .12); buzz(12); fit();
        });
    });

    /* klimaks: pertanyaan puncak, lampu menyala setelah dijawab */
    var noBtn = document.getElementById('noBtn'), yesBtn = document.getElementById('yesBtn'), noMoves = 0;
    var noBase = null, lastDodge = 0, QMSG = ['Eh, tombolnya kabur \uD83D\uDE48', 'Susah ditekan ya?', 'Tombolnya malu-malu.', 'Sekali lagi, ya\u2026'];
    function startQuestion() { noMoves = 0; noBase = null; ans = ''; noBtn.style.transform = ''; noBtn.textContent = D.mood === 'playful' ? 'Nggak' : 'Beri aku waktu'; document.getElementById('qMsg').textContent = ''; yesBtn.disabled = noBtn.disabled = false; }
    function answer(a) {
        ans = a; lights('on'); yesBtn.disabled = noBtn.disabled = true; var m = document.getElementById('qMsg');
        m.textContent = 'Terima kasih. Lampu bioskop menyala lagi.'; fx.start(['confetti', 'fireworks']);
        blip(523, .15); later(function () { blip(659, .15); }, 130); later(function () { blip(784, .3); }, 260); buzz([20, 40, 20, 40, 60]);
        later(function () { show(cur + 1); }, 2400);
    }
    /* tombol penolakan selalu kabur; setelah 4 kali berubah jadi "Oke, mau deh" dan menjawab ya */
    function dodge() {
        var now = Date.now(); if (now - lastDodge < 350) return; lastDodge = now;
        noMoves++;
        var m = document.getElementById('qMsg');
        if (noMoves >= 4) {
            noBtn.style.transform = ''; noBtn.textContent = 'Oke, mau deh'; m.textContent = 'Nah, begitu dong.'; blip(523, .12); buzz(20); return;
        }
        var inner = noBtn.closest('[data-fit]'), sc = inner && inner.offsetWidth ? inner.getBoundingClientRect().width / inner.offsetWidth : 1;
        if (!noBase) { noBtn.style.transform = ''; noBase = noBtn.getBoundingClientRect(); }
        var mg = 12, dx = (Math.random() - .5) * 300, dy = (Math.random() - .5) * 180;
        dx = Math.max(mg - noBase.left, Math.min(innerWidth - mg - noBase.right, dx));
        dy = Math.max(mg - noBase.top, Math.min(innerHeight - mg - noBase.bottom, dy));
        noBtn.style.transform = 'translate(' + Math.round(dx / sc) + 'px,' + Math.round(dy / sc) + 'px)';
        m.textContent = QMSG[noMoves - 1]; blip(200, .1, 'triangle'); buzz(20);
    }
    yesBtn.addEventListener('click', function () { answer('yes'); });
    noBtn.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse' && noMoves < 4) dodge(); });
    noBtn.addEventListener('pointerdown', function (e) { if (noMoves < 4) { e.preventDefault(); dodge(); } });
    noBtn.addEventListener('click', function () { if (noMoves < 4) dodge(); else answer('yes'); });
    function setFinal() { document.getElementById('finalLead').textContent = ans === 'wait' ? 'Tidak apa-apa. Aku sabar menunggu, kabari aku kapan pun kamu siap.' : 'Jawabanmu sudah kudengar. Sekarang kabari aku langsung ya.'; }

    /* epilog: tirai menutup (Tamat), lalu terbuka lagi dan efek muncul */
    var finalStage = document.querySelector('[data-k="final"]');
    function startFinal() {
        finalStage.classList.remove('open');
        function openIt() { finalStage.classList.add('open'); if (!reduce) blip(196, .5, 'triangle'); fx.start(D.extras.length ? D.extras : ['hearts']); }
        if (reduce) { openIt(); return; }
        blip(160, .4, 'triangle'); later(openIt, 2600);
    }
    function stopFinal() { if (finalStage) finalStage.classList.remove('open'); }

    /* epilog */
    document.querySelectorAll('[data-say]').forEach(function (b) {
        b.addEventListener('click', function () { document.querySelectorAll('.tk').forEach(function (x) { x.classList.toggle('sel', x === b); }); document.getElementById('said').textContent = 'Jawabanmu: ' + b.dataset.say; blip(659, .15); buzz(15); });
    });
    document.querySelectorAll('a.tk').forEach(function (b) {
        b.addEventListener('click', function () {
            document.querySelectorAll('.tk').forEach(function (x) { x.classList.toggle('sel', x === b); });
            document.getElementById('said').textContent = 'Membuka WhatsApp\u2026'; blip(659, .15); buzz(15);
        });
    });
    document.getElementById('replay').addEventListener('click', function () { stopLetter(); fx.stop(); document.getElementById('said').textContent = ''; setGenre(null);
        document.querySelectorAll('.pick').forEach(function (x) { x.classList.remove('sel'); }); document.getElementById('genreMsg').textContent = ''; document.getElementById('genreNext').disabled = true; show(0); });

    /* efek */
    var fx = (function () {
        var c = document.getElementById('fx'), x = c.getContext('2d'), P = [], timers = [], raf = null;
        var colors = [accent, '#f2c26b', '#ffffff', '#ff9ebb'];
        function size() { c.width = innerWidth; c.height = innerHeight; }
        addEventListener('resize', size); size();
        function r(a, b) { return a + Math.random() * (b - a); }
        function confetti() { for (var i = 0; i < 90; i++) P.push({ k: 'c', x: r(0, c.width), y: -10, vx: r(-1, 1), vy: r(2, 5), a: r(0, 6), va: r(-.2, .2), s: r(5, 10), col: colors[i % colors.length] }); }
        function heart() { P.push({ k: 'h', x: r(0, c.width), y: c.height + 20, vx: r(-.4, .4), vy: r(-2.6, -1.2), s: r(16, 34), col: accent, life: 1 }); }
        function firework() { var cx = r(60, c.width - 60), cy = r(60, c.height * .55), col = colors[Math.floor(r(0, colors.length))]; for (var i = 0; i < 46; i++) { var a = i / 46 * 6.283, v = r(1.5, 4.5); P.push({ k: 'f', x: cx, y: cy, vx: Math.cos(a) * v, vy: Math.sin(a) * v, col: col, life: 1 }); } }
        function loop() {
            x.clearRect(0, 0, c.width, c.height);
            P = P.filter(function (p) {
                if (p.k === 'c') { p.x += p.vx; p.y += p.vy; p.a += p.va; x.save(); x.translate(p.x, p.y); x.rotate(p.a); x.fillStyle = p.col; x.fillRect(-p.s / 2, -p.s / 4, p.s, p.s / 2); x.restore(); return p.y < c.height + 20; }
                if (p.k === 'h') { p.x += p.vx; p.y += p.vy; p.life -= .004; x.globalAlpha = Math.max(p.life, 0); x.fillStyle = p.col; x.font = p.s + 'px serif'; x.fillText('\u2665', p.x, p.y); x.globalAlpha = 1; return p.life > 0 && p.y > -30; }
                p.x += p.vx; p.y += p.vy; p.vy += .05; p.life -= .014; x.globalAlpha = Math.max(p.life, 0); x.fillStyle = p.col; x.beginPath(); x.arc(p.x, p.y, 2.4, 0, 6.283); x.fill(); x.globalAlpha = 1; return p.life > 0;
            });
            raf = (P.length || timers.length) ? requestAnimationFrame(loop) : null;
        }
        return {
            start: function (types) {
                this.stop(); if (reduce) return;
                if (types.indexOf('confetti') > -1)  { confetti(); timers.push(setInterval(confetti, 3500)); }
                if (types.indexOf('hearts') > -1)    { timers.push(setInterval(heart, 260)); }
                if (types.indexOf('fireworks') > -1) { firework(); timers.push(setInterval(firework, 900)); }
                if (!raf) loop();
            },
            stop: function () { timers.forEach(clearInterval); timers = []; }
        };
    })();

    /* loading: tunggu font & foto */
    (function () {
        var loader = document.getElementById('loader'), bar = document.getElementById('loadBar');
        var urls = [].concat(D.photo ? [D.photo] : [], D.recap, D.collage, D.film, D.sub).filter(function (u, i, a) { return a.indexOf(u) === i && u.indexOf('data:') !== 0; });
        var tasks = [(document.fonts && document.fonts.ready) ? document.fonts.ready.catch(function () {}) : Promise.resolve()];
        urls.forEach(function (u) { tasks.push(new Promise(function (res) { var im = new Image(); im.onload = im.onerror = res; im.src = u; })); });
        var done = 0, target = 0, pct = 0, t0 = Date.now();
        tasks.forEach(function (p) { Promise.resolve(p).then(function () { done++; target = Math.round(done / tasks.length * 100); }); });
        var tick = setInterval(function () {
            var el = Date.now() - t0, goal = el > 8000 ? 100 : Math.min(target, el / 1800 * 100);
            if (pct < goal) pct = Math.min(goal, pct + Math.max(1, (goal - pct) * .15));
            bar.style.width = pct + '%';
            if (pct >= 100) {
                clearInterval(tick);
                setTimeout(function () { loader.classList.add('done'); setTimeout(function () { loader.style.display = 'none'; }, 850); show(0); }, 300);
            }
        }, 40);
    })();
})();
</script>
@endif
</body>
</html>