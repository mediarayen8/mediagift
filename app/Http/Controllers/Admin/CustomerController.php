<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    private const SORTS = [
        'terbaru' => ['created_at', 'desc'],
        'terlama' => ['created_at', 'asc'],
        'belanja' => ['total_spent', 'desc'],
        'nama'    => ['name', 'asc'],
    ];

    public function index(Request $request)
    {
        $filter = $request->query('filter');
        $search = trim((string) $request->query('q'));
        $sort   = (string) $request->query('sort', 'terbaru');
        $sort   = array_key_exists($sort, self::SORTS) ? $sort : 'terbaru';
        [$sortCol, $sortDir] = self::SORTS[$sort];

        $paid = fn ($q) => $q->where('status', 'paid');

        $customers = User::query()
            ->where('role', 'customer')
            ->withCount([
                'orders',
                'orders as paid_orders_count' => $paid,
                'generatedWebsites',
                'generatedWebsites as active_websites_count' => fn ($q) => $q
                    ->where('status', 'published')
                    ->where(fn ($q) => $q->whereNull('expired_at')->orWhere('expired_at', '>=', now())),
            ])
            ->withSum(['orders as total_spent' => $paid], 'total_amount')
            ->withMax('orders as last_order_at', 'created_at')
            ->when($filter === 'pembeli', fn ($q) => $q->whereHas('orders', $paid))
            ->when($filter === 'belum_beli', fn ($q) => $q->whereDoesntHave('orders', $paid))
            ->when($filter === 'baru', fn ($q) => $q->where('created_at', '>=', now()->subDays(7)))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%' . addcslashes($search, '%_\\') . '%';
                $q->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->orderBy($sortCol, $sortDir)
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $base  = User::where('role', 'customer');
        $total = (clone $base)->count();
        $buyers = (clone $base)->whereHas('orders', $paid)->count();

        $stats = [
            'total'      => $total,
            'buyers'     => $buyers,
            'no_purchase' => $total - $buyers,
            'new'        => (clone $base)->where('created_at', '>=', now()->subDays(7))->count(),
            'revenue'    => (int) Order::where('status', 'paid')
                ->whereHas('user', fn ($q) => $q->where('role', 'customer'))
                ->sum('total_amount'),
            'conversion' => $total > 0 ? round($buyers / $total * 100) : 0,
        ];

        return view('admin.customers.index', compact('customers', 'stats', 'sort'));
    }

    public function show(User $user)
    {
        abort_unless($user->role === 'customer', 404);

        $orders = $user->orders()->with('package')->latest()->limit(10)->get();

        $sites = $user->generatedWebsites()
            ->with(['template:id,title', 'personalization:id,generated_website_id,gift_title,recipient_name'])
            ->latest()
            ->limit(12)
            ->get();

        $lastOrder = $user->orders()->latest()->value('created_at');

        $stats = [
            'spent'        => (int) $user->orders()->where('status', 'paid')->sum('total_amount'),
            'paid_orders'  => $user->orders()->where('status', 'paid')->count(),
            'orders'       => $user->orders()->count(),
            'sites'        => $user->generatedWebsites()->count(),
            'active_sites' => $user->generatedWebsites()
                ->where('status', 'published')
                ->where(fn ($q) => $q->whereNull('expired_at')->orWhere('expired_at', '>=', now()))
                ->count(),
            'last_order'   => $lastOrder ? Carbon::parse($lastOrder) : null,
        ];

        return view('admin.customers.show', compact('user', 'orders', 'sites', 'stats'));
    }
}