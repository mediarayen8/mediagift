<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GeneratedWebsite;
use App\Models\Template;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class GeneratedWebsiteController extends Controller
{
    private const STATUSES = ['draft', 'published', 'suspended', 'expired'];

    public function index(Request $request)
    {
        $status     = $request->query('status');
        $search     = trim((string) $request->query('q'));
        $templateId = $request->query('template_id');
        $expiring   = $request->boolean('expiring');

        $websites = GeneratedWebsite::query()
            ->with([
                'user:id,name,email',
                'template:id,title',
                'order:id,generated_website_id,order_number,status,total_amount',
                'personalization:id,generated_website_id,sender_name,recipient_name,gift_title',
            ])
            ->when($status === 'published', fn ($q) => $q->where('status', 'published')
                ->where(fn ($q) => $q->whereNull('expired_at')->orWhere('expired_at', '>=', now())))
            ->when($status === 'expired', fn ($q) => $q->where(fn ($q) => $q
                ->where('status', 'expired')
                ->orWhere(fn ($q) => $q->where('status', 'published')->where('expired_at', '<', now()))))
            ->when(in_array($status, ['draft', 'suspended'], true), fn ($q) => $q->where('status', $status))
            ->when($templateId, fn ($q) => $q->where('template_id', $templateId))
            ->when($expiring, fn ($q) => $q->expiringSoon())
            ->when($search !== '', function ($q) use ($search) {
                $like = '%' . addcslashes($search, '%_\\') . '%';
                $q->where(function ($q) use ($like) {
                    $q->where('slug', 'like', $like)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like)->orWhere('email', 'like', $like))
                        ->orWhereHas('personalization', fn ($p) => $p
                            ->where('recipient_name', 'like', $like)
                            ->orWhere('sender_name', 'like', $like)
                            ->orWhere('gift_title', 'like', $like));
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $now = now();
        $row = GeneratedWebsite::selectRaw("
            COUNT(*) AS total,
            COALESCE(SUM(status = 'draft'), 0) AS draft,
            COALESCE(SUM(status = 'suspended'), 0) AS suspended,
            COALESCE(SUM(status = 'published' AND (expired_at IS NULL OR expired_at >= ?)), 0) AS published,
            COALESCE(SUM(status = 'expired' OR (status = 'published' AND expired_at < ?)), 0) AS expired,
            COALESCE(SUM(status = 'published' AND expired_at BETWEEN ? AND ?), 0) AS expiring
        ", [$now, $now, $now, $now->copy()->addDays(3)])->first();

        $stats = collect($row->getAttributes())->map(fn ($v) => (int) $v)->all();

        $templates = Template::orderBy('title')->get(['id', 'title']);

        return view('admin.generated-websites.index', compact('websites', 'stats', 'templates'));
    }

    public function show(GeneratedWebsite $generatedWebsite)
    {
        $site = $generatedWebsite->load([
            'user',
            'template',
            'order.payments',
            'order.package',
            'personalization',
        ]);

        $personalization = $site->personalization;

        // Label field: pakai snapshot saat dibuat, cadangannya skema template saat ini.
        $schema = $this->asArray($site->form_snapshot) ?: $this->asArray($site->template?->form_schema);
        $labels = collect($schema)->pluck('label', 'field')->all();

        $configs      = $this->asArray($personalization?->component_configs);
        $customFields = $this->asArray($configs['custom_fields'] ?? []);
        $whatsapp     = $configs['whatsapp_number'] ?? null;
        $songUrl      = data_get($configs, 'sections.music.song_url');

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
$disk = Storage::disk('public');

$gallery = collect($this->asArray($personalization?->media_gallery))
    ->filter(fn ($p) => is_string($p) && $p !== '')
    ->map(fn ($p) => $disk->url($p))
    ->values()
    ->all();

        $canDelete = ! $site->is_paid;

        return view('admin.generated-websites.show', compact(
            'site', 'personalization', 'labels', 'customFields', 'whatsapp', 'songUrl', 'gallery', 'canDelete'
        ));
    }

    public function updateStatus(Request $request, GeneratedWebsite $generatedWebsite)
    {
        $data = $request->validate(['status' => ['required', 'in:published,suspended']]);
        $site = $generatedWebsite->load('order');

        if ($data['status'] === 'published') {
            if (! $site->is_paid) {
                return back()->with('error', 'Kado belum bisa diaktifkan karena pesanannya belum lunas.');
            }
            if (! $site->expired_at || $site->expired_at->isPast()) {
                return back()->with('error', 'Masa aktif sudah habis. Perpanjang dulu sebelum mengaktifkan.');
            }
        } elseif ($site->status !== 'published') {
            return back()->with('error', 'Hanya kado yang sedang aktif yang bisa ditangguhkan.');
        }

        $site->update(['status' => $data['status']]);

        return back()->with('success', $data['status'] === 'published'
            ? 'Kado digital diaktifkan kembali.'
            : 'Kado digital ditangguhkan. Penerima tidak bisa membukanya sampai diaktifkan lagi.');
    }

    public function extend(Request $request, GeneratedWebsite $generatedWebsite)
    {
        $data = $request->validate(['days' => ['required', 'integer', 'min:1', 'max:365']]);
        $site = $generatedWebsite->load('order');

        // Kalau masih aktif, tambah dari tanggal kedaluwarsa. Kalau sudah lewat, hitung dari sekarang.
        $base = ($site->expired_at && $site->expired_at->isFuture()) ? $site->expired_at : now();
        $site->expired_at = $base->copy()->addDays((int) $data['days']);

        if ($site->status === 'expired' && $site->is_paid) {
            $site->status = 'published';
        }

        $site->save();

        return back()->with('success', "Masa aktif diperpanjang {$data['days']} hari, sampai {$site->expired_at->format('d M Y H:i')}.");
    }

    public function destroy(GeneratedWebsite $generatedWebsite)
    {
        $site = $generatedWebsite->load(['order', 'personalization']);

        if ($site->is_paid) {
            return back()->with('error', 'Kado dengan pesanan lunas tidak boleh dihapus. Tangguhkan saja bila perlu.');
        }

        $files = $this->asArray($site->personalization?->media_gallery);

        DB::transaction(function () use ($site) {
            // orders.generated_website_id tidak punya foreign key, lepas manual.
            DB::table('orders')->where('generated_website_id', $site->id)->update(['generated_website_id' => null]);
            $site->delete(); // website_personalizations ikut terhapus (ON DELETE CASCADE)
        });

        foreach ($files as $path) {
            if (is_string($path) && $path !== '') {
                Storage::disk('public')->delete($path);
            }
        }

        return redirect()->route('admin.generated-websites.index')
            ->with('success', 'Kado digital dan foto-fotonya sudah dihapus.');
    }

    /** Kolom JSON bisa datang sebagai array, string JSON, atau null. */
    private function asArray(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }
}