{{--
    TEMPLATE PENERIMA: Scrapbook Kenangan (anniversary) — REDESAIN "Notebook Collage"
    Lokasi: resources/views/tamplates/scrapbook/index.blade.php  (sesuaikan dengan nama folder yang dipakai proyek)

    Konsep tampilan: kertas buku tulis bergaris dengan margin merah, kolase foto polaroid, foto berbentuk hati/awan,
    sobekan kertas kraft, selotip washi, stiker, kalender dengan tanggal dilingkari spidol, CD, dan catatan tulisan tangan.
    Setiap lembar dirancang pada ukuran acuan 360x600 lalu diskalakan otomatis agar pas di HP maupun PC.
    Tidak memakai CSS grid (semua layout memakai flexbox / posisi absolut).

    Variabel: $generatedWebsite (dengan relasi personalization). Semua isi dinamis dikirim ke JavaScript lewat satu objek.
    Isi dinamis (custom_fields): special_date, date_label, photo_caption(s), crossword, main_letter, vouchers,
    song_url (Spotify track/album/playlist ATAU YouTube), song_title, song_artist, song_note + data umum (pengirim, penerima, foto, WhatsApp).

    PERBAIKAN v2/v3: (lihat riwayat sebelumnya — alur & tampilan tidak diubah)

    PERBAIKAN v4:
      - ANTI-LAG: Tailwind CDN dibuang (diganti CSS statis berisi kelas yang dipakai), background noise SVG dibuang,
        filter stiker diringankan, blur lightbox dibuang, html2canvas dimuat hanya saat dibutuhkan, kalender dihitung sekali,
        pemuatan awal tidak menunggu iframe, pengetikan surat lebih jarang me-render.
      - MUSIK: bawaan/demo = YouTube (zYlP2W_dhr0). Link Spotify atau YouTube dari form tetap dikenali.
        Hanya ada SATU pemutar, dimuat saat tombol ditekan, tampil sebagai panel melayang (tidak mengubah ukuran buku),
        dan tetap berbunyi saat panel disembunyikan / pindah lembar.
      - KUPON: setelah digosok, kupon lain TIDAK dikunci. Bisa diketuk untuk mengintip isinya (diberi label "pilihanmu" / "cuma intip").
        Tiket klaim tetap memakai kupon yang digosok.
--}}
@php
    $personalization = $generatedWebsite->personalization ?? null;

    // ---------- pembantu ----------
    $json = function ($v) { for ($i = 0; $i < 3 && is_string($v); $i++) { $v = json_decode($v, true); } return is_array($v) ? $v : []; };
    $txt = fn ($v, $d = '') => is_string($v) && trim($v) !== '' ? trim($v) : $d;
    $toUrl = function ($item) {
        $p = trim((string) (is_array($item) ? ($item['url'] ?? $item['path'] ?? $item['src'] ?? '') : $item));
        if ($p === '') return null;
        if (preg_match('#^(https?:)?//|^data:#', $p) || str_starts_with($p, '/')) return $p;
        return asset('storage/' . preg_replace('#^(public/|storage/)#', '', $p));
    };
    // string "Judul | Deskripsi" -> ['a' => ..., 'b' => ...]; array dipakai apa adanya
    $pair = function ($it, $ka, $kb) {
        if (is_array($it)) return $it;
        $pp = explode('|', (string) $it, 2);
        return [$ka => trim($pp[0] ?? ''), $kb => trim($pp[1] ?? '')];
    };

    $componentConfigs = $json($personalization->component_configs ?? null);
    $customFields = $json($componentConfigs['custom_fields'] ?? []);

    $recipient = $txt($personalization->recipient_name ?? null, 'Kamu');
    $sender = $txt($personalization->sender_name ?? null, 'Seseorang yang menyayangimu');

    $specialDate = $txt($customFields['special_date'] ?? null, '2024-01-01');
    try { $specialCarbon = \Carbon\Carbon::parse($specialDate); }
    catch (\Throwable $e) { $specialCarbon = \Carbon\Carbon::parse('2024-01-01'); }
    $specialDate = $specialCarbon->format('Y-m-d'); // JavaScript membaca kalender dari format ini
    $dateLabel = $txt($customFields['date_label'] ?? null, 'Sejak momen spesial kita');
    $specialDateText = $specialCarbon->copy()->locale('id')->translatedFormat('d F Y');

    // ---------- foto ----------
    $rawPhotos = $json($personalization->media_gallery ?? null);
    $captionList = $json($customFields['photo_captions'] ?? []);
    $defaultCaption = $txt($customFields['photo_caption'] ?? null, 'Momen indah yang tersimpan di lembar ini ✨');
    $photos = [];
    foreach (array_values($rawPhotos) as $idx => $pItem) {
        $url = $toUrl($pItem);
        if (! $url) continue;
        $cap = is_array($pItem) ? $txt($pItem['caption'] ?? null) : '';
        $photos[] = ['url' => $url, 'caption' => $cap !== '' ? $cap : $txt($captionList[$idx] ?? null, $defaultCaption)];
    }
    if (empty($photos)) {
        $photos = [
            ['url' => 'https://images.unsplash.com/photo-1518199266791-5375a83190b7?auto=format&fit=crop&w=800&q=80', 'caption' => 'Hari pertama kita mulai merangkai cerita bersama. 🌿'],
            ['url' => 'https://images.unsplash.com/photo-1522673607200-164d1b6ce486?auto=format&fit=crop&w=800&q=80', 'caption' => 'Senyuman sederhana yang selalu menenangkan hari-hariku. ☕'],
            ['url' => 'https://images.unsplash.com/photo-1516589178581-6cd7833ae3b2?auto=format&fit=crop&w=800&q=80', 'caption' => 'Menuju hari-hari indah berikutnya yang menanti kita. 🌻'],
        ];
    }

    // ---------- teka-teki ----------
    // Tidak diisi sama sekali = pakai contoh; sengaja dikosongkan = tanpa teka-teki.
    $crosswordIn = $customFields['crossword'] ?? null;
    $rawCrossword = $crosswordIn === null ? [
        ['clue' => 'Hint OKTOBER', 'answer' => 'OKTOBER', 'reward_type' => 'photo',
         'photo' => 'https://images.unsplash.com/photo-1518199266791-5375a83190b7?auto=format&fit=crop&w=800&q=80',
         'reward_text' => 'Bulan di mana segalanya bermula dengan manis! 🍃'],
        ['clue' => 'Hint CINTA', 'answer' => 'CINTA', 'reward_type' => 'text',
         'reward_text' => 'Perasaan tulus yang tertulis abadi di sini ❤️'],
    ] : $json($crosswordIn);
    $crosswordData = [];
    foreach (array_values($rawCrossword) as $idx => $item) {
        $item = $pair($item, 'clue', 'answer');
        $rewardType = (string) ($item['reward_type'] ?? '');
        // "text" = hanya teks; selain itu foto dipakai bila ada; "photo" tanpa foto -> foto galeri urutan yang sama
        $rewardImg = $rewardType === 'text' ? null : $toUrl($item['photo'] ?? ($item['reward_photo'] ?? null));
        if (! $rewardImg && $rewardType === 'photo' && ! empty($photos[$idx]['url'])) {
            $rewardImg = $photos[$idx]['url'];
        }
        $answer = (string) ($item['answer'] ?? '');
        $crosswordData[] = [
            'clue' => (string) ($item['clue'] ?? ''),
            'answer' => $answer,
            'reward_photo' => $rewardImg,
            'reward_text' => $txt($item['reward_text'] ?? null, 'Benar! "' . strtoupper($answer) . '" adalah bagian dari kisah kita 🌻'),
        ];
    }

    $mainLetter = $txt($personalization->message_content ?? null) ?: $txt($customFields['main_letter'] ?? null, 'Terima kasih sudah menjadi bagian paling indah dalam lembaran hidupku.');

    // ---------- kupon (minimal 1, karena lembar kupon harus bisa diselesaikan) ----------
    $vouchers = [];
    foreach ($json($customFields['vouchers'] ?? null) as $v) {
        $v = $pair($v, 'title', 'desc');
        $t = $txt($v['title'] ?? null);
        if ($t !== '') $vouchers[] = ['title' => $t, 'desc' => $txt($v['desc'] ?? null)];
    }
    if (empty($vouchers)) {
        $vouchers = [
            ['title' => 'Voucher Traktiran Kopi & Roti ☕', 'desc' => 'Bebas pilih tempat ngopi favorit sepuasnya!'],
            ['title' => 'Voucher Piknik / Jalan Sore 🌳', 'desc' => 'Satu hari penuh menikmati suasana tenang berdua.'],
            ['title' => 'Voucher Hadiah Impian 🎁', 'desc' => 'Satu barang di keranjang belanjaanmu siap dikabulkan!'],
        ];
    }
    try {
        $voucherExpiry = \Carbon\Carbon::parse($generatedWebsite->expired_at ?? now()->addMonths(3))->locale('id')->translatedFormat('d F Y');
    } catch (\Throwable $e) {
        $voucherExpiry = now()->addMonths(3)->locale('id')->translatedFormat('d F Y');
    }

    // ---------- musik: bawaan/demo = YouTube; link Spotify (track/album/playlist) atau YouTube dari form tetap didukung ----------
    $musicType = 'youtube';
    $musicYtId = 'zYlP2W_dhr0';
    $musicEmbedUrl = 'https://www.youtube.com/embed/' . $musicYtId . '?autoplay=1&rel=0&playsinline=1';
    $rawSongUrl = $txt($componentConfigs['sections']['music']['song_url'] ?? null) ?: $txt($customFields['song_url'] ?? null);
    if ($rawSongUrl !== '') {
        if (preg_match('#open\.spotify\.com/(?:embed/)?(?:intl-[a-z]{2}(?:-[a-z]{2})?/)?(track|album|playlist|episode|show)/([A-Za-z0-9]{10,30})#i', $rawSongUrl, $m)) {
            $musicType = 'spotify';
            $musicEmbedUrl = 'https://open.spotify.com/embed/' . strtolower($m[1]) . '/' . $m[2] . '?utm_source=generator&theme=0';
        } elseif (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?(?:[^\s&]*&)?v=|embed/|shorts/|live/))([A-Za-z0-9_-]{11})~i', $rawSongUrl, $m)) {
            $musicYtId = $m[1];
            $musicEmbedUrl = 'https://www.youtube.com/embed/' . $musicYtId . '?autoplay=1&rel=0&playsinline=1';
        }
    }

    $songTitle  = $txt($componentConfigs['sections']['music']['song_title'] ?? null) ?: $txt($customFields['song_title'] ?? null, 'Lagu Kenangan Kita');
    $songArtist = $txt($componentConfigs['sections']['music']['artist'] ?? null) ?: $txt($customFields['song_artist'] ?? null, 'Putar lembaran musik');
    $songNote   = $txt($customFields['song_note'] ?? null, 'Setiap kali lagu ini diputar, aku selalu ingat kamu.');

    $waNumber = preg_replace('/\D+/', '', (string) ($componentConfigs['whatsapp_number'] ?? ''));
    if ($waNumber !== '' && str_starts_with($waNumber, '0')) { $waNumber = '62' . substr($waNumber, 1); }
    elseif ($waNumber !== '' && str_starts_with($waNumber, '8')) { $waNumber = '62' . $waNumber; }

    // Seluruh isi dinamis dikirim ke JavaScript lewat satu objek (aman dari XSS)
    $js = [
        'specialDate' => $specialDate, 'dateLabel' => $dateLabel, 'specialDateText' => $specialDateText,
        'recipient' => $recipient, 'sender' => $sender, 'waNumber' => $waNumber, 'voucherExpiry' => $voucherExpiry,
        'photos' => $photos, 'crossword' => $crosswordData, 'letter' => $mainLetter, 'vouchers' => $vouchers,
        'songTitle' => $songTitle, 'songArtist' => $songArtist, 'songNote' => $songNote,
                'musicUrl' => $musicEmbedUrl, 'musicType' => $musicType,
        'ytId' => $musicType === 'youtube' ? $musicYtId : null,
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
<meta name="robots" content="noindex">
<title>Kado Spesial Untuk {{ $recipient }} ✨</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
<script defer src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
<link href="https://fonts.googleapis.com/css2?family=Caveat:wght@500;700&family=Permanent+Marker&family=Playfair+Display:ital,wght@0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@400;500;600&family=Special+Elite&display=swap" rel="stylesheet">
<style>
/* ===== Pengganti Tailwind (hanya kelas yang dipakai) ===== */
*,::before,::after{border:0 solid #e5e7eb}
html{line-height:1.5;-webkit-text-size-adjust:100%}
p,h3,h4{margin:0}h3,h4{font-size:inherit;font-weight:inherit}
img,svg,iframe,canvas{display:block}img{max-width:100%;height:auto}
input{font:inherit;margin:0}b{font-weight:bolder}
.relative{position:relative}.absolute{position:absolute}.fixed{position:fixed}.inset-0{inset:0}
.flex{display:flex}.flex-col{flex-direction:column}.flex-wrap{flex-wrap:wrap}.flex-1{flex:1 1 0%}.shrink-0{flex-shrink:0}
.items-center{align-items:center}.items-end{align-items:flex-end}.justify-center{justify-content:center}.justify-between{justify-content:space-between}
.self-center{align-self:center}.block{display:block}.inline-block{display:inline-block}
.w-full{width:100%}.h-full{height:100%}.mx-auto{margin-left:auto;margin-right:auto}
.gap-1{gap:.25rem}.gap-4{gap:1rem}.gap-5{gap:1.25rem}
.space-y-1>*+*{margin-top:.25rem}.space-y-1\.5>*+*{margin-top:.375rem}
.px-3{padding-left:.75rem;padding-right:.75rem}.px-8{padding-left:2rem;padding-right:2rem}
.py-1{padding-top:.25rem;padding-bottom:.25rem}.py-1\.5{padding-top:.375rem;padding-bottom:.375rem}
.p-1\.5{padding:.375rem}.p-4{padding:1rem}
.text-center{text-align:center}.text-xs{font-size:.75rem;line-height:1rem}.font-semibold{font-weight:600}.font-bold{font-weight:700}
.italic{font-style:italic}.not-italic{font-style:normal}.underline{text-decoration:underline}
.rounded-md{border-radius:.375rem}.rounded-lg{border-radius:.5rem}.rounded-xl{border-radius:.75rem}.rounded-full{border-radius:9999px}
.border{border-width:1px}.overflow-hidden{overflow:hidden}
.z-10{z-index:10}.z-\[100\]{z-index:100}
.pointer-events-none{pointer-events:none}.cursor-pointer{cursor:pointer}.touch-none{touch-action:none}
.transition{transition-property:color,background-color,border-color,opacity,box-shadow,transform,filter;transition-timing-function:cubic-bezier(.4,0,.2,1);transition-duration:.15s}
.ease-in{transition-timing-function:cubic-bezier(.4,0,1,1)}.duration-700{transition-duration:.7s}.opacity-100{opacity:1}.opacity-0{opacity:0}
.animate-pulse{animation:pulse 2s cubic-bezier(.4,0,.6,1) infinite}
.animate-bounce{animation:bounce 1s infinite}
@keyframes pulse{50%{opacity:.5}}
@keyframes bounce{0%,100%{transform:translateY(-25%);animation-timing-function:cubic-bezier(.8,0,1,1)}50%{transform:none;animation-timing-function:cubic-bezier(0,0,.2,1)}}

:root{--ink:#2c221e;--muted:#7a6b63;--red:#c23b3b;--kraft:#dcc6a3;--paper:#fcfbf8;--line:rgba(120,150,200,.3);--marker:'Permanent Marker',cursive;--hand:'Caveat',cursive;--type:'Special Elite','Courier New',monospace;--serif:'Playfair Display',Georgia,serif}
*{box-sizing:border-box;-webkit-tap-highlight-color:transparent}
[x-cloak]{display:none!important}
html,body{height:100%;margin:0;overflow:hidden;overscroll-behavior:none;user-select:none;-webkit-user-select:none;font-family:'Plus Jakarta Sans',sans-serif;color:var(--ink)}
body{position:fixed;inset:0;width:100%;background:linear-gradient(135deg,#f4f3f0,#e4e2dd)}
input,textarea{user-select:text;-webkit-user-select:text}
button{font:inherit;color:inherit;background:none;border:0;cursor:pointer;padding:0}
.abs{position:absolute}.hand{font-family:var(--hand)}.marker{font-family:var(--marker)}.type{font-family:var(--type)}.serif{font-family:var(--serif)}

/* ===== Buku: lembar acuan 360x600 yang diskalakan ===== */
#stage{position:relative;flex:1;min-height:0}
.book{position:absolute;left:50%;top:50%;width:360px;height:600px;transform:translate(-50%,-50%) scale(var(--s,1))}
.page{position:absolute;inset:0;border-radius:6px;overflow:hidden;box-shadow:0 22px 40px -14px rgba(60,45,35,.45),0 2px 4px rgba(0,0,0,.08)}
.sheet{background-color:var(--paper);
  background-image:linear-gradient(90deg,transparent 33px,rgba(214,76,76,.6) 33px,rgba(214,76,76,.6) 35px,transparent 35px),repeating-linear-gradient(180deg,transparent 0 23px,var(--line) 23px 24px);background-position:0 0,0 8px}
.pg-t{transition:opacity .5s ease,transform .65s cubic-bezier(.2,.8,.2,1)}
.pg-in{opacity:0;transform:translateX(34px) rotate(2.2deg)}
.pg-ok{opacity:1;transform:none}
.pg-out{opacity:0;transform:translateX(-34px) rotate(-2.2deg)}

/* ===== Bahan scrapbook ===== */
.tape{position:absolute;width:74px;height:20px;background:rgba(243,205,205,.8);box-shadow:0 1px 3px rgba(0,0,0,.1);z-index:12;pointer-events:none;
  background-image:repeating-linear-gradient(45deg,transparent 0 4px,rgba(255,255,255,.35) 4px 8px)}
.tape.y{background-color:rgba(243,229,171,.82)}.tape.g{background-color:rgba(190,222,200,.82)}.tape.b{background-color:rgba(190,210,235,.82)}
.polaroid{background:#fff;padding:7px 7px 26px;box-shadow:0 8px 18px rgba(50,35,25,.22)}
.note{position:absolute;padding:10px 12px;box-shadow:0 6px 12px -4px rgba(60,40,30,.3);line-height:1.25}
.note.beige{background:#f2e6cf}.note.yellow{background:#f6df9b}.note.pink{background:#f4c4c4}.note.green{background:#cdd9bd}.note.white{background:#fff}.note.blue{background:#cfe0ee}
.torn{background-color:var(--kraft);background-image:radial-gradient(rgba(120,90,60,.12) 1px,transparent 1.2px);background-size:7px 7px;
  clip-path:polygon(0 3%,6% 0,14% 4%,24% 0,35% 3%,47% 0,58% 4%,70% 1%,82% 4%,93% 0,100% 3%,98% 20%,100% 38%,97% 55%,100% 73%,98% 90%,100% 100%,88% 97%,76% 100%,64% 96%,52% 100%,40% 97%,28% 100%,16% 96%,5% 100%,0 97%,2% 80%,0 62%,3% 44%,0 26%)}
.shadow-wrap{filter:drop-shadow(0 6px 7px rgba(60,40,30,.28))}
.stk{position:absolute;pointer-events:none;line-height:1;z-index:14;will-change:rotate;
  filter:drop-shadow(0 0 1.5px #fff) drop-shadow(0 2px 2px rgba(0,0,0,.28));animation:wob 4.2s ease-in-out infinite}
@keyframes wob{0%,100%{rotate:-3deg}50%{rotate:3deg}}
.scribble{stroke-dasharray:100;stroke-dashoffset:100;animation:draw 1.4s .5s ease forwards}
@keyframes draw{to{stroke-dashoffset:0}}
.xoxo{position:absolute;left:0;right:0;bottom:0;height:38px;display:flex;align-items:center;justify-content:center;overflow:hidden;
  background:#f08a8a;color:#fff;font-family:var(--marker);letter-spacing:.32em;font-size:22px;clip-path:polygon(0 18%,3% 0,7% 20%,11% 2%,16% 18%,21% 0,26% 20%,31% 2%,36% 18%,41% 0,46% 20%,51% 2%,56% 18%,61% 0,66% 20%,71% 2%,76% 18%,81% 0,86% 20%,91% 2%,96% 18%,100% 0,100% 100%,0 100%)}

/* ===== Foto kolase (polaroid / hati / awan / bulat) ===== */
.ph{position:absolute;display:block;filter:drop-shadow(0 7px 8px rgba(50,35,25,.3));transition:transform .25s}
.ph:active{scale:.97}
.ph-in{position:absolute;inset:0;overflow:hidden}
.ph img{display:block;width:100%;height:100%;object-fit:cover}
.ph-polaroid .ph-in{background:#fff;padding:6px 6px 24px}
.ph-heart .ph-in{clip-path:url(#clipHeart)}
.ph-cloud .ph-in{clip-path:url(#clipCloud)}
.ph-round .ph-in{border-radius:50%;border:5px solid #fff}
.kraft-shape{position:absolute;inset:-10px;background:#d7bd96}
.ph-heart .kraft-shape{clip-path:url(#clipHeart)}.ph-cloud .kraft-shape{clip-path:url(#clipCloud)}

/* ===== CD ===== */
.cdcase{border-radius:6px;background:linear-gradient(135deg,rgba(255,255,255,.7),rgba(215,222,230,.4));border:2px solid rgba(255,255,255,.95);box-shadow:0 12px 24px rgba(40,30,25,.3);display:flex;align-items:center;justify-content:center;overflow:hidden}
.cdcase::after{content:"";position:absolute;inset:0;background:linear-gradient(115deg,rgba(255,255,255,.6) 0,transparent 28%,transparent 60%,rgba(255,255,255,.25) 100%);pointer-events:none}
.disc{position:relative;width:84%;aspect-ratio:1;border-radius:50%;background:conic-gradient(from 20deg,#eee8f2,#b9c6d8,#f6f0e6,#c9b8d9,#eee8f2);animation:spin 8s linear infinite;box-shadow:0 4px 10px rgba(0,0,0,.25)}
.disc i{position:absolute;inset:30%;border-radius:50%;background-size:cover;background-position:center;border:2px solid rgba(255,255,255,.8)}
.disc b{position:absolute;inset:44%;border-radius:50%;background:#fcfbf8;box-shadow:0 0 0 3px rgba(255,255,255,.6)}
@keyframes spin{to{transform:rotate(360deg)}}

/* ===== Kalender ===== */
.cal-row{display:flex}
.cal-d{flex:1;position:relative;text-align:center;font-family:var(--type);font-size:13px;line-height:25px;color:#3a2e27}
.cal-d.w{font-size:10px;color:#7a5a3a}
.cal-d svg{position:absolute;left:-4px;top:-1px;width:calc(100% + 8px);height:27px;pointer-events:none}

/* ===== Teka-teki ===== */
.cell{width:100%;height:100%;text-align:center;text-transform:uppercase;font-family:var(--type);font-weight:700;background:#fffdf7;border:1.5px solid #b9a58f;border-radius:3px;color:var(--ink);transition:background .2s,border-color .2s;padding:0;caret-color:transparent}
.cell:focus{outline:2px solid var(--red);background:#fff8dc}
.cell.cur{background:#fff3c4;border-color:#d9a93a}
.cell.ok{background:#e4f2e2;border-color:#79b27a;color:#2f6b34}
.cell.bad{background:#fde4e4;border-color:#d94f4f;color:#b02a2a;animation:shk .45s}
@keyframes shk{20%,60%{translate:-3px 0}40%,80%{translate:3px 0}}
.clue-scroll{overflow-y:auto;-webkit-overflow-scrolling:touch}
.chip{display:inline-flex;align-items:center;gap:4px;padding:4px 10px;border-radius:999px;font-family:var(--marker);font-size:13px;line-height:1;background:#f2e6cf;color:#5a4636;box-shadow:0 2px 4px rgba(60,40,30,.22);transition:.2s}
.chip.on{background:var(--red);color:#fff;transform:scale(1.07)}
.chip.done{background:#d6efd8;color:#2f6b34}

/* ===== Tempelan hasil jawaban benar ===== */
.paste{display:block;width:100%;text-align:left;position:relative;animation:pasteIn .8s cubic-bezier(.2,1.15,.3,1) backwards;filter:drop-shadow(0 5px 6px rgba(50,35,25,.3))}
.paste:active{scale:.96}
.paste .tape{width:48px;height:15px;left:50%;margin-left:-24px;top:-8px}
.pnote{position:relative;padding:12px 8px 6px;overflow:hidden;text-align:left}
.pnote .clamp{display:-webkit-box;-webkit-line-clamp:4;-webkit-box-orient:vertical;overflow:hidden;font-family:var(--hand);font-size:16px;line-height:16px;color:var(--ink);margin-top:3px}
.slot-empty{border:2px dashed rgba(150,120,90,.45);border-radius:6px;display:flex;align-items:center;justify-content:center;font-family:var(--marker);font-size:26px;color:rgba(150,120,90,.5);background:rgba(255,255,255,.4)}
@keyframes pasteIn{0%{opacity:0;translate:0 -90px;scale:1.9}55%{opacity:1;translate:0 5px;scale:.92}100%{opacity:1;translate:0 0;scale:1}}

/* ===== Surat ===== */
.letter{font-family:var(--hand);font-size:24px;line-height:28px;white-space:pre-line;overflow-y:auto;color:var(--ink);padding:0 4px 0 2px;
  background-image:repeating-linear-gradient(180deg,transparent 0 27px,rgba(120,150,200,.35) 27px 28px);background-attachment:local}

/* ===== Gosok & tiket ===== */
.coupon{background:#fff7e6;border:2px dashed #c9a974;box-shadow:0 8px 16px -8px rgba(60,40,30,.35);border-radius:10px}
.pill{display:inline-block;border-radius:999px;padding:6px 14px;font-family:var(--hand);font-size:20px;line-height:1;transition:.2s;box-shadow:0 3px 6px rgba(60,40,30,.2)}
.vpill{position:relative;font-size:18px;padding:5px 12px;flex:0 0 auto}
.vbadge{position:absolute;right:-6px;top:-9px;font-size:15px;line-height:1;pointer-events:none}
.btn{display:flex;align-items:center;justify-content:center;width:100%;min-height:46px;border-radius:10px;font-family:var(--serif);font-weight:700;font-size:14px;letter-spacing:.04em;box-shadow:0 6px 12px -4px rgba(60,40,30,.4);transition:.2s}
.btn:active{transform:scale(.97)}
.btn.red{background:var(--red);color:#fff}.btn.paper{background:#fffdf7;color:var(--ink);border:1px solid #d9c9b5}.btn.green{background:#2f7a4d;color:#fff}

/* ===== UI di luar buku ===== */
.nav{position:fixed;top:50%;z-index:30;width:36px;height:46px;margin-top:-23px;border-radius:8px;background:rgba(255,253,247,.92);border:1px solid #d9c9b5;box-shadow:0 4px 10px rgba(60,40,30,.2);font-size:22px;color:var(--red);display:flex;align-items:center;justify-content:center;transition:.2s}
.nav:active{transform:scale(.9)}
.bar{flex:1;height:8px;border-radius:2px;transition:.4s;background:#fffdf7;border:1px solid #d9c9b5}
.bar.on{background:var(--red);border-color:var(--red)}
.leaf{position:fixed;bottom:-50px;pointer-events:none;z-index:1;opacity:.35;animation:floatUp linear infinite}
@keyframes floatUp{0%{transform:translateY(8vh) rotate(0) scale(.7);opacity:0}25%{opacity:.4}100%{transform:translateY(-115vh) rotate(360deg) scale(.9);opacity:0}}
.lb{position:fixed;inset:0;z-index:60;background:rgba(44,34,30,.72);display:flex;align-items:center;justify-content:center;padding:20px}
@keyframes pop{0%{transform:scale(.85) rotate(-2deg);opacity:0}100%{transform:none;opacity:1}}
.pop{animation:pop .4s cubic-bezier(.2,1.2,.3,1) both}
.music-panel{position:fixed;left:0;right:0;margin:0 auto;z-index:45;width:min(92vw,340px);background:#fffdf7;border:1px solid #d9c9b5;border-radius:12px;padding:6px;box-shadow:0 12px 26px rgba(60,40,30,.35)}
@media (prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:.01ms!important;transition-duration:.01ms!important;animation-iteration-count:1!important}}
</style>
</head>
<body>

<!-- Bentuk untuk foto (clip-path) -->
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false"><defs>
  <clipPath id="clipHeart" clipPathUnits="objectBoundingBox"><path d="M0.5,0.94 C0.1,0.64 0,0.44 0,0.28 C0,0.12 0.12,0 0.27,0 C0.38,0 0.46,0.06 0.5,0.14 C0.54,0.06 0.62,0 0.73,0 C0.88,0 1,0.12 1,0.28 C1,0.44 0.9,0.64 0.5,0.94 Z"/></clipPath>
  <clipPath id="clipCloud" clipPathUnits="objectBoundingBox"><path d="M0.22,0.92 C0.06,0.92 0,0.76 0.07,0.63 C0,0.5 0.06,0.35 0.22,0.35 C0.24,0.15 0.44,0.05 0.56,0.16 C0.7,0.02 0.9,0.12 0.88,0.32 C1,0.38 1.01,0.6 0.93,0.68 C1,0.82 0.9,0.97 0.78,0.9 C0.7,1 0.5,1 0.4,0.93 C0.32,1 0.23,0.99 0.22,0.92 Z"/></clipPath>
</defs></svg>

<!-- Daun & bunga kering yang jatuh pelan -->
<div aria-hidden="true">
  <span class="leaf" style="left:8%;font-size:22px;animation-duration:13s">🍂</span>
  <span class="leaf" style="left:30%;font-size:16px;animation-duration:15s;animation-delay:3s">🍃</span>
  <span class="leaf" style="left:58%;font-size:24px;animation-duration:12s;animation-delay:1s">🌾</span>
  <span class="leaf" style="left:84%;font-size:18px;animation-duration:14s;animation-delay:4s">🍂</span>
</div>

<div x-data="giftStory({{ \Illuminate\Support\Js::from($js) }})" x-init="initApp()" x-cloak
     @touchstart.passive="onGlobalTouchStart($event)" @touchend.passive="onGlobalTouchEnd($event)"
     @keydown.escape.window="closePhoto()"
     style="height:var(--app-h,100dvh);padding:max(.5rem,env(safe-area-inset-top)) 0 max(.5rem,env(safe-area-inset-bottom)) 0"
     class="relative z-10 flex w-full flex-col overflow-hidden">

  <!-- ===== LAYAR LOADING ===== -->
  <div x-show="loading" x-transition:leave="transition ease-in duration-700" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
       class="fixed inset-0 z-[100] flex flex-col items-center justify-center gap-5 px-8 text-center"
       style="background:#f1efea">
    <div class="relative" style="width:230px">
      <i class="tape y" style="left:78px;top:-10px;transform:rotate(-3deg)"></i>
      <div class="polaroid" style="transform:rotate(-3deg)">
        <div class="flex items-center justify-center" style="height:150px;background:#efe3cc;font-size:54px">🧸</div>
        <p class="hand text-center" style="font-size:22px;margin-top:6px;color:var(--red)">menempel kenangan…</p>
      </div>
    </div>
    <div class="space-y-1">
      <p class="serif italic" style="font-size:20px">Merangkai scrapbook untuk <span class="not-italic font-bold" style="color:var(--red)" x-text="cfg.recipient"></span></p>
      <p class="hand" style="font-size:20px;color:var(--muted)" x-text="loadingText"></p>
    </div>
    <div class="overflow-hidden rounded-full" style="width:190px;height:7px;background:#e0d3bf"><div class="h-full" style="background:var(--red);transition:width .3s" :style="`width:${progress}%`"></div></div>
  </div>

  <!-- ===== HEADER ===== -->
  <header class="shrink-0 space-y-1.5 px-3" style="z-index:25">
    <div x-show="step >= 1" class="mx-auto flex w-full gap-1" style="max-width:max(420px,var(--bw,420px))">
      <template x-for="i in 7" :key="i">
        <button type="button" @click="goToStep(i)" :aria-label="'Lembar ' + i" class="flex-1 py-1.5"><div class="bar" :class="step >= i ? 'on' : ''"></div></button>
      </template>
    </div>
    <div class="mx-auto flex w-full items-center justify-between" style="max-width:max(420px,var(--bw,420px))">
      <span class="hand" style="font-size:20px;color:var(--muted)" x-text="stepSubtitle"></span>
      <button @click="toggleMusic()" type="button" class="rounded-md border px-3 py-1 text-xs font-semibold" style="background:#fffdf7;border-color:#d9c9b5;color:var(--red)">
        <span>📻</span> <span x-text="cfg.musicType === 'youtube' ? (ytPlaying ? 'Jeda' : 'Musik') : (showMiniPlayer ? 'Sembunyikan' : 'Musik')"></span>
      </button>
    </div>
  </header>

  <!-- ===== PEMUTAR MUSIK (satu-satunya; melayang, dimuat saat dibuka, tetap berbunyi saat disembunyikan) ===== -->
  <div x-show="showMiniPlayer && cfg.musicType === 'spotify'" x-transition.opacity class="music-panel" style="top:calc(max(.5rem, env(safe-area-inset-top)) + 64px)">
    <template x-if="miniLoaded && cfg.musicType === 'spotify'">
      <iframe :src="cfg.musicUrl" :style="cfg.musicType === 'youtube' ? 'width:100%;aspect-ratio:16/9;border-radius:8px;border:0' : 'width:100%;height:80px;border-radius:8px;border:0'"
              allow="autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture" allowfullscreen title="Pemutar Musik"></iframe>
    </template>
  </div>
    <div aria-hidden="true" style="position:fixed;left:-9999px;top:0;width:240px;height:135px;pointer-events:none"><div id="yt-player"></div></div>

  <!-- ===== PANAH NAVIGASI ===== -->
  <button type="button" class="nav" style="left:max(6px,calc(50vw - var(--bw,372px)/2 - 44px))" x-show="step > 1" @click="prevStep()" aria-label="Lembar sebelumnya">‹</button>
  <button type="button" class="nav animate-pulse" style="right:max(6px,calc(50vw - var(--bw,372px)/2 - 44px))" x-show="step >= 1 && step < 7 && !nextLocked" @click="nextStep()" aria-label="Lembar berikutnya">›</button>

  <!-- ===== PANGGUNG: BUKU SCRAPBOOK ===== -->
  <main id="stage">
   <div class="book">

    <!-- ============ LEMBAR 0: LAGU YANG MENGINGATKANKU PADAMU ============ -->
    <section data-step="0" x-show="step === 0" x-cloak x-transition:enter="pg-t" x-transition:enter-start="pg-in" x-transition:enter-end="pg-ok" x-transition:leave="pg-t" x-transition:leave-start="pg-ok" x-transition:leave-end="pg-out" class="page sheet">
      <i class="tape y" style="left:140px;top:-6px;transform:rotate(-2deg)"></i>
      <div class="note beige marker" style="left:20px;top:34px;width:116px;transform:rotate(-3deg);font-size:15px;color:#4a3a2e">LAGU YANG<br>MENGINGATKANKU<br>PADAMU</div>
      <div class="cdcase abs" style="left:148px;top:22px;width:196px;height:196px;transform:rotate(3deg)">
        <div class="disc"><i :style="`background-image:url('${cfg.photos[0].url}')`"></i><b></b></div>
      </div>
      <i class="stk" style="left:122px;top:176px;font-size:30px">🎵</i>
      <div class="note yellow" style="left:20px;top:236px;width:152px;transform:rotate(-2deg)">
        <p class="hand" style="font-size:15px;color:#7a5a2e">sedang diputar</p>
        <p class="serif" style="font-weight:700;font-size:17px" x-text="cfg.songTitle"></p>
        <p class="hand" style="font-size:19px;color:var(--muted)" x-text="cfg.songArtist"></p>
      </div>
      <div class="note pink" style="left:184px;top:246px;width:154px;transform:rotate(2deg)">
        <p class="hand" style="font-size:21px;line-height:22px" x-text="cfg.songNote"></p>
      </div>
      <div class="abs shadow-wrap" style="left:18px;top:352px;width:324px"><div class="torn" style="padding:16px 12px 14px;text-align:center">
        <p class="hand" style="font-size:19px;color:#5a4636;margin-bottom:8px">Putar lagunya dulu, ya 🎧</p>
        <button type="button" @click="playMusic()" class="btn" :class="musicOn ? 'paper' : 'green'" x-text="musicBtnText"></button>
      </div></div>
      <i class="stk" style="left:292px;top:340px;font-size:30px">🎀</i>
      <i class="stk" style="left:10px;top:330px;font-size:28px">🌼</i>
      <div class="abs" style="left:22px;right:22px;top:500px">
        <button @click="enterStory()" type="button" class="btn red" style="min-height:50px;font-size:15px">Buka Buku Kenangan 📖</button>
      </div>
    </section>

    <!-- ============ LEMBAR 1: SAMPUL ============ -->
    <section data-step="1" x-show="step === 1" x-cloak x-transition:enter="pg-t" x-transition:enter-start="pg-in" x-transition:enter-end="pg-ok" x-transition:leave="pg-t" x-transition:leave-start="pg-ok" x-transition:leave-end="pg-out" class="page sheet">
      <div class="abs marker" style="left:46px;top:26px;width:170px;transform:rotate(-3deg)">
        <p style="font-size:16px;letter-spacing:.08em">INI UNTUK</p>
        <div class="relative" style="margin-top:2px">
          <p style="font-size:34px;line-height:1.05;color:var(--ink);padding:4px 6px" :style="cfg.recipient.length > 9 ? 'font-size:24px' : ''" x-text="cfg.recipient"></p>
          <svg viewBox="0 0 100 44" preserveAspectRatio="none" class="abs" style="left:-12px;top:-8px;width:calc(100% + 24px);height:calc(100% + 16px);overflow:visible"><path pathLength="100" class="scribble" d="M10 24 C4 6 44 -2 72 4 C98 10 100 34 70 40 C38 46 2 38 8 16" fill="none" stroke="#d63b3b" stroke-width="2.2" stroke-linecap="round"/></svg>
        </div>
        <p class="hand" style="font-size:20px;margin-top:10px;color:var(--muted);font-family:var(--hand)">dari <span x-text="cfg.sender"></span></p>
      </div>
      <i class="stk" style="left:210px;top:26px;font-size:32px;color:#e8728a">💗</i>
      <div class="abs shadow-wrap" style="left:226px;top:20px;width:118px;transform:rotate(3deg)"><div class="torn" style="height:150px;padding:14px 10px;background-color:#e7e1d3;background-image:repeating-linear-gradient(180deg,transparent 0 9px,rgba(90,80,70,.28) 9px 10px)"></div></div>
      <div class="abs shadow-wrap" style="left:196px;top:96px;width:150px;transform:rotate(-4deg)"><div class="torn" style="height:84px;background:linear-gradient(180deg,#cdb895 0 38%,#9fb08a 38% 70%,#7e8f6b 70%)"></div></div>
      <div class="abs polaroid" style="left:96px;top:170px;width:178px;transform:rotate(-3deg);z-index:6">
        <i class="tape" style="left:52px;top:-10px;transform:rotate(2deg)"></i>
        <img :src="cfg.photos[0].url" alt="" style="width:100%;height:150px;object-fit:cover;display:block">
        <p class="hand" style="position:absolute;left:0;right:0;bottom:2px;text-align:center;font-size:19px;color:var(--red)">Special Edition</p>
      </div>
      <div class="abs polaroid" style="left:192px;top:348px;width:142px;transform:rotate(4deg);z-index:5">
        <img :src="(cfg.photos[1]||cfg.photos[0]).url" alt="" style="width:100%;height:112px;object-fit:cover;display:block">
      </div>
      <div class="abs shadow-wrap" style="left:16px;top:332px;width:134px;height:128px;transform:rotate(-5deg);z-index:4">
        <div class="abs" style="inset:-9px;background:#d7bd96;clip-path:url(#clipHeart)"></div>
        <div class="abs" style="inset:0;clip-path:url(#clipHeart);overflow:hidden"><img :src="(cfg.photos[2]||cfg.photos[0]).url" alt="" style="width:100%;height:100%;object-fit:cover;display:block"></div>
      </div>
      <i class="tape b" style="left:60px;top:326px;transform:rotate(-30deg);width:60px;z-index:12"></i>
      <i class="stk" style="left:282px;top:326px;font-size:34px">🍐</i>
      <i class="stk" style="left:150px;top:470px;font-size:26px">✨</i>
      <p class="hand abs" style="left:30px;right:30px;top:520px;text-align:center;font-size:21px;color:var(--red)" x-text="'Dirangkai dengan sepenuh hati oleh ' + cfg.sender"></p>
      <p class="hand abs animate-bounce" style="left:0;right:0;bottom:14px;text-align:center;font-size:19px;color:var(--muted)">geser ke lembar berikutnya →</p>
    </section>

    <!-- ============ LEMBAR 2: KALENDER & HITUNGAN WAKTU ============ -->
    <section data-step="2" x-show="step === 2" x-cloak x-transition:enter="pg-t" x-transition:enter-start="pg-in" x-transition:enter-end="pg-ok" x-transition:leave="pg-t" x-transition:leave-start="pg-ok" x-transition:leave-end="pg-out" class="page sheet">
      <div class="abs shadow-wrap" style="left:14px;top:22px;width:262px;transform:rotate(-1.5deg)">
        <div class="torn" style="padding:16px 14px 14px">
          <p class="type" style="font-size:17px;letter-spacing:.08em;margin-bottom:6px;color:#3a2e27" x-text="calInfo.title"></p>
          <div class="cal-row"><template x-for="w in ['SEN','SEL','RAB','KAM','JUM','SAB','MIN']" :key="w"><span class="cal-d w" x-text="w"></span></template></div>
          <template x-for="(week, wi) in calInfo.weeks" :key="wi">
            <div class="cal-row"><template x-for="(c, ci) in week" :key="ci">
              <span class="cal-d"><span x-text="c.d"></span>
                <svg x-show="c.sp" viewBox="0 0 40 26" preserveAspectRatio="none"><path pathLength="100" class="scribble" d="M6 14 C2 4 24 0 34 5 C42 10 36 22 20 24 C6 25 0 19 4 10" fill="none" stroke="#d63b3b" stroke-width="2" stroke-linecap="round"/></svg>
              </span>
            </template></div>
          </template>
        </div>
      </div>
      <div class="abs polaroid" style="left:276px;top:34px;width:76px;padding:4px 4px 12px;transform:rotate(4deg);z-index:5"><img :src="cfg.photos[0].url" alt="" style="width:100%;height:100px;object-fit:cover;display:block"></div>
      <div class="abs polaroid" style="left:268px;top:172px;width:82px;padding:4px 4px 12px;transform:rotate(-3deg);z-index:5"><img :src="(cfg.photos[1]||cfg.photos[0]).url" alt="" style="width:100%;height:104px;object-fit:cover;display:block"></div>
      <i class="tape y" style="left:288px;top:26px;width:52px;transform:rotate(-4deg)"></i>
      <i class="stk" style="left:236px;top:30px;font-size:34px;color:#e8728a">💗</i>
      <div class="note white" style="left:20px;top:300px;width:236px;transform:rotate(1.2deg)">
        <p class="marker" style="font-size:16px;line-height:1.2">KAMU INGAT HARI APA INI, KAN??</p>
        <p class="hand" style="font-size:19px;color:var(--muted)" x-text="cfg.dateLabel + ' • ' + cfg.specialDateText"></p>
      </div>
      <i class="stk" style="left:262px;top:290px;font-size:34px">🦊</i>
      <div class="abs" style="left:18px;right:18px;top:392px;transform:rotate(-.8deg)">
        <span class="hand" style="font-size:20px;color:var(--red)" x-text="isFutureDate ? 'Menuju hari istimewa…' : 'Sudah berjalan…'"></span>
        <div class="flex items-end justify-center gap-4" style="border-top:2px dashed #d3b9a0;border-bottom:2px dashed #d3b9a0;padding:10px 0 8px;margin-top:4px">
          <div class="text-center"><span class="marker" style="font-size:42px;color:var(--red);line-height:1" x-text="daysCount"></span><span class="hand block" style="font-size:20px">Hari</span></div>
          <span class="marker" style="font-size:26px;color:#c9b59d;padding-bottom:20px">·</span>
          <div class="text-center"><span class="marker" style="font-size:32px;line-height:1.1" x-text="hoursCount"></span><span class="hand block" style="font-size:20px">Jam</span></div>
          <span class="marker" style="font-size:26px;color:#c9b59d;padding-bottom:20px">·</span>
          <div class="text-center"><span class="marker" style="font-size:32px;line-height:1.1" x-text="minsCount"></span><span class="hand block" style="font-size:20px">Menit</span></div>
        </div>
      </div>
      <template x-if="milestoneBadge"><div class="note yellow hand" style="left:70px;top:488px;font-size:21px;transform:rotate(-2deg)">🎉 <span x-text="milestoneBadge"></span></div></template>
      <p class="hand abs" style="left:24px;right:24px;top:540px;font-size:19px;font-style:italic;color:var(--muted);text-align:center;transform:translateY(-14px)">"Setiap detiknya terukir di buku harian ini."</p>
      <div class="xoxo">XOXOXOXO</div>
    </section>

    <!-- ============ LEMBAR 3: FOTO KOLASE ============ -->
    <section data-step="3" x-show="step === 3" x-cloak x-transition:enter="pg-t" x-transition:enter-start="pg-in" x-transition:enter-end="pg-ok" x-transition:leave="pg-t" x-transition:leave-start="pg-ok" x-transition:leave-end="pg-out" class="page sheet">
      <div class="abs marker" style="left:20px;top:178px;width:150px;transform:rotate(-4deg);font-size:21px;line-height:1.1;z-index:8">FOTO-FOTO<br>FAVORIT<br><span style="color:var(--red)">KITA</span> ♡</div>
      <template x-for="(sl, i) in collageSlots" :key="i">
        <button type="button" class="ph" :class="'ph-' + sl.shape" :style="`left:${sl.l}px;top:${sl.t}px;width:${sl.w}px;height:${sl.h}px;transform:rotate(${sl.r}deg);z-index:${sl.z || 3}`" @click="openPhoto(i)" :aria-label="'Buka foto ' + (i + 1)">
          <span class="kraft-shape" x-show="sl.shape === 'heart' || sl.shape === 'cloud'"></span>
          <i class="tape y" x-show="sl.shape === 'polaroid'" style="left:50%;top:-9px;margin-left:-37px;transform:rotate(-2deg)"></i>
          <span class="ph-in"><img :src="photos[i].url" alt=""></span>
        </button>
      </template>
      <i class="stk" style="left:150px;top:150px;font-size:30px;color:#e8728a">💗</i>
      <i class="stk" style="left:318px;top:196px;font-size:26px">🌷</i>
      <i class="stk" style="left:98px;top:360px;font-size:28px">📸</i>
      <p class="hand abs" style="left:24px;right:24px;top:530px;text-align:center;font-size:21px;color:var(--red)">📌 ketuk foto untuk membaca catatannya</p>
    </section>

    <!-- ============ LEMBAR 4: KOTAK KATA KENANGAN (teka-teki + tempelan jawaban benar) ============ -->
    <section data-step="4" x-show="step === 4" x-cloak x-transition:enter="pg-t" x-transition:enter-start="pg-in" x-transition:enter-end="pg-ok" x-transition:leave="pg-t" x-transition:leave-start="pg-ok" x-transition:leave-end="pg-out" class="page sheet">
      <i class="tape y" style="left:26px;top:-6px;transform:rotate(-2deg)"></i>
      <div class="abs marker" style="left:46px;top:14px;font-size:19px;transform:rotate(-2deg)">KOTAK KATA KENANGAN</div>
      <button x-show="!allWordsDone" @click="skipTts()" type="button" class="abs hand underline" style="right:14px;top:14px;font-size:19px;color:var(--muted)">Lewati ➔</button>
      <button x-show="allWordsDone" x-cloak @click="step = 5" type="button" class="abs pill pop" style="right:12px;top:10px;background:var(--red);color:#fff;font-size:18px">Lanjut ke surat ✉️</button>

      <!-- kotak teka-teki, petunjuk, dan nomor kata -->
      <div class="abs flex flex-col" style="left:12px;right:12px;top:46px;bottom:196px">
        <p x-show="!hasCrossword" class="hand" style="font-size:22px;color:var(--muted);padding:24px 10px 0 30px;line-height:24px">Tidak ada teka-teki kali ini. Ketuk “Lewati” untuk lanjut ke surat ✉️</p>

        <div x-show="hasCrossword" class="shadow-wrap self-center" style="max-width:100%">
          <div class="torn" style="padding:12px 10px">
            <div data-scroll>
              <template x-for="(row, ri) in gridRowsList" :key="ri">
                <div class="flex" style="gap:2px;margin-bottom:2px">
                  <template x-for="cell in row" :key="cell.idx">
                    <div class="relative" :style="`width:${cellSize}px;height:${cellSize}px;flex:0 0 auto`">
                      <template x-if="cell.active">
                        <div class="relative h-full w-full">
                          <span x-show="cell.number" x-text="cell.number" class="pointer-events-none absolute" style="left:2px;top:0;font-size:8px;font-weight:700;color:var(--red);z-index:2;line-height:1.1"></span>
                          <input type="text" maxlength="2" autocomplete="off" autocapitalize="characters" autocorrect="off" spellcheck="false" class="cell"
                                 :style="`font-size:${Math.max(11, Math.round(cellSize * 0.52))}px`"
                                 :class="[cell.locked ? 'ok' : '', cell.bad ? 'bad' : '', (!cell.locked && inActive(cell.idx)) ? 'cur' : '']"
                                 :readonly="cell.locked" :aria-label="'Kotak ' + (cell.r + 1) + ',' + (cell.c + 1)"
                                 x-model="cell.userInput" @input="onTtsInput(cell.idx)" @focus="onCellFocus(cell.idx, $event)" @click="onCellClick(cell.idx)" @keydown="handleKeyDown($event, cell.idx)"
                                 :id="'tts-input-' + cell.idx">
                        </div>
                      </template>
                    </div>
                  </template>
                </div>
              </template>
            </div>
          </div>
        </div>

        <div x-show="hasCrossword" style="margin-top:8px">
          <div class="flex flex-wrap" style="gap:6px">
            <template x-for="(w, i) in placedWords" :key="'chip' + i">
              <button type="button" class="chip" :class="w.celebrated ? 'done' : (activeWord === i ? 'on' : '')" @click="focusWord(i)" :aria-label="'Kata ' + w.number + (w.dir === 'H' ? ' mendatar' : ' menurun')">
                <span x-text="w.number + (w.dir === 'H' ? '➡' : '⬇')"></span><span x-show="w.celebrated">✓</span>
              </button>
            </template>
          </div>
          <div class="note yellow" style="position:relative;margin-top:8px;padding:7px 10px;transform:rotate(-.6deg)">
            <p class="hand" style="font-size:19px;line-height:20px" x-text="activeClueText"></p>
          </div>
        </div>
      </div>

      <!-- papan tempelan: jawaban benar ditempel di sini -->
      <div x-show="hasCrossword" class="abs" style="left:12px;right:12px;bottom:10px;height:178px">
        <p class="marker abs" style="left:34px;top:-2px;font-size:13px;color:var(--red);transform:rotate(-1deg)">TEMPELAN KITA 📌 <span class="hand" style="font-size:16px;color:var(--muted)" x-text="solvedOrder.length + '/' + placedWords.length"></span></p>
        <template x-for="(s, k) in pasteSlots" :key="'ps' + k">
          <div class="abs" :style="`left:${s.l}px;top:${s.t}px;width:${s.w}px;rotate:${s.r}deg;z-index:${s.z}`">
            <template x-if="solvedOrder[k] === undefined">
              <div class="slot-empty" :style="`height:${s.h}px`"><span>?</span></div>
            </template>
            <template x-if="solvedOrder[k] !== undefined">
              <button type="button" class="paste" @click="openReward(solvedOrder[k])" :aria-label="'Lihat tempelan ' + placedWords[solvedOrder[k]].answer">
                <i class="tape" :class="['y', 'g', 'b', ''][k % 4]"></i>
                <template x-if="placedWords[solvedOrder[k]].reward_photo">
                  <div class="polaroid" style="padding:5px 5px 6px">
                    <img :src="placedWords[solvedOrder[k]].reward_photo" alt="" :style="`width:100%;height:${Math.round(s.w * 0.66)}px;object-fit:cover;display:block`">
                    <p class="hand" style="font-size:15px;line-height:15px;margin-top:3px;color:var(--red);text-align:center" x-text="placedWords[solvedOrder[k]].answer"></p>
                  </div>
                </template>
                <template x-if="!placedWords[solvedOrder[k]].reward_photo">
                  <div class="pnote" :style="`min-height:${s.h}px;background:${['#f6df9b', '#f4c4c4', '#cdd9bd', '#cfe0ee'][k % 4]}`">
                    <span class="marker" style="font-size:11px;color:var(--red);display:block" x-text="placedWords[solvedOrder[k]].answer"></span>
                    <span class="clamp" x-text="placedWords[solvedOrder[k]].reward_text"></span>
                  </div>
                </template>
              </button>
            </template>
          </div>
        </template>
      </div>
    </section>

    <!-- ============ LEMBAR 5: SURAT ============ -->
    <section data-step="5" x-show="step === 5" x-cloak x-transition:enter="pg-t" x-transition:enter-start="pg-in" x-transition:enter-end="pg-ok" x-transition:leave="pg-t" x-transition:leave-start="pg-ok" x-transition:leave-end="pg-out" class="page sheet">
      <i class="tape" style="left:118px;top:-6px;transform:rotate(1deg)"></i>
      <div class="abs shadow-wrap" style="left:44px;top:22px;width:200px;transform:rotate(-2deg)"><div class="torn" style="padding:12px 14px">
        <p class="marker" style="font-size:19px">CATATAN HATI ✉️</p>
        <p class="hand" style="font-size:19px;color:#6b5646" x-text="'Pesan dari ' + cfg.sender"></p>
      </div></div>
      <div class="abs polaroid" style="left:262px;top:22px;width:80px;padding:4px 4px 14px;transform:rotate(5deg);z-index:6"><i class="tape y" style="left:14px;top:-8px;width:52px"></i><img :src="cfg.photos[0].url" alt="" style="width:100%;height:84px;object-fit:cover;display:block"></div>
      <button x-show="!typingFinished" @click.stop="finishTyping()" type="button" class="abs note yellow hand" style="left:46px;top:108px;font-size:19px;padding:4px 12px;transform:rotate(-1deg)">Buka cepat ⏩</button>
      <div id="letter-box" data-scroll class="letter abs" style="left:42px;right:20px;top:138px;height:336px"><span x-text="displayedLetter"></span><span x-show="!typingFinished" class="animate-pulse" style="display:inline-block;width:6px;height:20px;background:var(--red);vertical-align:middle;margin-left:2px"></span></div>
      <p class="hand abs" style="right:26px;top:490px;font-size:28px;font-style:italic;color:var(--red);transform:rotate(-2deg)" x-text="'— ' + cfg.sender"></p>
      <i class="stk" style="left:12px;top:480px;font-size:34px">🧸</i>
      <i class="stk" style="left:300px;top:540px;font-size:30px">💌</i>
      <div class="xoxo" style="height:30px;font-size:17px">XOXOXOXOXO</div>
    </section>

    <!-- ============ LEMBAR 6: KUPON GOSOK ============ -->
    <section data-step="6" x-show="step === 6" x-cloak x-transition:enter="pg-t" x-transition:enter-start="pg-in" x-transition:enter-end="pg-ok" x-transition:leave="pg-t" x-transition:leave-start="pg-ok" x-transition:leave-end="pg-out" class="page sheet">
      <i class="tape g" style="left:150px;top:-6px;transform:rotate(2deg)"></i>
      <div class="abs marker" style="left:46px;top:26px;font-size:23px;transform:rotate(-2deg)">KUPON KEJUTAN</div>
      <!-- tinggi teks petunjuk dikunci (3 baris) agar tidak menimpa tombol kupon saat teksnya berganti -->
      <p class="hand abs" style="left:46px;right:22px;top:62px;height:66px;overflow:hidden;font-size:20px;color:var(--muted);line-height:22px" x-text="voucherLocked ? 'Kupon pilihanmu sudah jadi milikmu! 🎉 Ketuk nomor lain untuk mengintip isinya.' : 'Pilih satu kupon, lalu gosok lapisannya sampai terbuka.'"></p>
      <!-- area tombol kupon: tinggi tetap, bila kupon banyak bisa digulir -->
      <div data-scroll class="abs flex flex-wrap" style="left:44px;right:20px;top:134px;height:84px;gap:8px;align-content:flex-start;overflow-y:auto;padding:4px 6px 0 0">
        <template x-for="(v, index) in vouchers" :key="index">
          <button @click="selectVoucherTab(index)" type="button" class="pill vpill" :style="voucherPillStyle(index)">
            <span x-text="'Kupon #' + (index + 1)"></span><span class="vbadge" x-show="voucherLocked && chosenVoucherIndex === index">✨</span>
          </button>
        </template>
      </div>
      <div class="abs coupon" style="left:30px;right:22px;top:226px;height:190px;transform:rotate(-1deg);overflow:hidden">
        <div class="relative flex h-full w-full flex-col items-center justify-center text-center" style="padding:28px 14px 12px">
          <span x-show="voucherLocked" class="hand abs" style="left:0;right:0;top:6px;font-size:18px;line-height:20px"
                :style="chosenVoucherIndex === selectedVoucher ? 'color:#2f7a4d' : 'color:var(--muted)'"
                x-text="chosenVoucherIndex === selectedVoucher ? '✅ Kupon pilihanmu' : '👀 Bukan pilihanmu, cuma intip'"></span>
          <!-- isi kupon: posisi sama sebelum & sesudah digosok; teks panjang bisa digulir -->
          <div data-scroll :class="voucherLocked ? 'pop' : ''" style="max-width:100%;max-height:100%;overflow-y:auto">
            <p style="font-size:30px;line-height:1">🎟️</p>
            <h3 class="serif" style="font-size:18px;line-height:22px;font-weight:700;color:var(--red);margin:4px 0" x-text="vouchers[selectedVoucher].title"></h3>
            <p class="hand" style="font-size:20px;color:var(--muted);line-height:21px" x-text="vouchers[selectedVoucher].desc"></p>
          </div>
          <canvas x-show="!voucherLocked" :id="'scratch-canvas-' + selectedVoucher" class="absolute inset-0 h-full w-full cursor-pointer touch-none" style="z-index:10"></canvas>
        </div>
      </div>
      <i class="stk" style="left:8px;top:230px;font-size:32px">🎟️</i>
      <i class="stk" style="left:300px;top:402px;font-size:32px">🎀</i>
      <div class="note white hand" style="left:60px;top:442px;width:230px;font-size:20px;transform:rotate(1.5deg);color:var(--muted)">Pilih dengan hati-hati, hanya satu kupon yang bisa kamu bawa pulang 😉</div>
      <div class="xoxo" style="height:30px;font-size:17px">XOXOXOXOXO</div>
    </section>

    <!-- ============ LEMBAR 7: TIKET KLAIM ============ -->
    <section data-step="7" x-show="step === 7" x-cloak x-transition:enter="pg-t" x-transition:enter-start="pg-in" x-transition:enter-end="pg-ok" x-transition:leave="pg-t" x-transition:leave-start="pg-ok" x-transition:leave-end="pg-out" class="page sheet">
      <i class="tape y" style="left:140px;top:-6px;transform:rotate(-2deg)"></i>
      <div class="abs marker" style="left:46px;top:28px;font-size:22px;transform:rotate(-2deg)">KLAIM KUPONMU 🎫</div>
      <p class="hand abs" style="left:46px;right:24px;top:66px;font-size:20px;color:var(--muted);line-height:22px">Simpan tiketnya atau kirim langsung lewat WhatsApp.</p>
      <div data-scroll class="abs" style="left:22px;right:22px;top:104px;bottom:64px;display:flex;flex-direction:column;gap:16px;overflow-y:auto;padding:6px 4px 8px">
        <div id="voucher-ticket-card" style="flex:0 0 auto;background:#efe0c4;border:2px dashed #b83a3a;border-radius:14px;padding:16px;transform:rotate(-1deg);box-shadow:0 12px 20px -10px rgba(60,40,30,.5)">
          <div style="display:flex;justify-content:space-between;gap:8px;border-bottom:1px solid #d3b99a;padding-bottom:8px;font-family:'Playfair Display',serif;font-size:10px;font-weight:700;letter-spacing:.14em;color:#b83a3a">
            <span>HANDMADE VOUCHER PASS</span><span x-text="'UNTUK: ' + cfg.recipient.toUpperCase()"></span>
          </div>
          <div style="background:#fffdf7;border:1px solid #e3d7ce;border-radius:10px;padding:14px;text-align:center;margin-top:12px">
            <div style="font-size:30px;line-height:1.1">🌻</div>
            <h4 style="font-family:'Playfair Display',serif;font-size:18px;font-weight:700;margin:6px 0 2px" x-text="vouchers[chosenVoucherIndex].title"></h4>
            <p style="font-family:'Caveat',cursive;font-size:21px;color:#7a6b63;line-height:21px" x-text="vouchers[chosenVoucherIndex].desc"></p>
          </div>
          <div style="display:flex;justify-content:space-between;gap:8px;margin-top:12px;font-family:'Caveat',cursive;font-size:19px;color:#7a6b63">
            <span>Dari: <b style="color:#2c221e" x-text="cfg.sender"></b></span><span>Berlaku s/d: <b style="color:#b83a3a" x-text="cfg.voucherExpiry"></b></span>
          </div>
        </div>
        <div style="flex:0 0 auto;display:flex;flex-direction:column;gap:10px">
          <button @click="downloadVoucherImage()" type="button" class="btn paper">Simpan Gambar Kupon 📸</button>
          <a x-show="waNumber" :href="waLink()" target="_blank" rel="noopener" class="btn green" style="min-height:48px">Klaim ke WhatsApp 💬</a>
        </div>
      </div>
      <i class="stk" style="left:6px;top:100px;font-size:32px">💐</i>
      <i class="stk" style="left:308px;top:318px;font-size:32px">🧸</i>
      <p class="hand abs" style="left:26px;right:26px;bottom:16px;text-align:center;font-size:21px;color:var(--muted)">Terima kasih sudah membaca buku kenangan ini 💛</p>
    </section>

   </div>
  </main>

  <footer x-show="step >= 1" class="shrink-0 px-3 text-center" style="z-index:25">
    <p class="hand" style="font-size:19px;color:var(--muted)" x-text="navHint"></p>
  </footer>

  <!-- ===== LIGHTBOX FOTO ===== -->
  <div x-show="photoModal.open" x-cloak x-transition.opacity class="lb" @click.self="closePhoto()">
    <div class="pop" style="width:min(86vw,330px);position:relative">
      <i class="tape y" style="left:50%;margin-left:-37px;top:-10px;transform:rotate(-2deg)"></i>
      <div class="polaroid" style="transform:rotate(-1.5deg)">
        <img :src="photos[photoModal.idx].url" alt="Kenangan" style="width:100%;max-height:48dvh;object-fit:cover;display:block">
        <p class="hand" style="font-size:24px;line-height:25px;margin-top:10px;color:var(--ink);max-height:22dvh;overflow:auto" data-scroll x-text="photos[photoModal.idx].caption"></p>
      </div>
      <div class="flex items-center justify-between" style="margin-top:12px">
        <button @click="prevPhoto()" type="button" class="pill" style="background:#fffdf7">← Sebelumnya</button>
        <span class="hand" style="font-size:22px;color:#fff" x-text="(photoModal.idx + 1) + ' / ' + photos.length"></span>
        <button @click="nextPhoto()" type="button" class="pill" style="background:#fffdf7">Berikutnya →</button>
      </div>
      <button @click="closePhoto()" type="button" class="pill" style="position:absolute;right:-6px;top:-28px;background:var(--red);color:#fff;font-size:18px">Tutup ✕</button>
    </div>
  </div>

  <!-- ===== MELIHAT TEMPELAN TEKA-TEKI (dibuka dengan mengetuk tempelan; bukan popup otomatis) ===== -->
  <div x-show="ttsRewardModal.open" x-cloak x-transition.opacity class="lb" @click.self="closeTtsReward()">
    <div class="pop polaroid" style="width:min(86vw,300px);text-align:center;transform:rotate(-1deg);padding:14px 14px 16px">
      <span class="hand inline-block" style="font-size:21px;color:var(--red);background:#f2e6cf;border-radius:4px;padding:1px 10px">🌻 Kata benar: <span x-text="ttsRewardModal.word"></span></span>
      <template x-if="ttsRewardModal.photo">
        <div><img :src="ttsRewardModal.photo" alt="" style="width:100%;max-height:44dvh;object-fit:cover;margin-top:10px;display:block"><p class="hand" style="font-size:24px;line-height:25px;margin-top:8px" x-text="ttsRewardModal.text"></p></div>
      </template>
      <template x-if="!ttsRewardModal.photo">
        <div style="background:#f6efe2;border-radius:10px;padding:18px;margin-top:10px"><div style="font-size:32px">💌</div><p class="hand" style="font-size:24px;line-height:25px" x-text="ttsRewardModal.text"></p></div>
      </template>
      <button type="button" @click="closeTtsReward()" class="btn red" style="margin-top:14px">Tutup ✕</button>
    </div>
  </div>

</div>

<script>
function giftStory(cfg) {
    let ytp = null, ytWant = false;
    return {
        cfg,
                loading: true, progress: 0, step: 0, showMiniPlayer: false, miniLoaded: false,
        ytReady: false, ytPlaying: false, ytError: false,
        specialDate: cfg.specialDate, waNumber: cfg.waNumber, voucherExpiry: cfg.voucherExpiry,
        isFutureDate: false, daysCount: 0, hoursCount: 0, minsCount: 0, milestoneBadge: '',
        calInfo: { weeks: [], title: '' },

        photos: cfg.photos, photoModal: { open: false, idx: 0 },

        // teka-teki + tempelan
        rawCrossword: cfg.crossword,
        gridCols: 10, gridRows: 10, cellSize: 30, gridCells: [], placedWords: [],
        ttsSolved: false, activeWord: 0, typeDir: 'H', curCell: -1, solvedOrder: [],
        ttsRewardModal: { open: false, word: '', photo: null, text: '' },

        fullLetter: cfg.letter, displayedLetter: '', typingFinished: false, typingInterval: null,

        vouchers: cfg.vouchers, selectedVoucher: 0, chosenVoucherIndex: 0, voucherLocked: false,
        touchStartX: null, touchStartY: null,

        get loadingText() {
            if (this.progress < 40) return 'Menggunting dan menempel lembar demi lembar…';
            if (this.progress < 85) return 'Menyiapkan musik & catatan…';
            return 'Buku siap dibuka! ✨';
        },
        get stepSubtitle() {
            const t = ['Pembuka • Lagu', 'Lembar 01 • Sampul', 'Lembar 02 • Kalender', 'Lembar 03 • Foto', 'Lembar 04 • Teka-Teki', 'Lembar 05 • Surat', 'Lembar 06 • Kupon', 'Lembar 07 • Tiket'];
            return t[this.step] || '';
        },
        get hasCrossword() { return this.gridCells.some(c => c.active); },
        get allWordsDone() { return this.placedWords.length > 0 && this.placedWords.every(w => w.celebrated); },
        get nextLocked() { return this.isLockedAt(this.step); },
        get navHint() {
            if (this.step === 4 && !this.ttsSolved) return '📌 Jawab teka-teki: setiap jawaban benar ditempel ke halaman ini';
            if (this.step === 4) return '📌 Ketuk tempelan untuk membacanya lagi';
            if (this.step === 6 && !this.voucherLocked) return '📌 Gosok salah satu kupon untuk melanjutkan';
            if (this.step < 7) return 'Geser layar atau pakai panah ‹ › untuk membalik halaman';
            return 'Terima kasih telah membaca buku kenangan ini 💛';
        },

        // lembar yang menahan kita sampai tugasnya selesai
        isLockedAt(s) { return (s === 4 && !this.ttsSolved) || (s === 6 && !this.voucherLocked); },

        // Kalender bulan dari tanggal spesial (tanggalnya dilingkari spidol) — dihitung sekali di initApp()
        buildCal() {
            const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(this.specialDate || '');
            const y = m ? +m[1] : 2024, mo = m ? +m[2] - 1 : 0, d = m ? +m[3] : 1;
            const first = new Date(y, mo, 1), start = (first.getDay() + 6) % 7, dim = new Date(y, mo + 1, 0).getDate(), cells = [];
            for (let i = 0; i < start; i++) cells.push({ d: '' });
            for (let i = 1; i <= dim; i++) cells.push({ d: i, sp: i === d });
            while (cells.length % 7) cells.push({ d: '' });
            const weeks = []; for (let i = 0; i < cells.length; i += 7) weeks.push(cells.slice(i, i + 7));
            return { weeks, title: first.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' }).toUpperCase() };
        },

        // Susunan kolase foto (maks. 6 tampil di lembar; sisanya bisa dilihat lewat panah di jendela foto)
        get collageSlots() {
            const all = [
                { shape: 'heart', l: 14, t: 24, w: 150, h: 140, r: -4, z: 4 },
                { shape: 'polaroid', l: 182, t: 20, w: 150, h: 172, r: 4, z: 3 },
                { shape: 'cloud', l: 176, t: 214, w: 160, h: 140, r: -3, z: 4 },
                { shape: 'polaroid', l: 16, t: 262, w: 138, h: 160, r: 3, z: 3 },
                { shape: 'round', l: 112, t: 392, w: 104, h: 104, r: -5, z: 5 },
                { shape: 'polaroid', l: 238, t: 380, w: 108, h: 130, r: 5, z: 4 },
            ];
            return all.slice(0, Math.min(this.photos.length, all.length));
        },

        // Baris-baris kotak teka-teki (flexbox, tanpa grid)
        get gridRowsList() {
            const rows = [];
            this.gridCells.forEach(c => { (rows[c.r] = rows[c.r] || []).push(c); });
            return rows;
        },

        // Petunjuk kata yang sedang aktif (tampil di bawah kotak)
        get activeClueText() {
            const w = this.placedWords[this.activeWord];
            if (!w) return '';
            if (this.allWordsDone) return '🎉 Semua kata benar! Tempelannya sudah menghiasi halaman ini.';
            if (w.celebrated) return '✓ ' + w.answer + ' — sudah ditempel di bawah';
            return w.number + (w.dir === 'H' ? ' ➡ ' : ' ⬇ ') + w.clue + ' (' + w.answer.length + ' huruf)';
        },

        // Posisi tempelan di papan (menyesuaikan jumlah kata agar selalu rapi dan tidak keluar papan)
        get pasteSlots() {
            const n = Math.max(1, this.placedWords.length), W = 332, rot = [-4, 3, -3, 5, -2, 4, -5, 2];
            let w, rows;
            if (n <= 3) { w = 104; rows = [n]; }
            else if (n <= 6) { w = 90; rows = [Math.min(3, n), n - Math.min(3, n)]; }
            else { w = 76; rows = [4, n - 4]; }
            const out = []; let k = 0;
            rows.forEach((cnt, ri) => {
                if (!cnt) return;
                const gap = (W - cnt * w) / (cnt + 1);
                for (let j = 0; j < cnt; j++) {
                    out.push({ l: Math.round(gap + j * (w + gap)), t: rows.length === 1 ? 30 : (ri === 0 ? 20 : 86), w, h: Math.round(w * 0.98), r: rot[k % rot.length], z: 3 + k });
                    k++;
                }
            });
            return out;
        },

        initApp() {
            this.setViewportHeight();
            this.calInfo = this.buildCal();
            window.addEventListener('resize', () => this.setViewportHeight());
            if (window.visualViewport) window.visualViewport.addEventListener('resize', () => this.setViewportHeight());

            window.addEventListener('keydown', (e) => {
                if (this.loading || this.step === 0 || this.ttsRewardModal.open || this.photoModal.open) return;
                if (document.activeElement && document.activeElement.tagName === 'INPUT') return;
                if (e.key === 'ArrowRight') this.nextStep();
                if (e.key === 'ArrowLeft') this.prevStep();
            });
            document.addEventListener('touchmove', (e) => {
                const t = e.target;
                if (!(t && t.closest && (t.closest('[data-scroll]') || t.tagName === 'CANVAS'))) e.preventDefault();
            }, { passive: false });

            this.updateTimer();
                        setInterval(() => this.updateTimer(), 60000);
            this.prepareYT();
            this.buildCrossword();

            this.$watch('step', (val) => {
                this.$nextTick(() => this.fit());
                if (val === 2 && this.milestoneBadge && typeof confetti === 'function') confetti({ particleCount: 50, spread: 60, origin: { y: 0.6 } });
                if (val === 5 && !this.typingFinished) this.startTypingLetter();
                if (val === 6 && !this.voucherLocked) setTimeout(() => this.initScratch(this.selectedVoucher), 700);
            });

            const stage = document.getElementById('stage');
            if (stage && 'ResizeObserver' in window) new ResizeObserver(() => this.fit()).observe(stage);
            this.fit();
            this.runLoader();
        },

        onGlobalTouchStart(e) {
            if (e.target.tagName === 'CANVAS' || e.target.tagName === 'INPUT' || e.target.tagName === 'IFRAME') return;
            this.touchStartX = e.changedTouches[0].clientX; this.touchStartY = e.changedTouches[0].clientY;
        },
        onGlobalTouchEnd(e) {
            if (this.touchStartX === null || this.step === 0 || this.ttsRewardModal.open || this.photoModal.open) return;
            const dx = e.changedTouches[0].clientX - this.touchStartX, dy = e.changedTouches[0].clientY - this.touchStartY;
            this.touchStartX = null; this.touchStartY = null;
            if (Math.abs(dx) > 55 && Math.abs(dx) > Math.abs(dy) * 1.4) { if (dx < 0) this.nextStep(); else this.prevStep(); }
        },

        // mundur selalu boleh; maju hanya bila tidak ada lembar terkunci (teka-teki / kupon) di antara posisi sekarang dan tujuan
        goToStep(target) {
            if (this.step === 0 || target === this.step) return;
            if (target < this.step) { this.step = target; return; }
            for (let s = this.step; s < target; s++) if (this.isLockedAt(s)) return;
            this.step = Math.min(target, 7);
        },
        nextStep() { if (!this.nextLocked && this.step < 7) this.step++; },
        prevStep() { if (this.step > 1) this.step--; },
        enterStory() { this.step = 1; if (typeof confetti === 'function') confetti({ particleCount: 45, spread: 65, origin: { y: 0.7 } }); },

        // Musik: satu pemutar saja, dimuat saat pertama dibuka; menyembunyikan panel tidak menghentikan lagu
                get musicOn() { return this.cfg.musicType === 'youtube' ? this.ytPlaying : this.miniLoaded; },
        get musicBtnText() {
            if (this.cfg.musicType !== 'youtube') return this.miniLoaded ? '🎶 Lagu diputar (pemutar di atas)' : '▶ Putar Lagu';
            if (this.ytError) return '⚠️ Video tidak bisa diputar';
            return this.ytPlaying ? '⏸ Jeda Lagu' : '▶ Putar Lagu';
        },
        toggleMusic() {
            if (this.cfg.musicType === 'youtube') return this.ytToggle();
            this.showMiniPlayer = !this.showMiniPlayer; if (this.showMiniPlayer) this.miniLoaded = true;
        },
        playMusic() {
            if (this.cfg.musicType === 'youtube') { if (!this.ytPlaying) this.ytToggle(); return; }
            this.showMiniPlayer = true; this.miniLoaded = true;
        },
        // YouTube: pemutar disiapkan tersembunyi, hanya suaranya yang terdengar
        prepareYT() {
            if (!this.cfg.ytId) return;
            document.addEventListener('visibilitychange', () => {
                if (!ytp || !ytp.getPlayerState) return;
                if (document.hidden) { if (ytp.getPlayerState() === 1) { ytp._was = true; ytp.pauseVideo(); } }
                else if (ytp._was) { ytp._was = false; ytp.playVideo(); }
            });
            setTimeout(() => {
                const make = () => {
                    ytp = new YT.Player('yt-player', {
                        videoId: this.cfg.ytId, width: 240, height: 135,
                        playerVars: { playsinline: 1, controls: 0, loop: 1, playlist: this.cfg.ytId, rel: 0, origin: location.origin },
                        events: {
                            onReady: () => { this.ytReady = true; if (ytWant) ytp.playVideo(); },
                            onStateChange: (e) => { this.ytPlaying = e.data === 1; },
                            onError: () => { this.ytError = true; }
                        }
                    });
                };
                if (window.YT && YT.Player) make();
                else { window.onYouTubeIframeAPIReady = make; const s = document.createElement('script'); s.src = 'https://www.youtube.com/iframe_api'; document.head.appendChild(s); }
            }, 800);
        },
        ytToggle() {
            if (!ytp || !this.ytReady) { ytWant = true; return; }
            this.ytPlaying ? ytp.pauseVideo() : ytp.playVideo();
        },

        // Gaya tombol kupon: terpilih = merah (abu gelap bila hanya mengintip), kupon yang digosok diberi warna merah muda
        voucherPillStyle(i) {
            const sel = this.selectedVoucher === i, mine = this.voucherLocked && this.chosenVoucherIndex === i;
            if (sel) return 'color:#fff;transform:scale(1.06) rotate(-2deg);background:' + ((this.voucherLocked && !mine) ? '#6b5646' : 'var(--red)');
            return mine ? 'background:#f6c9c9;color:var(--red)' : 'background:#f2e6cf;color:var(--ink)';
        },

        setViewportHeight() {
            const h = window.visualViewport ? window.visualViewport.height : window.innerHeight;
            document.documentElement.style.setProperty('--app-h', h + 'px');
            window.scrollTo(0, 0);
            this.fit();
        },
        // Lembar acuan 360x600 diskalakan agar selalu pas di layar (HP maupun PC)
        fit() {
            const st = document.getElementById('stage'); if (!st) return;
            const s = Math.max(0.42, Math.min(st.clientWidth / 372, st.clientHeight / 612, 1.5));
            st.style.setProperty('--s', s.toFixed(3));
            document.documentElement.style.setProperty('--bw', (360 * s).toFixed(1) + 'px');
        },

        runLoader() {
            const start = performance.now(), MIN = 1500, MAX = 5000; let ready = false;
            const tasks = this.photos.slice(0, 8).map((p) => new Promise((r) => { const img = new Image(); img.onload = img.onerror = r; img.src = p.url; }));
            Promise.all(tasks).then(() => { ready = true; });
            const loop = () => {
                const t = performance.now() - start;
                const goal = (t >= MAX || (ready && t >= MIN)) ? 100 : Math.min(90, (t / MIN) * 90);
                this.progress += (goal - this.progress) * 0.14;
                if (goal === 100 && this.progress > 99.4) {
                    this.progress = 100;
                    setTimeout(() => { this.loading = false; this.$nextTick(() => this.fit()); }, 350);
                    return;
                }
                requestAnimationFrame(loop);
            };
            requestAnimationFrame(loop);
        },

        updateTimer() {
            const target = new Date(this.specialDate).getTime(); if (isNaN(target)) return;
            const now = Date.now(); this.isFutureDate = target > now;
            const diff = Math.abs(now - target);
            this.daysCount = Math.floor(diff / 86400000);
            this.hoursCount = Math.floor((diff / 3600000) % 24);
            this.minsCount = Math.floor((diff / 60000) % 60);
            this.milestoneBadge = '';
            if (!this.isFutureDate) {
                if (this.daysCount >= 365) this.milestoneBadge = `${Math.floor(this.daysCount / 365)} Tahun Bersama!`;
                else if (this.daysCount >= 100) this.milestoneBadge = `Milestone ${this.daysCount} Hari Spesial!`;
            }
        },

        openPhoto(i) { this.photoModal = { open: true, idx: i }; },
        closePhoto() { this.photoModal.open = false; },
        prevPhoto() { this.photoModal.idx = (this.photoModal.idx - 1 + this.photos.length) % this.photos.length; },
        nextPhoto() { this.photoModal.idx = (this.photoModal.idx + 1) % this.photos.length; },

        startTypingLetter() {
            if (this.typingInterval) clearInterval(this.typingInterval);
            this.displayedLetter = '';
            const chars = Array.from(this.fullLetter || ''); let i = 0; const box = document.getElementById('letter-box');
            this.typingInterval = setInterval(() => {
                if (i < chars.length) { this.displayedLetter += chars.slice(i, i + 2).join(''); i += 2; if (box) box.scrollTop = box.scrollHeight; }
                else this.finishTyping();
            }, 40);
        },
        finishTyping() {
            if (this.typingInterval) clearInterval(this.typingInterval);
            this.displayedLetter = this.fullLetter; this.typingFinished = true;
        },

        // Pilih kupon: sebelum digosok = pindah kupon yang akan digosok; sesudah digosok = hanya mengintip isi kupon lain
        selectVoucherTab(index) {
            this.selectedVoucher = index;
            if (!this.voucherLocked) setTimeout(() => this.initScratch(index), 150);
        },
        initScratch(index) {
            if (this.voucherLocked) return;
            const canvas = document.getElementById('scratch-canvas-' + index);
            if (!canvas || (canvas.dataset.owner === String(index) && canvas.dataset.ready)) return;
            const w = canvas.offsetWidth, h = canvas.offsetHeight; if (!w || !h) return;
            canvas.dataset.owner = String(index); canvas.dataset.ready = '1';
            const sc = parseFloat(getComputedStyle(document.getElementById('stage')).getPropertyValue('--s')) || 1;
            const dpr = Math.min(2.5, (window.devicePixelRatio || 1) * Math.max(1, sc));
            canvas.width = w * dpr; canvas.height = h * dpr;
            const ctx = canvas.getContext('2d', { willReadFrequently: true });
            ctx.scale(dpr, dpr);
            ctx.fillStyle = '#C4B5A5'; ctx.fillRect(0, 0, w, h);
            ctx.fillStyle = 'rgba(255,255,255,.18)'; for (let x = 0; x < w; x += 14) ctx.fillRect(x, 0, 6, h);
            ctx.fillStyle = '#2C221E'; ctx.font = '600 14px "Plus Jakarta Sans", sans-serif'; ctx.textAlign = 'center';
            ctx.fillText('✨ Gosok Kupon #' + (index + 1) + ' ✨', w / 2, h / 2 + 5);

            let isDrawing = false, last = null, lastCheck = 0;
            const getPos = (e) => { const r = canvas.getBoundingClientRect(); return { x: (e.clientX - r.left) * (r.width ? w / r.width : 1), y: (e.clientY - r.top) * (r.height ? h / r.height : 1) }; };
            const progress = () => {
                const data = ctx.getImageData(0, 0, canvas.width, canvas.height).data; let t = 0, n = 0;
                for (let i = 3; i < data.length; i += 16) { n++; if (data[i] === 0) t++; }
                return n ? t / n : 0;
            };
            const scratch = (p) => {
                if (this.voucherLocked) return;
                ctx.globalCompositeOperation = 'destination-out'; ctx.lineCap = 'round'; ctx.lineJoin = 'round'; ctx.lineWidth = 40;
                ctx.beginPath(); ctx.moveTo(last ? last.x : p.x, last ? last.y : p.y); ctx.lineTo(p.x, p.y); ctx.stroke(); last = p;
                const now = performance.now(); if (now - lastCheck < 120) return; lastCheck = now;
                if (progress() >= 0.70 && !this.voucherLocked) {
                    this.voucherLocked = true; this.chosenVoucherIndex = index;
                    ctx.setTransform(1, 0, 0, 1, 0, 0); ctx.clearRect(0, 0, canvas.width, canvas.height);
                    if (typeof confetti === 'function') confetti({ particleCount: 90, spread: 70, origin: { y: 0.65 } });
                }
            };
            canvas.onpointerdown = (e) => { e.preventDefault(); isDrawing = true; last = null; try { canvas.setPointerCapture(e.pointerId); } catch (_) {} scratch(getPos(e)); };
            canvas.onpointermove = (e) => { if (!isDrawing) return; e.preventDefault(); scratch(getPos(e)); };
            const stop = () => { isDrawing = false; last = null; };
            canvas.onpointerup = stop; canvas.onpointercancel = stop; canvas.onpointerleave = stop;
        },

        waLink() {
            if (!this.waNumber) return '#';
            const v = this.vouchers[this.chosenVoucherIndex] || { title: '' };
            const msg = `Halo ${this.cfg.sender}, aku sudah membaca scrapbook-nya dan mendapat hadiah kupon: ${v.title} (Berlaku s/d ${this.voucherExpiry}). Mau klaim ya! 🌻`;
            return 'https://wa.me/' + this.waNumber + '?text=' + encodeURIComponent(msg);
        },

        // html2canvas dimuat hanya saat tombol "Simpan Gambar Kupon" ditekan
        loadH2C() {
            return new Promise((res, rej) => {
                if (typeof html2canvas === 'function') return res();
                const s = document.createElement('script');
                s.src = 'https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js';
                s.onload = res; s.onerror = rej; document.head.appendChild(s);
            });
        },
        downloadVoucherImage() { this.loadH2C().then(() => this._renderVoucher()).catch(() => {}); },
        _renderVoucher() {
            const card = document.getElementById('voucher-ticket-card');
            if (!card || typeof html2canvas !== 'function') return;
            html2canvas(card, {
                scale: 3, backgroundColor: null, useCORS: true,
                onclone: (doc) => {
                    const st = doc.getElementById('stage'); if (st) st.style.setProperty('--s', '1');
                    const c = doc.getElementById('voucher-ticket-card'); if (c) c.style.transform = 'none';
                }
            }).then((canvas) => {
                const save = () => { const link = document.createElement('a'); link.download = 'Kupon-Scrapbook.png'; link.href = canvas.toDataURL('image/png'); link.click(); };
                // HP: coba berbagi sebagai file dulu; gagal / tidak didukung -> unduh biasa
                canvas.toBlob(async (blob) => {
                    if (blob && navigator.canShare) {
                        const f = new File([blob], 'Kupon-Scrapbook.png', { type: 'image/png' });
                        try { if (navigator.canShare({ files: [f] })) { await navigator.share({ files: [f], title: 'Kupon Scrapbook' }); return; } }
                        catch (e) { if (e && e.name === 'AbortError') return; }
                    }
                    save();
                }, 'image/png');
            }).catch(() => {});
        },

        // =====================================================================
        //  LEMBAR 4 — TEKA-TEKI + TEMPELAN
        // =====================================================================
        skipTts() {
            this.ttsSolved = true;
            if (typeof confetti === 'function') confetti({ particleCount: 50, spread: 60, origin: { y: 0.6 } });
            this.step = 5;
        },
        // ukuran kotak: kotak teka-teki harus muat di area 316 x 206 (acuan 360x600)
        calcCell() {
            const gap = 2;
            const byW = Math.floor((316 - gap * (this.gridCols - 1)) / this.gridCols);
            const byH = Math.floor((206 - gap * (this.gridRows - 1)) / this.gridRows);
            this.cellSize = Math.max(16, Math.min(36, byW, byH));
        },

        // --- pembantu kata & kotak ---
        wordCells(w) {
            const out = [];
            for (let k = 0; k < w.answer.length; k++) {
                const r = w.row + (w.dir === 'V' ? k : 0), c = w.col + (w.dir === 'H' ? k : 0);
                const cell = this.gridCells[r * this.gridCols + c];
                if (cell) out.push(cell);
            }
            return out;
        },
        wordsAt(idx) {
            const cell = this.gridCells[idx]; if (!cell) return [];
            return this.placedWords.filter(w => w.dir === 'H'
                ? (cell.r === w.row && cell.c >= w.col && cell.c < w.col + w.answer.length)
                : (cell.c === w.col && cell.r >= w.row && cell.r < w.row + w.answer.length));
        },
        inActive(idx) {
            const w = this.placedWords[this.activeWord];
            return !!w && this.wordCells(w).some(c => c.idx === idx);
        },
        isWordComplete(w) {
            const cs = this.wordCells(w);
            return cs.length === w.answer.length && cs.every(c => (c.userInput || '').toUpperCase() === c.letter);
        },
        focusCellEl(idx) { const el = document.getElementById('tts-input-' + idx); if (el) el.focus(); },

        // --- fokus: pilih kata aktif dari kotak yang disentuh ---
        setActiveFromCell(idx) {
            const ws = this.wordsAt(idx); if (!ws.length) return;
            const w = ws.find(x => x.dir === this.typeDir && !x.celebrated) || ws.find(x => !x.celebrated) || ws[0];
            this.activeWord = this.placedWords.indexOf(w); this.typeDir = w.dir;
        },
        onCellFocus(idx, ev) {
            if (ev && ev.target && ev.target.select) ev.target.select();
            this.setActiveFromCell(idx);
        },
        // ketuk kotak silang yang sama sekali lagi = ganti arah (mendatar <-> menurun)
        onCellClick(idx) {
            const ws = this.wordsAt(idx).filter(x => !x.celebrated);
            if (ws.length > 1 && this.curCell === idx) this.typeDir = this.typeDir === 'H' ? 'V' : 'H';
            this.curCell = idx; this.setActiveFromCell(idx);
        },
        focusWord(i) {
            const w = this.placedWords[i]; if (!w) return;
            this.activeWord = i; this.typeDir = w.dir;
            if (w.celebrated) return;
            const cs = this.wordCells(w), t = cs.find(c => !c.locked && !c.userInput) || cs.find(c => !c.locked) || cs[0];
            if (t) this.focusCellEl(t.idx);
        },
        // pindah kotak di dalam kata yang sedang diisi (d = +1 maju, -1 mundur), melewati kotak yang sudah terkunci
        stepInWord(idx, d) {
            let w = this.placedWords[this.activeWord];
            if (!w || !this.wordCells(w).some(c => c.idx === idx)) w = this.wordsAt(idx)[0];
            if (!w) return;
            const cs = this.wordCells(w); let p = cs.findIndex(c => c.idx === idx) + d;
            while (cs[p] && cs[p].locked) p += d;
            if (cs[p]) this.focusCellEl(cs[p].idx);
        },

        // --- mengetik ---
        onTtsInput(idx) {
            const cell = this.gridCells[idx]; if (!cell || cell.locked) return;
            cell.userInput = (cell.userInput || '').toUpperCase().replace(/[^A-Z0-9]/g, '').slice(-1);
            const solved = this.checkWords(idx);
            if (cell.userInput && !solved) this.stepInWord(idx, 1);
        },
        handleKeyDown(e, idx) {
            const cell = this.gridCells[idx], cols = this.gridCols;
            const move = (dr, dc, dir) => {
                e.preventDefault();
                let r = cell.r + dr, c = cell.c + dc;
                while (r >= 0 && r < this.gridRows && c >= 0 && c < cols) {
                    const t = this.gridCells[r * cols + c];
                    if (t.active) { this.typeDir = dir; this.focusCellEl(t.idx); return; }
                    r += dr; c += dc;
                }
            };
            if (e.key === 'ArrowRight') move(0, 1, 'H');
            else if (e.key === 'ArrowLeft') move(0, -1, 'H');
            else if (e.key === 'ArrowDown') move(1, 0, 'V');
            else if (e.key === 'ArrowUp') move(-1, 0, 'V');
            else if (e.key === 'Backspace' && !cell.userInput) {
                e.preventDefault();
                const w = this.placedWords[this.activeWord]; if (!w) return;
                const cs = this.wordCells(w); let p = cs.findIndex(c => c.idx === idx) - 1;
                while (cs[p] && cs[p].locked) p--;
                if (cs[p]) { cs[p].userInput = ''; this.focusCellEl(cs[p].idx); }
            }
        },

        // --- memeriksa jawaban: benar -> ditempel; penuh tapi salah -> bergetar merah ---
        checkWords(idx) {
            let any = false;
            for (const w of this.wordsAt(idx)) {
                if (w.celebrated) continue;
                if (this.isWordComplete(w)) { this.solveWord(w); any = true; }
                else if (this.wordCells(w).every(c => c.userInput)) this.flashBad(w);
            }
            return any;
        },
        flashBad(w) {
            const cs = this.wordCells(w).filter(c => !c.locked);
            cs.forEach(c => { c.bad = true; });
            try { if (navigator.vibrate) navigator.vibrate(40); } catch (_) {}
            setTimeout(() => cs.forEach(c => { c.bad = false; }), 500);
        },
        solveWord(w) {
            w.celebrated = true;
            this.solvedOrder.push(this.placedWords.indexOf(w));     // urutan tempel: pertama benar -> slot pertama
            this.wordCells(w).forEach(c => { c.locked = true; c.bad = false; });
            try { if (navigator.vibrate) navigator.vibrate([20, 40, 30]); } catch (_) {}
            if (document.activeElement && document.activeElement.blur) document.activeElement.blur();
            const nxt = this.placedWords.findIndex(x => !x.celebrated);
            if (nxt >= 0) { this.activeWord = nxt; this.typeDir = this.placedWords[nxt].dir; }
            const done = this.allWordsDone;
            if (typeof confetti === 'function') confetti({ particleCount: done ? 120 : 40, spread: done ? 85 : 55, origin: { y: 0.6 } });
            if (done) this.ttsSolved = true;
        },

        // --- melihat tempelan secara lengkap (hanya saat diketuk) ---
        openReward(i) {
            const w = this.placedWords[i]; if (!w) return;
            this.ttsRewardModal = { open: true, word: w.answer, photo: w.reward_photo, text: w.reward_text };
        },
        closeTtsReward() { this.ttsRewardModal.open = false; },

        // --- penyusun kotak teka-teki ---
        // kata ke-1 mendatar di tengah; kata berikutnya menyilang kata yang sudah ada (tidak menempel di sampingnya);
        // kata tanpa huruf yang cocok ditaruh di bawah susunan (tidak pernah hilang)
        buildCrossword() {
            const words = (this.rawCrossword || []).map(w => ({
                clue: w.clue || '', answer: (w.answer || '').toUpperCase().replace(/[^A-Z0-9]/g, ''),
                reward_photo: w.reward_photo || null, reward_text: w.reward_text || '', celebrated: false
            })).filter(w => w.answer.length > 0).slice(0, 8);

            this.solvedOrder = []; this.activeWord = 0; this.typeDir = 'H'; this.curCell = -1;
            const N = 48, mid = 22, board = Array.from({ length: N }, () => Array(N).fill(null)), placed = [];
            const put = (item, r, c, dir) => {
                for (let k = 0; k < item.answer.length; k++) {
                    const rr = dir === 'V' ? r + k : r, cc = dir === 'H' ? c + k : c;
                    if (!board[rr][cc]) board[rr][cc] = { letter: item.answer[k], dirs: {} };
                    board[rr][cc].dirs[dir] = true;
                }
                placed.push({ ...item, row: r, col: c, dir });
            };

            words.forEach((item, index) => {
                const word = item.answer;
                if (index === 0) { put(item, mid, Math.max(1, mid - Math.floor(word.length / 2)), 'H'); return; }
                let done = false;
                outer:
                for (const p of placed) {
                    for (let i = 0; i < p.answer.length; i++) {
                        for (let j = 0; j < word.length; j++) {
                            if (p.answer[i] !== word[j]) continue;
                            const dir = p.dir === 'H' ? 'V' : 'H';
                            const r = dir === 'V' ? p.row - j : p.row + i, c = dir === 'V' ? p.col + i : p.col - j;
                            if (this.canPlace(board, word, r, c, dir, N, true)) { put(item, r, c, dir); done = true; break outer; }
                        }
                    }
                }
                if (!done) {
                    let maxR = 0, minC = N;
                    placed.forEach(p => { maxR = Math.max(maxR, p.dir === 'V' ? p.row + p.answer.length - 1 : p.row); minC = Math.min(minC, p.col); });
                    put(item, Math.min(N - 2, maxR + 2), Math.max(1, Math.min(minC, N - word.length - 1)), 'H');
                }
            });

            if (!placed.length) { this.gridCells = []; this.placedWords = []; this.ttsSolved = true; return; }

            let minR = N, maxR = 0, minC = N, maxC = 0;
            placed.forEach(p => {
                const er = p.dir === 'V' ? p.row + p.answer.length - 1 : p.row, ec = p.dir === 'H' ? p.col + p.answer.length - 1 : p.col;
                minR = Math.min(minR, p.row); maxR = Math.max(maxR, er); minC = Math.min(minC, p.col); maxC = Math.max(maxC, ec);
            });
            this.gridRows = maxR - minR + 1; this.gridCols = maxC - minC + 1;

            // penomoran mengikuti urutan baca (atas ke bawah, kiri ke kanan); dua kata yang mulai di kotak yang sama berbagi nomor
            const starts = [];
            placed.forEach(p => { const k = (p.row - minR) + '_' + (p.col - minC); if (!starts.includes(k)) starts.push(k); });
            starts.sort((a, b) => { const x = a.split('_').map(Number), y = b.split('_').map(Number); return x[0] - y[0] || x[1] - y[1]; });
            this.placedWords = placed.map(p => ({ ...p, row: p.row - minR, col: p.col - minC, number: starts.indexOf((p.row - minR) + '_' + (p.col - minC)) + 1 }))
                .sort((a, b) => a.number - b.number || (a.dir === 'H' ? -1 : 1));

            const cells = [];
            for (let r = 0; r < this.gridRows; r++) for (let c = 0; c < this.gridCols; c++) {
                const b = board[r + minR][c + minC], sw = this.placedWords.find(p => p.row === r && p.col === c);
                cells.push({ idx: cells.length, active: !!b, letter: b ? b.letter : '', userInput: '', number: sw ? sw.number : null, r, c, locked: false, bad: false });
            }
            this.gridCells = cells;
            this.ttsSolved = false;
            this.calcCell();
        },
        // syarat penempatan: dalam papan, tidak menyambung ke huruf lain di ujungnya, tidak menempel di samping kata lain,
        // huruf yang bersilangan harus sama (dan berlawanan arah)
        canPlace(board, word, r, c, dir, N, needCross) {
            const dr = dir === 'V' ? 1 : 0, dc = dir === 'H' ? 1 : 0;
            if (r < 1 || c < 1 || r + dr * (word.length - 1) >= N - 1 || c + dc * (word.length - 1) >= N - 1) return false;
            const at = (rr, cc) => board[rr] && board[rr][cc];
            if (at(r - dr, c - dc) || at(r + dr * word.length, c + dc * word.length)) return false;
            let cross = 0;
            for (let i = 0; i < word.length; i++) {
                const rr = r + dr * i, cc = c + dc * i, cell = at(rr, cc);
                if (cell) { if (cell.letter !== word[i] || cell.dirs[dir]) return false; cross++; }
                else if (dir === 'H') { if (at(rr - 1, cc) || at(rr + 1, cc)) return false; }
                else { if (at(rr, cc - 1) || at(rr, cc + 1)) return false; }
            }
            return needCross ? cross > 0 : true;
        },
    }
}
</script>
</body>
</html>