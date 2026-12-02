<?php

use App\Models\Order;
use App\Services\Shop\OrderStatus;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Bebaskan pesanan yang tidak pernah dibayar (butuh cron `schedule:run`).
Artisan::command('orders:cancel-expired', function (OrderStatus $status) {
    $count = 0;
    Order::query()->where('status', 'pending')
        ->where('created_at', '<', now()->subMinutes((int) config('shop.cancel_after_minutes')))
        ->eachById(function (Order $order) use ($status, &$count) {
            $status->change($order, 'cancelled');
            $count++;
        });
    $this->info("$count pesanan dibatalkan.");
})->purpose('Batalkan pesanan pending yang kedaluwarsa');

Schedule::command('orders:cancel-expired')->everyFifteenMinutes()->withoutOverlapping();
