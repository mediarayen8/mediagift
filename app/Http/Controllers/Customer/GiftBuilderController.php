<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\GeneratedWebsite;
use App\Models\Template;
use App\Models\WebsitePersonalization;
use App\Services\GiftSnapshotService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Pembuat kado. Form pengisian TIAP TEMPLATE berbeda, dibangun dari templates.form_schema.
 *
 * Contoh satu field di form_schema:
 *   {"field":"clues","label":"Petunjuk","type":"repeater","required":true,"min":3,"max":5}
 *   {"field":"recap_photos","label":"Foto Recap","type":"file","multiple":true,"max_files":6,"max":2048}
 *
 * Tipe: text, textarea, number, date, datetime-local, url, email, color,
 *       select, radio, checkbox (pakai "options"), file (gambar), repeater (daftar teks)
 * Opsi umum: label, required, placeholder, help, default, min, max
 *   (max: text/textarea = karakter, number = nilai, file = KB, repeater = jumlah item)
 * Khusus file: multiple (boleh banyak foto) dan max_files (jumlah foto maksimal).
 */
class GiftBuilderController extends Controller
{
    private const DEFAULT_SONG = 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3';
    private const MAX_PHOTOS   = 6;
    private const PREFIX       = 'custom_fields';
    private const FIELD_TYPES  = [
        'text', 'textarea', 'number', 'date', 'datetime-local', 'url', 'email', 'color',
        'select', 'radio', 'checkbox', 'file', 'repeater',
    ];

    // Menampilkan halaman formulir pembuatan kado berdasarkan template
    public function create($slug)
    {
        $template = Template::with(['packages'])->where('slug', $slug)->where('is_active', true)->firstOrFail();

        // Field khusus template (dirender oleh resources/views/customer/gift-builder.blade.php)
        $fields = $this->fieldsFor($template);

        return view('customer.gift-builder', compact('template', 'fields'));
    }

    // Menyimpan data formulir personalisasi ke database
    public function store(Request $request, $slug)
    {
        $template = Template::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $fields   = $this->fieldsFor($template);

        // 08xxxx atau 8xxxx otomatis menjadi 628xxxx sebelum divalidasi
        $request->merge(['whatsapp_number' => $this->normalizeWhatsapp($request->input('whatsapp_number'))]);

        // Validasi: aturan inti + aturan field khusus template (berbeda untuk tiap template)
        $request->validate(
            array_merge([
                'recipient_name'  => 'required|string|max:100',
                'sender_name'     => 'required|string|max:100',
                'gift_title'      => 'nullable|string|max:255',
                'message_content' => 'required|string|max:5000',
                'whatsapp_number' => ['required', 'regex:/^62\d{8,13}$/'],
                'photos'          => 'nullable|array|max:' . self::MAX_PHOTOS,
                'photos.*'        => 'image|mimes:jpeg,png,jpg,webp|max:2048',
            ], $this->fieldRules($fields)),
            [
                'whatsapp_number.regex' => 'Nomor WhatsApp tidak valid. Contoh: 6281234567890.',
                'photos.max'            => 'Maksimal ' . self::MAX_PHOTOS . ' foto.',
            ],
            array_merge([
                'recipient_name'  => 'Nama penerima',
                'sender_name'     => 'Nama pengirim',
                'gift_title'      => 'Judul kado',
                'message_content' => 'Isi pesan',
                'whatsapp_number' => 'Nomor WhatsApp',
            ], $this->fieldAttributes($fields))
        );

        $photoPaths   = [];
        $customFields = [];

        try {
            // Proses unggah foto kenangan
            if ($request->hasFile('photos')) {
                foreach ($request->file('photos') as $photo) {
                    $photoPaths[] = $photo->store('gift-photos', 'public');
                }
            }

            // Nilai field khusus template. Hanya field yang ada di form_schema yang diambil,
            // jadi input tambahan dari luar form diabaikan. File (jika ada) ikut diunggah.
            $customFields = $this->collectFields($request, $fields);

            // Cek ulang jumlah item repeater SETELAH item kosong dibuang
            $this->assertRepeaterCounts($fields, $customFields);

            $generatedWebsite = DB::transaction(function () use ($request, $template, $fields, $photoPaths, $customFields) {
                // 1. Data website utama terikat ke user yang sedang login
                $website = GeneratedWebsite::create([
                    'user_id'     => Auth::id(),
                    'template_id' => $template->id,
                    'slug'        => $this->uniqueSlug($request->recipient_name),
                    'status'      => 'draft',
                ]);

                // Salinan bentuk form saat kado dibuat (butuh migration prepare_dynamic_forms).
                // Dilewati otomatis bila kolomnya belum ada.
                if (Schema::hasColumn('generated_websites', 'form_snapshot')) {
                    DB::table('generated_websites')->where('id', $website->id)->update([
                        'form_snapshot' => json_encode($fields, JSON_UNESCAPED_UNICODE),
                    ]);
                }

                // 2. Konfigurasi komponen. Lagu bisa dipilih lewat field "song_url" di form_schema,
                //    jika tidak ada dipakai lagu bawaan.
                $componentConfigs = [
                    'whatsapp_number' => $request->whatsapp_number,
                    'sections' => [
                        'music' => ['song_url' => ($customFields['song_url'] ?? null) ?: self::DEFAULT_SONG],
                    ],
                    'custom_fields' => $customFields,
                ];

                // 3. Detail personalisasi teks, galeri, dan konfigurasi dinamis
                WebsitePersonalization::create([
                    'generated_website_id' => $website->id,
                    'gift_title'           => $request->gift_title ?: 'Special Gift For You',
                    'sender_name'          => $request->sender_name,
                    'recipient_name'       => $request->recipient_name,
                    'message_content'      => $request->message_content,
                    'media_gallery'        => $photoPaths,
                    'component_configs'    => $componentConfigs,
                ]);

                // 4. Catat input customer sebagai revisi 1 (immutable + hash)
                app(GiftSnapshotService::class)->record(
                    $website->id,
                    $this->buildSnapshotPayload($request, $template, $fields, $photoPaths, $customFields),
                    Auth::id()
                );

                return $website;
            });
        } catch (\Throwable $e) {
            // Hapus file yang sudah terlanjur diunggah supaya tidak jadi file yatim
            $orphans = array_merge($photoPaths, $this->extractFilePaths($fields, $customFields));
            if ($orphans) {
                Storage::disk('public')->delete($orphans);
            }
            throw $e;
        }

        // Arahkan pembeli ke halaman Checkout pembayaran
        return redirect()->route('gift.preview', $generatedWebsite->slug)
    ->with('success', 'Kado berhasil dibuat! Periksa pratinjaunya dulu. Kalau sudah sesuai, lanjut ke pembayaran.');
    }

    // =====================================================================
    //  SNAPSHOT & PENGECEKAN TAMBAHAN
    // =====================================================================

    /** Jumlah item repeater harus memenuhi min/max setelah item kosong dibuang. */
    private function assertRepeaterCounts(array $fields, array $values): void
    {
        $errors = [];

        foreach ($fields as $f) {
            if ($f['type'] !== 'repeater') {
                continue;
            }

            $count = count($values[$f['field']] ?? []);
            $min   = $f['min'] ?? ($f['required'] ? 1 : 0);

            // Repeater opsional yang dikosongkan seluruhnya tidak dianggap salah
            if ($count < $min && ($f['required'] || $count > 0)) {
                $errors[$f['key']] = "{$f['label']}: isi minimal {$min} baris yang tidak kosong.";
            }

            if ($f['max'] !== null && $count > $f['max']) {
                $errors[$f['key']] = "{$f['label']}: maksimal {$f['max']} baris.";
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** Path file hasil unggahan dari field bertipe file. */
    private function extractFilePaths(array $fields, array $values): array
    {
        $paths = [];

        foreach ($fields as $f) {
            if ($f['type'] === 'file' && ! empty($values[$f['field']])) {
                $paths = array_merge($paths, Arr::wrap($values[$f['field']]));
            }
        }

        return array_values(array_filter($paths));
    }

    /** Satu payload yang mewakili semua yang customer isi, termasuk hash isi file. */
    private function buildSnapshotPayload(Request $request, Template $template, array $fields, array $photoPaths, array $customFields): array
    {
        $hashFiles = function (array $paths): array {
            return array_map(fn ($p) => [
                'path'   => $p,
                'sha256' => Storage::disk('public')->exists($p)
                    ? hash_file('sha256', Storage::disk('public')->path($p))
                    : null,
            ], $paths);
        };

        // Ganti path file di custom_fields dengan {path, sha256}
        $fieldsOut = $customFields;
        foreach ($fields as $f) {
            if ($f['type'] === 'file' && ! empty($customFields[$f['field']])) {
                $fieldsOut[$f['field']] = $f['multiple']
                    ? $hashFiles(Arr::wrap($customFields[$f['field']]))
                    : $hashFiles([$customFields[$f['field']]])[0];
            }
        }

        return [
            'template_id'     => $template->id,
            'template_slug'   => $template->slug,
            'recipient_name'  => $request->recipient_name,
            'sender_name'     => $request->sender_name,
            'gift_title'      => $request->gift_title ?: 'Special Gift For You',
            'message_content' => $request->message_content,
            'whatsapp_number' => $request->whatsapp_number,
            'photos'          => $hashFiles($photoPaths),
            'custom_fields'   => $fieldsOut,
        ];
    }

    // =====================================================================
    //  FORM DINAMIS: baca form_schema -> field, validasi, dan pengambilan nilai
    // =====================================================================

    /** Field template yang sudah dinormalisasi (nama ganda / tidak valid dilewati). */
    private function fieldsFor(Template $template): array
    {
        $schema = $template->form_schema;

        if (is_string($schema)) {
            $schema = json_decode($schema, true);
        }

        $fields = [];

        foreach (is_array($schema) ? $schema : [] as $raw) {
            $field = $this->normalizeField($raw);

            if ($field !== null && ! isset($fields[$field['field']])) {
                $fields[$field['field']] = $field;
            }
        }

        return array_values($fields);
    }

    private function normalizeField(mixed $raw): ?array
    {
        if (! is_array($raw)) {
            return null;
        }

        $name = $raw['field'] ?? null;

        if (! is_string($name) || ! preg_match('/^[a-z][a-z0-9_]*$/i', $name)) {
            return null;
        }

        $type      = in_array($raw['type'] ?? 'text', self::FIELD_TYPES, true) ? $raw['type'] : 'text';
        $isFile    = $type === 'file';
        $multiFile = $isFile && (bool) ($raw['multiple'] ?? false);               // banyak foto dalam satu field
        $multiple  = in_array($type, ['checkbox', 'repeater'], true) || $multiFile;

        return [
            'field'       => $name,
            'key'         => self::PREFIX . ".{$name}",                            // validasi & old()
            // Untuk file, "[]" ditambahkan oleh view (sesuai flag "multiple"), jadi tidak ditambah di sini.
            'name'        => self::PREFIX . "[{$name}]" . (($multiple && ! $isFile) ? '[]' : ''),
            'label'       => $raw['label'] ?? Str::headline($name),
            'type'        => $type,
            'multiple'    => $multiple,
            'required'    => (bool) ($raw['required'] ?? false),
            'placeholder' => $raw['placeholder'] ?? null,
            'help'        => $raw['help'] ?? null,
            'default'     => $raw['default'] ?? null,
            'options'     => $this->normalizeOptions($raw['options'] ?? []),
            'min'         => isset($raw['min']) && is_numeric($raw['min']) ? $raw['min'] + 0 : null,
            'max'         => isset($raw['max']) && is_numeric($raw['max']) ? $raw['max'] + 0 : null,
            'max_files'   => $multiFile ? max(1, (int) ($raw['max_files'] ?? self::MAX_PHOTOS)) : null,
        ];
    }

    /** Menerima ["A","B"], {"a":"Label A"}, atau [{"value":"a","label":"Label A"}]. */
    private function normalizeOptions(mixed $options): array
    {
        $result = [];

        foreach ((array) $options as $k => $opt) {
            if (is_array($opt)) {
                if (isset($opt['value'])) {
                    $result[(string) $opt['value']] = (string) ($opt['label'] ?? $opt['value']);
                }
            } elseif (is_int($k)) {
                $result[(string) $opt] = (string) $opt;
            } else {
                $result[(string) $k] = (string) $opt;
            }
        }

        return $result;
    }

    private function fieldRules(array $fields): array
    {
        $rules = [];

        foreach ($fields as $f) {
            $key      = $f['key'];
            $presence = $f['required'] ? 'required' : 'nullable';

            switch ($f['type']) {
                case 'textarea':
                    $rules[$key] = [$presence, 'string', 'max:' . ($f['max'] ?? 2000)];
                    break;

                case 'number':
                    $r = [$presence, 'numeric'];
                    if ($f['min'] !== null) {
                        $r[] = 'min:' . $f['min'];
                    }
                    if ($f['max'] !== null) {
                        $r[] = 'max:' . $f['max'];
                    }
                    $rules[$key] = $r;
                    break;

                case 'date':
                case 'datetime-local':
                    $rules[$key] = [$presence, 'date'];
                    break;

                case 'url':
                    $rules[$key] = [$presence, 'url', 'max:500'];
                    break;

                case 'email':
                    $rules[$key] = [$presence, 'email', 'max:255'];
                    break;

                case 'color':
                    $rules[$key] = [$presence, 'regex:/^#[0-9a-fA-F]{6}$/'];
                    break;

                case 'select':
                case 'radio':
                    $rules[$key] = [$presence, Rule::in(array_keys($f['options']))];
                    break;

                case 'checkbox':
                    $rules[$key]        = [$presence, 'array'];
                    $rules[$key . '.*'] = [Rule::in(array_keys($f['options']))];
                    break;

                case 'file':
                    $kb = $f['max'] ?? 2048;

                    if ($f['multiple']) {
                        // Banyak foto: field berupa array, tiap itemnya harus gambar
                        $rules[$key]        = [$presence, 'array', 'max:' . ($f['max_files'] ?? self::MAX_PHOTOS)];
                        $rules[$key . '.*'] = ['file', 'image', 'mimes:jpeg,png,jpg,webp', 'max:' . $kb];
                    } else {
                        $rules[$key] = [$presence, 'file', 'image', 'mimes:jpeg,png,jpg,webp', 'max:' . $kb];
                    }
                    break;

                case 'repeater':
                    $rules[$key] = [
                        $presence, 'array',
                        'min:' . ($f['min'] ?? ($f['required'] ? 1 : 0)),
                        'max:' . ($f['max'] ?? 10),
                    ];
                    // Cek apakah repeater berisi array multidimensi (misal untuk TTS: clue & answer) atau teks biasa
                    $rules[$key . '.*'] = ['nullable'];
                    break;

                default: // text
                    $rules[$key] = [$presence, 'string', 'max:' . ($f['max'] ?? 255)];
            }
        }

        return $rules;
    }

    private function fieldAttributes(array $fields): array
    {
        $attributes = [];

        foreach ($fields as $f) {
            $attributes[$f['key']] = $f['label'];

            if ($f['multiple']) {
                $attributes[$f['key'] . '.*'] = $f['label'];
            }
        }

        return $attributes;
    }

    /** Ambil nilai hanya untuk field yang ada di schema. File disimpan ke disk "public". */
    private function collectFields(Request $request, array $fields): array
    {
        $values = [];

        foreach ($fields as $f) {
            $name = $f['field'];
            $key  = $f['key'];

            if ($f['type'] === 'file') {
                $files = $request->file($key);   // satu UploadedFile, array UploadedFile, atau null

                if ($f['multiple']) {
                    // Daftar path, urut sesuai pilihan pengguna
                    $values[$name] = collect(Arr::wrap($files))
                        ->filter()
                        ->map(fn ($file) => $file->store('gift-files', 'public'))
                        ->values()
                        ->all();
                } else {
                    $values[$name] = $files ? $files->store('gift-files', 'public') : null;
                }
                continue;
            }

            $value = $request->input($key);

            if ($f['multiple']) {
                // Jika berupa array multidimensi (seperti TTS: [{clue, answer}, ...])
                if (is_array($value) && count($value) > 0 && is_array(reset($value))) {
                    $cleanedArray = [];
                    foreach ($value as $item) {
                        $filteredItem = [];
                        foreach ($item as $subKey => $subVal) {
                            $filteredItem[$subKey] = is_string($subVal) ? trim($subVal) : $subVal;
                        }
                        // Pastikan tidak memasukkan baris yang kosong melompong
                        if (! empty(array_filter($filteredItem))) {
                            $cleanedArray[] = $filteredItem;
                        }
                    }
                    $values[$name] = $cleanedArray;
                } else {
                    // Repeater teks biasa 1 dimensi
                    $values[$name] = array_values(array_filter(
                        (array) $value,
                        fn ($v) => $v !== null && trim((string) $v) !== ''
                    ));
                }
                continue;
            }

            if ($f['type'] === 'number') {
                $values[$name] = is_numeric($value) ? $value + 0 : null;
                continue;
            }

            $value         = is_string($value) ? trim($value) : $value;
            $values[$name] = ($value === '' || $value === null) ? null : $value;
        }

        return $values;
    }

    // =====================================================================

    private function normalizeWhatsapp(?string $number): string
    {
        $digits = preg_replace('/\D/', '', (string) $number);

        if (Str::startsWith($digits, '0')) {
            return '62' . substr($digits, 1);
        }
        if (Str::startsWith($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    // Slug unik, contoh: dita-k4ff9d (tidak akan menabrak kolom slug yang bersifat unik)
    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'kado';

        do {
            $slug = $base . '-' . Str::lower(Str::random(6));
        } while (GeneratedWebsite::where('slug', $slug)->exists());

        return $slug;
    }
    
}