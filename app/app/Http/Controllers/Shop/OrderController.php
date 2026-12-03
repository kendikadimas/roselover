<?php

namespace App\Http\Controllers\Shop;

use App\Jobs\ProcessWebhook;
use App\Models\Order;
use App\Services\Payments\CapturesPayment;
use App\Services\Payments\PaymentException;
use App\Services\Payments\PaymentManager;
use App\Services\WooCommerce\WooCommerceException;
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

    /**
     * Pembeli kembali dari penyedia: tarik dana di server. Parameter URL tidak dipercaya;
     * yang ditarik hanya pembayaran tersimpan milik pesanan ini.
     */
    public function returned(Order $order, PaymentManager $payments): RedirectResponse
    {
        $page = ($order->locale === 'en' ? '/en' : '')."/pesanan/$order->uuid";
        $gateway = $payments->get($order->payment_method);
        $payment = $order->payments()->where('gateway', $order->payment_method)->where('status', 'pending')->latest('id')->first();

        if (! $gateway instanceof CapturesPayment || $payment === null || ! $order->capturable()) {
            return redirect($page);
        }

        try {
            // Jalur yang sama dengan webhook: idempoten, dan diulang antrean bila WooCommerce gagal.
            if ($event = $gateway->capture($payment)) {
                ProcessWebhook::accept($gateway->key(), $event);
            }
        } catch (PaymentException $e) {
            return redirect($page)->with('error', $e->getMessage());
        } catch (WooCommerceException $e) {
            report($e); // Hanya terjadi bila antrean "sync"; webhook penyedia menjadi cadangan.
        }

        return redirect($page);
    }
}
