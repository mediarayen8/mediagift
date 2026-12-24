<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\Template;
use App\Models\Category; // <-- Pastikan namespace model Category ini ada di sini!
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use App\Models\GeneratedWebsite;
use App\Models\PaymentSetting;

class AdminController extends Controller
{
    /**
     * Tampilkan Halaman Utama Dashboard Admin (Statistik & Daftar Pesanan)
     */
    public function index()
{
    return app(\App\Http\Controllers\Admin\DashboardController::class)->index();
}

    /**
     * Setujui Pembayaran & Aktifkan Kado Digital Serta QR Code
     */
    public function approve($id)
    {
        $order = Order::with(['payments', 'generatedWebsite'])->findOrFail($id);

        // Update status order menjadi paid (lunas)
        $order->update(['status' => 'paid']);

        // Update status pembayaran terkait menjadi success
        if ($order->payments()->exists()) {
            $order->payments()->update(['status' => 'success']);
        }

        // Aktifkan website kado digital dan berikan masa aktif (misal 30 hari)
        if ($order->generatedWebsite) {
            $order->generatedWebsite->update([
                'status' => 'published',
                'expired_at' => now()->addDays(30),
            ]);
        }

        return back()->with('success', 'Pembayaran berhasil disetujui! Kado digital dan QR code kini aktif. 🎉');
    }

    /**
     * Tolak Pembayaran Pelanggan
     */
    public function reject($id)
    {
        $order = Order::with(['payments'])->findOrFail($id);
        
        $order->update(['status' => 'failed']);
        
        if ($order->payments()->exists()) {
            $order->payments()->update(['status' => 'failed']);
        }

        return back()->with('error', 'Pembayaran ditolak.');
    }


    public function templates()
{
    // Ambil data templat beserta kategorinya, dan ambil juga daftar kategori untuk pilihan form
    $templates = Template::with('category')->latest()->paginate(10);
    $categories = Category::where('is_active', true)->get();

    return view('admin.templates.index', compact('templates', 'categories'));
}

public function storeTemplate(Request $request)
{
    $request->validate([
        'category_id' => 'required|exists:categories,id',
        'title' => 'required|string|max:255',
        'description' => 'nullable|string',
        'preview_image' => 'nullable|string',
        'demo_url' => 'nullable|string',
    ]);

    Template::create([
        'category_id' => $request->category_id,
        'title' => $request->title,
        'slug' => Str::slug($request->title),
        'description' => $request->description,
        'preview_image' => $request->preview_image ?? 'images/templates/default.jpg',
        'demo_url' => $request->demo_url,
        'is_active' => true,
    ]);

    return redirect()->route('admin.templates.index')->with('success', 'Templat kado baru berhasil ditambahkan! ✨');
}

public function editTemplate($id)
{
    $template = Template::findOrFail($id);
    $categories = Category::where('is_active', true)->get();
    
    // Kirim data kembali ke view index (atau view khusus edit)
    $templates = Template::with('category')->latest()->paginate(10);
    
    return view('admin.templates.index', compact('template', 'templates', 'categories'));
}

public function updateTemplate(Request $request, $id)
{
    $request->validate([
        'category_id' => 'required|exists:categories,id',
        'title' => 'required|string|max:255',
        'description' => 'nullable|string',
        'demo_url' => 'nullable|string',
    ]);

    $template = Template::findOrFail($id);
    $template->update([
        'category_id' => $request->category_id,
        'title' => $request->title,
        'slug' => Str::slug($request->title),
        'description' => $request->description,
        'demo_url' => $request->demo_url,
    ]);

    return redirect()->route('admin.templates.index')->with('success', 'Templat kado berhasil diperbarui! ✨');
}

public function destroyTemplate($id)
{
    $template = Template::findOrFail($id);
    $template->delete();

    return redirect()->route('admin.templates.index')->with('success', 'Templat kado berhasil dihapus! 🗑️');
}
}