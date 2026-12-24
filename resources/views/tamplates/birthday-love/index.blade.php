{{-- TEMPLATE "Birthday Love" (slug: birthday-love) -> resources/views/templates/birthday-love/index.blade.php
     REDESIGN v7 (Romantic Soft + mode halaman ketuk/geser, HALAMAN TERKUNCI tanpa scroll, isi menyesuaikan tinggi layar):
     - Hanya tampilan (CSS + pembungkus HTML) yang berubah. Blok PHP, custom_fields, ID elemen, cfg JS, dan logika utama tetap sama.
     - v10: halaman musik turntable romantis (piringan berputar saat lagu main), tombol Putar/Jeda, bilah progres, kartu pesan tulisan tangan.
     - v11: navigasi halaman hanya panah, surat diketik pelan, tiup lilin cukup SATU kali (ketuk kue / tiupan pelan lewat mikrofon).
     - v12: lagu YouTube (IFrame API), kue dua tingkat pastel, perayaan kalem.
     - v13: panah di sisi kiri/kanan (PC), perayaan lebih meriah, kartu ucapan didesain ulang.
     - v19: navigasi lewat satu pemeriksaan (goTo), tombol terkunci sampai tugas halaman selesai.
     - v28: halaman kue interaktif: hias kue, ketuk tiap lilin untuk menyalakan, hitung mundur harapan, baru boleh ditiup.
     - v29 (OPTIMASI ANTI-LAG):
         * Parallax dihapus (sebelumnya mengubah variabel di :root tiap mouse bergerak => seluruh halaman dihitung ulang).
         * blur raksasa pada nebula/halo dan backdrop-filter dihapus; kartu dibuat lebih pekat.
         * Animasi di halaman yang tidak aktif dihentikan.
         * Canvas bintang lebih sedikit & lebih jarang digambar; batas partikel; balon dibatasi.
         * Perayaan (festive/festive2) dan suasana pesta (ambient) diringankan, ambient berhenti sendiri.
         * Video YouTube dipaksa kualitas terendah; surat diketik dengan text node.
         * Pelindung FPS: bila < 42 fps, efek berat dimatikan otomatis (body.perf). --}}
@php
    $src = $personalization ?? data_get($website ?? ($generatedWebsite ?? null), 'personalization');
    $get = fn ($k, $d = null) => $src === null ? $d : (data_get($src, $k) ?? $d);
    $isDemo = $src === null;
    $json = function ($v) { for ($i = 0; $i < 3 && is_string($v); $i++) { $v = json_decode($v, true); } return is_array($v) ? $v : []; };
    $txt = fn ($v, $d = '') => is_string($v) && trim($v) !== '' ? trim($v) : $d;
    $toList = function ($v) {
        for ($i = 0; $i < 4 && is_string($v); $i++) {
            $t = trim($v); if ($t === '') return [];
            $d = json_decode($t, true);
            if (json_last_error() !== JSON_ERROR_NONE) return preg_split('/\R/', $t, -1, PREG_SPLIT_NO_EMPTY);
            $v = $d;
        }
        return is_array($v) ? $v : [];
    };
    $list = fn ($v) => array_values(array_filter(array_map(fn ($x) => trim((string) (is_array($x) ? implode(' ', $x) : $x)), $toList($v)), fn ($x) => $x !== ''));
    $toUrl = function ($item) {
        $p = trim((string) (is_array($item) ? ($item['path'] ?? $item['url'] ?? $item['src'] ?? '') : $item));
        if ($p === '') return null;
        if (preg_match('#^(https?:)?//|^data:#', $p) || str_starts_with($p, '/')) return $p;
        return asset('storage/' . preg_replace('#^(public/|storage/)#', '', $p));
    };

    $cfg = $json($get('component_configs', []));
    $cf = $json($cfg['custom_fields'] ?? []);

    $recipient = $txt($get('recipient_name'), $isDemo ? 'Sayang' : 'Kamu');
    $sender = $txt($get('sender_name'), $isDemo ? 'Nama Pengirim' : 'Seseorang');
    $nick = $txt($cf['nickname'] ?? null, $recipient);
    $age = (int) preg_replace('/\D/', '', (string) ($cf['age'] ?? '')); if ($age < 1 || $age > 99) $age = 0;
    $pin = preg_replace('/\D/', '', (string) ($cf['secret_pin'] ?? ($isDemo ? '0000' : ''))); if (strlen($pin) < 4 || strlen($pin) > 6) $pin = '';
    $hint = $txt($cf['pin_hint'] ?? null, $isDemo ? 'Tanggal jadian kita (demo 0000)' : '');
    $letter = $txt($get('message_content'), $isDemo ? "Selamat ulang tahun, sayang.\n\nTerima kasih sudah hadir dan membuat hari-hariku lebih berwarna layaknya bunga yang selalu mekar di setiap pagiku. Hari ini aku cuma ingin kamu merasa dicintai, dirayakan, dan bahagia.\n\nAku sayang kamu." : '');
    $wish = $txt($cf['wish_text'] ?? null, 'Semoga semua doa baikmu terkabul tahun ini. Aku akan selalu ada di sisimu ✨');
    $blow = $txt($cf['blow_message'] ?? null, '');
    $final = $txt($cf['final_message'] ?? null, 'Terima kasih sudah membuka semuanya. Aku sayang kamu 💖');
    $captions = array_slice($list($cf['photo_captions'] ?? null), 0, 8);
    $gallery = array_slice(array_values(array_filter(array_map($toUrl, $toList($get('media_gallery'))))), 0, 8);


    $presets = ['rose' => 'e05688', 'lilac' => '9b72f2', 'peach' => 'f08c56', 'ocean' => '4ea8de'];
    $hex = ltrim(trim((string) ($cf['theme_color'] ?? '')), '#');
    if (! preg_match('/^[0-9a-f]{6}$/i', $hex) || strtolower($hex) === '000000') $hex = $presets[$cf['theme_preset'] ?? 'rose'] ?? 'e05688';
    [$r, $g, $b] = array_map('hexdec', str_split($hex, 2));
    // Pastikan warna aksen cukup pekat agar teks putih di tombol tetap terbaca di latar soft
    $lum = function ($r, $g, $b) { $f = fn ($v) => ($v /= 255) <= .03928 ? $v / 12.92 : (($v + .055) / 1.055) ** 2.4; return .2126 * $f($r) + .7152 * $f($g) + .0722 * $f($b); };
    for ($i = 0; $i < 25 && $lum($r, $g, $b) > 0.30; $i++) {
        $r = max(0, (int) round($r * .92));
        $g = max(0, (int) round($g * .92));
        $b = max(0, (int) round($b * .92));
    }
    $mix = fn ($t, $c) => sprintf('#%02x%02x%02x', ...array_map(fn ($v) => (int) round($v + ($c - $v) * $t), [$r, $g, $b]));
    $accent = sprintf('#%02x%02x%02x', $r, $g, $b);

    // MODE DEMO: bila belum ada foto, tampilkan 4 foto contoh (ilustrasi SVG inline, tanpa file/URL eksternal)
    $demoPhotos = [];
    if ($isDemo) {
        $A = $accent; $L = $mix(.45, 255); $LL = $mix(.75, 255);
        $fl = function ($x, $y, $r, $c) {
            $o = '';
            for ($i = 0; $i < 6; $i++) {
                $o .= '<ellipse cx="' . $x . '" cy="' . ($y - $r) . '" rx="' . ($r * .55) . '" ry="' . $r . '" fill="' . $c . '" transform="rotate(' . ($i * 60) . ' ' . $x . ' ' . $y . ')" opacity=".92"/>';
            }
            return $o . '<circle cx="' . $x . '" cy="' . $y . '" r="' . ($r * .45) . '" fill="#ffe9a8"/>';
        };
        $head = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 640" preserveAspectRatio="xMidYMid slice">';
        $s1 = $head . '<defs><linearGradient id="g" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffd6e0"/><stop offset=".55" stop-color="#ffc7a8"/><stop offset="1" stop-color="#f6a6b8"/></linearGradient></defs>'
            . '<rect width="800" height="640" fill="url(#g)"/><circle cx="400" cy="350" r="190" fill="#fff3d6" opacity=".28"/><circle cx="400" cy="350" r="120" fill="#fff3d6" opacity=".95"/>'
            . '<path d="M0 470 Q200 400 400 460 T800 440 V640 H0Z" fill="' . $L . '" opacity=".7"/><path d="M0 540 Q240 470 460 540 T800 520 V640 H0Z" fill="' . $A . '" opacity=".85"/>'
            . '<path d="M120 150 q20-30 40 0 q20-30 40 0 q0 28-40 50 q-40-22-40-50z" fill="#fff" opacity=".7"/><path d="M620 110 q14-20 28 0 q14-20 28 0 q0 20-28 36 q-28-16-28-36z" fill="#fff" opacity=".6"/></svg>';
        $s2 = $head . '<rect width="800" height="640" fill="#fdeef2"/><circle cx="130" cy="110" r="150" fill="' . $LL . '" opacity=".6"/><circle cx="700" cy="560" r="190" fill="#f3e4fb" opacity=".8"/>'
            . '<g stroke="#6dbb80" stroke-width="7" stroke-linecap="round" fill="none"><path d="M220 640 Q230 470 230 380"/><path d="M400 640 Q390 430 400 290"/><path d="M590 640 Q600 480 590 400"/></g>'
            . $fl(230, 370, 56, $A) . $fl(400, 280, 76, $L) . $fl(590, 392, 60, '#f7b6c8') . $fl(95, 520, 34, '#e5c8f2') . $fl(715, 250, 38, '#ffd3df') . '</svg>';
        $balloon = function ($x, $y, $rx, $c) {
            return '<path d="M' . $x . ' ' . ($y + $rx * 1.5) . ' q4 70 -6 150" stroke="#b58a98" stroke-width="2" fill="none" opacity=".7"/><ellipse cx="' . $x . '" cy="' . $y . '" rx="' . $rx . '" ry="' . ($rx * 1.2) . '" fill="' . $c . '"/><ellipse cx="' . ($x - $rx * .35) . '" cy="' . ($y - $rx * .45) . '" rx="' . ($rx * .18) . '" ry="' . ($rx * .3) . '" fill="#fff" opacity=".55"/>';
        };
        $s3 = $head . '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#e9d9fb"/><stop offset="1" stop-color="#ffd9e3"/></linearGradient></defs><rect width="800" height="640" fill="url(#g)"/>'
            . '<g fill="#fff" opacity=".85"><circle cx="90" cy="90" r="4"/><circle cx="700" cy="70" r="5"/><circle cx="760" cy="300" r="3"/><circle cx="40" cy="330" r="4"/><circle cx="560" cy="40" r="3"/></g>'
            . $balloon(210, 250, 70, $A) . $balloon(400, 190, 84, '#ffc233') . $balloon(590, 270, 68, '#4cc9f0') . $balloon(310, 330, 52, '#f7b6c8') . $balloon(500, 340, 50, '#a78bfa') . '</svg>';
        $s4 = $head . '<defs><radialGradient id="g" cx=".5" cy=".45" r=".8"><stop offset="0" stop-color="#fff4f1"/><stop offset="1" stop-color="#f8c9d6"/></radialGradient></defs><rect width="800" height="640" fill="url(#g)"/>'
            . '<g opacity=".55"><circle cx="110" cy="130" r="60" fill="#fff"/><circle cx="690" cy="110" r="44" fill="' . $LL . '"/><circle cx="650" cy="500" r="78" fill="#fff"/><circle cx="150" cy="520" r="50" fill="' . $L . '"/><circle cx="400" cy="60" r="34" fill="#fff"/></g>'
            . '<path d="M400 540 C150 380 180 130 320 130 C375 130 400 170 400 195 C400 170 425 130 480 130 C620 130 650 380 400 540Z" fill="' . $A . '"/>'
            . '<path d="M400 540 C150 380 180 130 320 130 C375 130 400 170 400 195" fill="none" stroke="#fff" stroke-width="6" opacity=".35" transform="translate(-6 -2)"/>'
            . '<ellipse cx="300" cy="215" rx="38" ry="22" fill="#fff" opacity=".35" transform="rotate(-30 300 215)"/></svg>';
        $demoPhotos = array_map(fn ($x) => 'data:image/svg+xml;utf8,' . rawurlencode($x), [$s1, $s2, $s3, $s4]);
        if (empty($captions)) {
            $captions = ['Hari-hari hangat bersamamu', 'Kamu mekar paling indah di hatiku', 'Setiap kejutan terasa lebih ceria', 'Cinta yang tumbuh pelan-pelan'];
        }
    }


    // Lagu: khusus YouTube. Lagu default (dan demo) di bawah ini.
    // Bila customer tidak mengisi link YouTube yang valid, otomatis memakai $defaultSong.
    $defaultSong = 'https://youtu.be/mk3XycambgI?si=DDI3h3MNP25xw1zJ';
    $song = trim((string) ($cf['song_url'] ?? ($cfg['sections']['music']['song_url'] ?? '')));
    if (! preg_match('#^https?://(?:www\.|m\.|music\.)?(?:youtube\.com|youtu\.be|youtube-nocookie\.com)/#i', $song)) { $song = $defaultSong; }

    $wa = preg_replace('/\D/', '', (string) ($cfg['whatsapp_number'] ?? $get('whatsapp_number', '')));
    if (str_starts_with($wa, '0')) $wa = '62' . substr($wa, 1);
    if ($wa === '' && $isDemo) $wa = '6281395122015';

    $js = ['recipient' => $recipient, 'sender' => $sender, 'nick' => $nick, 'age' => $age, 'pin' => $pin, 'hint' => $hint, 'letter' => $letter, 'wish' => $wish, 'blow' => $blow, 'final' => $final,
           'captions' => $captions, 'gallery' => (empty($gallery) && $isDemo) ? $demoPhotos : $gallery, 'song' => $song, 'songNote' => $txt($cf['song_note'] ?? null, 'Semoga kamu suka ya cantik.'),
           'whatsapp' => $wa, 'key' => 'birthday-love:' . ($get('generated_website_id') ?? $get('id') ?? 'demo'),
           'rgb' => [$r, $g, $b], 'colors' => [$accent, $mix(.45, 255), '#e8c882', '#a78bfa']];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="robots" content="noindex">
<meta name="theme-color" content="#fff4f1">
<meta property="og:title" content="Ada kejutan ulang tahun buatmu ✨">
<meta property="og:description" content="Buka kapan pun kamu siap.">
@if (! empty($gallery))
<meta property="og:image" content="{{ $gallery[0] }}">
@endif
<title>{{ $txt($get('gift_title')) ?: 'Selamat ulang tahun ✨' }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500;1,600&family=Lora:ital,wght@0,500;1,400;1,600&family=Plus+Jakarta+Sans:wght@400;600;700&family=Caveat:wght@700&family=Pinyon+Script&display=swap" rel="stylesheet">
<style>
:root{
  --a:{{ $accent }};
  --a-rgb:{{ $r }},{{ $g }},{{ $b }};
  --dk:{{ $mix(.35, 0) }};
  --deep:{{ $mix(.6, 0) }};
  --lite:{{ $mix(.45, 255) }};
  --bg0:#050612;
  --ink:#f6f3ff;
  --muted:#b9b6d8;
  --glass:linear-gradient(160deg, rgba(24,26,62,.66), rgba(10,12,32,.82));
  --gold:#e8c882;
  --gold-dim:rgba(232,200,130,.34);
  --line:rgba(255,255,255,.11);
  --paper:#fbf5e8;
  --display:'Cormorant Garamond', Georgia, serif;
  --serif:'Lora', Georgia, serif;
  --sans:'Plus Jakarta Sans', system-ui, sans-serif;
  --hand:'Caveat', cursive;
  --ease:cubic-bezier(.2,.8,.2,1);
  --px:0;--py:0;
}
*{box-sizing:border-box;margin:0;padding:0;font-family:var(--sans);-webkit-tap-highlight-color:transparent}
html{scroll-behavior:smooth;background:var(--bg0)}
body{min-height:100dvh;background:var(--bg0);color:var(--ink);overflow-x:hidden;line-height:1.65;-webkit-font-smoothing:antialiased}
body.locked{overflow:hidden;height:100dvh}
.hide{display:none!important}
button{font:inherit;cursor:pointer;color:inherit}
:focus-visible{outline:2px solid var(--gold);outline-offset:3px}
::selection{background:rgba(var(--a-rgb),.4);color:#fff}

/* ===== ATMOSFER ===== */
#galaxy{
  position:fixed;inset:0;z-index:0;pointer-events:none;overflow:hidden;
  background:
    radial-gradient(ellipse 80% 55% at 18% 12%, rgba(88,52,168,.36), transparent 65%),
    radial-gradient(ellipse 70% 50% at 88% 38%, rgba(var(--a-rgb),.22), transparent 62%),
    radial-gradient(ellipse 90% 60% at 50% 98%, rgba(36,78,156,.34), transparent 65%),
    linear-gradient(175deg,#04050e 0%,#0a0c25 42%,#150f33 78%,#060715 100%);
}
#galaxy:after{content:"";position:absolute;inset:0;background:radial-gradient(ellipse at 50% 40%, transparent 52%, rgba(2,3,10,.65) 100%)}
#galaxy .nebula{
  position:absolute;border-radius:50%;filter:blur(70px);
  translate:calc(var(--px)*24px) calc(var(--py)*18px);
  transition:translate .9s var(--ease);
}
#galaxy .nebula.n1{width:50vmax;height:50vmax;left:-14vmax;top:-10vmax;background:radial-gradient(circle,rgba(var(--a-rgb),.32),transparent 70%)}
#galaxy .nebula.n2{width:55vmax;height:55vmax;right:-16vmax;top:35%;background:radial-gradient(circle,rgba(109,74,214,.32),transparent 70%);animation-delay:-7s}
#galaxy .nebula.n3{width:46vmax;height:46vmax;left:15%;bottom:-14vmax;background:radial-gradient(circle,rgba(56,139,212,.25),transparent 70%);animation-delay:-13s}
#stars-canvas{position:fixed;inset:0;width:100%;height:100%;z-index:1;pointer-events:none}
#fx{position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:45}

/* ===== PROGRES ===== */
.topbar{position:fixed;top:0;left:0;right:0;height:2px;z-index:60;background:rgba(255,255,255,.06)}
.topbar i{display:block;height:100%;width:0;background:linear-gradient(90deg,#8b5cf6,var(--a),var(--gold));box-shadow:0 0 12px var(--a);transition:width .25s ease-out}

/* ===== GERBANG ===== */
.gate{
  position:fixed;inset:0;z-index:55;display:flex;align-items:center;justify-content:center;
  padding:24px;background:radial-gradient(ellipse at 50% 30%,rgba(22,18,54,.94),rgba(5,6,18,.985));
  backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px);
  transition:opacity .85s var(--ease),transform .85s var(--ease);
}
.gate.out{opacity:0;pointer-events:none;transform:scale(1.03)}

/* ===== TATA LETAK ===== */
main#story{
  position:relative;z-index:5;width:100%;max-width:1120px;margin:0 auto;
  padding:0 20px max(40px,env(safe-area-inset-bottom));
  display:flex;flex-direction:column;gap:clamp(72px,12vw,150px);
  counter-reset:ch;
}
@media (min-width:768px){main#story{padding-left:40px;padding-right:40px}}
.band{position:relative;width:100%;scroll-margin-top:40px}

.split{display:grid;gap:34px;align-items:center}
.split .copy{text-align:center}
.split .copy .subtitle{margin-left:auto;margin-right:auto}
@media (min-width:880px){
  .split{grid-template-columns:minmax(0,.9fr) minmax(0,1.1fr);gap:72px}
  .split .copy{text-align:left}
  .split .copy .subtitle{margin-left:0}
  .split.rev{grid-template-columns:minmax(0,1.1fr) minmax(0,.9fr)}
  .split.rev .stage{order:-1}
  .split .copy .chips{justify-content:flex-start}
  .split .copy .kicker:before{margin-left:0}
}
.stage{min-width:0}

.glass-panel{
  background:var(--glass);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px);
  border:1px solid var(--line);border-radius:28px;padding:34px 22px;position:relative;text-align:center;
  box-shadow:0 36px 80px -34px rgba(0,0,0,.9),inset 0 1px 0 rgba(255,255,255,.12),0 0 50px -24px rgba(var(--a-rgb),.55);
}
.glass-panel:before{content:"";position:absolute;inset:9px;border-radius:20px;border:1px solid rgba(232,200,130,.15);pointer-events:none}
@media (min-width:640px){.glass-panel{padding:48px 44px}}

/* ===== TIPOGRAFI ===== */
.kicker{
  display:inline-flex;align-items:center;gap:12px;
  font:600 24px/1 var(--hand);color:var(--gold);margin-bottom:10px;letter-spacing:.02em;
}
.kicker svg{display:none}
.kicker:before{content:"Bab " counter(ch,upper-roman);counter-increment:ch}
.kicker span{font:500 14px var(--sans);color:var(--muted);letter-spacing:.04em;padding-left:12px;border-left:1px solid var(--gold-dim)}
.kicker.plain:before{content:none;counter-increment:none}
.kicker.plain span{border:0;padding:0;font:600 12px var(--sans);letter-spacing:.3em;color:var(--gold);text-transform:uppercase}
.kicker.plain svg{display:block;width:12px;height:12px;color:var(--gold)}
.kicker.plain{gap:14px}

h1{
  font-family:var(--display);font-weight:600;
  font-size:clamp(36px,6.4vw,66px);line-height:1.04;letter-spacing:-.012em;margin-bottom:16px;color:var(--ink);
  text-wrap:balance;
}
h1 .nk{font-style:italic;color:var(--gold)}
.subtitle{font-family:var(--serif);font-size:16.5px;color:var(--muted);max-width:44ch;margin:0 auto 22px;line-height:1.8}
.msg{min-height:22px;font-weight:600;font-size:14.5px;color:var(--gold);margin:10px 0}

.btn{
  position:relative;overflow:hidden;display:inline-flex;align-items:center;justify-content:center;gap:10px;
  width:100%;max-width:340px;margin:12px auto 0;border:0;
  background:linear-gradient(135deg,var(--a),var(--dk));
  color:#fff;font-weight:700;font-size:15px;letter-spacing:.02em;
  padding:16px 26px;border-radius:99px;text-decoration:none;
  box-shadow:0 16px 34px -12px rgba(var(--a-rgb),.9),inset 0 1px 0 rgba(255,255,255,.34),0 0 0 1px rgba(232,200,130,.25);
  transition:transform .25s var(--ease),box-shadow .25s;
}
.btn:before{content:"";position:absolute;top:0;bottom:0;left:-60%;width:40%;background:linear-gradient(100deg,transparent,rgba(255,255,255,.35),transparent);transform:skewX(-20deg);transition:left .7s var(--ease)}
.btn:hover:before{left:130%}
.btn svg{width:17px;height:17px;flex-shrink:0}
.btn:hover{transform:translateY(-2px);box-shadow:0 22px 40px -12px rgba(var(--a-rgb),1),inset 0 1px 0 rgba(255,255,255,.4),0 0 0 1px rgba(232,200,130,.5)}
.btn:active{transform:scale(.97)}
.btn:disabled{opacity:.42;cursor:not-allowed;transform:none}
.btn.soft{background:rgba(255,255,255,.05);color:var(--ink);box-shadow:inset 0 0 0 1px var(--gold-dim)}
.btn.soft:hover{background:rgba(255,255,255,.1);box-shadow:inset 0 0 0 1px var(--gold)}
.split .stage .btn,.split .copy .btn{margin-left:auto;margin-right:auto}
.quiet{background:none;border:0;color:var(--muted);font-size:13px;text-decoration:underline;text-decoration-color:var(--gold-dim);text-underline-offset:5px;margin-top:12px;padding:6px}
.quiet:hover{color:var(--gold)}

/* ===== LOADING ===== */
.load-box{width:100%;max-width:440px;text-align:center}
.load-box h1{font-size:clamp(30px,7vw,46px);font-style:italic;font-weight:500}
.orb-wrap{position:relative;width:176px;height:176px;margin:0 auto 22px}
.orb-ring{position:absolute;inset:0;border-radius:50%;border:1px dashed var(--gold-dim);animation:spin 18s linear infinite}
.orb-ring.r2{inset:16px;border-style:solid;border-color:rgba(var(--a-rgb),.35);animation-direction:reverse;animation-duration:12s}
.orb-heart{position:absolute;inset:36px;width:104px;height:104px;filter:drop-shadow(0 0 22px rgba(var(--a-rgb),.75));animation:beat 1.4s ease-in-out infinite}
.pct{font:600 44px/1 var(--display);color:var(--gold);font-variant-numeric:tabular-nums}
.lbar{height:2px;width:min(300px,78%);margin:16px auto;background:rgba(255,255,255,.12);border-radius:9px;overflow:hidden}
.lbar i{display:block;height:100%;width:0;background:linear-gradient(90deg,var(--a),var(--gold));box-shadow:0 0 12px var(--gold)}
#load-msg{font-size:12px;letter-spacing:.2em;text-transform:uppercase;color:var(--muted)}

/* ===== PIN ===== */
.pin-box{width:100%;max-width:420px}
.pin-box h1{font-size:clamp(30px,6vw,40px)}
.lock-ico{
  width:62px;height:62px;margin:0 auto 16px;border-radius:50%;
  background:radial-gradient(circle at 30% 30%,rgba(var(--a-rgb),.35),rgba(15,17,42,.9));
  border:1px solid var(--gold-dim);display:flex;align-items:center;justify-content:center;color:var(--gold);box-shadow:0 0 28px rgba(var(--a-rgb),.35);
}
.lock-ico svg{width:26px;height:26px}
.dots{display:flex;gap:14px;justify-content:center;margin:16px 0 8px}
.dots i{width:13px;height:13px;border-radius:50%;border:1.5px solid var(--gold-dim);transition:.25s}
.dots i.on{background:var(--a);border-color:var(--gold);transform:scale(1.22);box-shadow:0 0 14px var(--a)}
.dots.bad i{border-color:#f43f5e;background:#f43f5e}
.dots.ok i{background:#10b981;border-color:#10b981}
.pad{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;max-width:276px;margin:14px auto 0}
.pad button{
  aspect-ratio:1.15;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.12);
  border-radius:50%/60%;font:600 26px var(--display);color:var(--ink);
  transition:transform .12s,background .2s,border-color .2s;
}
.pad button:hover{background:rgba(255,255,255,.12);border-color:var(--gold-dim)}
.pad button:active{transform:scale(.92);background:var(--a);color:#fff}
.hintline{font-size:13.5px;color:var(--gold);background:rgba(232,200,130,.08);border:1px dashed var(--gold-dim);border-radius:14px;padding:10px 14px;margin:14px auto 0;max-width:280px}
.shake{animation:shake .35s}

/* ===== BAB 0: HERO ===== */
.hero-sec{
  text-align:center;position:relative;display:flex;flex-direction:column;align-items:center;justify-content:center;
  min-height:100svh;padding:max(90px,env(safe-area-inset-top)) 0 90px;
}
.ghost-age{
  position:absolute;left:50%;top:48%;transform:translate(-50%,-50%);
  font:600 clamp(220px,52vw,520px)/.8 var(--display);font-style:italic;
  color:transparent;-webkit-text-stroke:1px rgba(232,200,130,.2);
  background:linear-gradient(180deg,rgba(232,200,130,.14),transparent 75%);-webkit-background-clip:text;background-clip:text;
  z-index:-1;pointer-events:none;user-select:none;white-space:nowrap;
}
.hero-sec h1{font-size:clamp(34px,8vw,92px);line-height:1;margin-bottom:22px;font-weight:500}
.hero-sec h1 .nk{display:block;font-size:1.22em;font-weight:600;margin-top:.06em;text-shadow:0 0 48px rgba(var(--a-rgb),.55)}
.hero-sec .subtitle{font-size:clamp(16px,2.3vw,19px);max-width:46ch}
.scroll-cue{
  position:absolute;bottom:26px;left:50%;margin-left:-40px;width:80px;
  display:flex;flex-direction:column;align-items:center;gap:8px;color:var(--gold);font-size:11px;letter-spacing:.24em;text-transform:uppercase;
  animation:floatCue 2.4s ease-in-out infinite;
}
.scroll-cue:after{content:"";width:1px;height:44px;background:linear-gradient(var(--gold),transparent)}
.scroll-cue svg{display:none}

/* ===== BAB: SURAT ===== */
.env-wrap{margin:0 auto}
.env-wrap .subtitle{margin-bottom:8px}
.env{
  position:relative;width:min(300px,86%);aspect-ratio:264/174;margin:26px auto 12px;
  background:linear-gradient(155deg,#221d55,#110e2e);border-radius:14px;border:1px solid var(--gold-dim);
  box-shadow:0 30px 56px -16px rgba(0,0,0,.9),0 0 40px -8px rgba(var(--a-rgb),.55);
  cursor:pointer;animation:bob 3s ease-in-out infinite;
}
.env .flap{position:absolute;top:0;left:0;right:0;height:54%;background:linear-gradient(180deg,rgba(var(--a-rgb),.8),rgba(var(--a-rgb),.45));clip-path:polygon(0 0,100% 0,50% 100%);transform-origin:top;transition:transform .8s;z-index:3}
.env .paper{position:absolute;left:9%;right:9%;top:7%;height:78%;background:var(--paper);border-radius:8px;display:flex;align-items:center;justify-content:center;color:var(--a);transition:transform .8s .25s;z-index:1}
.env .pocket{position:absolute;inset:0;background:linear-gradient(165deg,#271f60,#120f33);clip-path:polygon(0 0,50% 58%,100% 0,100% 100%,0 100%);border-radius:14px;z-index:2}
.seal{
  position:absolute;left:50%;top:37%;width:54px;height:54px;margin-left:-27px;border-radius:50%;
  background:radial-gradient(circle at 35% 30%,#f7e1ad,var(--gold) 55%,#8a6224);
  border:2px solid rgba(255,255,255,.5);color:#1a1105;font:700 28px/50px var(--display);text-align:center;z-index:4;
  box-shadow:0 8px 18px rgba(0,0,0,.6),0 0 22px rgba(232,200,130,.45);transition:opacity .3s,transform .4s;
}
.env.open{animation:none}
.env.open .flap{transform:rotateX(180deg);z-index:0}
.env.open .paper{transform:translateY(-38%)}
.env.open .seal{opacity:0;transform:scale(.4)}
.sheet{position:relative;max-width:560px;margin:0 auto 8px;transform:rotate(-1deg)}
.letter{
  background:linear-gradient(180deg,rgba(253,248,238,.97),rgba(246,238,222,.95));
  background-image:
    linear-gradient(90deg,transparent 42px,rgba(var(--a-rgb),.32) 42px,rgba(var(--a-rgb),.32) 43px,transparent 43px),
    repeating-linear-gradient(to bottom,transparent 0,transparent 35px,rgba(30,27,75,.11) 35px,rgba(30,27,75,.11) 36px);
  border:1px solid var(--gold);border-radius:6px;padding:26px 22px 28px 54px;text-align:left;
  font:700 24px/36px var(--hand);color:#1d1836;white-space:pre-line;
  box-shadow:0 34px 64px -20px rgba(0,0,0,.9),0 0 0 6px rgba(255,255,255,.05),0 0 60px -10px rgba(232,200,130,.25);
}
.letter::first-letter{font:700 56px/.8 var(--display);color:var(--dk);padding-right:4px}
#paper-wrap{text-align:center}

/* ===== BAB: GALERI ===== */
.segs{display:flex;gap:6px;margin:0 auto 22px;max-width:380px}
.segs i{flex:1;height:3px;border-radius:9px;background:rgba(255,255,255,.15);transition:background .4s}
.segs i.on{background:var(--gold);box-shadow:0 0 8px var(--gold)}
.slide{position:relative;min-height:360px;display:flex;align-items:center;justify-content:center;cursor:pointer;user-select:none;-webkit-user-select:none;touch-action:pan-y;width:100%;max-width:440px;margin:0 auto}
.slide:before,.slide:after{content:"";position:absolute;left:5%;right:5%;top:3%;bottom:2%;background:rgba(255,250,242,.12);border:1px solid rgba(255,255,255,.15);border-radius:6px;z-index:0}
.slide:before{transform:rotate(6deg)}.slide:after{transform:rotate(-5deg)}
.pol{position:relative;z-index:1;background:var(--paper);padding:12px 12px 18px;border-radius:4px;box-shadow:0 30px 56px -18px rgba(0,0,0,.95),0 0 0 1px rgba(232,200,130,.45);width:100%;transform:rotate(var(--tilt,-1.5deg));animation:flip .65s var(--ease) both}
.pol img{display:block;width:100%;height:min(48vh,360px);object-fit:cover;border-radius:2px;background:#161433}
.pol figcaption{font:700 25px/1.3 var(--hand);color:#1b1734;margin-top:12px;padding:0 6px}
.pol .tape{position:absolute;top:-13px;left:50%;width:92px;height:25px;margin-left:-46px;background:rgba(232,200,130,.7);transform:rotate(-2deg);clip-path:polygon(2% 0,98% 0,100% 25%,97% 50%,100% 75%,98% 100%,2% 100%,0 75%,3% 50%,0 25%)}
.pol .idx{position:absolute;right:20px;top:20px;font:700 13px var(--sans);color:#fff;background:rgba(10,12,28,.65);padding:3px 9px;border-radius:99px;backdrop-filter:blur(6px)}
.pol.txt{padding:50px 28px 40px;background:linear-gradient(155deg,#1c1946,#100e2b);border:1px solid var(--gold-dim)}
.pol.txt figcaption{font:italic 600 clamp(24px,4.6vw,32px)/1.3 var(--display);color:var(--ink)}
.pol.txt .idx{color:var(--gold);background:rgba(255,255,255,.08)}
.nav{display:flex;align-items:center;justify-content:center;gap:20px;margin:24px auto 0}
.nav button{width:48px;height:48px;border-radius:50%;border:1px solid var(--gold-dim);background:rgba(255,255,255,.05);color:var(--gold);display:inline-flex;align-items:center;justify-content:center;transition:transform .2s,background .2s}
.nav button:hover{transform:scale(1.1);background:rgba(255,255,255,.14)}
.nav span{font:italic 600 18px var(--display);color:var(--muted);letter-spacing:.06em}

/* ===== BAB: KUE (pastel dua tingkat, lelehan krim, ruffle, bunga, stroberi, cake stand) ===== */
#sec-candle{text-align:center}
#sec-candle .subtitle{max-width:40ch}
.spot{position:relative;padding:6px 0 14px}
.spot:before{
  content:"";position:absolute;left:50%;top:-40px;width:min(700px,130%);height:120%;transform:translateX(-50%);
  background:conic-gradient(from 180deg at 50% 0,transparent 162deg,rgba(255,196,140,.12) 176deg,rgba(255,196,140,.18) 180deg,rgba(255,196,140,.12) 184deg,transparent 198deg);
  filter:blur(8px);pointer-events:none;
}
.cake-stage{position:relative;padding:26px 0 8px;margin:0 auto}
.candle-glow{position:absolute;left:50%;top:34%;width:340px;height:340px;margin:-170px 0 0 -170px;border-radius:50%;pointer-events:none;z-index:0;background:radial-gradient(circle,rgba(255,190,100,.34) 0%,rgba(255,150,90,.12) 42%,transparent 70%);animation:glowPulse 2.6s ease-in-out infinite alternate;transition:opacity 1s}
.cake-stage.blown .candle-glow{opacity:0}
.sprk{position:absolute;z-index:1;color:var(--gold);font-size:var(--s,14px);line-height:1;opacity:.25;pointer-events:none;animation:sprk 2.6s ease-in-out infinite;transition:opacity .8s}
.cake-stage.blown .sprk{opacity:.9;animation-duration:.9s}
@keyframes sprk{50%{opacity:.95;transform:scale(1.3) rotate(18deg)}}

.cake{position:relative;width:290px;margin:0 auto;padding:98px 0 46px;cursor:pointer;z-index:2;user-select:none;-webkit-user-select:none}
.cake-stage.blown .cake{animation:cakeJoy .8s var(--ease)}
@keyframes cakeJoy{30%{transform:translateY(-10px) scale(1.04)}60%{transform:translateY(0) scale(.99)}100%{transform:none}}

/* lilin: ramping & pastel */
.candles{position:absolute;top:2px;left:0;right:0;height:98px;display:flex;justify-content:center;align-items:flex-end;gap:16px;z-index:6}
.candle{position:relative;width:9px;height:56px;border-radius:3px 3px 1px 1px;
  background:linear-gradient(90deg,rgba(0,0,0,.12),rgba(255,255,255,.6) 35%,rgba(255,255,255,.06) 70%,rgba(0,0,0,.2)),
             repeating-linear-gradient(160deg,#fff 0 6px,var(--lite) 6px 12px);
  box-shadow:0 5px 8px -3px rgba(80,30,50,.5)}
.candle:nth-child(2){height:66px}
.candle:after{content:"";position:absolute;top:-7px;left:50%;width:2px;height:8px;margin-left:-1px;background:linear-gradient(180deg,#ff9933,#2b1d14 65%);border-radius:2px}
.candle.num{width:34px;height:64px;border-radius:9px;
  background:linear-gradient(90deg,rgba(0,0,0,.1),rgba(255,255,255,.55) 35%,rgba(0,0,0,.18)),linear-gradient(180deg,#fffaf0,#f6dfb0 60%,#d9b068);
  border:1px solid #fff3d6;display:flex;align-items:center;justify-content:center;
  font:700 38px/1 var(--display);color:var(--dk);text-shadow:0 1px 0 rgba(255,255,255,.8)}
.candle.num:after{top:-9px;height:10px}
.flame{position:absolute;left:50%;top:-26px;width:11px;height:20px;margin-left:-5.5px;border-radius:50% 50% 50% 50%/62% 62% 38% 38%;
  background:radial-gradient(ellipse at 50% 80%,#7fb4ff 0%,#fff 26%,#ffe38a 58%,#ff9a3c 90%,transparent 100%);
  box-shadow:0 0 10px 3px rgba(255,214,120,.8),0 0 26px 10px rgba(255,150,60,.4);
  transform-origin:50% 92%;animation:flick .18s ease-in-out infinite alternate;transition:opacity .3s,transform .3s}
.candle.num .flame{top:-30px}
.flame.out{opacity:0;transform:scale(.1) translateY(8px);animation:none}

/* tingkat atas: buttercream krem + lelehan warna aksen */
.tier{position:relative;margin:0 auto}
.t2{width:176px;height:66px;border-radius:16px 16px 10px 10px;z-index:4;
  background:linear-gradient(90deg,#efdccf 0%,#fffaf5 26%,#fffdfb 50%,#f6e6da 78%,#dfc8b9 100%);
  box-shadow:0 14px 22px -10px rgba(120,60,80,.45),inset 0 -8px 14px rgba(170,120,100,.16),inset 0 3px 6px #fff}
.t2:before{content:"";position:absolute;left:0;right:0;top:0;height:50px;border-radius:16px 16px 0 0;
  background:
    radial-gradient(ellipse 7px 16px at 18px 20px,var(--a) 97%,transparent 100%),
    radial-gradient(ellipse 8px 23px at 47px 22px,var(--a) 97%,transparent 100%),
    radial-gradient(ellipse 7px 13px at 76px 18px,var(--a) 97%,transparent 100%),
    radial-gradient(ellipse 8px 25px at 106px 24px,var(--a) 97%,transparent 100%),
    radial-gradient(ellipse 7px 15px at 135px 19px,var(--a) 97%,transparent 100%),
    radial-gradient(ellipse 7px 20px at 158px 21px,var(--a) 97%,transparent 100%),
    linear-gradient(180deg,var(--lite),var(--a) 45%,var(--a)) 0 0/100% 21px no-repeat;
  filter:drop-shadow(0 3px 3px rgba(120,40,70,.25))}
.t2:after{content:"";position:absolute;left:10px;right:10px;bottom:7px;height:8px;
  background:radial-gradient(circle at 50% 50%,#fff 2px,#f1dcc0 3.2px,transparent 4px) 0 0/13px 8px repeat-x;
  filter:drop-shadow(0 1px 1px rgba(120,60,60,.35))}

/* tingkat bawah: badan pastel, ruffle putih atas & bawah, taburan emas, bunga kecil */
.t1{width:258px;height:90px;margin-top:-5px;border-radius:20px 20px 12px 12px;z-index:3;
  background:
    radial-gradient(circle,rgba(232,200,130,.95) 1.3px,transparent 1.9px) 6px 30px/22px 22px,
    linear-gradient(90deg,var(--a) 0%,var(--lite) 32%,var(--lite) 68%,var(--a) 100%);
  box-shadow:0 20px 30px -12px rgba(120,40,70,.6),inset 0 -10px 16px rgba(120,30,60,.2),inset 0 4px 8px rgba(255,255,255,.4)}
.t1:before{content:"";position:absolute;left:0;right:0;top:-1px;height:28px;border-radius:20px 20px 0 0;
  background:radial-gradient(circle at 50% 11px,#fffdf9 11px,transparent 11.6px) 2px 0/26px 26px repeat-x;
  filter:drop-shadow(0 3px 3px rgba(120,60,80,.28))}
.t1:after{content:"";position:absolute;left:0;right:0;bottom:-1px;height:20px;border-radius:0 0 12px 12px;
  background:radial-gradient(circle at 50% 9px,#fffdf9 10px,transparent 10.6px) 2px 0/26px 20px repeat-x;
  filter:drop-shadow(0 2px 2px rgba(120,60,80,.25))}

/* hiasan: stroberi di atas, bunga di badan */
.berry{position:absolute;top:-9px;width:15px;height:16px;border-radius:50% 50% 48% 48%/42% 42% 58% 58%;z-index:5;
  background:radial-gradient(circle at 34% 28%,#ff9fb1,#e0305f 58%,#92123c);box-shadow:0 3px 4px -1px rgba(90,10,40,.5)}
.berry:before{content:"";position:absolute;top:-4px;left:50%;width:10px;height:6px;margin-left:-5px;border-radius:60% 60% 0 0;background:#58a96b}
.berry:after{content:"";position:absolute;inset:4px 4px;background:radial-gradient(circle,rgba(255,255,255,.7) 0 .8px,transparent 1.2px) 0 0/4px 4px;opacity:.6}
.berry.bl{left:8px}.berry.br{right:8px;transform:rotate(10deg)}.berry.bm{left:38px;top:-6px;width:11px;height:12px;background:radial-gradient(circle at 34% 28%,#d7c1ff,#9b72f2 60%,#5b3aa8)}
.berry.bm:before{background:#6dbb80;width:8px;margin-left:-4px;top:-3px}.berry.bm:after{display:none}
.bloom{position:absolute;top:44px;width:12px;height:12px;border-radius:50%;z-index:2;
  background:radial-gradient(circle at 40% 35%,#ffe9a8,#e8c882);
  box-shadow:0 -9px 0 -2px #fff,8.6px -2.8px 0 -2px #fff,5.3px 7.3px 0 -2px #fff,-5.3px 7.3px 0 -2px #fff,-8.6px -2.8px 0 -2px #fff,0 3px 8px 2px rgba(120,40,70,.25)}
.bloom.pk{box-shadow:0 -9px 0 -2px #ffd3df,8.6px -2.8px 0 -2px #ffd3df,5.3px 7.3px 0 -2px #ffd3df,-5.3px 7.3px 0 -2px #ffd3df,-8.6px -2.8px 0 -2px #ffd3df,0 3px 8px 2px rgba(120,40,70,.25)}
.bloom.b1{left:34px}.bloom.b2{left:50%;margin-left:-6px;top:48px}.bloom.b3{right:34px}

/* cake stand */
.plate2{width:296px;height:16px;margin:-4px auto 0;border-radius:50%;position:relative;z-index:1;
  background:linear-gradient(90deg,#d9d0dc 0%,#fff 32%,#fff 58%,#e3d9e4 100%);border-bottom:3px solid var(--gold);
  box-shadow:0 14px 22px -8px rgba(150,70,100,.45),inset 0 2px 4px rgba(255,255,255,.95)}
.plate2:before{content:"";position:absolute;left:50%;top:100%;width:34px;height:20px;margin-left:-17px;
  background:linear-gradient(90deg,#d9d0dc,#fff 50%,#d9d0dc);clip-path:polygon(16% 0,84% 0,100% 100%,0 100%)}
.plate2:after{content:"";position:absolute;left:50%;top:calc(100% + 17px);width:108px;height:10px;margin-left:-54px;border-radius:50%;
  background:linear-gradient(90deg,#d9d0dc,#fff 50%,#d9d0dc);border-bottom:2px solid var(--gold);box-shadow:0 10px 14px -4px rgba(150,70,100,.4)}

.lvl{height:5px;border-radius:9px;background:rgba(255,255,255,.14);overflow:hidden;margin:12px auto;max-width:280px}
.lvl i{display:block;height:100%;width:0;background:linear-gradient(90deg,var(--gold),var(--a))}
.smoke{position:absolute;top:18px;width:14px;height:14px;border-radius:50%;background:radial-gradient(circle,rgba(235,240,255,.75),transparent 70%);filter:blur(3px);pointer-events:none;animation:smokeUp 1.9s ease-out forwards;z-index:7}

/* ===== BAB: DOA ===== */
#sec-wish .glass-panel{max-width:720px;margin:0 auto;text-align:left;border-radius:28px 140px 28px 28px}
@media (max-width:639px){#sec-wish .glass-panel{border-radius:28px}}
#sec-wish .subtitle{margin-left:0}
.wishcard{position:relative;padding:8px 0 8px 26px;border-left:2px solid var(--gold);font:700 clamp(26px,4.4vw,34px)/1.35 var(--hand);color:#fff;white-space:pre-line;margin:6px 0 24px}
.wishcard:before{content:"“";position:absolute;left:22px;top:-26px;font:italic 600 80px/1 var(--display);color:rgba(232,200,130,.28)}
.wishcard small{display:block;font:600 13px var(--sans);letter-spacing:.04em;color:var(--gold);margin-bottom:8px}
textarea{width:100%;min-height:84px;resize:vertical;background:rgba(8,10,26,.6);border:1px solid var(--gold-dim);border-radius:16px;padding:14px 16px;font-family:var(--hand);font-size:22px;color:#fff;margin-bottom:8px;transition:border-color .25s,box-shadow .25s}
textarea::placeholder{color:rgba(255,255,255,.45)}
textarea:focus{outline:0;border-color:var(--gold);box-shadow:0 0 0 3px rgba(232,200,130,.18)}
#sec-wish .btn{margin-left:0}
.star-shoot{position:fixed;width:4px;height:4px;border-radius:50%;background:#fff;box-shadow:0 0 14px 4px var(--gold),-40px 12px 18px rgba(255,255,255,.5);z-index:50;pointer-events:none;animation:shoot 1.2s ease-in forwards}

/* ===== BAB: BALAS ===== */
.chips{display:flex;flex-wrap:wrap;gap:9px;justify-content:center;margin-bottom:16px}
.chip{background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.16);color:var(--ink);border-radius:99px;padding:9px 16px;font-size:13.5px;font-weight:600;transition:transform .15s,background .2s,border-color .2s}
.chip:hover{transform:translateY(-2px);border-color:var(--gold-dim)}
.chip.sel{background:linear-gradient(135deg,var(--a),var(--dk));border-color:var(--gold);color:#fff;box-shadow:0 8px 20px -8px rgba(var(--a-rgb),.9)}
.chk{display:flex;gap:8px;align-items:center;font-size:13px;font-weight:600;color:var(--gold);margin:8px 0 12px;cursor:pointer}
.chk input{accent-color:var(--a);width:16px;height:16px}
@media (max-width:879px){.chk{justify-content:center}}
.chat{position:relative;background:rgba(7,9,24,.72);border:1px solid var(--line);border-radius:26px;padding:50px 18px 20px;margin:0 0 16px;text-align:right;overflow:hidden;min-height:150px;box-shadow:0 30px 60px -28px rgba(0,0,0,.9),0 0 50px -20px rgba(var(--a-rgb),.5)}
.chat:before{content:"Pratinjau pesan";position:absolute;left:0;right:0;top:0;padding:13px 18px;text-align:left;font:600 12px var(--sans);letter-spacing:.06em;color:var(--gold);background:rgba(255,255,255,.04);border-bottom:1px solid var(--line)}
.bub{display:inline-block;max-width:90%;background:linear-gradient(135deg,var(--a),var(--dk));color:#fff;border-radius:20px 20px 4px 20px;padding:13px 17px;font-size:14px;line-height:1.55;font-weight:500;text-align:left;white-space:pre-line;box-shadow:0 12px 24px -10px rgba(var(--a-rgb),.8)}
#sec-reply .stage{text-align:center}
#sec-reply .copy textarea{margin-top:4px}

/* ===== PENUTUP ===== */
#sec-end{min-height:88svh;padding:60px 0 40px}
#sec-end h1{font-size:clamp(40px,9vw,104px);font-weight:500}
#sec-end h1 .nk{display:block;font-size:1.1em}
#sec-end .subtitle{font:italic 500 clamp(20px,3.2vw,28px)/1.5 var(--display);color:var(--ink);max-width:36ch}
.credits{margin:30px 0 8px;font:500 15px var(--serif);font-style:italic;color:var(--muted)}
.credits:before{content:"";display:block;width:1px;height:54px;margin:0 auto 18px;background:linear-gradient(transparent,var(--gold-dim))}
.credits b{display:block;margin-top:2px;font:italic 600 44px/1.1 var(--display);color:var(--gold);text-shadow:0 0 40px rgba(var(--a-rgb),.5)}

@keyframes drift{to{transform:translate(6vmax,5vmax) scale(1.12)}}
@keyframes beat{50%{transform:scale(1.08)}}
@keyframes spin{to{transform:rotate(360deg)}}
@keyframes bob{50%{transform:translateY(-8px) rotate(-1deg)}}
@keyframes shake{25%{transform:translateX(-8px)}50%{transform:translateX(8px)}75%{transform:translateX(-5px)}}
@keyframes flick{0%{transform:scale(1) rotate(-2deg)}50%{transform:scale(1.05,.96) rotate(2deg)}100%{transform:scale(.97,1.04) rotate(-1deg)}}
@keyframes glowPulse{from{opacity:.72;transform:scale(.96)}to{opacity:1;transform:scale(1.06)}}
@keyframes smokeUp{0%{opacity:.85;transform:translateY(0) scale(.6)}100%{opacity:0;transform:translateY(-64px) translateX(10px) scale(2.2)}}
@keyframes shoot{0%{opacity:1;transform:translate(0,0) rotate(-22deg)}100%{opacity:0;transform:translate(65vw,-65vh) rotate(-22deg)}}
@keyframes eq{to{height:100%}}
@keyframes flip{from{opacity:0;transform:translateX(calc(var(--dir,1)*50px)) rotate(calc(var(--dir,1)*6deg)) scale(.94)}to{opacity:1}}
@keyframes floatCue{50%{transform:translateY(6px)}}
@media (prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:.01ms!important;animation-iteration-count:1!important;transition-duration:.01ms!important}}

/* ================================================================
   TEMA: ROMANTIC SOFT (blush, rose-gold, kelopak melayang)
   ================================================================ */
:root{
  --bg0:#fff4f1;--ink:#4a2535;--muted:#855f6e;
  --gold:#a9654d;--gold-dim:rgba(169,101,77,.32);--line:rgba(169,101,77,.18);--paper:#fffaf3;
  --glass:linear-gradient(160deg,rgba(255,255,255,.84),rgba(255,238,243,.7));
  --script:'Pinyon Script','Cormorant Garamond',cursive;
}
html,body{background:var(--bg0)}
::selection{background:rgba(var(--a-rgb),.25);color:var(--ink)}
#galaxy{background:
  radial-gradient(ellipse 75% 55% at 15% 8%,rgba(255,196,214,.75),transparent 65%),
  radial-gradient(ellipse 70% 50% at 90% 30%,rgba(var(--a-rgb),.15),transparent 62%),
  radial-gradient(ellipse 80% 55% at 50% 100%,rgba(222,205,247,.8),transparent 65%),
  linear-gradient(172deg,#fff7f4 0%,#fdebf0 42%,#f6ebf8 76%,#fff3ea 100%)}
#galaxy:after{background:radial-gradient(ellipse at 50% 40%,transparent 62%,rgba(214,150,170,.25) 100%)}
#galaxy .nebula.n1{background:radial-gradient(circle,rgba(255,170,198,.55),transparent 70%)}
#galaxy .nebula.n2{background:radial-gradient(circle,rgba(214,190,246,.6),transparent 70%)}
#galaxy .nebula.n3{background:radial-gradient(circle,rgba(255,206,180,.55),transparent 70%)}
.topbar{background:rgba(169,101,77,.1)}
.topbar i{background:linear-gradient(90deg,#f4a6bf,var(--a),#dba483);box-shadow:0 0 10px rgba(var(--a-rgb),.5)}
.gate{background:radial-gradient(ellipse at 50% 30%,rgba(255,247,244,.96),rgba(253,232,238,.985))}
.glass-panel{border:1px solid rgba(255,255,255,.9);box-shadow:0 30px 70px -36px rgba(190,100,130,.5),inset 0 1px 0 #fff,0 0 0 1px var(--line)}
.glass-panel:before{border-color:rgba(169,101,77,.2)}

h1{color:var(--ink)}
h1 .nk{font-family:var(--script);font-style:normal;font-weight:400;color:var(--a);letter-spacing:0}
.hero-sec h1 .nk{font-size:1.5em;line-height:1.15;text-shadow:0 8px 40px rgba(var(--a-rgb),.28)}
#sec-end h1 .nk{font-size:1.4em;line-height:1.15}
#sec-reply h1 .nk{font-size:1.25em}
.ghost-age{-webkit-text-stroke:1px rgba(var(--a-rgb),.28);background:linear-gradient(180deg,rgba(var(--a-rgb),.12),transparent 75%);-webkit-background-clip:text;background-clip:text}
.kicker.plain span{color:var(--gold)}

.btn{box-shadow:0 14px 30px -12px rgba(var(--a-rgb),.7),inset 0 1px 0 rgba(255,255,255,.4),0 0 0 1px rgba(255,255,255,.45)}
.btn:hover{box-shadow:0 20px 38px -12px rgba(var(--a-rgb),.85),inset 0 1px 0 rgba(255,255,255,.5),0 0 0 1px rgba(255,255,255,.7)}
.btn.soft{background:rgba(255,255,255,.72);color:var(--ink);box-shadow:inset 0 0 0 1px var(--gold-dim)}
.btn.soft:hover{background:#fff;box-shadow:inset 0 0 0 1px var(--gold)}
.quiet{color:var(--muted)}

.lbar{background:rgba(169,101,77,.15)}
.orb-heart>path:nth-of-type(1){fill:rgba(255,255,255,.8)}
.orb-heart{filter:drop-shadow(0 0 20px rgba(var(--a-rgb),.45))}
.lock-ico{background:radial-gradient(circle at 30% 30%,#fff,rgba(var(--a-rgb),.2));box-shadow:0 10px 28px -8px rgba(var(--a-rgb),.5)}
.dots i.on{box-shadow:0 0 12px rgba(var(--a-rgb),.6)}
.pad button{background:rgba(255,255,255,.75);border-color:var(--line);color:var(--ink)}
.pad button:hover{background:#fff;border-color:var(--gold-dim)}
.hintline{background:rgba(169,101,77,.07)}

.env{background:linear-gradient(155deg,#ffe6ec,#f8cbd8);box-shadow:0 26px 46px -18px rgba(190,100,130,.6),0 0 0 1px rgba(255,255,255,.6) inset}
.env .flap{background:linear-gradient(180deg,rgba(var(--a-rgb),.88),rgba(var(--a-rgb),.62))}
.env .pocket{background:linear-gradient(165deg,#fcd9e2,#f3bccd)}
.letter{box-shadow:0 30px 56px -24px rgba(190,100,130,.55),0 0 0 6px rgba(255,255,255,.55)}

.segs i{background:rgba(169,101,77,.2)}
.segs i.on{box-shadow:0 0 8px rgba(var(--a-rgb),.5)}
.slide:before,.slide:after{background:rgba(255,255,255,.6);border-color:var(--line)}
.pol{box-shadow:0 26px 50px -22px rgba(190,100,130,.65),0 0 0 1px rgba(169,101,77,.25)}
.pol .tape{background:rgba(244,166,191,.72)}
.pol.txt{background:linear-gradient(155deg,#fff3f6,#ffe2ea);border:1px solid var(--gold-dim)}
.pol.txt .idx{background:rgba(255,255,255,.75)}
.nav button{background:rgba(255,255,255,.75)}
.nav button:hover{background:#fff}

.spot:before{background:conic-gradient(from 180deg at 50% 0,transparent 162deg,rgba(255,196,140,.14) 176deg,rgba(255,196,140,.2) 180deg,rgba(255,196,140,.14) 184deg,transparent 198deg)}
.lvl{background:rgba(169,101,77,.16)}
.smoke{background:radial-gradient(circle,rgba(150,120,140,.5),transparent 70%)}

.wishcard{color:var(--ink)}
.wishcard:before{color:rgba(var(--a-rgb),.25)}
textarea{background:rgba(255,255,255,.78);color:var(--ink)}
textarea::placeholder{color:rgba(74,37,53,.4)}
textarea:focus{box-shadow:0 0 0 3px rgba(var(--a-rgb),.18)}
.star-shoot{background:#fff;box-shadow:0 0 14px 4px #f4a6bf,-40px 12px 18px rgba(244,166,191,.6)}
.chip{background:rgba(255,255,255,.72);border-color:var(--line);color:var(--ink)}
.chip.sel{color:#fff}
.chat{background:rgba(255,255,255,.78);box-shadow:0 26px 54px -28px rgba(190,100,130,.55)}
.chat:before{background:rgba(255,240,244,.9)}

.credits{color:var(--muted)}
.credits b{font:400 clamp(44px,8vw,64px)/1.1 var(--script);color:var(--a);text-shadow:0 6px 30px rgba(var(--a-rgb),.3)}

/* ================================================================
   MODE HALAMAN: ketuk, geser, tombol panah, keyboard
   ================================================================ */
html,body{height:100dvh;overflow:hidden}
#fx{z-index:90} /* v25: kertas/pita konfeti tampil di depan kartu ucapan (balon tetap di belakang) */
main#story{position:fixed;inset:0;z-index:5;max-width:none;margin:0;padding:0;display:block;touch-action:pan-y}
main#story>.band{
  position:absolute;inset:0;width:auto;display:flex;overflow-x:hidden;overflow-y:auto;overscroll-behavior:contain;
  padding:max(64px,env(safe-area-inset-top)) 20px calc(100px + env(safe-area-inset-bottom));
  opacity:0;visibility:hidden;pointer-events:none;transform:translateX(44px) scale(.99);
  transition:opacity .45s ease,transform .6s var(--ease),visibility 0s .6s;
}
main#story>.band.before{transform:translateX(-44px) scale(.99)}
main#story>.band.active{opacity:1;visibility:visible;pointer-events:auto;transform:none;transition:opacity .7s .12s ease,transform .8s .12s var(--ease),visibility 0s}
@media (min-width:768px){main#story>.band{padding-left:40px;padding-right:40px}}
.pg-in{margin:auto;width:100%;max-width:1060px}
main#story>.band.hero-sec{min-height:0;flex-direction:row;align-items:stretch;justify-content:flex-start}
.hero-sec .pg-in{display:flex;flex-direction:column;align-items:center;text-align:center}
main#story .scroll-cue{bottom:calc(98px + env(safe-area-inset-bottom));width:220px;margin-left:-110px;text-align:center}

.pager{position:fixed;left:0;right:0;bottom:0;z-index:58;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 16px max(16px,env(safe-area-inset-bottom));pointer-events:none}
.pager>*{pointer-events:auto}
.pg-btn{height:54px;width:54px;min-width:54px;border-radius:50%;border:1px solid var(--gold-dim);background:rgba(255,255,255,.88);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);color:var(--gold);display:inline-flex;align-items:center;justify-content:center;padding:0;box-shadow:0 12px 26px -12px rgba(190,100,130,.6);transition:transform .2s var(--ease),opacity .2s}
.pg-btn svg{width:24px;height:24px}
.pg-btn:hover{transform:translateY(-2px)}
.pg-btn:active{transform:scale(.93)}
.pg-btn:disabled{opacity:.35;pointer-events:none}
.pg-btn.main{background:linear-gradient(135deg,var(--a),var(--dk));color:#fff;border-color:transparent}
.pg-btn.nudge{animation:nudge 1.3s ease-in-out infinite}
.pg-dots{display:flex;gap:9px;align-items:center;padding:12px 16px;border-radius:99px;background:rgba(255,255,255,.72);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);box-shadow:0 10px 24px -14px rgba(190,100,130,.55);max-width:46vw;overflow:hidden}
.pg-dots button{position:relative;width:8px;height:8px;flex:none;border-radius:50%;border:0;padding:0;background:rgba(169,101,77,.3);transition:width .35s var(--ease),background .3s}
.pg-dots button:after{content:"";position:absolute;inset:-12px -5px}
.pg-dots button.on{width:24px;border-radius:9px;background:var(--a)}
@keyframes nudge{50%{transform:translateX(5px);box-shadow:0 0 0 7px rgba(var(--a-rgb),.18),0 12px 26px -12px rgba(190,100,130,.6)}}
@media (max-width:420px){.pg-dots{gap:6px;padding:11px 12px}}

/* ================================================================
   HALAMAN TERKUNCI: tidak ada scroll, isi diperkecil otomatis bila perlu
   ================================================================ */
html,body{overscroll-behavior:none;position:fixed;inset:0;width:100%}
main#story>.band{overflow:hidden}
.pg-in{transform-origin:center center;transition:transform .35s var(--ease)}
textarea{resize:none;min-height:clamp(64px,10vh,84px)}
.gate{overflow:hidden}

h1{font-size:clamp(30px,min(6.4vw,7.4vh),66px);margin-bottom:clamp(8px,1.8vh,16px)}
.hero-sec h1{font-size:clamp(34px,min(8vw,9.5vh),92px)}
#sec-end h1{font-size:clamp(38px,min(9vw,10vh),104px)}
.subtitle{margin-bottom:clamp(10px,2.4vh,22px)}
.split{gap:clamp(18px,3.5vh,34px)}
.pol img{height:min(34vh,360px)}
.slide{min-height:calc(min(34vh,360px) + 150px)}
.segs{margin-bottom:clamp(10px,2.4vh,22px)}
.nav{margin-top:clamp(10px,2.4vh,24px)}
.chat{height:clamp(150px,26vh,240px);display:flex;flex-direction:column;justify-content:flex-end;align-items:flex-end;min-height:0}
.chat .bub{max-height:100%;overflow:hidden}
.glass-panel{padding-top:clamp(22px,4vh,36px);padding-bottom:clamp(22px,4vh,36px)}

@media (max-height:700px){
  .lock-ico{width:46px;height:46px;margin-bottom:8px}
  .lock-ico svg{width:20px;height:20px}
  .pin-box.glass-panel{padding:20px 18px}
  .pad{gap:8px;margin-top:8px}
  .pad button{aspect-ratio:1.55;font-size:22px}
  .dots{margin:8px 0 4px}
  .orb-wrap{width:130px;height:130px;margin-bottom:14px}
  .orb-heart{inset:26px;width:78px;height:78px}
}

/* ================================================================
   BALON + hiasan halaman doa
   ================================================================ */
#balloons,#balloons-front{position:fixed;inset:0;z-index:74;pointer-events:none;overflow:hidden}
#balloons-front{z-index:82} /* v26: sebagian balon (acak ~35%) lewat di depan kartu ucapan */
.bln{position:absolute;bottom:-210px;width:var(--w,56px);height:calc(var(--w,56px)*1.22);border-radius:50% 50% 48% 48%/56% 56% 44% 44%;
  background:radial-gradient(circle at 32% 26%,rgba(255,255,255,.85) 0 6%,rgba(255,255,255,0) 22%),var(--c,#ff6b9d);
  box-shadow:inset -8px -10px 18px rgba(0,0,0,.16),inset 6px 6px 12px rgba(255,255,255,.2),0 10px 18px -8px rgba(0,0,0,.25);
  transform-origin:50% 150%;
  animation:rise var(--d,8s) linear forwards,sway 2.6s ease-in-out infinite alternate}
.bln:before{content:"";position:absolute;left:50%;top:98%;margin-left:-5px;width:0;height:0;border-left:5px solid transparent;border-right:5px solid transparent;border-bottom:8px solid var(--c,#ff6b9d)}
.bln:after{content:"";position:absolute;left:50%;top:calc(100% + 7px);width:1px;height:84px;background:linear-gradient(rgba(120,80,90,.55),rgba(120,80,90,0))}
@keyframes rise{from{translate:0 0}to{translate:0 calc(-100vh - 340px)}}
@keyframes sway{from{transform:rotate(-7deg)}to{transform:rotate(7deg)}}
.bln.amb{bottom:auto;opacity:.8;animation:ambf var(--d,5s) ease-in-out infinite alternate}
@keyframes ambf{from{translate:0 0;transform:rotate(-5deg)}to{translate:0 -16px;transform:rotate(5deg)}}

.wish-deco{position:absolute;inset:0;pointer-events:none}
#sec-wish .pg-in{position:relative;z-index:1}
.twk{position:absolute;color:var(--gold);font-size:var(--s,16px);line-height:1;opacity:.15;animation:twk 2.2s ease-in-out infinite}
@keyframes twk{50%{opacity:1;transform:scale(1.35) rotate(20deg)}}
@media (max-width:700px){.wish-deco .bln{display:none}}
#sec-wish h1:after{content:" ✨"}
#sec-wish .glass-panel{box-shadow:0 30px 70px -30px rgba(190,100,130,.6),0 0 60px -10px rgba(var(--a-rgb),.35),inset 0 1px 0 #fff,0 0 0 1px var(--line)}

/* ================================================================
   BAB: MUSIK — turntable romantis + tombol putar/jeda + pemutar YouTube
   ================================================================ */
.np{position:relative;max-width:980px;margin:0 auto}
.np-grid{display:grid;gap:clamp(12px,2.6vh,28px);justify-items:center;align-items:center;text-align:center}
.np-body{width:100%;max-width:460px;min-width:0}
@media (min-width:880px){
  .np-grid{grid-template-columns:minmax(0,.85fr) minmax(0,1.15fr);gap:64px}
  .np-body{text-align:left}
  .np-body .play-btn{margin-left:0}
  .np-body .np-prog,.np-body .dedic{margin-left:0}
}
.np-head .kicker{margin-bottom:6px}
.np-head h1{font-size:clamp(26px,min(5vw,5.4vh),46px);font-style:italic;font-weight:600;margin-bottom:clamp(10px,2vh,18px)}

.turn-col{display:flex;flex-direction:column;align-items:center}
.turn{position:relative;width:min(300px,62vw,28svh);aspect-ratio:1}
.turn-halo{position:absolute;inset:-16%;border-radius:50%;pointer-events:none;opacity:.5;filter:blur(24px);transition:opacity .9s;
  background:radial-gradient(circle,rgba(var(--a-rgb),.45),rgba(214,190,246,.35) 55%,transparent 72%)}
.np.play .turn-halo{opacity:1;animation:glowPulse 2.4s ease-in-out infinite alternate}
.turn-plinth{position:absolute;inset:-5%;border-radius:50%;background:radial-gradient(circle at 35% 28%,#fff,rgba(255,226,235,.95));
  box-shadow:0 30px 56px -26px rgba(190,100,130,.7),0 0 0 1px var(--line),inset 0 2px 6px #fff}
.vinyl{position:absolute;inset:0;border-radius:50%;
  background:repeating-radial-gradient(circle,#17111f 0 2px,#271c32 2px 3.6px);
  box-shadow:0 18px 34px -14px rgba(60,20,40,.75),0 0 0 3px rgba(255,255,255,.55);
  animation:spin 6s linear infinite;animation-play-state:paused}
.np.play .vinyl{animation-play-state:running}
.vinyl:after{content:"";position:absolute;inset:0;border-radius:50%;
  background:conic-gradient(from 30deg,transparent 0 18%,rgba(255,255,255,.2) 24%,transparent 32% 66%,rgba(255,255,255,.15) 74%,transparent 82%)}
.vlab{position:absolute;inset:32%;border-radius:50%;z-index:2;display:grid;place-items:center;color:#fff;
  background:radial-gradient(circle at 32% 28%,var(--lite),var(--a));border:2px solid var(--gold)}
.vlab svg{width:38%;height:38%}
.vlab:after{content:"";position:absolute;width:9px;height:9px;border-radius:50%;background:#fff6f2;box-shadow:0 0 0 2px rgba(60,20,40,.4)}
.tonearm{position:absolute;z-index:4;right:-2%;top:-3%;width:7px;height:66%;border-radius:8px;pointer-events:none;
  background:linear-gradient(90deg,#f3e2cf,#b88a6d);transform-origin:50% 6px;transform:rotate(-24deg);
  transition:transform 1s cubic-bezier(.4,0,.2,1);box-shadow:0 6px 12px -4px rgba(60,20,40,.4)}
.tonearm:before{content:"";position:absolute;top:-12px;left:50%;width:26px;height:26px;margin-left:-13px;border-radius:50%;
  background:radial-gradient(circle at 35% 30%,#fff,var(--gold));box-shadow:0 4px 10px -2px rgba(60,20,40,.5)}
.tonearm:after{content:"";position:absolute;bottom:-8px;left:-4px;width:15px;height:18px;border-radius:3px;background:var(--gold)}
.np.play .tonearm{transform:rotate(12deg)}
.sp-deco{position:absolute;z-index:5;pointer-events:none;color:var(--a);opacity:.65;font:600 26px/1 var(--display);animation:floaty 5s ease-in-out infinite}
@keyframes floaty{50%{transform:translateY(-10px) rotate(10deg)}}
.eq{display:flex;gap:5px;align-items:flex-end;justify-content:center;height:24px;margin-top:clamp(12px,2.4vh,22px)}
.eq i{width:4px;height:6px;border-radius:3px;background:linear-gradient(180deg,var(--gold),var(--a))}
.np.play .eq i{animation:eq .9s ease-in-out infinite alternate}
.eq i:nth-child(2){animation-delay:-.25s!important}.eq i:nth-child(3){animation-delay:-.55s!important}
.eq i:nth-child(4){animation-delay:-.1s!important}.eq i:nth-child(5){animation-delay:-.7s!important}

.play-btn{max-width:300px;min-height:56px;font-size:16px}
.play-btn svg{width:20px;height:20px}
.np.play .play-btn{background:linear-gradient(135deg,var(--dk),var(--a))}
.np-prog{height:4px;border-radius:9px;background:rgba(169,101,77,.16);overflow:hidden;margin:14px auto 2px;max-width:300px}
.np-prog i{display:block;height:100%;width:0;border-radius:9px;background:linear-gradient(90deg,var(--a),var(--gold));transition:width .5s linear}
#music-note{margin:6px 0 0;min-height:20px;font-size:12.5px;color:var(--muted);font-weight:500}

.dedic{position:relative;max-width:380px;margin:clamp(10px,2vh,20px) auto 0;padding:14px 18px 14px 22px;text-align:left;
  background:var(--paper);border:1px solid var(--gold-dim);border-radius:6px 18px 18px 18px;transform:rotate(-1.2deg);
  box-shadow:0 18px 34px -22px rgba(190,100,130,.65)}
.dedic:before{content:"";position:absolute;top:-10px;left:26px;width:64px;height:20px;background:rgba(244,166,191,.72);transform:rotate(-3deg);
  clip-path:polygon(2% 0,98% 0,100% 25%,97% 50%,100% 75%,98% 100%,2% 100%,0 75%,3% 50%,0 25%)}
.dedic small{display:block;margin-bottom:2px;font:600 12px var(--sans);letter-spacing:.04em;color:var(--gold)}
.dedic p{font:700 clamp(21px,3.2vh,26px)/1.35 var(--hand);color:#3b2335;white-space:pre-line;overflow-wrap:anywhere}

/* Bingkai pemutar YouTube (kecil, tetap terlihat agar sesuai aturan embed) */
.np .yt-wrap{position:relative;max-width:300px;margin:clamp(10px,2vh,18px) auto 0;padding:7px;border-radius:22px;
  background:linear-gradient(160deg,rgba(255,255,255,.92),rgba(255,236,243,.78));border:1px solid rgba(255,255,255,.95);
  box-shadow:0 26px 50px -28px rgba(190,100,130,.65),0 0 0 1px var(--line),inset 0 1px 0 #fff}
.yt-box{position:relative;aspect-ratio:16/9;border-radius:16px;overflow:hidden;background:#1a1020}
.yt-box iframe,.yt-box>div{position:absolute;inset:0;width:100%;height:100%;border:0}
@media (min-width:880px){.np .yt-wrap{margin-left:0}}

/* ================================================================
   v13 — PENYESUAIAN PC & HP
   ================================================================ */
@media (max-height:780px){
  .np .yt-wrap{max-width:236px;padding:5px;border-radius:18px}
  .yt-box{border-radius:13px}
  .dedic{padding:10px 14px 10px 18px}
  .eq{height:18px;margin-top:10px}
  .play-btn{min-height:50px}
  .cake{padding-top:92px}
}
@media (max-width:420px){
  main#story>.band{padding-left:16px;padding-right:16px}
  .cake{transform:scale(.94)}
  .subtitle{font-size:15.5px;line-height:1.7}
}

/* PC / layar lebar: panah di sisi kiri-kanan, titik halaman di bawah tengah */
@media (min-width:900px){
  main#story>.band{padding:max(52px,env(safe-area-inset-top)) 104px 84px}
  .pg-in{max-width:1120px}
  .pager{padding:0;display:block}
  .pager .pg-btn{position:fixed;top:50%;margin-top:-27px;width:58px;height:58px;min-width:58px}
  #pg-prev{left:clamp(16px,2.4vw,40px)}
  #pg-next{right:clamp(16px,2.4vw,40px)}
  .pg-dots{position:fixed;bottom:max(20px,env(safe-area-inset-bottom));left:50%;transform:translateX(-50%);max-width:60vw}
  main#story .scroll-cue{bottom:64px}
  .cake{transform:scale(1.2);margin-top:20px;margin-bottom:40px}
  .turn{width:min(320px,26vw,30svh)}
  .pol img{height:min(38vh,380px)}
  .slide{min-height:calc(min(38vh,380px) + 150px)}
}
@media (min-width:1400px) and (min-height:860px){
  .cake{transform:scale(1.32);margin-top:34px;margin-bottom:56px}
  .subtitle{font-size:18px}
}

/* ================================================================
   v13 — KARTU UCAPAN SETELAH LILIN PADAM
   ================================================================ */
#party{position:fixed;left:50%;bottom:calc(84px + env(safe-area-inset-bottom));width:min(92vw,400px);z-index:80;padding:0 20px 18px;text-align:center;overflow:hidden;
  background:linear-gradient(170deg,#fffdfb,#ffeef3);border:1px solid #fff;border-radius:28px;
  box-shadow:0 34px 64px -24px rgba(190,100,130,.8),0 0 0 1px var(--line),0 0 80px -12px rgba(var(--a-rgb),.5);
  opacity:0;transform:translate(-50%,28px) scale(.86);pointer-events:none;
  transition:opacity .4s var(--ease),transform .75s cubic-bezier(.34,1.56,.64,1)}
#party.show{opacity:1;transform:translate(-50%,0) scale(1);pointer-events:auto}
.pt-top{position:relative;margin:0 -20px;height:84px;display:flex;align-items:flex-end;justify-content:center;padding-bottom:14px;
  background:linear-gradient(135deg,var(--a),var(--dk))}
.pt-top:before{content:"";position:absolute;inset:0;background:radial-gradient(circle at 20% 120%,rgba(255,255,255,.28),transparent 50%),radial-gradient(circle at 85% -20%,rgba(255,255,255,.22),transparent 45%)}
.pt-flags{position:absolute;top:0;left:0;right:0;display:flex;justify-content:space-between;padding:0 6px}
.pt-flags:before{content:"";position:absolute;left:0;right:0;top:0;height:2px;background:rgba(255,255,255,.75)}
.pt-flags i{width:24px;height:28px;background:var(--c);clip-path:polygon(0 0,100% 0,50% 100%);transform-origin:50% 0;
  animation:swing 2.2s ease-in-out infinite alternate;animation-delay:var(--d,0s);filter:saturate(1.05)}
@keyframes swing{from{transform:rotate(-7deg)}to{transform:rotate(7deg)}}
.party-kick{position:relative;font:700 28px/1 var(--hand);color:#fff;text-shadow:0 2px 10px rgba(60,10,30,.3);letter-spacing:.02em}
.pt-badge{position:relative;z-index:2;width:68px;height:68px;margin:-32px auto 8px;border-radius:50%;display:grid;place-items:center;
  background:radial-gradient(circle at 32% 28%,#fff8e2,#f3d996 52%,#c9954f);border:3px solid #fff;
  box-shadow:0 14px 26px -10px rgba(150,90,40,.7),0 0 0 1px rgba(201,149,79,.5);
  font:700 32px/1 var(--display);color:var(--dk);animation:badgePop .9s .2s cubic-bezier(.34,1.56,.64,1) both}
.pt-badge:before{content:"";position:absolute;inset:-9px;border-radius:50%;border:1.5px dashed rgba(201,149,79,.7);animation:spin 14s linear infinite}
@keyframes badgePop{from{transform:scale(.3) rotate(-30deg);opacity:0}to{transform:none;opacity:1}}
.party-title{font:600 clamp(19px,5vw,23px)/1.15 var(--display);color:var(--ink);letter-spacing:.01em}
.party-title .nk{display:block;font:400 clamp(40px,12vw,54px)/1.08 var(--script);color:var(--a);margin:2px 0 0;text-shadow:0 6px 24px rgba(var(--a-rgb),.28)}
.pt-orn{display:flex;align-items:center;justify-content:center;gap:10px;margin:6px auto 2px;color:var(--gold);font-size:13px;letter-spacing:.3em}
.pt-orn:before,.pt-orn:after{content:"";width:46px;height:1px;background:linear-gradient(90deg,transparent,var(--gold-dim))}
.pt-orn:after{transform:scaleX(-1)}
.party-sub{font:italic 500 17px/1.5 var(--display);color:var(--muted);margin-top:4px;padding:0 4px;white-space:pre-line}
.party-from{font:400 28px/1.1 var(--script);color:var(--a);margin-top:8px;opacity:0;transition:opacity .9s}
#party.signed .party-from{opacity:1}
.party-from .sn{font:inherit}
.party-x{position:absolute;top:8px;right:10px;z-index:3;width:30px;height:30px;border:0;border-radius:50%;background:rgba(255,255,255,.22);color:#fff;font-size:20px;line-height:1}
.party-x:hover{background:rgba(255,255,255,.4)}
#party .btn{max-width:260px;padding:12px 22px;font-size:14.5px;margin-top:12px}
@media (min-width:900px){#party{bottom:68px}}
@media (max-height:640px){.pt-top{height:68px}.pt-badge{width:56px;height:56px;font-size:26px;margin-top:-26px}.party-title .nk{font-size:38px}}

/* ================================================================
   v14 — HP: halaman "Make a Wish" & "Balas dengan Cinta" dipadatkan
   ================================================================ */
@media (max-width:699px){
  main#story>.band{padding-top:max(46px,env(safe-area-inset-top));padding-bottom:calc(86px + env(safe-area-inset-bottom))}

  /* --- MAKE A WISH --- */
  #sec-wish .glass-panel{padding:18px 16px 16px;border-radius:24px;text-align:center}
  #sec-wish .glass-panel:before{inset:7px;border-radius:18px}
  #sec-wish .kicker{margin-bottom:4px;font-size:21px}
  #sec-wish h1{font-size:clamp(26px,8vw,32px);margin-bottom:6px}
  #sec-wish .subtitle{font-size:14px;line-height:1.6;margin:0 auto 10px;max-width:30ch}
  .wishcard{font-size:clamp(21px,6vw,25px);line-height:1.3;padding:4px 0 4px 16px;margin:8px 0 14px;text-align:left}
  .wishcard:before{font-size:56px;top:-18px;left:14px}
  .wishcard small{font-size:12px;margin-bottom:4px}
  #sec-wish textarea{min-height:64px;height:64px;font-size:19px;padding:10px 14px;border-radius:14px;margin-bottom:4px}
  #sec-wish .btn{margin:6px auto 0;max-width:none;padding:13px 18px;font-size:14px}
  #sec-wish .msg{min-height:18px;font-size:13px;margin:8px 0 0;text-align:center}

  /* --- BALAS DENGAN CINTA --- */
  #sec-reply .split{gap:10px}
  #sec-reply .kicker{margin-bottom:2px;font-size:21px}
  #sec-reply h1{font-size:clamp(24px,7.4vw,30px);margin-bottom:4px}
  #sec-reply h1 .nk{font-size:1.2em}
  #sec-reply .subtitle{font-size:13.5px;line-height:1.55;margin:0 auto 8px;max-width:34ch}
  .chips{gap:6px;margin-bottom:8px}
  .chip{padding:7px 11px;font-size:12.5px}
  #sec-reply .copy textarea{min-height:54px;height:54px;font-size:18px;padding:8px 13px;border-radius:14px;margin:0 0 2px}
  .chk{font-size:12.5px;margin:4px 0 0;justify-content:center}

  #sec-reply .stage{display:grid;grid-template-columns:1fr 1fr;gap:8px;align-items:stretch}
  #sec-reply .stage .chat,#sec-reply .stage .msg{grid-column:1/-1}
  #sec-reply .chat{height:clamp(84px,15vh,128px);padding:34px 12px 10px;border-radius:20px;margin:0}
  #sec-reply .chat:before{padding:8px 14px;font-size:11px}
  #sec-reply .bub{font-size:13px;line-height:1.45;padding:9px 13px;border-radius:16px 16px 4px 16px}
  #sec-reply .msg{min-height:16px;margin:0;font-size:12.5px}
  #sec-reply .stage .btn{margin:0;max-width:none;width:100%;padding:12px 8px;font-size:13px;gap:6px;min-width:0;text-align:center;line-height:1.2}
  #sec-reply .stage .btn svg{width:15px;height:15px}
  #sec-reply .stage #wa.hide + #copy{grid-column:1/-1}
}
@media (max-width:699px) and (max-height:700px){
  #sec-wish .subtitle{display:none}
  #sec-wish textarea{height:54px;min-height:54px}
  #sec-reply .subtitle{display:none}
  #sec-reply .chat{height:84px}
}

/* ================================================================
   v15 — pemutar YouTube disembunyikan; tombol musik mini di pojok kanan atas
   ================================================================ */
#yt-wrap:not(.vis){position:fixed;right:0;bottom:0;width:220px;height:124px;max-width:none;margin:0;padding:0;opacity:0;pointer-events:none;z-index:-1;overflow:hidden;background:none;border:0;box-shadow:none;border-radius:0}
#yt-wrap:not(.vis) .yt-box{height:100%;aspect-ratio:auto;border-radius:0}
.mini{position:fixed;top:max(14px,env(safe-area-inset-top));right:14px;z-index:59;width:46px;height:46px;border-radius:50%;padding:0;
  border:1px solid var(--gold-dim);background:rgba(255,255,255,.9);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);
  color:var(--a);display:grid;place-items:center;box-shadow:0 12px 24px -12px rgba(190,100,130,.65);
  transition:transform .2s var(--ease),background .3s}
.mini svg{width:20px;height:20px}
.mini:hover{transform:scale(1.07)}
.mini:active{transform:scale(.92)}
.mini.on{background:linear-gradient(135deg,var(--a),var(--dk));color:#fff;border-color:transparent}
.mini.on:before{content:"";position:absolute;inset:-5px;border-radius:50%;border:2px solid rgba(var(--a-rgb),.4);animation:miniPulse 1.8s ease-out infinite}
@keyframes miniPulse{from{transform:scale(.9);opacity:1}to{transform:scale(1.35);opacity:0}}
@media (min-width:900px){.mini{top:22px;right:26px;width:50px;height:50px}}

/* ================================================================
   v16 — HP: "Balas dengan Cinta" disusun ulang
   ================================================================ */
@media (max-width:699px){
  #sec-reply .split{display:flex;flex-wrap:wrap;gap:8px;align-items:stretch;justify-content:center;text-align:center}
  #sec-reply .copy,#sec-reply .stage{display:contents}
  #sec-reply .kicker{order:1;width:100%;justify-content:center;margin:0}
  #sec-reply h1{order:2;width:100%;margin:0;line-height:1.05}
  #sec-reply .subtitle{order:3;width:100%;margin:0 auto 2px}
  #sec-reply .chat{order:4;width:100%;height:clamp(92px,16vh,132px);margin:2px 0 0}
  #sec-reply .chips{order:5;width:100%;justify-content:center;margin:2px 0 0}
  #sec-reply .copy textarea{order:6;width:100%;margin:0}
  #sec-reply .chk{order:7;width:100%;margin:0}
  #sec-reply #reply-msg{order:8;width:100%;min-height:14px;margin:0}
  #sec-reply #wa,#sec-reply #copy{order:9;width:calc(50% - 4px);max-width:none;margin:2px 0 0;padding:13px 8px;min-height:48px;font-size:13px}
  #sec-reply #copy{order:10}
  #sec-reply #wa.hide + #copy{width:100%}
}
@media (max-width:699px) and (max-height:700px){
  #sec-reply .split{gap:6px}
  #sec-reply .chat{height:80px}
  #sec-reply .chip{padding:6px 10px;font-size:12px}
  #sec-reply #wa,#sec-reply #copy{padding:11px 8px;min-height:44px}
}

/* ================================================================
   v17 — Loading & PIN: latar disamakan dengan halaman lain
   ================================================================ */
.gate{background:transparent;backdrop-filter:none;-webkit-backdrop-filter:none}
#story{transition:opacity .8s ease}
body.locked #story{opacity:0;pointer-events:none}
#gate-load h1,#gate-pin h1{color:var(--ink)}
.pin-box.glass-panel{background:var(--glass);box-shadow:0 30px 70px -36px rgba(190,100,130,.5),inset 0 1px 0 #fff,0 0 0 1px var(--line)}

/* ================================================================
   v18 — kunci navigasi: tidak bisa lanjut sebelum tugas di halaman selesai
   ================================================================ */
.pg-btn.main.locked{filter:grayscale(.55);opacity:.62}
.gate-hint{position:fixed;left:50%;bottom:calc(92px + env(safe-area-inset-bottom));z-index:85;max-width:min(88vw,380px);padding:11px 18px;border-radius:99px;text-align:center;
  background:rgba(255,255,255,.96);color:var(--ink);font:600 13.5px/1.35 var(--sans);border:1px solid var(--gold-dim);
  box-shadow:0 16px 34px -14px rgba(190,100,130,.7);opacity:0;transform:translate(-50%,10px);pointer-events:none;transition:opacity .3s var(--ease),transform .4s var(--ease)}
.gate-hint.show{opacity:1;transform:translate(-50%,0)}
@media (min-width:900px){.gate-hint{bottom:84px}}

/* v19 — tombol lanjut tampak terkunci; titik halaman setelah tugas yang belum selesai diredupkan */
.pg-btn.main.locked{background:rgba(255,255,255,.92);color:var(--gold);border-color:var(--gold-dim);filter:none;opacity:.92}
.pg-btn.main.locked:hover{transform:none}
.pg-dots button.lk{opacity:.35;cursor:not-allowed}

/* v20 — ringan: balon tanpa bayangan berat (tali tetap ada) agar audio tidak tersendat */
.bln{will-change:translate;box-shadow:none}

/* v28 — kue interaktif: lilin awalnya mati, ketuk untuk menyalakan; hiasan kue */
.flame.off{opacity:0;transform:scale(.1) translateY(8px);animation:none}
.candle:before{content:"";position:absolute;inset:-28px -7px -4px}
.cake-stage:not(.lit):not(.blown) .candle-glow,.cake-stage.blown .candle-glow{animation:none;opacity:0}
.cake-stage:not(.lit):not(.blown) .candle:has(.flame.off){animation:tapHint 1.3s ease-in-out infinite}
.cake-stage:not(.lit):not(.blown) .candle:nth-child(2):has(.flame.off){animation-delay:.25s}
.cake-stage:not(.lit):not(.blown) .candle:nth-child(3):has(.flame.off){animation-delay:.5s}
@keyframes tapHint{50%{transform:translateY(-4px)}}
.decor{display:flex;gap:8px;justify-content:center;margin:2px auto 6px}
.decor .chip{padding:5px 13px;font-size:17px;line-height:1.3}
.topn{position:absolute;top:-14px;margin-left:-9px;z-index:6;font-size:18px;line-height:1;pointer-events:none;
  filter:drop-shadow(0 2px 2px rgba(90,20,50,.35));animation:topPop .5s cubic-bezier(.34,1.56,.64,1) both}
@keyframes topPop{from{transform:translateY(-24px) scale(.3);opacity:0}to{transform:rotate(var(--r,0deg));opacity:1}}

/* ===== PERF v29: optimasi anti-lag ===== */
#galaxy .nebula{filter:none;translate:none;transition:none;opacity:.85}   /* blur raksasa dihapus, gradien sudah lembut */
.turn-halo{filter:none}
.glass-panel,.pg-btn,.pg-dots,.mini,.pol .idx{backdrop-filter:none!important;-webkit-backdrop-filter:none!important}
.glass-panel{background:linear-gradient(160deg,rgba(255,255,255,.94),rgba(255,238,243,.9))}
.pg-btn{background:rgba(255,255,255,.96)}.pg-dots{background:rgba(255,255,255,.92)}.mini{background:rgba(255,255,255,.96)}
.bln{will-change:auto}
/* halaman yang tidak aktif: semua animasi berhenti */
main#story>.band:not(.active) *,main#story>.band:not(.active) *::before,main#story>.band:not(.active) *::after{animation-play-state:paused!important}
/* perangkat lemah (terdeteksi otomatis oleh fpsCheck) */
body.perf #stars-canvas,body.perf #galaxy .nebula,body.perf .sprk,body.perf .twk,body.perf .bln.amb{display:none}
</style>
</head>
<body class="locked">

<div id="galaxy" aria-hidden="true">
  <div class="nebula n1"></div>
  <div class="nebula n2"></div>
  <div class="nebula n3"></div>
</div>
<canvas id="stars-canvas" aria-hidden="true"></canvas>
<canvas id="fx" aria-hidden="true"></canvas>
<div id="balloons" aria-hidden="true"></div>
<div id="balloons-front" aria-hidden="true"></div>

<div class="topbar" id="topbar" aria-hidden="true"><i id="topfill"></i></div>

<!-- GERBANG 1: LOADING -->
<div class="gate" id="gate-load">
  <div class="load-box">
    <div class="orb-wrap" aria-hidden="true">
      <div class="orb-ring"></div>
      <div class="orb-ring r2"></div>
      <svg class="orb-heart" viewBox="0 0 24 24">
        <defs>
          <clipPath id="hc"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></clipPath>
          <linearGradient id="hg" x1="0" y1="0" x2="0" y2="1"><stop offset="0" style="stop-color:var(--gold)"/><stop offset="1" style="stop-color:var(--a)"/></linearGradient>
        </defs>
        <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" fill="rgba(255,255,255,0.08)"/>
        <rect id="lfill" x="0" y="24" width="24" height="24" fill="url(#hg)" clip-path="url(#hc)"/>
        <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" fill="none" stroke="var(--gold)" stroke-width=".6"/>
      </svg>
    </div>
    <h1 id="t-load" tabindex="-1"></h1>
    <div class="pct" id="pct" role="status">0%</div>
    <div class="lbar"><i id="lbar"></i></div>
    <p id="load-msg" aria-live="polite">Merangkai kelopak mawar...</p>
    <button class="btn hide" id="open-gift" type="button" style="margin-top:18px">
      <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
      <span>Buka Kejutan</span>
    </button>
  </div>
</div>

<!-- GERBANG 2: PIN RAHASIA -->
<div class="gate hide" id="gate-pin">
  <div class="glass-panel pin-box" id="pin-card">
    <div class="lock-ico" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="3"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
    </div>
    <h1 tabindex="-1">Kotak Rahasia</h1>
    <p class="subtitle" style="margin-bottom:8px">Masukkan PIN rahasia untuk membuka kejutan ini.</p>
    <div class="dots" id="pdots" role="img" aria-label="Kolom PIN"></div>
    <div class="msg" id="pin-msg" role="status"></div>
    <div class="pad" id="pad"></div>
    <div class="hintline hide" id="pin-hint"></div>
    <a class="quiet hide" id="pin-wa" href="#" target="_blank" rel="noopener">Minta petunjuk lewat WhatsApp</a>
  </div>
</div>

<main id="story">

  <!-- MUSIK (YouTube): halaman pertama setelah PIN -->
  <section class="band" id="sec-music">
    <div class="np" id="deck">
      <div class="np-grid">
        <div class="turn-col">
          <div class="turn" aria-hidden="true">
            <div class="turn-halo"></div>
            <div class="turn-plinth"></div>
            <div class="vinyl">
              <div class="vlab"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg></div>
            </div>
            <div class="tonearm"></div>
          </div>
          <div class="eq" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></div>
        </div>
        <div class="np-body">
          <div class="np-head">
            <div class="kicker">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/></svg>
              <span>Melodi Hati</span>
            </div>
            <h1>Diputar Lagunya yaa Cantik!!!</h1>
          </div>
          <button class="btn play-btn hide" id="music-play" type="button" aria-label="Putar atau jeda lagu"></button>
          <div class="np-prog hide" id="np-progw" aria-hidden="true"><i id="np-prog"></i></div>
          <div class="msg" id="music-note" role="status"></div>
          <div class="dedic hide" id="dedic">
            <small>Pesan dari <span class="sn"></span></small>
            <p id="song-note"></p>
          </div>
          <div class="yt-wrap hide" id="yt-wrap"><div class="yt-box"><div id="yt-embed"></div></div></div>
        </div>
      </div>
    </div>
  </section>

  <!-- PEMBUKA -->
  <section class="band hero-sec" id="sec-hero">
    <div class="ghost-age" id="ghost" aria-hidden="true"></div>
    <div class="kicker plain">
      <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l2.4 7.2L22 12l-7.6 2.8L12 22l-2.4-7.2L2 12l7.6-2.8L12 2z"/></svg>
      <span>Untuk yang tersayang</span>
      <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l2.4 7.2L22 12l-7.6 2.8L12 22l-2.4-7.2L2 12l7.6-2.8L12 2z"/></svg>
    </div>
    <h1 tabindex="-1">Selamat Ulang Tahun, <span class="nk"></span></h1>
    <p class="subtitle" id="h-sub">Ada kejutan kecil yang dirangkai pelan-pelan oleh <b class="sn" style="color:var(--gold)"></b>, dengan seluruh rasa sayang, khusus untukmu.</p>
    <div class="scroll-cue" aria-hidden="true">
      <span>Ketuk untuk lanjut</span>
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12l7 7 7-7"/></svg>
    </div>
  </section>

  <!-- SURAT -->
  <section class="band" id="sec-letter">
    <div class="split">
      <div class="copy">
        <div class="kicker">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="4" width="20" height="16" rx="3"/></svg>
          <span>Tulisan Tangan</span>
        </div>
        <h1>Sepucuk Surat Untukmu</h1>
      </div>
      <div class="stage">
        <div id="env-wrap" class="env-wrap">
          <p class="subtitle" style="margin-bottom:8px">Ketuk segel emas pada amplop untuk membuka isi suratnya.</p>
          <div class="env" id="env" role="button" tabindex="0" aria-label="Buka amplop surat">
            <div class="flap"></div>
            <div class="paper">
              <svg width="42" height="42" viewBox="0 0 24 24" fill="currentColor"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
            </div>
            <div class="pocket"></div>
            <div class="seal" id="seal"></div>
          </div>
        </div>
        <div id="paper-wrap" class="hide">
          <div class="sheet"><div class="letter" id="letter" tabindex="0" title="Ketuk untuk menampilkan seluruh teks sekaligus"></div></div>
          <button class="quiet" id="skip-type" type="button">Tampilkan semua teks</button>
        </div>
      </div>
    </div>
  </section>

  <!-- GALERI -->
  <section class="band" id="sec-photos">
    <div class="split rev">
      <div class="copy">
        <div class="kicker">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="3"/></svg>
          <span>Potret Rasa</span>
        </div>
        <h1>Kenangan Kita</h1>
        <p class="subtitle">Setiap foto menyimpan satu cerita kecil. Geser pelan-pelan, dan kenang bersamaku.</p>
      </div>
      <div class="stage">
        <div class="segs" id="pseg" aria-hidden="true"></div>
        <div class="slide" id="slide" aria-live="polite"></div>
        <div class="nav">
          <button type="button" id="p-prev" aria-label="Foto sebelumnya">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
          </button>
          <span id="p-count"></span>
          <button type="button" id="p-next" aria-label="Foto berikutnya">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
          </button>
        </div>
      </div>
    </div>
  </section>

  <!-- TIUP LILIN -->
  <section class="band" id="sec-candle">
    <div class="kicker">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 2c1.5 2.5 3 4 3 6a3 3 0 1 1-6 0c0-2 1.5-3.5 3-6z"/></svg>
      <span>Sebuah Harapan</span>
    </div>
    <h1>Tiup Lilinnya</h1>
    <p class="subtitle" id="candle-p">Hias kuenya sesukamu, lalu ketuk setiap lilin untuk menyalakannya.</p>
    <div class="spot">
      <div class="cake-stage" id="cake-stage">
        <div class="candle-glow" aria-hidden="true"></div>
        <i class="sprk" style="left:12%;top:26%;--s:15px;animation-delay:-.4s" aria-hidden="true">✦</i>
        <i class="sprk" style="left:86%;top:20%;--s:12px;animation-delay:-1.3s" aria-hidden="true">✧</i>
        <i class="sprk" style="left:6%;top:62%;--s:11px;animation-delay:-2s" aria-hidden="true">✧</i>
        <i class="sprk" style="left:92%;top:58%;--s:16px;animation-delay:-.9s" aria-hidden="true">✦</i>
        <div class="cake" id="cake" role="button" tabindex="0" aria-label="Kue ulang tahun. Ketuk lilin untuk menyalakannya, lalu ketuk kue untuk meniup semua lilin">
          <div class="candles" id="candles"></div>
          <div class="tier t2"><i class="berry bl"></i><i class="berry bm"></i><i class="berry br"></i></div>
          <div class="tier t1"><i class="bloom b1"></i><i class="bloom b2 pk"></i><i class="bloom b3"></i></div>
          <div class="plate2"></div>
        </div>
      </div>
      <div class="decor" id="decor" role="group" aria-label="Hias kue">
        <button type="button" class="chip" data-t="🍓" aria-label="Tambah stroberi">🍓</button>
        <button type="button" class="chip" data-t="🌸" aria-label="Tambah bunga">🌸</button>
        <button type="button" class="chip" data-t="⭐" aria-label="Tambah bintang">⭐</button>
        <button type="button" class="chip" data-t="💖" aria-label="Tambah hati">💖</button>
        <button type="button" class="chip" id="decor-clear" aria-label="Hapus semua hiasan">↺</button>
      </div>
      <div class="lvl hide" id="lvlw"><i id="lvl"></i></div>
      <div class="msg" id="mic-msg" role="status"></div>
      <button class="btn hide" id="mic-on" type="button">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" y1="19" x2="12" y2="22"/></svg>
        <span>Tiup Pakai Mikrofon</span>
      </button>
    </div>
  </section>

  <!-- MAKE A WISH -->
  <section class="band" id="sec-wish">
    <div class="glass-panel">
      <div class="kicker">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
        <span>Doa dari Hati</span>
      </div>
      <h1>Make a Wish</h1>
      <p class="subtitle">Bisikkan satu harapan terindahmu untuk tahun ini. Aku ikut mengaminkannya.</p>
      <div class="wishcard">
        <small>Doa tulus dari <span class="sn"></span></small>
        <span id="wish-text"></span>
      </div>
      <textarea id="my-wish" maxlength="200" aria-label="Permohonanmu" placeholder="Tuliskan permohonan rahasiamu di sini..."></textarea>
      <button class="btn" id="send-star" type="button" disabled>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
        <span>Terbangkan ke Bintang</span>
      </button>
      <div class="msg" id="wish-msg" role="status"></div>
    </div>
  </section>

  <!-- PENUTUP -->
  <section class="band hero-sec" id="sec-end">
    <div class="kicker plain">
      <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l2.4 7.2L22 12l-7.6 2.8L12 22l-2.4-7.2L2 12l7.6-2.8L12 2z"/></svg>
      <span>Sampai jumpa lagi</span>
      <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l2.4 7.2L22 12l-7.6 2.8L12 22l-2.4-7.2L2 12l7.6-2.8L12 2z"/></svg>
    </div>
    <h1>Bahagia Selalu, <span class="nk"></span></h1>
    <p class="subtitle" id="final" style="white-space:pre-line"></p>
    <div class="credits">Dirangkai dengan cinta oleh<b class="sn"></b></div>
  </section>


  <!-- BALAS PESAN -->
  <section class="band" id="sec-reply">
    <div class="split">
      <div class="copy">
        <div class="kicker">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/></svg>
          <span>Balas dengan Cinta</span>
        </div>
        <h1>Kabari <span class="sn nk"></span> Yuk</h1>
        <p class="subtitle">Pilih ungkapan perasaanmu (boleh lebih dari satu), lalu kirim langsung lewat WhatsApp.</p>
        <div class="chips" id="chips"></div>
        <textarea id="reply" maxlength="300" aria-label="Pesan tambahan" placeholder="Tambahkan catatan pribadi (opsional)..."></textarea>
        <label class="chk hide" id="wish-chk"><input type="checkbox" id="inc-wish"> Sertakan permohonanku di pesan</label>
      </div>
      <div class="stage">
        <div class="chat" aria-label="Pratinjau pesan"><div class="bub" id="prev"></div></div>
        <div class="msg" id="reply-msg" role="status"></div>
        <a class="btn" id="wa" href="#" target="_blank" rel="noopener">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
          <span>Kirim Lewat WhatsApp</span>
        </a>
        <button class="btn soft" id="copy" type="button">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
          <span>Salin Teks Pesan</span>
        </button>
      </div>
    </div>
  </section>

</main>

<!-- NAVIGASI HALAMAN: hanya panah -->
<nav class="pager hide" id="pager" aria-label="Navigasi halaman">
  <button type="button" class="pg-btn" id="pg-prev" aria-label="Halaman sebelumnya">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
  </button>
  <div class="pg-dots" id="pg-dots"></div>
  <button type="button" class="pg-btn main" id="pg-next" aria-label="Halaman berikutnya">
    <svg id="ic-next" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
    <svg id="ic-restart" class="hide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
    <svg id="ic-lock" class="hide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="3"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
  </button>
</nav>

<div class="gate-hint" id="gate-hint" role="status" aria-live="polite"></div>

<!-- TOMBOL MUSIK MINI (pojok): jeda / lanjut -->
<button type="button" class="mini hide" id="mini-music" aria-label="Lanjutkan musik">
  <svg viewBox="0 0 24 24" fill="currentColor"><polygon points="7 4 20 12 7 20 7 4"/></svg>
</button>

<!-- UCAPAN SAAT SEMUA LILIN PADAM -->
<div id="party" class="hide" role="status" aria-live="polite">
  <button class="party-x" id="party-close" type="button" aria-label="Tutup">×</button>
  <div class="pt-top">
    <div class="pt-flags" aria-hidden="true">
      <i style="--c:#ff6b9d;--d:0s"></i><i style="--c:#ffc233;--d:-.4s"></i><i style="--c:#4cc9f0;--d:-.8s"></i><i style="--c:#fff;--d:-1.2s"></i><i style="--c:#a78bfa;--d:-.2s"></i><i style="--c:#5ee0a0;--d:-.6s"></i><i style="--c:#ff8a5c;--d:-1s"></i><i style="--c:#ffc233;--d:-1.4s"></i><i style="--c:#fff;--d:-.3s"></i><i style="--c:#4cc9f0;--d:-.9s"></i><i style="--c:#ff6b9d;--d:-.5s"></i>
    </div>
    <p class="party-kick">Hip hip hore! 🎉</p>
  </div>
  <div class="pt-badge" id="party-badge" aria-hidden="true">🎂</div>
  <h2 class="party-title">Selamat Ulang Tahun<span class="nk"></span></h2>
  <div class="pt-orn" aria-hidden="true">✦ ♡ ✦</div>
  <p class="party-sub" id="party-sub"></p>
  <p class="party-from" id="party-from">Dari <span class="sn"></span></p>
  <button class="btn" id="party-next" type="button"><span>Lanjut</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg></button>
</div>

<script>
const cfg = {{ \Illuminate\Support\Js::from($js) }};
const $ = id => document.getElementById(id);
const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
const buzz = ms => { try { navigator.vibrate && navigator.vibrate(ms); } catch (e) {} };
const rnd = (a, b) => a + Math.random() * (b - a);
let musicCtl = null; // diisi saat pemutar YouTube siap
function refreshMini() { $('mini-music').classList.toggle('hide', !(musicCtl && musicCtl.ready && !document.body.classList.contains('locked'))); }
const done = {}; // status tugas per halaman (musik, surat, foto, lilin, doa)
let LOW = false; // diset otomatis oleh fpsCheck bila FPS rendah
const small = () => LOW || innerWidth < 700; // layar HP / perangkat lemah: efek dibuat lebih sedikit
document.querySelectorAll('.sn').forEach(e => e.textContent = cfg.sender);
document.querySelectorAll('.nk').forEach(e => e.textContent = cfg.nick);
$('ghost').textContent = cfg.age || '✦';

// Sembunyikan section opsional bila datanya kosong
if (!cfg.letter) $('sec-letter').classList.add('hide');
const YTRE = /(?:youtu\.be\/|youtube(?:-nocookie)?\.com\/(?:watch\?(?:[^#]*&)?v=|embed\/|shorts\/|live\/|v\/))([A-Za-z0-9_-]{11})/;
if (!YTRE.test(cfg.song || '')) $('sec-music').classList.add('hide');

// ===== KELOPAK, HATI & BOKEH (CANVAS) =====
const scv = $('stars-canvas'), scx = scv.getContext('2d');
let stars = [], sW = 0, sH = 0;
function initStars() {
  const d = small() ? 1 : Math.min(devicePixelRatio || 1, 1.5);
  sW = innerWidth; sH = innerHeight;
  scv.width = sW * d; scv.height = sH * d;
  scx.setTransform(d, 0, 0, d, 0, 0);
  const count = Math.min(small() ? 14 : 28, Math.floor((sW * sH) / 30000));
  const tints = ['#f7b6c8', '#f9cdd6', '#ffd9c7', '#e5c8f2', cfg.colors[0]];
  stars = Array.from({length: count}, () => {
    const q = Math.random(), kind = q < .5 ? 'p' : (q < .72 ? 'h' : 'b');
    return {
      kind, x: rnd(0, sW), y: rnd(0, sH), r: kind === 'b' ? rnd(10, 26) : rnd(6, 13),
      a: kind === 'b' ? rnd(.1, .22) : rnd(.35, .7), vy: rnd(.12, .42), sw: rnd(.2, .8),
      ph: rnd(0, 6.28), rot: rnd(0, 6.28), vr: rnd(-.012, .012), tint: tints[Math.floor(rnd(0, tints.length))]
    };
  });
}
addEventListener('resize', initStars); initStars();
let lastStar = 0;
(function drawStars(t) {
  if (document.hidden || LOW || t - lastStar < 45) { requestAnimationFrame(drawStars); return; }
  lastStar = t;
  scx.clearRect(0, 0, sW, sH);
  for (const s of stars) {
    if (!reduce) {
      s.y += s.vy; s.x += Math.sin(t * .0006 + s.ph) * s.sw; s.rot += s.vr;
      if (s.y > sH + 30) { s.y = -30; s.x = rnd(0, sW); }
    }
    scx.save(); scx.translate(s.x, s.y); scx.rotate(s.rot);
    scx.globalAlpha = s.a; scx.fillStyle = s.tint;
    if (s.kind === 'h') heart(scx, s.r * .8);
    else {
      scx.beginPath();
      if (s.kind === 'p') scx.ellipse(0, 0, s.r * .5, s.r, 0, 0, Math.PI * 2);
      else scx.arc(0, 0, s.r, 0, Math.PI * 2);
      scx.fill();
    }
    scx.restore();
  }
  requestAnimationFrame(drawStars);
})(0);

// ===== EFEK PARTIKEL (HATI, BINTANG, KONFETI) =====
const cv = $('fx'), cx = cv.getContext('2d');
let P = [], raf = 0, W = 0, H = 0, partyT = 0, partyShowT = 0, partyTw = 0;
function sizeFx() { const d = Math.min(devicePixelRatio || 1, small() ? 1 : 1.5); W = innerWidth; H = innerHeight; cv.width = W * d; cv.height = H * d; cx.setTransform(d, 0, 0, d, 0, 0); }
addEventListener('resize', sizeFx); sizeFx();
const COL = cfg.colors;
const SOFT = [cfg.colors[0], cfg.colors[1], '#e8c882', '#f7b6c8', '#e5c8f2']; // palet lembut
const PAL = SOFT.concat(['#ffc233', '#4cc9f0', '#a78bfa', '#ff8a5c', '#5ee0a0']); // palet meriah untuk perayaan
function heart(c, s) {
  c.beginPath(); c.moveTo(0, -.35 * s);
  c.bezierCurveTo(0, -.8 * s, -.9 * s, -.8 * s, -.9 * s, -.2 * s);
  c.bezierCurveTo(-.9 * s, .3 * s, -.2 * s, .6 * s, 0, .9 * s);
  c.bezierCurveTo(.2 * s, .6 * s, .9 * s, .3 * s, .9 * s, -.2 * s);
  c.bezierCurveTo(.9 * s, -.8 * s, 0, -.8 * s, 0, -.35 * s);
  c.fill();
}
function burst(n, x, y, kinds = ['h', 'c'], pal = COL) {
  if (reduce) n = Math.min(n, 8);
  for (let i = 0; i < n; i++) {
    P.push({k: kinds[i % kinds.length], x, y, vx: rnd(-4.5, 4.5), vy: rnd(-10, -3), g: .24, s: rnd(6, 12), rot: rnd(0, 6), vr: rnd(-.2, .2), a: 1, life: rnd(55, 95), c: pal[Math.floor(rnd(0, pal.length))]});
  }
  if (!raf) raf = requestAnimationFrame(fxLoop);
}
function fxLoop() {
  cx.clearRect(0, 0, W, H);
  const CAP = small() ? 110 : 200;
  if (P.length > CAP) P.splice(0, P.length - CAP);
  P = P.filter(p => p.y < H + 40 && p.life > 0 && p.a > .03);
  for (const p of P) {
    p.x += p.vx; p.y += p.vy; p.vy += p.g; p.rot += p.vr; p.life--;
    if (p.f) { p.vx *= p.f; p.vy *= p.f; }
    if (p.life < 28) p.a *= .92;
    cx.save(); cx.translate(p.x, p.y); cx.rotate(p.rot); cx.globalAlpha = p.a; cx.fillStyle = p.c;
    if (p.k === 'h') heart(cx, p.s);
    else if (p.k === 's') star(cx, p.s);
    else if (p.k === 'o') { cx.beginPath(); cx.arc(0, 0, p.s * .28, 0, 6.283); cx.fill(); }
    else if (p.k === 'r') cx.fillRect(-p.s * .14, -p.s * .95, p.s * .28, p.s * 1.9);
    else cx.fillRect(-p.s / 3, -p.s / 5, p.s * .66, p.s * .4);
    cx.restore();
  }
  raf = P.length ? requestAnimationFrame(fxLoop) : 0;
}

const FEST = ['#ff6b9d', '#ffc233', '#4cc9f0', '#a78bfa', '#5ee0a0', '#ff8a5c', '#ffffff'];
const BC = ['#ff6b9d', '#ffc233', '#4cc9f0', '#a78bfa', '#5ee0a0', '#ff8a5c', '#f472b6'];
function star(c, s) {
  c.beginPath();
  for (let i = 0; i < 10; i++) { const a = i * Math.PI / 5 - Math.PI / 2, r = i % 2 ? s * .42 : s; c.lineTo(Math.cos(a) * r, Math.sin(a) * r); }
  c.closePath(); c.fill();
}
function firework(x, y, pal = SOFT) { // satu kembang api kecil
  const n = reduce ? 10 : (small() ? 14 : 22), col = pal[Math.floor(rnd(0, pal.length))];
  for (let i = 0; i < n; i++) {
    const a = i / n * 6.283 + rnd(-.1, .1), v = rnd(2.5, 6);
    P.push({k: i % 5 === 0 ? 's' : 'o', x, y, vx: Math.cos(a) * v, vy: Math.sin(a) * v, g: .09, f: .965, s: rnd(6, 10), rot: 0, vr: rnd(-.1, .1), a: 1, life: rnd(45, 70), c: i % 3 ? col : pal[Math.floor(rnd(0, pal.length))]});
  }
  if (!raf) raf = requestAnimationFrame(fxLoop);
}
function balloons(n, force, fast) { // balon naik pelan; di HP hanya bila dipaksa (perayaan), dengan ukuran lebih kecil
  const sm = small();
  if (sm && !force) return;
  n = Math.min(n, sm ? 4 : 7);
  if ($('balloons').childElementCount + $('balloons-front').childElementCount > (sm ? 6 : 12)) return;
  const boxBack = $('balloons'), boxFront = $('balloons-front');
  for (let i = 0; i < n; i++) {
    const box = !force || Math.random() > .35 ? boxBack : boxFront; // hanya balon perayaan yang sebagian di depan
    const b = document.createElement('i'); b.className = 'bln';
    const w = sm ? rnd(34, 50) : rnd(44, 66);
    b.style.cssText = `--c:${BC[Math.floor(rnd(0, BC.length))]};--w:${w.toFixed(0)}px;left:${rnd(4, 90).toFixed(1)}%;--d:${(fast ? rnd(5, 7.5) : rnd(8, 12)).toFixed(1)}s;animation-delay:${(i * (fast ? rnd(.08, .22) : rnd(.2, .5))).toFixed(2)}s`;
    b.addEventListener('animationend', e => { if (e.animationName === 'rise') b.remove(); });
    box.appendChild(b); setTimeout(() => b.remove(), 15000 + i * 500);
  }
}
// meriam konfeti dari sudut bawah layar (dir: 1 = ke kanan, -1 = ke kiri)
function cannon(n, x, y, dir) {
  if (reduce) n = Math.min(n, 8);
  const kinds = ['c', 'r', 's', 'c', 'o', 'r', 'h'];
  for (let i = 0; i < n; i++) {
    P.push({k: kinds[i % kinds.length], x, y, vx: dir * rnd(2, 8.5), vy: rnd(-17, -8), g: .28, f: .992, s: rnd(7, 12), rot: rnd(0, 6), vr: rnd(-.22, .22), a: 1, life: rnd(85, 135), c: PAL[Math.floor(rnd(0, PAL.length))]});
  }
  if (!raf) raf = requestAnimationFrame(fxLoop);
}
// hujan konfeti singkat dari atas layar
function rain(ms) {
  if (reduce || ms <= 0) return;
  const end = performance.now() + ms;
  const iv = setInterval(() => {
    if (performance.now() > end) { clearInterval(iv); return; }
    if (P.length > 150) return;
    const kinds = ['c', 'r', 'c', 'o', 'h', 's', 'r'];
    for (let i = 0; i < (small() ? 2 : 3); i++) {
      P.push({k: kinds[Math.floor(rnd(0, kinds.length))], x: rnd(0, W), y: -12, vx: rnd(-1, 1), vy: rnd(1.5, 3.5), g: .03, s: rnd(6, 10), rot: rnd(0, 6), vr: rnd(-.15, .15), a: 1, life: rnd(150, 220), c: PAL[Math.floor(rnd(0, PAL.length))]});
    }
    if (!raf) raf = requestAnimationFrame(fxLoop);
  }, 200);
}

// ===== NAVIGASI HALAMAN (KETUK / GESER / TOMBOL PANAH / KEYBOARD) =====
const pages = () => [...document.querySelectorAll('#story > .band:not(.hide)')];
document.querySelectorAll('#story > .band').forEach(bd => {
  const w = document.createElement('div'); w.className = 'pg-in';
  while (bd.firstChild) w.appendChild(bd.firstChild);
  bd.appendChild(w);
});
let pgi = -1;
pages().forEach((_, k) => {
  const d = document.createElement('button'); d.type = 'button'; d.setAttribute('aria-label', 'Halaman ' + (k + 1));
  d.onclick = () => goTo(k);
  $('pg-dots').appendChild(d);
});
const GATES = {
  'sec-music': ['music', 'Putar lagunya dulu ya 🎵'],
  'sec-letter': ['letter', 'Buka dan baca suratnya sampai selesai dulu ya ✉️'],
  'sec-photos': ['photos', 'Lihat semua fotonya dulu ya 📸'],
  'sec-candle': ['candle', 'Nyalakan dan tiup lilinnya dulu ya 🎂'],
  'sec-wish': ['wish', 'Tulis dan kirim permohonanmu dulu ya ✨']
};
// cari halaman pertama (dari indeks from sampai sebelum to) yang tugasnya belum selesai
function blocker(from, to) {
  const ps = pages();
  for (let k = Math.max(0, from); k < to && k < ps.length; k++) {
    const g = GATES[ps[k].id];
    if (g && !done[g[0]]) return {k, key: g[0], msg: g[1]};
  }
  return null;
}
let hintT = 0, arriveT = 0;
function showHint(msg, soft) { // soft = petunjuk halus (tanpa getar & goyang), dipakai saat baru tiba di halaman
  const el = $('gate-hint'); el.textContent = msg; el.classList.add('show');
  clearTimeout(hintT); hintT = setTimeout(() => el.classList.remove('show'), 2600);
  if (soft) return;
  buzz([20, 30, 20]);
  const b = $('pg-next'); b.classList.remove('shake'); void b.offsetWidth; b.classList.add('shake');
  setTimeout(() => b.classList.remove('shake'), 450);
}
// satu-satunya tempat status tombol lanjut + titik halaman diatur
function refreshNext() {
  const ps = pages(); if (!ps.length || pgi < 0) return;
  const last = pgi === ps.length - 1;
  const lock = !last && !!blocker(pgi, pgi + 1);
  const b = $('pg-next');
  b.classList.toggle('locked', lock);
  if (lock) b.classList.remove('nudge');
  b.setAttribute('aria-disabled', lock ? 'true' : 'false');
  b.setAttribute('aria-label', lock ? 'Selesaikan halaman ini dulu' : last ? 'Kembali ke halaman pertama' : 'Halaman berikutnya');
  $('ic-lock').classList.toggle('hide', !lock);
  $('ic-next').classList.toggle('hide', lock || last);
  $('ic-restart').classList.toggle('hide', !last);
  const bl = blocker(0, ps.length); // halaman pertama yang tugasnya belum selesai
  [...$('pg-dots').children].forEach((d, k) => {
    const lk = !!bl && k > bl.k;
    d.classList.toggle('lk', lk); d.setAttribute('aria-disabled', lk ? 'true' : 'false');
  });
}
function markDone(key) {
  if (done[key]) return;
  done[key] = true; refreshNext();
  const ps = pages(), g = ps[pgi] && GATES[ps[pgi].id];
  if (g && g[0] === key) { $('gate-hint').classList.remove('show'); $('pg-next').classList.add('nudge'); }
}
function goTo(n, quiet) {
  const ps = pages(); if (!ps.length) return;
  n = Math.max(0, Math.min(ps.length - 1, n));
  if (n === pgi) return;
  if (pgi >= 0 && n > pgi) {
    const bl = blocker(pgi, n);
    if (bl) {
      if (bl.k === pgi) { showHint(bl.msg); return; }
      n = bl.k; // lompat jauh: berhenti di halaman pertama yang belum selesai
    }
  }
  clearTimeout(arriveT); clearTimeout(hintT); $('gate-hint').classList.remove('show');
  clearTimeout(partyShowT);
  if ($('party').classList.contains('show')) closeParty(false);
  if (pgi >= 0 && ps[pgi].id === 'sec-candle') {
    try { if (mic) { stopMic(); $('mic-on').classList.remove('hide'); $('lvlw').classList.add('hide'); $('mic-msg').textContent = ''; } } catch (e) {}
  }
  ps.forEach((p, k) => {
    p.classList.toggle('active', k === n); p.classList.toggle('before', k < n); p.classList.toggle('after', k > n);
    p.setAttribute('aria-hidden', k === n ? 'false' : 'true');
  });
  ps[n].scrollTop = 0; pgi = n; fitPage(ps[n]);
  [...$('pg-dots').children].forEach((d, k) => d.classList.toggle('on', k === n));
  $('topfill').style.width = ((n + 1) / ps.length * 100) + '%';
  $('pg-prev').disabled = n === 0;
  $('pg-next').classList.remove('nudge');
  refreshNext();
  // tiba di halaman bertugas yang belum selesai: setelah sebentar, ingatkan apa yang perlu dilakukan
  const gg = GATES[ps[n].id];
  if (!quiet && gg && !done[gg[0]]) {
    const el = ps[n];
    arriveT = setTimeout(() => { if (!done[gg[0]] && pages()[pgi] === el) showHint(gg[1], true); }, 2200);
  }
  if (!quiet) buzz(8);
  if (ps[n].id === 'sec-wish' && !ps[n].dataset.celebrated) {
    ps[n].dataset.celebrated = '1';
    burst(small() ? 14 : 24, W / 2, H * .72, ['s', 'h'], SOFT);
    if (!small()) balloons(3);
  }
  if (ps[n].id === 'sec-end' && !ps[n].dataset.celebrated) {
    ps[n].dataset.celebrated = '1';
    burst(small() ? 16 : 28, W / 2, H * .55, ['h', 's'], SOFT);
  }
}
$('pg-prev').onclick = () => goTo(pgi - 1);
$('pg-next').onclick = () => { const last = pages().length - 1; goTo(pgi >= last ? 0 : pgi + 1); };
$('sec-hero').addEventListener('click', e => {
  if (!document.body.classList.contains('locked') && !e.target.closest('a,button')) goTo(pgi + 1);
});
let sx0 = null, sy0 = null, sblock = false;
$('story').addEventListener('pointerdown', e => {
  sblock = !!e.target.closest('.slide,textarea,input,.pad,.cake,.env,.letter,.yt-wrap');
  sx0 = e.clientX; sy0 = e.clientY;
});
$('story').addEventListener('pointercancel', () => { sx0 = null; });
$('story').addEventListener('pointerup', e => {
  if (sx0 === null) return;
  const dx = e.clientX - sx0, dy = e.clientY - sy0; sx0 = null;
  if (sblock || document.body.classList.contains('locked')) return;
  if (Math.abs(dx) > 70 && Math.abs(dx) > Math.abs(dy) * 1.6) goTo(pgi + (dx < 0 ? 1 : -1));
});
addEventListener('keydown', e => {
  if (document.body.classList.contains('locked')) return;
  if (e.key === 'Escape' && $('party').classList.contains('show')) { closeParty(false); return; }
  if (e.target.closest && e.target.closest('textarea,input')) return;
  if (e.key === 'ArrowRight' || e.key === 'PageDown') goTo(pgi + 1);
  else if (e.key === 'ArrowLeft' || e.key === 'PageUp') goTo(pgi - 1);
});
// ===== KUNCI HALAMAN: isi otomatis diperkecil bila lebih tinggi dari layar =====
function fitPage(p) {
  const w = p.querySelector('.pg-in'); if (!w) return;
  const cs = getComputedStyle(p);
  const avail = p.clientHeight - parseFloat(cs.paddingTop) - parseFloat(cs.paddingBottom);
  const h = w.offsetHeight;
  if (!h || avail <= 0) return;
  const sc = Math.max(.45, Math.min(1, avail / h));
  const dy = h > avail ? (avail - h) / 2 : 0;
  w.style.transform = sc < 1 ? `translateY(${dy.toFixed(1)}px) scale(${sc.toFixed(3)})` : '';
}
const fitAll = () => pages().forEach(fitPage);
const fitRO = new ResizeObserver(es => es.forEach(e => fitPage(e.target.parentElement)));
document.querySelectorAll('#story .pg-in').forEach(w => fitRO.observe(w));
document.querySelectorAll('#story > .band').forEach(bd => bd.addEventListener('scroll', () => { bd.scrollTop = 0; bd.scrollLeft = 0; }));
addEventListener('resize', fitAll); addEventListener('orientationchange', () => setTimeout(fitAll, 250));
if (document.fonts) document.fonts.ready.then(fitAll);
goTo(0, true);

// ===== PERAYAAN SAAT LILIN PADAM: meriah tapi ringan =====
function festive() {
  const sm = small();
  [0, 700].forEach(t => setTimeout(() => { cannon(sm ? 16 : 26, W * .04, H * .92, 1); cannon(sm ? 16 : 26, W * .96, H * .92, -1); }, t));
  [[.22, .2], [.78, .26]].slice(0, sm ? 1 : 2).forEach(([a, b], i) => setTimeout(() => firework(W * a, H * b, PAL), 500 + i * 800));
  rain(sm ? 0 : 2500);
  balloons(sm ? 4 : 6, true, true);
}
// gelombang kedua saat kartu ucapan muncul
function festive2() {
  const sm = small();
  [0, 900, 3000, 6000].forEach(t => setTimeout(() => { const n = sm ? 12 : 20, y = H * .78; cannon(n, W * .01, y, 1); cannon(n, W * .99, y, -1); }, t));
  [1500, 4500].forEach(t => setTimeout(() => balloons(sm ? 3 : 5, true, true), t));
  rain(sm ? 0 : 4000);
  setTimeout(() => firework(rnd(W * .15, W * .85), rnd(H * .12, H * .4), PAL), 4500);
}
// suasana pesta setelah lilin padam: sedikit balon, berhenti sendiri setelah 30 detik
let ambB = 0, ambR = 0;
function startAmbient() {
  if (ambB || reduce || LOW || small()) return;
  ambB = setInterval(() => { if (!document.hidden && $('balloons').childElementCount < 4) balloons(1, true, false); }, 2200);
  setTimeout(() => clearInterval(ambB), 30000);
}
function partyMsg() {
  if (cfg.blow) return cfg.blow;
  return (cfg.age ? `Selamat menyambut usia ke-${cfg.age}.\n` : '') + 'Terima kasih sudah ada di hidupku.\nSemoga semua yang kamu harapkan tadi jadi nyata.';
}
function celebrate() {
  const ov = $('party');
  $('party-badge').textContent = cfg.age ? cfg.age : '🎂';
  festive(); startAmbient(); setTimeout(fpsCheck, 1500);
  // kartu ucapan baru muncul setelah balon-balon naik ke atas layar
  clearTimeout(partyShowT); clearTimeout(partyT);
  partyShowT = setTimeout(() => {
    const msg = partyMsg(), chars = Array.from(msg), sub = $('party-sub');
    ov.classList.remove('signed');
    sub.textContent = msg; ov.classList.remove('hide'); sub.style.minHeight = ''; sub.style.minHeight = sub.offsetHeight + 'px'; sub.textContent = '';
    void ov.offsetWidth; ov.classList.add('show');
    burst(small() ? 14 : 22, W / 2, H * .6, ['h', 's'], PAL);
    festive2();
    // ucapan diketik pelan, lalu muncul tanda tangan pengirim
    clearTimeout(partyTw);
    const finish = () => { sub.textContent = msg; ov.classList.add('signed'); };
    if (reduce) finish();
    else {
      let i = 0;
      (function step() {
        i++; sub.textContent = chars.slice(0, i).join('');
        if (i >= chars.length) { partyTw = setTimeout(() => ov.classList.add('signed'), 350); return; }
        partyTw = setTimeout(step, /[.!?]/.test(chars[i - 1]) ? 260 : 42);
      })();
    }
    partyT = setTimeout(() => closeParty(false), Math.max(16000, chars.length * 55 + 11000));
  }, 2800);
}
function closeParty(go) {
  clearTimeout(partyT); clearTimeout(partyShowT); clearTimeout(partyTw);
  const ov = $('party'); ov.classList.remove('show');
  setTimeout(() => { if (!ov.classList.contains('show')) ov.classList.add('hide'); }, 700);
  if (go) goTo(pgi + 1); else $('pg-next').classList.add('nudge');
}
$('party-next').onclick = () => closeParty(true);
$('party-close').onclick = () => closeParty(false);

function unlockStory() {
  document.body.classList.remove('locked');
  $('pager').classList.remove('hide'); refreshMini();
  burst(24, W / 2, H * .45, ['h', 's'], SOFT);
}

// ===== 1. GERBANG LOADING =====
$('t-load').textContent = `Untuk ${cfg.nick}`;
(function runLoad() {
  const t0 = performance.now(), MIN = reduce ? 400 : 2400;
  let ready = false, done = false;
  const imgs = cfg.gallery.slice(0, 2).map(u => new Promise(r => { const i = new Image(); i.onload = i.onerror = r; i.src = u; }));
  Promise.race([Promise.all([...imgs, document.fonts ? document.fonts.ready : 0]), new Promise(r => setTimeout(r, 3500))]).then(() => { ready = true; });
  const MSG = ['Merangkai kelopak mawar...', 'Menyiapkan kejutan untukmu...', 'Menyalakan lilin kecil...', 'Siap dibuka ✨'];
  (function tick(now) {
    let p = Math.min((now - t0) / MIN, 1); p = p * p * (3 - 2 * p);
    if (!ready) p = Math.min(p, .92);
    const pc = Math.round(p * 100);
    $('pct').textContent = pc + '%';
    $('lbar').style.width = pc + '%';
    $('lfill').setAttribute('y', 24 - 22.5 * p);
    $('load-msg').textContent = MSG[Math.min(3, Math.floor(p * 4))];
    if (p >= 1 && ready && !done) {
      done = true;
      setTimeout(() => {
        const leave = () => { $('gate-load').classList.add('out'); setTimeout(() => $('gate-load').classList.add('hide'), 850); };
        if (cfg.pin) {
          leave(); $('gate-pin').classList.remove('hide');
        } else {
          $('open-gift').classList.remove('hide');
          $('open-gift').onclick = () => { leave(); unlockStory(); };
          try { $('open-gift').focus({preventScroll: true}); } catch (e) {}
        }
      }, 280);
      return;
    }
    requestAnimationFrame(tick);
  })(performance.now());
})();

// ===== 2. GERBANG PIN RAHASIA =====
if (cfg.pin) {
  let entry = '', tries = 0, busy = false;
  for (let i = 0; i < cfg.pin.length; i++) $('pdots').appendChild(document.createElement('i'));
  ['1', '2', '3', '4', '5', '6', '7', '8', '9', '⌫', '0', '✓'].forEach(k => {
    const b = document.createElement('button'); b.type = 'button'; b.textContent = k;
    b.setAttribute('aria-label', k === '⌫' ? 'Hapus' : k === '✓' ? 'Cek PIN' : 'Angka ' + k);
    b.onclick = () => k === '⌫' ? del() : k === '✓' ? check() : press(k);
    $('pad').appendChild(b);
  });
  const paint = (cls) => {
    $('pdots').className = 'dots' + (cls ? ' ' + cls : '');
    [...$('pdots').children].forEach((d, i) => d.classList.toggle('on', i < entry.length));
  };
  function press(d) {
    if (busy || entry.length >= cfg.pin.length) return;
    entry += d; buzz(8); paint();
    if (entry.length === cfg.pin.length) setTimeout(check, 150);
  }
  function del() { if (busy) return; entry = entry.slice(0, -1); paint(); }
  function check() {
    if (busy || entry.length !== cfg.pin.length) return;
    busy = true;
    if (entry === cfg.pin) {
      paint('ok'); $('pin-msg').textContent = 'Kunci terbuka ✨'; buzz(30);
      setTimeout(() => {
        $('gate-pin').classList.add('out');
        setTimeout(() => $('gate-pin').classList.add('hide'), 850);
        unlockStory();
      }, 650);
      return;
    }
    tries++; paint('bad'); buzz([40, 40, 40]);
    const c = $('pin-card'); c.classList.remove('shake'); void c.offsetWidth; c.classList.add('shake');
    $('pin-msg').textContent = 'Kombinasi belum tepat, coba lagi';
    if (tries >= 2 && cfg.hint) { $('pin-hint').textContent = 'Petunjuk: ' + cfg.hint; $('pin-hint').classList.remove('hide'); }
    if (tries >= 4 && cfg.whatsapp) { $('pin-wa').href = `https://wa.me/${cfg.whatsapp}?text=${encodeURIComponent('Aku lupa PIN-nya, minta petunjuk dong 🥺')}`; $('pin-wa').classList.remove('hide'); }
    setTimeout(() => { entry = ''; busy = false; paint(); }, 550);
  }
  addEventListener('keydown', e => {
    if ($('gate-pin').classList.contains('hide')) return;
    if (/^\d$/.test(e.key)) press(e.key);
    else if (e.key === 'Backspace') del();
    else if (e.key === 'Enter') check();
  });
  paint();
}

// ===== 4. SURAT CINTA =====
$('seal').textContent = ([...cfg.sender][0] || '✦').toUpperCase();
let tw, opening = false;
function openEnv() {
  if (opening) return;
  opening = true; $('env').classList.add('open'); buzz(20);
  setTimeout(() => {
    $('env-wrap').classList.add('hide');
    $('paper-wrap').classList.remove('hide');
    typeLetter();
  }, reduce ? 100 : 850);
}
$('env').addEventListener('click', openEnv);
$('env').addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openEnv(); } });
function typeLetter() {
  // Satu huruf per ketukan, pelan seperti diketik tangan, jeda napas di tanda baca.
  clearTimeout(tw);
  const el = $('letter'), t = cfg.letter, chars = Array.from(t), base = Math.max(28, Math.min(55, 32000 / chars.length));
  let i = 0; $('skip-type').classList.remove('hide');
  el.textContent = t; el.style.minHeight = ''; el.style.minHeight = el.offsetHeight + 'px'; el.textContent = '';
  const node = document.createTextNode(''); el.appendChild(node); // text node tunggal: hanya menambah huruf baru
  const fin = () => { clearTimeout(tw); el.textContent = t; $('skip-type').classList.add('hide'); markDone('letter'); };
  el.onclick = fin; $('skip-type').onclick = fin;
  if (reduce) return fin();
  (function step() {
    i++; node.appendData(chars[i - 1]);
    if (i >= chars.length) { fin(); return; }
    const c = chars[i - 1];
    const pause = /[.!?]/.test(c) ? 380 : c === ',' ? 180 : c === '\n' ? 320 : 0;
    tw = setTimeout(step, base + pause);
  })();
}

// ===== 5. MUSIK (khusus YouTube): turntable + tombol putar/jeda lewat YouTube IFrame API =====
const note = t => { $('music-note').textContent = t; };
const ym = (cfg.song || '').match(YTRE) || [];
if (ym[1]) {
  const vid = ym[1], deck = $('deck'), wrap = $('yt-wrap'), btn = $('music-play');
  const ICO_PLAY = '<svg viewBox="0 0 24 24" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"/></svg><span>Putar Lagu</span>';
  const ICO_PAUSE = '<svg viewBox="0 0 24 24" fill="currentColor"><rect x="6" y="4" width="4" height="16" rx="1"/><rect x="14" y="4" width="4" height="16" rx="1"/></svg><span>Jeda Lagu</span>';
  let ply = null, ready = false, mode = 'loading', playing = false, wt = 0, to = 0, pt = 0;

  const setPlay = on => { playing = on; deck.classList.toggle('play', on); btn.innerHTML = on ? ICO_PAUSE : ICO_PLAY; if (on) { note(''); markDone('music'); } const m = $('mini-music'); m.classList.toggle('on', on); m.innerHTML = on ? MINI_PAUSE : MINI_PLAY; m.setAttribute('aria-label', on ? 'Jeda musik' : 'Lanjutkan musik'); };
  btn.innerHTML = ICO_PLAY;
  const MINI_PLAY = '<svg viewBox="0 0 24 24" fill="currentColor"><polygon points="7 4 20 12 7 20 7 4"/></svg>';
  const MINI_PAUSE = '<svg viewBox="0 0 24 24" fill="currentColor"><rect x="6" y="4" width="4" height="16" rx="1"/><rect x="14" y="4" width="4" height="16" rx="1"/></svg>';
  const mini = $('mini-music');
  // pemutar YouTube disembunyikan (dipindah ke body agar tetap berbunyi di semua halaman)
  document.body.appendChild(wrap);

  // hiasan melayang di sekitar piringan
  const turn = document.querySelector('.turn');
  [['♪', '-12%', '6%', 0], ['♡', '98%', '24%', -1.6], ['✦', '-10%', '70%', -3], ['♫', '96%', '84%', -2.2]].forEach(([g, l, t, d]) => {
    const o = document.createElement('span'); o.className = 'sp-deco'; o.textContent = g; o.setAttribute('aria-hidden', 'true');
    o.style.cssText = `left:${l};top:${t};animation-delay:${d}s`; turn.appendChild(o);
  });

  // kartu pesan + bingkai pemutar
  $('song-note').textContent = cfg.songNote; $('dedic').classList.remove('hide');
  wrap.classList.remove('hide');

  const tickProg = () => {
    try { const d = ply.getDuration(); if (d > 0) $('np-prog').style.width = Math.min(100, ply.getCurrentTime() / d * 100) + '%'; } catch (e) {}
  };

  // cadangan: iframe YouTube biasa bila IFrame API gagal dimuat (tombol disembunyikan)
  const plain = () => {
    if (ready || mode === 'plain') return;
    mode = 'plain'; clearTimeout(to); btn.classList.add('hide');
    musicCtl = null; refreshMini(); // tanpa API: TIDAK otomatis lolos; selesai bila video diketuk atau dilewati manual
    $('deck').querySelector('.np-body').appendChild(wrap); wrap.classList.add('vis');
    wrap.innerHTML = '<div class="yt-box"></div>';
    const f = document.createElement('iframe');
    f.src = `https://www.youtube.com/embed/${vid}?playsinline=1&rel=0&modestbranding=1`;
    f.title = 'Pemutar YouTube'; f.loading = 'eager'; f.allowFullscreen = true;
    f.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
    wrap.firstChild.appendChild(f);
    note('Ketuk tombol putar pada video untuk mendengarkan.');
    // ketukan di dalam iframe membuat jendela kehilangan fokus ke iframe => dianggap sudah memutar
    const onBlur = () => setTimeout(() => { if (document.activeElement === f) { markDone('music'); removeEventListener('blur', onBlur); } }, 0);
    addEventListener('blur', onBlur);
    // jaga-jaga bila video benar-benar tidak bisa dimuat: tombol lewati muncul setelah beberapa saat
    setTimeout(() => {
      if (done.music) return;
      const sk = document.createElement('button'); sk.type = 'button'; sk.className = 'quiet';
      sk.textContent = 'Videonya tidak bisa diputar? Lewati bagian musik';
      sk.onclick = () => { markDone('music'); sk.remove(); };
      $('deck').querySelector('.np-body').appendChild(sk);
    }, 15000);
  };

  window.onYouTubeIframeAPIReady = () => {
    try {
      ply = new YT.Player('yt-embed', {
        videoId: vid, width: '100%', height: '100%',
        playerVars: {playsinline: 1, rel: 0, modestbranding: 1, controls: 1, origin: location.origin},
        events: {
          onReady: () => {
            ready = true; mode = 'api'; clearTimeout(to); musicCtl = {ready: true}; refreshMini();
            try { ply.setPlaybackQuality('tiny'); } catch (e) {} // kualitas video terendah: hemat CPU, audio tetap sama
            btn.classList.remove('hide'); $('np-progw').classList.remove('hide');
            note('Tekan Putar Lagu untuk mendengarkan.');
          },
          onStateChange: e => {
            const s = e.data;
            if (s === 1) { setPlay(true); try { ply.setPlaybackQuality('tiny'); } catch (x) {} clearInterval(pt); pt = setInterval(tickProg, 500); }
            else if (s === 2 || s === 0 || s === 5) {
              setPlay(false); clearInterval(pt);
              if (s === 0) $('np-prog').style.width = '100%';
            }
          },
          onError: () => { note('Video ini tidak bisa diputar di sini. Coba buka langsung di YouTube ya.'); btn.classList.add('hide'); musicCtl = null; refreshMini(); markDone('music'); }
        }
      });
    } catch (err) { plain(); }
  };
  const sc = document.createElement('script');
  sc.src = 'https://www.youtube.com/iframe_api'; sc.async = true; sc.onerror = plain;
  document.body.appendChild(sc);
  to = setTimeout(plain, 14000);

  const toggle = () => {
    if (!ready) { note('Pemutar sedang dimuat, coba lagi sebentar ya…'); return; }
    try { ply.getPlayerState() === 1 ? ply.pauseVideo() : ply.playVideo(); } catch (e) {}
    clearTimeout(wt);
    wt = setTimeout(() => { if (!playing) note('Belum berbunyi? Ketuk ▶ di video sekali, lalu coba lagi.'); }, 3500);
  };
  btn.onclick = toggle; mini.onclick = toggle;
}

// ===== 6. GALERI KENANGAN =====
const DEF = ['Kamu adalah bagian paling hangat dalam ceritaku', 'Setiap detik bersamamu terasa seperti keajaiban kecil', 'Terima kasih sudah hadir dan membuat segalanya lebih indah', 'Semoga semesta selalu memelukmu dengan kebahagiaan'];
const SL = cfg.gallery.length ? cfg.gallery.map((u, i) => ({img: u, t: cfg.captions[i] || DEF[i % DEF.length]})) : (cfg.captions.length ? cfg.captions : DEF).map(t => ({t}));
SL.forEach(() => $('pseg').appendChild(document.createElement('i')));
const seen = new Set();
let si = 0, swiped = false;
function showSlide(i) {
  const n = (i + SL.length) % SL.length, dir = i >= si ? 1 : -1;
  si = n; seen.add(si); if (seen.size >= SL.length) markDone('photos');
  const s = SL[si], box = $('slide'); box.innerHTML = '';
  const f = document.createElement('figure');
  f.className = 'pol' + (s.img ? '' : ' txt');
  f.style.setProperty('--tilt', (si % 2 ? 1.8 : -1.8) + 'deg');
  f.style.setProperty('--dir', dir);
  const tape = document.createElement('i'); tape.className = 'tape'; f.appendChild(tape);
  if (s.img) {
    const im = new Image(); im.alt = 'Foto kenangan'; im.decoding = 'async'; im.src = s.img;
    im.onerror = () => { f.classList.add('txt'); im.remove(); };
    f.appendChild(im);
  }
  const ix = document.createElement('span'); ix.className = 'idx'; ix.textContent = `${si + 1}/${SL.length}`; f.appendChild(ix);
  const c = document.createElement('figcaption'); c.textContent = s.t; f.appendChild(c);
  box.appendChild(f);
  [...$('pseg').children].forEach((d, k) => d.classList.toggle('on', k <= si));
  $('p-count').textContent = `${si + 1} dari ${SL.length}`;
}
showSlide(0);
$('slide').addEventListener('click', e => {
  if (swiped) { swiped = false; return; }
  const r = $('slide').getBoundingClientRect();
  showSlide(e.clientX - r.left < r.width / 3 ? si - 1 : si + 1);
});
let sx = null;
$('slide').addEventListener('pointerdown', e => { sx = e.clientX; });
$('slide').addEventListener('pointerup', e => {
  if (sx !== null && Math.abs(e.clientX - sx) > 40) {
    swiped = true; setTimeout(() => { swiped = false; }, 400); // jangan macet bila klik susulan tidak terjadi
    showSlide(e.clientX < sx ? si + 1 : si - 1);
  }
  sx = null;
});
$('p-prev').onclick = () => showSlide(si - 1);
$('p-next').onclick = () => showSlide(si + 1);

// ===== 7. TIUP LILIN: SATU TIUPAN MEMADAMKAN SEMUA LILIN =====
let blown = false, mic = null, candleState = 'unlit', candleT = 0;
const READY_TXT = 'Cukup satu tiupan pelan lewat mikrofon, atau satu ketukan pada kue, semua lilin langsung padam.';
function setupCandles() {
  blown = false; stopMic(); $('candles').innerHTML = '';
  $('cake-stage').classList.remove('blown', 'lit');
  candleState = 'unlit'; clearTimeout(candleT);
  $('mic-on').classList.add('hide'); $('decor').classList.remove('hide');
  $('mic-msg').textContent = 'Ketuk lilin untuk menyalakannya 🔥';
  const mk = (cls, txt) => {
    const c = document.createElement('div'); c.className = 'candle ' + cls;
    if (txt) c.textContent = txt;
    const f = document.createElement('i'); f.className = 'flame off';
    c.appendChild(f); $('candles').appendChild(c);
  };
  if (cfg.age) String(cfg.age).split('').forEach(d => mk('num', d));
  else [0, 1, 2].forEach(() => mk(''));
}
setupCandles();
const flames = () => [...document.querySelectorAll('#candles .flame:not(.out)')];
function finishBlow() {
  if (blown) return;
  blown = true; candleState = 'done'; clearTimeout(candleT); stopMic(); markDone('candle');
  $('decor').classList.add('hide');
  flames().forEach(f => f.classList.add('out'));
  $('cake-stage').classList.add('blown');
  for (let k = 0; k < 5; k++) {
    const p = document.createElement('span'); p.className = 'smoke';
    p.style.left = (36 + k * 6) + '%'; p.style.animationDelay = (k * .14) + 's';
    $('cake').appendChild(p); setTimeout(() => p.remove(), 2200);
  }
  buzz([40, 30, 60]);
  const rect = $('cake').getBoundingClientRect();
  // percikan hati & bintang dari atas kue (pesta utama ada di celebrate → festive)
  burst(small() ? 12 : 20, rect.left + rect.width / 2, rect.top + 50, ['h', 's', 'c'], PAL);
  $('mic-on').classList.add('hide'); $('lvlw').classList.add('hide');
  $('mic-msg').textContent = 'Selamat ulang tahun! Semua lilin telah padam ✨';
  $('candle-p').textContent = `Semoga semesta mengabulkan semua doa baik untuk ${cfg.nick}.`;
  celebrate();
}
// ===== hias kue =====
const TOP_SLOTS = [50, 28, 72, 12, 88, 38, 62];
let topN = 0;
document.querySelectorAll('#decor .chip[data-t]').forEach(b => b.onclick = () => {
  if (blown) return;
  const t2 = document.querySelector('#cake .t2'), el = document.createElement('span');
  el.className = 'topn'; el.textContent = b.dataset.t; el.setAttribute('aria-hidden', 'true');
  el.style.left = TOP_SLOTS[topN % TOP_SLOTS.length] + '%';
  el.style.setProperty('--r', rnd(-14, 14).toFixed(0) + 'deg');
  const old = t2.querySelectorAll('.topn'); if (old.length >= TOP_SLOTS.length) old[0].remove();
  t2.appendChild(el); topN++; buzz(8);
});
$('decor-clear').onclick = () => { document.querySelectorAll('#cake .topn').forEach(e => e.remove()); topN = 0; };

// ===== nyalakan lilin satu per satu → hitung mundur harapan → tiup =====
function lightCandle(c) {
  const f = c.querySelector('.flame'); if (!f || !f.classList.contains('off')) return false;
  f.classList.remove('off'); buzz(12);
  const r = f.getBoundingClientRect(); burst(small() ? 4 : 7, r.left + r.width / 2, r.top, ['s', 'o'], PAL);
  return true;
}
function afterLit() {
  const total = document.querySelectorAll('#candles .flame').length, n = total - document.querySelectorAll('#candles .flame.off').length;
  if (n < total) { $('mic-msg').textContent = `Lilin menyala ${n} dari ${total}. Ketuk lilin berikutnya 🔥`; return; }
  candleState = 'count'; $('cake-stage').classList.add('lit'); buzz([20, 30, 20]);
  $('decor').classList.add('hide');
  $('candle-p').textContent = 'Pejamkan mata dan buat satu harapan dalam hati.';
  const steps = ['Semua lilin sudah menyala ✨', 'Pejamkan mata… buat satu harapan…', '3', '2', '1'];
  let i = 0;
  (function next() {
    if (blown) return;
    $('mic-msg').textContent = steps[i]; i++;
    if (i < steps.length) candleT = setTimeout(next, i < 3 ? 1800 : 900);
    else candleT = setTimeout(() => {
      if (blown) return;
      candleState = 'ready'; $('mic-msg').textContent = 'Sekarang tiup lilinnya! 🌬️';
      $('candle-p').textContent = READY_TXT; $('mic-on').classList.remove('hide');
    }, 900);
  })();
}
function tapBlow(e) {
  if (blown) return;
  if (candleState === 'unlit') {
    const hit = e && e.target && e.target.closest && e.target.closest('.candle');
    const tgt = hit && hit.querySelector('.flame.off') ? hit : [...document.querySelectorAll('#candles .candle')].find(x => x.querySelector('.flame.off'));
    if (tgt && lightCandle(tgt)) afterLit();
    return;
  }
  if (candleState === 'count') { $('mic-msg').textContent = 'Buat harapan dulu ya… 🤍'; return; }
  finishBlow();
}
$('cake').addEventListener('click', tapBlow);
$('cake').addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); tapBlow(); } });
function stopMic() { if (!mic) return; try { mic.st.getTracks().forEach(t => t.stop()); mic.ac.close(); } catch (e) {} mic = null; }
$('mic-on').onclick = async () => {
  try {
    const st = await navigator.mediaDevices.getUserMedia({audio: {echoCancellation: false, noiseSuppression: false, autoGainControl: false}});
    const ac = new (window.AudioContext || window.webkitAudioContext)();
    const an = ac.createAnalyser(); an.fftSize = 1024;
    ac.createMediaStreamSource(st).connect(an);
    mic = {st, ac, an, buf: new Uint8Array(an.fftSize), base: 0, n: 0, hold: 0};
    $('mic-on').classList.add('hide'); $('lvlw').classList.remove('hide');
    $('mic-msg').textContent = 'Tunggu sebentar, lalu tiup pelan ke arah mikrofon...';
    micLoop();
  } catch (e) {
    $('mic-msg').textContent = 'Akses mikrofon tidak aktif. Ketuk kuenya langsung untuk meniup lilin ya.';
  }
};
function micLoop() {
  if (!mic || blown) { stopMic(); return; }
  mic.an.getByteTimeDomainData(mic.buf);
  let s = 0; for (const v of mic.buf) { const d = (v - 128) / 128; s += d * d; }
  const rms = Math.sqrt(s / mic.buf.length);
  if (mic.n < 22) {
    mic.base = Math.max(mic.base, rms); mic.n++;
    if (mic.n === 22) $('mic-msg').textContent = 'Tiup sekarang, pelan saja cukup! 🌬️';
  } else {
    $('lvl').style.width = Math.min(100, Math.max(0, (rms - mic.base) / .08 * 100)) + '%';
    if (rms > mic.base + .035) { mic.hold++; if (mic.hold > 4) { finishBlow(); return; } }
    else mic.hold = Math.max(0, mic.hold - 1);
  }
  requestAnimationFrame(micLoop);
}

// ===== 8. MAKE A WISH =====
let myWish = '';
$('wish-text').textContent = cfg.wish;
$('my-wish').addEventListener('input', () => { $('send-star').disabled = !$('my-wish').value.trim(); });
$('send-star').onclick = () => {
  myWish = $('my-wish').value.trim(); if (!myWish) return;
  markDone('wish');
  for (let i = 0; i < (reduce ? 1 : 4); i++) {
    const s = document.createElement('span'); s.className = 'star-shoot';
    s.style.cssText = `left:${rnd(4, 45)}vw;top:${rnd(50, 90)}vh;animation-delay:${(i * .22).toFixed(2)}s;opacity:0`;
    document.body.appendChild(s); setTimeout(() => s.remove(), 2800);
  }
  $('my-wish').value = ''; $('my-wish').disabled = true; $('send-star').disabled = true;
  $('wish-msg').textContent = 'Permohonanmu sudah terbang bersama doa-doaku ✨';
  $('wish-chk').classList.remove('hide');
  buzz(30); burst(small() ? 18 : 30, W / 2, H * .55, ['s', 'h'], SOFT);
  if (!small()) { balloons(3); setTimeout(() => firework(rnd(W * .2, W * .8), rnd(H * .15, H * .4)), 350); }
};

// ===== HIASAN HALAMAN MAKE A WISH (balon disembunyikan di HP lewat CSS) =====
(function wishDeco() {
  const band = $('sec-wish'), d = document.createElement('div'); d.className = 'wish-deco'; d.setAttribute('aria-hidden', 'true');
  [[3, 58, 46], [86, 52, 52], [10, 14, 36], [80, 10, 40]].forEach(([l, t, w], i) => {
    const b = document.createElement('i'); b.className = 'bln amb';
    b.style.cssText = `--c:${BC[i % BC.length]};--w:${w}px;left:${l}%;top:${t}%;--d:${(3.6 + i * .7).toFixed(1)}s`; d.appendChild(b);
  });
  for (let i = 0; i < 12; i++) {
    const t = document.createElement('b'); t.className = 'twk'; t.textContent = i % 3 ? '✦' : '✧';
    t.style.cssText = `left:${rnd(3, 95).toFixed(1)}%;top:${rnd(4, 92).toFixed(1)}%;--s:${rnd(11, 20).toFixed(0)}px;animation-delay:${(-rnd(0, 2.2)).toFixed(2)}s`; d.appendChild(t);
  }
  band.insertBefore(d, band.firstChild);
})();

// ===== 9. BALAS WHATSAPP =====
let chosen = [];
function buildReply() {
  chosen = []; $('chips').innerHTML = '';
  ['Aku suka banget kejutan ini ✨', 'Terima kasih banyak ya 💖', 'Terharu bacanya 🥹', 'Ini kado terindah hari ini 🎂', 'Makasih sudah selalu ada 🌟'].forEach(t => {
    const b = document.createElement('button'); b.type = 'button'; b.className = 'chip'; b.textContent = t;
    b.onclick = () => {
      const on = !b.classList.contains('sel');
      b.classList.toggle('sel', on);
      chosen = on ? [...chosen, t] : chosen.filter(x => x !== t);
      refreshPrev();
    };
    $('chips').appendChild(b);
  });
  refreshPrev();
}
function summary() {
  const l = [`Hai ${cfg.sender}, aku sudah melihat semua kejutan ulang tahunmu ✨💖`, ''];
  if (chosen.length) l.push(chosen.join('\n'));
  if ($('reply').value.trim()) l.push('', $('reply').value.trim());
  if (myWish && $('inc-wish').checked) l.push('', 'Permohonanku: ' + myWish);
  return l.join('\n').slice(0, 1200);
}
function refreshPrev() { $('prev').textContent = summary().trim(); }
buildReply();
$('reply').addEventListener('input', refreshPrev);
$('inc-wish').addEventListener('change', refreshPrev);
if (!cfg.whatsapp) $('wa').classList.add('hide');
$('wa').addEventListener('click', () => { $('wa').href = `https://wa.me/${cfg.whatsapp}?text=${encodeURIComponent(summary())}`; });
$('copy').onclick = async () => {
  try { await navigator.clipboard.writeText(summary()); $('reply-msg').textContent = 'Pesan berhasil disalin ke papan klip.'; }
  catch (e) { $('reply-msg').textContent = 'Gagal menyalin otomatis.'; }
};

// ===== 10. PENUTUP =====
$('final').textContent = cfg.final;

// ===== PELINDUNG FPS: bila perangkat < 42 fps, efek berat dimatikan otomatis =====
function fpsCheck() {
  if (LOW) return;
  let n = 0, t0 = 0;
  (function f(t) {
    if (!t0) t0 = t; n++;
    if (t - t0 < 2500) return requestAnimationFrame(f);
    if (n / ((t - t0) / 1000) < 42) {
      LOW = true; document.body.classList.add('perf'); sizeFx(); initStars();
      document.querySelectorAll('.bln.amb').forEach(e => e.remove());
    }
  })(performance.now());
}
setTimeout(fpsCheck, 3500);

</script>
</body>
</html>