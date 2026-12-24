<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\GeneratedWebsite;
use App\Models\Order;
use App\Models\PaymentSetting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    /**
     * Website milik pengguna yang sedang login. Bukan miliknya = 404,
     * supaya orang lain tidak bisa melihat atau membayar kado yang bukan miliknya.
     */
    private function ownedWebsite(string $slug, array $with = []): GeneratedWebsite
    {
        return GeneratedWebsite::with($with)
            ->where('slug', $slug)
            ->where('user_id', Auth::id())
            ->firstOrFail();
    }

    /** Paket yang dipakai: yang termurah (sama dengan "Mulai Rp ..." di form). */
    private function packageFor(GeneratedWebsite $site)
    {
        return $site->template->packages->sortBy('price')->first();
    }

    /** Hitung [subtotal, diskon, total] dari harga paket dan diskon template. */
    private function pricing(GeneratedWebsite $site, $package): array
    {
        $subtotal = (float) $package->price;
        $discount = (float) $site->template->discountFor($subtotal);

        return [$subtotal, $discount, $subtotal - $discount];
    }

    /**
     * Tampilkan halaman checkout dan pilihan metode pembayaran.
     */
    public function show($slug)
    {
        $generatedWebsite = $this->ownedWebsite($slug, ['template.packages']);
        $package = $this->packageFor($generatedWebsite);

        abort_if(! $package, 404, 'Paket untuk template ini belum tersedia.');

        // Sudah dibayar atau sedang menunggu verifikasi: tidak perlu checkout lagi
        $hasActiveOrder = Order::where('generated_website_id', $generatedWebsite->id)
            ->whereIn('status', ['waiting_approval', 'paid'])->exists();
        if ($hasActiveOrder) {
            return redirect()->route('gift.success', $generatedWebsite->slug);
        }

        // $price = harga akhir (setelah diskon), supaya view lama tetap benar
        [$originalPrice, $discount, $price] = $this->pricing($generatedWebsite, $package);

        // Metode pembayaran aktif dari pengaturan admin (satu per kode, walau tabelnya sempat terduplikasi)
        $paymentSettings = PaymentSetting::where('is_active', true)
            ->orderBy('id')->get()->unique('gateway_code')->values();

        return view('customer.checkout', compact(
            'generatedWebsite', 'package', 'price', 'originalPrice', 'discount', 'paymentSettings'
        ));
    }

    /**
     * Proses checkout: buat (atau pakai ulang) order dan payment berstatus pending,
     * lalu arahkan ke halaman instruksi.
     */
    public function process(Request $request, $slug)
    {
        $request->validate(
            [
                'payment_method' => [
                    'required', 'string',
                    Rule::exists('payment_settings', 'gateway_code')->where('is_active', true),
                ],
            ],
            [
                'payment_method.required' => 'Pilih salah satu metode pembayaran.',
                'payment_method.exists'   => 'Metode pembayaran yang dipilih tidak tersedia.',
            ]
        );

        $generatedWebsite = $this->ownedWebsite($slug, ['template.packages']);
        $package = $this->packageFor($generatedWebsite);

        abort_if(! $package, 404, 'Paket untuk template ini belum tersedia.');

        $hasActiveOrder = Order::where('generated_website_id', $generatedWebsite->id)
            ->whereIn('status', ['waiting_approval', 'paid'])->exists();
        if ($hasActiveOrder) {
            return redirect()->route('gift.success', $generatedWebsite->slug);
        }

        // Harga dihitung di server, tidak pernah dari input pelanggan
        [$subtotal, $discount, $amount] = $this->pricing($generatedWebsite, $package);

        $order = DB::transaction(function () use ($generatedWebsite, $package, $subtotal, $discount, $amount, $request) {
            // Pakai ulang pesanan yang belum dibayar, supaya klik ganda atau tombol Back
            // tidak menumpuk pesanan pending.
            $order = Order::where('generated_website_id', $generatedWebsite->id)
                ->where('status', 'pending')
                ->latest('id')
                ->first();

            if ($order) {
                $order->fill([
                    'template_package_id' => $package->id,
                    'subtotal'            => $subtotal,
                    'discount'            => $discount,
                    'total_amount'        => $amount,
                ])->save();
            } else {
                $order = Order::create([
                    'user_id'              => $generatedWebsite->user_id,
                    'template_id'          => $generatedWebsite->template_id,
                    'template_package_id'  => $package->id,
                    'generated_website_id' => $generatedWebsite->id,
                    'order_number'         => 'INV-' . strtoupper(Str::random(10)),
                    'subtotal'             => $subtotal,
                    'discount'             => $discount,
                    'total_amount'         => $amount,
                    'status'               => 'pending',
                ]);
            }

            // Satu payment per order; metodenya diperbarui bila pelanggan memilih ulang.
            // (Tabel payments tidak punya kolom "amount", jadi tidak diisi.)
            //
            // Catatan tipe: ->latest()->first() pada relasi dibaca editor sebagai stdClass
            // (dari Query\Builder), padahal saat dijalankan hasilnya model Eloquent.
            // Petunjuk @var di bawah menghilangkan peringatan PHP0418 "stdClass::save()".
            /** @var Model|null $payment */
            $payment = $order->payments()->latest('id')->first();
            if ($payment) {
                $payment->payment_method = $request->payment_method;
                $payment->save();
            } else {
                $order->payments()->create(['payment_method' => $request->payment_method]);
            }

            return $order;
        });

        return redirect()->route('gift.payment.instruction', [$generatedWebsite->slug, $order->order_number]);
    }

    /**
     * Tampilkan halaman instruksi pembayaran (QRIS / rekening bank).
     */
    public function instruction($slug, $orderNumber)
    {
        $generatedWebsite = $this->ownedWebsite($slug);

        $order = Order::with('payments')
            ->where('order_number', $orderNumber)
            ->where('generated_website_id', $generatedWebsite->id)
            ->firstOrFail();

        if ($order->status === 'paid') {
            return redirect()->route('gift.success', $generatedWebsite->slug);
        }

        $payment = $order->payments->sortByDesc('id')->first();
        abort_if(! $payment, 404);

        $paymentSetting = PaymentSetting::where('gateway_code', $payment->payment_method)->orderBy('id')->first();

        return view('customer.payment-instruction', compact('generatedWebsite', 'order', 'payment', 'paymentSetting'));
    }

    /**
     * Terima bukti pembayaran. Pesanan masuk antrean verifikasi admin (waiting_approval).
     * Pesanan baru menjadi "paid" dan kado aktif setelah admin menyetujui.
     */
    public function confirmPayment(Request $request, $orderNumber)
    {
        $request->validate(
            ['payment_proof' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:4096']],
            [
                'payment_proof.required' => 'Unggah bukti pembayaran terlebih dahulu.',
                'payment_proof.image'    => 'Bukti pembayaran harus berupa gambar.',
                'payment_proof.mimes'    => 'Format yang diterima: JPG, PNG, atau WebP.',
                'payment_proof.max'      => 'Ukuran bukti pembayaran maksimal 4 MB.',
            ]
        );

        $order = Order::with(['generatedWebsite', 'payments'])
            ->where('order_number', $orderNumber)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        if ($order->status === 'paid') {
            return $order->generatedWebsite
                ? redirect()->route('gift.success', $order->generatedWebsite->slug)
                : redirect()->route('home');
        }

        $payment = $order->payments->sortByDesc('id')->first();
        abort_if(! $payment, 404);

        $oldProof = $payment->payment_proof;

        // Simpan lewat disk "public": nama file dibuat acak dan ekstensinya dari isi file,
        // bukan dari nama file milik pengguna.
        $path = $request->file('payment_proof')->store('payment-proofs', 'public');

        DB::transaction(function () use ($payment, $order, $path) {
            // Diisi langsung (bukan update([...])) agar tidak terhalang $fillable di model.
            $payment->payment_proof = $path;
            $payment->status        = 'waiting_approval';
            $payment->save();

            $order->status = 'waiting_approval';
            $order->save();
        });

        // Bukti lama (jika pelanggan mengunggah ulang) dihapus agar tidak menumpuk
        if ($oldProof && ! Str::startsWith($oldProof, ['http://', 'https://'])) {
            Storage::disk('public')->delete($oldProof);
        }

        if ($order->generatedWebsite) {
            return redirect()->route('gift.success', $order->generatedWebsite->slug)
                ->with('success', 'Bukti pembayaran berhasil dikirim! Kado aktif setelah admin memverifikasi.');
        }

        return redirect()->route('home')->with('success', 'Konfirmasi berhasil dikirim.');
    }

    /**
     * Halaman sukses / bagikan.
     */
    public function success($slug)
    {
        $generatedWebsite = $this->ownedWebsite($slug);
        $order = Order::where('generated_website_id', $generatedWebsite->id)->latest('id')->first();

        return view('customer.gift-success', compact('generatedWebsite', 'order'));
    }
}