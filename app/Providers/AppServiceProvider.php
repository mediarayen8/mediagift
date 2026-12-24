<?php

namespace App\Providers;

use App\Models\Order;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Lencana angka di menu admin. Dihitung dengan cara yang sama seperti
        // AdminNotificationController, supaya angka awal dan hasil pengecekan otomatis selalu sama.
        View::composer('layouts.admin', function ($view) {
            $view->with('adminBadges', [
                'pending_payments' => Order::where('status', 'waiting_approval')->count(),
            ]);
        });
    }
}