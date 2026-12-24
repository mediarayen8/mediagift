<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentSettingController extends Controller
{
    public function index()
    {
        $settings = PaymentSetting::latest()->paginate(10);

        return view('admin.payment-settings.index', compact('settings'));
    }

    public function create()
    {
        return view('admin.payment-settings.create');
    }

    public function store(Request $request): RedirectResponse
    {
        PaymentSetting::create($this->payload($request));

        return redirect()
            ->route('admin.payment-settings.index')
            ->with('success', 'Metode pembayaran berhasil ditambahkan.');
    }

    public function edit(PaymentSetting $paymentSetting)
    {
        // View memakai variabel $setting
        return view('admin.payment-settings.edit', ['setting' => $paymentSetting]);
    }

    public function update(Request $request, PaymentSetting $paymentSetting): RedirectResponse
    {
        $paymentSetting->update($this->payload($request, $paymentSetting));

        return redirect()
            ->route('admin.payment-settings.index')
            ->with('success', 'Perubahan metode pembayaran disimpan.');
    }

    public function destroy(PaymentSetting $paymentSetting): RedirectResponse
    {
        $this->deleteQrFile($paymentSetting->qr_image_path);
        $paymentSetting->delete();

        return redirect()
            ->route('admin.payment-settings.index')
            ->with('success', 'Metode pembayaran dihapus.');
    }

    public function toggle(PaymentSetting $paymentSetting): RedirectResponse
    {
        $paymentSetting->update(['is_active' => ! $paymentSetting->is_active]);

        return back()->with(
            'success',
            $paymentSetting->is_active ? 'Metode pembayaran diaktifkan.' : 'Metode pembayaran dinonaktifkan.'
        );
    }

    /**
     * Validasi + olah gambar QR. Dipakai bersama oleh store dan update.
     */
    private function payload(Request $request, ?PaymentSetting $setting = null): array
    {
        $data = $request->validate([
            'gateway_code'   => ['required', 'string', 'max:255'],
            'name'           => ['required', 'string', 'max:255'],
            'account_number' => ['nullable', 'string', 'max:255'],
            'account_holder' => ['nullable', 'string', 'max:255'],
            'qr_image'       => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        $uploading = $request->hasFile('qr_image');
        $removing  = $request->boolean('remove_qr_image');
        $hasQr     = $uploading || ($setting?->qr_image_path && ! $removing);

        // Minimal salah satu harus ada: nomor rekening atau gambar QR
        if (empty($data['account_number']) && ! $hasQr) {
            throw ValidationException::withMessages([
                'account_number' => 'Isi nomor rekening atau unggah gambar QR.',
            ]);
        }

        $data['is_active'] = $request->boolean('is_active');

        // Ganti atau hapus gambar lama
        if ($setting && ($uploading || $removing)) {
            $this->deleteQrFile($setting->qr_image_path);
            $data['qr_image_path'] = null;
        }
        if ($uploading) {
            $data['qr_image_path'] = $request->file('qr_image')->store('payment-qr', 'public');
        }

        unset($data['qr_image']);

        return $data;
    }

    private function deleteQrFile(?string $path): void
    {
        // Hanya hapus file di disk public; abaikan jika isinya URL penuh
        if ($path && ! Str::startsWith($path, ['http://', 'https://', '/'])) {
            Storage::disk('public')->delete($path);
        }
    }
}