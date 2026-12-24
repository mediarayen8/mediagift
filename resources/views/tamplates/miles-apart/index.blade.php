@php
    /*
    | Miles Apart — "Jendela Pesawat di Malam Hari" (LDR) - Cinematic Editorial Edition
    */
    use Carbon\Carbon;
    $p = $personalization ?? null; $demo = blank($p);
    $J = fn ($v) => \Illuminate\Support\Js::from($v);
    $asArray = function ($v) { if (is_string($v)) { $v = json_decode($v, true); } return is_array($v) ? $v : []; };
    $cc = $asArray(data_get($p, 'component_configs')); $cf = $asArray($cc['custom_fields'] ?? []);
    $pick = fn ($k, $d = '') => filled($cf[$k] ?? null) ? $cf[$k] : $d;
    $toUrl = function ($x) {
        if (is_string($x) && preg_match('/^\s*[\[{]/', $x)) { $d = json_decode($x, true); if (is_array($d)) { $x = $d; } }
        if (is_array($x)) { $x = $x['url'] ?? $x['path'] ?? $x['src'] ?? (reset($x) ?: ''); if (is_array($x)) { $x = $x['url'] ?? $x['path'] ?? $x['src'] ?? ''; } }
        $x = trim((string) $x); if ($x === '') return '';
        if (preg_match('#^(https?:)?//|^data:#i', $x)) return $x;
        $x = ltrim($x, '/');
        return asset(str_starts_with($x, 'storage/') ? $x : 'storage/' . $x);
    };
    $coords = function ($v) {
        if (is_string($v)) { $v = array_map('trim', explode(',', $v)); }
        return (is_array($v) && count($v) >= 2 && is_numeric($v[0]) && is_numeric($v[1])) ? [(float) $v[0], (float) $v[1], $v[2] ?? null] : null;
    };
    $lines = function ($v) {
        if (is_string($v)) { $v = preg_split('/\r\n|\r|\n/', $v); }
        return array_values(array_filter(array_map(fn ($s) => trim((string) $s), (array) $v), 'strlen'));
    };
    $wa = preg_replace('/\D+/', '', (string) ($cc['whatsapp_number'] ?? ($demo ? '6281395122015' : '')));
    if (str_starts_with($wa, '0')) { $wa = '62' . substr($wa, 1); } elseif (str_starts_with($wa, '8')) { $wa = '62' . $wa; }

    $gallery = $asArray(data_get($p, 'media_gallery')); $caps = $lines($cf['photo_captions'] ?? []);
    if (! $gallery && $demo) {
        $mk = fn ($a, $b, $g) => 'data:image/svg+xml;utf8,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="800" height="1000"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="' . $a . '"/><stop offset="1" stop-color="' . $b . '"/></linearGradient></defs><rect width="800" height="1000" fill="url(#g)"/><text x="400" y="590" font-size="320" text-anchor="middle" fill="rgba(255,255,255,.75)">' . $g . '</text></svg>');
        $gallery = [$mk('#1f1a55', '#ffc680', '&#9992;'), $mk('#4a2b73', '#ecd9ad', '&#9790;'), $mk('#0f3a5f', '#f3b27a', '&#9728;')];
        $caps = $caps ?: ['Hari kita berpisah di bandara', 'Video call sampai ketiduran', 'Tempat yang ingin kita datangi bersama'];
    }
    $photos = collect($gallery)->map(function ($i) {
        $u = is_array($i) ? ($i['url'] ?? $i['path'] ?? $i['src'] ?? null) : $i;
        return is_string($u) && trim($u) !== '' ? ['u' => $u, 'c' => is_array($i) ? ($i['caption'] ?? null) : null] : null;
    })->filter()->take(6)->values()->map(fn ($x, $i) => ['url' => $toUrl($x['u']), 'caption' => $caps[$i] ?? ($x['c'] ?: 'Kenangan kita')])->all();

    $questions = $lines($cf['daily_questions'] ?? []) ?: [
        'Apa satu hal kecil hari ini yang membuatmu tersenyum?',
        'Kalau besok kita bisa bertemu, tempat pertama yang ingin kamu datangi bersamaku di mana?',
        'Apa hal yang paling kamu rindukan dari kebersamaan kita?',
        'Lagu apa yang sedang mengingatkanmu padaku akhir-akhir ini?',
    ];
    $letter = data_get($p, 'message_content') ?: $pick('letter_content', "Aku selalu menunggu hari kita bertemu lagi.\n\nJarak hanya angka. Setiap malam, aku melihat langit yang sama denganmu.");

    // ---------- Musik: YouTube (bawaan demo) atau Spotify ----------
    $defaultSong = 'https://youtu.be/iJcpRFrE3uE?si=BOngV0RAvM5H-gbU';
    $ytRe  = '~(?:youtu\.be/|(?:www\.|m\.|music\.)?youtube\.com/(?:watch\?(?:[^\s]*&)?v=|embed/|shorts/|live/))([A-Za-z0-9_-]{11})~i';
    $spRe  = '#^https?://open\.spotify\.com/#i';
    $song = trim((string) $pick('song_url', data_get($cc, 'sections.music.song_url', '')));
    if (! preg_match($spRe, $song) && ! preg_match($ytRe, $song)) { $song = $demo ? $defaultSong : ''; }
    $ytId = ($song !== '' && preg_match($ytRe, $song, $ym)) ? $ym[1] : null;
    $songNote = trim((string) $pick('song_note', 'Lagu ini menemaniku setiap kali aku merindukanmu. Putar, ya.'));

    $rDate = $pick('reunion_date', $demo ? '2027-02-14' : ''); $rTime = $pick('reunion_time', $demo ? '19:30' : '00:00');
    $rTz = $pick('reunion_timezone', 'Asia/Jakarta'); if (! in_array($rTz, timezone_identifiers_list(), true)) { $rTz = 'Asia/Jakarta'; }
    $rTs = null; $rLabel = '';
    if ($rDate) { try { $c = Carbon::parse($rDate . ' ' . $rTime, $rTz); $rTs = $c->getTimestamp(); $rLabel = $c->locale('id')->translatedFormat('l, d F Y · H.i') . ' ' . $c->format('T'); } catch (\Throwable $e) {} }
    $voiceUrl = $toUrl($pick('voice_url'));
    $senderPhoto = $toUrl($pick('sender_photo')); $recipientPhoto = $toUrl($pick('recipient_photo'));
    $phased = blank($cf['bg_theme'] ?? null);
    $tzOk = fn ($z) => in_array($z, timezone_identifiers_list(), true) ? $z : '';
    $sTz = $tzOk((string) $pick('sender_timezone', '')); $rTzC = $tzOk((string) $pick('recipient_timezone', ''));

    $milestones = $lines($cf['milestones'] ?? []) ?: ($demo ? ['2024-02-14 | Pertama kali bertemu', '2024-06-01 | Resmi jadi kita', '2025-01-20 | Hari pertama berjauhan', '2025-09-10 | Video call terlama, 6 jam'] : []);
    $togetherSince = $pick('together_since', $demo ? '2024-06-01' : '');
    $bucket = $lines($cf['bucket_list'] ?? []) ?: ($demo ? ['Makan malam di tempat favoritmu', 'Jalan kaki sambil gandengan', 'Nonton film berdua seharian', 'Masak bareng', 'Foto di photobooth'] : []);
    $openWhen = $lines($cf['open_when'] ?? []) ?: ($demo ? ['Buka saat kangen | Pejamkan mata, tarik napas. Aku di sini, dan sebentar lagi aku benar-benar di sana.', 'Buka saat sedih | Kamu tidak sendirian. Telepon aku, apa pun jamnya.', 'Buka saat senang | Ceritakan semuanya padaku. Aku mau ikut tersenyum.'] : []);
    $bg = in_array($pick('bg_theme', 'awan'), ['awan', 'malam', 'senja'], true) ? $pick('bg_theme', 'awan') : 'awan';

    $copy = array_map('strval', [
        'music_title' => $pick('copy_music_title', 'Lagu pilihan di penerbangan ini'),
        'boarding_title' => $pick('copy_boarding_title', 'Check-in dulu, ya'),
        'boarding_hint' => $pick('copy_boarding_hint', 'Ketuk tiketnya untuk check-in.'),
        'landing_title' => $pick('copy_landing_title', 'Sampai kita bertemu'),
        'landing_button' => $pick('copy_landing_button', 'Buka kejutan'),
    ]);

    $words = fn ($v) => array_map('strtolower', preg_split('/[\s,;|]+/', is_array($v) ? implode(',', $v) : (string) $v, -1, PREG_SPLIT_NO_EMPTY) ?: []);
    $mods = $words($cf['modules'] ?? ''); $ord = $words($cf['stage_order'] ?? '');
    $has = [
        'music' => $song !== '', 'boarding' => true, 'clocks' => true, 'route' => true,
        'album' => count($photos) > 0, 'line' => count($milestones) > 0,
        'bucket' => count($bucket) > 0 && (in_array('bucket', $mods, true) || filled($cf['bucket_list'] ?? null)),
        'open' => count($openWhen) > 0 && (in_array('open', $mods, true) || filled($cf['open_when'] ?? null)),
        'ask' => in_array('ask', $mods, true) || filled($cf['daily_questions'] ?? null),
        'game' => count($photos) >= 3 && ($demo || in_array('game', $mods, true)),
        'road' => $demo || in_array('road', $mods, true) || $senderPhoto !== '' || $recipientPhoto !== '',
        'voice' => (bool) $voiceUrl, 'letter' => true, 'landing' => true,
    ];
    $defaultOrder = ['music', 'boarding', 'clocks', 'route', 'album', 'road', 'line', 'game', 'bucket', 'open', 'ask', 'voice', 'letter', 'landing'];
    $flow = array_values(array_filter(array_unique(array_merge($ord, $defaultOrder)), fn ($k) => ($has[$k] ?? false) && $k !== 'landing'));
    $flow[] = 'landing';

    $locked = false; $unlockTs = 0; $unlockLabel = '';
    if (! $demo && filled($cf['unlock_at'] ?? null)) {
        try {
            $z = $tzOk((string) $pick('unlock_timezone', 'Asia/Jakarta')) ?: 'Asia/Jakarta'; $u = Carbon::parse($cf['unlock_at'], $z);
            if ($u->isFuture()) { $locked = true; $unlockTs = $u->getTimestamp(); $unlockLabel = $u->locale('id')->translatedFormat('l, d F Y · H.i') . ' ' . $u->format('T'); }
        } catch (\Throwable $e) {}
    }
    $serverNowMs = (int) round(microtime(true) * 1000);
    $ogTitle = data_get($p, 'gift_title') ?: 'Miles Apart';
    $ogImg = (! $locked && $photos && ! str_starts_with($photos[0]['url'], 'data:')) ? $photos[0]['url'] : '';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
<meta name="robots" content="noindex">
<meta name="theme-color" content="#0a0612">
<title>{{ $locked ? 'Kado Perjalanan' : (data_get($p, 'gift_title') ?: 'Miles Apart') }}</title>
<meta property="og:type" content="website"><meta property="og:title" content="{{ $locked ? 'Kado Perjalanan' : $ogTitle }}"><meta property="og:description" content="Sebuah perjalanan kecil untukmu.">
@if ($ogImg)
<meta property="og:image" content="{{ $ogImg }}">
@endif
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,600;1,9..144,400&family=IBM+Plex+Mono:wght@300;400;600&family=Caveat:wght@500;700&family=Great+Vibes&display=swap" rel="stylesheet">
<style>
:root{
  --bg-base: #0a0612;
  --s0: #120826;
  --s1: #3b184f;
  --s2: #8a325b;
  --amber: #ffcca5;
  --champ: #fdf3e7;
  --rose: #ff8da1;
  --ink: #fff6f0;
  --mute: #d4bad0;
  --line: rgba(255, 205, 190, 0.22);
  --disp: 'Fraunces', Georgia, serif;
  --mono: 'IBM Plex Mono', ui-monospace, monospace;
  --hand: 'Caveat', cursive;
  --glass: rgba(25, 12, 42, 0.65);
  --glass-border: rgba(255, 205, 190, 0.18);
  --frame: max(6px, env(safe-area-inset-top)) max(6px, env(safe-area-inset-right)) max(6px, env(safe-area-inset-bottom)) max(6px, env(safe-area-inset-left));
}

*{box-sizing:border-box;margin:0;padding:0;-webkit-tap-highlight-color:transparent}
html,body{height:100%;width:100%;overflow:hidden!important;position:fixed;inset:0;overscroll-behavior:none!important}
body{font-family:var(--mono);font-size:13.5px;color:var(--ink);background:var(--bg-base);-webkit-user-select:none;user-select:none;touch-action:none}
textarea,.paper,.surprise,.trans,.openmsg{-webkit-user-select:text;user-select:text}

/* Cinematic Sky & Window Frame */
.sky{position:fixed;inset:var(--frame);border-radius:32px;overflow:hidden;background:linear-gradient(160deg, var(--s0), var(--s1) 50%, var(--s2));box-shadow:0 0 60px rgba(0,0,0,0.8)}
.sky::before{content:"";position:absolute;inset:0;pointer-events:none;background:radial-gradient(circle at 20% 15%, rgba(255,141,161,0.22), transparent 40%), radial-gradient(circle at 85% 80%, rgba(255,204,165,0.16), transparent 45%)}
.sky::after{content:"";position:absolute;left:0;right:0;bottom:0;height:90px;pointer-events:none;opacity:.65;background:radial-gradient(circle,#ffc680 0 1px,transparent 1.7px) 0 0/13px 10px,linear-gradient(0deg,rgba(255,160,80,.25),transparent);-webkit-mask-image:linear-gradient(0deg,#000,transparent);mask-image:linear-gradient(0deg,#000,transparent)}
.win{position:fixed;inset:var(--frame);border-radius:32px;pointer-events:none;z-index:40;overflow:hidden;border:1px solid rgba(255,220,200,0.28);box-shadow:inset 0 0 80px rgba(0,0,0,0.65)}
.win::before{content:"";position:absolute;top:-20%;left:0;width:40%;height:140%;background:linear-gradient(100deg,transparent,rgba(255,255,255,.06),transparent);transform:translate3d(-120%,0,0) rotate(12deg);animation:sheen 10s ease-in-out infinite}
@keyframes sheen{0%,60%{transform:translate3d(-120%,0,0) rotate(12deg)}100%{transform:translate3d(420%,0,0) rotate(12deg)}}

#stars i{position:absolute;width:1.5px;height:1.5px;border-radius:50%;background:#fff;animation:tw 4s ease-in-out infinite}
@keyframes tw{0%,100%{opacity:.2}50%{opacity:.9;transform:scale(1.3)}}

/* Top Journey Indicator (Hearts) */
.lights{position:absolute;top:24px;left:28px;right:28px;height:1px;z-index:6;background:linear-gradient(90deg,transparent,var(--line),transparent)}
.lights i{position:absolute;top:-10px;font-style:normal;font-size:16px;line-height:1;color:var(--rose);text-shadow:0 0 14px rgba(255,141,161,.9);transition:left 1s cubic-bezier(0.22, 1, 0.36, 1),right 1s cubic-bezier(0.22, 1, 0.36, 1)}.lights i::before{content:'♥'}
#la{left:0}#lb{right:0}
.lights.met i{font-size:24px;text-shadow:0 0 24px rgba(255,141,161,1)}

/* Stage & Editorial Layouts (Locked No Scroll) */
.stage{position:absolute;inset:0;display:none;align-items:center;justify-content:center;padding:3.8rem 1.6rem 3.4rem;text-align:center;overflow:hidden!important}
.stage.on,.stage.leave{display:flex}
.stage.on{animation:cinematicIn .7s cubic-bezier(.16,1,.3,1) both}
.stage.leave{animation:cinematicOut .3s cubic-bezier(.4,0,1,1) both;pointer-events:none}
@keyframes cinematicIn{from{opacity:0;transform:translate3d(var(--dx,0px),16px,0) scale(.98)}to{opacity:1;transform:none}}
@keyframes cinematicOut{to{opacity:0;transform:translate3d(calc(var(--dx,0px) * -.6),-10px,0) scale(.98)}}

.inner{width:100%;max-width:400px;transform-origin:center;margin:auto}
.eyebrow{font-size:11px;letter-spacing:0.35em;text-transform:uppercase;color:var(--amber);margin-bottom:10px;opacity:0.9}
h1{font-family:var(--disp);font-style:italic;font-weight:400;font-size:clamp(1.75rem, 6.5vw, 2.35rem);line-height:1.18;margin-bottom:10px;color:#fff;text-shadow:0 2px 15px rgba(0,0,0,0.4)}
h2{font-family:var(--disp);font-weight:400;font-size:1.38rem;line-height:1.25;margin-bottom:10px;color:var(--champ)}
p{color:var(--mute);line-height:1.7;margin-bottom:14px;font-weight:400}

/* Editorial Glass Buttons */
.btn{display:block;width:100%;font:inherit;font-weight:600;font-size:12px;letter-spacing:0.12em;text-transform:uppercase;border:0;cursor:pointer;padding:15px;border-radius:16px;text-align:center;text-decoration:none;color:#1c102b;background:linear-gradient(135deg,#fff3eb,#f2b8a2);box-shadow:0 12px 30px -10px rgba(255,185,150,0.45);margin-bottom:10px;transition:transform 0.25s, box-shadow 0.25s}
.btn:hover{transform:translateY(-2px);box-shadow:0 16px 35px -8px rgba(255,185,150,0.65)}
.btn.ghost{background:var(--glass);color:var(--ink);border:1px solid var(--glass-border);box-shadow:0 8px 24px rgba(0,0,0,0.3);backdrop-filter:blur(12px)}
.row{display:flex;gap:10px}.row .btn{margin-bottom:0}
.hidden{display:none!important}
.msg{min-height:1.4em;font-size:12px;color:var(--amber);margin-bottom:8px;font-style:italic}
button:focus-visible,a:focus-visible,textarea:focus-visible,.pin:focus-visible{outline:2px solid var(--amber);outline-offset:3px}

/* Loader Cinematic */
.loader{position:fixed;inset:0;z-index:90;display:flex;align-items:center;justify-content:center;padding:20px;text-align:center;background:linear-gradient(180deg,var(--s0),var(--s1) 58%,var(--s2));transition:opacity 0.8s cubic-bezier(0.4,0,0.2,1)}
.loader::before{content:"";position:absolute;inset:0;background:radial-gradient(circle at 20% 80%,rgba(255,141,161,.25),transparent 40%),radial-gradient(circle at 85% 70%,rgba(255,204,165,.2),transparent 38%)}
.loader.out{opacity:0;pointer-events:none}
.ld-in{position:relative;width:100%;max-width:360px}
.ld-for{font-size:10px;letter-spacing:0.35em;text-transform:uppercase;color:var(--amber);margin:0 0 4px}
.ld-name{font-family:'Great Vibes',cursive;font-size:3.2rem;line-height:1.1;color:#fff;text-shadow:0 0 35px rgba(255,141,161,0.55);margin-bottom:6px}
.ld-svg{display:block;width:100%;height:auto;margin:0 auto 10px;overflow:visible}
.ld-dot{fill:var(--amber);filter:drop-shadow(0 0 8px var(--amber))}
#ld-plane{fill:#fff;font-size:18px}
#ld-heart{fill:var(--rose);filter:drop-shadow(0 0 12px var(--rose));transform-box:fill-box;transform-origin:center}
#ld-heart.beat{animation:beat 1s ease-in-out infinite}@keyframes beat{50%{transform:scale(1.25)}}
.ld-pct{font-family:var(--disp);font-size:1.7rem;color:var(--champ)}
.ldmsg{font-size:10.5px;letter-spacing:0.2em;text-transform:uppercase;color:var(--mute);margin-top:6px}
.ld-fl{margin-top:8px;font-size:9.5px;letter-spacing:0.25em;color:var(--amber);text-transform:uppercase;opacity:0.8}

/* Dual Clocks */
.split{display:flex;gap:12px;margin:0 0 18px;align-items:stretch}
.pane{flex:1;border-radius:22px;padding:18px 10px;border:1px solid var(--glass-border);background:var(--glass);backdrop-filter:blur(16px);box-shadow:0 15px 35px rgba(0,0,0,0.3);transition:all 0.8s}
.pane:first-child{transform:translateY(-4px)}
.pane:last-child{transform:translateY(4px)}
.pane.day{background:linear-gradient(180deg, rgba(59,120,180,0.35), rgba(241,181,126,0.25))}
.pane.dusk{background:linear-gradient(180deg, rgba(90,58,128,0.4), rgba(240,138,106,0.25))}
.pane.night{background:linear-gradient(180deg, rgba(27,15,58,0.6), rgba(74,36,87,0.4))}
.pane.dawn{background:linear-gradient(180deg, rgba(80,70,140,0.42), rgba(255,170,130,0.26))}
.orb{width:30px;height:30px;border-radius:50%;margin:0 auto 10px;background:#ffd89a;box-shadow:0 0 20px 4px rgba(255,216,154,0.5)}
.night .orb{background:#f4efe0;box-shadow:inset -8px -3px 0 #cfc7b3,0 0 15px 3px rgba(244,239,224,0.3)}
.dusk .orb,.dawn .orb{margin-top:14px}
.city{display:block;font-size:10px;letter-spacing:0.2em;text-transform:uppercase;margin-bottom:4px;color:var(--amber)}
.time{display:block;font-family:var(--disp);font-size:2rem;line-height:1.1;color:#fff}
.pane small{display:block;font-size:10px;opacity:0.8;margin-top:4px;color:var(--mute)}

/* Map & Distance */
.map{border-radius:22px;border:1px solid var(--glass-border);margin:6px 0 14px;background:radial-gradient(circle at 50% 40%,#261338,#0d0618);overflow:hidden;box-shadow:0 12px 32px rgba(0,0,0,0.45)}
.map svg{display:block;width:100%;height:auto}
.arc{fill:none;stroke:var(--amber);opacity:0.85}
.pin{cursor:pointer}.pin .c{fill:var(--amber)}.pin .p{fill:var(--amber);opacity:0.35;transform-box:fill-box;transform-origin:center;animation:ping 2s infinite}
.pin text{fill:#fff;text-anchor:middle}
.pin .c{fill:#f2b8a2}.pin .ring{fill:none;stroke:var(--amber)}
.pin .mono{fill:#1c102b;font-family:var(--disp);font-weight:600}
.pin .nm{paint-order:stroke;stroke:rgba(12,6,24,.8);stroke-width:2px}
@keyframes ping{to{transform:scale(2.5);opacity:0}}
.km{font-family:var(--disp);font-size:3.4rem;line-height:1;color:var(--amber);text-shadow:0 0 25px rgba(255,204,165,0.4)}
.info{min-height:3.2em;font-size:12px;margin-bottom:10px;color:var(--mute)}.info b{color:var(--champ)}

/* Countdown */
.cd{display:flex;gap:8px;margin:8px 0 16px}
.cd div{flex:1;padding:12px 4px;background:var(--glass);border:1px solid var(--glass-border);border-radius:16px;backdrop-filter:blur(10px)}
.cd b{display:block;font-family:var(--disp);font-size:1.85rem;color:var(--champ)}
.cd small{font-size:9px;letter-spacing:0.22em;color:var(--mute)}
.place{display:inline-block;margin-bottom:14px;padding:8px 16px;background:var(--glass);border:1px dashed var(--glass-border);border-radius:12px;font-size:12px;color:var(--amber)}

/* Questions & Music */
.qbox{font-family:var(--disp);font-style:italic;font-size:1.15rem;line-height:1.5;margin-bottom:14px;padding:16px;border-left:2.5px solid var(--amber);text-align:left;background:var(--glass);border-radius:0 16px 16px 0;backdrop-filter:blur(10px)}
textarea{width:100%;height:96px;resize:none;margin-bottom:10px;padding:14px;font-family:var(--hand);font-size:1.35rem;line-height:1.35;color:#fff;background:var(--glass);border:1px solid var(--glass-border);border-radius:16px;backdrop-filter:blur(10px)}
.spw{padding:6px;border-radius:20px;border:1px solid var(--glass-border);background:var(--glass);backdrop-filter:blur(10px);margin-bottom:12px}
.spw iframe{display:block;width:100%;height:152px;border:0;border-radius:14px}

/* Memory Game: 3 Baris ke Bawah */
.mribbon{
  display:grid;
  grid-auto-flow:column;
  grid-template-rows:repeat(3, minmax(0, 1fr));
  grid-auto-columns:minmax(78px, 92px);
  justify-content:center;
  gap:10px;
  padding:8px 4px 12px;
  margin:4px auto 10px;
  touch-action:manipulation
}
.mc{
  width:100%;
  aspect-ratio:1/1;
  perspective:700px;
  background:none;
  border:0;
  cursor:pointer
}
.mc:nth-child(odd){transform:rotate(-1.5deg)}
.mc:nth-child(even){transform:rotate(1.5deg)}
.mc .in{position:relative;display:block;width:100%;height:100%;transform-style:preserve-3d;transition:transform 0.55s cubic-bezier(0.22, 1, 0.36, 1)}
.mc.up .in,.mc.ok .in{transform:rotateY(180deg)}
.mc .f,.mc .b{position:absolute;inset:0;backface-visibility:hidden;-webkit-backface-visibility:hidden;border-radius:14px;display:flex;align-items:center;justify-content:center;overflow:hidden;box-shadow:0 8px 20px rgba(0,0,0,0.4)}
.mc .f{background:linear-gradient(145deg,#3b1c5a,#180c2e);border:1px solid var(--glass-border);color:var(--amber);font-size:20px}
.mc .b{transform:rotateY(180deg);background:#fcf8f2;font-size:24px;padding:4px}.mc .b img{width:100%;height:100%;object-fit:cover;border-radius:10px}
.mc.ok .b{box-shadow:0 0 0 2.5px var(--amber), 0 10px 22px rgba(255,204,165,0.4)}
.quiet{background:none;border:0;color:var(--mute);font:inherit;font-size:11.5px;text-decoration:underline;cursor:pointer;padding:6px;letter-spacing:0.08em}

/* Album */
.ph{width:min(78vw,46vh,300px);margin:0 auto 14px;padding:10px 10px 30px;background:#fcf8f2;border-radius:8px;box-shadow:0 22px 48px rgba(0,0,0,0.65);transform:rotate(-1.8deg);transition:transform 0.4s}
.ph:hover{transform:rotate(0deg) scale(1.02)}
.ph img{display:block;width:100%;aspect-ratio:4/5;object-fit:cover;border-radius:4px;animation:kb 7s ease-out forwards}
@keyframes kb{from{transform:scale(1.08);opacity:.3}20%{opacity:1}}
.cap{font-family:var(--hand);font-size:1.5rem;line-height:1.25;color:#fff1d6;min-height:2.3em;margin-bottom:10px}
.ticks{display:flex;gap:6px;justify-content:center}.ticks i{width:20px;height:3px;border-radius:2px;background:rgba(255,255,255,0.2);transition:0.3s}.ticks i.on{background:var(--amber);width:32px}

/* Voice & Letter */
.player{display:flex;align-items:center;gap:12px;padding:14px 16px;border:1px solid var(--glass-border);border-radius:18px;margin-bottom:14px;background:var(--glass);backdrop-filter:blur(12px)}
.pbtn{flex:none;width:48px;height:48px;border-radius:50%;border:0;font-size:16px;cursor:pointer;color:#241a3a;background:linear-gradient(135deg,#fff0e4,#f5b9a8);box-shadow:0 8px 20px rgba(255,198,128,0.4)}
.player input{flex:1;accent-color:var(--amber)}.tm{font-size:11px;color:var(--mute);min-width:65px;text-align:right}
.trans{font-family:var(--hand);font-size:1.3rem;line-height:1.4;color:#fff1d6;text-align:left;white-space:pre-line}

.paper{min-height:240px;padding:24px 20px;border-radius:12px;text-align:left;background:#fcf8f2;color:#2b2140;box-shadow:0 20px 50px rgba(0,0,0,0.55);font-family:var(--hand);font-size:1.5rem;line-height:1.45;margin-bottom:12px;position:relative}
.paper::before{content:"";position:absolute;top:0;left:0;right:0;height:6px;background:linear-gradient(90deg, #e0b496, #f3d4bc);border-radius:12px 12px 0 0}
.paper p{color:#2b2140;margin:0 0 .6em;transition:opacity .5s}.paper p.old{opacity:.35}
.tap{font-size:11px;letter-spacing:0.22em;color:var(--mute);text-transform:uppercase}

/* Boarding Pass */
.pass{display:block;width:100%;background:none;border:0;cursor:pointer;text-align:left;color:#2b2140;margin-bottom:14px;filter:drop-shadow(0 16px 30px rgba(0,0,0,0.6))}
.pt,.pb{display:block;background:#fcf8f2;padding:16px 18px;transition:transform 0.8s cubic-bezier(0.16, 1, 0.3, 1)}
.pt{border-radius:18px 18px 0 0;padding-bottom:12px}
.pb{border-radius:0 0 18px 18px;border-top:2px dashed rgba(43,33,64,0.25)}
.pass.torn .pt{transform:translate(-6px,-12px) rotate(-3deg)}.pass.torn .pb{transform:translate(6px,8px) rotate(2deg)}
.pass small{display:block;font-size:10px;letter-spacing:0.2em;color:#5f5575;font-weight:600}.pass strong{display:block;font-size:13.5px;margin-bottom:6px;color:#1c102b}
.pass .rt{display:block;font-family:var(--disp);font-size:1.4rem;margin-bottom:10px;color:#1c102b}
.meta-flex{display:flex;justify-content:space-between;gap:12px;margin-bottom:4px}
.meta-flex > span{flex:1}
.bar{display:block;height:28px;margin-top:8px;background:repeating-linear-gradient(90deg,#2b2140 0 2px,transparent 2px 4px,#2b2140 4px 5px,transparent 5px 8px);opacity:0.85}

.surprise{font-family:var(--disp);font-style:italic;font-size:1.18rem;line-height:1.6;white-space:pre-line;margin-bottom:16px;padding:16px;background:var(--glass);border-radius:16px;border:1px solid var(--glass-border);backdrop-filter:blur(10px)}

/* Controls & Ambient Particles */
.dots{position:absolute;bottom:20px;left:0;right:0;display:flex;gap:6px;justify-content:center;z-index:6;pointer-events:none}
.dots i{width:6px;height:3px;background:rgba(255,255,255,0.25);border-radius:2px;transition:all 0.4s}.dots i.on{width:22px;background:var(--amber)}
.bgh{position:absolute;bottom:-12%;color:var(--champ);opacity:0.18;animation:floatbg linear infinite}
@keyframes floatbg{to{transform:translateY(-118vh) rotate(25deg);opacity:0}}

.np{position:relative}
.vwrap{position:relative;width:min(130px,34vw);aspect-ratio:1;margin:6px auto 16px}
.vwrap::before{content:"";position:absolute;inset:-18%;border-radius:50%;background:radial-gradient(circle,rgba(255,185,150,0.45),rgba(138,50,91,0.25) 60%,transparent 75%);opacity:0.35;filter:blur(16px);transition:opacity 0.8s}
.np.play .vwrap::before{opacity:1}
.vinyl{position:absolute;inset:0;border-radius:50%;background:repeating-radial-gradient(circle,#0c0a1c 0 2px,#1d1640 2px 3.6px);box-shadow:0 18px 35px -10px #000,0 0 0 3px rgba(255,205,190,0.22);animation:spin 6s linear infinite;animation-play-state:paused}
.np.play .vinyl{animation-play-state:running}
.vlab{position:absolute;inset:32%;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:16px;background:radial-gradient(circle at 32% 28%,#fdf3e7,#d9a35a);border:2px solid var(--champ);color:#2b2140}
.arm{position:absolute;z-index:4;right:-4%;top:-5%;width:6px;height:62%;border-radius:8px;background:linear-gradient(90deg,#fdf3e7,#b99a6a);transform-origin:50% 6px;transform:rotate(-24deg);transition:transform 1s cubic-bezier(.4,0,.2,1)}
.np.play .arm{transform:rotate(12deg)}
.deco{position:absolute;pointer-events:none;color:var(--amber);opacity:0.65;font-size:18px;animation:floaty 5s ease-in-out infinite}
@keyframes floaty{50%{transform:translateY(-10px) rotate(10deg)}}@keyframes spin{to{transform:rotate(360deg)}}

.mprog{height:3px;border-radius:9px;background:rgba(255,255,255,0.15);overflow:hidden;margin:4px auto 10px;max-width:280px}
.mprog i{display:block;height:100%;width:0;background:linear-gradient(90deg,var(--amber),var(--champ));transition:width .5s linear}
.dedic{margin:0 0 12px;padding:12px 16px;text-align:left;background:var(--glass);border:1px solid var(--glass-border);border-radius:16px;font-family:var(--hand);font-size:1.3rem;line-height:1.3;color:#fff1d6;backdrop-filter:blur(10px)}
.dedic small{display:block;font:600 9.5px var(--mono);letter-spacing:0.15em;color:var(--amber);margin-bottom:2px}

.wave{display:flex;align-items:center;justify-content:center;gap:3px;height:45px;margin-bottom:12px}
.wave i{display:block;width:3.5px;border-radius:3px;background:rgba(255,255,255,0.25);transition:background .2s}.wave i.on{background:var(--amber)}

/* Timeline & Interactive Lists */
.tl{text-align:left;margin:0 0 12px 6px;padding-left:16px;border-left:1px dashed var(--glass-border)}
.tl .it{display:flex;gap:12px;margin-bottom:14px;animation:cinematicIn 0.5s both}
.tl .dot{flex:none;color:var(--rose);font-size:15px;line-height:1.3;margin-left:-25px;background:var(--bg-base);border-radius:50%}
.tl b{display:block;font-family:var(--disp);font-weight:400;font-size:1.1rem;line-height:1.35;color:#fff}.tl small{color:var(--amber);font-size:10px;letter-spacing:0.15em}

.bi{display:flex;width:100%;gap:12px;align-items:center;text-align:left;font:inherit;color:var(--ink);background:var(--glass);border:1px solid var(--glass-border);border-radius:16px;padding:12px 16px;margin-bottom:10px;cursor:pointer;backdrop-filter:blur(10px);transition:all 0.25s}
.bi span:first-child{color:var(--rose);font-size:16px}.bi.on{background:rgba(255,141,161,0.22);border-color:var(--rose);transform:translateX(4px)}

.env{display:flex;gap:10px;margin-bottom:14px}
.ev{flex:1;min-height:85px;padding:10px 6px;border-radius:14px;background:#fcf8f2;color:#3b1d3d;border:0;font:inherit;font-size:10.5px;font-weight:600;line-height:1.3;cursor:pointer;box-shadow:0 10px 25px rgba(0,0,0,0.3);transition:transform 0.3s}
.ev:hover{transform:translateY(-3px)}
.ev::before{content:'✉';display:block;font-size:20px;margin-bottom:4px;color:#8a325b}.ev.on{opacity:0.55;transform:scale(0.96)}
.openmsg{min-height:5.4em;padding:14px 18px;text-align:left;border-left:2.5px solid var(--rose);font-family:var(--hand);font-size:1.45rem;line-height:1.35;color:#fff1d6;background:var(--glass);border-radius:0 16px 16px 0;backdrop-filter:blur(10px)}

.fl{position:absolute;bottom:-30px;z-index:25;pointer-events:none;color:var(--amber);animation:rise linear forwards}
@keyframes rise{to{transform:translateY(-110vh) rotate(25deg);opacity:0}}

.arr{position:absolute;bottom:14px;z-index:8;width:40px;height:40px;border-radius:50%;border:1px solid var(--glass-border);background:var(--glass);backdrop-filter:blur(10px);color:var(--champ);font-size:20px;line-height:1;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:transform 0.2s}
.arr:hover{transform:scale(1.1)}
.arr.l{left:16px}.arr.r{right:16px}.arr.off{visibility:hidden}

.tip{position:absolute;bottom:64px;left:50%;transform:translateX(-50%);z-index:8;padding:8px 16px;border-radius:99px;background:rgba(10,6,18,0.75);border:1px solid var(--glass-border);font-size:10px;letter-spacing:0.12em;white-space:nowrap;opacity:0;animation:tipf 6s 3s forwards;pointer-events:none;backdrop-filter:blur(8px)}
.tip.gone{display:none}@keyframes tipf{10%,80%{opacity:1}100%{opacity:0}}

.best{font-size:11.5px;color:var(--amber);font-style:italic}
.zoom{position:absolute;inset:0;z-index:20;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;padding:2rem;text-align:center;background:rgba(10,6,18,0.88);backdrop-filter:blur(16px);animation:cinematicIn 0.4s both}
.zoom img{width:min(72vw,44vh,310px);aspect-ratio:4/5;object-fit:cover;padding:10px;background:#fcf8f2;border-radius:8px;transform:rotate(-1.5deg);box-shadow:0 25px 50px rgba(0,0,0,0.7)}
.zoom figcaption{font-family:var(--hand);font-size:1.6rem;color:#fff1d6;margin-top:8px}.zoom small{font-size:10px;letter-spacing:0.25em;color:var(--mute);text-transform:uppercase}
#t-names{font-family:'Great Vibes',cursive;font-style:normal;font-weight:400;font-size:clamp(2.6rem,11vw,3.5rem);color:#fff;text-shadow:0 0 30px rgba(255,141,161,0.6)}

/* Background Theme Variants */
body.bg-awan{--s0:#1f164c;--s1:#64347a;--s2:#c46e66;--amber:#ffd9b8;--rose:#ff9db4}
body.bg-malam{--s0:#050816;--s1:#0f1948;--s2:#2d2a78;--amber:#ffd9a0;--champ:#efe6d8;--mute:#cfc9ea;--line:rgba(220,215,255,.3)}
body.bg-awan .sky::after{height:150px;opacity:0.85;background:radial-gradient(ellipse 60% 100% at 18% 100%,rgba(255,255,255,.45),transparent 70%),radial-gradient(ellipse 55% 90% at 78% 100%,rgba(255,228,218,.4),transparent 70%),radial-gradient(ellipse 90% 70% at 50% 112%,rgba(255,255,255,.5),transparent 70%);-webkit-mask-image:none;mask-image:none}
body.bg-malam .sky::before{display:none}
.clouds{position:absolute;inset:0;overflow:hidden;pointer-events:none}
.clouds i{position:absolute;left:0;border-radius:50%;background:rgba(255,255,255,.15);filter:blur(24px);animation:cloud linear infinite}
@keyframes cloud{from{transform:translateX(-40vw)}to{transform:translateX(130vw)}}
.clouds i.shoot{width:100px;height:2px;border-radius:2px;filter:none;background:linear-gradient(90deg,#fff,transparent);opacity:0;animation:shoot 9s linear infinite}
@keyframes shoot{0%{opacity:0;transform:translate(0,0) rotate(-28deg)}3%{opacity:1}12%{opacity:0;transform:translate(-230px,125px) rotate(-28deg)}100%{opacity:0}}
body.bg-awan .clouds i.shoot,body.bg-malam .clouds i:not(.shoot),body.bg-senja .clouds{display:none}
.aurora{display:none;position:absolute;top:0;left:-10%;right:-10%;height:46%;pointer-events:none;filter:blur(22px);background:radial-gradient(ellipse at 30% 0,rgba(255,143,168,.35),transparent 60%),radial-gradient(ellipse at 72% 8%,rgba(120,225,205,.25),transparent 60%);animation:aur 12s ease-in-out infinite alternate}
body.bg-malam .aurora{display:block}@keyframes aur{to{transform:translateX(6%) skewX(-6deg);opacity:.7}}

.ic{width:1.15em;height:1.15em;margin-right:.5em;vertical-align:-.22em;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}
.eyebrow .ic{width:1em;height:1em;margin-right:.6em;vertical-align:-.15em}
.pass{position:relative}
.stamp{position:absolute;right:16px;top:38%;padding:3px 12px;border:2px solid #8a325b;border-radius:8px;color:#8a325b;font:600 12px var(--mono);letter-spacing:.22em;background:rgba(252,248,242,.92);opacity:0;transform:rotate(-14deg) scale(1.7);transition:opacity .25s,transform .35s cubic-bezier(.2,1.4,.4,1)}
.pass.checked .stamp{opacity:1;transform:rotate(-14deg) scale(1)}
.inner #t-names{font-size:clamp(2.2rem,9vw,2.9rem);margin-bottom:0}
.mini{position:absolute;top:40px;right:22px;z-index:9;width:36px;height:36px;border-radius:50%;border:1px solid var(--glass-border);background:var(--glass);color:var(--amber);font-size:15px;cursor:pointer;display:flex;align-items:center;justify-content:center;backdrop-filter:blur(10px);transition:box-shadow .4s}
.mini.play{box-shadow:0 0 0 4px rgba(255,204,165,.22),0 0 18px rgba(255,204,165,.35)}
.ann{position:absolute;top:44px;left:50%;z-index:7;max-width:calc(100% - 56px);padding:7px 16px;border-radius:99px;background:rgba(10,6,18,.72);border:1px solid var(--glass-border);font:italic 400 .95rem var(--disp);color:var(--champ);text-align:center;opacity:0;pointer-events:none;transform:translateX(-50%)}
.ann.show{animation:annf 3.2s ease both}
@keyframes annf{0%{opacity:0;transform:translate(-50%,-8px)}12%,78%{opacity:1;transform:translate(-50%,0)}100%{opacity:0;transform:translate(-50%,0)}}
.sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
.zoom:focus{outline:none}
.clouds i{will-change:transform}

.skyph{position:absolute;inset:0;z-index:-1;display:none}
body.phased .skyph{display:block}
.skyph i{position:absolute;inset:0;opacity:0;transition:opacity 1.8s ease}
.skyph i.on{opacity:1}
.skyph i:nth-child(1){background:linear-gradient(160deg,#050816,#0f1948 55%,#2d2a78)}
.skyph i:nth-child(2){background:linear-gradient(160deg,#1c1752,#5a2c78 55%,#8f3d62)}
.skyph i:nth-child(3){background:linear-gradient(160deg,#0b1f4d,#1d4a86 55%,#2a5f96)}
.skyph i:nth-child(4){background:linear-gradient(160deg,#2a1450,#6a2a66 55%,#8c3c48)}
body.phased{--mute:#ecdcea;--amber:#ffd9b8;--champ:#fdf3e7}
body.phased p,body.phased .eyebrow{text-shadow:0 1px 8px rgba(0,0,0,.35)}
#stars{transition:opacity 1.8s}
body.phased[data-ph="1"] #stars{opacity:.55}
body.phased[data-ph="2"] #stars{opacity:.2}
body.phased[data-ph="3"] #stars{opacity:.4}

/* ===== JALAN MENUJU KAMU (AVATAR BULAT & KARTU POPUP KOTAK) ===== */
.road{position:relative;width:min(100%,330px,calc(42vh*.833));aspect-ratio:300/360;margin:0 auto 10px;touch-action:none}
.road svg{position:absolute;inset:0;width:100%;height:100%;overflow:visible}
.rd-e,.rd-b,.rd-l,.rd-glow{fill:none;stroke-linecap:round}
.rd-e{stroke:rgba(255,205,190,.28);stroke-width:36}
.rd-b{stroke:rgba(12,6,24,.78);stroke-width:30}
.rd-l{stroke:var(--amber);stroke-width:1.8;stroke-dasharray:6 8;opacity:.65}
.rd-glow{stroke:var(--rose);stroke-width:4.5;filter:drop-shadow(0 0 8px var(--rose));transition:stroke 0.5s}

/* Checkpoint di tengah jalur */
.cp-node{position:absolute;width:24px;height:24px;transform:translate(-50%,-50%);border-radius:50%;background:rgba(25,12,42,.9);border:1.5px solid var(--amber);color:var(--amber);font-size:12px;display:flex;align-items:center;justify-content:center;box-shadow:0 0 12px rgba(255,204,165,.4);transition:all 0.4s cubic-bezier(.175,.885,.32,1.275);z-index:1;pointer-events:none}
.cp-node.hit{background:var(--rose);border-color:#fff;color:#fff;transform:translate(-50%,-50%) scale(1.25);box-shadow:0 0 18px var(--rose)}

/* Kartu Pop-up Checkpoint (Kotak Foto + Teks) */
.cp-toast{
  position:absolute;top:50%;left:50%;
  transform:translate(-50%,-50%) scale(0.9);
  width:min(68vw,224px);aspect-ratio:1/1;
  padding:12px;border-radius:18px;
  background:rgba(18,8,38,.94);border:1.5px solid var(--rose);
  color:var(--champ);font-family:var(--hand);font-size:1.25rem;line-height:1.22;
  box-shadow:0 14px 32px rgba(0,0,0,.72);
  opacity:0;pointer-events:none;z-index:18;
  transition:all 0.35s cubic-bezier(.16,1,.3,1);
  display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;text-align:center
}
.cp-toast.show{opacity:1;transform:translate(-50%,-50%) scale(1)}
.cp-toast img{
  flex:none;width:58%;aspect-ratio:1/1;
  object-fit:cover;border-radius:10px;border:2px solid #fcf8f2;
  box-shadow:0 6px 14px rgba(0,0,0,.5)
}
.cp-toast span{
  flex:none;width:100%;
  display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden
}

/* Jejak Hati saat foto digeser */
.road-trail{position:absolute;transform:translate(-50%,-50%);color:var(--rose);font-size:12px;pointer-events:none;animation:trailFade 1s ease-out forwards;z-index:1}
@keyframes trailFade{0%{opacity:.9;transform:translate(-50%,-50%) scale(1)}100%{opacity:0;transform:translate(-50%,-90%) scale(0.4)}}

/* Foto Penerima & Pengirim: Bulat Penuh */
.rav{
  position:absolute;width:17%;aspect-ratio:1/1;padding:0;
  transform:translate(-50%,-50%);border-radius:50%;overflow:visible;
  display:flex;align-items:center;justify-content:center;border:2px solid var(--amber);
  background:linear-gradient(135deg,#fff3eb,#f2b8a2);color:#1c102b;font:600 1.4rem var(--disp);
  box-shadow:0 8px 20px rgba(0,0,0,.5);transition:transform 0.35s cubic-bezier(.2,1.4,.4,1), box-shadow 0.4s
}
.rav-in{width:100%;height:100%;border-radius:50%;overflow:hidden;display:flex;align-items:center;justify-content:center}
.rav img{width:100%;height:100%;border-radius:50%;object-fit:cover;pointer-events:none}
.rav.me{z-index:3;cursor:grab;touch-action:none;box-shadow:0 0 0 5px rgba(255,204,165,.25),0 8px 22px rgba(0,0,0,.55)}
.rav.me.drag{cursor:grabbing;transform:translate(-50%,-50%) scale(1.1);transition:none}
.rav.me.met{box-shadow:0 0 0 8px rgba(255,141,161,.6),0 0 32px rgba(255,141,161,.95);transform:translate(-50%,-50%) scale(1.12)}
.rav.to.met{border-color:var(--rose);box-shadow:0 0 0 8px rgba(255,204,165,.55),0 0 28px var(--rose);transform:translate(-50%,-50%) scale(1.12)}

/* Gelembung Teks Kejutan saat bertemu */
.speech-bubble{position:absolute;bottom:calc(100% + 10px);left:50%;transform:translateX(-50%) scale(0);background:linear-gradient(135deg,#fff6f0,#ffe3d6);color:#1c102b;padding:6px 12px;border-radius:12px;font-family:var(--hand);font-size:1.25rem;font-weight:700;white-space:nowrap;box-shadow:0 8px 20px rgba(0,0,0,0.45);border:1.5px solid var(--rose);transition:transform 0.45s cubic-bezier(0.175, 0.885, 0.32, 1.275);z-index:20;pointer-events:none}
.speech-bubble::after{content:'';position:absolute;top:100%;left:50%;transform:translateX(-50%);border-width:6px 6px 0;border-style:solid;border-color:#ffe3d6 transparent;display:block;width:0}
.rav.met .speech-bubble{transform:translateX(-50%) scale(1)}

/* Kartu Kejutan di akhir jalan */
.road-sur{position:absolute;inset:-8px;z-index:30;display:flex;align-items:center;justify-content:center;padding:14px;border-radius:22px;background:rgba(10,6,18,.88);backdrop-filter:blur(10px);animation:cinematicIn .5s both}
.rs-card{width:100%;text-align:center}
.rs-card small{display:block;font-size:10px;letter-spacing:.3em;color:var(--amber);margin-bottom:10px}
.rs-faces{display:flex;align-items:center;justify-content:center;gap:10px;margin-bottom:12px}
.rs-faces i{width:64px;height:64px;border-radius:50%;border:2px solid var(--amber);background:#f2b8a2 center/cover;display:flex;align-items:center;justify-content:center;font:600 1.5rem var(--disp);font-style:normal;color:#1c102b}
.rs-faces b{color:var(--rose);font-size:22px}
.rs-card h3{font-family:var(--disp);font-style:italic;font-weight:400;font-size:1.3rem;color:#fff;margin-bottom:6px}
.rs-card p{font-size:12.5px;margin-bottom:12px;white-space:pre-line}

@media(max-width:879px){
  :root{--frame:0px}
  .sky,.win{border-radius:0}
  .lights{top:calc(env(safe-area-inset-top,0px) + 22px)}
  .stage{padding-top:calc(3.8rem + env(safe-area-inset-top,0px));padding-bottom:calc(3.4rem + env(safe-area-inset-bottom,0px))}
  .dots{bottom:calc(20px + env(safe-area-inset-bottom,0px))}
  .arr{bottom:calc(14px + env(safe-area-inset-bottom,0px))}
  .mini{top:calc(40px + env(safe-area-inset-top,0px))}
  .ann{top:calc(44px + env(safe-area-inset-top,0px))}
}
@media(min-width:880px){
  body{font-size:15px;background:#07030d}
  :root{--frame:10px}
  .sky,.win{border-radius:36px}
  .stage{padding:4.6rem 4rem 4rem}
  .inner{max-width:580px}
  h1{font-size:clamp(2.2rem,3.4vw,3.1rem)}h2{font-size:1.7rem}
  .km{font-size:4.6rem}.ph{width:min(34vw,52vh,380px)}
  .btn,.row{max-width:440px;margin-inline:auto}
  .road{width:min(100%,420px,calc(52vh*.833))}
  .mribbon{grid-auto-columns:minmax(96px, 112px);gap:12px}
  .lights{left:6%;right:6%}
}

@media(prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:.01ms!important;animation-iteration-count:1!important;transition-duration:.01ms!important}}
</style>
</head>
<body class="bg-{{ $bg }}{{ $phased ? ' phased' : '' }}">
@if ($locked)
<div class="sky"><div id="stars"></div>
  <section class="stage on"><div class="inner">
    <p class="eyebrow">Kado perjalanan</p><h1>Pintu kabin belum dibuka</h1><p>Terbuka pada<br><strong>{{ $unlockLabel }}</strong></p>
    <div class="cd"><div><b id="kd">0</b><small>HARI</small></div><div><b id="kh">0</b><small>JAM</small></div><div><b id="kmn">0</b><small>MENIT</small></div><div><b id="ks">0</b><small>DETIK</small></div></div>
  </div></section>
</div><div class="win" aria-hidden="true"></div>
<script>
(function () {
  const g = id => document.getElementById(id), target = {{ $unlockTs }} * 1000, off = {{ $serverNowMs }} - Date.now(); let done = false;
  for (let i = 0; i < 40; i++) { const s = document.createElement('i'); s.style.cssText = `left:${Math.random() * 100}%;top:${Math.random() * 78}%;animation-delay:-${Math.random() * 3}s`; g('stars').appendChild(s); }
  function tick() { const left = Math.max(0, target - (Date.now() + off)), s = Math.floor(left / 1000); g('kd').textContent = Math.floor(s / 86400); g('kh').textContent = Math.floor(s % 86400 / 3600); g('kmn').textContent = Math.floor(s % 3600 / 60); g('ks').textContent = s % 60; if (left <= 0 && !done) { done = true; setTimeout(() => location.reload(), 1200); } }
  tick(); setInterval(tick, 1000);
})();
</script>
@else
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false"><defs>
<symbol id="i-heart" viewBox="0 0 24 24"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21.2l7.8-7.7 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></symbol>
<symbol id="i-chat" viewBox="0 0 24 24"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8z"/></symbol>
<symbol id="i-copy" viewBox="0 0 24 24"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 0 1 2-2h9"/></symbol>
<symbol id="i-refresh" viewBox="0 0 24 24"><path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/></symbol>
<symbol id="i-mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></symbol>
<symbol id="i-pin" viewBox="0 0 24 24"><path d="M12 21s-7-6-7-11a7 7 0 0 1 14 0c0 5-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></symbol>
<symbol id="i-plane" viewBox="0 0 24 24"><path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/></symbol>
</defs></svg>
<script>setTimeout(function(){var l=document.getElementById('loader');if(l&&!window.__milesReady){l.innerHTML='<div class="ld-in"><p class="ld-for">Ups</p><p>Halaman belum bisa dimuat dengan sempurna.</p><a class="btn" href="">Muat ulang</a></div>';}},12000);</script>
<div class="loader" id="loader" role="status" aria-live="polite">
  <div class="ld-in">
    <p class="ld-for">Untuk</p><div class="ld-name" id="ld-name"></div>
    <svg class="ld-svg" viewBox="0 0 300 150" aria-hidden="true">
      <path id="ld-arc" d="M34 118 Q150 -28 266 118" fill="none" stroke="rgba(255,214,200,.3)" stroke-width="1.5" stroke-dasharray="3 6"/>
      <path id="ld-trail" d="M34 118 Q150 -28 266 118" fill="none" stroke="#ffcca5" stroke-width="2.2" stroke-linecap="round"/>
      <circle class="ld-dot" cx="34" cy="118" r="5"/><circle class="ld-dot" cx="266" cy="118" r="5"/>
      <text id="ld-plane" text-anchor="middle" dominant-baseline="central">✈</text>
      <text id="ld-heart" x="150" y="62" font-size="30" text-anchor="middle" opacity="0">♥</text>
    </svg>
    <div class="ld-pct" id="ld-pct">0%</div><div class="ldmsg" id="ld-msg">Memeriksa penerbangan…</div><div class="ld-fl" id="ld-fl"></div>
  </div>
</div>
<div class="sky" id="app">
  <div class="skyph" id="skyph" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
  <div id="stars" aria-hidden="true"></div><div class="clouds" id="clouds" aria-hidden="true"></div><div class="aurora" aria-hidden="true"></div>
  <div class="lights" id="lights" aria-hidden="true"><i id="la"></i><i id="lb"></i></div>
  <div class="dots" id="dots" aria-hidden="true"></div>
  <div class="zoom hidden" id="zoom" tabindex="-1" role="dialog" aria-modal="true" aria-label="Foto kenangan"><img id="zImg" alt=""><figcaption id="zCap"></figcaption><small>Ketuk untuk menutup</small></div>
  <button class="arr l off" id="hl" type="button" aria-label="Sebelumnya">‹</button><button class="arr r" id="hr" type="button" aria-label="Berikutnya">›</button>
  <div class="tip" id="tip">Geser, ketuk tepi layar, atau pakai panah</div><div class="sr" id="live" aria-live="polite"></div>
  <button class="mini hidden" id="mini" type="button" aria-label="Putar atau jeda lagu">♪</button><div class="ann" id="ann" aria-hidden="true"></div>

  <!-- ===== BABAK 1 · BOARDING ===== -->
  @if (in_array('music', $flow))
  <section class="stage" data-k="music"><div class="inner np" id="np" data-fit>
    <p class="eyebrow">Hiburan kabin</p><h2>{{ $copy['music_title'] }}</h2>
    <div class="vwrap" id="vwrap" aria-hidden="true"><div class="vinyl"><div class="vlab">✦</div></div><div class="arm"></div></div>
    @unless ($ytId)
    <div class="spw"><div id="sp-embed"></div></div>
    @endunless
    <button class="btn" id="m-play" type="button">▶ Putar lagu</button>
    <div class="mprog" aria-hidden="true"><i id="m-prog"></i></div>
    <div class="msg" id="m-note" role="status"></div>
    <div class="dedic"><small>Pesan dari <span id="m-sender"></span></small><span id="m-sn"></span></div>
  </div></section>
  @endif

  <section class="stage" data-k="boarding"><div class="inner" data-fit>
    <p class="eyebrow"><svg class="ic" aria-hidden="true"><use href="#i-plane"/></svg>Boarding pass</p><h2>{{ $copy['boarding_title'] }}</h2>
    <button class="pass" id="pass" type="button" aria-label="Check-in: ketuk tiket">
      <span class="pt"><small>DARI → KE</small><span class="rt" id="rt"></span><span class="meta-flex"><span><small>PENUMPANG</small><strong id="pn"></strong></span><span><small>PENERBANGAN</small><strong id="pf"></strong></span></span></span>
      <span class="pb"><span class="meta-flex"><span><small>GERBANG</small><strong id="pg"></strong></span><span><small>WAKTU</small><strong id="pd"></strong></span></span><small id="pl"></small><span class="bar"></span></span>
      <span class="stamp" aria-hidden="true">CHECKED IN</span>
    </button>
    <p id="tk-h">{{ $copy['boarding_hint'] }}</p>
  </div></section>

  <!-- ===== BABAK 2 · TAKE-OFF ===== -->
  <section class="stage" data-k="clocks"><div class="inner" data-fit>
    <p class="eyebrow">Dua jam · dua langit</p>
    <div class="split">
      <div class="pane" id="pa"><i class="orb"></i><span class="city" id="ca"></span><span class="time" id="ta"></span><small id="da"></small></div>
      <div class="pane" id="pb"><i class="orb"></i><span class="city" id="cb"></span><span class="time" id="tb"></span><small id="db"></small></div>
    </div>
    <h1 id="clk-h"></h1><p id="clk-d"></p><p class="best" id="clk-best"></p><p class="tap">Geser atau ketuk tepi layar ›</p>
  </div></section>

  <section class="stage" data-k="route"><div class="inner" data-fit>
    <p class="eyebrow"><svg class="ic" aria-hidden="true"><use href="#i-plane"/></svg>Miles Apart</p><h1 id="t-names"></h1>
    <div class="km" id="km">0</div>
    <p id="kmu" style="margin-bottom:8px">kilometer dari <span id="n1"></span> ke <span id="n2"></span></p>
    <div class="map" id="map"></div><div class="info" id="info" role="status">Ketuk salah satu kota untuk melihat jam di sana.</div>
    <button class="btn ghost" id="hug" type="button"><svg class="ic" aria-hidden="true"><use href="#i-heart"/></svg>Kirim pelukan</button>
  </div></section>

  <!-- ===== BABAK 3 · CRUISING ===== -->
  @if (in_array('album', $flow))
  <section class="stage" data-k="album"><div class="inner" data-fit>
    <p class="eyebrow">Album kenangan</p>
    <figure class="ph"><img id="alImg" alt=""></figure>
    <p class="cap" id="alCap" aria-live="polite"></p><div class="ticks" id="alT"></div>
  </div></section>
  @endif

  @if (in_array('road', $flow))
  <section class="stage" data-k="road"><div class="inner" data-fit>
    <p class="eyebrow">Jalan menuju kamu</p><h2>Seret fotomu sampai bertemu</h2>
    <div class="road" id="road">
      <div class="cp-toast" id="cp-toast"></div>
      <svg id="rsvg" viewBox="0 0 300 360" aria-hidden="true">
        <path class="rd-e" d="M45 322C45 252 255 282 255 212C255 142 45 172 45 102C45 40 150 62 150 30"/>
        <path class="rd-b" d="M45 322C45 252 255 282 255 212C255 142 45 172 45 102C45 40 150 62 150 30"/>
        <path class="rd-l" id="rpath" d="M45 322C45 252 255 282 255 212C255 142 45 172 45 102C45 40 150 62 150 30"/>
        <path class="rd-glow" id="rglow" d="M45 322C45 252 255 282 255 212C255 142 45 172 45 102C45 40 150 62 150 30"/>
      </svg>
      <div id="cp-layer"></div>
      <div class="rav to" id="rto" aria-hidden="true"><div class="rav-in"></div></div>
      <button class="rav me" id="rme" type="button">
        <span class="speech-bubble" id="sb-txt">Akhirnya ketemu! ♥</span>
        <div class="rav-in"></div>
      </button>
      <div class="road-sur hidden" id="road-sur">
        <div class="rs-card">
          <small>KEJUTAN UNTUKMU</small>
          <div class="rs-faces"><i id="rs-a"></i><b>♥</b><i id="rs-b"></i></div>
          <h3 id="rs-t">Voucher Pelukan</h3>
          <p id="rs-m"></p>
          <button class="btn" id="rs-next" type="button">Lanjut ›</button>
        </div>
      </div>
    </div>
    <p id="road-stat">Seret fotomu melewati bintang kenangan</p>
    <div class="msg" id="road-msg" role="status"></div>
    <button class="quiet" id="r-skip" type="button">Lewati ›</button>
  </div></section>
  @endif

  @if (in_array('line', $flow))
  <section class="stage" data-k="line"><div class="inner" data-fit>
    <p class="eyebrow">Perjalanan kita</p><h2 id="tg-h"></h2><div class="tl" id="tl" aria-live="polite"></div><p class="tap">Ketuk tepi kanan untuk melanjutkan cerita</p>
  </div></section>
  @endif

  @if (in_array('game', $flow))
  <section class="stage" data-k="game"><div class="inner" data-fit>
    <p class="eyebrow">Game kenangan</p><h2>Pasangkan foto kenangan kita</h2><p id="game-stat">Langkah: 0 · Ketuk dua kartu yang sama</p>
    <div class="mribbon" id="mgrid"></div><div class="msg" id="game-msg" role="status"></div>
    <button class="quiet" id="g-skip" type="button">Lewati game ›</button>
  </div></section>
  @endif

  @if (in_array('bucket', $flow))
  <section class="stage" data-k="bucket"><div class="inner" data-fit>
    <p class="eyebrow">Saat kita bertemu</p><h2>Yang ingin kita lakukan</h2><div id="bl"></div>
    <div class="msg" id="bl-msg" role="status"></div><a class="btn" id="bl-wa" href="#" target="_blank" rel="noopener"><svg class="ic" aria-hidden="true"><use href="#i-chat"/></svg>Kirim pilihanku</a>
  </div></section>
  @endif

  @if (in_array('open', $flow))
  <section class="stage" data-k="open"><div class="inner" data-fit>
    <p class="eyebrow">Buka saat…</p><div class="env" id="env"></div><div class="openmsg" id="om" aria-live="polite"></div>
  </div></section>
  @endif

  @if (in_array('ask', $flow))
  <section class="stage" data-k="ask"><div class="inner" data-fit>
    <p class="eyebrow">Satu pertanyaan</p><div class="qbox" id="q" role="status"></div>
    <textarea id="ans" maxlength="600" placeholder="Tulis jawabanmu di sini…" aria-label="Jawabanmu"></textarea>
    <a class="btn" id="wa-q" href="#" target="_blank" rel="noopener"><svg class="ic" aria-hidden="true"><use href="#i-chat"/></svg>Kirim lewat WhatsApp</a>
    <div class="row"><button class="btn ghost" id="copy" type="button"><svg class="ic" aria-hidden="true"><use href="#i-copy"/></svg>Salin</button><button class="btn ghost" id="q-next" type="button"><svg class="ic" aria-hidden="true"><use href="#i-refresh"/></svg>Lainnya</button></div>
    <div class="msg" id="ans-msg" role="status"></div>
  </div></section>
  @endif

  @if (in_array('voice', $flow))
  <section class="stage" data-k="voice"><div class="inner" data-fit>
    <p class="eyebrow">Pesan suara</p><h2>Dengarkan suaraku</h2>
    <div class="wave" id="wave" aria-hidden="true"></div><div class="player"><button class="pbtn" id="play" type="button" aria-label="Putar pesan suara">▶</button><input type="range" id="seek" min="0" max="100" value="0" aria-label="Posisi"><span class="tm" id="tm">0:00</span></div>
    <div class="msg" id="v-msg" role="status"></div><div class="trans" id="trans"></div>
  </div></section>
  @endif

  <!-- ===== BABAK 4 · LANDING ===== -->
  <section class="stage" data-k="letter"><div class="inner" data-fit>
    <p class="eyebrow">Surat untukmu</p><div class="paper" id="paper" aria-live="polite"></div><p class="tap">Ketuk tepi kanan untuk lanjut membaca</p>
  </div></section>

  <section class="stage" data-k="landing"><div class="inner" data-fit>
    <p class="eyebrow" id="cd-e">Bersiap mendarat</p><h2 id="cd-t">{{ $copy['landing_title'] }}</h2>
    <div class="cd" id="cd"><div><b id="d">0</b><small>HARI</small></div><div><b id="h">0</b><small>JAM</small></div><div><b id="m">0</b><small>MENIT</small></div><div><b id="s">0</b><small>DETIK</small></div></div>
    <p id="cd-s"></p><span class="place" id="place"></span>
    <button class="btn" id="reveal" type="button">{{ $copy['landing_button'] }}</button>
    <a class="btn ghost" id="miss" href="#" target="_blank" rel="noopener"><svg class="ic" aria-hidden="true"><use href="#i-mail"/></svg>Kirim rindu</a>
    <div class="surprise hidden" id="sur"></div>
    <a class="btn hidden" id="wa" href="#" target="_blank" rel="noopener"><svg class="ic" aria-hidden="true"><use href="#i-heart"/></svg>Aku juga tidak sabar</a>
    <button class="quiet" id="again" type="button">Ulangi dari awal</button>
  </div></section>
</div>
<div class="win" aria-hidden="true"></div>

<script>
const cfg = {
  sender: {{ $J(data_get($p, 'sender_name') ?: ($demo ? 'Nama Pengirim' : '')) }}, recipient: {{ $J(data_get($p, 'recipient_name') ?: ($demo ? 'Nama Penerima' : '')) }}, whatsapp: {{ $J($wa) }},
  sCity: {{ $J($pick('sender_city', $demo ? 'Bandung' : '')) }}, rCity: {{ $J($pick('recipient_city', $demo ? 'Tokyo' : '')) }},
  sCoords: {{ $J($coords($cf['sender_coords'] ?? null)) }}, rCoords: {{ $J($coords($cf['recipient_coords'] ?? null)) }},
  sTz: {{ $J($sTz) }}, rTzC: {{ $J($rTzC) }}, milestones: {{ $J($milestones) }}, together: {{ $J($togetherSince) }}, bucket: {{ $J($bucket) }}, openWhen: {{ $J($openWhen) }},
  rTs: {{ $J($rTs) }}, rLabel: {{ $J($rLabel) }}, rPlace: {{ $J($pick('reunion_place', $demo ? 'Bandara Soekarno-Hatta' : '')) }},
  flight: {{ $J($pick('flight_no', $demo ? 'LD 214' : 'LD 001')) }}, gate: {{ $J($pick('gate', $demo ? 'B7' : '—')) }}, tNote: {{ $J($pick('ticket_note', '')) }},
  photos: {{ $J($photos) }}, voiceUrl: {{ $J($voiceUrl) }}, voiceText: {{ $J($pick('voice_transcript')) }},
  song: {{ $J($song) }}, ytId: {{ $J($ytId) }}, songNote: {{ $J($songNote) }}, questions: {{ $J($questions) }}, letter: {{ $J($letter) }},
  surprise: {{ $J($pick('surprise_message', 'Sampai jumpa di hari itu.')) }},
  roadVoucher: {{ $J($pick('road_voucher', 'Voucher: 1× pelukan terlama, berlaku saat kita bertemu ♥')) }},
  senderPhoto: {{ $J($senderPhoto) }}, recipientPhoto: {{ $J($recipientPhoto) }},
  flow: {{ $J($flow) }}
};
const CITY = {jakarta:[-6.2,106.85,'Asia/Jakarta'],semarang:[-6.97,110.42,'Asia/Jakarta'],malang:[-7.98,112.63,'Asia/Jakarta'],palembang:[-2.99,104.76,'Asia/Jakarta'],pontianak:[-0.03,109.33,'Asia/Pontianak'],balikpapan:[-1.24,116.83,'Asia/Makassar'],manado:[1.47,124.84,'Asia/Makassar'],kairo:[30.04,31.24,'Africa/Cairo'],cairo:[30.04,31.24,'Africa/Cairo'],perth:[-31.95,115.86,'Australia/Perth'],bandung:[-6.92,107.61,'Asia/Jakarta'],surabaya:[-7.25,112.75,'Asia/Jakarta'],yogyakarta:[-7.8,110.36,'Asia/Jakarta'],medan:[3.59,98.67,'Asia/Jakarta'],makassar:[-5.15,119.43,'Asia/Makassar'],denpasar:[-8.65,115.22,'Asia/Makassar'],bali:[-8.65,115.22,'Asia/Makassar'],jayapura:[-2.53,140.72,'Asia/Jayapura'],singapura:[1.35,103.82,'Asia/Singapore'],singapore:[1.35,103.82,'Asia/Singapore'],'kuala lumpur':[3.14,101.69,'Asia/Kuala_Lumpur'],bangkok:[13.76,100.5,'Asia/Bangkok'],tokyo:[35.68,139.69,'Asia/Tokyo'],osaka:[34.69,135.5,'Asia/Tokyo'],seoul:[37.57,126.98,'Asia/Seoul'],sydney:[-33.87,151.21,'Australia/Sydney'],melbourne:[-37.81,144.96,'Australia/Melbourne'],dubai:[25.2,55.27,'Asia/Dubai'],istanbul:[41.01,28.98,'Europe/Istanbul'],amsterdam:[52.37,4.9,'Europe/Amsterdam'],london:[51.51,-0.13,'Europe/London'],paris:[48.86,2.35,'Europe/Paris'],berlin:[52.52,13.4,'Europe/Berlin'],'new york':[40.71,-74.0,'America/New_York'],'los angeles':[34.05,-118.24,'America/Los_Angeles'],toronto:[43.65,-79.38,'America/Toronto']};
const NIL = document.createElement('div'), $ = id => document.getElementById(id) || NIL, reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
const buzz = ms => { try { navigator.vibrate && navigator.vibrate(ms); } catch (e) {} };
function lookup(n, c) { if (Array.isArray(c) && c.length >= 2) return {name: n, lat: +c[0], lon: +c[1], tz: c[2] || null}; const k = CITY[String(n).toLowerCase().trim()]; return k ? {name: n, lat: k[0], lon: k[1], tz: k[2]} : {name: n, lat: null, lon: null, tz: null}; }
const A = lookup(cfg.sCity, cfg.sCoords), B = lookup(cfg.rCity, cfg.rCoords), known = A.lat !== null && B.lat !== null;
if (cfg.sTz) A.tz = cfg.sTz; if (cfg.rTzC) B.tz = cfg.rTzC;
function km(a, b) { const r = x => x * Math.PI / 180, h = Math.sin(r(b.lat - a.lat) / 2) ** 2 + Math.cos(r(a.lat)) * Math.cos(r(b.lat)) * Math.sin(r(b.lon - a.lon) / 2) ** 2; return Math.round(2 * 6371 * Math.asin(Math.sqrt(h))); }
const fmtDate = ms => new Date(ms).toLocaleDateString('id-ID', {day: 'numeric', month: 'long', year: 'numeric'});

// Bintang & partikel latar
for (let i = 0; i < 46; i++) { const s = document.createElement('i'); s.style.cssText = `left:${Math.random() * 100}%;top:${Math.random() * 78}%;animation-delay:-${Math.random() * 3}s;transform:scale(${.6 + Math.random()})`; $('stars').appendChild(s); }
if (!reduce) { ['♥', '✦', '♥', '✈', '♥', '✧'].forEach((g, i) => { const s = document.createElement('span'); s.className = 'bgh'; s.textContent = g; s.style.cssText = `left:${8 + i * 16}%;font-size:${14 + (i % 3) * 7}px;animation-duration:${18 + i * 4}s;animation-delay:-${i * 5}s`; $('app').appendChild(s); }); }
for (let i = 0, n = matchMedia('(max-width:600px)').matches ? 4 : 7; i < n; i++) { const c = document.createElement('i'), w = 120 + Math.random() * 160; c.style.cssText = `top:${8 + Math.random() * 60}%;width:${w}px;height:${w * .35}px;animation-duration:${60 + Math.random() * 50}s;animation-delay:-${Math.random() * 90}s;opacity:${.5 + Math.random() * .5}`; $('clouds').appendChild(c); }
for (let i = 0; i < 3; i++) { const c = document.createElement('i'); c.className = 'shoot'; c.style.cssText = `left:${35 + Math.random() * 55}%;top:${4 + Math.random() * 28}%;animation-delay:${i * 4 + Math.random() * 3}s`; $('clouds').appendChild(c); }
function sparks(list, n) { if (reduce) return; for (let i = 0; i < n; i++) { const s = document.createElement('span'); s.className = 'fl'; s.textContent = list[i % list.length]; s.style.cssText = `left:${Math.random() * 100}%;font-size:${16 + Math.random() * 20}px;animation-duration:${3.5 + Math.random() * 3.5}s;animation-delay:${Math.random() * 1.2}s`; $('app').appendChild(s); setTimeout(() => s.remove(), 8000); } }

// ===== Mesin Navigasi =====
const byK = {}; document.querySelectorAll('.stage').forEach(s => byK[s.dataset.k] = s);
const stages = cfg.flow.map(k => byK[k]).filter(Boolean), K = stages.map(s => s.dataset.k), hooks = {}; let cur = -1, ready = false, swiped = false;
stages.forEach(() => $('dots').appendChild(document.createElement('i')));
let ac = null;
function chime(freqs = [880, 1319]) { const AC = window.AudioContext || window.webkitAudioContext; if (!AC || reduce) return; try { ac = ac || new AC(); if (ac.state === 'suspended') ac.resume(); freqs.forEach((f, k) => { const o = ac.createOscillator(), g = ac.createGain(), t = ac.currentTime + k * .1; o.type = 'sine'; o.frequency.value = f; g.gain.setValueAtTime(.0001, t); g.gain.exponentialRampToValueAtTime(.04, t + .02); g.gain.exponentialRampToValueAtTime(.0001, t + .5); o.connect(g); g.connect(ac.destination); o.start(t); o.stop(t + .55); }); } catch (e) {} }
function fit() { const s = stages[cur]; if (!s) return; const b = s.querySelector('[data-fit]'); b.style.transform = 'none'; const cs = getComputedStyle(s), ah = s.clientHeight - parseFloat(cs.paddingTop) - parseFloat(cs.paddingBottom), aw = s.clientWidth - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight), sc = Math.max(.65, Math.min(1, ah / b.offsetHeight, aw / b.offsetWidth)); b.style.transform = sc < .985 ? `scale(${sc})` : ''; }
addEventListener('resize', fit);
let fq = 0; const fitSoon = () => { if (!fq) fq = requestAnimationFrame(() => { fq = 0; fit(); }); };
const PH = {music: 0, boarding: 0, clocks: 1, route: 1, album: 2, line: 2, bucket: 2, open: 2, ask: 2, game: 2, road: 2, voice: 2, letter: 3, landing: 3};
const ANN = ['', 'Lepas landas. Selamat menikmati perjalanan.', 'Kita sudah di ketinggian jelajah.', 'Kami mulai menurunkan ketinggian…'];
function announce(t) { if (!t) return; const a = $('ann'); a.textContent = t; a.classList.remove('show'); void a.offsetWidth; a.classList.add('show'); }
function show(i) {
  i = Math.max(0, Math.min(i, stages.length - 1)); if (cur >= 0 && i !== cur) chime(); const prev = cur, dir = i >= prev ? 1 : -1;
  stages.forEach((s, k) => { clearTimeout(s._t); if (k === i) { s.style.setProperty('--dx', (dir * 26) + 'px'); s.classList.remove('leave'); s.classList.add('on'); } else if (k === prev) { s.style.setProperty('--dx', (dir * 26) + 'px'); s.classList.remove('on'); s.classList.add('leave'); s._t = setTimeout(() => s.classList.remove('leave'), 320); } else s.classList.remove('on', 'leave'); });
  cur = i; $('live').textContent = (stages[i].querySelector('.eyebrow') || {}).textContent || '';
  if (prev >= 0 && i !== prev && PH[K[i]] > PH[K[prev]]) announce(ANN[PH[K[i]]]);
  $('mini').classList.toggle('hidden', !(mus.ctl && K[i] !== 'music'));
  const p = i / (stages.length - 1); $('la').style.left = p * 46 + '%'; $('lb').style.right = p * 46 + '%'; $('lights').classList.toggle('met', i === stages.length - 1);
  $('hl').classList.toggle('off', i === 0); $('hr').classList.toggle('off', i === stages.length - 1); [...$('dots').children].forEach((d, k) => d.classList.toggle('on', k === i));
  if (K[i] !== 'voice' && au) { au.pause(); if (au.paused) $('play').textContent = '▶'; }
  document.body.dataset.ph = PH[K[i]]; [...$('skyph').children].forEach((e, k) => e.classList.toggle('on', k === PH[K[i]]));
  hooks[K[i]] && hooks[K[i]].enter && hooks[K[i]].enter(); requestAnimationFrame(fit); setTimeout(fit, 120);
}
function nav(d) { if (!ready || !$('zoom').classList.contains('hidden')) return; $('tip').classList.add('gone'); const h = hooks[K[cur]]; if (h && h.step && h.step(d)) return; show(cur + d); }
const app = $('app'); let tx = 0, ty = 0;
document.addEventListener('touchmove', e => { if (!e.target.closest('.mribbon,textarea')) e.preventDefault(); }, {passive: false});
app.addEventListener('touchstart', e => { tx = e.touches[0].clientX; ty = e.touches[0].clientY; }, {passive: true});
app.addEventListener('touchend', e => {
  if (e.target.closest('.mribbon,.road')) return;
  const dx = e.changedTouches[0].clientX - tx, dy = e.changedTouches[0].clientY - ty;
  if (Math.abs(dx) > 56 && Math.abs(dx) > Math.abs(dy) * 1.4) { swiped = true; setTimeout(() => swiped = false, 400); nav(dx < 0 ? 1 : -1); }
}, {passive: true});
app.addEventListener('click', e => {
  if (swiped || e.target.closest('button,a,textarea,input,iframe,.pin,.mribbon,.road')) return;
  const rc = app.getBoundingClientRect(), x = (e.clientX - rc.left) / rc.width; if (x > .82) nav(1); else if (x < .18) nav(-1);
});
$('hl').onclick = () => nav(-1); $('hr').onclick = () => nav(1);
addEventListener('keydown', e => { if (e.key === 'Escape') $('zoom').classList.add('hidden'); if (/TEXTAREA|INPUT/.test(e.target.tagName)) return; if (e.key === 'ArrowRight') nav(1); if (e.key === 'ArrowLeft') nav(-1); });

// ===== 1. Dua Jam, Dua Langit =====
const hourIn = tz => { try { return +new Intl.DateTimeFormat('en-GB', {hour: '2-digit', hour12: false, timeZone: tz || undefined}).format(new Date()) % 24; } catch (e) { return null; } };
const clockIn = tz => { try { return new Intl.DateTimeFormat('id-ID', {hour: '2-digit', minute: '2-digit', hour12: false, timeZone: tz || undefined}).format(new Date()).replace('.', ':'); } catch (e) { return '--:--'; } };
const act = h => h === null ? 'merindukanmu' : h >= 5 && h < 11 ? 'sarapan' : h < 15 && h >= 11 ? 'makan siang' : h >= 15 && h < 18 ? 'ngopi sore' : h >= 18 && h < 22 ? 'makan malam' : 'sudah tidur';
const phase = h => h === null || h >= 19 || h < 5 ? 'night' : h >= 17 ? 'dusk' : h < 7 ? 'dawn' : 'day';
const wd = h => h === null ? 'langit yang sama' : h < 5 ? 'Dini hari' : h < 7 ? 'Fajar' : h < 11 ? 'Pagi' : h < 15 ? 'Siang' : h < 17 ? 'Sore' : h < 19 ? 'Senja' : 'Malam';
function paint() {
  const ha = A.tz ? hourIn(A.tz) : null, hb = B.tz ? hourIn(B.tz) : null;
  [['pa', 'ca', 'ta', 'da', A, ha], ['pb', 'cb', 'tb', 'db', B, hb]].forEach(([p, c, t, d, x, h]) => { $(p).className = 'pane ' + phase(h); $(c).textContent = x.name; $(t).textContent = x.tz ? clockIn(x.tz) : '--:--'; $(d).textContent = x.tz ? wd(h) : 'langit yang sama'; });
  $('clk-h').textContent = ha === null || hb === null ? `${cfg.sender} & ${cfg.recipient}` : `Saat ${cfg.sender} ${act(ha)}, ${cfg.recipient} ${act(hb)}`;
  if (A.tz && B.tz) { const off = tz => { const d = new Date(), p = {}; new Intl.DateTimeFormat('en-US', {timeZone: tz, hourCycle: 'h23', year: 'numeric', month: 'numeric', day: 'numeric', hour: 'numeric', minute: 'numeric', second: 'numeric'}).formatToParts(d).forEach(x => { if (x.type !== 'literal') p[x.type] = +x.value; }); return (Date.UTC(p.year, p.month - 1, p.day, p.hour, p.minute, p.second) - Math.floor(d.getTime() / 1000) * 1000) / 36e5; }, df = Math.abs(off(A.tz) - off(B.tz)); $('clk-d').textContent = df ? `Beda ${df % 1 ? df.toFixed(1) : df} jam, tapi langitnya tetap satu.` : 'Satu zona waktu, tapi tetap terasa jauh.'; } else $('clk-d').textContent = 'Dua kota, satu langit.';
}
paint(); setInterval(paint, 1000);
(function bestCall() {
  if (!(A.tz && B.tz)) return; const base = Math.ceil(Date.now() / 36e5) * 36e5, hr = (t, z) => +new Intl.DateTimeFormat('en-GB', {hour: '2-digit', hour12: false, timeZone: z}).format(new Date(t)) % 24;
  const tm = (t, z) => new Intl.DateTimeFormat('id-ID', {hour: '2-digit', minute: '2-digit', hour12: false, timeZone: z}).format(new Date(t)).replace('.', ':');
  for (const [lo, hi] of [[19, 22], [8, 22]]) for (let k = 0; k < 48; k++) { const t = base + k * 36e5, x = hr(t, A.tz), y = hr(t, B.tz); if (x >= lo && x < hi && y >= lo && y < hi) { $('clk-best').textContent = `Waktu terbaik untuk telepon: ${tm(t, A.tz)} di ${A.name} = ${tm(t, B.tz)} di ${B.name}`; return; } }
})();

// ===== 2. Musik (YouTube bawaan / Spotify) =====
const SP = cfg.ytId ? [] : (cfg.song.match(/open\.spotify\.com\/(?:embed\/)?(?:intl-[a-z]{2}\/)?(track|album|playlist|episode|show)\/([A-Za-z0-9]{22})/) || []), mus = {ctl: null, on: false, resume: false, init: null};
$('m-sn').textContent = cfg.songNote; $('m-sender').textContent = cfg.sender;
[['♪', '-16%', '4%', 0], ['✦', '100%', '22%', -1.6], ['♫', '-14%', '72%', -3], ['✧', '98%', '84%', -2.2]].forEach(([g, l, t, d]) => { const o = document.createElement('span'); o.className = 'deco'; o.textContent = g; o.style.cssText = `left:${l};top:${t};animation-delay:${d}s`; $('vwrap').appendChild(o); });
const musPause = () => { if (mus.ctl && mus.on) { mus.resume = true; try { mus.ctl.pause(); } catch (e) {} } }, musResume = () => { if (mus.ctl && mus.resume) { mus.resume = false; try { mus.ctl.resume(); } catch (e) {} } };
const musUI = on => { mus.on = on; $('m-play').textContent = on ? '❚❚ Jeda lagu' : '▶ Putar lagu'; $('np').classList.toggle('play', on); $('mini').classList.toggle('play', on); };
function plainEmbed() { if (mus.ctl || !document.getElementById('sp-embed')) return; $('m-play').classList.add('hidden'); $('sp-embed').innerHTML = `<iframe title="Pemutar Spotify" src="https://open.spotify.com/embed/${SP[1]}/${SP[2]}?utm_source=generator&theme=0" allow="autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture"></iframe>`; $('m-note').textContent = 'Ketuk ▶ pada pemutar untuk mendengarkan.'; }

if (cfg.ytId) {
  // YouTube: pemutar disembunyikan di luar layar, dikendalikan lewat tombol sendiri.
  // Dimuat setelah loading screen selesai (mus.init dipanggil dari loader) supaya halaman awal tetap ringan.
  let yt = null, ytPoll = null;
  mus.init = () => {
    if (yt || window.__ytBoot) return; window.__ytBoot = true;
    const host = document.createElement('div');
    host.style.cssText = 'position:fixed;left:-9999px;top:0;width:240px;height:135px;pointer-events:none';
    host.innerHTML = '<div id="ytp"></div>'; document.body.appendChild(host);
    window.onYouTubeIframeAPIReady = () => {
      yt = new window.YT.Player('ytp', {
        videoId: cfg.ytId, width: 240, height: 135,
        playerVars: {playsinline: 1, controls: 0, loop: 1, playlist: cfg.ytId, rel: 0, origin: location.origin},
        events: {
          onReady: () => {
            mus.ctl = {togglePlay: () => (yt.getPlayerState() === 1 ? yt.pauseVideo() : yt.playVideo()), pause: () => yt.pauseVideo(), resume: () => yt.playVideo()};
            $('mini').classList.toggle('hidden', cur < 0 || K[cur] === 'music');
          },
          onStateChange: e => {
            musUI(e.data === 1); if (e.data === 1) $('m-note').textContent = '';
            clearInterval(ytPoll);
            if (e.data === 1) ytPoll = setInterval(() => { try { const d = yt.getDuration(); if (d) $('m-prog').style.width = Math.min(100, yt.getCurrentTime() / d * 100) + '%'; } catch (x) {} }, 500);
          },
          onError: () => { $('m-note').textContent = 'Video ini tidak bisa diputar di sini (pemilik melarang embed). Coba link YouTube lain ya.'; }
        }
      });
    };
    const s = document.createElement('script'); s.src = 'https://www.youtube.com/iframe_api'; s.async = true;
    s.onerror = () => { $('m-note').textContent = 'Pemutar YouTube gagal dimuat. Cek koneksi internetmu.'; };
    document.body.appendChild(s);
  };
  $('m-play').onclick = () => {
    if (!mus.ctl) { $('m-note').textContent = 'Pemutar sedang dimuat, coba lagi sebentar ya…'; mus.init && mus.init(); return; }
    mus.resume = false; try { mus.ctl.togglePlay(); } catch (e) {}
  };
} else if (SP[2]) {
  window.onSpotifyIframeApiReady = api => { try { api.createController($('sp-embed'), {uri: `spotify:${SP[1]}:${SP[2]}`, width: '100%', height: 152}, c => { mus.ctl = c; $('mini').classList.toggle('hidden', cur < 0 || K[cur] === 'music'); c.addListener('playback_update', e => { const d = e.data || {}; musUI(d.isPaused === false); if (d.duration) $('m-prog').style.width = Math.min(100, d.position / d.duration * 100) + '%'; }); }); } catch (e) { plainEmbed(); } };
  const sc = document.createElement('script'); sc.src = 'https://open.spotify.com/embed/iframe-api/v1'; sc.async = true; sc.onerror = plainEmbed; document.body.appendChild(sc); setTimeout(plainEmbed, 9000);
  $('m-play').onclick = () => { if (!mus.ctl) { $('m-note').textContent = 'Pemutar sedang dimuat, coba lagi sebentar ya…'; return; } mus.resume = false; try { mus.ctl.togglePlay(); } catch (e) {} setTimeout(() => { if (!mus.on) $('m-note').textContent = 'Belum berbunyi? Ketuk ▶ di pemutar sekali, lalu coba lagi.'; }, 3500); };
} else { $('m-play').classList.add('hidden'); }

// ===== 3. Jarak + Peta + Pelukan =====
$('n1').textContent = cfg.sCity; $('n2').textContent = cfg.rCity; $('t-names').textContent = `${cfg.sender} & ${cfg.recipient}`;
const NS = 'http://www.w3.org/2000/svg'; let hugDir = 0;
const LAND = [[[-168,66],[-156,71],[-125,70],[-95,72],[-80,63],[-62,58],[-55,50],[-67,44],[-76,35],[-81,25],[-90,29],[-97,26],[-105,20],[-117,32],[-125,42],[-124,49],[-138,58],[-150,60]],[[-80,10],[-72,12],[-62,10],[-50,0],[-35,-6],[-40,-22],[-48,-28],[-58,-38],[-65,-42],[-68,-52],[-74,-50],[-72,-30],[-71,-18],[-81,-5]],[[-10,36],[-9,43],[-2,48],[2,51],[8,54],[10,58],[18,60],[28,60],[32,52],[40,46],[28,41],[23,37],[15,38],[12,44],[3,43]],[[-17,21],[-10,32],[10,37],[32,31],[43,12],[51,11],[40,-3],[40,-16],[33,-27],[20,-35],[12,-18],[9,4],[-8,5],[-17,14]],[[26,36],[36,36],[48,30],[57,24],[60,22],[68,24],[73,16],[78,8],[80,15],[88,22],[92,20],[98,10],[100,2],[104,1],[109,12],[106,20],[122,25],[122,38],[130,43],[142,47],[160,58],[170,65],[180,68],[160,70],[110,77],[80,73],[60,69],[50,55],[40,46],[26,41]],[[95,5],[98,4],[104,-2],[106,-6],[102,-4],[96,2]],[[105,-6],[114,-7],[114,-8.5],[106,-7.5]],[[109,2],[117,7],[119,1],[116,-4],[110,-3]],[[119,1],[125,1],[122,-5],[120,-5]],[[131,-1],[141,-3],[151,-10],[141,-9],[132,-4]],[[130,31],[135,34],[140,36],[142,41],[140,40],[135,35]],[[114,-22],[122,-18],[131,-12],[137,-12],[142,-11],[146,-19],[153,-26],[150,-37],[141,-38],[135,-35],[130,-32],[115,-34]],[[-5,50],[1,51],[-2,57],[-6,58]]];
function buildMap() {
  let a, b, W = 360; if (known) { a = [A.lon, -A.lat]; b = [B.lon, -B.lat]; const dx = Math.abs(a[0] - b[0]), dy = Math.abs(a[1] - b[1]); W = Math.min(360, Math.max(dx * 1.9, dy * 1.9 * 300 / 190, 40)); } else { a = [-40, -25]; b = [60, -15]; }
  const H = W * 190 / 300, cx = known ? (a[0] + b[0]) / 2 : 0, cy = known ? (a[1] + b[1]) / 2 : -15, k = W / 300, mx = (a[0] + b[0]) / 2, my = Math.min(a[1], b[1]) - H * .28;
  const svg = document.createElementNS(NS, 'svg'); svg.setAttribute('viewBox', `${cx - W / 2} ${cy - H / 2} ${W} ${H}`); svg.setAttribute('width', '300'); svg.setAttribute('height', '190'); svg.setAttribute('role', 'img'); svg.setAttribute('aria-label', `Peta ${cfg.sCity} dan ${cfg.rCity}`);
  svg.innerHTML = `<defs><pattern id="dp" width="${3 * k}" height="${3 * k}" patternUnits="userSpaceOnUse"><circle cx="${1.5 * k}" cy="${1.5 * k}" r="${.75 * k}" fill="#fdf3e7" opacity=".6"/></pattern></defs>` + LAND.map(pl => `<polygon points="${pl.map(q => q[0] + ',' + -q[1]).join(' ')}" fill="url(#dp)" stroke="rgba(255,214,200,.3)" stroke-width="${.4 * k}"/>`).join('');
  const arc = document.createElementNS(NS, 'path'); arc.setAttribute('d', `M${a[0]} ${a[1]} Q${mx} ${my} ${b[0]} ${b[1]}`); arc.setAttribute('class', 'arc'); arc.setAttribute('stroke-width', 1.8 * k); arc.setAttribute('stroke-dasharray', `${5 * k} ${6 * k}`); arc.id = 'arcp'; svg.appendChild(arc);
  [[a, A, cfg.sender, cfg.senderPhoto], [b, B, cfg.recipient, cfg.recipientPhoto]].forEach(([p, c, who, ph], n) => {
    const e = document.createElementNS(NS, 'g'); e.setAttribute('class', 'pin'); e.setAttribute('tabindex', '0'); e.setAttribute('role', 'button'); e.setAttribute('aria-label', `${who} di ${c.name}`);
    const R = 10 * k;
    e.innerHTML = `<circle class="p" cx="${p[0]}" cy="${p[1]}" r="${R * 1.2}"/><circle class="c" cx="${p[0]}" cy="${p[1]}" r="${R}"/><text class="mono" x="${p[0]}" y="${p[1] + 4 * k}" font-size="${11 * k}"></text><clipPath id="pc${n}"><circle cx="${p[0]}" cy="${p[1]}" r="${R}"/></clipPath><circle class="ring" cx="${p[0]}" cy="${p[1]}" r="${R}" stroke-width="${1.6 * k}"/><text class="nm" x="${p[0]}" y="${p[1] + R + 11 * k}" font-size="${10 * k}"></text>`;
    e.querySelector('.mono').textContent = (String(who || '?').trim()[0] || '?').toUpperCase(); e.querySelector('.nm').textContent = c.name;
    if (ph) { const im = document.createElementNS(NS, 'image'); im.setAttribute('href', ph); im.setAttribute('x', p[0] - R); im.setAttribute('y', p[1] - R); im.setAttribute('width', R * 2); im.setAttribute('height', R * 2); im.setAttribute('preserveAspectRatio', 'xMidYMid slice'); im.setAttribute('clip-path', `url(#pc${n})`); im.addEventListener('error', () => im.remove()); e.insertBefore(im, e.querySelector('.ring')); }
    const act = () => { const el = $('info'); el.textContent = ''; const bb = document.createElement('b'); bb.textContent = `${who} · ${c.name}`; el.append(bb, document.createElement('br'), c.tz ? `Sekarang pukul ${clockIn(c.tz)} di sana.` : 'Kota kesayangan seseorang ♥'); buzz(10); };
    e.addEventListener('click', act); e.addEventListener('keydown', ev => { if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); act(); } }); svg.appendChild(e);
  });
  const f = document.createElementNS(NS, 'text'); f.id = 'fly'; f.setAttribute('font-size', 14 * k); f.setAttribute('text-anchor', 'middle'); f.setAttribute('opacity', '0'); f.textContent = '♥'; f.setAttribute('fill', '#ff8da1'); svg.appendChild(f); $('map').appendChild(svg);
}
$('hug').onclick = () => { const f = $('fly'), toB = hugDir === 0; hugDir ^= 1; buzz(20); const done = () => { $('info').textContent = `Pelukannya sampai di ${toB ? B.name : A.name} untuk ${toB ? cfg.recipient : cfg.sender} ♥`; sparks(['♥', '✦', '♥'], 10); }; if (reduce) { done(); return; } const arc = $('arcp'), L = arc.getTotalLength(), t0 = performance.now(); f.setAttribute('opacity', '1'); (function s(t) { const k = Math.min(1, (t - t0) / 2200), q = arc.getPointAtLength((toB ? k : 1 - k) * L); f.setAttribute('x', q.x); f.setAttribute('y', q.y); if (k < 1) requestAnimationFrame(s); else { f.setAttribute('opacity', '0'); done(); } })(t0); };
hooks.route = {enter() { if (!known) { $('km').textContent = '♥'; $('kmu').classList.add('hidden'); return; } const end = km(A, B), t0 = performance.now(), dur = reduce ? 1 : 1800; (function s(t) { const k = Math.min(1, (t - t0) / dur); $('km').textContent = Math.round(end * (1 - Math.pow(1 - k, 3))).toLocaleString('id-ID'); if (k < 1) requestAnimationFrame(s); })(t0); }};
buildMap();

// ===== 4. Hitung Mundur =====
if (cfg.rPlace) { $('place').innerHTML = '<svg class="ic" aria-hidden="true"><use href="#i-pin"/></svg>'; $('place').append(cfg.rPlace); } else $('place').classList.add('hidden');
const landTitle = $('cd-t').textContent;
function tickCD() {
  if (!cfg.rTs) { $('cd').classList.add('hidden'); $('cd-s').textContent = 'Tanggalnya belum ditentukan, tapi aku menunggunya setiap hari.'; return; }
  const ms = cfg.rTs * 1000 - Date.now();
  if (ms <= 0) { const n = Math.floor(-ms / 864e5); $('cd').classList.add('hidden'); $('cd-e').textContent = 'Kita sudah mendarat'; $('cd-t').textContent = n > 0 ? `${n.toLocaleString('id-ID')} hari sejak kita bertemu` : 'Hari ini kita bertemu!'; $('cd-s').textContent = cfg.rLabel; return; }
  $('cd').classList.remove('hidden'); $('cd-e').textContent = 'Bersiap mendarat'; $('cd-t').textContent = landTitle; $('cd-s').textContent = cfg.rLabel;
  const s = Math.floor(ms / 1000); $('d').textContent = Math.floor(s / 86400); $('h').textContent = Math.floor(s % 86400 / 3600); $('m').textContent = Math.floor(s % 3600 / 60); $('s').textContent = s % 60;
}
setInterval(tickCD, 1000); tickCD();

// ===== 5. Satu Pertanyaan =====
let qi = Math.floor((Date.now() - new Date(new Date().getFullYear(), 0, 0)) / 864e5) % Math.max(1, cfg.questions.length);
const showQ = () => { $('q').textContent = cfg.questions[qi] || 'Apa kabar hatimu hari ini?'; $('ans').value = ''; $('ans-msg').textContent = ''; }, qMsg = () => `Pertanyaan: ${cfg.questions[qi] || ''}\n\nJawabanku: ${$('ans').value.trim() || '(belum kutulis)'}`.slice(0, 1400);
$('q-next').onclick = () => { qi = (qi + 1) % Math.max(1, cfg.questions.length); showQ(); };
$('wa-q').addEventListener('click', () => { $('wa-q').href = `https://wa.me/${cfg.whatsapp}?text=${encodeURIComponent(qMsg())}`; });
$('copy').onclick = async () => { try { await navigator.clipboard.writeText(qMsg()); $('ans-msg').textContent = 'Tersalin. Tidak ada yang dikirim ke siapa pun.'; } catch (e) { $('ans-msg').textContent = 'Tidak bisa menyalin otomatis.'; } };
if (!cfg.whatsapp) $('wa-q').classList.add('hidden'); showQ();

// ===== 5b. Game Kenangan (3 Baris ke Bawah) =====
let deck = [], openC = [], matched = 0, moves = 0, lock = false; const EMO = ['♥', '✦', '☾', '✧', '❖', '✺'];
function buildGame() {
  const base = (cfg.photos.length ? cfg.photos : EMO.slice(0, 4).map(() => ({url: '', caption: 'Kenangan kita'}))).slice(0, 6); deck = []; openC = []; matched = 0; moves = 0; lock = false;
  base.forEach((p, i) => deck.push({i, p}, {i, p}));
  for (let i = deck.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [deck[i], deck[j]] = [deck[j], deck[i]]; }
  const g = $('mgrid'); g.innerHTML = ''; $('game-stat').textContent = 'Langkah: 0 · Ketuk dua kartu yang sama'; $('game-msg').textContent = '';
  deck.forEach(c => {
    const b = document.createElement('button'); b.type = 'button'; b.className = 'mc'; b.setAttribute('aria-label', 'Kartu kenangan ' + (g.children.length + 1)); b.setAttribute('aria-pressed', 'false');
    const inn = document.createElement('span'), f = document.createElement('span'), bk = document.createElement('span'); inn.className = 'in'; f.className = 'f'; f.textContent = '✦'; bk.className = 'b';
    if (c.p.url) { const im = document.createElement('img'); im.alt = c.p.caption || ''; im.src = c.p.url; im.onerror = () => { bk.textContent = EMO[c.i % 6]; }; bk.appendChild(im); } else bk.textContent = EMO[c.i % 6];
    inn.append(f, bk); b.appendChild(inn); b.onclick = () => flip(b, c); g.appendChild(b);
  });
  fit();
}
function flip(b, c) {
  if (lock || b.classList.contains('up') || b.classList.contains('ok')) return; buzz(8); b.classList.add('up'); b.setAttribute('aria-pressed', 'true'); openC.push([b, c]); if (openC.length < 2) return;
  moves++; $('game-stat').textContent = `Langkah: ${moves}`; const [x, y] = openC;
  if (x[1].i === y[1].i) { x[0].classList.add('ok'); y[0].classList.add('ok'); openC = []; matched++; buzz(20); const p = x[1].p; if (p.url) setTimeout(() => { $('zImg').src = p.url; $('zCap').textContent = p.caption || ''; $('zoom').classList.remove('hidden'); $('zoom').focus({preventScroll: true}); }, 600); if (matched === deck.length / 2) { $('game-msg').textContent = `Semua kenangan ketemu dalam ${moves} langkah ♥`; sparks(['✦', '♥'], 14); } }
  else { lock = true; setTimeout(() => { x[0].classList.remove('up'); y[0].classList.remove('up'); x[0].setAttribute('aria-pressed', 'false'); y[0].setAttribute('aria-pressed', 'false'); openC = []; lock = false; }, 800); }
}
$('zoom').addEventListener('click', e => { e.stopPropagation(); $('zoom').classList.add('hidden'); });
if ($('g-skip')) { $('g-skip').onclick = () => nav(1); hooks.game = {enter() { if (!deck.length) buildGame(); }}; }

// ===== 5c. Jalan Menuju Kamu =====
if ($('rsvg')) {
  const W = 300, H = 360, N = 240, SNAP_T = 0.92, road = $('road'), me = $('rme'), to = $('rto'), glow = $('rglow');
  let pts = null, pathLen = 0, t = 0, won = false, drag = false, lastTrail = 0, toastTimer = null, winTimer = null;
  const CP_T = [0.28, 0.56, 0.80];
  let cpHit = [false, false, false];
  const cpTexts = (cfg.milestones.length ? cfg.milestones : ['Awal kita saling kenal ✨', 'Setiap hari terasa lebih berarti ♥', 'Sebentar lagi kita bertemu! 🎉']).slice(0, 3).map(s => s.includes('|') ? s.split('|')[1].trim() : s);
  const cpPhotos = () => CP_T.map((_, i) => cfg.photos.length ? cfg.photos[i % cfg.photos.length] : null);
  const quotes = ['Akhirnya ketemu! ♥', 'Kangen banget sama kamu! 💕', 'Peluk paling erat! ✨', 'Nggak mau jauh lagi ♥'];

  const place = (el, p) => { el.style.left = p.x / W * 100 + '%'; el.style.top = p.y / H * 100 + '%'; };
  const face = (el, url, name) => {
    const box = el.querySelector('.rav-in');
    box.textContent = (String(name || '?').trim()[0] || '?').toUpperCase();
    if (!url) return;
    const im = new Image(); im.alt = ''; im.onload = () => { box.textContent = ''; box.appendChild(im); }; im.src = url;
  };
  function showToast(txt, photo) {
    const el = $('cp-toast'); el.innerHTML = '';
    if (photo && photo.url) { const im = document.createElement('img'); im.alt = ''; im.src = photo.url; el.appendChild(im); }
    const s = document.createElement('span'); s.textContent = '✦ ' + txt; el.appendChild(s);
    el.classList.add('show');
    clearTimeout(toastTimer); toastTimer = setTimeout(() => el.classList.remove('show'), 3200);
  }
  function spawnTrail(p) {
    if (reduce) return;
    const h = document.createElement('span'); h.className = 'road-trail'; h.textContent = ['♥', '✦', '·'][Math.floor(Math.random() * 3)];
    h.style.left = p.x / W * 100 + '%'; h.style.top = p.y / H * 100 + '%';
    road.appendChild(h); setTimeout(() => h.remove(), 1000);
  }
  const setT = v => {
    t = Math.max(0, Math.min(1, v));
    if (!won && t >= SNAP_T) { t = 1; }
    const p = pts[Math.round(t * N)];
    place(me, p);
    if (pathLen) glow.style.strokeDashoffset = pathLen * (1 - t);
    $('road-stat').textContent = t >= 1 ? 'Jarak tersisa: 0% · Sudah bertemu!' : `Jarak tersisa: ${Math.round((1 - t) * 100)}%`;

    CP_T.forEach((ct, idx) => {
      if (!cpHit[idx] && t >= ct) {
        cpHit[idx] = true;
        const node = $('cp-layer').children[idx];
        if (node) node.classList.add('hit');
        buzz(18); chime([660, 990]);
        showToast(cpTexts[idx] || 'Satu langkah lebih dekat ♥', cpPhotos()[idx]);
      }
    });

    if (!won && t >= 1) win();
  };
  function win() {
    won = true; drag = false; me.classList.remove('drag'); me.classList.add('met'); to.classList.add('met');
    $('sb-txt').textContent = quotes[Math.floor(Math.random() * quotes.length)];
    buzz([40, 60, 80]); chime([523, 659, 784, 1046]);
    $('road-msg').textContent = `${cfg.recipient} dan ${cfg.sender} akhirnya bertemu ♥`;
    sparks(['♥', '✦', '💖', '✨', '♥', '🎉'], 26);
    clearTimeout(winTimer);
    winTimer = setTimeout(() => {
      const set = (el, url, nm) => { el.textContent = ''; el.style.backgroundImage = ''; if (url) el.style.backgroundImage = `url("${url}")`; else el.textContent = (String(nm || '?').trim()[0] || '?').toUpperCase(); };
      set($('rs-a'), cfg.senderPhoto, cfg.sender); set($('rs-b'), cfg.recipientPhoto, cfg.recipient);
      const left = cfg.rTs ? Math.ceil((cfg.rTs * 1000 - Date.now()) / 864e5) : 0;
      $('rs-m').textContent = cfg.surprise + (left > 0 ? `\n\nTinggal ${left} hari lagi kita bertemu sungguhan.` : '') + `\n\n— ${cfg.sender}`;
      $('rs-t').textContent = cfg.roadVoucher;
      $('cp-toast').classList.remove('show');
      $('road-sur').classList.remove('hidden'); sparks(['♥', '✦'], 12);
    }, 1800);
  }
  $('rs-next').onclick = () => nav(1);
  const toT = e => {
    const r = road.getBoundingClientRect(), x = (e.clientX - r.left) / r.width * W, y = (e.clientY - r.top) / r.height * H, c = Math.round(t * N);
    let best = c, bd = 1e9;
    for (let i = Math.max(0, c - 32); i <= Math.min(N, c + 32); i++) { const d = (pts[i].x - x) ** 2 + (pts[i].y - y) ** 2; if (d < bd) { bd = d; best = i; } }
    return best / N;
  };
  me.addEventListener('pointerdown', e => { if (won) return; drag = true; me.setPointerCapture(e.pointerId); me.classList.add('drag'); e.preventDefault(); });
  me.addEventListener('pointermove', e => {
    if (!drag || won) return;
    const nt = toT(e);
    if (Math.abs(nt - lastTrail) > 0.04) { lastTrail = nt; spawnTrail(pts[Math.round(nt * N)]); }
    setT(nt);
  });
  const up = () => { drag = false; me.classList.remove('drag'); };
  me.addEventListener('pointerup', up); me.addEventListener('pointercancel', up);
  me.addEventListener('keydown', e => {
    const k = {ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1}[e.key]; if (!k) return;
    e.preventDefault(); e.stopPropagation(); if (!won) { setT(t + k * .04); spawnTrail(pts[Math.round(t * N)]); buzz(6); }
  });
  $('r-skip').onclick = () => nav(1);
  hooks.road = {enter() {
    if (!pts) {
      const path = $('rpath'); pathLen = path.getTotalLength();
      glow.style.strokeDasharray = pathLen; glow.style.strokeDashoffset = pathLen;
      pts = Array.from({length: N + 1}, (_, i) => path.getPointAtLength(i / N * pathLen));
      face(me, cfg.recipientPhoto, cfg.recipient); face(to, cfg.senderPhoto, cfg.sender);
      me.setAttribute('aria-label', `Foto ${cfg.recipient}. Seret untuk berjalan`);
      to.setAttribute('title', cfg.sender);
      const layer = $('cp-layer'); layer.innerHTML = '';
      CP_T.forEach(ct => {
        const n = document.createElement('div'); n.className = 'cp-node'; n.textContent = '✦';
        place(n, pts[Math.round(ct * N)]); layer.appendChild(n);
      });
    }
    clearTimeout(winTimer);
    won = false; cpHit = [false, false, false]; lastTrail = 0;
    me.classList.remove('met'); to.classList.remove('met');
    [...$('cp-layer').children].forEach(n => n.classList.remove('hit'));
    $('cp-toast').classList.remove('show');
    $('road-sur').classList.add('hidden');
    $('road-msg').textContent = ''; place(to, pts[N]); setT(0);
  }};
}

// ===== 6. Album Kenangan =====
let ai = 0;
function renderAlbum() { const p = cfg.photos[ai], im = $('alImg'), c = im.cloneNode(false); c.src = p.url; im.replaceWith(c); $('alCap').textContent = p.caption; $('alT').innerHTML = cfg.photos.map((_, i) => `<i class="${i === ai ? 'on' : ''}"></i>`).join(''); fit(); }
if (cfg.photos.length) hooks.album = {enter() { ai = 0; renderAlbum(); }, step(d) { const n = ai + d; if (n < 0 || n >= cfg.photos.length) return false; ai = n; renderAlbum(); buzz(8); return true; }};

// ===== 6b. Perjalanan, Bucket List, Amplop =====
const MS = cfg.milestones.slice(0, 6).map(l => { const [d, ...t] = l.split('|'); return {d: d.trim(), t: (t.join('|') || d).trim()}; }); let ti = 0;
const dFmt = d => { const x = new Date(d + 'T00:00:00'); return isNaN(x) ? '' : x.toLocaleDateString('id-ID', {day: 'numeric', month: 'long', year: 'numeric'}); };
function addMs() { const m = MS[ti++], el = document.createElement('div'); el.className = 'it'; el.innerHTML = '<span class="dot">♥</span><span><small></small><b></b></span>'; el.querySelector('small').textContent = dFmt(m.d); el.querySelector('b').textContent = m.t; $('tl').appendChild(el); fit(); }
if (MS.length) hooks.line = {enter() { $('tl').innerHTML = ''; ti = 0; const t = cfg.together ? Math.floor((Date.now() - new Date(cfg.together + 'T00:00:00')) / 864e5) : NaN; $('tg-h').textContent = t > 0 ? `${t.toLocaleString('id-ID')} hari bersama` : 'Langkah demi langkah'; addMs(); }, step(d) { if (d > 0 && ti < MS.length) { addMs(); buzz(8); return true; } if (d < 0 && ti > 1) { $('tl').lastElementChild.remove(); ti--; return true; } return false; }};
const BL = cfg.bucket.slice(0, 6), sel = new Set();
if (BL.length) {
  BL.forEach((t, i) => { const b = document.createElement('button'); b.type = 'button'; b.className = 'bi'; b.innerHTML = '<span>♡</span><span></span>'; b.lastChild.textContent = t; b.onclick = () => { sel.has(i) ? sel.delete(i) : sel.add(i); b.classList.toggle('on', sel.has(i)); b.firstChild.textContent = sel.has(i) ? '♥' : '♡'; $('bl-msg').textContent = sel.size ? `${sel.size} dari ${BL.length} ingin kita lakukan ♥` : ''; buzz(10); }; $('bl').appendChild(b); });
  $('bl-wa').addEventListener('click', () => { $('bl-wa').href = `https://wa.me/${cfg.whatsapp}?text=` + encodeURIComponent('Saat kita bertemu, aku mau:\n' + ([...sel].map(i => '♥ ' + BL[i]).join('\n') || '(belum kupilih)')); });
  if (!cfg.whatsapp) $('bl-wa').classList.add('hidden');
}
const OW = cfg.openWhen.slice(0, 4).map(l => { const [t, ...m] = l.split('|'); return {t: t.trim(), m: (m.join('|') || t).trim()}; });
if (OW.length) {
  OW.forEach(o => { const b = document.createElement('button'); b.type = 'button'; b.className = 'ev'; b.textContent = o.t; b.onclick = () => { $('om').textContent = o.m; b.classList.add('on'); buzz(15); sparks(['♥'], 5); fit(); }; $('env').appendChild(b); });
  hooks.open = {enter() { $('om').textContent = 'Pilih satu amplop…'; document.querySelectorAll('.ev').forEach(e => e.classList.remove('on')); }};
}
$('miss').addEventListener('click', () => { const left = cfg.rTs ? Math.ceil((cfg.rTs * 1000 - Date.now()) / 864e5) : 0; $('miss').href = `https://wa.me/${cfg.whatsapp}?text=` + encodeURIComponent(`Aku kangen kamu, ${cfg.sender} 💌` + (left > 0 ? ` Tinggal ${left} hari lagi kita bertemu.` : '')); });
if (!cfg.whatsapp) $('miss').classList.add('hidden');

// ===== 7. Suara & Surat =====
let au = null; const bars = [];
if (cfg.voiceUrl) {
  for (let i = 0; i < 34; i++) { const b = document.createElement('i'); b.style.height = (12 + Math.abs(Math.sin(i * 1.3) * 28) + (i % 5) * 3) + 'px'; $('wave').appendChild(b); bars.push(b); }
  const f = t => isFinite(t) ? `${Math.floor(t / 60)}:${String(Math.floor(t % 60)).padStart(2, '0')}` : '0:00'; au = new Audio(cfg.voiceUrl); au.preload = 'metadata'; $('trans').textContent = cfg.voiceText;
  au.ontimeupdate = () => { const kk = au.duration ? au.currentTime / au.duration : 0; bars.forEach((b, i) => b.classList.toggle('on', i / bars.length < kk)); $('seek').value = au.duration ? au.currentTime / au.duration * 100 : 0; $('tm').textContent = `${f(au.currentTime)} / ${f(au.duration)}`; };
  au.onended = () => { $('play').textContent = '▶'; musResume(); }; au.onerror = () => { $('v-msg').textContent = 'Pesan suaranya belum bisa diputar.'; };
  $('play').onclick = () => { if (au.paused) { musPause(); au.play().then(() => { $('play').textContent = '❚❚'; }).catch(() => { $('v-msg').textContent = 'Pesan suaranya belum bisa diputar.'; musResume(); }); } else { au.pause(); $('play').textContent = '▶'; musResume(); } };
  $('seek').oninput = e => { if (au.duration) au.currentTime = e.target.value / 100 * au.duration; };
  hooks.voice = {enter() { musPause(); }};
}
const paras = String(cfg.letter).split(/\n+/).map(s => s.trim()).filter(Boolean); if (!paras.length) paras.push('Sampai jumpa segera.'); let li = 0, typing = null;
function finishType() { if (typing) { clearInterval(typing.t); typing.el.textContent = typing.txt; typing = null; fit(); } }
function nextPara() { const el = document.createElement('p'), txt = paras[li++]; const prev = $('paper').lastElementChild; if (prev) { prev.classList.add('old'); if (prev.previousElementSibling) prev.previousElementSibling.classList.add('hidden'); } $('paper').appendChild(el);
  if (reduce) { el.textContent = txt; fit(); return; } let k = 0; typing = {el, txt, t: setInterval(() => { el.textContent = txt.slice(0, ++k); fitSoon(); if (k >= txt.length) { clearInterval(typing.t); typing = null; } }, 28)}; }
hooks.letter = {enter() { musResume(); finishType(); $('paper').innerHTML = ''; li = 0; nextPara(); }, step(d) { if (d > 0) { if (typing) { finishType(); return true; } if (li < paras.length) { nextPara(); return true; } return false; } if (li > 1) { finishType(); $('paper').lastElementChild.remove(); li--; const l = $('paper').lastElementChild; if (l) { l.classList.remove('old'); const pp = l.previousElementSibling; if (pp) pp.classList.remove('hidden'); } fit(); return true; } return false; }};

// ===== 8. Tiket Boarding Pass =====
$('rt').textContent = `${cfg.sCity || 'Asal'} ✈\uFE0E ${cfg.rCity || 'Tujuan'}`; $('pn').textContent = cfg.recipient; $('pf').textContent = cfg.flight; $('pg').textContent = cfg.gate;
$('pd').textContent = cfg.rTs ? fmtDate(cfg.rTs * 1000) : 'SEGERA'; $('pl').textContent = [cfg.rPlace, cfg.tNote].filter(Boolean).join(' · ');
$('sur').textContent = cfg.surprise + `\n\n— ${cfg.sender}`;
const hintOn = $('tk-h').textContent;
hooks.boarding = {enter() { $('pass').classList.remove('checked'); $('tk-h').textContent = hintOn; }};
hooks.landing = {enter() { $('reveal').classList.remove('hidden'); if (cfg.whatsapp) $('miss').classList.remove('hidden'); $('sur').classList.add('hidden'); $('wa').classList.add('hidden'); }};
$('mini').onclick = () => { try { mus.ctl && mus.ctl.togglePlay(); } catch (e) {} };
$('pass').onclick = () => { const p = $('pass'); if (p.classList.contains('checked')) return; p.classList.add('checked'); buzz(40); $('tk-h').textContent = 'Selamat datang di pesawat. Bersiap lepas landas…'; sparks(['♥', '✦', '✈'], 10); setTimeout(() => { if (K[cur] === 'boarding') nav(1); }, 1700); };
$('reveal').onclick = () => { $('reveal').classList.add('hidden'); $('miss').classList.add('hidden'); $('sur').classList.remove('hidden'); if (cfg.whatsapp) $('wa').classList.remove('hidden'); buzz(40); sparks(['♥', '✦', '✈', '♥'], 24); fit(); };
$('wa').addEventListener('click', () => { $('wa').href = `https://wa.me/${cfg.whatsapp}?text=${encodeURIComponent(`Aku sudah membuka tiketnya! Aku juga tidak sabar bertemu denganmu, ${cfg.sender} 🤍`)}`; });
$('again').onclick = () => { deck = []; show(0); };

// ===== Loading Screen =====
$('ld-name').textContent = cfg.recipient; $('ld-fl').textContent = [cfg.flight, cfg.sCity && cfg.rCity ? `${cfg.sCity} → ${cfg.rCity}` : ''].filter(Boolean).join(' · ');
(function () {
  const arc = $('ld-arc'), trail = $('ld-trail'), L = arc.getTotalLength(), plane = $('ld-plane'), MIN = reduce ? 400 : 2900, t0 = performance.now(); let ok = false, done = false;
  trail.style.strokeDasharray = L; trail.style.strokeDashoffset = L;
  const MSG = ['Memeriksa penerbangan…', 'Menyiapkan lagu kita…', 'Merapikan kenangan…', 'Siap lepas landas ✨'];
  const imgs = cfg.photos.slice(0, 2).map(p => new Promise(r => { const i = new Image(); i.onload = i.onerror = r; i.src = p.url; }));
  Promise.race([Promise.all([...imgs, document.fonts ? document.fonts.ready : 0]), new Promise(r => setTimeout(r, 3500))]).then(() => ok = true);
  (function tick(now) {
    let p = Math.min((now - t0) / MIN, 1); p = p * p * (3 - 2 * p); if (!ok) p = Math.min(p, .92);
    const q = arc.getPointAtLength(p * L), q2 = arc.getPointAtLength(Math.min(L, p * L + 2));
    plane.setAttribute('transform', `translate(${q.x} ${q.y}) rotate(${Math.atan2(q2.y - q.y, q2.x - q.x) * 180 / Math.PI + 45})`); trail.style.strokeDashoffset = L * (1 - p);
    $('ld-pct').textContent = Math.round(p * 100) + '%'; $('ld-msg').textContent = MSG[Math.min(3, Math.floor(p * 4))];
    if (p >= 1 && ok && !done) { done = true; plane.setAttribute('opacity', '0'); $('ld-heart').setAttribute('opacity', '1'); $('ld-heart').classList.add('beat'); setTimeout(() => { $('loader').classList.add('out'); setTimeout(() => $('loader').remove(), 900); ready = true; window.__milesReady = true; show(0); setTimeout(() => { mus.init && mus.init(); }, 600); }, 1000); return; }
    requestAnimationFrame(tick);
  })(performance.now());
})();
</script>
@endif
</body>
</html>