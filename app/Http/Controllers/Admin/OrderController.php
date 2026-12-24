<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Halaman Pesanan admin: daftar (filter, cari, ekspor CSV) dan detail.
 * Aksi setujui/tolak tetap memakai route admin.order.approve / admin.order.reject
 * milik AdminController.
 */
class OrderController extends Controller
{
    private const DISPLAY_TZ = 'Asia/Jakarta';

    /** Pesanan + pelanggan + templat + paket. */
    private function baseQuery()
    {
        return DB::table('orders as o')
            ->join('users as u', 'u.id', '=', 'o.user_id')
            ->join('templates as t', 't.id', '=', 'o.template_id')
            ->leftJoin('template_packages as tp', 'tp.id', '=', 'o.template_package_id');
    }

    /** Terapkan pencarian, metode bayar, dan rentang tanggal. Status ditangani terpisah. */
    private function applyFilters($query, Request $request)
    {
        $tz   = self::DISPLAY_TZ;
        $dbTz = config('app.timezone');

        $q = trim((string) $request->query('q', ''));
        if ($q !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
            $query->where(function ($w) use ($like) {
                $w->where('o.order_number', 'like', $like)
                  ->orWhere('u.name', 'like', $like)
                  ->orWhere('u.email', 'like', $like)
                  ->orWhere('t.title', 'like', $like);
            });
        }

        if ($method = $request->query('method')) {
            $query->whereExists(function ($s) use ($method) {
                $s->select(DB::raw(1))->from('payments as p')
                  ->whereColumn('p.order_id', 'o.id')
                  ->where('p.payment_method', $method);
            });
        }

        foreach (['from' => '>=', 'to' => '<'] as $key => $op) {
            $value = $request->query($key);
            if (!$value) {
                continue;
            }
            try {
                $date = Carbon::createFromFormat('Y-m-d', $value, $tz)->startOfDay();
                if ($key === 'to') {
                    $date->addDay(); // sampai akhir hari yang dipilih
                }
                $query->where('o.created_at', $op, $date->setTimezone($dbTz)->toDateTimeString());
            } catch (\Throwable $e) {
                // tanggal tidak valid: abaikan filter
            }
        }

        return $query;
    }

    public function index(Request $request)
    {
        $tz   = self::DISPLAY_TZ;
        $dbTz = config('app.timezone');

        $statusCounts = DB::table('orders')
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $status = (string) $request->query('status', 'all');

        $query = $this->applyFilters($this->baseQuery(), $request);
        if ($status !== '' && $status !== 'all') {
            $query->where('o.status', $status);
        }

        $methodSub = '(select p.payment_method from payments p where p.order_id = o.id order by p.id desc limit 1) as payment_method';
        $select = "o.id, o.order_number, o.subtotal, o.discount, o.total_amount, o.status, o.created_at, o.updated_at,
                   u.name as customer, u.email as customer_email, t.title as template, tp.name as package, $methodSub";

        // ---- Ekspor CSV (mengikuti filter yang sedang aktif) ----
        if ($request->boolean('export')) {
            $rows = (clone $query)->selectRaw($select)->orderByDesc('o.created_at')->cursor();

            return response()->streamDownload(function () use ($rows, $tz, $dbTz) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
                fputcsv($out, ['Invoice', 'Pelanggan', 'Email', 'Templat', 'Paket', 'Metode', 'Subtotal', 'Diskon', 'Total', 'Status', 'Dibuat']);
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r->order_number, $r->customer, $r->customer_email, $r->template, $r->package,
                        $r->payment_method, $r->subtotal, $r->discount, $r->total_amount, $r->status,
                        Carbon::parse($r->created_at, $dbTz)->setTimezone($tz)->format('Y-m-d H:i'),
                    ]);
                }
                fclose($out);
            }, 'pesanan-' . now($tz)->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $orders = (clone $query)->selectRaw($select)
            ->orderByDesc('o.created_at')
            ->paginate(15)
            ->withQueryString();

        // Ringkasan untuk hasil filter saat ini
        $summary = (clone $query)->selectRaw(
            "count(*) as total, coalesce(sum(case when o.status = 'paid' then o.total_amount end), 0) as revenue"
        )->first();

        $methods = DB::table('payments')->distinct()->orderBy('payment_method')->pluck('payment_method');

        return view('admin.orders.index', compact('orders', 'statusCounts', 'status', 'summary', 'methods', 'tz', 'dbTz'));
    }

    public function show($id)
    {
        $tz   = self::DISPLAY_TZ;
        $dbTz = config('app.timezone');

        $order = $this->baseQuery()
            ->where('o.id', $id)
            ->selectRaw('o.*, u.name as customer, u.email as customer_email, t.title as template, t.slug as template_slug, tp.name as package, tp.duration_days')
            ->first();

        abort_if(!$order, 404);

        $payments = DB::table('payments')->where('order_id', $id)->orderByDesc('id')->get();

        $website = $order->generated_website_id
            ? DB::table('generated_websites')->where('id', $order->generated_website_id)->first()
            : null;

        $personalization = $website
            ? DB::table('website_personalizations')->where('generated_website_id', $website->id)->first()
            : null;

        $config = $personalization && $personalization->component_configs
            ? (json_decode($personalization->component_configs, true) ?: [])
            : [];

        return view('admin.orders.show', compact('order', 'payments', 'website', 'personalization', 'config', 'tz', 'dbTz'));
    }
}