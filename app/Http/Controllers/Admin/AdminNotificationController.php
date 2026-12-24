<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Dipanggil layout admin tiap ±30 detik: memperbarui lencana, daftar di lonceng,
 * dan memunculkan toast saat ada bukti bayar baru.
 */
class AdminNotificationController extends Controller
{
    public function pending()
    {
        $waiting = DB::table('orders')->where('orders.status', 'waiting_approval');

        $count = (clone $waiting)->count();

        $items = (clone $waiting)
            ->leftJoin('users', 'users.id', '=', 'orders.user_id')
            ->leftJoin('templates', 'templates.id', '=', 'orders.template_id')
            ->orderByDesc('orders.updated_at')
            ->limit(5)
            ->get([
                'orders.id',
                'orders.order_number',
                'orders.total_amount',
                'orders.updated_at',
                'users.name as customer',
                'templates.title as template',
            ])
            ->map(fn ($o) => [
                'id'           => $o->id,
                'order_number' => $o->order_number,
                'customer'     => $o->customer,
                'template'     => $o->template,
                'amount'       => (int) round((float) $o->total_amount),
                'ts'           => $o->updated_at ? Carbon::parse($o->updated_at)->timestamp : 0,
            ])
            ->values();

        return response()->json([
            'pending_payments' => $count,
            'items'            => $items,
        ])->header('Cache-Control', 'no-store, private');
    }
}