@php
    $giftData = $personalization ?? null;
    $isDemoMode = blank($giftData);
    $eventTrackUrl = $trackUrl ?? null;

    $toJs = fn ($val) => \Illuminate\Support\Js::from($val);
    $decodeMap = function ($raw) {
        for ($depth = 0; $depth < 3 && is_string($raw); $depth++) {
            $raw = json_decode($raw, true);
        }
        return is_array($raw) ? $raw : [];
    };
    $parseItems = function ($raw) {
        for ($depth = 0; $depth < 4 && is_string($raw); $depth++) {
            $trimmed = trim($raw);
            if ($trimmed === '') return [];
            $decoded = json_decode($trimmed, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return preg_split('/\R/', $trimmed, -1, PREG_SPLIT_NO_EMPTY);
            }
            $raw = $decoded;
        }
        return is_array($raw) ? $raw : [];
    };
    $cleanLines = fn ($raw) => array_values(array_filter(array_map(
        fn ($entry) => trim((string) (is_array($entry) ? implode(' ', $entry) : $entry)),
        $parseItems($raw)
    ), 'strlen'));
    // hanya http(s) dan path relatif yang diterima (menolak javascript:, data:, dll)
    $resolveAssetUrl = function ($entry) {
        $path = trim((string) (is_array($entry) ? ($entry['path'] ?? $entry['url'] ?? $entry['src'] ?? '') : $entry));
        if ($path === '') return null;
        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $path) && ! preg_match('#^https?://#i', $path)) return null;
        if (preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, '/')) return $path;
        return asset('uploads/' . preg_replace('#^(public/|uploads/|storage/)#', '', $path));
    };

    $decorBase = asset('storage/decor/spiderman');
    $decor = [
        'hang'  => $decorBase . '/chibi-hang.png',
        'net'   => $decorBase . '/web-net.png',
        'frame' => $decorBase . '/web-frame.png',
        'jump'  => $decorBase . '/chibi-jump.png',
        'logo'  => $decorBase . '/spider-logo.png',
        'crack' => $decorBase . '/mask-crack.png',
        'shoot' => $decorBase . '/chibi-shoot.png',
    ];
    $bgFiles = ['red' => 'bg-red.jpg', 'blue' => 'bg-blue.jpg', 'navy' => 'bg-navy.jpg', 'stripe' => 'bg-stripe.jpg'];
    $bgUrl = fn ($key) => $decorBase . '/' . $bgFiles[$key];

    $compCfg = $decodeMap(data_get($giftData, 'component_configs'));
    $custom = $decodeMap($compCfg['custom_fields'] ?? []);
    $getField = fn ($key, $fallback = '') => filled($custom[$key] ?? null) ? $custom[$key] : $fallback;

    // kunci waktu: hanya dikirim ke JS kalau masih di masa depan (kosmetik; penegakan sebenarnya tetap di controller)
    $unlockIso = null;
    $serverNowMs = (int) round(microtime(true) * 1000);
    if (! $isDemoMode) {
        $unlockRaw = data_get($giftData, 'unlock_at') ?: ($compCfg['unlock_at'] ?? null);
        if (filled($unlockRaw)) {
            try {
                $unlockAt = \Illuminate\Support\Carbon::parse($unlockRaw);
                if ($unlockAt->isFuture()) $unlockIso = $unlockAt->toIso8601String();
            } catch (\Throwable $e) {}
        }
    }

    $waNumber = preg_replace('/\D+/', '', (string) ($compCfg['whatsapp_number'] ?? ($isDemoMode ? '6281395122015' : '')));
    if (str_starts_with($waNumber, '0')) {
        $waNumber = '62' . substr($waNumber, 1);
    }

    $celebrantAge = $isDemoMode ? 24 : (int) preg_replace('/\D+/', '', (string) $getField('celebrant_age', '0'));
    $narrationTone = $isDemoMode ? 'lucu' : (str_contains(strtolower((string) $getField('narration_style', 'lucu')), 'tulus') ? 'tulus' : 'lucu');
    $codename = trim((string) $getField('codename', $isDemoMode ? 'SPIDER-CHIBI CUT' : '')) ?: 'SPIDER-CHIBI CUT';
    $rivalName = trim((string) $getField('rival_name', 'Kapten Mager')) ?: 'Kapten Mager';
    $closingLine = trim((string) $getField('closing_line', $isDemoMode ? 'Happy Birthday, Pahlawan!' : '')) ?: 'Selamat ulang tahun, semoga harimu selalu seru.';

    if ($isDemoMode) {
        $galleryItems = [
            ['url' => 'https://images.unsplash.com/photo-1534809027769-b00d750a6bac?auto=format&fit=crop&w=700&q=70', 'caption' => 'Scene #01 — Momen seru bareng kamu.'],
            ['url' => 'https://images.unsplash.com/photo-1635805737707-575885ab0820?auto=format&fit=crop&w=700&q=70', 'caption' => 'Scene #02 — Cerita favorit yang selalu diingat.'],
        ];
    } else {
        $captions = $cleanLines($custom['memory_notes'] ?? []);
        $galleryItems = [];
        foreach (array_values($parseItems(data_get($giftData, 'media_gallery'))) as $idx => $media) {
            $url = $resolveAssetUrl($media);
            if ($url) {
                $galleryItems[] = ['url' => $url, 'caption' => $captions[$idx] ?? ''];
            }
        }
        $galleryItems = array_slice($galleryItems, 0, 8);
    }

    $letterBody = $isDemoMode
        ? "Selamat ulang tahun!\n\nSemoga tahun ini penuh cerita baru yang bikin kamu makin bersinar, sehat selalu, dan semua rencana baikmu lancar.\n\nTetap jadi versi terbaikmu ya!"
        : (data_get($giftData, 'message_content') ?: 'Selamat ulang tahun! Semoga semua harapan baikmu terwujud.');

    $quizQuestions = [];
    for ($qNum = 1; $qNum <= 3; $qNum++) {
        $ask = trim((string) ($custom["quiz{$qNum}_question"] ?? ''));
        $ans = trim((string) ($custom["quiz{$qNum}_correct"] ?? ''));
        $decoys = array_slice(array_values(array_filter(array_map('trim', explode('|', (string) ($custom["quiz{$qNum}_wrong"] ?? ''))), 'strlen')), 0, 2);
        if ($ask !== '' && $ans !== '' && $decoys) {
            $quizQuestions[] = ['q' => $ask, 'c' => $ans, 'w' => $decoys, 'f' => trim((string) ($custom["quiz{$qNum}_feedback"] ?? ''))];
        }
    }
    if ($isDemoMode) {
        $quizQuestions = [
            ['q' => 'Kalau lagi santai seharian, mode apa yang paling sering aktif?', 'c' => 'Mode rebahan & ngemil', 'w' => ['Mode lari maraton', 'Mode lembur 24 jam'], 'f' => 'Tepat sekali! Sensor Spider-Chibi mendeteksi keakuratan 100%!'],
            ['q' => 'Apa hal paling wajib di hari ulang tahun ini?', 'c' => 'Doa terbaik + kejutan seru', 'w' => ['Tugas numpuk', 'Hujan seharian'], 'f' => 'Mantap! Lanjut ke misi berikutnya!'],
        ];
    }

    $extractYtId = fn ($url) => preg_match('~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/|live/|v/))([A-Za-z0-9_-]{11})~i', trim((string) $url), $match) ? $match[1] : null;
    $youtubeId = $extractYtId($isDemoMode ? '' : (string) $getField('song_url')) ?: $extractYtId('https://youtu.be/i9WYZ49mH6Q');

    $pageTitle = data_get($giftData, 'gift_title') ?: 'Spider-Man Chibi Birthday';
    // gambar preview link: sengaja generik (bukan foto kenangan penerima)
    $shareImage = $decor['logo'];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="robots" content="noindex">
<meta name="referrer" content="strict-origin-when-cross-origin">
<meta name="theme-color" content="#0b0f1d">
<title>{{ $pageTitle }}</title>
<meta property="og:type" content="website">
<meta property="og:title" content="{{ $pageTitle }}">
<meta property="og:description" content="Ada kejutan ulang tahun untuk {{ data_get($giftData, 'recipient_name') ?: 'kamu' }}. Buka sekarang!">
<meta property="og:image" content="{{ $shareImage }}">
<meta name="twitter:card" content="summary">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preconnect" href="https://www.youtube.com">
<link href="https://fonts.googleapis.com/css2?family=Allura&family=Bangers&family=Oswald:wght@600;700&family=Nunito:wght@600;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
<noscript><link href="https://fonts.googleapis.com/css2?family=Allura&family=Bangers&family=Oswald:wght@600;700&family=Nunito:wght@600;800&display=swap" rel="stylesheet"></noscript>
<style>
:root{
  --hd:'Bangers',Impact,'Arial Narrow',sans-serif;
  --pos:'Oswald',Impact,sans-serif;
  --ui:'Nunito',system-ui,sans-serif;
  --script:'Allura','Brush Script MT','Segoe Script',cursive;
  --top:54px;--nar:84px;
  --ink:#0b1020;--cream:#fff9ec;--paper:#f4ead2;--red:#b01322;--red-lt:#d6232f;--blue:#1d5ea8;--navy:#14264a;--gold:#f7c92b;
  --sky:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 400 90' preserveAspectRatio='none'%3E%3Cpath fill='%23070d24' d='M0 90V55H26V29H44V57H78V27H110V28H144V17H168V53H186V30H216V61H250V30H276V34H308V31H334V63H356V13H386V59H400V90Z'/%3E%3Cpath stroke='%23f7c92b' stroke-opacity='.85' stroke-width='3' stroke-dasharray='3 7' d='M30 45h12M84 43h20M84 53h20M114 34h28M114 54h28M150 24h14M190 36h24M258 36h16M282 40h22M312 37h20M360 29h22M360 39h12'/%3E%3C/svg%3E");
  --bunting:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 400 40' preserveAspectRatio='none'%3E%3Cpath d='M0 5H400' stroke='%230b1020' stroke-width='3'/%3E%3Cg stroke='%230b1020' stroke-width='2' stroke-linejoin='round'%3E%3Cpath d='M3 6L37 6L20 36Z' fill='%23d6161f'/%3E%3Cpath d='M43 6L77 6L60 36Z' fill='%23f7c92b'/%3E%3Cpath d='M83 6L117 6L100 36Z' fill='%231d5ea8'/%3E%3Cpath d='M123 6L157 6L140 36Z' fill='%23fff'/%3E%3Cpath d='M163 6L197 6L180 36Z' fill='%23d6161f'/%3E%3Cpath d='M203 6L237 6L220 36Z' fill='%23f7c92b'/%3E%3Cpath d='M243 6L277 6L260 36Z' fill='%231d5ea8'/%3E%3Cpath d='M283 6L317 6L300 36Z' fill='%23fff'/%3E%3Cpath d='M323 6L357 6L340 36Z' fill='%23d6161f'/%3E%3Cpath d='M363 6L397 6L380 36Z' fill='%23f7c92b'/%3E%3C/g%3E%3C/svg%3E");
  --bg-red:url('{{ $bgUrl('red') }}');--bg-blue:url('{{ $bgUrl('blue') }}');--bg-navy:url('{{ $bgUrl('navy') }}');--bg-stripe:url('{{ $bgUrl('stripe') }}');
}
/* ===== PART 1/5 – CSS paruh pertama (v11). Taruh di dalam <style> setelah :root pertama kamu diganti dengan ini ===== */
*{box-sizing:border-box;margin:0;padding:0;-webkit-tap-highlight-color:transparent}
:root{--W:min(100vw,480px);--vw:calc(var(--W)/100);--awb:clamp(80px,calc(24*var(--vw)),115px)}
html,body{height:100%;overflow:hidden;overscroll-behavior:none}
body{position:fixed;inset:0;font:800 15px var(--ui);color:#fff;background:#05060c;touch-action:manipulation}

#stage{position:fixed;top:0;bottom:0;left:50%;width:var(--W);transform:translateX(-50%);overflow:hidden;background:#05060c;--px:0;--py:0}
@media (min-width:520px) and (max-width:899px){#stage{box-shadow:0 0 0 3px #000,0 0 70px rgba(214,35,47,.35)}}
body[data-scene="film"] #stage{background:radial-gradient(circle at 50% 30%,#3a0a10 0%,#10060a 45%,#05060c 100%)}
body[data-scene="cover"] #stage{background:var(--bg-red) center/cover no-repeat,linear-gradient(170deg,#c01626 0%,#8f0f1c 55%,#5d0a14 100%)}
body[data-scene="scrapbook"] #stage{background:var(--bg-blue) center/cover no-repeat,linear-gradient(180deg,#2168b4 0%,#164a88 60%,#0e3366 100%)}
body[data-scene="quiz"] #stage{background:var(--bg-navy) center/cover no-repeat,linear-gradient(180deg,#1b3566 0%,#14264a 60%,#0c1830 100%)}
body[data-scene="game"] #stage{background:var(--bg-blue) center/cover no-repeat,linear-gradient(180deg,#1c5ba6 0%,#12417c 60%,#0a2a55 100%)}
body[data-scene="candle"] #stage{background:var(--bg-blue) center/cover no-repeat,linear-gradient(180deg,#1f63ae 0%,#143f78 60%,#0b2a56 100%)}
body[data-scene="letter"] #stage{background:var(--bg-stripe) center/cover no-repeat,repeating-linear-gradient(90deg,#a3121f 0 26px,#8a0e1a 26px 52px)}
body.night[data-scene="candle"] #stage,body.night[data-scene="letter"] #stage{filter:brightness(.82) saturate(1.15)}

:root{--webc:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 220 220'%3E%3Cg fill='none' stroke='white' stroke-opacity='.24' stroke-width='1.3'%3E%3Ccircle cx='110' cy='110' r='28'/%3E%3Ccircle cx='110' cy='110' r='58'/%3E%3Ccircle cx='110' cy='110' r='88'/%3E%3Ccircle cx='110' cy='110' r='108'/%3E%3Cpath d='M110 2V218M2 110H218M34 34L186 186M186 34L34 186M60 8L160 212M160 8L60 212M8 60L212 160M8 160L212 60'/%3E%3C/g%3E%3C/svg%3E")}
.vignette{position:absolute;inset:0;z-index:1;pointer-events:none;background:var(--webc) -100px -100px/230px no-repeat,var(--webc) right -100px bottom -100px/230px no-repeat,radial-gradient(ellipse at 50% 42%,transparent 55%,rgba(0,0,0,.38) 100%)}
.ht{position:absolute;inset:0;z-index:0;pointer-events:none;background:radial-gradient(circle,rgba(0,0,0,.3) 2.2px,transparent 2.7px) 0 0/14px 14px;-webkit-mask:linear-gradient(90deg,#000 0,transparent 26%,transparent 74%,#000 100%);mask:linear-gradient(90deg,#000 0,transparent 26%,transparent 74%,#000 100%)}
.pgborder{display:none;position:absolute;inset:12px;z-index:2;pointer-events:none;border:5px solid var(--ink);box-shadow:inset 0 0 0 3px rgba(255,255,255,.85),0 0 0 3px rgba(255,255,255,.85)}

/* dekorasi: chibi menempel pada objek (.hold + .att) */
.dc{position:absolute;pointer-events:none;user-select:none;-webkit-user-drag:none;object-fit:contain;z-index:0}
.hold{position:relative;isolation:isolate;display:flex;justify-content:center;max-width:100%}
.att{--ov:16px;--dw:calc(var(--awb)*var(--sk,1));position:absolute;z-index:-1;width:var(--dw);pointer-events:none;user-select:none}
.att.md{--sk:.72}
.att.sm,.att.xs{--sk:.5}
.att.lo{--ov:10px}
.att>img{display:block;width:100%;height:auto;filter:drop-shadow(0 4px 0 rgba(9,13,22,.5));rotate:var(--r,0deg);-webkit-user-drag:none}
.att>img.flip{scale:-1 1}
.p-tr{top:0;left:100%;margin-left:calc(var(--ov)*-1)}
.p-tl{top:0;right:100%;margin-right:calc(var(--ov)*-1)}
.p-br{bottom:0;left:100%;margin-left:calc(var(--ov)*-1)}
.p-bl{bottom:0;right:100%;margin-right:calc(var(--ov)*-1)}
.p-c{z-index:1;top:calc(var(--dw)*-.5);right:calc(var(--dw)*-.28)}
.frame{width:clamp(140px,calc(40*var(--vw)),240px);opacity:.65}
.frame-tl{left:0;top:0}
.frame-br{right:0;bottom:0;rotate:180deg;scale:-1 1}
.frame-tr{right:0;top:0;scale:-1 1}
.frame-bl{left:0;bottom:0;scale:1 -1}

.bx{position:absolute;z-index:3;width:calc(var(--dw)*.75);aspect-ratio:1;display:none;place-items:center;top:-6%;right:-72%;rotate:10deg;filter:drop-shadow(3px 3px 0 var(--ink))}
.bx.l{right:auto;left:-72%;rotate:-12deg}
.bx::before{content:"";position:absolute;inset:0;background:var(--gold);clip-path:polygon(50% 0,58.2% 13.9%,71.7% 5%,73.1% 21.1%,89.1% 18.8%,83.3% 33.9%,98.7% 38.9%,87% 50%,98.7% 61.1%,83.3% 66.1%,89.1% 81.2%,73.1% 78.9%,71.7% 95%,58.2% 86.1%,50% 100%,41.8% 86.1%,28.3% 95%,26.9% 78.9%,10.9% 81.2%,16.7% 66.1%,1.3% 61.1%,13% 50%,1.3% 38.9%,16.7% 33.9%,10.9% 18.8%,26.9% 21.1%,28.3% 5%,41.8% 13.9%)}
.bx b{position:relative;font:400 max(14px,calc(var(--dw)*.13))/1 var(--hd);color:var(--red-lt);letter-spacing:.04em;-webkit-text-stroke:1.5px var(--ink);paint-order:stroke fill}
.bx.blue::before{background:#7cc4ff}
.bx.blue b{color:#fff}

.anim-swing{transform-origin:50% 0%;animation:swingSlow 3.6s ease-in-out infinite}
@keyframes swingSlow{0%,100%{transform:rotate(-6deg)}50%{transform:rotate(6deg)}}
@keyframes floatGentle{0%,100%{transform:translateY(0) scale(1)}50%{transform:translateY(-8px) scale(1.03)}}
.anim-pulse{animation:logoPulse 1.3s ease-in-out infinite}
@keyframes logoPulse{0%,100%{transform:scale(1)}50%{transform:scale(1.14)}}
.px-far{translate:calc(var(--px) * -14px) calc(var(--py) * -10px)}

.speed{position:absolute;left:-10%;right:-10%;top:50%;height:90px;transform:translateY(-50%);z-index:0;pointer-events:none;background:repeating-conic-gradient(from 0deg at 50% 50%,rgba(255,255,255,.13) 0 3deg,transparent 3deg 12deg);-webkit-mask:radial-gradient(circle,transparent 18%,#000 70%);mask:radial-gradient(circle,transparent 18%,#000 70%)}
#sc_cover .speed{top:22%}
#sc_game .speed{top:48%;height:180px}
.beam{left:0;right:0;top:0;height:78%;background:linear-gradient(180deg,rgba(255,240,170,.24),transparent);clip-path:polygon(42% 0,58% 0,100% 100%,0 100%)}
.d-logo-badge{width:22px;height:22px;object-fit:contain;flex:none;filter:brightness(0) invert(1) drop-shadow(0 0 2px var(--red))}

.hidden{display:none!important}
.inv{visibility:hidden}
#ytHost{position:absolute;left:-9999px;top:0;width:256px;height:256px;opacity:0;pointer-events:none;overflow:hidden}
#ytHost iframe{width:100%;height:100%;border:0}
#confCanvas{position:absolute;inset:0;width:100%;height:100%;z-index:80;pointer-events:none}
.tap-flash{position:absolute;inset:0;z-index:85;background:#fff;pointer-events:none;animation:tapFlash .16s ease-out forwards}
@keyframes tapFlash{from{opacity:.9}to{opacity:0}}

/* top bar + step dots (PC: strip berlabel) */
.top-bar{position:absolute;top:0;left:0;right:0;z-index:70;height:calc(var(--top) + env(safe-area-inset-top,0px));padding:env(safe-area-inset-top,0px) 10px 0;display:grid;grid-template-columns:44px 1fr 44px;align-items:center;transition:opacity .35s}
body.booting .top-bar{opacity:0;pointer-events:none}
.step-dots{display:flex;gap:7px;justify-content:center}
.step-dots i{width:9px;height:9px;border-radius:50%;background:rgba(255,255,255,.35);border:1.5px solid rgba(11,16,32,.55)}
.step-dots i.done{background:#fff}
.step-dots i.on{background:var(--gold);transform:scale(1.45)}
.icon-btn{width:40px;height:40px;border:2px solid #fff;border-radius:50%;background:rgba(11,16,32,.55);color:#fff;font:800 15px var(--ui);cursor:pointer;display:grid;place-items:center;backdrop-filter:blur(4px)}
.icon-btn:active{transform:scale(.92)}
@media (min-width:900px){
  .step-dots{gap:6px}
  .step-dots i{width:auto;height:auto;border-radius:4px;padding:3px 10px;border:2px solid var(--ink);background:rgba(255,255,255,.75);color:var(--ink);font:700 12px/1 var(--pos);letter-spacing:.1em;transform:skewX(-8deg)}
  .step-dots i::after{content:attr(data-l)}
  .step-dots i.done{background:#fff;cursor:pointer}
  .step-dots i.on{background:var(--gold);transform:skewX(-8deg) scale(1.1)}
}

/* layar + transisi bervariasi */
.screen{position:absolute;z-index:12;left:0;right:0;top:calc(var(--top) + env(safe-area-inset-top,0px));bottom:calc(var(--nar) + env(safe-area-inset-bottom,0px));padding:0 16px;display:none;flex-direction:column;align-items:center;justify-content:center;gap:clamp(6px,1.4dvh,12px);text-align:center;min-height:0;overflow:hidden}
.screen.active{display:flex;animation:panelWipe .42s cubic-bezier(.3,.9,.3,1) both}
body[data-scene="scrapbook"] .screen.active,body[data-scene="game"] .screen.active{animation-name:wipeR}
body[data-scene="candle"] .screen.active,body[data-scene="letter"] .screen.active{animation-name:zoomIn}
.screen>*:not(.dc):not(.speed):not(.skyline){position:relative;z-index:2}
@keyframes panelWipe{from{clip-path:polygon(-20% -10%,-20% -10%,-40% 110%,-40% 110%)}to{clip-path:polygon(-20% -10%,140% -10%,120% 110%,-40% 110%)}}
@keyframes wipeR{from{clip-path:polygon(120% -10%,120% -10%,140% 110%,140% 110%)}to{clip-path:polygon(-20% -10%,140% -10%,120% 110%,-40% 110%)}}
@keyframes zoomIn{from{clip-path:circle(0% at 50% 50%)}to{clip-path:circle(150% at 50% 50%)}}

/* tipografi */
h1,h2{font-weight:400}
.script-title{font:400 clamp(38px,6.6dvh,54px)/1.02 var(--script);color:#fff;text-shadow:0 2px 0 rgba(0,0,0,.35),0 0 18px rgba(0,0,0,.25);text-wrap:balance}
.script-title.big{font-size:clamp(52px,9.4dvh,74px)}
.logo-word{font:400 clamp(28px,5.6dvh,42px)/1 var(--hd);letter-spacing:.05em;color:var(--gold);-webkit-text-stroke:3px var(--ink);paint-order:stroke fill;text-shadow:3px 3px 0 var(--red-lt);transform:skewX(-6deg) rotate(-2deg);text-wrap:balance}
.logo-word.sm{display:block;text-align:center;font-size:30px;margin-top:10px}
h1:focus,h2:focus{outline:0}
.poster-sub{font:700 14px/1.3 var(--pos);letter-spacing:.14em;text-transform:uppercase;color:#fde9a8;text-shadow:0 2px 0 rgba(0,0,0,.85),0 0 8px rgba(0,0,0,.6);display:inline-flex;align-items:center;gap:7px}
.desc{font-size:14px;line-height:1.45;max-width:36ch;color:#f8fafc;text-shadow:0 1px 3px rgba(0,0,0,.8)}

.cta-btn{border:3px solid #fff;border-radius:999px;cursor:pointer;font:700 clamp(15px,2.5dvh,18px) var(--pos);letter-spacing:.1em;text-transform:uppercase;padding:11px 26px;color:#fff;background:linear-gradient(#3b86e6,#1b57b0);box-shadow:0 5px 0 #0c2d63,0 0 18px rgba(80,160,255,.45);text-decoration:none;display:inline-flex;align-items:center;justify-content:center;gap:6px;min-width:176px}
.cta-btn:active{transform:translateY(4px);box-shadow:0 1px 0 #0c2d63}
.cta-btn.gold{background:linear-gradient(#ffd84d,#f0b90b);color:var(--ink);box-shadow:0 5px 0 #8a6a05,0 0 18px rgba(255,210,70,.45)}
.cta-btn.light{background:rgba(255,255,255,.92);color:var(--ink);min-width:0;padding:8px 16px;font-size:14px;box-shadow:0 4px 0 rgba(0,0,0,.35)}
button:focus-visible,a:focus-visible{outline:3px solid var(--gold);outline-offset:3px}

/* kunci waktu */
.lock{position:absolute;inset:0;z-index:96;display:flex;flex-direction:column;gap:12px;align-items:center;justify-content:center;padding:0 30px;text-align:center;background:radial-gradient(circle at 50% 30%,#3a0a10 0%,#10060a 55%,#05060c 100%)}
.lock img{width:clamp(70px,calc(20*var(--vw)),100px);object-fit:contain;filter:brightness(0) invert(1) drop-shadow(0 0 10px var(--red))}
.lock-title{font:400 clamp(30px,6dvh,44px)/1.05 var(--hd);letter-spacing:.05em;color:#fff;-webkit-text-stroke:2px var(--ink);paint-order:stroke fill;text-shadow:3px 3px 0 var(--red)}
.lock-count{font:700 clamp(28px,5.4dvh,40px)/1 var(--pos);letter-spacing:.08em;color:var(--gold)}

/* 1. film */
#sc_film{top:0;bottom:0;z-index:90;gap:12px;padding:0 34px}
#sc_film::before,#sc_film::after{content:"";position:absolute;top:0;bottom:0;width:20px;z-index:3;background:repeating-linear-gradient(180deg,transparent 0 10px,rgba(250,204,21,.5) 10px 24px,transparent 24px 34px);opacity:.7}
#sc_film::before{left:6px}
#sc_film::after{right:6px}
.film-bar{position:relative;isolation:isolate;width:min(300px,calc(70*var(--vw)));margin-top:calc(var(--awb)*.45)}
.film-run{--sk:.5;--p:0;left:calc(var(--p)*1% - var(--dw)/2);bottom:100%;margin-bottom:-5px;transition:left .2s linear}
.film-logo{width:clamp(80px,calc(22*var(--vw)),110px);height:clamp(80px,calc(22*var(--vw)),110px);object-fit:contain;filter:brightness(0) invert(1) drop-shadow(0 0 10px var(--red))}
.film-reel-tag{font:700 13px/1.2 var(--pos);letter-spacing:.22em;color:var(--gold);text-transform:uppercase}
.film-title{font:400 clamp(30px,6.2dvh,46px)/1 var(--hd);letter-spacing:.05em;color:#fff;-webkit-text-stroke:2px var(--ink);paint-order:stroke fill;text-shadow:3px 3px 0 var(--red)}
.film-caption{font:800 13px/1.4 var(--ui);color:#e2e8f0;min-height:18px}
.film-meter{width:100%;height:12px;border:2px solid rgba(255,255,255,.35);border-radius:999px;background:rgba(255,255,255,.08);overflow:hidden}
.film-meter i{display:block;height:100%;width:0;background:linear-gradient(90deg,var(--red),var(--gold));transition:width .2s}

/* 2. cover */
.to-label{font:700 14px var(--pos);letter-spacing:.2em;text-transform:uppercase;color:#fde9a8;text-shadow:0 2px 0 rgba(0,0,0,.85),0 0 8px rgba(0,0,0,.6);margin-top:4px}
.name-script{font:400 clamp(56px,11dvh,88px)/.95 var(--script);color:var(--gold);-webkit-text-stroke:2px var(--ink);paint-order:stroke fill;text-shadow:0 3px 0 rgba(0,0,0,.5);text-wrap:balance;max-width:100%;overflow-wrap:anywhere}
.cover-row{display:flex;gap:12px;align-items:center;justify-content:center;margin-top:6px}
.gift-btn{border:0;background:none;cursor:pointer;display:flex;flex-direction:column;align-items:center;gap:4px;color:#fff;font:700 15px var(--pos);letter-spacing:.12em;text-transform:uppercase;text-shadow:0 1px 3px rgba(0,0,0,.8)}
.gift-btn svg{width:clamp(48px,9dvh,68px);height:auto;animation:floatGentle 1.7s ease-in-out infinite,glowPulse 1.7s ease-in-out infinite}
@keyframes glowPulse{0%,100%{filter:drop-shadow(0 4px 0 rgba(0,0,0,.4)) drop-shadow(0 0 0 rgba(247,201,43,0))}50%{filter:drop-shadow(0 4px 0 rgba(0,0,0,.4)) drop-shadow(0 0 14px var(--gold))}}
.music-disc{width:40px;height:40px;border-radius:50%;border:2px solid #fff;background:rgba(11,16,32,.55);color:#fff;font-size:17px;cursor:pointer;animation:spinDisc 5s linear infinite;animation-play-state:paused}
.music-disc.playing{animation-play-state:running}
@keyframes spinDisc{to{transform:rotate(360deg)}}

/* 3. galeri: tumpukan kartu + thumbnail */
.scrap-card{--rot:-2.5deg;position:relative;width:min(262px,calc(68*var(--vw)));aspect-ratio:4/5;max-height:40dvh;border:0;border-radius:3px;background:#fffdf6;cursor:pointer;display:grid;place-items:center;font-size:56px;overflow:hidden;box-shadow:0 10px 24px rgba(0,0,0,.45),5px 5px 0 -1px #e9e3d0,9px 9px 0 -2px #d6cfba;transform:rotate(var(--rot));color:#333;touch-action:pan-y}
#sc_scrapbook .hold::before{content:"";position:absolute;left:50%;top:50%;width:min(262px,calc(68*var(--vw)));aspect-ratio:4/5;max-height:40dvh;background:#f1ead6;border-radius:3px;transform:translate(-50%,-50%) rotate(5deg);box-shadow:0 6px 14px rgba(0,0,0,.35);z-index:-2}
.scrap-card.flip{animation:scrapTurn .36s ease}
@keyframes scrapTurn{from{transform:rotate(calc(var(--rot) + 7deg)) scale(.92);opacity:.4}to{transform:rotate(var(--rot)) scale(1);opacity:1}}
.scrap-card img{position:absolute;left:12px;top:12px;width:calc(100% - 24px);height:calc(100% - 66px);object-fit:cover;background:#ddd}
.scrap-tape{position:absolute;top:-2px;left:50%;transform:translateX(-50%) rotate(-3deg);z-index:2;background:rgba(247,201,43,.9);color:var(--ink);padding:3px 14px;font:700 13px/1.1 var(--pos);letter-spacing:.08em;box-shadow:0 1px 2px rgba(0,0,0,.3)}
.scrap-cap{position:absolute;left:0;right:0;bottom:0;z-index:2;height:54px;padding:0 12px;display:flex;align-items:center;justify-content:center;text-align:center;font:400 20px/1.05 var(--script);color:#2a2a2a}
.scrap-cap.long{font:700 14px/1.25 var(--ui)}
.photo-counter{font:700 14px var(--pos);letter-spacing:.08em;color:#fff;text-shadow:0 2px 3px rgba(0,0,0,.7)}
.thumbs{display:flex;gap:6px;justify-content:center;flex-wrap:wrap;max-width:100%}
.thumbs button{width:38px;height:38px;padding:0;border:2px solid #fff;border-radius:4px;overflow:hidden;cursor:pointer;opacity:.6;background:#222}
.thumbs button.on{opacity:1;border-color:var(--gold);transform:scale(1.12)}
.thumbs img{width:100%;height:100%;object-fit:cover;display:block}
.filmstrip{position:absolute;left:0;right:0;bottom:0;height:30px;z-index:1;background:repeating-linear-gradient(90deg,transparent 0 8px,#fff 8px 16px) top 4px left 0/100% 6px no-repeat,repeating-linear-gradient(90deg,transparent 0 8px,#fff 8px 16px) bottom 4px left 0/100% 6px no-repeat,#0b1020}
/* ===== akhir PART 1 – lanjut ke PART 2 (CSS kuis → PC) ===== */
/* ===== PART 2/5 – CSS kuis → PC (v11). Tempel tepat setelah PART 1, sebelum </style> ===== */

/* 4. kuis: retakan makin jelas, petunjuk memudarkan pilihan */
#sc_quiz{--k:.5}
#sc_quiz .crack{transform-origin:100% 0;transform:scale(var(--k));opacity:calc(.25 + var(--k)*.75);filter:drop-shadow(0 0 calc(var(--k)*8px) var(--red-lt)) drop-shadow(0 4px 0 rgba(9,13,22,.5));transition:transform .6s cubic-bezier(.2,1.4,.4,1),opacity .6s}
.quiz-badge{display:inline-flex;align-items:center;gap:6px;padding:5px 14px;border:2px solid #fff;border-radius:999px;background:rgba(11,16,32,.65);color:#fff;font:700 13px/1 var(--pos);letter-spacing:.1em}
.pips{display:flex;gap:6px}
.pips i{width:26px;height:8px;border-radius:4px;border:2px solid #fff;background:rgba(11,16,32,.5)}
.pips i.done{background:var(--gold)}
.bubble{position:relative;background:#fff;color:var(--ink);border:3px solid var(--ink);border-radius:16px;padding:12px 16px;box-shadow:4px 4px 0 rgba(0,0,0,.45);max-width:340px;margin-bottom:10px}
.bubble::before{content:"";position:absolute;left:30px;bottom:-10px;border:9px solid transparent;border-top-color:#fff;border-bottom:0;z-index:2}
.bubble::after{content:"";position:absolute;left:27px;bottom:-16px;border:12px solid transparent;border-top-color:var(--ink);border-bottom:0;z-index:1}
.q-prompt{font:800 16px/1.4 var(--ui)}
.q-choices{display:flex;flex-direction:column;gap:9px;width:100%;max-width:350px}
.q-btn{border:2px solid #fff;border-radius:999px;background:linear-gradient(#3b86e6,#2563b8);color:#fff;font:800 14px var(--ui);padding:11px 16px;cursor:pointer;box-shadow:0 4px 0 #0c2d63,inset 0 0 0 2px rgba(20,60,130,.55);text-align:center}
.q-btn:active{transform:translateY(3px);box-shadow:0 1px 0 #0c2d63}
.q-btn.right{background:linear-gradient(#4ade80,#16a34a);box-shadow:0 4px 0 #0b5a2a}
.q-btn.wrong{background:linear-gradient(#f87171,#dc2626);box-shadow:0 4px 0 #7f1d1d;opacity:.8;animation:hitShake .32s}
.q-btn.fade{opacity:.25;text-decoration:line-through}
.q-note{font:800 13px var(--ui);min-height:18px;color:var(--gold);text-shadow:0 1px 3px rgba(0,0,0,.8)}

/* 5. game */
.net-corner{left:0;top:0;width:130px;opacity:.5}
.hud-row{display:flex;gap:14px;align-items:center;font:700 22px var(--pos);letter-spacing:.05em;text-shadow:0 2px 3px rgba(0,0,0,.6)}
.combo{color:var(--gold);min-width:2.2em;font-size:20px}
.lives{display:flex;gap:3px;align-items:center}
.lives .life{width:22px;height:22px;object-fit:contain;filter:brightness(0) invert(1) drop-shadow(0 0 3px var(--red));transition:opacity .25s,filter .25s}
.lives .life.lost{opacity:.25;filter:brightness(0) invert(.4)}
.meter{width:min(300px,calc(76*var(--vw)));height:9px;border:2px solid #fff;border-radius:8px;background:rgba(11,16,32,.5);overflow:hidden}
.meter i{display:block;height:100%;width:100%;background:var(--gold);transition:width .15s linear,background .2s}
.meter.low i{background:#ef4444}
.arena{position:relative;width:min(420px,94%);height:min(35dvh,320px);border:3px solid #fff;border-radius:14px;background:radial-gradient(circle at 78% 18%,rgba(255,244,200,.95) 0 9px,rgba(255,244,200,.14) 10px 24px,transparent 25px),linear-gradient(180deg,#1b3a7c 0%,#0a1230 75%,#05070f 100%);overflow:hidden;box-shadow:0 8px 22px rgba(0,0,0,.45);touch-action:none}
.arena::after{content:"";position:absolute;left:0;right:0;bottom:0;height:70px;pointer-events:none;z-index:1;background:var(--sky) bottom/100% 100% no-repeat}
.arena.shake{animation:hitShake .32s}
.arena.flash{animation:goldFlash .35s}
.arena.urgent{animation:urgent .6s ease-in-out infinite}
@keyframes urgent{50%{box-shadow:inset 0 0 40px rgba(239,68,68,.6),0 8px 22px rgba(0,0,0,.45)}}
@keyframes goldFlash{0%{box-shadow:inset 0 0 0 200px rgba(247,201,43,.35),0 8px 22px rgba(0,0,0,.45)}100%{box-shadow:inset 0 0 0 200px rgba(247,201,43,0),0 8px 22px rgba(0,0,0,.45)}}
.tg{position:absolute;z-index:3;width:70px;height:70px;border:0;background:none;padding:0;cursor:pointer;display:grid;place-items:center;font-size:40px;filter:drop-shadow(0 3px 0 rgba(9,13,22,.7))}
.tg img{width:100%;height:100%;object-fit:contain;pointer-events:none;-webkit-user-drag:none}
.tg.k-gold{width:78px;height:78px;filter:drop-shadow(0 0 10px var(--gold)) drop-shadow(0 3px 0 rgba(9,13,22,.7))}
.tg.k-trap{filter:drop-shadow(0 0 8px #ef4444) drop-shadow(0 3px 0 rgba(9,13,22,.7))}
.k-hang{animation:tgDrop .36s cubic-bezier(.2,1.4,.4,1) both}
.k-jump{animation:tgL .36s cubic-bezier(.2,1.4,.4,1) both}
.k-shoot{animation:tgR .36s cubic-bezier(.2,1.4,.4,1) both}
.k-gold{animation:tgPop .3s ease-out both,goldPulse .5s .3s ease-in-out infinite alternate}
.k-trap{animation:tgPop .26s ease-out both}
@keyframes tgDrop{from{transform:translateY(-130%) rotate(-12deg)}to{transform:none}}
@keyframes tgL{from{transform:translateX(-160%) rotate(-20deg)}to{transform:none}}
@keyframes tgR{from{transform:translateX(160%) rotate(20deg)}to{transform:none}}
@keyframes tgPop{from{transform:scale(.3)}to{transform:scale(1)}}
@keyframes goldPulse{to{transform:scale(1.12)}}
.fx{position:absolute;z-index:4;pointer-events:none;font:400 22px var(--hd);letter-spacing:.05em;color:var(--gold);-webkit-text-stroke:1.5px var(--ink);paint-order:stroke fill;text-shadow:2px 2px 0 var(--ink);animation:fxUp .7s ease-out forwards}
.fx.bad{color:#fca5a5}
@keyframes fxUp{from{opacity:1;transform:translateY(0) scale(.8)}to{opacity:0;transform:translateY(-46px) scale(1.3)}}
.overlay-start{position:absolute;inset:0;z-index:5;display:flex;flex-direction:column;gap:10px;align-items:center;justify-content:center;padding:0 18px;background:rgba(0,0,0,.55)}
.overlay-start p{font:800 14px/1.4 var(--ui);text-shadow:0 1px 3px #000;max-width:26ch}
.game-summary{font:700 22px var(--pos);letter-spacing:.05em;text-shadow:0 2px 3px rgba(0,0,0,.6);min-height:24px}
.btn-group{display:flex;flex-wrap:wrap;gap:8px;justify-content:center;align-items:center}
@keyframes hitShake{25%{transform:translateX(-7px)}75%{transform:translateX(7px)}}
.legend{display:flex;gap:12px;align-items:center;justify-content:center;font:700 14px var(--pos);letter-spacing:.06em;color:#fff;text-shadow:0 1px 3px rgba(0,0,0,.8)}
.legend span{display:inline-flex;align-items:center;gap:4px}
.legend img{width:22px;height:22px;object-fit:contain}

/* 6. lilin: kue lebih besar, lilin menempel di atasnya */
#sc_candle .moon{position:absolute;right:6%;top:3%;width:clamp(50px,calc(14*var(--vw)),80px);aspect-ratio:1;border-radius:50%;background:radial-gradient(circle at 36% 34%,#fffbe8,#f6e7a8 70%);box-shadow:0 0 30px 8px rgba(255,240,170,.45);z-index:0}
.skyline{position:absolute;left:0;right:0;bottom:0;height:74px;z-index:0;background:var(--sky) bottom/100% 100% no-repeat;pointer-events:none}
.candle-row{display:flex;gap:clamp(12px,calc(4*var(--vw)),22px);align-items:flex-end;margin-bottom:-14px}
.screen>.candle-row{z-index:3}
.candle-btn{border:0;background:none;cursor:pointer;display:flex;flex-direction:column;align-items:center}
.candle-btn .flame{width:clamp(20px,4.4dvh,30px);height:auto;animation:flameWiggle .45s ease-in-out infinite alternate;transition:opacity .3s,transform .3s;transform-origin:50% 100%}
.candle-btn .num{min-width:clamp(46px,9dvh,64px);padding:6px;font:400 clamp(30px,6.5dvh,46px)/1 var(--hd);color:#fff;background:var(--red-lt);border:3px solid #fff;border-radius:10px;box-shadow:0 4px 0 rgba(0,0,0,.4)}
.candle-btn.blown .flame{opacity:0;transform:translateY(-8px) scale(.4);animation:none}
@keyframes flameWiggle{from{transform:rotate(-5deg) scale(1)}to{transform:rotate(5deg) scale(1.1)}}
.cake-icon svg{width:clamp(110px,20dvh,170px);height:auto;filter:drop-shadow(0 4px 0 rgba(0,0,0,.35))}

/* 7. surat: A+ dan penutup komik */
#sc_letter::before{content:"";position:absolute;left:0;right:0;top:0;height:34px;z-index:1;background:var(--bunting) top/100% 100% no-repeat;pointer-events:none}
#sc_letter .skyline{height:64px}
.gift-box-btn{position:relative;isolation:isolate;border:0;background:none;width:min(250px,calc(66*var(--vw)));cursor:pointer;animation:floatGentle 1.6s ease-in-out infinite;filter:drop-shadow(0 8px 0 rgba(0,0,0,.35))}
.gift-box-btn svg{display:block;width:100%;height:auto;overflow:visible}
.gift-box-btn .flap{transform-box:fill-box;transform-origin:50% 0;transition:transform .55s cubic-bezier(.3,1.3,.5,1)}
.gift-box-btn.open{animation:none}
.gift-box-btn.open .flap{transform:scaleY(-1)}
.reward-panel{width:100%;max-width:440px;flex:1;min-height:0;overflow:hidden;display:flex;flex-direction:column;gap:10px;align-items:center;padding:6px 2px 4px}
.reward-panel .cta-btn{min-width:0;padding:9px 16px;font-size:14px}
.closing-txt{font:400 clamp(36px,6.4dvh,46px)/1 var(--script);max-width:20ch;color:var(--gold);text-shadow:0 2px 0 rgba(0,0,0,.5);text-wrap:balance;flex:none}
.rank-line{flex:none}
.letter-box{width:100%;flex:1;min-height:0;overflow-y:auto;text-align:left;border-radius:6px;background:#fffdf4;color:#2f2616;font:600 16px/1.7 var(--ui);border:4px solid var(--ink);box-shadow:6px 6px 0 rgba(0,0,0,.5);transform-origin:50% 100%;animation:letterRise .6s cubic-bezier(.2,1.2,.4,1) both}
.letter-box.big{font-size:20px}
.lt-head{position:sticky;top:0;z-index:2;padding:8px 16px 6px;background:var(--gold);border-bottom:4px solid var(--ink);font:400 22px/1.1 var(--hd);letter-spacing:.06em;color:var(--ink);overflow-wrap:anywhere}
.lt-body{padding:1.7em 18px 1.2em;background:repeating-linear-gradient(180deg,transparent 0 calc(1.7em - 1px),rgba(29,94,168,.22) calc(1.7em - 1px) 1.7em)}
.lt-sign{font:400 40px/1.1 var(--script);color:var(--red);text-align:right;margin-top:.2em;opacity:0;animation:parIn .5s ease forwards}
.letter-box p{white-space:pre-line;margin:0 0 1.7em;opacity:0;animation:parIn .5s ease forwards}
.tbc{font:400 26px/1 var(--hd);letter-spacing:.06em;color:var(--red);text-align:center;margin-top:1em;transform:skewX(-6deg);-webkit-text-stroke:1px var(--ink);paint-order:stroke fill}
@keyframes letterRise{from{transform:translateY(40px) scale(.9);opacity:0}to{transform:none;opacity:1}}
@keyframes parIn{to{opacity:1}}

/* narator */
.narrator{position:absolute;left:0;right:0;bottom:0;z-index:30;height:calc(var(--nar) + env(safe-area-inset-bottom,0px));padding:0 12px env(safe-area-inset-bottom,0px);display:flex;align-items:center;gap:10px;pointer-events:none;transition:opacity .35s}
body.booting .narrator{opacity:0}
.nar-avatar{flex:none;width:54px;height:54px;display:grid;place-items:center;font-size:34px;border:0;background:none;pointer-events:auto;cursor:pointer}
.nar-avatar img{width:100%;height:100%;object-fit:contain;filter:drop-shadow(0 2px 0 var(--ink))}
.nar-bubble{flex:1;max-width:520px;background:var(--cream);color:var(--ink);border:2px solid var(--ink);border-radius:14px;padding:8px 12px;font:800 13px/1.35 var(--ui);box-shadow:0 4px 0 rgba(0,0,0,.4);transition:opacity .3s,transform .3s}
.nar-bubble small{display:block;font:700 13px var(--pos);letter-spacing:.08em;color:var(--red)}
.narrator.mini .nar-bubble{opacity:0;transform:translateX(-12px)}

.modal{position:absolute;inset:0;z-index:95;background:rgba(0,0,0,.82);display:flex;flex-direction:column;gap:12px;align-items:center;justify-content:center;padding:20px;text-align:center}
.modal img{max-width:100%;max-height:68dvh;border-radius:6px;box-shadow:0 10px 30px #000}
.demo-switch{position:absolute;left:8px;top:calc(var(--top) + env(safe-area-inset-top,0px) + 2px);z-index:72;display:flex;gap:4px;padding:4px;border-radius:6px;background:rgba(0,0,0,.65)}
.demo-switch button{border:1px solid #fff;background:none;color:#fff;padding:3px 8px;font:800 11px var(--ui);cursor:pointer}
.demo-switch button.on{background:var(--gold);color:#111}

/* responsif HP: arena lebih tinggi, legend disembunyikan */
@media (max-width:899px){.arena{height:min(43dvh,380px)}.legend{display:none}}
@media (max-height:760px){.legend{display:none}}
#sc_game{gap:clamp(4px,1dvh,10px)}
@media (max-height:600px){:root{--top:48px}.cta-btn{padding:8px 14px}.desc{font-size:13px}.legend{display:none}}
@media (prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:.01ms!important;animation-iteration-count:1!important;transition-duration:.01ms!important}}

/* PC (>=900px): layar penuh */
@media (min-width:900px) and (min-height:560px){
  :root{--W:100vw;--col:720px;--awb:clamp(120px,min(16vw,34dvh),300px)}
  #stage{border-radius:0;box-shadow:none}
  .screen{padding:0 5vw}
  .screen>*:not(.dc):not(.speed):not(.skyline){max-width:var(--col)}
  .pgborder{display:block}
  .att{--ov:calc(var(--dw)*.3)}
  .att.lo{--ov:calc(var(--dw)*.06)}
  .att.xs{--sk:.42}
  .bx{display:grid}
  .frame{width:min(26vw,340px)}
  .net-corner{width:170px}
  .arena{width:min(760px,90%);height:clamp(180px,calc(100dvh - 430px),460px)}
  .scrap-card{width:min(360px,calc(46dvh*.8));max-height:46dvh}
  #sc_scrapbook .hold::before{width:min(360px,calc(46dvh*.8));max-height:46dvh}
  .bubble{max-width:560px}
  .q-choices{max-width:560px}
  .reward-panel{max-width:680px}
  .letter-box{font-size:17px}
  .letter-box.big{font-size:21px}
  .narrator{padding-left:max(12px,calc(50vw - 360px));padding-right:max(12px,calc(50vw - 360px))}
  .cta-btn:hover:not(:active){filter:brightness(1.08);transform:translateY(-2px)}
  .q-btn:hover:not(:active):not(:disabled){filter:brightness(1.12)}
  .gift-btn:hover svg{transform:scale(1.1)}
  .scrap-card:hover{filter:brightness(1.04)}
}
@media (min-width:1100px) and (min-height:560px){
  .frame{width:min(24vw,420px)}
  #sc_candle .moon{right:6%;top:4%;width:110px}
}
/* ===== akhir PART 2 – lanjut ke PART 3 (HTML) ===== */
{{-- ===== PART 3/5 – HTML body (v11). Ganti dari <body ...> sampai </div>{{-- /#stage --}} ===== --}}
</style>
</head>
<body class="booting" data-scene="film">
<div id="stage">
<div class="vignette" aria-hidden="true"></div>
<div class="ht" aria-hidden="true"></div>
<div class="pgborder" aria-hidden="true"></div>

<div id="ytHost" aria-hidden="true"><iframe id="ytFrame" title="Lagu" tabindex="-1" allow="autoplay; encrypted-media" referrerpolicy="strict-origin-when-cross-origin"></iframe></div>
<script>(function(){var f=document.getElementById('ytFrame');f.addEventListener('load',function(){try{f.contentWindow.postMessage(JSON.stringify({event:'listening'}),'*')}catch(e){}});f.src='https://www.youtube.com/embed/{{ $youtubeId }}?playsinline=1&rel=0&controls=0&modestbranding=1&loop=1&playlist={{ $youtubeId }}&enablejsapi=1&origin='+encodeURIComponent(location.origin);})();</script>
<canvas id="confCanvas" aria-hidden="true"></canvas>

<header class="top-bar">
  <button class="icon-btn inv" id="btnPrevStep" type="button" aria-label="Kembali">◀</button>
  <div class="step-dots" id="stepDots"></div>
  <button class="icon-btn inv" id="btnAudioFab" type="button" aria-label="Putar atau jeda lagu">♪</button>
</header>

{{-- 1. FILM PEMBUKA --}}
<section class="screen active" id="sc_film">
  <div class="dc beam" aria-hidden="true"></div>
  <img class="film-logo anim-pulse" src="{{ $decor['logo'] }}" alt="" onerror="this.remove()">
  <div class="film-reel-tag">NOW PRINTING • ISSUE #1</div>
  <div class="film-title" id="filmTitle"></div>
  <div class="film-caption" id="filmCaption" role="status">Menyiapkan gulungan cerita…</div>
  <div class="film-bar">
    <span class="att film-run" id="filmHang" aria-hidden="true"><img src="{{ $decor['jump'] }}" alt="" onerror="this.remove()"></span>
    <div class="film-meter"><i id="filmProgress"></i></div>
  </div>
</section>

{{-- 2. COVER --}}
<section class="screen" id="sc_cover">
  <div class="speed" aria-hidden="true"></div>
  <img class="dc frame frame-tl px-far" src="{{ $decor['frame'] }}" alt="" onerror="this.remove()">
  <img class="dc frame frame-br px-far" src="{{ $decor['frame'] }}" alt="" onerror="this.remove()">
  <div class="hold">
    <span class="att lo p-tr anim-swing" aria-hidden="true"><img src="{{ $decor['hang'] }}" alt="" onerror="this.remove()"></span>
    <div class="script-title big">Happy Birthday!</div>
  </div>
  <div class="to-label">@if($celebrantAge > 0)Ulang tahun ke-{{ $celebrantAge }} untuk @else Untuk @endif</div>
  <div class="name-script" id="recipientHeading"></div>
  <h1 class="poster-sub" id="heroHeading" tabindex="-1"></h1>
  <div class="poster-sub hidden" id="senderMeta"></div>
  <div class="cover-row hold">
    <span class="att md p-br" aria-hidden="true"><img class="flip" src="{{ $decor['jump'] }}" alt="" onerror="this.remove()"><span class="bx"><b>BANG!</b></span></span>
    <button class="music-disc" id="discToggle" type="button" aria-label="Putar atau jeda lagu">♪</button>
    <button class="gift-btn" id="btnBeginJourney" type="button">
      <svg viewBox="0 0 64 64" aria-hidden="true"><rect x="8" y="26" width="48" height="32" rx="3" fill="#1d5ea8" stroke="#0b1020" stroke-width="4"/><rect x="5" y="18" width="54" height="12" rx="3" fill="#2f7fe0" stroke="#0b1020" stroke-width="4"/><path d="M32 18V58" stroke="#d6232f" stroke-width="7"/><path d="M32 18C22 6 12 12 20 18M32 18C42 6 52 12 44 18" fill="none" stroke="#0b1020" stroke-width="4" stroke-linecap="round"/></svg>
      Ketuk untuk membuka
    </button>
  </div>
</section>

{{-- 3. GALERI --}}
<section class="screen" id="sc_scrapbook">
  <img class="dc frame frame-tr px-far" src="{{ $decor['frame'] }}" alt="" onerror="this.remove()">
  <img class="dc frame frame-bl px-far" src="{{ $decor['frame'] }}" alt="" onerror="this.remove()">
  <h2 class="script-title" tabindex="-1">Galeri Kenangan</h2>
  <div class="hold">
    <span class="att p-tr anim-swing" aria-hidden="true"><img src="{{ $decor['hang'] }}" alt="" onerror="this.remove()"></span>
    <span class="att p-bl" aria-hidden="true"><img src="{{ $decor['jump'] }}" alt="" onerror="this.remove()"><span class="bx l blue"><b>OMG!</b></span></span>
    <button class="scrap-card" id="scrapCardBtn" type="button" aria-label="Foto berikutnya"></button>
  </div>
  <div class="photo-counter" id="scrapCounter"></div>
  <div class="thumbs" id="scrapThumbs"></div>
  <button class="cta-btn" data-go-next type="button">Lanjut ▶</button>
  <div class="filmstrip dc" aria-hidden="true"></div>
</section>

{{-- 4. KUIS --}}
<section class="screen" id="sc_quiz">
  <img class="dc frame frame-tl px-far" src="{{ $decor['frame'] }}" alt="" onerror="this.remove()">
  <img class="dc frame frame-br px-far" src="{{ $decor['frame'] }}" alt="" onerror="this.remove()">
  <h2 class="script-title" tabindex="-1">Tebak-tebakan Seru</h2>
  <div class="quiz-badge">
    <img class="d-logo-badge" src="{{ $decor['logo'] }}" alt="" onerror="this.remove()">
    <span id="quizStepLabel">PERTANYAAN 1</span>
  </div>
  <div class="pips" id="quizPips" aria-hidden="true"></div>
  <div class="hold">
    <span class="att md p-bl" aria-hidden="true"><img src="{{ $decor['shoot'] }}" alt="" onerror="this.remove()"></span>
    <span class="att sm p-c" aria-hidden="true"><img class="crack" src="{{ $decor['crack'] }}" alt="" onerror="this.remove()"></span>
    <div class="bubble"><div class="q-prompt" id="quizQuestion"></div></div>
  </div>
  <div class="q-choices" id="quizChoices"></div>
  <div class="q-note" id="quizFeedback" role="status"></div>
  <button class="cta-btn hidden" id="btnQuizNext" data-go-next type="button">Lanjut misi ▶</button>
  <button class="cta-btn light" id="btnSkipQuiz" data-go-next type="button">Lewati kuis</button>
</section>

{{-- 5. GAME --}}
<section class="screen" id="sc_game">
  <div class="speed" aria-hidden="true"></div>
  <img class="dc frame frame-tl px-far" src="{{ $decor['frame'] }}" alt="" onerror="this.remove()">
  <img class="dc frame frame-br px-far" src="{{ $decor['frame'] }}" alt="" onerror="this.remove()">
  <div class="hold">
    <span class="att xs lo p-tr anim-swing" aria-hidden="true"><img src="{{ $decor['hang'] }}" alt="" onerror="this.remove()"></span>
    <span class="att xs lo p-bl" aria-hidden="true"><img src="{{ $decor['shoot'] }}" alt="" onerror="this.remove()"></span>
    <h2 class="script-title" tabindex="-1">Tangkap Spider-Chibi</h2>
  </div>
  <div class="hud-row">
    <span>⭐ <span id="gameScore">0</span></span>
    <span>⏱️ <span id="gameSec">20</span>s</span>
    <span class="lives" id="gameLives" aria-label="Nyawa"></span>
    <span class="combo" id="gameCombo" aria-live="off"></span>
  </div>
  <div class="meter"><i id="gameTimeBar"></i></div>
  <div class="arena" id="gameArena">
    <img class="dc net-corner" src="{{ $decor['net'] }}" alt="" onerror="this.remove()">
    <div class="overlay-start" id="gameStartWrap">
      <p id="gameHint">Ketuk Spider-Chibi sebelum kabur. Hindari topeng retak!</p>
      <button class="cta-btn gold" id="btnStartGame" type="button">Mulai tangkap!</button>
      <button class="cta-btn light" id="btnSkipGame" type="button">Lewati game</button>
    </div>
  </div>
  <div class="legend">
    <span><img src="{{ $decor['hang'] }}" alt="" onerror="this.remove()">+10</span>
    <span><img src="{{ $decor['logo'] }}" alt="" onerror="this.remove()">+30</span>
    <span><img src="{{ $decor['crack'] }}" alt="" onerror="this.remove()">hindari!</span>
  </div>
  <div class="game-summary" id="gameResult" role="status"></div>
  <div class="btn-group">
    <button class="cta-btn hidden" id="btnGameNext" data-go-next type="button">Tiup lilin ▶</button>
    <button class="cta-btn light hidden" id="btnRetryGame" type="button">Main lagi</button>
  </div>
</section>

{{-- 6. LILIN --}}
<section class="screen" id="sc_candle">
  <div class="moon" aria-hidden="true"></div>
  <div class="skyline" aria-hidden="true"></div>
  <img class="dc frame frame-tr px-far" src="{{ $decor['frame'] }}" alt="" onerror="this.remove()">
  <img class="dc frame frame-bl px-far" src="{{ $decor['frame'] }}" alt="" onerror="this.remove()">
  <div class="hold">
    <span class="att md lo l p-tl anim-swing" aria-hidden="true"><img src="{{ $decor['hang'] }}" alt="" onerror="this.remove()"><span class="bx l blue"><b>WISH!</b></span></span>
    <h2 class="script-title" tabindex="-1">Buat Permohonan</h2>
  </div>
  <div class="candle-row" id="candleRow"></div>
  <div class="cake-icon" aria-hidden="true">
    <svg viewBox="0 0 100 70"><rect x="10" y="34" width="80" height="32" rx="5" fill="#fff9ec" stroke="#0b1020" stroke-width="4"/><path d="M10 44c10 8 20-6 30 2s20-6 30 2 15-2 20 0V34H10Z" fill="#d6232f" stroke="#0b1020" stroke-width="4" stroke-linejoin="round"/><rect x="4" y="62" width="92" height="6" rx="3" fill="#f7c92b" stroke="#0b1020" stroke-width="3"/></svg>
  </div>
  <div class="desc" id="candleGuide">Ketuk lilin untuk memadamkan, atau tiup lewat mikrofon.</div>
  <div class="btn-group hold">
    <span class="att md p-br" aria-hidden="true"><img class="flip" src="{{ $decor['shoot'] }}" alt="" onerror="this.remove()"></span>
    <button class="cta-btn gold" id="btnMicBlow" type="button">🎤 Tiup lewat mic</button>
    <button class="cta-btn light" id="btnSkipCandle" data-go-next type="button">Lewati</button>
    <button class="cta-btn hidden" id="btnToLetter" data-go-next type="button">Buka surat ▶</button>
  </div>
</section>

{{-- 7. SURAT --}}
<section class="screen" id="sc_letter">
  <div class="skyline" aria-hidden="true"></div>
  <img class="dc frame frame-tl px-far" src="{{ $decor['frame'] }}" alt="" onerror="this.remove()">
  <img class="dc frame frame-br px-far" src="{{ $decor['frame'] }}" alt="" onerror="this.remove()">
  <h2 class="script-title" id="letterTitle" tabindex="-1">Surat untukmu</h2>
  <button class="gift-box-btn" id="btnOpenLetter" type="button" aria-label="Buka surat kejutan">
    <span class="att p-tr anim-swing" aria-hidden="true"><img src="{{ $decor['hang'] }}" alt="" onerror="this.remove()"></span>
    <span class="att p-bl" aria-hidden="true"><img src="{{ $decor['jump'] }}" alt="" onerror="this.remove()"><span class="bx l blue"><b>YAY!</b></span></span>
    <svg viewBox="0 0 240 150" aria-hidden="true"><rect x="4" y="4" width="232" height="142" rx="8" fill="#8f0f1c" stroke="#0b1020" stroke-width="5"/><rect x="26" y="40" width="188" height="90" fill="#fff9ec" stroke="#0b1020" stroke-width="3"/><path d="M6 146 L120 76 L234 146" fill="#a3121f" stroke="#0b1020" stroke-width="5" stroke-linejoin="round"/><g class="flap"><path d="M6 8 L120 92 L234 8Z" fill="#c01626" stroke="#0b1020" stroke-width="5" stroke-linejoin="round"/><circle cx="120" cy="92" r="17" fill="#f7c92b" stroke="#0b1020" stroke-width="4"/><path d="M120 101C108 92 108 84 114 83C117 83 119 85 120 87C121 85 123 83 126 83C132 84 132 92 120 101Z" fill="#c01626"/></g></svg>
  </button>
  <div class="desc" id="letterPrompt">Ketuk amplop untuk membaca pesannya.</div>
  <div class="reward-panel hidden" id="rewardPanel">
    <div class="closing-txt" id="closingHeading"></div>
    <div class="poster-sub rank-line hidden" id="rankLine"></div>
    <div class="letter-box" id="letterPaper" tabindex="0"></div>
    <div class="btn-group">
      <button class="cta-btn light" id="btnFont" type="button" aria-label="Perbesar tulisan surat">A+</button>
      <button class="cta-btn" id="btnSavePng" type="button">Simpan kartu</button>
      <a class="cta-btn gold hidden" id="btnWaReply" href="#" target="_blank" rel="noopener">Balas <span id="waSenderLabel"></span></a>
      <button class="cta-btn light" id="btnRestartAll" type="button">Ulangi</button>
    </div>
  </div>
</section>

<div class="narrator" id="narratorBox" aria-live="polite">
  <button class="nar-avatar anim-swing" id="narAvatar" type="button" aria-label="Tampilkan catatan Chibi"><img src="{{ $decor['logo'] }}" alt="" onerror="this.replaceWith('🕷️')"></button>
  <div class="nar-bubble"><small>CHIBI NOTE</small><span id="narText"></span></div>
</div>

<div class="demo-switch hidden" id="demoToneSwitch" role="group" aria-label="Gaya narator demo">
  <button type="button" data-tone="lucu" class="on">Lucu</button>
  <button type="button" data-tone="tulus">Tulus</button>
</div>

<div class="modal hidden" id="cardModal" role="dialog" aria-label="Kartu ulang tahun">
  <img id="cardImg" alt="Kartu ulang tahun">
  <p>Tekan lama gambar untuk menyimpannya.</p>
  <button class="cta-btn light" id="btnCloseModal" type="button">Tutup</button>
</div>

{{-- kunci waktu --}}
<div class="lock hidden" id="lockBox" role="status">
  <img src="{{ $decor['logo'] }}" alt="" onerror="this.remove()">
  <div class="lock-title">KEJUTAN BELUM DIBUKA</div>
  <div class="desc" id="lockWhen"></div>
  <div class="lock-count" id="lockCount">--:--:--</div>
</div>
</div>{{-- /#stage --}}
{{-- ===== akhir PART 3 – lanjut ke PART 4 (JS paruh pertama, mulai dari <script> const giftCfg) ===== --}}

<script>
/* ===== PART 4/5 – JS paruh pertama (v11): config → galeri → kuis ===== */
const giftCfg = {
  demo: {{ $toJs($isDemoMode) }},
  tone: {{ $toJs($narrationTone) }},
  codename: {{ $toJs($codename) }},
  rival: {{ $toJs($rivalName) }},
  closing: {{ $toJs($closingLine) }},
  sender: {{ $toJs(data_get($giftData, 'sender_name') ?: ($isDemoMode ? 'Pengirim' : '')) }},
  recipient: {{ $toJs(data_get($giftData, 'recipient_name') ?: 'Kamu') }},
  whatsapp: {{ $toJs($waNumber) }},
  age: {{ $toJs($celebrantAge) }},
  photos: {{ $toJs($galleryItems) }},
  quiz: {{ $toJs($quizQuestions) }},
  letter: {{ $toJs($letterBody) }},
  trackUrl: {{ $toJs($eventTrackUrl) }},
  decor: {{ $toJs($decor) }},
  bgs: {{ $toJs(array_values(array_map($bgUrl, array_keys($bgFiles)))) }},
  unlockAt: {{ $toJs($unlockIso) }},
  serverNow: {{ $toJs($serverNowMs) }}
};

const elById = id => document.getElementById(id);
const mk = (tag, cls, text) => { const n = document.createElement(tag); if (cls) n.className = cls; if (text != null) n.textContent = text; return n; };
const randRange = (min, max) => min + Math.random() * (max - min);
const clampNum = (val, min, max) => Math.max(min, Math.min(max, val));
const sleep = ms => new Promise(r => setTimeout(r, ms));
const prefersReduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
const isMobileView = innerWidth < 720;
const vib = ms => { if (!prefersReduced && navigator.vibrate) navigator.vibrate(ms); };
const shuffle = arr => { for (let i = arr.length - 1; i > 0; i--) { const j = Math.random() * (i + 1) | 0; [arr[i], arr[j]] = [arr[j], arr[i]]; } return arr; };
const gameStats = { rank: null, score: 0, played: false };
const stageEl = elById('stage');

function sendAnalytics(eventName, meta) {
  if (!giftCfg.trackUrl) return;
  try {
    const payload = JSON.stringify(Object.assign({ event: eventName, step: currentStepIdx }, meta || {}));
    if (navigator.sendBeacon) navigator.sendBeacon(giftCfg.trackUrl, new Blob([payload], { type: 'application/json' }));
    else fetch(giftCfg.trackUrl, { method: 'POST', body: payload, keepalive: true, headers: { 'Content-Type': 'application/json' } });
  } catch (err) {}
}

/* parallax ringan di PC */
if (!isMobileView && !prefersReduced && matchMedia('(pointer:fine)').matches) {
  let pxRaf = 0;
  addEventListener('pointermove', e => {
    if (pxRaf) return;
    pxRaf = requestAnimationFrame(() => {
      pxRaf = 0;
      stageEl.style.setProperty('--px', (e.clientX / innerWidth - .5).toFixed(3));
      stageEl.style.setProperty('--py', (e.clientY / innerHeight - .5).toFixed(3));
    });
  });
}

/* konfeti */
const confCanvas = elById('confCanvas');
const confCtx = confCanvas.getContext('2d');
let canvasW = 0, canvasH = 0, confettiList = [], confRafId = 0;
function resizeConfettiCanvas() {
  const ratio = isMobileView ? 1 : Math.min(2, devicePixelRatio || 1);
  canvasW = stageEl.clientWidth;
  canvasH = stageEl.clientHeight;
  confCanvas.width = canvasW * ratio;
  confCanvas.height = canvasH * ratio;
  confCtx.setTransform(ratio, 0, 0, ratio, 0, 0);
}
let resizeTimer = 0;
addEventListener('resize', () => { clearTimeout(resizeTimer); resizeTimer = setTimeout(resizeConfettiCanvas, 150); });
resizeConfettiCanvas();

function spawnConfetti(count) {
  if (prefersReduced || count <= 0) return;
  count = isMobileView ? Math.ceil(count * .55) : count;
  const palette = ['#d6161f', '#0f4fa8', '#facc15', '#ffffff'];
  for (let i = 0; i < count && confettiList.length < (isMobileView ? 200 : 400); i++) {
    const fromLeft = i % 2 === 0;
    const angle = (fromLeft ? -1.05 : -Math.PI + 1.05) + randRange(-.45, .45);
    const speed = randRange(.35, 1) * Math.min(26, canvasH * .035);
    confettiList.push({ x: fromLeft ? 0 : canvasW, y: canvasH, vx: Math.cos(angle) * speed, vy: Math.sin(angle) * speed, w: randRange(6, 11), h: randRange(8, 14), rot: randRange(0, 6), vRot: randRange(-.3, .3), color: palette[Math.random() * palette.length | 0], age: 0, maxAge: randRange(140, 250) });
  }
  if (!confRafId) confRafId = requestAnimationFrame(stepConfetti);
}
function stepConfetti() {
  confCtx.clearRect(0, 0, canvasW, canvasH);
  confettiList = confettiList.filter(p => {
    p.vx *= .985; p.vy = (p.vy + .17) * .99; p.x += p.vx; p.y += p.vy; p.rot += p.vRot; p.age++;
    if (p.y > canvasH + 20 || p.age > p.maxAge) return false;
    confCtx.save(); confCtx.translate(p.x, p.y); confCtx.rotate(p.rot); confCtx.fillStyle = p.color; confCtx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h); confCtx.restore();
    return true;
  });
  confRafId = confettiList.length ? requestAnimationFrame(stepConfetti) : 0;
  if (!confRafId) confCtx.clearRect(0, 0, canvasW, canvasH);
}

/* audio */
let audioCtxInstance = 0;
function getAudioCtx() {
  const Ctor = window.AudioContext || window.webkitAudioContext;
  audioCtxInstance = audioCtxInstance || new Ctor();
  if (audioCtxInstance.state === 'suspended') audioCtxInstance.resume().catch(() => {});
  return audioCtxInstance;
}
function playSynthTone(freq, dur, waveType, vol) {
  if (prefersReduced) return;
  try {
    const ctx = getAudioCtx();
    const osc = ctx.createOscillator(), gain = ctx.createGain();
    osc.type = waveType || 'triangle';
    osc.frequency.value = freq;
    gain.gain.setValueAtTime(vol || .06, ctx.currentTime);
    gain.gain.exponentialRampToValueAtTime(.0001, ctx.currentTime + dur);
    osc.connect(gain); gain.connect(ctx.destination);
    osc.start(); osc.stop(ctx.currentTime + dur);
  } catch (err) {}
}
const sfx = {
  click: () => playSynthTone(520, .06, 'triangle', .05),
  pop: () => { playSynthTone(760, .05, 'triangle', .06); setTimeout(() => playSynthTone(980, .06, 'sine', .05), 40); },
  ok: () => { playSynthTone(587, .08, 'triangle', .07); setTimeout(() => playSynthTone(880, .14, 'triangle', .08), 80); },
  bad: () => { playSynthTone(220, .12, 'sawtooth', .06); setTimeout(() => playSynthTone(155, .16, 'sawtooth', .06), 95); },
  win: () => { [523, 659, 784, 1046].forEach((n, idx) => setTimeout(() => playSynthTone(n, .15, 'triangle', .08), idx * 105)); }
};

/* youtube: status "memutar" hanya dari event player */
const ytIframe = elById('ytFrame');
let audioWanted = 0, audioPlaying = 0;
const sendYtCommand = (func, args) => { try { ytIframe.contentWindow.postMessage(JSON.stringify({ event: 'command', func, args: args || [] }), '*'); } catch (err) {} };
addEventListener('message', ev => {
  if (ev.source !== ytIframe.contentWindow) return;
  try {
    const data = typeof ev.data === 'string' ? JSON.parse(ev.data) : ev.data;
    if (data.event === 'onReady' && audioWanted) sendYtCommand('playVideo');
    if (data.event === 'infoDelivery' && data.info && typeof data.info.playerState === 'number') {
      audioPlaying = data.info.playerState === 1 ? 1 : 0;
      refreshAudioUi();
    }
    if (data.event === 'onError') {
      audioWanted = 0; audioPlaying = 0;
      refreshAudioUi();
      say('Lagunya tidak bisa diputar di sini, kita lanjut tanpa musik ya.');
      sendAnalytics('music_error', { code: data.info });
    }
  } catch (err) {}
});
function refreshAudioUi() {
  elById('discToggle').classList.toggle('playing', !!audioPlaying);
  elById('btnAudioFab').textContent = audioPlaying ? '❚❚' : '♪';
}
function toggleMusic() {
  if (audioWanted) { audioWanted = 0; sendYtCommand('pauseVideo'); }
  else { audioWanted = 1; sendYtCommand('unMute'); sendYtCommand('setVolume', [80]); sendYtCommand('playVideo'); }
}
elById('discToggle').onclick = elById('btnAudioFab').onclick = () => { sfx.click(); toggleMusic(); };

/* narator */
const NARRATOR_LINES = {
  cover: { lucu: ['Edisi spesial hari ini baru terbit! Ketuk kado untuk membuka.', 'Ada kejutan seru di tiap halaman. Siap-siap ya!'], tulus: ['Selamat ulang tahun. Semoga hari ini penuh makna dan kebahagiaan.', 'Ketuk kado untuk membuka halaman berikutnya.'] },
  scrapbook: { lucu: ['Ketuk atau geser kartunya buat lihat momen berikutnya!', 'Awas, Spider-Chibi suka ngintip dari pinggir!'], tulus: ['Setiap potongan cerita di sini menyimpan kenangan hangat.', 'Ketuk atau geser kartu untuk melihat foto lain.'] },
  quiz: { lucu: ['Tiap jawaban benar bikin topeng makin retak!', 'Santai, ini pemanasan sebelum misi tangkap Spider-Chibi.'], tulus: ['Beberapa pertanyaan ringan tentang momen berkesan.', 'Pilih jawaban yang paling pas menurutmu.'] },
  game: { lucu: ['Ketuk Spider-Chibi sebelum kabur. Hindari topeng retak 💥', `Awas, topeng retak itu jebakan ${giftCfg.rival}! Kepala emas bernilai 30 poin.`], tulus: ['Ketuk karakter yang muncul untuk mengumpulkan poin.', 'Hindari topeng retak agar nyawamu tidak berkurang.'] },
  candle: { lucu: ['Buat permohonan dulu, lalu padamkan lilinnya!', 'Bisa diketuk langsung atau ditiup lewat mikrofon.'], tulus: ['Ambil napas sejenak dan padamkan lilin dengan doa terbaik.', 'Ketuk lilin atau gunakan mikrofon.'] },
  letter: { lucu: ['Amplop kejutan sudah menanti! Jangan lupa simpan kartunya.', 'Bisa langsung balas ke WhatsApp juga!'], tulus: ['Pesan khusus ini disiapkan tulus untukmu.', 'Ketuk amplop untuk membacanya.'] }
};
let narTimer = 0, narIdx = 0;
function say(text, holdMs) {
  elById('narText').textContent = text;
  const box = elById('narratorBox');
  box.classList.remove('mini');
  clearTimeout(narTimer);
  narTimer = setTimeout(() => box.classList.add('mini'), holdMs || 4500);
}
elById('narAvatar').onclick = () => {
  const list = (NARRATOR_LINES[STEPS[currentStepIdx]] || {})[giftCfg.tone] || [];
  if (list.length) { narIdx = (narIdx + 1) % list.length; say(list[narIdx]); }
};

/* langkah dinamis + step dots berlabel & bisa diklik + mode malam */
const STEPS = ['film', 'cover'];
if (giftCfg.photos.length) STEPS.push('scrapbook');
if (giftCfg.quiz.length) STEPS.push('quiz');
STEPS.push('game', 'candle', 'letter');
let tapRunning = false, currentStepIdx = 0;
const dotsWrap = elById('stepDots');
const STEP_LABELS = { cover: 'COVER', scrapbook: 'GALERI', quiz: 'KUIS', game: 'GAME', candle: 'LILIN', letter: 'SURAT' };
STEPS.slice(1).forEach((k, i) => {
  const d = document.createElement('i');
  d.dataset.l = STEP_LABELS[k];
  d.onclick = () => { if (i + 1 < currentStepIdx) { sfx.click(); goToStep(i + 1); } };
  dotsWrap.appendChild(d);
});
document.body.classList.toggle('night', new Date().getHours() >= 18 || new Date().getHours() < 5);

function goToStep(idx) {
  idx = clampNum(idx, 0, STEPS.length - 1);
  const key = STEPS[idx];
  if (tapRunning && key !== 'game') abortTapGame();
  currentStepIdx = idx;
  document.querySelectorAll('.screen').forEach(sec => sec.classList.toggle('active', sec.id === 'sc_' + key));
  elById('btnPrevStep').classList.toggle('inv', idx <= 1);
  elById('btnAudioFab').classList.toggle('inv', idx === 0);
  dotsWrap.querySelectorAll('i').forEach((dot, i) => {
    dot.classList.toggle('done', i + 1 < idx);
    dot.classList.toggle('on', i + 1 === idx);
  });
  document.body.dataset.scene = key;
  narIdx = 0;
  const list = (NARRATOR_LINES[key] && NARRATOR_LINES[key][giftCfg.tone]) || [];
  if (list.length) say(list[0], (key === 'game' || key === 'quiz') ? 9000 : 4500);
  const heading = document.querySelector('#sc_' + key + ' h1, #sc_' + key + ' h2');
  if (heading && idx > 1) heading.focus({ preventScroll: true });
  if (idx > 1 && (key === 'game' || key === 'candle') && !prefersReduced) {
    const fl = mk('div', 'tap-flash'); stageEl.appendChild(fl); setTimeout(() => fl.remove(), 180);
  }
  sendAnalytics('step_enter', { step_name: key });
}
const nextStep = () => goToStep(currentStepIdx + 1);
elById('btnPrevStep').onclick = () => { sfx.click(); goToStep(currentStepIdx - 1); };
document.querySelectorAll('[data-go-next]').forEach(btn => { btn.onclick = () => { sfx.pop(); nextStep(); }; });

/* label: codename + pengirim digabung jadi satu baris */
elById('filmTitle').textContent = giftCfg.codename.toUpperCase();
elById('heroHeading').textContent = giftCfg.codename.toUpperCase() + (giftCfg.sender ? ' • DARI ' + giftCfg.sender.toUpperCase() : '');
elById('recipientHeading').textContent = giftCfg.recipient;
elById('senderMeta').classList.add('hidden');
elById('gameHint').textContent = `Ketuk Spider-Chibi sebelum kabur. Hindari topeng retak milik ${giftCfg.rival}!`;

if (giftCfg.demo) {
  const sw = elById('demoToneSwitch');
  sw.classList.remove('hidden');
  sw.querySelectorAll('[data-tone]').forEach(btn => {
    btn.onclick = () => {
      giftCfg.tone = btn.dataset.tone;
      sw.querySelectorAll('[data-tone]').forEach(x => x.classList.toggle('on', x === btn));
      sfx.click();
    };
  });
}

/* loading */
function preloadAndStart() {
  goToStep(0);
  const urls = [...new Set([...Object.values(giftCfg.decor), ...giftCfg.bgs, ...giftCfg.photos.map(p => p.url)])];
  const fontJob = document.fonts && document.fonts.ready ? Promise.race([document.fonts.ready, sleep(2500)]) : Promise.resolve();
  const jobs = urls.map(u => new Promise(r => { const im = new Image(); im.onload = im.onerror = r; im.src = u; })).concat(fontJob);
  let done = 0;
  jobs.forEach(j => j.then(() => {
    const pct = Math.round(++done / jobs.length * 100);
    elById('filmProgress').style.width = pct + '%';
    elById('filmHang').style.setProperty('--p', pct);
    if (pct >= 45) elById('filmCaption').textContent = 'Memasang jaring & dekorasi…';
    if (pct >= 90) elById('filmCaption').textContent = 'Halaman pertama siap!';
  }));
  Promise.all([Promise.race([Promise.all(jobs), sleep(6000)]), sleep(1000)]).then(() => {
    elById('filmProgress').style.width = '100%';
    setTimeout(() => { document.body.classList.remove('booting'); goToStep(1); }, 300);
  });
}

/* kunci waktu (kosmetik; penegakan sebenarnya di controller) */
(function startOrLock() {
  if (!giftCfg.unlockAt) { preloadAndStart(); return; }
  const target = Date.parse(giftCfg.unlockAt);
  if (isNaN(target)) { preloadAndStart(); return; }
  const offset = giftCfg.serverNow - Date.now();
  const box = elById('lockBox');
  box.classList.remove('hidden');
  try {
    elById('lockWhen').textContent = 'Dibuka pada ' + new Date(target).toLocaleString('id-ID', { dateStyle: 'full', timeStyle: 'short' });
  } catch (err) {}
  const pad = n => String(n).padStart(2, '0');
  const tick = () => {
    const left = target - (Date.now() + offset);
    if (left <= 0) {
      clearInterval(timer);
      box.classList.add('hidden');
      preloadAndStart();
      return;
    }
    const s = Math.floor(left / 1000);
    const d = Math.floor(s / 86400);
    elById('lockCount').textContent = (d ? d + ' hari ' : '') + `${pad(Math.floor(s % 86400 / 3600))}:${pad(Math.floor(s % 3600 / 60))}:${pad(s % 60)}`;
  };
  const timer = setInterval(tick, 1000);
  tick();
})();

elById('btnBeginJourney').onclick = () => {
  sfx.win();
  spawnConfetti(50);
  if (!audioWanted) toggleMusic();
  nextStep();
};

/* galeri: ketuk/geser + thumbnail */
let scrapIdx = 0;
const ROTS = [-2.5, 2.2, -1.2, 3, -3.2];
function renderScrapCard() {
  const card = elById('scrapCardBtn');
  card.classList.remove('flip');
  void card.offsetWidth;
  card.classList.add('flip');
  card.textContent = '';
  const total = giftCfg.photos.length;
  if (!total) return;
  const pos = ((scrapIdx % total) + total) % total;
  const item = giftCfg.photos[pos];
  card.style.setProperty('--rot', ROTS[pos % ROTS.length] + 'deg');
  const img = mk('img');
  img.alt = item.caption || 'Foto kenangan';
  img.onerror = () => { img.replaceWith(mk('span', '', '🕸️')); };
  img.src = item.url;
  card.append(img, mk('span', 'scrap-tape', `SCENE #${pos + 1}`));
  if (item.caption) card.append(mk('div', 'scrap-cap' + (item.caption.length > 40 ? ' long' : ''), item.caption));
  elById('scrapCounter').textContent = total > 1 ? `Foto ${pos + 1} dari ${total} • ketuk atau geser` : 'Foto 1 dari 1';
  const th = elById('scrapThumbs');
  th.textContent = '';
  if (total > 1) giftCfg.photos.forEach((p, i) => {
    const b = mk('button', i === pos ? 'on' : '');
    b.type = 'button'; b.setAttribute('aria-label', 'Foto ' + (i + 1));
    const im = mk('img'); im.alt = ''; im.src = p.url; b.appendChild(im);
    b.onclick = () => { sfx.pop(); scrapIdx = i; renderScrapCard(); };
    th.appendChild(b);
  });
}
renderScrapCard();
(function bindScrapGestures() {
  const card = elById('scrapCardBtn');
  let startX = 0;
  const step = dir => { sfx.pop(); scrapIdx += dir; renderScrapCard(); };
  card.addEventListener('pointerdown', e => { startX = e.clientX; });
  card.addEventListener('pointerup', e => {
    const dx = e.clientX - startX;
    step(dx > 40 ? -1 : 1);
  });
  card.addEventListener('click', e => { if (e.detail === 0) step(1); });
})();

/* kuis: petunjuk setelah 2 kali salah */
let qIdx = 0;
function renderQuizStep() {
  const total = giftCfg.quiz.length;
  const sc = elById('sc_quiz');
  sc.style.setProperty('--k', (0.4 + 0.6 * (total ? qIdx / total : 1)).toFixed(2));
  const pips = elById('quizPips');
  pips.textContent = '';
  for (let i = 0; i < total; i++) pips.appendChild(mk('i', i < qIdx ? 'done' : ''));
  elById('btnQuizNext').classList.add('hidden');
  elById('btnSkipQuiz').classList.remove('hidden');
  if (qIdx >= total) {
    elById('quizStepLabel').textContent = 'KUIS SELESAI';
    elById('quizQuestion').textContent = 'Semua tebak-tebakan terjawab!';
    elById('quizChoices').textContent = '';
    elById('quizFeedback').textContent = 'Waktunya misi tangkap Spider-Chibi!';
    elById('btnQuizNext').classList.remove('hidden');
    elById('btnSkipQuiz').classList.add('hidden');
    spawnConfetti(45);
    if (total) sendAnalytics('quiz_done', { total });
    return;
  }
  const currentQ = giftCfg.quiz[qIdx];
  let wrongs = 0;
  elById('quizStepLabel').textContent = `PERTANYAAN ${qIdx + 1} / ${total}`;
  elById('quizQuestion').textContent = currentQ.q;
  elById('quizFeedback').textContent = '';
  const wrap = elById('quizChoices');
  wrap.textContent = '';
  shuffle([currentQ.c, ...currentQ.w]).forEach(choiceText => {
    const btn = mk('button', 'q-btn', choiceText);
    btn.type = 'button';
    btn.onclick = () => {
      if (choiceText === currentQ.c) {
        wrap.querySelectorAll('button').forEach(b => b.disabled = true);
        btn.classList.add('right');
        sfx.ok(); vib(15);
        elById('quizFeedback').textContent = currentQ.f || 'Jawaban tepat!';
        qIdx++;
        sc.style.setProperty('--k', (0.4 + 0.6 * qIdx / total).toFixed(2));
        setTimeout(renderQuizStep, 900);
      } else {
        btn.classList.add('wrong');
        sfx.bad(); vib(40);
        elById('quizFeedback').textContent = 'Kurang pas, coba pilihan lain!';
        if (++wrongs >= 2) {
          const x = [...wrap.querySelectorAll('button')].find(b => !b.classList.contains('wrong') && b.textContent !== currentQ.c);
          if (x) { x.classList.add('fade'); x.disabled = true; elById('quizFeedback').textContent = 'Petunjuk: satu pilihan salah dihapus!'; }
        }
      }
    };
    wrap.appendChild(btn);
  });
}
renderQuizStep();
/* ===== akhir PART 4 – PART 5 melanjutkan di dalam <script> yang SAMA (tanpa tag <script> baru) ===== */
/* ===== PART 5/5 – JS paruh kedua (v11): game → lilin → surat → kartu → restart → keyboard. Lanjutan PART 4 di <script> yang sama ===== */

/* game: tangkap Spider-Chibi */
const GAME_SEC = 20, MAX_LIVES = 3;
let tapTimerId = 0, spawnTimerId = 0, secLeft = GAME_SEC, tapScore = 0, tapLives = MAX_LIVES, combo = 0, tapStart = 0;
const tapArena = elById('gameArena');
const D = giftCfg.decor;
const KINDS = {
  hang:  { img: D.hang,  pts: 10,  cls: 'k-hang',  emoji: '🕷️' },
  jump:  { img: D.jump,  pts: 10,  cls: 'k-jump',  emoji: '🕷️' },
  shoot: { img: D.shoot, pts: 10,  cls: 'k-shoot', emoji: '🕸️' },
  gold:  { img: D.logo,  pts: 30,  cls: 'k-gold',  emoji: '⭐' },
  trap:  { img: D.crack, pts: -10, cls: 'k-trap',  emoji: '💥', trap: true }
};
const HIT_WORDS = ['THWIP!', 'POW!', 'ZAP!', 'BAM!', 'WHAM!'];
function pickKind() {
  const r = Math.random();
  if (r < .22) return KINDS.trap;
  if (r < .30) return KINDS.gold;
  return [KINDS.hang, KINDS.jump, KINDS.shoot][Math.random() * 3 | 0];
}
function renderLives() {
  const box = elById('gameLives');
  box.textContent = '';
  for (let i = 0; i < MAX_LIVES; i++) {
    const cls = 'life' + (i >= tapLives ? ' lost' : '');
    const img = mk('img', cls);
    img.alt = '';
    img.onerror = () => img.replaceWith(mk('span', cls, '♥'));
    img.src = D.logo;
    box.appendChild(img);
  }
}
renderLives();
const comboMult = () => 1 + Math.min(2, Math.floor(combo / 5));
function renderCombo() { elById('gameCombo').textContent = comboMult() > 1 ? `x${comboMult()}` : ''; }
function clearArenaTargets() {
  tapArena.querySelectorAll('.tg,.fx').forEach(el => { clearTimeout(el._t); el.remove(); });
}
function floatFx(text, x, y, bad) {
  const fx = mk('span', 'fx' + (bad ? ' bad' : ''), text);
  fx.style.left = clampNum(x - 20, 4, tapArena.clientWidth - 90) + 'px';
  fx.style.top = Math.max(4, y - 10) + 'px';
  tapArena.appendChild(fx);
  setTimeout(() => fx.remove(), 720);
}
function spawnTapTarget() {
  const kind = pickKind();
  const btn = mk('button', 'tg ' + kind.cls);
  btn.type = 'button';
  btn.setAttribute('aria-label', kind.trap ? `Topeng retak milik ${giftCfg.rival}, hindari` : 'Tangkap');
  const img = mk('img');
  img.alt = '';
  img.draggable = false;
  img.onerror = () => img.replaceWith(mk('span', '', kind.emoji));
  img.src = kind.img;
  btn.appendChild(img);
  const size = kind === KINDS.gold ? 78 : 70;
  const x = randRange(6, Math.max(10, tapArena.clientWidth - size - 6));
  const y = randRange(6, Math.max(10, tapArena.clientHeight - size - 40));
  btn.style.left = x + 'px';
  btn.style.top = y + 'px';
  const hit = () => {
    if (!tapRunning || !btn.isConnected) return;
    clearTimeout(btn._t);
    btn.remove();
    if (kind.trap) {
      tapScore = Math.max(0, tapScore + kind.pts);
      tapLives--; combo = 0;
      renderLives(); renderCombo();
      sfx.bad(); vib(60);
      tapArena.classList.add('shake');
      setTimeout(() => tapArena.classList.remove('shake'), 320);
      floatFx('OUCH!', x, y, true);
      if (tapLives <= 0) finishTapGame();
    } else {
      const mult = comboMult();
      tapScore += kind.pts * mult;
      combo++;
      renderCombo();
      sfx.pop(); vib(12);
      floatFx(kind === KINDS.gold ? `+${30 * mult}!` : HIT_WORDS[Math.random() * HIT_WORDS.length | 0], x, y, false);
      if (kind === KINDS.gold) {
        tapArena.classList.remove('flash'); void tapArena.offsetWidth; tapArena.classList.add('flash');
      }
    }
    elById('gameScore').textContent = tapScore;
  };
  btn.addEventListener('pointerdown', ev => { ev.preventDefault(); hit(); });
  btn.addEventListener('click', ev => { if (ev.detail === 0) hit(); });
  tapArena.appendChild(btn);
  const elapsed = (Date.now() - tapStart) / 1000;
  btn._t = setTimeout(() => btn.remove(), Math.max(850, 1550 - elapsed * 38));
}
function spawnLoop() {
  if (!tapRunning) return;
  spawnTapTarget();
  const elapsed = (Date.now() - tapStart) / 1000;
  spawnTimerId = setTimeout(spawnLoop, Math.max(400, 640 - elapsed * 12));
}
function stopGameTimers() {
  tapRunning = false;
  clearInterval(tapTimerId);
  clearTimeout(spawnTimerId);
  clearArenaTargets();
  elById('gameTimeBar').parentElement.classList.remove('low');
  tapArena.classList.remove('urgent');
}
function abortTapGame() {
  stopGameTimers();
  elById('gameStartWrap').classList.remove('hidden');
  elById('gameResult').textContent = '';
}
function finishTapGame() {
  const outOfLives = tapLives <= 0;
  stopGameTimers();
  gameStats.rank = tapScore >= 150 ? 'S' : (tapScore >= 90 ? 'A' : 'B');
  gameStats.score = tapScore;
  gameStats.played = true;
  elById('gameResult').textContent = (outOfLives ? `Jaring habis! ${giftCfg.rival} menang kali ini. ` : '') + `Skor: ${tapScore} • Rank ${gameStats.rank}`;
  elById('btnGameNext').classList.remove('hidden');
  elById('btnRetryGame').classList.remove('hidden');
  sfx.win();
  spawnConfetti(60);
  sendAnalytics('game_end', { score: tapScore, rank: gameStats.rank, out_of_lives: outOfLives });
}
function startTapGame() {
  sfx.pop();
  stopGameTimers();
  elById('gameStartWrap').classList.add('hidden');
  elById('btnGameNext').classList.add('hidden');
  elById('btnRetryGame').classList.add('hidden');
  elById('gameResult').textContent = '';
  secLeft = GAME_SEC; tapScore = 0; tapLives = MAX_LIVES; combo = 0;
  tapRunning = true; tapStart = Date.now();
  renderLives(); renderCombo();
  elById('gameScore').textContent = '0';
  elById('gameSec').textContent = secLeft;
  elById('gameTimeBar').style.width = '100%';
  spawnLoop();
  tapTimerId = setInterval(() => {
    secLeft--;
    elById('gameSec').textContent = Math.max(0, secLeft);
    elById('gameTimeBar').style.width = Math.max(0, (secLeft / GAME_SEC) * 100) + '%';
    elById('gameTimeBar').parentElement.classList.toggle('low', secLeft <= 5);
    tapArena.classList.toggle('urgent', secLeft <= 5 && secLeft > 0);
    if (secLeft <= 0) finishTapGame();
  }, 1000);
}
elById('btnStartGame').onclick = startTapGame;
elById('btnRetryGame').onclick = startTapGame;
elById('btnSkipGame').onclick = () => { sfx.click(); nextStep(); };
document.addEventListener('visibilitychange', () => { if (document.hidden && tapRunning) abortTapGame(); });

/* lilin & mikrofon */
const FLAME_SVG = '<svg class="flame" viewBox="0 0 30 40" aria-hidden="true"><path d="M15 2C22 12 27 18 27 26a12 12 0 0 1-24 0C3 20 8 16 10 10c2 3 3 4 5-8Z" fill="#f7c92b" stroke="#0b1020" stroke-width="3" stroke-linejoin="round"/><path d="M15 20c4 4 6 7 6 10a6 6 0 0 1-12 0c0-3 2-5 6-10Z" fill="#d6232f"/></svg>';
const candleWrap = elById('candleRow');
const digits = giftCfg.age > 0 ? String(giftCfg.age).split('') : ['★'];
let blownTotal = 0, micBusy = false;
const CANDLE_GUIDE = 'Ketuk lilin untuk memadamkan, atau tiup lewat mikrofon.';
digits.forEach(ch => {
  const cBtn = mk('button', 'candle-btn');
  cBtn.type = 'button';
  cBtn.setAttribute('aria-label', 'Padamkan lilin ' + ch);
  cBtn.insertAdjacentHTML('beforeend', FLAME_SVG);
  cBtn.append(mk('span', 'num', ch));
  cBtn.onclick = () => {
    if (cBtn.classList.contains('blown')) return;
    cBtn.classList.add('blown');
    blownTotal++;
    sfx.ok(); vib(15);
    if (blownTotal >= digits.length) {
      elById('btnToLetter').classList.remove('hidden');
      elById('btnSkipCandle').classList.add('hidden');
      elById('candleGuide').textContent = 'Lilin padam! Silakan buka surat kejutan.';
      say('Semoga permohonanmu terkabul!');
      sfx.win();
      spawnConfetti(80);
      sendAnalytics('candle_done');
    }
  };
  candleWrap.appendChild(cBtn);
});

/* tiup lewat mic */
elById('btnMicBlow').onclick = async () => {
  if (micBusy) return;
  micBusy = true;
  let stream;
  try { stream = await navigator.mediaDevices.getUserMedia({ audio: true }); }
  catch (err) { micBusy = false; elById('candleGuide').textContent = 'Mikrofon tidak aktif. Ketuk lilinnya langsung ya!'; return; }
  const ctx = getAudioCtx();
  const src = ctx.createMediaStreamSource(stream);
  const analyser = ctx.createAnalyser();
  analyser.fftSize = 512;
  analyser.smoothingTimeConstant = .5;
  src.connect(analyser);
  const buf = new Uint8Array(analyser.frequencyBinCount);
  const LOW_BINS = 24;
  const level = () => { analyser.getByteFrequencyData(buf); let s = 0; for (let i = 0; i < LOW_BINS; i++) s += buf[i]; return s / LOW_BINS; };
  const resumeMusic = !!audioWanted;
  if (resumeMusic) sendYtCommand('pauseVideo');
  elById('candleGuide').textContent = 'Diam sebentar, lalu tiup ke arah mikrofon…';
  const t0 = Date.now();
  let base = 0, samples = 0;
  const stop = blew => {
    clearInterval(poll);
    micBusy = false;
    stream.getTracks().forEach(t => t.stop());
    src.disconnect();
    if (resumeMusic) sendYtCommand('playVideo');
    if (blew) candleWrap.querySelectorAll('.candle-btn:not(.blown)').forEach(b => b.click());
    else elById('candleGuide').textContent = 'Belum terdengar. Ketuk lilinnya langsung ya!';
  };
  const poll = setInterval(() => {
    const lv = level(), elapsed = Date.now() - t0;
    if (elapsed < 500) { base = (base * samples + lv) / (samples + 1); samples++; return; }
    if (lv > Math.max(base + 35, 50)) stop(true);
    else if (elapsed > 8500) stop(false);
  }, 90);
};

/* surat: jeda paragraf dibatasi, penutup TO BE CONTINUED, tombol A+ */
elById('btnOpenLetter').onclick = () => {
  const env = elById('btnOpenLetter');
  if (env.classList.contains('open')) return;
  env.classList.add('open');
  elById('sc_letter').classList.add('opened');
  sfx.win(); vib(25);
  spawnConfetti(95);
  sendAnalytics('letter_open');
  setTimeout(() => {
    env.classList.add('hidden');
    elById('letterTitle').classList.add('hidden');
    elById('letterPrompt').classList.add('hidden');
    elById('rewardPanel').classList.remove('hidden');
    elById('closingHeading').textContent = giftCfg.closing;
    const rankLine = elById('rankLine');
    if (gameStats.played) {
      rankLine.textContent = `Rank ${gameStats.rank} • Skor ${gameStats.score}`;
      rankLine.classList.remove('hidden');
    } else {
      rankLine.classList.add('hidden');
    }
    const paper = elById('letterPaper');
    paper.textContent = '';
    const pars = giftCfg.letter.split(/\n{2,}/).filter(s => s.trim());
    const lbody = mk('div', 'lt-body');
    pars.forEach((t, i) => { const p = mk('p', '', t.trim()); p.style.animationDelay = Math.min(0.45 + i * 0.5, 2.6) + 's'; lbody.appendChild(p); });
    if (giftCfg.sender) { const sg = mk('div', 'lt-sign', '— ' + giftCfg.sender); sg.style.animationDelay = Math.min(0.45 + pars.length * 0.5, 2.8) + 's'; lbody.appendChild(sg); }
    lbody.appendChild(mk('div', 'tbc', 'TO BE CONTINUED…'));
    lbody.appendChild(mk('div', 'logo-word sm', giftCfg.codename.toUpperCase()));
    paper.append(mk('div', 'lt-head', ('Untuk: ' + giftCfg.recipient).toUpperCase()), lbody);
    paper.scrollTop = 0;
    if (giftCfg.whatsapp) {
      elById('btnWaReply').classList.remove('hidden');
      elById('waSenderLabel').textContent = giftCfg.sender ? giftCfg.sender.toUpperCase() : 'PENGIRIM';
      const rankPart = gameStats.played ? ` Rank-ku: ${gameStats.rank}.` : '';
      const msg = encodeURIComponent(`Halo ${giftCfg.sender || ''}, kejutan ulang tahunnya seru banget!${rankPart}`);
      elById('btnWaReply').href = `https://wa.me/${giftCfg.whatsapp}?text=${msg}`;
    }
  }, prefersReduced ? 0 : 650);
};
elById('btnFont').onclick = () => { sfx.click(); elById('letterPaper').classList.toggle('big'); };
elById('btnWaReply').addEventListener('click', () => sendAnalytics('wa_click'));

/* kartu */
const loadImg = src => new Promise(res => { const im = new Image(); im.crossOrigin = 'anonymous'; im.onload = () => res(im); im.onerror = () => res(null); im.src = src; });
async function drawCard(headImg) {
  try { await Promise.race([Promise.all(['40px Bangers', '700 24px Oswald', '600 22px Nunito'].map(f => document.fonts.load(f))), sleep(1500)]); } catch (err) {}
  const c = document.createElement('canvas');
  c.width = 720; c.height = 960;
  const g = c.getContext('2d');
  const grad = g.createLinearGradient(0, 0, 720, 960);
  grad.addColorStop(0, '#d6161f'); grad.addColorStop(1, '#0f4fa8');
  g.fillStyle = grad; g.fillRect(0, 0, 720, 960);
  g.fillStyle = 'rgba(0,0,0,.18)';
  for (let yy = 8; yy < 960; yy += 16) for (let xx = (yy / 16 % 2) * 8; xx < 720; xx += 16) { g.beginPath(); g.arc(xx, yy, 2.2, 0, 7); g.fill(); }
  g.fillStyle = '#090d16'; g.fillRect(58, 62, 628, 836);
  g.fillStyle = '#fff9ec'; g.fillRect(48, 52, 628, 836);
  g.lineWidth = 8; g.strokeStyle = '#090d16'; g.strokeRect(48, 52, 628, 836);
  g.fillStyle = '#facc15'; g.fillRect(48, 52, 628, 120); g.strokeRect(48, 52, 628, 120);
  g.fillStyle = '#090d16';
  g.font = '44px Bangers, Impact, sans-serif';
  g.fillText(giftCfg.codename.toUpperCase().slice(0, 24), 82, 114);
  g.font = '700 24px Oswald, sans-serif';
  g.fillStyle = '#d6161f';
  g.fillText(`UNTUK: ${giftCfg.recipient}`.toUpperCase().slice(0, 34), 82, 152);
  g.fillStyle = '#262015';
  const MAX_W = 540, AREA_H = 520;
  let fontPx = 22, lineH = 34, lines = [];
  const wrapLines = () => {
    g.font = `600 ${fontPx}px Nunito, sans-serif`;
    const out = [];
    giftCfg.letter.split('\n').forEach(line => {
      let row = '';
      line.split(' ').forEach(word => {
        const test = row + word + ' ';
        if (g.measureText(test).width > MAX_W && row) { out.push(row); row = word + ' '; } else { row = test; }
      });
      out.push(row);
    });
    return out;
  };
  lines = wrapLines();
  while (lines.length * lineH > AREA_H && fontPx > 15) { fontPx -= 1; lineH = Math.round(fontPx * 1.55); lines = wrapLines(); }
  const maxLines = Math.floor(AREA_H / lineH);
  if (lines.length > maxLines) { lines = lines.slice(0, maxLines); lines[maxLines - 1] = lines[maxLines - 1].trimEnd().replace(/[ ,.;:!?-]+$/, '') + '…'; }
  g.font = `600 ${fontPx}px Nunito, sans-serif`;
  let y = 224;
  lines.forEach(l => { g.fillText(l, 82, y); y += lineH; });
  if (giftCfg.sender) { g.font = 'italic 800 22px Nunito, sans-serif'; g.fillText('— ' + giftCfg.sender, 82, Math.min(y + 24, 780)); }
  if (gameStats.played) {
    g.save(); g.translate(130, 820); g.rotate(-.2);
    g.fillStyle = '#facc15'; g.beginPath(); g.arc(0, 0, 44, 0, 7); g.fill(); g.lineWidth = 5; g.stroke();
    g.fillStyle = '#090d16'; g.textAlign = 'center'; g.font = '48px Bangers, Impact, sans-serif'; g.fillText(gameStats.rank, 0, 17);
    g.restore();
  }
  if (headImg) g.drawImage(headImg, 548, 730, 120, 120);
  return c;
}
elById('btnSavePng').onclick = async () => {
  sfx.click();
  try {
    const canvas = await drawCard(await loadImg(giftCfg.decor.hang));
    const blob = await new Promise(res => canvas.toBlob(res, 'image/png'));
    if (!blob) return;
    const file = new File([blob], 'kartu-spider-chibi.png', { type: 'image/png' });
    if (navigator.canShare && navigator.canShare({ files: [file] })) {
      try { await navigator.share({ files: [file], title: 'Kartu ulang tahun' }); sendAnalytics('card_saved', { via: 'share' }); return; }
      catch (err) { if (err && err.name === 'AbortError') return; }
    }
    const url = URL.createObjectURL(blob);
    if (isMobileView) {
      elById('cardImg').src = url;
      elById('cardModal').classList.remove('hidden');
    } else {
      const a = document.createElement('a');
      a.download = 'kartu-spider-chibi.png'; a.href = url; a.click();
      setTimeout(() => URL.revokeObjectURL(url), 4000);
    }
    sendAnalytics('card_saved', { via: isMobileView ? 'modal' : 'download' });
  } catch (err) {}
};
elById('btnCloseModal').onclick = () => elById('cardModal').classList.add('hidden');

/* ulangi tanpa reload */
elById('btnRestartAll').onclick = () => {
  sfx.click();
  abortTapGame();
  qIdx = 0; renderQuizStep();
  scrapIdx = 0; renderScrapCard();
  blownTotal = 0;
  candleWrap.querySelectorAll('.blown').forEach(b => b.classList.remove('blown'));
  elById('btnToLetter').classList.add('hidden');
  elById('btnSkipCandle').classList.remove('hidden');
  elById('candleGuide').textContent = CANDLE_GUIDE;
  elById('btnGameNext').classList.add('hidden');
  elById('btnRetryGame').classList.add('hidden');
  elById('gameScore').textContent = '0';
  elById('gameCombo').textContent = '';
  gameStats.rank = null; gameStats.score = 0; gameStats.played = false;
  tapLives = MAX_LIVES; renderLives();
  elById('btnOpenLetter').classList.remove('hidden', 'open');
  elById('sc_letter').classList.remove('opened');
  elById('letterTitle').classList.remove('hidden');
  elById('letterPrompt').classList.remove('hidden');
  elById('letterPaper').classList.remove('big');
  elById('rewardPanel').classList.add('hidden');
  goToStep(1);
};

/* keyboard (PC) */
addEventListener('keydown', e => {
  if (e.metaKey || e.ctrlKey || e.altKey) return;
  const key = STEPS[currentStepIdx];
  if (e.key === 'Escape') { elById('cardModal').classList.add('hidden'); return; }
  if (e.key === 'm' || e.key === 'M') { if (currentStepIdx > 0) { sfx.click(); toggleMusic(); } return; }
  if (key === 'scrapbook' && (e.key === 'ArrowRight' || e.key === 'ArrowLeft')) {
    sfx.pop(); scrapIdx += e.key === 'ArrowRight' ? 1 : -1; renderScrapCard(); return;
  }
  if (e.key === 'ArrowLeft' && currentStepIdx > 1) { sfx.click(); goToStep(currentStepIdx - 1); }
  else if (e.key === 'ArrowRight') {
    const btn = document.querySelector(key === 'cover' ? '#btnBeginJourney' : '#sc_' + key + ' [data-go-next]:not(.hidden)');
    if (btn && btn.offsetParent) btn.click();
  }
});
</script>
</body>
</html>