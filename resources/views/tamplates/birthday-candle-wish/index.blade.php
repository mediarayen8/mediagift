@php
    /*
    | Template ulang tahun (versi ringan + musik dari link) - OPTIMASI ANTI-LAG
    |
    | Sumber data:
    |  website_personalizations : sender_name, recipient_name, gift_title,
    |                             message_content (= isi surat), media_gallery (foto)
    |  component_configs        : whatsapp_number
    |  component_configs.custom_fields.* :
    |       age, wishes, first_met_date, photo_captions, gift_plan, after_blow_message,
    |       song_url (link YouTube, Spotify, atau file MP3 langsung; kosong = lagu bawaan), song_note,
    |       bouquet_photos (maks 4), bouquet_captions, bouquet_notes
    |
    | Alur: loading -> lagu -> amplop -> kenangan -> harapan -> surat -> tiup lilin
    |       -> pesta & kado -> buket bunga -> penutup.
    */
    $p = $personalization ?? null;
    $demo = blank($p);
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

    $age = (int) preg_replace('/\D+/', '', (string) ($demo ? '25' : $pick('age', '')));
    if ($age < 1 || $age > 150) { $age = 0; }

    $demoPhotos = [
        ['url' => 'https://images.unsplash.com/photo-1518199266791-5375a83190b7?auto=format&fit=crop&w=800&q=80', 'caption' => 'Awal cerita kita 🌿'],
        ['url' => 'https://images.unsplash.com/photo-1522673607200-164d1b6ce486?auto=format&fit=crop&w=800&q=80', 'caption' => 'Senyum yang selalu menenangkan ☕'],
        ['url' => 'https://images.unsplash.com/photo-1516589178581-6cd7833ae3b2?auto=format&fit=crop&w=800&q=80', 'caption' => 'Menuju hari-hari indah berikutnya 🌻'],
    ];
    if ($demo) {
        $photos = $demoPhotos;
    } else {
        $caps = $lines($cf['photo_captions'] ?? []);
        $photos = [];
        foreach (array_values($toList(data_get($p, 'media_gallery'))) as $i => $item) {
            $u = $toUrl($item);
            if ($u) $photos[] = ['url' => $u, 'caption' => $caps[$i] ?? ''];
        }
        $photos = array_slice($photos, 0, 8);
    }

    if ($demo) {
        $bouquetPhotos = $demoPhotos;
    } else {
        $bqCaps = $lines($cf['bouquet_captions'] ?? []);
        $bouquetPhotos = [];
        foreach (array_values($toList($cf['bouquet_photos'] ?? [])) as $i => $item) {
            $u = $toUrl($item);
            if ($u) $bouquetPhotos[] = ['url' => $u, 'caption' => $bqCaps[$i] ?? ''];
        }
        $bouquetPhotos = array_slice($bouquetPhotos, 0, 4);
    }

    $wishes = array_slice($lines($cf['wishes'] ?? ($cf['reasons'] ?? [])), 0, 8) ?: [
        'Semoga tahun ini penuh tawa yang tulus.',
        'Semoga semua doa baikmu satu per satu dikabulkan.',
        'Semoga kamu selalu sehat dan dikelilingi orang-orang yang menyayangimu.',
        'Semoga langkahmu dimudahkan, dan rezekimu dilapangkan.',
    ];

    $bouquetNotes = array_slice($lines($cf['bouquet_notes'] ?? []), 0, 8) ?: [
        'Kamu orang paling hangat yang pernah aku kenal. 🌷',
        'Terima kasih sudah selalu ada, bahkan di hari-hari yang berat.',
        'Apa pun yang kamu impikan, aku percaya kamu bisa meraihnya. 🌟',
        'Tertawa bersamamu adalah bagian favoritku dari setiap hari. 💗',
    ];

    $firstMet = $demo ? '2024-02-14' : (string) $pick('first_met_date', '');
    if ($firstMet !== '') { try { $firstMet = \Carbon\Carbon::parse($firstMet)->format('Y-m-d'); } catch (\Throwable $e) { $firstMet = ''; } }

    $letter = $demo
        ? "Hari ini hari spesialmu, dan aku bersyukur bisa merayakannya bersamamu.\n\nTerima kasih sudah jadi dirimu apa adanya, sudah sabar, sudah tertawa bersamaku, dan sudah menjadi rumah untuk semua ceritaku.\n\nSekarang, waktunya buat permohonan…"
        : (data_get($p, 'message_content') ?: 'Selamat ulang tahun! Terima kasih sudah ada. Sekarang waktunya buat permohonan…');
    $giftPlan = $demo ? 'Nanti malam, makan malam di tempat favorit kita 🍽️' : (string) $pick('gift_plan', $pick('date_plan', ''));
    $afterBlow = (string) $pick('after_blow_message', 'Semoga semua permohonanmu terkabul. Aku akan selalu ada di sisimu. 🤍');

    $defaultSpotify = 'https://open.spotify.com/intl-id/track/4SqWKzw0CbA05TGszDgMlc?si=4663188ae58f458f';
    $spParse = function ($u) {
        if (preg_match('~open\.spotify\.com/(?:intl-[a-z]{2}(?:-[a-z]{2})?/)?(?:embed/)?(track|album|playlist|episode|show)/([A-Za-z0-9]{10,30})~i', trim((string) $u), $m)) {
            return ['type' => strtolower($m[1]), 'id' => $m[2]];
        }
        return null;
    };
    $defaultSong = 'https://youtu.be/HZX7MB_m13M?si=euDkVNMBMzrqJf5D';
$songRaw = $demo ? '' : trim((string) ($pick('song_url') ?: data_get($cc, 'sections.music.song_url', '')));
if ($songRaw === '') { $songRaw = $defaultSong; }   // kosong atau demo = lagu YouTube bawaan
$song = $songRaw !== '' ? $spParse($songRaw) : null;
    $sp = $song ?: $spParse($defaultSpotify);
    $music = [
        'type' => $sp['type'], 'id' => $sp['id'], 'uri' => 'spotify:' . $sp['type'] . ':' . $sp['id'],
        'src' => 'https://open.spotify.com/embed/' . $sp['type'] . '/' . $sp['id'] . '?utm_source=generator',
        'open' => 'https://open.spotify.com/' . $sp['type'] . '/' . $sp['id'],
        'h' => in_array($sp['type'], ['track', 'episode'], true) ? 80 : 152,
    ];
    // YouTube atau MP3 langsung (jika bukan Spotify)
    $ytId = null; $audioUrl = null;
    if ($songRaw !== '' && !$song) {
        if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?(?:[^\s]*&)?v=|embed/|shorts/|live/))([A-Za-z0-9_-]{11})~i', $songRaw, $ym)) {
            $ytId = $ym[1];
        } elseif (preg_match('~^https?://[^\s]+\.(mp3|m4a|ogg|wav|aac)(\?[^\s]*)?$~i', $songRaw)) {
            $audioUrl = preg_replace('~(dropbox\.com/.*)\?dl=0~i', '$1?raw=1', $songRaw);
        }
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="robots" content="noindex">
<meta name="theme-color" content="#ffe9f1">
<title>{{ data_get($p, 'gift_title') ?: 'Selamat ulang tahun!' }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@1,600&family=Jost:wght@400;500;600&family=Caveat:wght@500&display=swap" rel="stylesheet">
<style>
:root{
  --rose:#ff8fb1;--rose2:#e0558a;--acc:#e0558a;--gold:#f4c56a;--blush:#ffe0ec;--card:#fffaf6;
  --head:#6b2c52;--text:#5b2a4a;--mute:rgba(91,42,74,.72);
  --serif:'Cormorant Garamond',Georgia,serif;--sans:'Jost',system-ui,-apple-system,sans-serif;--hand:'Caveat','Segoe Script',cursive;
  --topH:64px;--botH:16px;--disc:clamp(96px,25dvh,290px)
}
*{box-sizing:border-box;margin:0;padding:0;-webkit-tap-highlight-color:transparent}
html,body{height:100%;overflow:hidden;overscroll-behavior:none}
body{position:fixed;inset:0;font-family:var(--sans);color:var(--text);touch-action:manipulation;
  -webkit-text-size-adjust:100%;text-size-adjust:100%;
  background:linear-gradient(135deg,#ffe3ee,#f1e4ff,#dff0ff,#fff0df)}
.hidden{display:none!important}
.inv{visibility:hidden}

/* ===== lapisan suasana ===== */
#bg,#fx{position:fixed;inset:0;pointer-events:none;overflow:hidden}
#bg{z-index:0}#fx{z-index:60}
.par{position:absolute;inset:0;transition:transform 1s ease-out}
.vig{position:fixed;inset:0;z-index:3;pointer-events:none;background:radial-gradient(120% 90% at 50% 45%,transparent 58%,rgba(255,170,205,.3))}
.frame{position:fixed;inset:10px;z-index:5;pointer-events:none;border:2px dashed rgba(224,85,138,.28);border-radius:24px}
.fl,.tp,.cf,.pt{position:absolute}
.fl{bottom:-50px;animation:rise linear forwards}
.tp{font-size:20px;transform:translate(-50%,-50%);animation:tp .9s ease-out forwards}
.blob{position:absolute;border-radius:50%;opacity:.55;will-change:transform;animation:blobDrift ease-in-out infinite alternate}
.cloud{position:absolute;left:0;width:96px;height:30px;border-radius:99px;background:rgba(255,255,255,.75);animation:drift linear infinite}
.cloud::before,.cloud::after{content:'';position:absolute;border-radius:50%;background:rgba(255,255,255,.75)}
.cloud::before{left:14px;top:-17px;width:44px;height:44px}
.cloud::after{left:46px;top:-26px;width:36px;height:36px}
.tw{position:absolute;color:#fff;animation:twinkle ease-in-out infinite}
.fe{position:absolute;bottom:-44px;animation:rise linear forwards}
.fe i{display:block;font-style:normal;animation:sway ease-in-out infinite alternate}
.bub{position:absolute;bottom:-70px;border-radius:50%;border:1px solid rgba(255,255,255,.95);background:radial-gradient(circle at 30% 30%,rgba(255,255,255,.95),rgba(255,255,255,.2) 45%,rgba(214,190,255,.32));animation:rise linear forwards}
.bf{position:absolute;left:0;font-size:26px;opacity:.85;animation:fly linear forwards}
.bf i{display:block;font-style:normal;animation:flap .35s ease-in-out infinite alternate}
.ss{position:absolute;width:110px;height:2px;border-radius:2px;background:linear-gradient(to left,transparent,#fff 70%,#ffb3d1);opacity:0;animation:shoot 1.3s ease-out forwards}

/* ===== bilah navigasi atas ===== */
.top{position:fixed;top:0;left:0;right:0;z-index:70;height:calc(var(--topH) + env(safe-area-inset-top,0px));padding:env(safe-area-inset-top,0px) max(12px,env(safe-area-inset-right,0px)) 0 max(12px,env(safe-area-inset-left,0px));display:grid;grid-template-columns:46px 1fr 46px;align-items:center;transition:opacity .5s}
body.booting .top{opacity:0;pointer-events:none}
.mid{display:flex;flex-direction:column;align-items:center;gap:1px}
.prog{display:flex;gap:6px}
.seg{position:relative;width:28px;height:22px;border:0;background:none;padding:0;cursor:default}
.seg::before{content:'';position:absolute;left:0;right:0;top:50%;height:3px;margin-top:-1.5px;border-radius:3px;background:rgba(91,42,74,.14);transition:background .5s,height .3s}
.seg.vis{cursor:pointer}
.seg.done::before{background:rgba(224,85,138,.5)}
.seg.on::before{background:var(--acc);height:4px}
.chap{font:500 12px var(--sans);letter-spacing:.04em;color:var(--mute);min-height:16px}
.nb{width:44px;height:44px;border-radius:50%;border:1px solid rgba(224,85,138,.3);background:rgba(255,255,255,.92);color:var(--acc);font-size:18px;cursor:pointer;display:grid;place-items:center;box-shadow:0 6px 16px -8px rgba(224,85,138,.5)}
.nb:active{transform:scale(.94)}
.nb.on{animation:beat 1.4s infinite}

/* ===== panggung & langkah ===== */
.step{position:absolute;z-index:10;left:0;right:0;top:calc(var(--topH) + env(safe-area-inset-top,0px));bottom:calc(var(--botH) + env(safe-area-inset-bottom,0px));padding:0 max(22px,env(safe-area-inset-right,0px)) 0 max(22px,env(safe-area-inset-left,0px));display:none;flex-direction:column;align-items:center;justify-content:center;min-height:0;text-align:center}
.step.active,.step.out{display:flex}
.step.active{animation:sceneIn .9s cubic-bezier(.2,.8,.2,1) .15s both}
.step.out{animation:sceneOut .38s ease forwards;pointer-events:none}
#s_load{top:0;bottom:0}
.wrap{width:100%;max-width:520px;height:100%;min-height:0;display:flex;flex-direction:column;justify-content:center;align-items:center;gap:clamp(8px,2dvh,18px)}
.txt{display:contents}
.o1{order:1}.o2{order:2}.o3{order:3}.o4{order:4}.vis{order:2;position:relative}

h2{font:italic 600 clamp(32px,6.2dvh,54px)/1.06 var(--serif);letter-spacing:-.01em;color:var(--head);text-wrap:balance}
h2.xl{font-size:clamp(30px,7dvh,56px);line-height:1.12}
h2:focus{outline:0}
p{font-size:15px;line-height:1.7;color:var(--mute);max-width:38ch}
.btn{display:block;width:100%;max-width:340px;border:0;cursor:pointer;font:600 15px var(--sans);letter-spacing:.02em;padding:15px 20px;border-radius:99px;color:#fff;text-decoration:none;text-align:center;background:linear-gradient(135deg,#ff9db9,#e0558a);box-shadow:0 14px 30px -12px rgba(224,85,138,.65);transition:transform .2s,filter .2s}
.btn:hover{filter:brightness(1.06)}.btn:active{transform:scale(.97)}
.btn.soft{background:rgba(255,255,255,.7);color:var(--rose2);box-shadow:none;border:1px solid rgba(224,85,138,.35)}
.btn.soft:hover{background:#fff}
.quiet{border:0;background:none;color:var(--mute);text-decoration:underline;text-underline-offset:3px;font:500 14px var(--sans);cursor:pointer;padding:8px}
button:focus-visible,a:focus-visible{outline:3px solid #c93a62;outline-offset:3px}
.note{font:500 clamp(22px,3.8dvh,30px)/1.2 var(--hand);color:var(--acc)}

.arrow{flex:none;width:60px;height:60px;border:0;border-radius:50%;cursor:pointer;display:grid;place-items:center;color:#fff;background:linear-gradient(135deg,#ff9db9,#e0558a);box-shadow:0 14px 26px -8px rgba(224,85,138,.65),0 0 0 6px rgba(255,157,185,.22);animation:arrowIn .6s cubic-bezier(.3,1.5,.5,1) both;transition:transform .2s}
.arrow:hover{transform:scale(1.07)}.arrow:active{transform:scale(.92)}
.arrow svg{width:26px;height:26px;animation:nudgeR 1.4s ease-in-out infinite}

/* 0 loading */
.ld{display:flex;flex-direction:column;align-items:center;gap:clamp(14px,3dvh,26px)}
.ld svg{width:clamp(96px,18dvh,150px);height:auto;overflow:visible}
.ld path{fill:var(--rose);fill-opacity:0;stroke:var(--rose2);stroke-width:.7;stroke-dasharray:100;stroke-dashoffset:100;stroke-linejoin:round}
.ld .lt{font:italic 600 clamp(20px,3.6dvh,28px)/1.3 var(--serif);color:var(--head);max-width:20ch;text-wrap:balance}
.ld .lp{font:500 13px var(--sans);color:var(--mute);letter-spacing:.14em;font-variant-numeric:tabular-nums}

/* 1 lagu */
.disc{position:relative;flex:none;width:var(--disc);height:var(--disc);border-radius:50%;border:0;padding:0;cursor:pointer;
  background:repeating-radial-gradient(circle at 50% 50%,#ffd3e3 0 2px,#ffc0d8 2px 4px);
  box-shadow:0 0 0 6px rgba(255,255,255,.7),0 26px 50px -18px rgba(224,85,138,.55),0 0 80px -10px rgba(199,168,255,.6);
  animation:spin 9s linear infinite;animation-play-state:paused}
.disc.playing{animation-play-state:running}
.disc::before{content:'';position:absolute;inset:0;border-radius:50%;background:conic-gradient(from 20deg,transparent 0 18%,rgba(255,255,255,.55) 24%,transparent 30% 68%,rgba(255,255,255,.45) 74%,transparent 80%)}
.disc .lab{position:absolute;inset:32%;border-radius:50%;display:grid;place-items:center;font-size:calc(var(--disc) * .13);background:radial-gradient(circle,#fff 0 6%,#ffe29a 7% 14%,var(--rose) 15% 100%);box-shadow:0 0 0 3px rgba(255,255,255,.8)}
.mus{width:100%;display:flex;flex-direction:column;align-items:center;gap:clamp(8px,1.6dvh,12px)}
.spslot{width:100%;max-width:400px;border-radius:14px;overflow:hidden;min-height:80px;background:rgba(255,255,255,.6);display:grid;place-items:center;color:var(--mute);font-size:12px;box-shadow:0 10px 24px -14px rgba(224,85,138,.5)}
.spslot iframe{display:block;width:100%;border:0}
.tries{font-size:13px;color:var(--mute);min-height:18px;max-width:34ch}

/* 2 amplop */
.env{position:relative;display:block;flex:none;width:min(340px,78vw);aspect-ratio:3/2;margin:clamp(56px,12dvh,120px) auto 6px;border:0;background:none;cursor:pointer;animation:float 3.6s ease-in-out infinite}
.env.open{animation:none}
.env span{position:absolute;display:block}
.back{inset:0;background:#f3cfc4;border-radius:6px;box-shadow:0 18px 24px -10px rgba(224,85,138,.4)}
.paperin{left:7%;right:7%;top:8%;bottom:8%;background:#fffaf4;border-radius:4px;z-index:1;display:flex!important;flex-direction:column;align-items:center;justify-content:center;gap:4px;transition:transform .9s cubic-bezier(.3,1.3,.4,1) .5s}
.paperin b{font:italic 600 clamp(20px,3.4dvh,27px) var(--serif);color:var(--rose2)}
.paperin small{font:500 13px var(--sans);color:#8a6075}
.front{inset:0;background:linear-gradient(160deg,#ffeee3,#fbd9cf);border-radius:6px;z-index:2;clip-path:polygon(0 100%,0 14%,50% 60%,100% 14%,100% 100%)}
.flap{left:0;right:0;top:0;height:60%;background:#fbdcd1;z-index:3;clip-path:polygon(0 0,100% 0,50% 100%);transform-origin:top;transition:transform .7s,z-index 0s .35s}
.env .seal{left:50%;top:60%;width:50px;height:50px;margin:-25px;border-radius:50%;background:radial-gradient(circle at 35% 30%,#f2788f,#a9234a 72%);color:#fff;z-index:5;display:grid;place-items:center;font-size:21px;box-shadow:0 5px 12px #0005,inset 0 0 0 3px rgba(255,255,255,.2);animation:beat 1.3s infinite}
.env.open .flap{transform:rotateX(180deg);z-index:0}
.env.open .paperin{transform:translateY(-64%) scale(1.05)}
.env.open .seal{animation:none;transform:scale(2.2);opacity:0;transition:.4s}
.cap{color:var(--mute);font-size:14px;max-width:none}

/* 3 kenangan: tumpukan polaroid */
.stack{position:relative;display:block;flex:1;min-height:210px;width:100%;border:0;background:none;cursor:pointer}
.pol{position:absolute;top:2%;height:96%;left:50%;aspect-ratio:5/6;max-width:94%;display:flex;flex-direction:column;padding:12px 12px 0;background:#fff;border-radius:4px;
  box-shadow:0 22px 38px -16px rgba(224,85,138,.5),0 2px 8px rgba(91,42,74,.14);
  transform:translateX(-50%) rotate(var(--r));transition:transform .6s cubic-bezier(.5,0,.2,1),opacity .6s}
.pol::before{content:'';position:absolute;left:50%;top:-13px;width:86px;height:26px;margin-left:-43px;z-index:3;background:var(--tape,#ffd0e0);opacity:.88;transform:rotate(-4deg);box-shadow:0 1px 4px rgba(0,0,0,.12);
  background-image:repeating-linear-gradient(90deg,rgba(255,255,255,.35) 0 4px,transparent 4px 8px)}
.pol .ph{position:relative;flex:1;min-height:0;display:grid;place-items:center;overflow:hidden;font-size:64px;background:linear-gradient(135deg,#ffe0ec,#e6dcff);box-shadow:inset 0 0 0 1px rgba(91,42,74,.08)}
.pol .ph::after{content:'';position:absolute;inset:0;pointer-events:none;background:linear-gradient(120deg,rgba(255,255,255,.4),transparent 38%)}
.pol img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;display:block}
.pol .cp{flex:none;display:grid;place-items:center;height:clamp(54px,18%,90px);min-width:0;padding:2px 8px;overflow:hidden;overflow-wrap:anywhere;word-break:break-word;text-align:center;font:500 clamp(20px,3.8dvh,28px)/1.1 var(--hand);color:#6b3556}
.pol.fly{transform:translate(calc(-50% + var(--dx)),-8%) rotate(var(--rz));opacity:0}
.pidx{position:absolute;right:6%;top:8px;z-index:5;font:600 12px var(--sans);letter-spacing:.08em;color:var(--rose2);padding:4px 10px;border-radius:99px;background:rgba(255,255,255,.85);box-shadow:0 4px 12px -4px rgba(224,85,138,.5);pointer-events:none}
.days{display:flex;align-items:center;justify-content:center;gap:12px;text-align:left}
.days b{font:italic 600 clamp(52px,10.5dvh,92px)/1 var(--serif);color:var(--acc);font-variant-numeric:tabular-nums}
.days span{font-size:13px;line-height:1.35;color:var(--mute);max-width:12ch}

/* 4 harapan */
.hbtn{position:relative;flex:none;width:clamp(84px,14dvh,112px);height:clamp(84px,14dvh,112px);border:0;background:none;cursor:pointer;display:grid;place-items:center;animation:beat 1.6s infinite}
.hbtn::before,.hbtn::after{content:'';position:absolute;inset:0;border-radius:50%;border:2px solid rgba(224,85,138,.4);animation:ripple 2.4s ease-out infinite}
.hbtn::after{animation-delay:1.2s}
.hbtn svg{width:46%;height:auto;fill:var(--rose)}
.hbtn.hit{animation:hit .5s}
.rtxt{min-height:clamp(120px,26dvh,230px);max-width:24ch;display:grid;place-items:center;font:italic 600 clamp(26px,5.2dvh,42px)/1.3 var(--serif);color:var(--head);text-wrap:balance}
.rtxt.idle{font-size:clamp(19px,3.2dvh,25px);color:var(--mute);font-weight:500}
.rtxt.pp{animation:pp .7s cubic-bezier(.2,1.4,.4,1)}
.ticks{display:flex;gap:8px;justify-content:center}
.ticks i{width:24px;height:3px;border-radius:3px;background:rgba(224,85,138,.2);transition:background .5s}
.ticks i.on{background:var(--acc)}
.rc{font-size:13px;color:var(--mute);min-height:18px}

/* 5 surat */
.paper{position:relative;flex:1;min-height:150px;width:100%;max-width:560px;display:flex;background:var(--card);border-radius:6px;box-shadow:0 30px 50px -26px rgba(224,85,138,.55),0 0 0 1px rgba(224,85,138,.18);transform:rotate(-.6deg)}
.paper::before{content:'';position:absolute;left:32px;top:0;bottom:0;width:1px;background:rgba(201,58,98,.35)}
.scroll{flex:1;min-height:0;overflow-y:auto;text-align:left;white-space:pre-line;color:#3a1428;
  padding:calc(var(--lh,36px) * .5) 22px calc(var(--lh,36px) * .5) 46px;font:500 var(--fs,24px)/var(--lh,36px) var(--hand);
  background-image:linear-gradient(transparent calc(var(--lh,36px) - 1px),rgba(201,58,98,.18) 0);background-size:100% var(--lh,36px);background-position:0 calc(var(--lh,36px) * .5);background-attachment:local;scrollbar-width:thin;scrollbar-color:#e0b8c4 transparent}
.scroll:focus-visible{outline-offset:-3px}
/* kotak surat dibatasi tinggi layar; hanya isi surat yang bisa digeser, halaman tetap terkunci */
#s_letter .vis{flex:1;min-height:0;width:100%;display:flex;flex-direction:column;align-items:center}
#s_letter .paper{flex:1;min-height:0;width:100%}
#s_letter .scroll{overflow-y:auto;overscroll-behavior:contain;-webkit-overflow-scrolling:touch;touch-action:pan-y}

/* 6 tiup lilin */
#s_cake::before{content:'';position:absolute;left:50%;top:-8%;width:140%;aspect-ratio:1;transform:translateX(-50%);background:radial-gradient(closest-side,rgba(255,200,120,.35),transparent);pointer-events:none;transition:opacity 1s}
#s_cake.dark::before{opacity:0}
#s_cake .vis{flex:1;min-height:0;width:100%;display:flex;flex-direction:column}
.cakeh{position:relative;flex:1;min-height:220px;width:100%;container-type:size;display:grid;place-items:center}
.cakewrap{position:relative;width:min(100cqw,calc(100cqh * 300 / 280));height:min(100cqh,calc(100cqw * 280 / 300));animation:float 4s ease-in-out infinite}
.cakesvg{width:100%;height:100%;overflow:visible}
.flame{transform-box:fill-box;transform-origin:50% 100%;animation:flick .35s ease-in-out infinite alternate;transition:transform .3s,opacity .3s}
.cdl{cursor:pointer}
.candle.off .flame{animation:none;transform:scale(0);opacity:0}
.glow{transition:opacity .4s}
.candle.off .glow{opacity:0}
.smk{opacity:0;transform-box:fill-box;transform-origin:center}
.candle.off .smk{animation:smoke 1.6s ease-out forwards}
.cakeNum{font:italic 600 34px var(--serif);fill:#c43f74}
.cakectl{display:flex;flex-direction:column;align-items:center;gap:clamp(8px,1.6dvh,12px);width:100%}
.cakectl .btn{max-width:300px}
.lit{font:500 13px var(--sans);color:var(--mute);min-height:18px}

/* 7 pesta & kotak kado */
.halo{position:relative;display:grid;place-items:center}
.halo::before{content:'';position:absolute;width:190%;aspect-ratio:1;border-radius:50%;background:radial-gradient(closest-side,rgba(255,143,177,.4),transparent);animation:beat 2.4s infinite}
.big{position:relative;font-size:clamp(64px,12dvh,100px);line-height:1;animation:beat 1.2s infinite}
.plan{position:relative;width:100%;max-width:340px;padding:14px 18px;border:2px dashed rgba(224,85,138,.45);border-radius:10px;background:rgba(255,255,255,.6);font-size:14.5px;line-height:1.5;color:var(--text)}
.plan b{display:block;font:italic 600 20px var(--serif);color:var(--acc);margin-bottom:2px}
.hint{font-size:13px;color:var(--mute);max-width:none}
.row2{display:flex;gap:8px;justify-content:center;flex-wrap:wrap}
.cf{left:var(--x);top:var(--y);font-size:22px;animation:burst 1.8s cubic-bezier(.15,.8,.3,1) forwards}
.cf.sq{width:9px;height:14px;border-radius:2px}

.giftbox{position:relative;flex:none;width:clamp(120px,22dvh,170px);aspect-ratio:1;border:0;background:none;cursor:pointer;animation:wobble 1.8s ease-in-out infinite}
.giftbox.open{animation:none}
.giftbox span{position:absolute;display:block}
.gb-body{left:8%;right:8%;bottom:0;height:62%;border-radius:8px;background:linear-gradient(160deg,#ff9db9,#e0558a);box-shadow:0 16px 18px -8px rgba(224,85,138,.45)}
.gb-body::before{content:'';position:absolute;left:44%;width:12%;top:0;bottom:0;background:#fff3c4}
.gb-lid{left:2%;right:2%;top:22%;height:22%;border-radius:8px;background:linear-gradient(160deg,#ffb3cb,#e8648f);transform-origin:left bottom;transition:transform .8s cubic-bezier(.3,1.4,.4,1),opacity .8s .3s;z-index:2}
.gb-lid::before{content:'';position:absolute;left:44%;width:12%;top:0;bottom:0;background:#ffe9a0}
.gb-bow{left:50%;top:6%;width:60px;height:30px;margin-left:-30px;z-index:3;font-size:38px;line-height:30px;text-align:center;transition:transform .8s,opacity .6s}
.giftbox.open .gb-lid{transform:translateY(-70px) rotate(-28deg);opacity:0}
.giftbox.open .gb-bow{transform:translateY(-80px) scale(1.4);opacity:0}

/* 7a buket bunga */
.bq-wrap{gap:clamp(4px,1.2dvh,12px)}
.bq-wrap h2{font-size:clamp(28px,5.2dvh,46px);animation:fadeUp 1s ease .3s both}
.bqh{flex:1;min-height:0;width:100%;container-type:size;display:grid;place-items:center}
.bq{position:relative;width:min(100cqw,calc(100cqh * 400 / 520));height:min(100cqh,calc(100cqw * 520 / 400));transform-origin:50% 100%;animation:bqsway 6s ease-in-out 4s infinite alternate}
.bqsvg{position:absolute;inset:0;width:100%;height:100%;overflow:visible}
.stem2{fill:none;stroke:#7fae8c;stroke-width:4;stroke-linecap:round;stroke-dasharray:1;stroke-dashoffset:1;animation:draw 1.2s cubic-bezier(.4,0,.2,1) both}
.lf{fill:#78a886;transform-box:fill-box;transform-origin:50% 100%;animation:grow .8s ease-out both}
.lf.b{fill:#5f9070}
.dot{fill:#fff;fill-opacity:.9;transform-box:fill-box;transform-origin:center;animation:bloom .6s cubic-bezier(.3,1.6,.5,1) both}
.paper2{transform-box:fill-box;transform-origin:50% 100%;animation:wrapUp 1s cubic-bezier(.3,.9,.3,1) 1.9s both}
.rib{fill:none;stroke:#ecd3a0;stroke-width:9;stroke-linecap:round;stroke-dasharray:1;stroke-dashoffset:1;animation:draw .6s ease 2.5s both}
.bow{transform-box:fill-box;transform-origin:50% 50%;animation:bloom .7s cubic-bezier(.3,1.6,.5,1) 2.7s both}
.bl{position:absolute;z-index:2;aspect-ratio:1;transform:translate(-50%,-50%);border:0;background:none;padding:0;cursor:pointer}
.bl svg{display:block;width:100%;height:100%;overflow:visible;transition:transform .35s cubic-bezier(.3,1.5,.5,1)}
.bl:hover svg,.bl:focus-visible svg{transform:scale(1.07) rotate(5deg)}
.bl:active svg{transform:scale(.95)}
.bl.wig svg{animation:wig .6s ease}
.bl .pet{transform-box:fill-box;transform-origin:50% 100%;animation:petalOpen .8s cubic-bezier(.3,1.5,.5,1) both}
.bl .ctr{transform-box:fill-box;transform-origin:center;animation:bloom .6s cubic-bezier(.3,1.6,.5,1) both}
.bl.seen::after{content:'✨';position:absolute;right:-2%;top:-2%;font-size:clamp(14px,2.6dvh,22px);animation:bloom .5s cubic-bezier(.3,1.6,.5,1) both}
.bl.nudge::before{content:'';position:absolute;inset:6%;border-radius:50%;border:2px solid rgba(255,255,255,.95);animation:ripple 2s ease-out 3.6s infinite;pointer-events:none}
.bq-wrap .rc{font-size:14px;animation:fadeUp .9s ease 3.2s both}
.bfade{animation:fadeUp .9s ease 3.4s both}

/* popup kartu buket */
.pc{position:fixed;inset:0;z-index:65;display:grid;place-items:center;padding:24px;background:rgba(255,226,238,.93);animation:fadeIn .3s ease both}
.pcard{--pc:#f29bb4;position:relative;width:min(86vw,360px);max-height:82dvh;overflow:hidden;display:flex;flex-direction:column;align-items:center;gap:10px;padding:42px 30px 22px;text-align:center;background:var(--card);color:#3a1428;border-radius:120px 26px 120px 26px;box-shadow:0 0 0 7px var(--pc),0 36px 70px -22px rgba(224,85,138,.6);animation:pcIn .6s cubic-bezier(.3,1.4,.5,1) both;cursor:pointer}
.pcard.isphoto{padding:20px 20px 18px;border-radius:90px 26px 90px 26px}
.pimg{width:100%;height:clamp(170px,36dvh,300px);border-radius:70px 16px 70px 16px;overflow:hidden;background:#e9d7da}
.pimg img{width:100%;height:100%;object-fit:cover;display:block}
.ptxt{font:italic 600 clamp(21px,3.4dvh,27px)/1.35 var(--serif);color:#3a1428;max-width:20ch;padding:4px;text-wrap:balance}
.ptxt.cap{font:500 clamp(22px,3.6dvh,28px)/1.2 var(--hand);padding:2px;max-width:none}
.pcard .quiet{color:#8a6075}
.pt{left:var(--x);top:var(--y);width:10px;height:14px;border-radius:80% 0 80% 0;background:var(--c);animation:petal 1.7s ease-out forwards}

.cn{position:absolute;left:var(--x);top:var(--y);font-size:22px;animation:cannon 2.6s cubic-bezier(.2,.7,.4,1) forwards}
.cn.sq{width:9px;height:14px;border-radius:2px}
.cf.dot{width:8px;height:8px;border-radius:50%}
@keyframes cannon{0%{transform:translate(0,0) rotate(0);opacity:1}45%{transform:translate(calc(var(--dx) * .65),var(--up)) rotate(calc(var(--rot) * .5));opacity:1}100%{transform:translate(var(--dx),var(--dn)) rotate(var(--rot));opacity:0}}
@keyframes draw{to{stroke-dashoffset:0}}
@keyframes grow{from{transform:scale(0);opacity:0}to{transform:none;opacity:1}}
@keyframes bloom{from{transform:scale(0) rotate(-60deg);opacity:0}to{transform:none;opacity:1}}
@keyframes petalOpen{from{transform:scale(0);opacity:0}to{transform:none;opacity:1}}
@keyframes wrapUp{from{transform:scaleY(.15);opacity:0}to{transform:none;opacity:1}}
@keyframes bqsway{from{transform:rotate(-1.2deg)}to{transform:rotate(1.2deg)}}
@keyframes wig{0%,100%{transform:rotate(0)}25%{transform:rotate(-9deg) scale(1.08)}60%{transform:rotate(7deg) scale(1.08)}}
@keyframes petal{to{transform:translate(var(--dx),var(--dy)) rotate(var(--rot));opacity:0}}
@keyframes fadeUp{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:none}}
@keyframes fadeIn{from{opacity:0}to{opacity:1}}
@keyframes pcIn{from{opacity:0;transform:scale(.4) rotate(-14deg)}to{opacity:1;transform:none}}
@keyframes sceneIn{from{opacity:0;transform:scale(1.04)}to{opacity:1;transform:none}}
@keyframes sceneOut{to{opacity:0;transform:scale(.97)}}
@keyframes rise{to{transform:translateY(-118vh) rotate(25deg);opacity:0}}
@keyframes float{50%{transform:translateY(-8px) rotate(-1deg)}}
@keyframes spin{to{transform:rotate(360deg)}}
@keyframes ripple{from{transform:scale(.8);opacity:.9}to{transform:scale(1.7);opacity:0}}
@keyframes beat{0%,100%{transform:scale(1)}15%{transform:scale(1.12)}30%{transform:scale(1)}45%{transform:scale(1.08)}}
@keyframes hit{0%{transform:scale(1)}30%{transform:scale(.8) rotate(-8deg)}60%{transform:scale(1.2) rotate(6deg)}100%{transform:scale(1)}}
@keyframes pp{from{opacity:0;transform:scale(.88) translateY(14px)}to{opacity:1;transform:none}}
@keyframes tp{to{transform:translate(-50%,-190%) scale(1.6);opacity:0}}
@keyframes burst{to{transform:translate(var(--dx),var(--dy)) rotate(var(--rot));opacity:0}}
@keyframes blobDrift{from{transform:translate(0,0) scale(1)}to{transform:translate(9vw,-7vh) scale(1.3)}}
@keyframes drift{from{transform:translateX(-30vw) scale(var(--sc,1))}to{transform:translateX(130vw) scale(var(--sc,1))}}
@keyframes twinkle{0%,100%{opacity:.1;transform:scale(.5) rotate(0)}50%{opacity:1;transform:scale(1.2) rotate(45deg)}}
@keyframes sway{from{transform:translateX(-14px) rotate(-12deg)}to{transform:translateX(14px) rotate(12deg)}}
@keyframes fly{0%{transform:translate(-12vw,0)}20%{transform:translate(18vw,-8vh)}40%{transform:translate(40vw,6vh)}60%{transform:translate(60vw,-10vh)}80%{transform:translate(82vw,4vh)}100%{transform:translate(114vw,-6vh)}}
@keyframes flap{from{transform:scaleX(1)}to{transform:scaleX(.35)}}
@keyframes shoot{0%{opacity:0;transform:translate(0,0) rotate(-28deg)}15%{opacity:1}100%{opacity:0;transform:translate(-420px,220px) rotate(-28deg)}}
@keyframes arrowIn{from{opacity:0;transform:scale(.3) rotate(-30deg)}to{opacity:1;transform:none}}
@keyframes nudgeR{0%,100%{transform:translateX(-2px)}50%{transform:translateX(5px)}}
@keyframes flick{from{transform:scale(1,1) rotate(-3deg)}to{transform:scale(.88,1.12) rotate(3deg)}}
@keyframes smoke{0%{opacity:.7;transform:translate(0,0) scale(.6)}100%{opacity:0;transform:translate(6px,-34px) scale(2.2)}}
@keyframes wobble{0%,100%{transform:rotate(0)}20%{transform:rotate(-5deg) scale(1.04)}40%{transform:rotate(5deg) scale(1.04)}60%{transform:rotate(-3deg)}}

@media (max-height:640px){:root{--topH:54px;--disc:clamp(80px,19dvh,200px)}.btn{padding:12px 18px}.arrow{width:52px;height:52px}p{font-size:14px;line-height:1.55}}
@media (min-width:900px),(orientation:landscape) and (max-height:520px){
  .wrap.split{max-width:1040px;flex-direction:row;align-items:center;justify-content:center;gap:clamp(32px,6vw,80px);text-align:left}
  .split .txt{display:flex;flex:1;min-width:0;flex-direction:column;align-items:flex-start;gap:clamp(10px,2.2dvh,20px);max-height:100%}
  .split .txt .mus,.split .txt .cakectl{align-items:flex-start}
  .split .txt .btn,.split .txt .arrow{align-self:flex-start}
  .split .txt p,.split .txt .tries,.split .txt .lit{text-align:left}
  .split .vis{order:0;flex:1.05;min-width:0;height:100%;max-height:660px;display:flex;flex-direction:column;align-items:center;justify-content:center;position:relative}
  .split.flip .vis{order:2}
  .split .days{justify-content:flex-start}
  .split .paper{max-height:100%}
  h2{font-size:clamp(40px,7dvh,64px)}
  .step{padding-left:48px;padding-right:48px}
  :root{--disc:clamp(160px,44dvh,380px)}
}
@media (min-width:900px){.wrap:not(.split){max-width:640px}}

/* ===== Ukuran teks khusus HP: semua bagian diperkecil ===== */
@media (max-width:699px){
  :root{--topH:58px}
  .chap{font-size:11px}
  h2{font-size:clamp(25px,4.6dvh,36px);line-height:1.1}
  h2.xl{font-size:clamp(24px,5dvh,34px);line-height:1.15}
  .bq-wrap h2{font-size:clamp(23px,4.2dvh,32px)}
  p{font-size:13.5px;line-height:1.6}
  .btn{font-size:14px;padding:13px 18px}
  .quiet{font-size:13px;padding:6px}
  .note{font-size:clamp(19px,3.2dvh,24px)}
  .cap,.hint,.tries,.lit,.rc,.bq-wrap .rc{font-size:12.5px}
  .arrow{width:54px;height:54px}
  .arrow svg{width:23px;height:23px}
  .ld .lt{font-size:clamp(18px,3.2dvh,23px)}
  .ld .lp{font-size:12px}
  .paperin b{font-size:clamp(17px,2.9dvh,22px)}
  .paperin small{font-size:12px}
  .pol .cp{font-size:clamp(17px,3dvh,22px)}
  .pidx{font-size:11px}
  .days b{font-size:clamp(40px,8dvh,60px)}
  .days span{font-size:12px}
  .rtxt{font-size:clamp(22px,4.2dvh,32px);max-width:22ch}
  .rtxt.idle{font-size:clamp(16px,2.7dvh,20px)}
  .plan{font-size:13px;padding:12px 16px}
  .plan b{font-size:18px}
  .ptxt{font-size:clamp(18px,2.9dvh,22px)}
  .ptxt.cap{font-size:clamp(19px,3dvh,23px)}
  .scroll{--fs:18px;--lh:27px;padding-left:36px;padding-right:16px}
  .paper::before{left:26px}
}
@media (prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:.01ms!important;animation-delay:0s!important;animation-iteration-count:1!important;transition-duration:.01ms!important}}

/* ===== PERF: optimasi anti-lag ===== */
.blob{animation:none;will-change:auto;opacity:.45}          /* gradien besar dibuat statis */
.disc{box-shadow:0 0 0 6px rgba(255,255,255,.7),0 14px 24px -14px rgba(224,85,138,.5);will-change:transform}
.cakewrap,.bq{will-change:transform}
.flame{animation-timing-function:steps(3,end)}               /* api tidak repaint 60x/detik */
body.calm #bg *{animation-play-state:paused!important}       /* latar berhenti saat adegan berat */
body.perf #bg{display:none}                                  /* perangkat lemah: latar dimatikan */
</style>
</head>
<body class="booting">
<div id="bg" aria-hidden="true"></div>
<div class="vig" aria-hidden="true"></div>
<div class="frame" aria-hidden="true"></div>
<div id="fx" aria-hidden="true"></div>

<header class="top" id="top">
  <button class="nb inv" id="back" type="button" aria-label="Kembali ke bab sebelumnya">
    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
  </button>
  <div class="mid"><nav class="prog" id="prog" aria-label="Navigasi bab"></nav><div class="chap" id="chap" aria-live="polite"></div></div>
  <button class="nb inv" id="musFab" type="button" aria-label="Putar atau jeda lagu">🎵</button>
</header>

<!-- 0. LOADING -->
<section class="step" id="s_load"><div class="ld" role="status" aria-live="polite">
  <svg viewBox="0 0 24 24" aria-hidden="true"><path id="lpath" pathLength="100" d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
  <div class="lt" id="lt"></div>
  <div class="lp"><span id="lp">0</span>%</div>
</div></section>

<!-- 1. LAGU -->
<section class="step" id="s_music"><div class="wrap split">
  <div class="vis">
    <button class="disc" id="disc" type="button" aria-label="Putar atau jeda lagu"><span class="lab" id="discLab"></span></button>
  </div>
  <div class="txt">
    <h2 class="o1" tabindex="-1">Dengarkan lagu ini dulu</h2>
    <div class="mus o3">
      <p class="note hidden" id="musNote"></p>
      <button class="btn soft" id="musPlay" type="button">▶ Putar lagu</button>
      <div class="spslot" id="spSlot"><div id="spEmbed">Memuat pemutar…</div></div>
      <div class="tries" id="musMsg" role="status"></div>
      <button class="arrow" id="bMusic" type="button" aria-label="Mulai ceritanya" title="Mulai ceritanya"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
    </div>
  </div>
</div></section>

<!-- 2. AMPLOP -->
<section class="step" id="s_env"><div class="wrap">
  <h2 tabindex="-1">Ada surat untukmu</h2>
  <button class="env" id="env" type="button" aria-label="Buka amplop">
    <span class="back"></span>
    <span class="paperin"><b id="to"></b><small id="fromtxt"></small></span>
    <span class="front"></span><span class="flap"></span><span class="seal">♥</span>
  </button>
  <p class="cap">Ketuk segelnya untuk membuka suratnya</p>
</div></section>

<!-- 3. KENANGAN -->
<section class="step" id="s_story"><div class="wrap split">
  <div class="vis" style="width:100%">
    <button class="stack" id="stack" type="button" aria-label="Lihat foto polaroid berikutnya"></button>
    <span class="pidx" id="pidx" aria-hidden="true"></span>
  </div>
  <div class="txt">
    <h2 class="o1" tabindex="-1">Cerita kita</h2>
    <div class="days hidden o3" id="days"><b id="dd">0</b><span>hari sejak kita pertama kenal</span></div>
    <p class="o3">Ketuk polaroid untuk membuka kenangan berikutnya.</p>
    <button class="arrow o4" id="b2" type="button" aria-label="Lanjut ke harapan" title="Lanjut"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
  </div>
</div></section>

<!-- 4. HARAPAN -->
<section class="step" id="s_reasons"><div class="wrap">
  <h2 tabindex="-1">Harapanku untukmu</h2>
  <div class="rtxt" id="rtxt" role="status"></div>
  <div class="ticks" id="ticks" aria-hidden="true"></div>
  <button class="hbtn" id="hbtn" type="button" aria-label="Buka harapan berikutnya">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
  </button>
  <div class="rc" id="rc"></div>
  <button class="arrow hidden" id="b3" type="button" aria-label="Lanjut ke surat" title="Lanjut"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
</div></section>

<!-- 5. SURAT -->
<section class="step" id="s_letter"><div class="wrap split flip">
  <div class="vis" style="width:100%">
    <div class="paper"><div class="scroll" id="letter" tabindex="0" title="Ketuk untuk menampilkan semua"></div></div>
  </div>
  <div class="txt">
    <h2 class="o1" tabindex="-1">Untukmu</h2>
    <button class="quiet o3" id="skip4" type="button">Tampilkan semua</button>
    <button class="arrow hidden o4" id="b4" type="button" aria-label="Lanjut ke kue" title="Waktunya tiup lilin"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
  </div>
</div></section>

<!-- 6. TIUP LILIN -->
<section class="step" id="s_cake"><div class="wrap split">
  <div class="vis" style="width:100%">
    <div class="cakeh"><div class="cakewrap"><svg class="cakesvg" id="cakesvg" viewBox="0 0 300 280" aria-label="Kue ulang tahun dengan lilin menyala" role="img"></svg></div></div>
  </div>
  <div class="txt">
    <h2 class="o1 xl" tabindex="-1">Buat permohonan, lalu tiup lilinnya</h2>
    <div class="cakectl o3">
      <button class="btn" id="blowBtn" type="button">💨 Tiup lilin</button>
      <button class="btn soft" id="micBtn" type="button">🎤 Tiup lewat mikrofon</button>
      <div class="lit" id="litMsg" role="status"></div>
    </div>
  </div>
</div></section>

<!-- 7. PESTA & KOTAK KADO -->
<section class="step" id="s_party"><div class="wrap">
  <div class="halo"><div class="big">🎂</div></div>
  <h2 class="xl" id="pt" tabindex="-1"></h2>
  <p id="after"></p>
  <button class="giftbox" id="giftbox" type="button" aria-label="Buka kado">
    <span class="gb-body"></span><span class="gb-lid"></span><span class="gb-bow">🎀</span>
  </button>
  <p class="hint" id="giftHint">Ada kado kecil untukmu. Ketuk untuk membukanya 🎁</p>
</div></section>

<!-- 7a. BUKET BUNGA -->
<section class="step" id="s_bouquet"><div class="wrap bq-wrap">
  <h2 class="xl" tabindex="-1">Buket untukmu</h2>
  <div class="bqh"><div class="bq" id="bq"><svg class="bqsvg" id="bqsvg" viewBox="0 0 400 520" aria-hidden="true"></svg></div></div>
  <div class="rc" id="bcount" role="status"></div>
  <button class="arrow bfade" id="bNext" type="button" aria-label="Lanjut" title="Lanjut"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
</div></section>

<!-- 8. PENUTUP -->
<section class="step" id="s_final"><div class="wrap">
  <div class="halo"><div class="big">🎉</div></div>
  <h2 class="xl" tabindex="-1">Sekali lagi, selamat ulang tahun!</h2>
  <p id="afterFinal"></p>
  <div class="plan hidden" id="plan"><b>Kejutan untukmu</b><span id="plantxt"></span></div>
  <a class="btn hidden" id="wa" href="#" target="_blank" rel="noopener">Kabari <span id="wan"></span></a>
  <p class="hint hidden" id="wahint">Tekan kirim di WhatsApp supaya dia tahu kamu sudah tiup lilin 💌</p>
  <div class="row2">
    <button class="quiet" id="seeBq" type="button">Lihat buketnya lagi 💐</button>
    <button class="quiet" id="blowAgain" type="button">Tiup lilin lagi 🕯️</button>
    <button class="quiet" id="again" type="button">Ulangi dari awal</button>
  </div>
</div></section>

<!-- Popup kartu buket -->
<div class="pc hidden" id="pc" role="dialog" aria-modal="true" aria-label="Kejutan dari kelopak">
  <div class="pcard" id="pcard">
    <div class="pimg hidden" id="pimg"></div>
    <div class="ptxt" id="ptxt"></div>
    <button class="quiet" id="pclose" type="button">Tutup</button>
  </div>
</div>

<script>
const cfg = {
  demo:      {{ $J($demo) }},
  sender:    {{ $J(data_get($p, 'sender_name')    ?: ($demo ? 'Nama Pengirim'  : '')) }},
  recipient: {{ $J(data_get($p, 'recipient_name') ?: ($demo ? 'Nama Penerima' : '')) }},
  whatsapp:  {{ $J($wa) }},
  age:       {{ $J($age) }},
  emoji:     '🎂',
  wishes:    {{ $J($wishes) }},
  notes:     {{ $J($bouquetNotes) }},
  met:       {{ $J($firstMet) }},
  photos:    {{ $J($photos) }},
  bouquetPhotos: {{ $J($bouquetPhotos) }},
  letter:    {{ $J($letter) }},
  after:     {{ $J($afterBlow) }},
  plan:      {{ $J($giftPlan) }},
  songNote:  {{ $J($demo ? 'Lagu yang selalu mengingatkanku padamu.' : (string) $pick('song_note')) }},
  music:     {{ $J($music) }},
  audio:     {{ $J($audioUrl) }},
  yt:        {{ $J($ytId) }}
};

const $ = id => document.getElementById(id), rnd = (a, b) => a + Math.random() * (b - a);
const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
let LITE = innerWidth < 700 || (navigator.hardwareConcurrency || 8) <= 4 || (navigator.deviceMemory || 8) <= 4;
const N = (full, lite) => LITE ? lite : full;
const buzz = ms => { try { navigator.vibrate && navigator.vibrate(ms); } catch (e) {} };
// latar tidak perlu bergerak saat tab tersembunyi, adegan berat (kue/pesta/buket), atau perangkat lemah
const idle = () => document.hidden || document.body.classList.contains('calm') || document.body.classList.contains('perf');

/* ===== Efek ===== */
function rain(list, n) {
  if (reduce) return;
  for (let i = 0; i < n; i++) {
    const s = document.createElement('span'); s.className = 'fl'; s.textContent = list[i % list.length];
    s.style.cssText = `left:${rnd(0, 100)}%;font-size:${rnd(16, 36)}px;animation-duration:${rnd(5, 9)}s;animation-delay:${rnd(0, 2)}s`;
    $('fx').appendChild(s); setTimeout(() => s.remove(), 11500);
  }
}
const COL = ['#ff8fb1', '#ffc2d6', '#c7a8ff', '#a8d8ff', '#ffe29a', '#b5ead7'];
// meriam konfeti dari sudut bawah layar (side: -1 kiri, 1 kanan)
function cannon(side, n) {
  if (reduce || $('fx').childElementCount > N(180, 80)) return;
  const x = side < 0 ? 0 : innerWidth, y = innerHeight * .95, dir = side < 0 ? 1 : -1;
  for (let i = 0; i < n; i++) {
    const s = document.createElement('span'), up = -rnd(.35, .85) * innerHeight;
    s.className = 'cn' + (i % 3 ? '' : ' sq');
    if (i % 3) s.textContent = ['🎉', '✨', '🎊', '💖', '🎈'][i % 5]; else s.style.background = COL[i % COL.length];
    s.style.cssText += `--x:${x}px;--y:${y}px;--dx:${dir * rnd(.2, .8) * innerWidth}px;--up:${up}px;--dn:${up * rnd(.1, .45)}px;--rot:${rnd(-540, 540)}deg;animation-delay:${(i * .02).toFixed(2)}s`;
    $('fx').appendChild(s); setTimeout(() => s.remove(), 3200);
  }
}
// kembang api kecil
function firework(x, y) {
  if (reduce || $('fx').childElementCount > N(180, 80)) return;
  const n = N(22, 12), c = COL[Math.random() * COL.length | 0];
  for (let i = 0; i < n; i++) {
    const a = i / n * 6.283, d = rnd(70, 150), s = document.createElement('span');
    s.className = 'cf dot'; s.style.background = i % 3 ? c : COL[i % COL.length];
    s.style.cssText += `--x:${x}px;--y:${y}px;--dx:${Math.cos(a) * d}px;--dy:${Math.sin(a) * d}px;--rot:0deg`;
    $('fx').appendChild(s); setTimeout(() => s.remove(), 1900);
  }
}
function burst(x, y, n) {
  if (reduce) return;
  for (let i = 0; i < n; i++) {
    const s = document.createElement('span'), a = rnd(0, 6.28), d = rnd(80, 260);
    s.className = 'cf' + (i % 3 ? '' : ' sq');
    if (i % 3) s.textContent = ['🎉', '✨', '🎈', '💖'][i % 4]; else s.style.background = COL[i % COL.length];
    s.style.cssText += `--x:${x}px;--y:${y}px;--dx:${Math.cos(a) * d}px;--dy:${Math.sin(a) * d + rnd(0, 120)}px;--rot:${rnd(-540, 540)}deg`;
    $('fx').appendChild(s); setTimeout(() => s.remove(), 1900);
  }
}

/* ===== Latar pastel animatif (ringan) ===== */
(function ambient() {
  if (reduce) return;
  const bg = $('bg'), par = document.createElement('div'); par.className = 'par'; bg.appendChild(par);
  const add = (cls, css, parent) => { const s = document.createElement('span'); s.className = cls; s.style.cssText = css; (parent || bg).appendChild(s); return s; };
  ['#ffc2d6', '#d9c2ff', '#bfe3ff', '#ffe3b8', '#c9f2e1', '#ffd1e8'].slice(0, N(5, 3)).forEach(c => {
    const z = rnd(260, 460);
    add('blob', `background:radial-gradient(closest-side,${c},transparent);width:${z}px;height:${z}px;left:${rnd(-10, 80)}%;top:${rnd(-10, 80)}%;animation-duration:${rnd(16, 30)}s;animation-delay:-${rnd(0, 20)}s`, par);
  });
  for (let i = 0; i < N(3, 1); i++) { const d = rnd(70, 120); add('cloud', `top:${rnd(4, 62)}%;--sc:${rnd(.7, 1.5).toFixed(2)};animation-duration:${d}s;animation-delay:-${rnd(0, d).toFixed(1)}s`); }
  const TW = ['✦', '✧', '★', '✦'];
  for (let i = 0; i < N(10, 4); i++) { const s = add('tw', `left:${rnd(0, 98)}%;top:${rnd(0, 96)}%;font-size:${rnd(8, 20)}px;animation-duration:${rnd(2.2, 5)}s;animation-delay:-${rnd(0, 5).toFixed(1)}s`); s.textContent = TW[i % TW.length]; }
  const EM = ['🎈', '🩷', '⭐', '🦋', '🎀', '🍓', '🎁', '✨', '🫧', '🎉', '🍭', '🧁', '🐰', '🧸'];
  function floater(init) {
    if (idle() || bg.querySelectorAll('.fe').length > N(8, 4)) return;
    const d = rnd(14, 28), w = add('fe', `left:${rnd(0, 96)}%;font-size:${rnd(16, 34)}px;opacity:${rnd(.45, .85).toFixed(2)};animation-duration:${d}s;animation-delay:${init ? '-' + rnd(0, d).toFixed(1) : 0}s`);
    const i = document.createElement('i'); i.textContent = EM[Math.random() * EM.length | 0]; i.style.animationDuration = rnd(3, 6).toFixed(1) + 's'; w.appendChild(i);
    setTimeout(() => w.remove(), d * 1000 + 500);
  }
  function bubble(init) {
    if (idle() || bg.querySelectorAll('.bub').length > N(8, 4)) return;
    const d = rnd(12, 24), z = rnd(14, 60);
    const b = add('bub', `left:${rnd(0, 96)}%;width:${z}px;height:${z}px;animation-duration:${d}s;animation-delay:${init ? '-' + rnd(0, d).toFixed(1) : 0}s`);
    setTimeout(() => b.remove(), d * 1000 + 500);
  }
  for (let i = 0; i < N(5, 3); i++) floater(true);
  for (let i = 0; i < N(3, 1); i++) bubble(true);
  setInterval(() => { floater(false); if (Math.random() < .5) bubble(false); }, N(3500, 5000));
  function butterfly() {
    if (idle()) return;
    const d = rnd(14, 20), b = add('bf', `top:${rnd(18, 70)}%;animation-duration:${d}s`), i = document.createElement('i'); i.textContent = '🦋'; b.appendChild(i);
    setTimeout(() => b.remove(), d * 1000 + 300);
  }
  setTimeout(butterfly, 2500); setInterval(butterfly, 14000);
  function shoot() {
    if (idle()) return;
    const s = add('ss', `left:${rnd(45, 100)}%;top:${rnd(2, 40)}%`); setTimeout(() => s.remove(), 1400);
  }
  setTimeout(shoot, 4000); setInterval(shoot, 7000);
  if (matchMedia('(pointer:fine)').matches) addEventListener('pointermove', e => {
    par.style.transform = `translate(${((e.clientX / innerWidth) - .5) * -36}px,${((e.clientY / innerHeight) - .5) * -36}px)`;
  }, {passive: true});
})();
addEventListener('pointerdown', e => {
  if (reduce) return;
  const s = document.createElement('span'); s.className = 'tp'; s.textContent = ['💗', '🎈', '✨', '🎉', '🫧', '🎀'][Math.random() * 6 | 0];
  s.style.left = e.clientX + 'px'; s.style.top = e.clientY + 'px'; $('fx').appendChild(s); setTimeout(() => s.remove(), 900);
});

/* ===== Navigasi ===== */
const ORDER = ['music', 'env', 'story', 'reasons', 'letter', 'cake'];
const NAMES = {music: 'Lagu kita', env: 'Amplop', story: 'Kenangan', reasons: 'Harapan', letter: 'Surat', cake: 'Tiup lilin'};
let cur = null, maxIdx = 0;
ORDER.forEach((k, i) => {
  const b = document.createElement('button'); b.type = 'button'; b.className = 'seg'; b.disabled = true;
  b.setAttribute('aria-label', `Bab ${i + 1}: ${NAMES[k]}`);
  b.onclick = () => { if (i <= maxIdx && cur !== k) go(k); };
  $('prog').appendChild(b);
});
function navUI() {
  const idx = ORDER.indexOf(cur), fin = cur === 'party' || cur === 'bouquet' || cur === 'final', eff = idx >= 0 ? idx : (fin ? ORDER.length - 1 : -1);
  [...$('prog').children].forEach((b, i) => {
    b.classList.toggle('on', i === eff); b.classList.toggle('done', i < eff); b.classList.toggle('vis', i <= maxIdx);
    b.disabled = cur === 'load' || i > maxIdx;
    if (i === eff) b.setAttribute('aria-current', 'step'); else b.removeAttribute('aria-current');
  });
  $('chap').textContent = cur === 'bouquet' ? 'Buket untukmu' : (cur === 'party' || cur === 'final') ? 'Selamat ulang tahun' : (NAMES[cur] || '');
  $('back').classList.toggle('inv', !(idx > 0));
}
$('back').onclick = () => { const i = ORDER.indexOf(cur); if (i > 0) go(ORDER[i - 1]); };

function go(n) {
  const prev = cur && cur !== n ? $('s_' + cur) : null, sec = $('s_' + n);
  if (prev) { prev.classList.remove('active'); prev.classList.add('out'); setTimeout(() => prev.classList.remove('out'), reduce ? 0 : 400); }
  cur = n; document.body.classList.toggle('booting', n === 'load');
  // adegan berat: jeda animasi latar supaya konfeti/api/bunga tetap mulus
  document.body.classList.toggle('calm', n === 'cake' || n === 'party' || n === 'bouquet' || n === 'final');
  sec.classList.remove('out'); sec.classList.add('active');
  const i = ORDER.indexOf(n); if (i > maxIdx) maxIdx = i; if (n === 'party' || n === 'bouquet' || n === 'final') maxIdx = ORDER.length - 1;
  if (n !== 'bouquet') $('pc').classList.add('hidden');
  if (n !== 'letter') clearInterval(tw);
  if (n !== 'cake') stopMic();
  if (n !== 'party') clearInterval(partyIv);
  if (n === 'env') $('env').classList.remove('open');
  if (n === 'music') mountMusic();
  if (n === 'story') { showDays(); fitCaptions(); }
  if (n === 'reasons') resetR();
  if (n === 'letter') typeLetter();
  if (n === 'cake') resetCake();
  if (n === 'party') celebrate();
  if (n === 'bouquet') enterBouquet();
  navUI(); updateFab();
  const h = sec.querySelector('h2'); if (h) h.focus({preventScroll: true});
}

/* ===== 0. Loading ===== */
$('lt').textContent = `Menyiapkan sesuatu untuk ${cfg.recipient}`;
function boot() {
  const t0 = performance.now(), MIN = reduce ? 500 : 2800, path = $('lpath'); let ready = false, done = false;
  const fonts = ['italic 600 20px "Cormorant Garamond"', '500 16px Jost', '600 16px Jost', '500 20px Caveat'].map(f => (document.fonts && document.fonts.load ? document.fonts.load(f).catch(() => {}) : Promise.resolve()));
  const imgs = (cfg.photos || []).slice(0, 3).filter(p => p.url).map(p => new Promise(r => { const im = new Image(); im.onload = im.onerror = r; im.src = p.url; }));
  Promise.race([Promise.all([...fonts, ...imgs]), new Promise(r => setTimeout(r, 4500))]).then(() => { ready = true; });
  (function tick(t) {
    let p = Math.min(1, (t - t0) / MIN); p = 1 - Math.pow(1 - p, 2.2);
    const s = ready ? p : Math.min(p, .92);
    $('lp').textContent = Math.round(s * 100); path.style.strokeDashoffset = String(100 - s * 100); path.style.fillOpacity = String(Math.max(0, (s - .6) / .4) * .9);
    if (s >= 1) { if (!done) { done = true; setTimeout(() => go('music'), reduce ? 0 : 500); } return; }
    requestAnimationFrame(tick);
  })(t0);
}

/* ===== 1. Lagu: MP3 / YouTube / Spotify ===== */
const M = {api: null, ctl: null, want: false, mounting: false, plain: false, playing: false, to: 0, wt: 0, touch: 0, keep: false};
const ICO_PLAY = '▶ Putar lagu', ICO_PAUSE = '⏸ Jeda lagu';
const A = cfg.audio ? new Audio() : null, YTID = cfg.yt || null;
$('discLab').textContent = cfg.emoji;
if (cfg.songNote) { $('musNote').textContent = cfg.songNote; $('musNote').classList.remove('hidden'); }
function setPlay(on) {
  M.playing = on; $('musPlay').textContent = on ? ICO_PAUSE : ICO_PLAY; $('musFab').textContent = on ? '⏸' : '🎵';
  $('musFab').classList.toggle('on', on); $('disc').classList.toggle('playing', on);
  if (on) $('musMsg').textContent = '';
}
function updateFab() { $('musFab').classList.toggle('inv', !(M.ctl && cur && cur !== 'load' && cur !== 'music' && !M.plain)); }
function useCtl(ctl) { M.ctl = ctl; updateFab(); }

if (A || YTID) $('spSlot').classList.add('hidden');

if (A) {
  A.src = cfg.audio; A.loop = true; A.preload = 'metadata';
  A.addEventListener('play',  () => setPlay(true));
  A.addEventListener('pause', () => setPlay(false));
  A.addEventListener('error', () => { $('musMsg').textContent = 'Link lagu tidak bisa diputar. Pastikan itu link langsung ke file MP3.'; });
  useCtl({
    togglePlay() { A.paused ? A.play().catch(() => { $('musMsg').textContent = 'Ketuk tombol putar sekali lagi ya.'; }) : A.pause(); },
    play() { A.play().catch(() => {}); },
    pause() { A.pause(); }
  });
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) { if (!A.paused) { A._was = true; A.pause(); } }
    else if (A._was) { A._was = false; A.play().catch(() => {}); }
  });
}

if (YTID) {
  let yp = null;
  const host = document.createElement('div');
  host.style.cssText = 'position:fixed;left:-9999px;top:0;width:240px;height:135px;pointer-events:none';
  host.innerHTML = '<div id="ytp"></div>'; document.body.appendChild(host);
  window.onYouTubeIframeAPIReady = () => {
    yp = new window.YT.Player('ytp', {
      videoId: YTID, width: 240, height: 135,
      playerVars: {playsinline: 1, controls: 0, loop: 1, playlist: YTID, rel: 0, origin: location.origin},
      events: {
        onReady() {
          try { yp.setPlaybackQuality('tiny'); } catch (x) {} // kualitas video terendah: hemat CPU, audio tetap sama
          useCtl({ togglePlay() { yp.getPlayerState() === 1 ? yp.pauseVideo() : yp.playVideo(); }, play() { yp.playVideo(); }, pause() { yp.pauseVideo(); } });
        },
        onStateChange(e) { setPlay(e.data === 1); if (e.data === 1) { try { yp.setPlaybackQuality('tiny'); } catch (x) {} } },
        onError() { $('musMsg').textContent = 'Video ini tidak bisa diputar di sini (pemilik melarang embed). Coba link YouTube lain ya.'; }
      }
    });
  };
  const ys = document.createElement('script'); ys.src = 'https://www.youtube.com/iframe_api'; ys.async = true;
  ys.onerror = () => { $('musMsg').textContent = 'Pemutar YouTube gagal dimuat. Cek koneksi internetmu.'; };
  document.body.appendChild(ys);
  document.addEventListener('visibilitychange', () => {
    if (!yp || !yp.getPlayerState) return;
    if (document.hidden) { if (yp.getPlayerState() === 1) { yp._was = true; yp.pauseVideo(); } }
    else if (yp._was) { yp._was = false; yp.playVideo(); }
  });
}

function musicPlain() {
  if (M.ctl || M.plain) return; M.plain = true; clearTimeout(M.to); $('musPlay').classList.add('hidden');
  const slot = $('spSlot'); slot.innerHTML = '';
  const f = document.createElement('iframe'); f.src = cfg.music.src; f.title = 'Pemutar Spotify'; f.height = String(cfg.music.h); f.loading = 'eager';
  f.allow = 'autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture'; slot.appendChild(f);
  $('musMsg').textContent = 'Ketuk tombol putar pada pemutar untuk mendengarkan.'; updateFab();
}
function mountMusic() {
  if (M.ctl || M.mounting || M.plain || A || YTID) return;
  if (!M.api) { M.want = true; clearTimeout(M.to); M.to = setTimeout(() => { if (!M.ctl) musicPlain(); }, 9000); return; }
  M.mounting = true; $('spSlot').innerHTML = ''; const el = document.createElement('div'); $('spSlot').appendChild(el);
  try {
    M.api.createController(el, {uri: cfg.music.uri, width: '100%', height: cfg.music.h}, c => {
      M.ctl = c; M.mounting = false; clearTimeout(M.to); updateFab();
      c.addListener('playback_update', e => setPlay(!!(e && e.data && e.data.isPaused === false)));
    });
  } catch (e) { M.mounting = false; musicPlain(); }
}
window.onSpotifyIframeApiReady = api => { M.api = api; if (M.want) mountMusic(); };
if (!A && !YTID) { const sc = document.createElement('script'); sc.src = 'https://open.spotify.com/embed/iframe-api/v1'; sc.async = true; sc.onerror = musicPlain; document.body.appendChild(sc); }
function toggleMusic() {
  M.touch = Date.now(); M.keep = false; // pengguna sendiri yang mengatur lagu: jangan dilanjutkan otomatis
  if (M.plain) { $('musMsg').textContent = 'Ketuk tombol putar pada pemutar untuk mendengarkan.'; return; }
  if (!M.ctl) { $('musMsg').textContent = 'Pemutar sedang dimuat, coba lagi sebentar ya…'; mountMusic(); return; }
  try { M.ctl.togglePlay(); } catch (e) {}
  if (!A && !YTID) { clearTimeout(M.wt); M.wt = setTimeout(() => { if (!M.playing) $('musMsg').textContent = 'Belum berbunyi? Ketuk ▶ di pemutar Spotify sekali, lalu coba lagi.'; }, 3500); }
}
$('musPlay').onclick = toggleMusic; $('musFab').onclick = toggleMusic; $('disc').onclick = toggleMusic;
$('bMusic').onclick = () => {
  if (A && A.paused) A.play().catch(() => {});
  else if (YTID && M.ctl && !M.playing) M.ctl.togglePlay();
  go('env');
};

/* ===== 2. Amplop ===== */
$('to').textContent = `Untuk ${cfg.recipient}`; $('fromtxt').textContent = cfg.sender ? `dari ${cfg.sender}` : '';
$('env').onclick = () => {
  if ($('env').classList.contains('open')) return;
  $('env').classList.add('open'); buzz(30); rain(['💌', '🎈', '✨'], N(10, 6));
  setTimeout(() => { if (cur === 'env') go('story'); }, reduce ? 200 : 2000);
};

/* ===== 3. Cerita kita (polaroid) ===== */
const CAP = ['Awal cerita kita', 'Hari yang manis', 'Tawa kita', 'Selalu bersamamu', 'Kenangan favorit', 'Dan masih banyak lagi'];
const TAPE = ['#ffd0e0', '#d9c8ff', '#c4e4ff', '#ffe6b8', '#c9f2e1'];
let shown = 1, total = 1, flying = false;
(function buildStack() {
  const items = cfg.photos.length ? cfg.photos : ['🎁', '💌', '🎈', '📷'].map(e => ({emoji: e}));
  total = items.length;
  items.map((p, i) => [p, i]).reverse().forEach(([p, i]) => {
    const d = document.createElement('span'); d.className = 'pol'; d.style.setProperty('--r', (i === 0 ? rnd(-2, 2) : rnd(-7, 7)).toFixed(1) + 'deg');
    d.style.setProperty('--tape', TAPE[i % TAPE.length]);
    const ph = document.createElement('span'); ph.className = 'ph';
    if (p.url) { const im = new Image(); im.alt = 'Kenangan kita'; im.loading = 'lazy'; im.decoding = 'async'; im.src = p.url; im.onerror = () => { im.remove(); ph.textContent = '📷'; }; ph.appendChild(im); } else ph.textContent = p.emoji;
    const c = document.createElement('span'); c.className = 'cp'; c.textContent = p.caption || CAP[i % CAP.length];
    d.append(ph, c); $('stack').appendChild(d);
  });
  if (total > 1) $('pidx').textContent = `1 / ${total}`; else $('pidx').classList.add('hidden');
})();
function fitCaptions() {
  const phone = innerWidth < 700;
  document.querySelectorAll('#stack .cp').forEach(c => {
    const full = c.dataset.full || c.textContent; c.dataset.full = full; c.title = full; c.textContent = full;
    let fs = phone ? Math.min(22, Math.max(16, innerHeight * .03)) : Math.min(28, Math.max(18, innerHeight * .038));
    c.style.fontSize = fs + 'px';
    while (c.scrollHeight > c.clientHeight + 1 && fs > 13) { fs--; c.style.fontSize = fs + 'px'; }
    const t = Array.from(full);
    while (c.scrollHeight > c.clientHeight + 1 && t.length > 3) { t.pop(); c.textContent = t.join('').trimEnd() + '…'; }
  });
}
addEventListener('resize', () => { if (cur === 'story') fitCaptions(); if (cur === 'letter') { const el = $('letter'); if (el && el.dataset.done) fitLetter(el); } });
if (document.fonts && document.fonts.ready) document.fonts.ready.then(() => { if (cur === 'story') fitCaptions(); });
$('stack').onclick = () => {
  const st = $('stack'), t = st.lastElementChild; if (!t || flying || total < 2) return; buzz(8); flying = true;
  t.style.setProperty('--dx', (Math.random() < .5 ? -1 : 1) * rnd(140, 240) + 'px'); t.style.setProperty('--rz', rnd(-24, 24) + 'deg');
  t.classList.add('fly'); shown = shown % total + 1; $('pidx').textContent = `${shown} / ${total}`;
  setTimeout(() => { t.style.transition = 'none'; t.classList.remove('fly'); st.prepend(t); t.offsetWidth; t.style.transition = ''; flying = false; }, reduce ? 0 : 480);
};
const met = cfg.met ? new Date(cfg.met + 'T00:00:00') : null;
function showDays() {
  if (!met || isNaN(met)) return;
  $('days').classList.remove('hidden');
  const end = Math.max(0, Math.floor((Date.now() - met) / 864e5)), t0 = performance.now(), dur = reduce ? 1 : 1600;
  (function f(t) { const k = Math.min(1, (t - t0) / dur); $('dd').textContent = Math.round(end * (1 - Math.pow(1 - k, 3))).toLocaleString('id-ID'); if (k < 1) requestAnimationFrame(f); })(t0);
}
$('b2').onclick = () => go('reasons');

/* ===== 4. Harapan ===== */
let ri = 0;
function resetR() {
  ri = 0; const t = $('rtxt'); t.textContent = 'Ketuk hatinya, ada harapan yang menunggumu.'; t.classList.add('idle'); t.classList.remove('pp');
  $('rc').textContent = ''; $('b3').classList.add('hidden');
  const tk = $('ticks'); tk.innerHTML = ''; cfg.wishes.forEach(() => tk.appendChild(document.createElement('i')));
}
$('hbtn').onclick = () => {
  if (ri >= cfg.wishes.length) return;
  const t = $('rtxt'), h = $('hbtn'); t.textContent = cfg.wishes[ri++]; t.classList.remove('idle');
  t.classList.remove('pp'); h.classList.remove('hit'); void t.offsetWidth; t.classList.add('pp'); h.classList.add('hit');
  $('ticks').children[ri - 1].classList.add('on');
  $('rc').textContent = `${ri} dari ${cfg.wishes.length} harapan`; buzz(15); rain(['💗', '🎈'], N(5, 3));
  if (ri >= cfg.wishes.length) $('b3').classList.remove('hidden');
};
$('b3').onclick = () => go('letter');

/* ===== 5. Surat ===== */
let tw;
function fitLetter(el) {
  const phone = innerWidth < 700;
  const max = phone ? 18 : 27, min = phone ? 13 : 15, ratio = phone ? 1.5 : 1.5;
  for (let fs = max; fs >= min; fs--) {
    el.style.setProperty('--fs', fs + 'px');
    el.style.setProperty('--lh', Math.round(fs * ratio) + 'px');
    if (el.scrollHeight <= el.clientHeight + 1) break;
  }
}
function typeLetter() {
  clearInterval(tw);
  const el = $('letter'), chars = Array.from(cfg.letter), step = Math.max(1, Math.ceil(chars.length / 260)); let i = 0;
  el._touch = false; el.dataset.done = '';
  // text node tunggal: tiap ketukan hanya menambah potongan baru, bukan menulis ulang seluruh surat
  const node = document.createTextNode('');
  el.textContent = cfg.letter; fitLetter(el); el.textContent = ''; el.appendChild(node);
  $('b4').classList.add('hidden'); $('skip4').classList.remove('hidden');
  const fin = () => { clearInterval(tw); el.textContent = cfg.letter; el.dataset.done = '1'; el.scrollTop = 0; $('b4').classList.remove('hidden'); $('skip4').classList.add('hidden'); };
  el.onclick = fin; $('skip4').onclick = fin;
  if (!el._bound) { el.addEventListener('touchstart', () => { el._touch = true; }, {passive: true}); el._bound = true; }
  if (reduce) return fin();
  tw = setInterval(() => {
    const a = i; i += step;
    node.appendData(chars.slice(a, i).join(''));
    if (!el._touch) el.scrollTop = el.scrollHeight;
    if (i >= chars.length) fin();
  }, 30);
}
$('b4').onclick = () => go('cake');

/* ===== 6. Tiup lilin ===== */
const CK = {c: [], lit: 0, done: false, n: 5, spreading: false};
function resetCake() {
  stopMic(); CK.done = false; CK.spreading = false;
  CK.n = cfg.age ? Math.min(Math.max(cfg.age, 1), 7) : 5;
  const n = CK.n, svg = $('cakesvg'), xs = [], x0 = 98, x1 = 202;
  for (let i = 0; i < n; i++) xs.push(n === 1 ? 150 : x0 + (x1 - x0) * i / (n - 1));
  const colors = ['#ff8fb1', '#a8d8ff', '#ffe29a', '#c7a8ff', '#b5ead7', '#ffb59a', '#f29bb4'];
  let s = '';
  s += '<ellipse cx="150" cy="262" rx="136" ry="14" fill="#fff" stroke="#f3cfc4" stroke-width="2"/>';
  s += '<rect x="28" y="190" width="244" height="68" rx="16" fill="#ffc2d6"/>';
  s += '<path d="M28 206 Q44 226 60 206 Q76 228 92 206 Q108 226 124 206 Q140 228 156 206 Q172 226 188 206 Q204 228 220 206 Q236 226 252 206 L272 206 L272 190 L28 190Z" fill="#fff3f7"/>';
  s += '<rect x="54" y="132" width="192" height="64" rx="16" fill="#d9c8ff"/>';
  s += '<path d="M54 148 Q70 168 86 148 Q102 170 118 148 Q134 168 150 148 Q166 170 182 148 Q198 168 214 148 Q230 170 246 148 L246 132 L54 132Z" fill="#f5efff"/>';
  s += '<rect x="80" y="84" width="140" height="54" rx="16" fill="#fff3e6"/>';
  s += '<path d="M80 98 Q96 118 112 98 Q128 120 144 98 Q160 118 176 98 Q192 120 208 98 L220 98 L220 84 L80 84Z" fill="#ffe0ec"/>';
  [[62,230,'#fff'],[96,240,'#ffe29a'],[140,228,'#c4e4ff'],[188,242,'#fff'],[230,228,'#ffe29a'],[76,170,'#fff'],[120,176,'#ffe0ec'],[170,168,'#fff'],[216,176,'#ffe29a']].forEach(([x,y,c]) => { s += `<circle cx="${x}" cy="${y}" r="3.4" fill="${c}"/>`; });
  if (cfg.age) s += `<text class="cakeNum" x="150" y="238" text-anchor="middle">${cfg.age}</text>`;
  for (let i = 0; i < n; i++) {
    const x = xs[i].toFixed(1), col = colors[i % colors.length];
    s += `<g class="candle cdl" data-i="${i}" role="button" tabindex="0" aria-label="Lilin ${i + 1}">`
      + `<rect x="${(xs[i] - 14).toFixed(1)}" y="20" width="28" height="64" fill="transparent"/>`
      + `<rect x="${(xs[i] - 4).toFixed(1)}" y="50" width="8" height="36" rx="2" fill="${col}"/>`
      + `<path d="M${(xs[i] - 4).toFixed(1)} 60 L${(xs[i] + 4).toFixed(1)} 56 M${(xs[i] - 4).toFixed(1)} 70 L${(xs[i] + 4).toFixed(1)} 66 M${(xs[i] - 4).toFixed(1)} 80 L${(xs[i] + 4).toFixed(1)} 76" stroke="rgba(255,255,255,.7)" stroke-width="2"/>`
      + `<rect x="${(xs[i] - .8).toFixed(1)}" y="44" width="1.6" height="7" fill="#5b2a4a"/>`
      + `<g class="flame" style="animation-delay:-${(i * .09).toFixed(2)}s"><circle class="glow" cx="${x}" cy="34" r="20" fill="#ffd27a" opacity=".28"/>`
      + `<path d="M${x} 20 C${(xs[i] + 8).toFixed(1)} 30 ${(xs[i] + 7).toFixed(1)} 44 ${x} 44 C${(xs[i] - 7).toFixed(1)} 44 ${(xs[i] - 8).toFixed(1)} 30 ${x} 20Z" fill="#ffb347"/>`
      + `<path d="M${x} 29 C${(xs[i] + 4).toFixed(1)} 35 ${(xs[i] + 3.5).toFixed(1)} 43 ${x} 43 C${(xs[i] - 3.5).toFixed(1)} 43 ${(xs[i] - 4).toFixed(1)} 35 ${x} 29Z" fill="#fff6b0"/></g>`
      + `<circle class="smk" cx="${x}" cy="40" r="5" fill="#b9a9bd"/></g>`;
  }
  svg.innerHTML = s; CK.c = [];
  svg.querySelectorAll('.candle').forEach((el, i) => {
    CK.c.push({el, off: false});
    el.onclick = () => snuff(i);
    el.onkeydown = e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); snuff(i); } };
  });
  CK.lit = n; $('s_cake').classList.remove('dark');
  $('blowBtn').disabled = false; $('micBtn').disabled = false; $('micBtn').textContent = '🎤 Tiup lewat mikrofon';
  $('litMsg').textContent = `${n} lilin menyala. Pejamkan mata dan buat permohonan dulu 🤫`;
}
function snuff(i) {
  const c = CK.c[i]; if (!c || c.off || CK.done) return;
  c.off = true; c.el.classList.add('off'); CK.lit = Math.max(0, CK.lit - 1); buzz(10);
  if (CK.lit > 0) {
    $('litMsg').textContent = CK.spreading ? `Api menyebar… ${CK.lit} lilin lagi 💨` : `Tinggal ${CK.lit} lilin lagi 💨`;
  } else if (!CK.spreading) {
    finishBlow();
  }
}
function blowAll() {
  const active = CK.c.map((c, i) => [c, i]).filter(([c]) => !c.off);
  if (!active.length || CK.done || CK.spreading) return;
  CK.spreading = true;
  $('litMsg').textContent = 'Angin tiupanmu menyebar ke lilin… 💨';
  active.forEach(([c, i], k) => {
    setTimeout(() => {
      if (CK.done) return;
      snuff(i);
      if (k === active.length - 1) {
        setTimeout(() => { if (!CK.done && cur === 'cake') finishBlow(); }, reduce ? 120 : 420);
      }
    }, reduce ? 0 : k * 170);
  });
}
function finishBlow() {
  if (CK.done) return; CK.done = true; CK.spreading = false; stopMic();
  $('s_cake').classList.add('dark'); $('litMsg').textContent = 'Semoga permohonanmu terkabul ✨';
  $('blowBtn').disabled = true; $('micBtn').disabled = true;
  burst(innerWidth / 2, innerHeight * .4, N(40, 18)); firework(innerWidth * .25, innerHeight * .25); firework(innerWidth * .75, innerHeight * .22); // langsung meriah begitu lilin padam
  setTimeout(() => { if (cur === 'cake') go('party'); }, reduce ? 300 : 1500);
}
$('blowBtn').onclick = blowAll;

const MIC = {st: null, ctx: null, raf: 0};
// Lagu tidak boleh berhenti saat mikrofon dipakai. Beberapa HP menjeda media ketika mikrofon dibuka/ditutup,
// jadi bila lagu tadinya main lalu terjeda sendiri, dilanjutkan lagi (kecuali pengguna sendiri yang menjeda).
function keepMusic(was, since) {
  if (!was) return;
  [300, 1000, 2200, 4000].forEach(d => setTimeout(() => {
    if (!M.ctl || M.playing || M.touch > since) return;
    try { (M.ctl.resume || M.ctl.play || M.ctl.togglePlay).call(M.ctl); } catch (e) {}
  }, d));
}
function stopMic() {
  const had = !!MIC.st;
  cancelAnimationFrame(MIC.raf); MIC.raf = 0;
  if (MIC.st) { MIC.st.getTracks().forEach(t => t.stop()); MIC.st = null; }
  if (MIC.ctx) { try { MIC.ctx.close(); } catch (e) {} MIC.ctx = null; }
  if ($('micBtn') && !CK.done) $('micBtn').textContent = '🎤 Tiup lewat mikrofon';
  if (had && M.keep) keepMusic(true, Date.now());
}
async function startMic() {
  if (MIC.st) { stopMic(); $('litMsg').textContent = 'Mikrofon dimatikan. Ketuk "Tiup lilin" ya.'; return; }
  if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) { $('litMsg').textContent = 'Mikrofon tidak tersedia. Ketuk tombol "Tiup lilin" saja ya 💨'; return; }
  const wasPlaying = !!(M.ctl && M.playing), t0m = Date.now(); M.keep = wasPlaying; // lagu tetap diputar
  try {
    const st = await navigator.mediaDevices.getUserMedia({audio: {echoCancellation: false, noiseSuppression: false, autoGainControl: false}});
    keepMusic(wasPlaying, t0m);
    if (cur !== 'cake') { st.getTracks().forEach(t => t.stop()); return; }
    MIC.st = st; MIC.ctx = new (window.AudioContext || window.webkitAudioContext)();
    const an = MIC.ctx.createAnalyser(); an.fftSize = 1024; MIC.ctx.createMediaStreamSource(st).connect(an);
    const buf = new Uint8Array(an.fftSize); let base = 0, nb = 0, acc = 0, last = performance.now(); const t0 = last;
    $('micBtn').textContent = '🎤 Matikan mikrofon'; $('litMsg').textContent = 'Tiup ringan ke arah mikrofon 💨';
    (function loop(now) {
      if (!MIC.st) return;
      an.getByteTimeDomainData(buf); let sum = 0;
      for (let i = 0; i < buf.length; i++) { const v = (buf[i] - 128) / 128; sum += v * v; }
      const rms = Math.sqrt(sum / buf.length), dt = now - last; last = now;
      if (now - t0 < 450) { base += rms; nb++; }
      else {
        const avgBase = Math.min(base / Math.max(nb, 1), 0.045);
        const th = Math.max(avgBase + 0.035, 0.055);
        acc = rms > th ? acc + dt : Math.max(0, acc - dt * 0.6);
        if (acc > 75) { acc = 0; blowAll(); }
      }
      MIC.raf = requestAnimationFrame(loop);
    })(last);
  } catch (e) {
    keepMusic(wasPlaying, t0m);
    $('litMsg').textContent = 'Izin mikrofon tidak diberikan. Ketuk "Tiup lilin" saja 💨';
  }
}
$('micBtn').onclick = startMic;

/* ===== 7. Pesta & kotak kado ===== */
$('after').textContent = cfg.after;
$('afterFinal').textContent = cfg.after;
$('wan').textContent = cfg.sender || 'dia';
if (cfg.plan) { $('plantxt').textContent = cfg.plan; $('plan').classList.remove('hidden'); }
if (cfg.whatsapp) { $('wa').classList.remove('hidden'); $('wahint').classList.remove('hidden'); }
$('wa').addEventListener('click', () => { $('wa').href = `https://wa.me/${cfg.whatsapp}?text=${encodeURIComponent(`Aku sudah tiup lilinnya! 🎂🎉 — ${cfg.recipient}`)}`; });

let giftOpened = false, partyIv = 0;
function celebrate() {
  $('pt').textContent = cfg.age ? `Selamat ulang tahun ke-${cfg.age}, ${cfg.recipient}!` : `Selamat ulang tahun, ${cfg.recipient}!`;
  giftOpened = false; $('giftbox').classList.remove('open');
  $('giftHint').textContent = 'Ada kado kecil untukmu. Ketuk untuk membukanya 🎁';
  burst(innerWidth / 2, innerHeight * .35, N(36, 16));
  rain(['🎈', '🎉', '✨', '🎊', '💗', '🎀'], N(18, 8));
  buzz([60, 40, 60]); clearInterval(partyIv);
  // versi ringan: dua meriam konfeti, dua kembang api, satu gelombang balon
  [0, 700].forEach(t => setTimeout(() => { if (cur === 'party') { cannon(-1, N(14, 8)); cannon(1, N(14, 8)); } }, t));
  [400, 1400].forEach(t => setTimeout(() => { if (cur === 'party') firework(rnd(innerWidth * .15, innerWidth * .85), rnd(innerHeight * .12, innerHeight * .4)); }, t));
  setTimeout(() => { if (cur === 'party') rain(['🎈', '🎉', '✨', '💗'], N(14, 6)); }, 2500);
}
function openGift() {
  if (giftOpened) return; giftOpened = true; buzz(40);
  $('giftbox').classList.add('open'); $('giftHint').textContent = '✨';
  burst(innerWidth / 2, innerHeight * .5, N(30, 14)); cannon(-1, N(12, 6)); cannon(1, N(12, 6));
  setTimeout(() => { if (cur === 'party') go('bouquet'); }, reduce ? 150 : 900);
}
$('giftbox').onclick = openGift;

/* ===== 7a. Buket bunga ===== */
const NOTES = [
  'Semoga tahun ini penuh tawa dan kebahagiaan.',
  'Apa pun yang kamu impikan, aku percaya kamu bisa meraihnya.',
  'Terima kasih sudah menjadi orang yang luar biasa.',
  'Semoga semua hal baik selalu menyertaimu.',
  'Kamu alasan senyumku susah dihentikan 😳',
  'Jantungku bilang: terima kasih sudah ada di hari ini 💗'
];
let noteDeck = [];
function nextNote() {
  if (!noteDeck.length) noteDeck = NOTES.concat(cfg.notes).sort(() => Math.random() - .5);
  return noteDeck.pop();
}
const BQ = [
  {x: 200, y: 122, w: 36, c: '#f29bb4', c2: '#f9d0dc', t: 'round'},
  {x: 118, y: 176, w: 29, c: '#f6dc9a', c2: '#fff0c8', t: 'daisy'},
  {x: 282, y: 176, w: 29, c: '#cdb4f0', c2: '#e8dcf9', t: 'round'},
  {x: 160, y: 242, w: 27, c: '#ffb59a', c2: '#ffd9c9', t: 'daisy'},
  {x: 240, y: 242, w: 27, c: '#f9cfd8', c2: '#fff0f3', t: 'round'},
  {x: 74,  y: 250, w: 23, c: '#ee6a8c', c2: '#f7a3b9', t: 'round'},
  {x: 326, y: 250, w: 23, c: '#fff3e6', c2: '#f6dc9a', t: 'daisy'}
];
const bqC = {}, bqSeen = new Set(); let bqLast = null;
function bqContent(i) {
  if (bqC[i]) return bqC[i];
  const ph = (cfg.bouquetPhotos || []).filter(p => p.url);
  if (ph.length && i % 2 === 0) { const k = (i / 2) | 0, p = ph[k % ph.length]; bqC[i] = {type: 'photo', url: p.url, cap: p.caption || CAP[k % CAP.length]}; }
  else bqC[i] = {type: 'text', text: nextNote()};
  return bqC[i];
}
function petalBurst(btn, col) {
  if (reduce) return;
  const r = btn.getBoundingClientRect(), x = r.left + r.width / 2, y = r.top + r.height * .4;
  for (let i = 0; i < N(9, 5); i++) {
    const s = document.createElement('span'), a = rnd(-2.6, -.5), d = rnd(40, 150); s.className = 'pt';
    s.style.cssText = `--x:${x}px;--y:${y}px;--c:${i % 3 ? col : '#ecd3a0'};--dx:${Math.cos(a) * d + rnd(-30, 30)}px;--dy:${rnd(60, 220)}px;--rot:${rnd(-400, 400)}deg`;
    $('fx').appendChild(s); setTimeout(() => s.remove(), 1800);
  }
}
(function buildBouquet() {
  const box = $('bq'), svg = $('bqsvg'); let s = '';
  BQ.forEach((f, i) => {
    const a = Math.round(f.y + (452 - f.y) * .55), b = Math.round(f.y + (452 - f.y) * .5);
    s += `<path class="stem2" pathLength="1" d="M200 452 C200 ${a} ${f.x} ${b} ${f.x} ${f.y}" style="animation-delay:${(i * .12).toFixed(2)}s"/>`;
  });
  [[140, 330, -50], [260, 330, 50], [98, 306, -76], [302, 306, 76], [176, 300, -24], [224, 300, 24]].forEach(([x, y, r], i) => {
    s += `<g transform="translate(${x} ${y}) rotate(${r})"><path class="lf${i % 2 ? ' b' : ''}" d="M0 0 C-15 -16 -11 -44 0 -64 C11 -44 15 -16 0 0Z" style="animation-delay:${(1.1 + i * .1).toFixed(2)}s"/></g>`;
  });
  for (let i = 0; i < N(20, 10); i++) {
    const t = rnd(0, 6.28), rr = Math.sqrt(Math.random()), x = 200 + Math.cos(t) * rr * 175, y = 190 + Math.sin(t) * rr * 135;
    s += `<circle class="dot" cx="${x.toFixed(0)}" cy="${y.toFixed(0)}" r="${rnd(2, 4.2).toFixed(1)}" style="animation-delay:${(2.6 + i * .08).toFixed(2)}s"/>`;
  }
  s += `<g class="paper2"><path d="M104 336 Q150 320 205 346 L212 512 Q196 520 176 512Z" fill="#f6d5db"/><path d="M296 336 Q250 320 195 346 L188 512 Q204 520 224 512Z" fill="#ecd3a0"/><path d="M150 342 Q200 322 250 342 L226 514 Q200 522 174 514Z" fill="#fbf2e9"/><path d="M200 330 L200 516 M175 360 L186 512 M225 360 L214 512" stroke="rgba(90,30,60,.08)" stroke-width="2" fill="none"/></g>`;
  s += `<path class="rib" pathLength="1" d="M127 392 Q200 410 273 392"/><g class="bow"><path d="M200 398 C170 372 144 386 156 406 C166 420 190 410 200 398Z" fill="#f3dfb6" stroke="#c9a46a" stroke-width="2"/><path d="M200 398 C230 372 256 386 244 406 C234 420 210 410 200 398Z" fill="#f3dfb6" stroke="#c9a46a" stroke-width="2"/><path d="M198 404 Q186 432 166 452 M202 404 Q214 432 234 452" fill="none" stroke="#ecd3a0" stroke-width="6" stroke-linecap="round"/><circle cx="200" cy="399" r="9" fill="#ecd3a0" stroke="#c9a46a" stroke-width="2"/></g>`;
  svg.innerHTML = s;
  BQ.forEach((f, i) => {
    const d0 = 1.0 + i * .28; let p = '';
    if (f.t === 'round') {
      for (let j = 0; j < 6; j++) p += `<g transform="rotate(${j * 60} 50 50)"><ellipse class="pet" cx="50" cy="27" rx="15" ry="21" fill="${f.c}" style="animation-delay:${(d0 + j * .06).toFixed(2)}s"/></g>`;
      for (let j = 0; j < 6; j++) p += `<g transform="rotate(${j * 60 + 30} 50 50)"><ellipse class="pet" cx="50" cy="35" rx="10" ry="14" fill="${f.c2}" style="animation-delay:${(d0 + .4 + j * .05).toFixed(2)}s"/></g>`;
      p += `<circle class="ctr" cx="50" cy="50" r="7" fill="#f4c56a" style="animation-delay:${(d0 + .7).toFixed(2)}s"/><circle class="ctr" cx="50" cy="50" r="3" fill="#c98a2b" style="animation-delay:${(d0 + .8).toFixed(2)}s"/>`;
    } else {
      for (let j = 0; j < 12; j++) p += `<g transform="rotate(${j * 30} 50 50)"><ellipse class="pet" cx="50" cy="26" rx="6.5" ry="24" fill="${j % 2 ? f.c2 : f.c}" style="animation-delay:${(d0 + j * .04).toFixed(2)}s"/></g>`;
      p += `<circle class="ctr" cx="50" cy="50" r="11" fill="#f4c56a" stroke="#e0a63a" stroke-width="2" style="animation-delay:${(d0 + .6).toFixed(2)}s"/><circle class="ctr" cx="50" cy="50" r="4" fill="#c98a2b" style="animation-delay:${(d0 + .7).toFixed(2)}s"/>`;
    }
    const b = document.createElement('button'); b.type = 'button'; b.className = 'bl';
    b.style.cssText = `left:${(f.x / 4).toFixed(2)}%;top:${(f.y / 5.2).toFixed(2)}%;width:${f.w}%`;
    b.setAttribute('aria-label', `Bunga ${i + 1} dari ${BQ.length}, ketuk untuk membuka kejutan`);
    b.innerHTML = `<svg viewBox="0 0 100 100" aria-hidden="true">${p}</svg>`;
    b.onclick = () => openPetal(i, b); box.appendChild(b);
  });
})();
function openPetal(i, btn) {
  buzz(12); const c = bqContent(i), col = BQ[i].c, card = $('pcard'), img = $('pimg'), t = $('ptxt');
  petalBurst(btn, col);
  btn.classList.remove('wig', 'nudge'); void btn.offsetWidth; btn.classList.add('wig', 'seen');
  bqSeen.add(i); bqLast = btn;
  $('bcount').textContent = bqSeen.size >= BQ.length ? 'Semua kelopak sudah terbuka 💗' : `${bqSeen.size} dari ${BQ.length} bunga dibuka`;
  card.style.setProperty('--pc', col); img.innerHTML = ''; img.classList.add('hidden'); t.classList.remove('cap');
  card.classList.toggle('isphoto', c.type === 'photo');
  if (c.type === 'photo') {
    const im = new Image(); im.alt = 'Kenangan kita'; im.onerror = () => img.classList.add('hidden'); im.src = c.url; img.appendChild(im);
    img.classList.remove('hidden'); t.textContent = c.cap; t.classList.add('cap');
  } else t.textContent = c.text;
  $('pc').classList.remove('hidden'); $('pclose').focus({preventScroll: true});
}
function closePc() {
  if ($('pc').classList.contains('hidden')) return; $('pc').classList.add('hidden');
  if (bqLast && cur === 'bouquet') bqLast.focus({preventScroll: true});
}
$('pclose').onclick = closePc; $('pcard').onclick = closePc;
$('pc').addEventListener('click', e => { if (e.target === $('pc')) closePc(); });
addEventListener('keydown', e => { if (e.key === 'Escape') closePc(); });

function enterBouquet() {
  bqSeen.clear();
  [...$('bq').querySelectorAll('.bl')].forEach((b, i) => { b.classList.remove('seen', 'wig'); b.classList.toggle('nudge', i === 0); });
  $('bcount').textContent = 'Ketuk bunganya, tiap kelopak menyimpan kejutan kecil 🌸';
  setTimeout(() => { if (cur === 'bouquet') rain(['🌸', '✨', '💗'], N(10, 6)); }, reduce ? 0 : 2800);
}
$('bNext').onclick = () => go('final');
$('seeBq').onclick = () => go('bouquet');
$('blowAgain').onclick = () => go('cake');
$('again').onclick = () => go('env');

/* ===== Pelindung FPS: bila perangkat < 40 fps, efek otomatis diturunkan ===== */
(function fpsGuard() {
  let n = 0, t0 = 0;
  function f(t) {
    if (!t0) t0 = t; n++;
    if (t - t0 < 2000) return requestAnimationFrame(f);
    if (n / ((t - t0) / 1000) < 40) { LITE = true; document.body.classList.add('perf'); }
  }
  setTimeout(() => requestAnimationFrame(f), 1500);
})();

go('load'); boot();
</script>
</body>
</html>