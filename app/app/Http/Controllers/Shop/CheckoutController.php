<?php

namespace App\Http\Controllers\Shop;

use App\Http\Requests\CheckoutRequest;
use App\Services\Payments\PaymentException;
use App\Services\Payments\Xendit;
use App\Services\Shipping\ShippingUnavailableException;
use App\Services\Shop\CartChangedException;
use App\Services\Shop\CartService;
use App\Services\Shop\Checkout;
use App\Services\Shop\OrderStatus;
use App\Services\WooCommerce\WooCommerceException;
use App\Support\Countries;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class CheckoutController
{
    public function show(Request $request, CartService $cart, Checkout $checkout, Xendit $xendit): Response|RedirectResponse
    {
        $query = $request->validate([
            'country' => ['nullable', 'string', 'size:2'],
            'payment' => ['nullable', 'in:xendit,paypal'],
        ]);
        $countries = Countries::list(app()->getLocale());
        $country = isset($countries[$query['country'] ?? '']) ? $query['country'] : 'ID';
        $payment = $query['payment'] ?? ($country === 'ID' ? 'xendit' : 'paypal');
        $prefix = app()->getLocale() === 'en' ? '/en' : '';

        try {
            ['lines' => $lines, 'notices' => $notices] = $cart->resolve();
        } catch (WooCommerceException $e) {
            report($e);

            return redirect("$prefix/keranjang")->with('error', __('cart.store_down'));
        }
        if ($lines === []) {
            return redirect("$prefix/keranjang")->with('error', implode(' ', $notices) ?: __('cart.empty'));
        }

        $totals = null;
        try {
            $totals = $checkout->totals($lines, $country, $payment);
        } catch (ShippingUnavailableException) {
            $notices[] = __('checkout.too_heavy');
        }

        return Inertia::render('shop/checkout', [
            'lines' => $lines,
            'notices' => $notices,
            'totals' => $totals,
            'country' => $country,
            'payment' => $payment,
            'countries' => $countries,
            'configured' => ['xendit' => $xendit->configured(), 'paypal' => (string) config('services.paypal.client_id') !== ''],
        ])->withViewData('seo', Seo::make(__('checkout.title'), __('checkout.title'), 'checkout', noindex: true));
    }

    public function store(CheckoutRequest $request, Checkout $checkout, Xendit $xendit): HttpResponse
    {
        try {
            $order = $checkout->place($request->validated(), $request->user());
        } catch (CartChangedException $e) {
            return back()->with('error', $e->getMessage());
        } catch (ShippingUnavailableException) {
            return back()->with('error', __('checkout.too_heavy'));
        } catch (WooCommerceException $e) {
            report($e);

            return back()->with('error', __('cart.store_down'));
        }

        app(OrderStatus::class)->notify($order, 'created');
        $page = ($order->locale === 'en' ? '/en' : '')."/pesanan/$order->uuid";

        if ($order->payment_method === 'xendit') {
            try {
                // Navigasi penuh ke halaman pembayaran Xendit.
                return Inertia::location((string) $xendit->createSession($order)->redirect_url);
            } catch (PaymentException $e) {
                return redirect($page)->with('error', $e->getMessage());
            }
        }

        return redirect($page);
    }
}
