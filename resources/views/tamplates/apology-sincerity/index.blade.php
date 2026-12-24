{{--
    resources/views/tamplates/apology-sincerity/index.blade.php
    Sincere Apology & Peace (slug: apology-sincerity) — v2 (background, navigasi panah, surat dipercantik)

    Halaman: 1 Loading, 2 Musik (piringan), 3 Surat pengakuan, 4 Galeri foto lucu,
             5 Game tabok, 6 Buket bunga, 7 Jawaban (tombol Tidak kabur), 8 Final

    Field form:
      recipient_name, sender_name, sender_phone, apology_reason, apology_message, promises,
      youtube_url (kosong/tidak valid = lagu default https://youtu.be/oVZg-WwgivI), tone (lucu|hangat|serius),
      slap_photo, gallery_photos, bouquet_items, meet_date
    Opsional dari controller: $replyUrl (POST JSON {reply: maafkan|butuh_waktu|bicara})
--}}
@php
    $gift = $gift ?? ($generatedWebsite ?? ($website ?? null));
    $pers = $personalization ?? data_get($gift, 'personalization');

    $rawPers = is_array($pers) ? $pers : (is_object($pers) && method_exists($pers, 'toArray') ? $pers->toArray() : []);
    $rawForm = data_get($gift, 'form_data') ?? data_get($rawPers, 'form_data') ?? data_get($gift, 'data') ?? [];
    $formArr = is_string($rawForm) ? (json_decode($rawForm, true) ?: []) : (array) $rawForm;

    // Gabungkan data personalisasi & form_data (form_data diprioritaskan jika ada)
    $data = array_merge($rawPers, $formArr);

    // Batas dinamis dari paket jika tersedia
    $pkgObj = data_get($gift, 'package') ?? data_get($gift, 'templatePackage');
    $pkgRaw = data_get($pkgObj, 'features_limit') ?? [];
    $pkgLim = is_string($pkgRaw) ? (json_decode($pkgRaw, true) ?: []) : (array) $pkgRaw;
    $maxGallery = max(1, min(6, (int) ($pkgLim['max_gallery_photos'] ?? $pkgLim['max_photos'] ?? 6)));
    $maxBouquet = max(1, min(5, (int) ($pkgLim['max_bouquet_items'] ?? 5)));
    $allowedSlapTones = is_array($pkgLim['slap_game_tones'] ?? null) ? $pkgLim['slap_game_tones'] : ['lucu'];
    $musicEnabled = array_key_exists('music', $pkgLim) ? (bool) $pkgLim['music'] : true;
    $certEnabled  = array_key_exists('certificate_download', $pkgLim) ? (bool) $pkgLim['certificate_download'] : true;

    $f = function ($k, $d = '') use ($data, $gift, $rawPers) {
        $v = data_get($data, $k);
        if ($v === null || $v === '') {
            $v = data_get($rawPers, $k);
        }
        if ($v === null || $v === '') {
            $v = data_get($gift, $k);
        }
        return ($v === null || $v === '') ? $d : $v;
    };

    $safe = fn ($u) => preg_match('~^(https?://|/)~i', (string) $u) ? $u : null;

    $toList = function ($v) {
        if (is_string($v)) {
            $decoded = json_decode($v, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
            return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $v)), fn ($x) => $x !== ''));
        }
        return is_array($v) ? array_values($v) : [];
    };

    $recipient = $f('recipient_name', $f('partner_name', 'Kamu'));
    $sender    = $f('sender_name', data_get($gift, 'user.name', 'Aku'));
    $reason    = $f('apology_reason', 'hal yang menyakitkanmu');
    $message   = $f('apology_message', 'Aku tahu kata maaf tidak langsung memperbaiki semuanya. Tapi aku ingin kamu tahu bahwa aku benar-benar menyesal, dan aku sedang belajar menjadi orang yang lebih baik untukmu.');

    $rawPromises = $f('promises', "Mendengarkan sampai selesai\nBicara dengan tenang, bukan dengan emosi\nMenepati apa yang aku katakan");
    $promises = $toList($rawPromises);
    if (!$promises) {
        $promises = ['Mendengarkan sampai selesai', 'Bicara dengan tenang, bukan dengan emosi', 'Menepati apa yang aku katakan'];
    }

    $letter = "Aku menyesal soal {$reason}. Itu salahku, tanpa pembelaan.\n\n{$message}";

    $tone  = in_array($f('tone', 'lucu'), ['lucu', 'hangat', 'serius'], true) ? $f('tone', 'lucu') : 'lucu';
    $slap  = $safe($f('slap_photo'));
    $phone = preg_replace('/\D/', '', (string) $f('sender_phone'));

    $meet = '';
    if ($f('meet_date')) {
        try {
            $meet = \Carbon\Carbon::parse($f('meet_date'))->locale('id')->translatedFormat('j F Y');
        } catch (\Throwable $e) {
            $meet = (string) $f('meet_date');
        }
    }

    $ytId = null;
    $songUrl = (string) $f('youtube_url', $f('song_url', 'https://youtu.be/oVZg-WwgivI'));
    if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/))([A-Za-z0-9_-]{11})~', $songUrl, $m)) {
        $ytId = $m[1];
    }
    $ytId = $musicEnabled ? ($ytId ?: 'oVZg-WwgivI') : null;

    $rawGallery = array_slice($toList($f('gallery_photos', [])), 0, $maxGallery);
    $gallery = [];
    foreach ($rawGallery as $idx => $g) {
        if (is_array($g)) {
            $gallery[] = [
                'url'     => $safe($g['url'] ?? $g['path'] ?? $g['value'] ?? null),
                'emoji'   => $g['emoji'] ?? '🥺',
                'caption' => $g['caption'] ?? ('Kenangan #' . ($idx + 1)),
            ];
        } elseif (is_string($g) && $g !== '') {
            $safeUrl = $safe($g);
            $gallery[] = [
                'url'     => $safeUrl,
                'emoji'   => $safeUrl ? '🥺' : $g,
                'caption' => 'Kenangan #' . ($idx + 1),
            ];
        }
    }
    if (!$gallery) {
        $gallery = [
            ['emoji' => '🥺', 'caption' => 'Muka menyesal level 100'],
            ['emoji' => '🙏', 'caption' => 'Ekspresi minta ampun'],
            ['emoji' => '🧸', 'caption' => 'Bukti aku mikirin kamu'],
        ];
    }

    $rawItems = array_slice($toList($f('bouquet_items', [])), 0, $maxBouquet);
    $items = [];
    foreach ($rawItems as $it) {
        if (is_array($it)) {
            $type = ($it['type'] ?? 'text') === 'photo' ? 'photo' : 'text';
            $val  = (string) ($it['value'] ?? $it['text'] ?? $it['url'] ?? '');
            if ($type === 'photo' && !$safe($val)) {
                $type = 'text';
            }
            if ($val !== '') {
                $items[] = ['type' => $type, 'value' => $val];
            }
        } elseif (is_string($it) && trim($it) !== '') {
            $trimVal = trim($it);
            $safeUrl = $safe($trimVal);
            $items[] = [
                'type'  => $safeUrl ? 'photo' : 'text',
                'value' => $trimVal,
            ];
        }
    }
    if (!$items) {
        $items = array_map(
            fn ($t) => ['type' => 'text', 'value' => $t],
            ['Maaf ya, aku salah.', 'Aku janji lebih peka.', 'Kamu penting banget buatku.', 'Aku nggak mau kita diem-dieman.', 'Boleh kita baikan?']
        );
    }

    $slots  = [[150, 72, 0], [88, 118, -10], [212, 118, 10], [112, 176, -6], [188, 176, 6]];
    $petals = ['#f7b6c8', '#ffd6a5', '#d8c4f0', '#fff0a8', '#bfe3d0'];

    $keys = ['musik', 'surat', 'galeri', 'game', 'bujuk', 'jawab', 'final'];
    if (!$ytId) $keys = array_diff($keys, ['musik']);
    if ($tone !== 'lucu' || !in_array($tone, $allowedSlapTones, true)) $keys = array_diff($keys, ['game']);
    if ($tone === 'serius') $keys = array_diff($keys, ['galeri']);
    $has = fn ($k) => in_array($k, $keys, true);

    $replyUrl = $replyUrl ?? '';
    $waText = urlencode("Aku sudah baca suratmu, {$sender}.");
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Surat untuk {{ $recipient }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:ital,opsz,wght@0,6..96,500;0,6..96,700;1,6..96,500&family=Caveat:wght@600&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--ruby:#b02a45;--gold:#c9a45c;--paper:#f8f5ec;--ink:#2a1b26;--serif:'Bodoni Moda',Didot,Georgia,serif;--hand:'Caveat','Bradley Hand',cursive;--sans:'Instrument Sans',system-ui,sans-serif}
body{--bg:#efe6fb;--fg:#2a1b26;--soft:#6d5a74}
body[data-k=surat]{--bg:#fde6d6;--soft:#7a5662}
body[data-k=galeri]{--bg:#ece3fa;--soft:#6d5a74}
body[data-k=game]{--bg:#f3d9df;--fg:#2a1b26;--soft:#6d4a58}
body[data-k=bujuk]{--bg:#fbe7ec;--fg:#2a1b26;--soft:#7a5662}
body[data-k=jawab]{--bg:#e3dcf0;--fg:#1a1325;--soft:#5a4f6b}
body[data-k=ttd]{--bg:#efe3d0;--fg:#2a1b26;--soft:#6b5560}
body[data-k=final]{--bg:#e4eee2;--fg:#1f2d2a;--soft:#51635a}
*{box-sizing:border-box;margin:0}
html,body{height:100%}
html{overflow:hidden;overscroll-behavior:none}
body{font:400 1rem/1.6 var(--sans);background:var(--bg);color:var(--fg);overflow:hidden;transition:color 1.2s;padding:env(safe-area-inset-top,0) 0 env(safe-area-inset-bottom,0)}
:focus-visible{outline:3px solid var(--gold);outline-offset:3px}
button{font:inherit;color:inherit;cursor:pointer}
h2{font:500 clamp(2rem,7vw,3rem)/1.05 var(--serif);letter-spacing:-.02em;text-wrap:balance}
.lead{color:var(--soft);font-size:1.1rem;max-width:34ch}
.hint{font-size:.9rem;color:var(--soft)}
.btn{min-height:52px;padding:0 32px;border-radius:999px;border:0;background:var(--fg);color:var(--bg);font-weight:600;box-shadow:0 10px 24px rgba(0,0,0,.22);transition:transform .2s,box-shadow .2s}
.btn:hover{transform:translateY(-2px)}.btn:active{transform:scale(.97)}
.link{background:none;border:0;text-decoration:underline;color:var(--soft);min-height:44px;padding:0 12px}
[hidden]{display:none!important}

/* Loader */
#loader{position:fixed;inset:0;z-index:100;background:radial-gradient(70% 50% at 80% 100%,rgba(176,42,69,.35),transparent 70%),#120c1b;color:#f5f2f7;display:flex;flex-direction:column;justify-content:space-between;padding:calc(env(safe-area-inset-top,0px) + 32px) 28px calc(env(safe-area-inset-bottom,0px) + 32px);transition:transform 1s cubic-bezier(.77,0,.18,1);overflow:hidden}
#loader.gone{transform:translateY(-100%)}
#loader{justify-content:center;align-items:center;gap:18px;text-align:center}
#loader .tag{font:italic 500 clamp(1.4rem,5vw,2rem)/1.25 var(--serif);max-width:16ch}
.lheart{width:min(170px,44vw);height:auto;overflow:visible;filter:drop-shadow(0 0 34px rgba(176,42,69,.55));animation:beatL 1.5s ease-in-out infinite}
.lheart rect{transition:y .25s linear}
@keyframes beatL{50%{transform:scale(1.07)}}
#loader .num{font:500 2.6rem/1 var(--serif);color:#f5f2f7}
#loader .num small{font-size:1.1rem;color:var(--gold);margin-left:2px}
#lmsg{font:italic 500 1.05rem var(--serif);color:#c9b6c8;min-height:1.6em}
#enter{display:block;margin:0 auto;background:var(--paper);color:#1a1325}
#loader>*{position:relative}
#loader::before{content:"";position:absolute;right:-25%;bottom:-15%;width:95vmin;height:95vmin;border-radius:50%;background:radial-gradient(circle,rgba(176,42,69,.38),transparent 65%);animation:glow 3s ease-in-out infinite alternate}
@keyframes glow{to{transform:scale(1.18);opacity:.65}}

/* Atas */
.top{position:fixed;top:calc(env(safe-area-inset-top,0px) + 14px);left:0;right:0;z-index:20;display:flex;align-items:center;justify-content:space-between;padding:0 20px;gap:12px}
.steps{display:flex;gap:6px;list-style:none;padding:0;flex:1;max-width:340px}
.steps li{flex:1;height:4px;border-radius:3px;background:var(--soft);opacity:.28;transition:opacity .4s,flex .4s}
.steps li.done{opacity:.7}.steps li.now{opacity:1;background:var(--fg);flex:1.8}
.mini{display:flex;align-items:center;gap:8px;min-height:44px;padding:0 14px;border-radius:999px;border:1px solid var(--soft);background:rgba(255,255,255,.12);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px)}
.eq{display:flex;gap:2px;align-items:flex-end;height:16px}
.eq i{width:3px;height:30%;background:var(--gold);border-radius:2px}
.playing .eq i{animation:eq .9s ease-in-out infinite alternate}
.eq i:nth-child(2){animation-delay:.2s}.eq i:nth-child(3){animation-delay:.4s}
@keyframes eq{to{height:100%}}
#yt-holder{position:fixed;width:1px;height:1px;opacity:0;pointer-events:none;left:-10px;top:-10px}

/* Babak */
.stage{position:relative;height:100%;max-width:640px;margin:0 auto;z-index:2}
.act{position:absolute;inset:0;padding:84px 24px 128px;display:flex;flex-direction:column;justify-content:center;align-items:center;text-align:center;gap:18px;opacity:0;visibility:hidden;transition:opacity .6s,visibility 0s .6s}
.act.on{opacity:1;visibility:visible;transition:opacity .6s .2s,visibility 0s}

/* Musik: piringan */
.deck{position:relative;width:min(280px,72vw);aspect-ratio:1;margin:8px 0 14px}
.vinyl{position:absolute;inset:0;border-radius:50%;display:grid;place-items:center;border:1px solid rgba(255,255,255,.12);box-shadow:0 24px 50px rgba(0,0,0,.55),0 0 80px rgba(176,42,69,.3);
 background:radial-gradient(circle,var(--ruby) 0 17%,#0b0710 18% 20%,transparent 21%),repeating-radial-gradient(circle,#1d1428 0 2px,#120b1b 3px 5px);animation:spin 5s linear infinite paused}
.vinyl::after{content:"";position:absolute;inset:0;border-radius:50%;background:conic-gradient(from 30deg,transparent 0 20%,rgba(255,255,255,.14) 25%,transparent 30% 70%,rgba(255,255,255,.1) 75%,transparent 80%)}
.vinyl b{position:relative;z-index:1;font:600 1.5rem var(--serif);color:#fbdde2}
.playing .vinyl{animation-play-state:running}
@keyframes spin{to{transform:rotate(360deg)}}
.arm{position:absolute;right:-6%;top:-4%;width:8px;height:62%;background:linear-gradient(#d8d0e3,#8b819c);border-radius:4px;transform-origin:50% 6px;transform:rotate(-28deg);transition:transform .8s ease;box-shadow:0 4px 10px rgba(0,0,0,.4)}
.arm::after{content:"";position:absolute;bottom:-8px;left:-6px;width:20px;height:14px;background:var(--gold);border-radius:3px}
.playing .arm{transform:rotate(12deg)}
.deck::before{content:"";position:absolute;inset:-6%;border-radius:50%;border:2px solid rgba(201,164,92,.55);opacity:0}
.playing .deck::before{animation:ring 2.4s ease-out infinite}
@keyframes ring{from{transform:scale(.95);opacity:.7}to{transform:scale(1.4);opacity:0}}

/* Surat: kertas bergaris + segel lilin */
.letter{position:relative;width:100%;max-width:440px;background:
  linear-gradient(90deg,transparent 46px,rgba(176,42,69,.35) 46px 47px,transparent 47px),
  repeating-linear-gradient(transparent 0 31px,rgba(110,140,190,.22) 31px 32px),
  radial-gradient(120% 90% at 0 0,#fffdf6,var(--paper) 60%,#efe6d2);
  background-position:0 0,0 14px,0 0;
  color:var(--ink);border-radius:3px 3px 10px 10px;text-align:left;box-shadow:0 2px 0 #e6dcc4,0 30px 60px rgba(0,0,0,.45),inset 0 0 40px rgba(180,140,80,.18);cursor:pointer;transform:rotate(-1.2deg)}
.letter::before,.letter::after{content:"";position:absolute;top:-10px;width:70px;height:22px;background:rgba(236,205,140,.75);box-shadow:0 2px 4px rgba(0,0,0,.2)}
.letter::before{left:-18px;transform:rotate(-38deg)}.letter::after{right:-18px;transform:rotate(38deg)}
.scroll{max-height:min(54svh,430px);overflow-y:auto;overscroll-behavior:contain;touch-action:pan-y;-webkit-overflow-scrolling:touch;padding:30px 24px 44px 62px;scrollbar-width:thin;scrollbar-color:rgba(176,42,69,.4) transparent}
.letter .to{display:block;font:600 2rem/1.1 var(--hand);color:var(--ruby);margin-bottom:6px}
#ltxt{display:block;font:italic 500 1.08rem/32px var(--serif);white-space:pre-wrap}
.typing #ltxt::after{content:"";display:inline-block;width:2px;height:1.1em;margin-left:2px;background:var(--ruby);vertical-align:-.15em;animation:blink .8s steps(1) infinite}
@keyframes blink{50%{opacity:0}}
.letter .sig{display:block;margin-top:14px;font:600 1.9rem/1 var(--hand);color:var(--ruby);text-align:right;opacity:0;transform:translateY(8px);transition:opacity .8s,transform .8s}
.letter.fin .sig{opacity:1;transform:none}
.seal{position:absolute;right:16px;bottom:-22px;width:56px;height:56px;border-radius:50%;display:grid;place-items:center;font-style:normal;font-size:1.4rem;color:#ffd9e0;background:radial-gradient(circle at 35% 30%,#e0526b,var(--ruby) 55%,#7c1730);box-shadow:0 6px 14px rgba(0,0,0,.4),inset 0 -3px 6px rgba(0,0,0,.3),inset 0 2px 3px rgba(255,255,255,.3);transform:scale(0)}
.act.on .seal{animation:stamp .6s 1.1s cubic-bezier(.3,1.6,.5,1) forwards}
@keyframes stamp{from{transform:scale(2.4) rotate(-30deg);opacity:0}to{transform:scale(1);opacity:1}}
.letter.fin .seal{animation:stamp .6s cubic-bezier(.3,1.6,.5,1) forwards,beat 2.2s 1s ease-in-out infinite}
@keyframes beat{50%{transform:scale(1.1)}}

/* Galeri: tumpukan polaroid (foto utuh, tidak ditarik) */
.pstack{--pw:min(260px,68vw,calc((100svh - 330px)*.78));position:relative;width:var(--pw);height:calc(var(--pw)*1.28);margin:6px 0 10px;cursor:pointer;-webkit-tap-highlight-color:transparent}
.pol{position:absolute;inset:0;display:flex;flex-direction:column;background:#fff;color:var(--ink);padding:3.5% 3.5% 0;border-radius:3px;box-shadow:0 14px 28px rgba(110,70,100,.25);--o:0;z-index:calc(10 - var(--o));transform:translate(calc(var(--o)*9px),calc(var(--o)*7px)) rotate(calc(var(--o)*2.4deg - 1.6deg));transition:transform .45s cubic-bezier(.3,1.3,.5,1),opacity .35s}
.pol.far{opacity:0}
.pol.out{transform:translate(6%,-118%) rotate(10deg);opacity:0;transition:transform .4s ease-in,opacity .4s}
.pol::before{content:"";position:absolute;top:-10px;left:50%;width:22%;height:18px;margin-left:-11%;background:rgba(255,226,160,.85);transform:rotate(-4deg);box-shadow:0 2px 4px rgba(0,0,0,.15)}
.pol .ph{flex:1;min-height:0;background:#f3e9f4;display:grid;place-items:center;font-size:clamp(3rem,16vw,5rem);overflow:hidden}
.pol img{width:100%;height:100%;object-fit:contain}
.pol p{flex:none;font:600 1.35rem/1.1 var(--hand);padding:.55em .2em .6em;text-align:center}

/* Game */
.face{position:relative;width:min(230px,60vw);aspect-ratio:1;border-radius:50%;border:6px solid #fff;background:#ffe3c7;display:grid;place-items:center;font-size:7rem;overflow:hidden;box-shadow:0 18px 40px rgba(42,27,38,.25);user-select:none;touch-action:manipulation;--r:0}
.face img{width:100%;height:100%;object-fit:cover}
.face::after{content:"";position:absolute;inset:0;background:#e2243f;opacity:var(--r);pointer-events:none}
.face.hit{animation:hit .35s}
@keyframes hit{20%{transform:translateX(24px) rotate(10deg)}50%{transform:translateX(-18px) rotate(-8deg)}100%{transform:none}}
.hand{position:absolute;right:-60px;top:30%;font-size:4rem;opacity:0;pointer-events:none;z-index:2}
.face.hit .hand{animation:hand .35s}
@keyframes hand{0%{opacity:1;transform:translateX(40px)}60%{opacity:1;transform:translateX(-90px) rotate(-20deg)}100%{opacity:0}}
.gw{position:relative;width:min(230px,60vw)}
#bubble{min-height:2em;font:italic 500 1.3rem var(--serif)}

/* Buket */
.bq{width:min(340px,88vw);height:auto;overflow:visible;filter:drop-shadow(0 18px 18px rgba(120,60,80,.25))}
.fl{cursor:pointer}
.fl:focus-visible ellipse,.fl:hover ellipse{stroke:var(--ruby);stroke-width:2}
#card{position:fixed;inset:0;z-index:70;background:rgba(26,19,37,.55);backdrop-filter:blur(4px);display:grid;place-items:center;padding:24px}
#card div{background:var(--paper);color:var(--ink);border-radius:8px;padding:26px;max-width:340px;width:100%;text-align:center;box-shadow:0 24px 60px rgba(0,0,0,.4);animation:rise .4s both}
#card img{width:100%;border-radius:4px;margin-bottom:12px}
#card p{font:italic 500 1.5rem/1.3 var(--serif);margin-bottom:16px}
#card button{background:var(--ink);color:var(--paper);min-height:44px;padding:0 24px;border-radius:999px;border:0}

/* Jawaban */
.ans{display:flex;flex-wrap:wrap;gap:14px;justify-content:center;align-items:center;min-height:120px}
.ans .yes{font-size:1.2rem;min-height:60px;padding:0 38px;background:linear-gradient(135deg,#d24a63,var(--ruby));color:#fff;animation:throb 2s ease-in-out infinite}
@keyframes throb{50%{box-shadow:0 0 0 12px rgba(176,42,69,.15),0 10px 24px rgba(176,42,69,.35)}}
.no{min-height:48px;padding:0 24px;border-radius:999px;border:1px solid var(--fg);background:rgba(255,255,255,.4);font-weight:600;transition:left .25s,top .25s,transform .25s}
.no.fly{position:fixed;z-index:30}
.replies{display:flex;flex-direction:column;gap:10px;width:100%;max-width:340px}
.replies button{min-height:50px;border-radius:999px;border:1px solid var(--fg);background:rgba(255,255,255,.4);font-weight:600}
.replies .main{background:var(--fg);color:var(--bg)}
#thanks{font:italic 500 1.25rem var(--serif);min-height:1.6em}

/* Final */
.recap{list-style:none;padding:0;display:grid;gap:8px;max-width:360px;text-align:left;font:500 1.05rem var(--serif);background:rgba(255,255,255,.55);padding:18px 22px;border-radius:14px;backdrop-filter:blur(6px)}
.recap li::before{content:"♥ ";color:var(--ruby)}
.fbtns{display:flex;gap:10px;flex-wrap:wrap;justify-content:center}
.fbtns .btn{min-height:48px;padding:0 22px;font-size:.95rem;display:inline-grid;place-items:center;text-decoration:none}
.fbtns .ghost{background:transparent;color:var(--fg);border:1px solid var(--fg);box-shadow:none}

/* Navigasi panah */
.nav{position:fixed;bottom:calc(env(safe-area-inset-bottom,0px) + 24px);left:0;right:0;z-index:20;display:flex;justify-content:center;align-items:center;gap:22px;pointer-events:none}
.nav>*{pointer-events:auto}
.arrow{position:relative;width:58px;height:58px;border-radius:50%;display:grid;place-items:center;border:1px solid rgba(255,255,255,.35);background:rgba(255,255,255,.16);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);color:var(--fg);box-shadow:0 8px 22px rgba(0,0,0,.2);transition:transform .25s,background .3s}
.arrow:hover{transform:scale(1.08)}.arrow:active{transform:scale(.93)}
.arrow svg{transition:transform .3s}
.arrow.fwd{width:68px;height:68px;border:0;background:linear-gradient(135deg,#e0607a,var(--ruby) 60%,#8a1d36);color:#fff;box-shadow:0 12px 28px rgba(176,42,69,.5),inset 0 1px 0 rgba(255,255,255,.35)}
.arrow.fwd::before{content:"";position:absolute;inset:-7px;border-radius:50%;border:2px solid var(--ruby);opacity:0;animation:pulse 2s ease-out infinite}
.arrow.fwd svg{animation:nudge 1.4s ease-in-out infinite}
.arrow.back:hover svg{transform:translateX(-3px)}
@keyframes pulse{from{transform:scale(.85);opacity:.7}to{transform:scale(1.25);opacity:0}}
@keyframes nudge{50%{transform:translateX(5px)}}

/* ===== Latar bertema per halaman ===== */
#scenes{position:fixed;inset:0;z-index:0;overflow:hidden;pointer-events:none}
#scenes::after{content:"";position:absolute;inset:0;opacity:.07;mix-blend-mode:multiply;background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160'%3E%3Cfilter id='n'%3E%3CfeTurbulence baseFrequency='.8' numOctaves='2'/%3E%3C/filter%3E%3Crect width='160' height='160' filter='url(%23n)'/%3E%3C/svg%3E")}
#fx{position:fixed;inset:0;z-index:1;pointer-events:none}
.sc{position:absolute;inset:0;opacity:0;visibility:hidden;transition:opacity 1s ease,visibility 0s 1s;overflow:hidden}
.sc.on{opacity:1;visibility:visible;transition:opacity 1s ease,visibility 0s}
.sc::before,.sc::after{content:"";position:absolute}

/* Musik: pagi pastel + aurora lembut */
.sc-musik{background:radial-gradient(55% 40% at 50% 38%,rgba(255,255,255,.8),transparent 70%),radial-gradient(40% 30% at 86% 10%,rgba(255,226,170,.6),transparent 70%),linear-gradient(#e9e0fa,#fbe3ee 60%,#fde8d8)}
.sc-musik::before{inset:-20%;background:radial-gradient(40% 18% at 30% 35%,rgba(170,150,255,.32),transparent 70%),radial-gradient(38% 16% at 70% 55%,rgba(255,160,200,.32),transparent 70%);filter:blur(30px);animation:aur 14s ease-in-out infinite alternate}
@keyframes aur{to{transform:translate(8%,6%) rotate(5deg) scale(1.1)}}

/* Surat: krem persik */
.sc-surat{background:radial-gradient(50% 40% at 50% 46%,rgba(255,255,255,.8),transparent 72%),linear-gradient(#fde6d6,#f8d3dc)}
.sc-surat::before{inset:0;background:radial-gradient(circle at 12% 80%,rgba(255,255,255,.8),transparent 22%),radial-gradient(circle at 90% 18%,rgba(255,236,190,.7),transparent 24%);animation:flick 6s infinite}
.sc-surat::after{inset:0;background:radial-gradient(circle,rgba(255,255,255,.8) 0 2px,transparent 3px) 0 0/36px 36px;opacity:.45}
@keyframes flick{0%,100%{opacity:1}50%{opacity:.65}}

/* Galeri: lavender pastel + lampu tali */
.sc-galeri{background:radial-gradient(60% 40% at 80% 90%,rgba(255,200,210,.55),transparent 70%),linear-gradient(180deg,#e4e6fb,#f6e1f0 55%,#fde1dc)}
.sc-galeri::before{top:6px;left:0;right:0;height:46px;background:radial-gradient(circle,#ffd27a 0 3px,rgba(255,210,122,.4) 4px,transparent 9px) 0 12px/46px 46px;animation:tw 2.4s ease-in-out infinite alternate}
.sc-galeri::after{top:-60px;left:-5%;right:-5%;height:100px;border-bottom:2px solid rgba(176,42,69,.22);border-radius:0 0 50% 50%}
@keyframes tw{from{opacity:.55}to{opacity:1}}

/* Game: sunburst berputar */
.sc-game{background:#f6d3da}
.sc-game::before{inset:-60%;background:repeating-conic-gradient(at 50% 50%,#f7c1cd 0 8deg,#fde4e9 8deg 16deg);animation:rot 70s linear infinite}
.sc-game::after{inset:0;background:radial-gradient(circle,rgba(255,255,255,.85) 0 2px,transparent 3px) 0 0/34px 34px,radial-gradient(circle at 50% 45%,rgba(255,255,255,.75),transparent 62%);opacity:.8}
@keyframes rot{to{transform:rotate(360deg)}}

/* Buket: taman pagi */
.sc-bujuk{background:linear-gradient(180deg,#fde7ee,#f9d3dd 50%,#f6e4c9)}
.sc-bujuk::before{inset:-40%;background:repeating-conic-gradient(from 0deg at 50% 50%,rgba(255,255,255,.5) 0 6deg,transparent 6deg 18deg);-webkit-mask:radial-gradient(circle at 50% 50%,#000,transparent 55%);mask:radial-gradient(circle at 50% 50%,#000,transparent 55%);animation:rot 120s linear infinite}
.sc-bujuk::after{left:-20%;right:-20%;bottom:-8%;height:34%;background:radial-gradient(60% 100% at 30% 100%,#b9dba6,transparent 70%),radial-gradient(60% 100% at 75% 100%,#9fcf8f,transparent 70%)}

/* Jawaban: langit lavender berawan */
.sc-jawab{background:radial-gradient(50% 40% at 50% 40%,rgba(255,255,255,.6),transparent 70%),linear-gradient(#d9d0ee,#f2cfe3)}
.sc-jawab::before{inset:0;background:radial-gradient(28% 8% at 20% 22%,rgba(255,255,255,.85),transparent),radial-gradient(34% 9% at 78% 32%,rgba(255,255,255,.8),transparent),radial-gradient(30% 8% at 35% 78%,rgba(255,255,255,.7),transparent);animation:drift 22s ease-in-out infinite alternate}
@keyframes drift{to{transform:translateX(9%)}}

/* Final: matahari terbit */
.sc-final{background:radial-gradient(75% 55% at 50% 100%,#ffe3a8,rgba(255,227,168,0) 70%),linear-gradient(#bcd6e8,#e4eee2)}
.sc-final::before{left:50%;bottom:-30%;width:70vmin;height:70vmin;margin-left:-35vmin;border-radius:50%;background:radial-gradient(circle,#fff6d6,#ffd98a 45%,transparent 70%);transition:transform 4s ease-out}
.sc-final.on::before{transform:translateY(-18vh)}
.sc-final::after{left:-20%;right:-20%;bottom:-6%;height:26%;background:radial-gradient(60% 100% at 25% 100%,#bfdcb4,transparent 70%),radial-gradient(60% 100% at 80% 100%,#a8cfa0,transparent 70%)}

/* Masuk bertahap */
.act.on>*{animation:rise .8s cubic-bezier(.2,.7,.2,1) both}
.act.on>*:nth-child(2){animation-delay:.12s}.act.on>*:nth-child(3){animation-delay:.24s}
.act.on>*:nth-child(4){animation-delay:.36s}.act.on>*:nth-child(5){animation-delay:.48s}.act.on>*:nth-child(n+6){animation-delay:.6s}
.act.on>h2{animation:none}
@keyframes rise{from{opacity:0;transform:translateY(26px)}}
.w{display:inline-block;white-space:nowrap}
.ch{display:inline-block;opacity:0;transform:translateY(.7em) rotate(7deg)}
.act.on .ch{animation:chin .75s cubic-bezier(.2,.8,.2,1) both;animation-delay:calc(var(--i)*38ms + .2s)}
@keyframes chin{to{opacity:1;transform:none}}
.act.on>.letter{animation:rise .9s cubic-bezier(.2,.7,.2,1) both}

/* Game: teks muncul dan layar bergetar */
.pop{position:fixed;z-index:40;font:700 2.2rem var(--serif);color:var(--ruby);pointer-events:none;text-shadow:0 2px 0 #fff;animation:pop .85s ease-out forwards;transform:translate(-50%,-50%)}
@keyframes pop{from{opacity:1;transform:translate(-50%,-50%) scale(.5) rotate(-8deg)}to{opacity:0;transform:translate(-50%,-190%) scale(1.3) rotate(6deg)}}
.shake{animation:shake .3s}
@keyframes shake{25%{transform:translate(-7px,3px)}50%{transform:translate(7px,-3px)}75%{transform:translate(-3px,2px)}}

/* Tanda tangan */
.sc-ttd{background:radial-gradient(55% 40% at 50% 40%,rgba(255,236,190,.75),transparent 70%),linear-gradient(#f3e9d6,#e6d2bd)}
.sc-ttd::before{inset:0;background:radial-gradient(circle,rgba(201,164,92,.4) 0 2px,transparent 3px) 0 0/38px 38px;opacity:.55}
.padw{position:relative;width:min(380px,100%);height:190px;background:#fffdf6;border-radius:6px;border:1px solid #e6dcc4;box-shadow:0 18px 40px rgba(42,27,38,.22),inset 0 0 30px rgba(180,140,80,.16)}
.padw i{position:absolute;left:28px;right:28px;bottom:46px;border-bottom:1.5px dashed rgba(42,27,38,.35);pointer-events:none}
#pad{position:absolute;inset:0;width:100%;height:100%;touch-action:none;cursor:crosshair}
.pl{position:absolute;left:0;right:0;bottom:14px;text-align:center;font:italic 500 .9rem var(--serif);color:#8a7a84;pointer-events:none;transition:opacity .3s}
.padw.inked .pl{opacity:0}
.btn:disabled{opacity:.4;cursor:not-allowed;transform:none}

/* Sertifikat: ukuran mengikuti layar (HP dan PC) */
.act[data-k=final]{scrollbar-width:none;overflow-y:auto;overscroll-behavior:contain;touch-action:pan-y;-webkit-overflow-scrolling:touch;justify-content:flex-start;padding:64px 14px 22px;gap:12px}
.act[data-k=final]::-webkit-scrollbar{display:none}
@media(min-width:700px){.cert{--cw:clamp(280px,calc((100svh - 190px)/1.45),600px)}}
.act[data-k=final]>:first-child{margin-top:auto}.act[data-k=final]>:last-child{margin-bottom:auto}
.cert{--cw:clamp(280px,calc((100svh - 240px)/1.45),min(92vw,600px));position:relative;flex:none;width:var(--cw);font-size:calc(var(--cw)/27.5);margin:6px 0;padding:1.7em 1.6em 1.2em;color:var(--ink);text-align:center;background:radial-gradient(120% 90% at 0 0,#fffdf6,#f8f1df 65%,#efe3c8);border:2px solid var(--gold);border-radius:4px;box-shadow:0 0 0 6px #f8f1df,0 0 0 7px var(--gold),0 24px 50px rgba(120,80,90,.25)}
.cert::before{content:"";position:absolute;inset:.5em;border:1px solid rgba(201,164,92,.7);pointer-events:none}
.co{position:absolute;width:1.25em;height:1.25em;border:2px solid var(--gold)}
.co.tl{top:.9em;left:.9em;border-right:0;border-bottom:0}.co.tr{top:.9em;right:.9em;border-left:0;border-bottom:0}
.co.bl{bottom:.9em;left:.9em;border-right:0;border-top:0}.co.br{bottom:.9em;right:.9em;border-left:0;border-top:0}
.rosette{position:relative;isolation:isolate;width:2.4em;height:2.4em;margin:0 auto .47em;border-radius:50%;display:grid;place-items:center;font-size:1.5em;color:#8a1d36;background:radial-gradient(circle at 35% 30%,#fff1b8,#e8c46a 45%,#b98a35);box-shadow:0 4px 10px rgba(120,80,20,.35),inset 0 0 0 4px rgba(255,255,255,.35),inset 0 0 0 6px rgba(150,105,30,.5)}
.rosette::before,.rosette::after{content:"";position:absolute;top:1.93em;width:.67em;height:1.17em;background:#b02a45;z-index:-1;clip-path:polygon(0 0,100% 0,100% 100%,50% 78%,0 100%)}
.rosette::before{left:.4em;transform:rotate(8deg)}.rosette::after{right:.4em;transform:rotate(-8deg)}
.cert h2{font:600 1.95em/1.1 var(--serif);margin:.25em 0 .6em;text-wrap:balance}
.cs{font:italic 500 .95em var(--serif);color:#7a5662}
.cn{display:inline-block;font:600 2.3em/1.15 var(--hand);color:var(--ruby);margin:.1em 0 .45em;padding:0 1.1em;border-bottom:1px solid rgba(201,164,92,.7)}
.cb{font-size:.95em;line-height:1.5;color:#3d2b36}
.cert .recap{background:none;padding:0;backdrop-filter:none;max-width:100%;width:fit-content;margin:.6em auto 0;gap:.25em;font:italic 500 .95em/1.35 var(--serif)}
.cstat{font:italic 500 .95em/1.4 var(--serif);color:#51635a;margin-top:.6em}
.sigs{display:flex;gap:1.1em;justify-content:center;align-items:flex-end;margin-top:.9em}
.sgb{flex:1;max-width:12em;min-width:0}
.sgb .line{height:3.4em;display:grid;place-items:end center;border-bottom:1px solid var(--ink);padding-bottom:.1em}
.sg{font:600 1.7em/1 var(--hand)}
.sgb img{max-width:100%;max-height:3.2em;object-fit:contain}
.sgb small{display:block;font-size:.75em;color:#7a5662;margin-top:.3em}
.cd{font-size:.78em;line-height:1.4;color:#7a5662;margin-top:.8em}

/* Penyesuaian tema soft */
#loader{background:radial-gradient(70% 50% at 80% 100%,rgba(255,170,200,.5),transparent 70%),linear-gradient(#f3eafd,#fde3ec);color:#2a1b26}
#loader::before{background:radial-gradient(circle,rgba(255,150,190,.4),transparent 65%)}
#loader .num{color:#2a1b26}#lmsg{color:#7a5662}
#enter{background:#2a1b26;color:#fff}
.mini{background:rgba(255,255,255,.6)}
.arrow{background:rgba(255,255,255,.65);border-color:rgba(42,27,38,.12)}
.padw{height:min(190px,28svh)}
.btn.wa{background:#25a55a;color:#fff;text-decoration:none}

@media(prefers-reduced-motion:reduce){*{animation:none!important}.ch{opacity:1!important;transform:none!important}.seal{transform:none!important}#loader,.act,.act.on,.arm,.sc{transition-duration:.01s!important;transition-delay:0s!important}}
</style>
</head>
<body data-k="musik">

{{-- 1. Loading --}}
<div id="loader" role="status" aria-live="polite">
  <svg class="lheart" viewBox="0 0 100 90" aria-hidden="true">
    <defs>
      <linearGradient id="hg" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f06a85"/><stop offset="1" stop-color="#8a1d36"/></linearGradient>
      <clipPath id="hc"><path d="M50 84C14 56 4 38 4 24C4 11 14 4 26 4C36 4 46 10 50 20C54 10 64 4 74 4C86 4 96 11 96 24C96 38 86 56 50 84Z"/></clipPath>
    </defs>
    <path d="M50 84C14 56 4 38 4 24C4 11 14 4 26 4C36 4 46 10 50 20C54 10 64 4 74 4C86 4 96 11 96 24C96 38 86 56 50 84Z" fill="rgba(255,255,255,.65)" stroke="#c9a45c" stroke-width="1.5"/>
    <g clip-path="url(#hc)"><rect id="fill" x="0" y="90" width="100" height="90" fill="url(#hg)"/></g>
  </svg>
  <div class="tag">Sebuah surat sedang disiapkan untuk {{ $recipient }}</div>
  <div class="num"><span id="num">0</span><small>%</small></div>
  <p id="lmsg">Merangkai kata maaf…</p>
</div>

<div id="scenes" aria-hidden="true">
  @foreach (['musik','surat','galeri','game','bujuk','jawab','ttd','final'] as $sc)<div class="sc sc-{{ $sc }}" data-k="{{ $sc }}"></div>@endforeach
</div>
<canvas id="fx" aria-hidden="true"></canvas>

<div class="top">
  <ol class="steps" id="steps" aria-label="Halaman"></ol>
  @if ($ytId)
    <button class="mini" id="mini" type="button" aria-label="Putar atau jeda lagu" hidden>
      <span class="eq" aria-hidden="true"><i></i><i></i><i></i></span><span id="miniTxt">Lagu</span>
    </button>
    <div id="yt-holder"><div id="yt-player"></div></div>
  @endif
</div>

<main class="stage" id="stage">

@if ($has('musik'))
{{-- 2. Musik --}}
<section class="act" data-k="musik" aria-label="Musik">
  <h2>Putar lagu ini dulu</h2>
  <div class="deck"><div class="vinyl"><b>{{ mb_substr($sender, 0, 1) }}</b></div><div class="arm"></div></div>
  <button class="btn" id="play" type="button">Putar lagu</button>
  <p class="lead">Lagu ini menemani surat dari {{ $sender }}.</p>
</section>
@endif

{{-- 3. Surat pengakuan --}}
<section class="act" data-k="surat" aria-label="Surat pengakuan">
  <div class="letter" id="letter">
    <div class="scroll" id="scroll">
      <span class="to">{{ $recipient }},</span><span id="ltxt"></span><span class="sig">{{ $sender }}</span>
    </div>
    <i class="seal" aria-hidden="true">♥</i>
  </div>
  <p class="hint">Ketuk surat untuk menampilkan semuanya.</p>
</section>

@if ($has('galeri'))
{{-- 4. Galeri --}}
<section class="act" data-k="galeri" aria-label="Galeri">
  <h2>Bukti aku menyesal</h2>
  <div class="pstack" id="pstack" role="button" tabindex="0" aria-label="Foto berikutnya">
    @foreach ($gallery as $g)
      @php
        $gUrl     = $g['url'] ?? null;
        $gEmoji   = $g['emoji'] ?? '🥺';
        $gCaption = $g['caption'] ?? 'Kenangan';
      @endphp
      <figure class="pol"><div class="ph">
        @if ($gUrl) <img src="{{ $gUrl }}" alt="{{ $gCaption }}" loading="lazy">
        @else {{ $gEmoji }} @endif
      </div><p>{{ $gCaption }}</p></figure>
    @endforeach
  </div>
  <p class="hint" id="pcnt"></p>
</section>
@endif

@if ($has('game'))
{{-- 5. Game tabok --}}
<section class="act" data-k="game" aria-label="Game tabok">
  <h2>Hukum aku</h2>
  <p class="lead">Ketuk muka {{ $sender }} sampai kamu puas.</p>
  <div class="gw"><button class="face" id="face" type="button" aria-label="Tabok">
    @if ($slap)<img src="{{ $slap }}" alt="" onerror="this.hidden=true;this.nextElementSibling.hidden=false">@endif
    <span @if ($slap) hidden @endif>😣</span><i class="hand" aria-hidden="true">🖐️</i></button></div>
  <div id="bubble" aria-live="polite"></div>
  <p class="hint" id="cnt">Tabokan: 0</p>
  <button class="link" id="skip" type="button">Lewati</button>
</section>
@endif

{{-- 6. Buket bunga --}}
<section class="act" data-k="bujuk" aria-label="Buket bunga">
  <h2>Buket buat kamu</h2>
  <p class="hint">Ketuk bunganya, ada pesan maaf di dalamnya.</p>
  <svg class="bq" viewBox="0 0 300 370" role="group" aria-label="Buket bunga">
    @foreach ($items as $i => $it)
      @php [$x, $y] = $slots[$i] ?? [150, 120, 0]; @endphp
      <path d="M{{ $x }} {{ $y }} Q{{ ($x + 150) / 2 }} {{ $y + 70 }} 150 240" stroke="#6f9a5a" stroke-width="4" fill="none" stroke-linecap="round"/>
    @endforeach
    <ellipse cx="108" cy="215" rx="20" ry="9" fill="#8fbf78" transform="rotate(-30 108 215)"/>
    <ellipse cx="192" cy="215" rx="20" ry="9" fill="#8fbf78" transform="rotate(30 192 215)"/>
    <path d="M60 205Q150 188 240 205L168 352Q150 362 132 352Z" fill="#f9d3dd" stroke="#e8a2b6" stroke-width="2"/>
    <path d="M150 215L138 350M150 215L162 350" stroke="#e8a2b6" stroke-width="1.5" fill="none"/>
    <ellipse cx="150" cy="232" rx="18" ry="9" fill="#b02a45"/><circle cx="150" cy="232" r="6" fill="#d24a63"/>
    <path d="M138 234Q112 252 120 270M162 234Q188 252 180 270" stroke="#b02a45" stroke-width="5" fill="none" stroke-linecap="round"/>
    @foreach ($items as $i => $it)
      @php
        [$x, $y, $rot] = $slots[$i] ?? [150, 120, 0];
        $isPhoto = ($it['type'] ?? 'text') === 'photo' && $safe($it['value'] ?? null);
        $val = $it['value'] ?? '';
      @endphp
      <g class="fl" tabindex="0" role="button" aria-label="Buka pesan bunga {{ $i + 1 }}" data-type="{{ $isPhoto ? 'photo' : 'text' }}" data-val="{{ $val }}" transform="translate({{ $x }} {{ $y }}) rotate({{ $rot }})">
        <g transform="scale(.78)">
          @for ($p = 0; $p < 8; $p++)
            <ellipse cx="0" cy="-27" rx="14" ry="25" fill="{{ $petals[$i % 5] }}" stroke="rgba(0,0,0,.08)" transform="rotate({{ $p * 45 }})"/>
          @endfor
          <circle r="21" fill="#fff8e8"/>
          @if ($isPhoto)
            <clipPath id="cp{{ $i }}"><circle r="19"/></clipPath>
            <image href="{{ $val }}" x="-19" y="-19" width="38" height="38" preserveAspectRatio="xMidYMid slice" clip-path="url(#cp{{ $i }})"/>
          @else
            <text text-anchor="middle" y="7" font-size="20">💗</text>
          @endif
        </g>
      </g>
    @endforeach
  </svg>
  <p class="lead">Buket aslinya menunggumu{{ $meet ? ' pada ' . $meet : ' saat kita bertemu' }}.</p>
</section>
<div id="card" hidden><div><span id="cardBody"></span><button type="button" id="cardClose">Tutup</button></div></div>

{{-- 7. Jawaban --}}
<section class="act" data-k="jawab" aria-label="Jawaban">
  <h2>Maafin aku?</h2>
  @if ($tone === 'lucu')
    <div class="ans" id="ans">
      <button class="btn yes" type="button" data-r="maafkan">Ya, aku maafin</button>
      <button class="no" id="no" type="button" data-r="butuh_waktu">Tidak</button>
    </div>
    <button class="link" type="button" data-r="butuh_waktu" id="alt">Aku butuh waktu dulu</button>
  @else
    <div class="replies" id="ans">
      <button class="main" type="button" data-r="maafkan">Aku maafkan kamu</button>
      <button type="button" data-r="butuh_waktu">Aku butuh waktu</button>
      <button type="button" data-r="bicara">Ayo kita bicara</button>
    </div>
  @endif
  <div id="thanks" aria-live="polite"></div>
</section>

{{-- 8. Tanda tangan (hanya jika dimaafkan) --}}
<section class="act" data-k="ttd" aria-label="Tanda tangan">
  <h2>Tanda tangan dulu</h2>
  <p class="lead">Tanda tangani di sini untuk meresmikan maafmu.</p>
  <div class="padw" id="padw"><canvas id="pad" aria-label="Kolom tanda tangan"></canvas><i></i><span class="pl">Tanda tangan di sini</span></div>
  <div class="fbtns">
    <button class="btn ghost" id="padClear" type="button">Hapus</button>
    <button class="btn" id="padOk" type="button" disabled>Tanda tangani</button>
  </div>
</section>

{{-- 9. Sertifikat permohonan maaf (final) --}}
<section class="act" data-k="final" aria-label="Sertifikat permohonan maaf">
  <div class="cert" id="cert">
    <i class="co tl"></i><i class="co tr"></i><i class="co bl"></i><i class="co br"></i>
    <div class="rosette" aria-hidden="true">♥</div>
    <h2>Sertifikat Permohonan Maaf</h2>
    <p class="cs">diberikan dengan tulus kepada</p>
    <p class="cn">{{ $recipient }}</p>
    <p class="cb">{{ $sender }} menyatakan penyesalan atas {{ $reason }}, dan berjanji untuk:</p>
    <ul class="recap" aria-label="Janji">@foreach ($promises as $p)<li>{{ $p }}</li>@endforeach</ul>
    <p class="cstat" id="cstat"></p>
    <div class="sigs">
      <div class="sgb"><div class="line"><span class="sg">{{ $sender }}</span></div><small>Yang meminta maaf</small></div>
      <div class="sgb" id="sigR" hidden><div class="line"><img id="sigImg" alt="Tanda tangan {{ $recipient }}"></div><small>{{ $recipient }}</small></div>
    </div>
    <p class="cd"><span id="cdate"></span>@if ($meet)<br>Sampai ketemu {{ $meet }}@endif</p>
  </div>
  <div class="fbtns">
    @if ($phone)
      <a class="btn wa" id="wa" href="https://wa.me/{{ $phone }}?text={{ $waText }}" target="_blank" rel="noopener">Balas lewat WhatsApp</a>
    @endif
    @if ($certEnabled)
      <button class="btn ghost" id="save" type="button">Simpan sertifikat</button>
    @endif
    <button class="btn ghost" id="again" type="button">Putar ulang</button>
  </div>
</section>
</main>

<div class="nav">
  <button class="arrow back" id="back" type="button" aria-label="Kembali" hidden>
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
  </button>
  <button class="arrow fwd" id="next" type="button" aria-label="Lanjut" hidden>
    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6"/></svg>
  </button>
</div>

<script>
var FX=(function(){
  var reduce=matchMedia('(prefers-reduced-motion: reduce)').matches;
  function toggle(k){document.querySelectorAll('.sc').forEach(function(s){s.classList.toggle('on',s.dataset.k===k)})}
  if(reduce)return {scene:toggle,slap:function(){},hearts:function(){}};
  var cv=document.getElementById('fx'),c=cv.getContext('2d'),W=0,H=0,R=Math.random;
  var LITE=(navigator.hardwareConcurrency||4)<=4||innerWidth<700;
  var Q=LITE?.5:1,P=[],mode='',last=0,bloomT=-1,acc=0,fr=0,cleared=false;
  function size(){W=innerWidth;H=innerHeight;cv.width=W;cv.height=H}
  addEventListener('resize',size);size();

  var MODES={musik:[['star',50],['note',5]],surat:[['ember',26]],galeri:[['bokeh',7]],game:[],bujuk:[['petal',16]],jawab:[['heart',10]],ttd:[['spark',14]],final:[['spark',24]]};
  var PET=['#ffb3c7','#ffd9e2','#ffffff','#ffc9a8'],CONF=['#b02a45','#c9a45c','#f7b6c8','#8fbf78','#8ea6d6','#ffffff'],BOK=['255,180,200','200,170,255','255,215,160'];
  function pick(a){return a[R()*a.length|0]}

  var GC={},BS={};
  function glyph(ch,s,col){s=Math.round(s/4)*4;var key=ch+s+col,g=GC[key];if(g)return g;
    g=document.createElement('canvas');g.width=g.height=Math.ceil(s*1.6);var x=g.getContext('2d');
    x.font=s+'px serif';x.textAlign='center';x.textBaseline='middle';x.fillStyle=col||'#000';x.fillText(ch,g.width/2,g.height/2);return GC[key]=g}
  function bok(col){var g=BS[col];if(g)return g;g=document.createElement('canvas');g.width=g.height=128;
    var x=g.getContext('2d'),r=x.createRadialGradient(64,64,0,64,64,64);r.addColorStop(0,'rgba('+col+',.3)');r.addColorStop(1,'rgba('+col+',0)');x.fillStyle=r;x.fillRect(0,0,128,128);return BS[col]=g}

  function mk(k,init){
    var p={k:k,x:R()*W,y:R()*H,vx:0,vy:0,s:1,r:R()*6.28,vr:0,ph:R()*6.28,f:0};
    if(k==='star'){p.s=.5+R()*1.2}
    else if(k==='note'){p.y=init?R()*H:H+20;p.vy=-(.3+R()*.4);p.s=18+R()*16;p.ch=pick(['♪','♫','♩'])}
    else if(k==='ember'){p.y=init?R()*H:H+10;p.vy=-(.3+R()*.7);p.vx=(R()-.5)*.2;p.s=1+R()*2}
    else if(k==='bokeh'){p.s=40+R()*60;p.vx=(R()-.5)*.15;p.vy=(R()-.5)*.1;p.col=pick(BOK)}
    else if(k==='petal'){p.y=init?R()*H:-20;p.vy=.5+R()*.9;p.vx=.2+R()*.4;p.s=6+R()*6;p.vr=(R()-.5)*.06;p.col=pick(PET)}
    else if(k==='heart'){p.y=init?R()*H:H+20;p.vy=-(.4+R()*.7);p.s=16+R()*14;p.col=pick(['#b02a45','#e0607a','#f7b6c8'])}
    else if(k==='spark'){p.y=init?R()*H:H+10;p.vy=-(.1+R()*.25);p.s=3+R()*4}
    return p;
  }
  function spawnAmbient(){(MODES[mode]||[]).forEach(function(m){var n=Math.round(m[1]*Q);for(var i=0;i<n;i++)P.push(mk(m[0],true))})}
  function burst(n,x,y,fn){n=Math.round(n*Math.max(.35,Q));for(var i=0;i<n;i++){var p=fn();p.x=x;p.y=y;p.f=1;P.push(p)}}

  function step(p,dt,t){
    var k=p.k,a=p.out?(p.f-=dt/700):(p.f=Math.min(1,p.f+dt/900));
    if(a<=0){p.dead=1;return}
    if(k==='star'){c.globalAlpha=a*(.35+.65*Math.abs(Math.sin(t/900+p.ph)));c.fillStyle='#d9a7c7';c.fillRect(p.x,p.y,p.s*2,p.s*2);return}
    var q=dt/16;
    p.y+=p.vy*q;p.x+=(p.vx+(p.life?0:Math.sin(t/1200+p.ph)*.25))*q;p.r+=p.vr*q;
    if(p.g)p.vy+=p.g*q;
    if(p.life!==undefined){p.life-=dt;if(p.life<=0){p.dead=1;return}a*=Math.min(1,p.life/400)}
    var gl;
    if(k==='note'){c.globalAlpha=a*.55;gl=glyph(p.ch,p.s,'#c9a45c');c.drawImage(gl,p.x,p.y)}
    else if(k==='ember'){c.globalAlpha=a*Math.min(1,p.y/H*2);c.fillStyle='#f0a07a';c.fillRect(p.x,p.y,p.s*1.6,p.s*1.6)}
    else if(k==='bokeh'){c.globalAlpha=a;c.drawImage(bok(p.col),p.x-p.s,p.y-p.s,p.s*2,p.s*2);
      if(p.x<-p.s)p.x=W+p.s;if(p.x>W+p.s)p.x=-p.s;if(p.y<-p.s)p.y=H+p.s;if(p.y>H+p.s)p.y=-p.s}
    else if(k==='petal'){c.globalAlpha=a;c.save();c.translate(p.x,p.y);c.rotate(p.r);c.fillStyle=p.col;c.fillRect(-p.s,-p.s*.5,p.s*2,p.s);c.restore()}
    else if(k==='heart'){c.globalAlpha=a*.6;gl=glyph('♥',p.s,p.col);c.drawImage(gl,p.x,p.y)}
    else if(k==='spark'){c.globalAlpha=a*(.3+.7*Math.abs(Math.sin(t/500+p.ph)));c.fillStyle='#e8c46a';c.fillRect(p.x,p.y,p.s,p.s)}
    else if(k==='conf'){c.globalAlpha=a;c.save();c.translate(p.x,p.y);c.rotate(p.r);c.fillStyle=p.col;c.fillRect(-p.s/2,-p.s,p.s,p.s*1.8);c.restore()}
    else if(k==='em'){c.globalAlpha=a;gl=glyph(p.ch,p.s,'#000');c.drawImage(gl,p.x-gl.width/2,p.y-gl.height/2)}
    if(!p.life&&!p.out&&(p.y<-60||p.y>H+60)&&k!=='bokeh'){var n=mk(k,false);n.f=1;Object.assign(p,n)}
  }

  var fl=[].slice.call(document.querySelectorAll('.fl')).map(function(g){
    var m=/translate\(([-\d.]+) ([-\d.]+)\) rotate\(([-\d.]+)\)/.exec(g.getAttribute('transform')||'');
    return m?{g:g,x:+m[1],y:+m[2],r:+m[3]}:null}).filter(Boolean);
  function ob(x){var c1=1.70158,c3=c1+1;return 1+c3*Math.pow(x-1,3)+c1*Math.pow(x-1,2)}
  function tf(o,s){o.g.setAttribute('transform','translate('+o.x+' '+o.y+') rotate('+o.r+') scale('+s+')')}
  fl.forEach(function(o){tf(o,0)});
  function flowers(t){
    if(bloomT<0)return;var done=true;
    fl.forEach(function(o,i){var x=(t-bloomT-i*160)/700;if(x<1)done=false;tf(o,x<=0?0:ob(Math.min(1,x)))});
    if(done)bloomT=-1;
  }

  function degrade(){Q=Q>.3?Q*.5:0;P=P.filter(function(p){return p.life});spawnAmbient()}
  function frame(ts){
    requestAnimationFrame(frame);
    if(document.hidden){last=ts;return}
    var dt=Math.min(40,ts-last||16);last=ts;
    acc+=dt;if(++fr===90){var avg=acc/90;acc=0;fr=0;if(avg>26&&Q>0)degrade()}
    if(mode==='bujuk')flowers(ts);
    if(!P.length){if(!cleared){c.clearRect(0,0,W,H);cleared=true}return}
    cleared=false;c.clearRect(0,0,W,H);
    for(var i=P.length-1;i>=0;i--){step(P[i],dt,ts);if(P[i].dead)P.splice(i,1)}
    c.globalAlpha=1;
  }
  requestAnimationFrame(frame);

  return {
    scene:function(k){
      toggle(k);
      if(k===mode)return;
      mode=k;P.forEach(function(p){if(!p.life)p.out=1});
      spawnAmbient();
      if(k==='bujuk')bloomT=performance.now()+250;
      if(k==='final')setTimeout(function(){burst(70,W/2,H*.62,function(){var a=-Math.PI/2+(R()-.5)*1.6,v=7+R()*9;return {k:'conf',vx:Math.cos(a)*v,vy:Math.sin(a)*v,g:.28,s:6+R()*5,r:R()*6,vr:(R()-.5)*.3,col:pick(CONF),ph:0,life:2600}})},600);
    },
    slap:function(el){
      var b=el.getBoundingClientRect(),x=b.left+b.width/2,y=b.top+b.height/2;
      burst(8,x,y,function(){var a=R()*6.28,v=3+R()*5;return {k:'em',ch:pick(['⭐','💥','✨']),s:24+R()*12,vx:Math.cos(a)*v,vy:Math.sin(a)*v-2,g:.22,r:0,vr:0,ph:0,life:900+R()*400}});
      var s=document.createElement('span');s.className='pop';s.textContent=pick(['PLAK!','PLETAK!','AWW!','DUAK!']);s.style.left=(x+(R()-.5)*80)+'px';s.style.top=(y-40)+'px';document.body.appendChild(s);
      setTimeout(function(){s.remove()},900);
      var st=document.getElementById('stage');st.classList.remove('shake');void st.offsetWidth;st.classList.add('shake');
    },
    hearts:function(){
      burst(30,W/2,H*.75,function(){var a=-Math.PI/2+(R()-.5)*1.8,v=5+R()*7;return {k:'em',ch:pick(['💗','💖','💕','♥']),s:22+R()*14,vx:Math.cos(a)*v,vy:Math.sin(a)*v,g:.2,r:0,vr:0,ph:0,life:2000}});
    }
  };
})();
</script>
<script>
(function(){
  var LETTER=@json($letter),REPLY_URL=@json($replyUrl),RECIP=@json($recipient),SENDER=@json($sender),TONE=@json($tone),REASON=@json($reason),PROMS=@json($promises);
  var reduce=matchMedia('(prefers-reduced-motion: reduce)').matches;
  var $=function(id){return document.getElementById(id)};
  var acts=[].slice.call(document.querySelectorAll('.act')),cur=0,started=false,gate={surat:false},typed=false,reply='';
  var next=$('next'),back=$('back'),steps=$('steps');
  if(document.querySelector('section[data-k=game]'))gate.game=false;
  steps.innerHTML=acts.map(function(){return '<li></li>'}).join('');
  var dots=steps.children;

  document.querySelectorAll('.act h2').forEach(function(h){
    var tx=h.textContent.trim(),i=0;h.setAttribute('aria-label',tx);h.textContent='';
    tx.split(' ').forEach(function(w,wi){
      if(wi)h.appendChild(document.createTextNode(' '));
      var s=document.createElement('span');s.className='w';s.setAttribute('aria-hidden','true');
      w.split('').forEach(function(ch){var c=document.createElement('span');c.className='ch';c.style.setProperty('--i',i++);c.textContent=ch;s.appendChild(c)});
      h.appendChild(s);
    });
  });
  document.body.dataset.k=acts[0].dataset.k;FX.scene(acts[0].dataset.k);

  var v=0,LM=['Merangkai kata maaf…','Memilih bunga…','Menyiapkan kejutan kecil…','Menyegel surat…'];
  function setP(n){$('num').textContent=n;$('fill').setAttribute('y',90-90*n/100);$('lmsg').textContent=n>=100?'Surat siap dibuka.':LM[Math.min(3,n/25|0)]}
  function loaded(){setTimeout(enter,600)}
  if(reduce){setP(100);loaded()}else{
    var t=setInterval(function(){v=Math.min(100,v+Math.ceil(Math.random()*6));setP(v);if(v>=100){clearInterval(t);setTimeout(loaded,300)}},70);
  }
  function enter(){if(started)return;$('loader').classList.add('gone');setTimeout(function(){$('loader').style.display='none'},1100);started=true;if(window.startSong)window.startSong();show(0)}

  function key(){return acts[cur].dataset.k}
  function show(i){
    cur=i;var k=key();document.body.dataset.k=k;FX.scene(k);
    acts.forEach(function(a,x){a.classList.toggle('on',x===i)});
    for(var d=0;d<dots.length;d++)dots[d].className=d<i?'done':(d===i?'now':'');
    back.hidden=i===0||k==='ttd'||k==='final';
    next.hidden=k==='jawab'||k==='ttd'||k==='final'||gate[k]===false;
    if(k==='surat')typeLetter();
    if(k==='ttd')fitPad();
    if(k==='final')prepCert();
  }
  function go(d){var n=cur+d;if(!started||n<0||n>=acts.length)return;if(d>0&&next.hidden)return;if(d<0&&back.hidden)return;show(n)}
  next.addEventListener('click',function(){go(1)});
  back.addEventListener('click',function(){go(-1)});
  document.addEventListener('keydown',function(e){if(e.target.closest&&e.target.closest('input,textarea'))return;if(e.key==='ArrowRight')go(1);if(e.key==='ArrowLeft')go(-1)});
  var x0=null;
  document.addEventListener('touchstart',function(e){x0=e.touches[0].clientX},{passive:true});
  document.addEventListener('touchend',function(e){if(x0===null)return;var dx=e.changedTouches[0].clientX-x0;x0=null;
    if(Math.abs(dx)>80&&!e.target.closest('#pstack,.bq,#card,.scroll,#pad,.cert'))go(dx<0?1:-1)});

  /* 3. Surat (mesin tik, bisa digulir) */
  function typeLetter(){
    if(typed)return;typed=true;var el=$('ltxt'),L=$('letter'),S=$('scroll'),i=0,iv;
    function fin(){clearInterval(iv);L.classList.remove('typing');el.textContent=LETTER;L.classList.add('fin');gate.surat=true;if(key()==='surat')next.hidden=false}
    if(reduce){fin();return}
    L.classList.add('typing');
    setTimeout(function(){
      iv=setInterval(function(){i++;el.textContent=LETTER.slice(0,i);if(S.scrollHeight-S.scrollTop-S.clientHeight<70)S.scrollTop=S.scrollHeight;if(i>=LETTER.length)fin()},28);
    },900);
    L.addEventListener('click',fin);
  }

  /* 4. Galeri: tumpukan polaroid */
  var ps=$('pstack');
  if(ps){
    var cs=[].slice.call(ps.querySelectorAll('.pol')),gi=0,pc=$('pcnt'),busy=false;
    var pr=function(){cs.forEach(function(c,i){c.style.setProperty('--o',Math.min(i,3));c.classList.toggle('far',i>3)});pc.textContent=cs.length>1?'Ketuk foto untuk lanjut ('+(gi+1)+'/'+cs.length+')':''};
    var pn=function(){if(cs.length<2||busy)return;busy=true;var t=cs[0];t.classList.add('out');gi=(gi+1)%cs.length;setTimeout(function(){t.classList.remove('out');cs.push(cs.shift());pr();busy=false},380)};
    ps.addEventListener('click',pn);ps.addEventListener('keydown',function(e){if(e.key==='Enter'||e.key===' '){e.preventDefault();pn()}});pr();
  }

  /* 5. Game tabok */
  var face=$('face');
  if(face){
    var n=0,lines=['Aduh!','Iya iya, aku salah!','Ampun!','Sakit tapi pantas.','Sekali lagi boleh...','Oke, aku pantas dapet itu.'];
    face.addEventListener('click',function(){
      n++;face.classList.remove('hit');void face.offsetWidth;face.classList.add('hit');
      face.style.setProperty('--r',Math.min(.55,n*.09));FX.slap(face);
      $('cnt').textContent='Tabokan: '+n;$('bubble').textContent=lines[(n-1)%lines.length];
      if(n===5){gate.game=true;$('bubble').textContent='Puas? Kalau belum, lanjut aja.';next.hidden=false}
    });
    $('skip').addEventListener('click',function(){gate.game=true;show(cur+1)});
  }

  /* 6. Buket */
  var card=$('card');
  document.querySelectorAll('.fl').forEach(function(g){
    function open(){
      var b=$('cardBody');b.textContent='';
      if(g.dataset.type==='photo'){var im=document.createElement('img');im.src=g.dataset.val;im.alt='';b.appendChild(im)}
      else{var p=document.createElement('p');p.textContent=g.dataset.val;b.appendChild(p)}
      card.hidden=false;$('cardClose').focus();
    }
    g.addEventListener('click',open);
    g.addEventListener('keydown',function(e){if(e.key==='Enter'||e.key===' '){e.preventDefault();open()}});
  });
  $('cardClose').addEventListener('click',function(){card.hidden=true});
  card.addEventListener('click',function(e){if(e.target===card)card.hidden=true});

  /* 7. Jawaban */
  var no=$('no'),esc=reduce?7:0,lastF=0,MAXF=7,ph=null;
  if(no){
    if(reduce)no.textContent='Pikir-pikir dulu';
    var flee=function(e){
      if(esc>=MAXF)return;var nw=Date.now();if(nw-lastF<400)return;lastF=nw;e.preventDefault();esc++;
      if(esc>=MAXF)no.textContent='Pikir-pikir dulu';
      if(!ph){ph=document.createElement('span');ph.style.cssText='display:inline-block;width:'+no.offsetWidth+'px;height:'+no.offsetHeight+'px';no.parentNode.insertBefore(ph,no)}
      no.classList.add('fly');no.style.transition='none';no.style.transform='';
      var w=no.offsetWidth,h=no.offsetHeight,L=12+Math.random()*Math.max(0,innerWidth-w-24),T=70+Math.random()*Math.max(0,innerHeight-h-190);
      no.style.left=L+'px';no.style.top=T+'px';
      var r=no.getBoundingClientRect();
      no.style.left=(2*L-r.left)+'px';no.style.top=(2*T-r.top)+'px';
      void no.offsetWidth;no.style.transition='';
      no.style.transform='scale('+(1-esc*.06)+')';
    };
    no.addEventListener('pointerenter',flee);no.addEventListener('pointerdown',flee);
    no.addEventListener('click',function(e){if(esc<MAXF||Date.now()-lastF<600){e.preventDefault();e.stopPropagation()}},true);
  }
  var msgs={maafkan:'Terima kasih. Itu berarti banyak.',butuh_waktu:'Tidak apa-apa. Ambil waktumu.',bicara:'Baik. Aku siap mendengarkan.'};
  document.querySelector('section[data-k=jawab]').addEventListener('click',function(e){
    var b=e.target.closest('button[data-r]');if(!b||reply||(b===no&&esc<MAXF))return;
    reply=b.dataset.r;if(reply==='maafkan')FX.hearts();
    document.querySelectorAll('section[data-k=jawab] button').forEach(function(x){x.disabled=true});
    if(no){no.classList.remove('fly');no.style.transform=''}
    $('thanks').textContent=msgs[reply];
    if(REPLY_URL)fetch(REPLY_URL,{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},body:JSON.stringify({reply:reply})}).catch(function(){});
    setTimeout(function(){show(reply==='maafkan'?cur+1:acts.length-1)},1600);
  });

  /* 8. Tanda tangan */
  var pad=$('pad'),px=pad.getContext('2d'),drawing=false,inked=false,sigData='',sigImg=$('sigImg');
  function fitPad(){
    if(inked)return;var r=pad.getBoundingClientRect(),d=Math.min(2,window.devicePixelRatio||1);
    pad.width=Math.max(1,r.width*d);pad.height=Math.max(1,r.height*d);
    px.setTransform(d,0,0,d,0,0);px.lineWidth=3;px.lineCap=px.lineJoin='round';px.strokeStyle='#2a1b26';
  }
  addEventListener('resize',function(){if(key()==='ttd')fitPad()});
  function pos(e){var r=pad.getBoundingClientRect();return [e.clientX-r.left,e.clientY-r.top]}
  pad.addEventListener('pointerdown',function(e){drawing=true;pad.setPointerCapture(e.pointerId);var q=pos(e);px.beginPath();px.moveTo(q[0],q[1]);px.lineTo(q[0]+.1,q[1]+.1);px.stroke();markInk()});
  pad.addEventListener('pointermove',function(e){if(!drawing)return;var q=pos(e);px.lineTo(q[0],q[1]);px.stroke();px.beginPath();px.moveTo(q[0],q[1])});
  ['pointerup','pointercancel'].forEach(function(n){pad.addEventListener(n,function(){drawing=false})});
  function markInk(){inked=true;$('padw').classList.add('inked');$('padOk').disabled=false}
  $('padClear').addEventListener('click',function(){inked=false;sigData='';$('padw').classList.remove('inked');$('padOk').disabled=true;px.clearRect(0,0,pad.width,pad.height)});
  $('padOk').addEventListener('click',function(){if(!inked)return;sigData=pad.toDataURL('image/png');sigImg.src=sigData;show(acts.length-1)});

  /* 9. Sertifikat */
  var STAT={maafkan:'Permohonan maaf ini diterima dengan hati yang lapang.',butuh_waktu:'Penerima meminta waktu. Permohonan ini menunggu dengan sabar.',bicara:'Penerima mengajak bicara. Permohonan ini dilanjutkan lewat obrolan.'};
  var CNO='MAAF-'+Math.floor(100000+Math.random()*900000);
  function fdate(){return new Date().toLocaleDateString('id-ID',{day:'numeric',month:'long',year:'numeric'})}
  function prepCert(){
    $('cstat').textContent=STAT[reply]||STAT.maafkan;
    $('sigR').hidden=!sigData;
    var wa=$('wa'),WR={maafkan:'Aku maafkan kamu.',butuh_waktu:'Aku butuh waktu dulu.',bicara:'Ayo kita bicara.'};
    if(wa)wa.href=wa.href.split('?text=')[0]+'?text='+encodeURIComponent('Aku sudah baca suratmu, '+SENDER+'. '+(WR[reply]||''));
    $('cdate').textContent=(sigData?'Ditandatangani pada ':'Diterbitkan pada ')+fdate()+', No. '+CNO;
  }
  $('again').addEventListener('click',function(){location.reload()});
  function wrap(x,text,cx,y,w,lh){var words=text.split(' '),line='';words.forEach(function(wd){var t=line+wd+' ';if(x.measureText(t).width>w&&line){x.fillText(line,cx,y);line=wd+' ';y+=lh}else line=t});x.fillText(line,cx,y);return y}
  var saveBtn=$('save');
  if(saveBtn)saveBtn.addEventListener('click',function(){
    (document.fonts?document.fonts.ready:Promise.resolve()).then(function(){
      var W=1000,c=document.createElement('canvas');c.width=W;c.height=2000;var x=c.getContext('2d'),y;
      var SERIF='"Bodoni Moda",Georgia,serif',HAND='Caveat,"Bradley Hand",cursive',SANS='"Instrument Sans",sans-serif';
      var rg=x.createRadialGradient(480,160,6,500,170,56);rg.addColorStop(0,'#fff1b8');rg.addColorStop(.5,'#e8c46a');rg.addColorStop(1,'#b98a35');
      x.fillStyle='#b02a45';x.fillRect(468,200,24,66);x.fillRect(508,200,24,66);
      x.fillStyle=rg;x.beginPath();x.arc(500,170,56,0,7);x.fill();
      x.textAlign='center';x.fillStyle='#8a1d36';x.font='56px serif';x.fillText('♥',500,190);
      x.fillStyle='#2a1b26';x.font='italic 500 68px '+SERIF;y=wrap(x,'Sertifikat Permohonan Maaf',500,340,780,80);
      x.font='italic 500 32px '+SERIF;x.fillStyle='#7a5662';x.fillText('diberikan dengan tulus kepada',500,y+70);
      x.font='600 104px '+HAND;x.fillStyle='#b02a45';x.fillText(RECIP,500,y+180);
      x.font='500 32px '+SANS;x.fillStyle='#3d2b36';y=wrap(x,SENDER+' menyatakan penyesalan atas '+REASON+', dan berjanji untuk:',500,y+262,740,46);
      x.font='italic 500 32px '+SERIF;PROMS.slice(0,4).forEach(function(p){y=wrap(x,'♥ '+p,500,y+62,720,42)});
      x.font='italic 500 30px '+SERIF;x.fillStyle='#51635a';y=wrap(x,STAT[reply]||STAT.maafkan,500,y+80,740,42);
      var sy=y+130,two=!!sigData&&sigImg.complete&&sigImg.naturalWidth,lx=two?290:500,rx=710;
      x.strokeStyle='#2a1b26';x.lineWidth=2;
      function line(cx){x.beginPath();x.moveTo(cx-170,sy+70);x.lineTo(cx+170,sy+70);x.stroke()}
      line(lx);x.font='600 64px '+HAND;x.fillStyle='#2a1b26';x.fillText(SENDER,lx,sy+52);
      x.font='24px '+SANS;x.fillStyle='#7a5662';x.fillText('Yang meminta maaf',lx,sy+110);
      if(two){line(rx);var k=Math.min(340/sigImg.naturalWidth,140/sigImg.naturalHeight),iw=sigImg.naturalWidth*k,ih=sigImg.naturalHeight*k;
        x.drawImage(sigImg,rx-iw/2,sy+66-ih,iw,ih);x.fillText(RECIP,rx,sy+110)}
      x.font='24px '+SANS;x.fillText((two?'Ditandatangani pada ':'Diterbitkan pada ')+fdate()+', No. '+CNO,500,sy+190);
      var H=sy+260,o=document.createElement('canvas');o.width=W;o.height=H;var q=o.getContext('2d');
      var g=q.createLinearGradient(0,0,W,H);g.addColorStop(0,'#fffdf6');g.addColorStop(1,'#efe3c8');q.fillStyle=g;q.fillRect(0,0,W,H);
      q.strokeStyle='#c9a45c';q.lineWidth=8;q.strokeRect(36,36,W-72,H-72);q.lineWidth=2;q.strokeRect(62,62,W-124,H-124);
      q.drawImage(c,0,0);
      var a=document.createElement('a');a.download='sertifikat-maaf.png';a.href=o.toDataURL('image/png');a.click();
    });
  });

  var pb=$('play');if(pb)pb.addEventListener('click',function(){window.toggleSong&&window.toggleSong()});
})();
</script>

@if ($ytId)
<script>
var player,playing=false,pend=false,mini=document.getElementById('mini'),miniTxt=document.getElementById('miniTxt'),pbtn=document.getElementById('play');
var tag=document.createElement('script');tag.src='https://www.youtube.com/iframe_api';document.head.appendChild(tag);
function onYouTubeIframeAPIReady(){
  player=new YT.Player('yt-player',{width:'1',height:'1',videoId:@json($ytId),
    playerVars:{playsinline:1,controls:0,loop:1,playlist:@json($ytId),rel:0,modestbranding:1},
    events:{onReady:function(){if(pend)player.playVideo()},
      onStateChange:function(e){playing=e.data===YT.PlayerState.PLAYING;document.body.classList.toggle('playing',playing);
        miniTxt.textContent=playing?'Memutar':'Jeda';if(pbtn)pbtn.textContent=playing?'Jeda lagu':'Putar lagu'}}});
}
window.startSong=function(){mini.hidden=false;if(player&&player.playVideo)player.playVideo();else pend=true};
window.toggleSong=function(){if(!player||!player.playVideo){pend=true;return}playing?player.pauseVideo():player.playVideo()};
mini.addEventListener('click',window.toggleSong);
</script>
@endif
</body>
</html>
```[cite: 3, 4]