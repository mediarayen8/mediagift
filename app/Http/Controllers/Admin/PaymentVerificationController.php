<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Antrean verifikasi pembayaran.
 * Aksi setujui/tolak memakai route admin.order.approve / admin.order.reject (AdminController).
 */
class PaymentVerificationController extends Controller
{
    private const DISPLAY_TZ = 'Asia/Jakarta';

    /** Status yang bukan antrean, bukan belum-bayar, dan bukan lunas (mis. ditolak/dibatalkan). */
    private const MAIN_STATUSES = ['pending', 'waiting_approval', 'paid'];

    public function index(Request $request)
    {
        $tz   = self::DISPLAY_TZ;
        $dbTz = config('app.timezone');

        $tab = $request->query('tab', 'review');
        if (!in_array($tab, ['review', 'approved', 'other'], true)) {
            $tab = 'review';
        }

        $base = fn () => DB::table('orders as o')
            ->join('users as u', 'u.id', '=', 'o.user_id')
            ->join('templates as t', 't.id', '=', 'o.template_id')
            ->leftJoin('template_packages as tp', 'tp.id', '=', 'o.template_package_id');

        $applyTab = function ($q) use ($tab) {
            return match ($tab) {
                'approved' => $q->where('o.status', 'paid'),
                'other'    => $q->whereNotIn('o.status', self::MAIN_STATUSES),
                default    => $q->where('o.status', 'waiting_approval'),
            };
        };

        $latest = fn (string $col) => "(select p.$col from payments p where p.order_id = o.id order by p.id desc limit 1) as $col";

        $select = "o.id, o.order_number, o.total_amount, o.status, o.created_at, o.updated_at,
                   u.name as customer, u.email as customer_email, t.title as template, tp.name as package, "
                   . $latest('payment_method') . ', ' . $latest('payment_proof');

        $query = $applyTab($base())->selectRaw($select);
        $tab === 'review' ? $query->orderBy('o.updated_at') : $query->orderByDesc('o.updated_at'); // antrean: terlama dulu

        $orders = $query->paginate(10)->withQueryString();

        // Jumlah per tab
        $counts = [
            'review'   => DB::table('orders')->where('status', 'waiting_approval')->count(),
            'approved' => DB::table('orders')->where('status', 'paid')->count(),
            'other'    => DB::table('orders')->whereNotIn('status', self::MAIN_STATUSES)->count(),
        ];

        // Ringkasan antrean
        $queue = DB::table('orders')->where('status', 'waiting_approval')
            ->selectRaw('coalesce(sum(total_amount), 0) as amount, min(updated_at) as oldest')
            ->first();

        // Rekening tujuan per metode (ambil yang aktif & paling awal, karena data bisa terduplikasi)
        $accounts = DB::table('payment_settings')
            ->where('is_active', 1)
            ->orderBy('id')
            ->get()
            ->unique('gateway_code')
            ->keyBy('gateway_code');

        return view('admin.payments.index', compact('orders', 'tab', 'counts', 'queue', 'accounts', 'tz', 'dbTz'));
    }
}