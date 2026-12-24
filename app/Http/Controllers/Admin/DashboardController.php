<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dashboard admin: ringkasan pendapatan, pesanan, kado aktif, dan hal yang perlu ditindak.
 *
 * Catatan:
 * - Memakai query builder (tanpa model) supaya tidak bergantung pada nama relasi.
 * - Tanggal bayar diambil dari orders.updated_at (status 'paid'), karena
 *   payments.paid_at di database Anda masih kosong. Kalau nanti paid_at sudah
 *   diisi, ganti ke kolom itu supaya tidak bergeser saat order diedit.
 * - Diskon: orders.total_amount = nominal akhir yang ditagih (sudah dipotong diskon).
 *   Harga normal dibaca dari orders.original_amount. Jika kolom itu belum ada,
 *   variabel diskon bernilai null dan view menampilkan "-" (bukan angka palsu).
 */
class DashboardController extends Controller
{
    private const DISPLAY_TZ = 'Asia/Jakarta';

    public function index()
    {
        $dbTz = config('app.timezone');          // zona waktu data di DB (default Laravel: UTC)
        $tz   = self::DISPLAY_TZ;                // zona waktu tampilan

        $now            = now($tz);
        $startThisMonth = $now->copy()->startOfMonth();
        $startLastMonth = $now->copy()->subMonthNoOverflow()->startOfMonth();

        // Batas waktu dikonversi ke zona waktu DB sebelum dipakai di query
        $db = fn (Carbon $c) => $c->copy()->setTimezone($dbTz)->toDateTimeString();

        $paidOrders = fn () => DB::table('orders')->where('status', 'paid');

        // ---------- Pendapatan (nominal setelah diskon) ----------
        $revenueThisMonth = (float) $paidOrders()->where('updated_at', '>=', $db($startThisMonth))->sum('total_amount');
        $revenueLastMonth = (float) $paidOrders()
            ->where('updated_at', '>=', $db($startLastMonth))
            ->where('updated_at', '<', $db($startThisMonth))
            ->sum('total_amount');
        $revenueTotal  = (float) $paidOrders()->sum('total_amount');
        $revenueGrowth = $revenueLastMonth > 0
            ? (int) round((($revenueThisMonth - $revenueLastMonth) / $revenueLastMonth) * 100)
            : null;

        // ---------- Diskon ----------
        // Hanya dihitung bila kolom orders.original_amount tersedia.
        $hasOriginal       = Schema::hasColumn('orders', 'original_amount');
        $discountThisMonth = null;   // total potongan pada pesanan lunas bulan ini
        $discountTotal     = null;   // total potongan semua waktu
        $discountedOrders  = null;   // jumlah pesanan lunas berdiskon bulan ini

        if ($hasOriginal) {
            // Pesanan lunas yang harga normalnya lebih besar dari nominal ditagih
            $discounted = fn () => $paidOrders()->whereColumn('original_amount', '>', 'total_amount');

            $discountThisMonth = (float) $discounted()
                ->where('updated_at', '>=', $db($startThisMonth))
                ->sum(DB::raw('original_amount - total_amount'));

            $discountTotal = (float) $discounted()
                ->sum(DB::raw('original_amount - total_amount'));

            $discountedOrders = (int) $discounted()
                ->where('updated_at', '>=', $db($startThisMonth))
                ->count();
        }

        // ---------- Pesanan ----------
        $ordersTotal = DB::table('orders')->count();
        $ordersPaid  = $paidOrders()->count();
        $conversion  = $ordersTotal > 0 ? (int) round($ordersPaid / $ordersTotal * 100) : 0;
        $avgOrder    = $ordersPaid > 0 ? $revenueTotal / $ordersPaid : 0;

        // waiting_approval = pelanggan sudah mengirim bukti bayar, menunggu admin.
        // pending          = pesanan dibuat tapi belum bayar (yang > 3 hari dianggap ditinggalkan).
        $reviewCount = DB::table('orders')->where('status', 'waiting_approval')->count();

        $unpaidBase = fn () => DB::table('orders')
            ->where('status', 'pending')
            ->where('created_at', '>=', $db($now->copy()->subDays(3)));

        $unpaidRecentCount = $unpaidBase()->count();
        $unpaidStaleCount  = DB::table('orders')->where('status', 'pending')->count() - $unpaidRecentCount;

        // ---------- Pelanggan ----------
        $customers      = DB::table('users')->where('role', 'customer')->count();
        $customersNew   = DB::table('users')->where('role', 'customer')
            ->where('created_at', '>=', $db($startThisMonth))->count();

        // ---------- Website / kado ----------
        $activeSites = DB::table('generated_websites')
            ->where('status', 'published')
            ->where(fn ($q) => $q->whereNull('expired_at')->orWhere('expired_at', '>', $db($now)))
            ->count();

        // Masih 'published' padahal sudah lewat masa aktif -> perlu dinonaktifkan
        $overdueSites = DB::table('generated_websites')
            ->where('status', 'published')
            ->whereNotNull('expired_at')
            ->where('expired_at', '<=', $db($now))
            ->count();

        $expiringSoon = DB::table('generated_websites as g')
            ->join('users as u', 'u.id', '=', 'g.user_id')
            ->join('templates as t', 't.id', '=', 'g.template_id')
            ->where('g.status', 'published')
            ->whereBetween('g.expired_at', [$db($now), $db($now->copy()->addDays(3))])
            ->orderBy('g.expired_at')
            ->limit(5)
            ->get(['g.slug', 'g.expired_at', 'u.name as customer', 't.title as template']);

        $sitesByStatus = DB::table('generated_websites')
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        // ---------- Grafik pendapatan 14 hari ----------
        $days = collect(range(13, 0))->map(fn ($i) => $now->copy()->subDays($i)->startOfDay());

        $paidRows = $paidOrders()
            ->where('updated_at', '>=', $db($days->first()))
            ->get(['updated_at', 'total_amount'])
            ->groupBy(fn ($r) => Carbon::parse($r->updated_at, $dbTz)->setTimezone($tz)->toDateString());

        $chart = $days->map(function (Carbon $d) use ($paidRows) {
            $g = $paidRows->get($d->toDateString(), collect());

            return [
                'label'   => $d->format('d/m'),
                'full'    => $d->locale('id')->translatedFormat('l, d F'),
                'revenue' => (float) $g->sum('total_amount'),
                'orders'  => $g->count(),
            ];
        })->values();

        $chartMax   = max(1, (float) $chart->max('revenue'));
        $chartTotal = (float) $chart->sum('revenue');

        // ---------- Templat terlaris & metode bayar ----------
        $topTemplates = DB::table('orders as o')
            ->join('templates as t', 't.id', '=', 'o.template_id')
            ->where('o.status', 'paid')
            ->groupBy('t.id', 't.title')
            ->selectRaw('t.title, count(*) as total, sum(o.total_amount) as revenue')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $paymentMethods = DB::table('payments as p')
            ->join('orders as o', 'o.id', '=', 'p.order_id')
            ->where('o.status', 'paid')
            ->groupBy('p.payment_method')
            ->selectRaw('p.payment_method, count(*) as total')
            ->orderByDesc('total')
            ->get();

        // ---------- Daftar pesanan ----------
        $methodSub = '(select p.payment_method from payments p where p.order_id = o.id order by p.id desc limit 1) as payment_method';

        // Sertakan harga normal agar view bisa menampilkan rincian diskon per pesanan
        $origSel = $hasOriginal ? 'o.original_amount, ' : '';

        $recentOrders = DB::table('orders as o')
            ->join('users as u', 'u.id', '=', 'o.user_id')
            ->join('templates as t', 't.id', '=', 'o.template_id')
            ->orderByDesc('o.created_at')
            ->limit(8)
            ->selectRaw("o.id, o.order_number, o.total_amount, {$origSel}o.status, o.created_at, u.name as customer, t.title as template, $methodSub")
            ->get();

        $needsAction = DB::table('orders as o')
            ->join('users as u', 'u.id', '=', 'o.user_id')
            ->join('templates as t', 't.id', '=', 'o.template_id')
            ->where('o.status', 'waiting_approval')
            ->orderBy('o.updated_at')          // yang paling lama menunggu di atas
            ->limit(5)
            ->selectRaw("o.id, o.order_number, o.total_amount, {$origSel}o.created_at, o.updated_at, u.name as customer, t.title as template, $methodSub")
            ->get();

        return view('admin.dashboard', compact(
            'dbTz', 'tz', 'now',
            'revenueThisMonth', 'revenueLastMonth', 'revenueTotal', 'revenueGrowth',
            'discountThisMonth', 'discountTotal', 'discountedOrders',
            'ordersTotal', 'ordersPaid', 'conversion', 'avgOrder',
            'reviewCount', 'unpaidRecentCount', 'unpaidStaleCount',
            'customers', 'customersNew',
            'activeSites', 'overdueSites', 'expiringSoon', 'sitesByStatus',
            'chart', 'chartMax', 'chartTotal',
            'topTemplates', 'paymentMethods',
            'recentOrders', 'needsAction'
        ));
    }
}