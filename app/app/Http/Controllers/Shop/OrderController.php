<?php

namespace App\Http\Controllers\Shop;

use App\Models\Order;
use App\Services\Payments\PaymentException;
use App\Services\Payments\PaymentManager;
use App\Support\Present;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Halaman pesanan diakses lewat UUID acak (tautan di email), termasuk oleh tamu.
 * Status selalu dari database; parameter URL dari penyedia pembayaran tidak dipercaya.
 */
class OrderController
{
    public function show(Order $order, PaymentManager $payments): Response
    {
        return Inertia::render('shop/order', [
            'order' => Present::order($order),
            'canPay' => $order->payable() && isset($payments->enabled()[$order->payment_method]),
        ])->withViewData('seo', Seo::make(__('order.title', ['number' => (string) $order->number]), '', "pesanan/$order->uuid", noindex: true));
    }

    public function pay(Order $order, PaymentManager $payments): HttpResponse|RedirectResponse
    {
        if (! $order->payable()) {
            return back()->with('error', __('order.expired_pay'));
        }
        try {
            return Inertia::location($payments->start($order));
        } catch (PaymentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
