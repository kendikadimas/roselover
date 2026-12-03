<?php

namespace App\Services\Payments;

use App\Models\Order;

/** Memilih gateway berdasarkan config/shop.php (payments.gateways dan payments.enabled). */
class PaymentManager
{
    /** Gateway terdaftar, aktif atau tidak (webhook pembayaran yang sedang berjalan tetap diterima). */
    public function get(string $key): ?PaymentGateway
    {
        $class = config("shop.payments.gateways.$key");

        return is_string($class) ? app($class) : null;
    }

    /** @return array<string, PaymentGateway> gateway yang boleh dipakai pembayaran baru, sesuai urutan config */
    public function enabled(): array
    {
        $enabled = [];
        foreach ((array) config('shop.payments.enabled') as $key) {
            if ($gateway = $this->get((string) $key)) {
                $enabled[$gateway->key()] = $gateway;
            }
        }

        return $enabled;
    }

    /** Pilihan awal checkout: pembeli luar negeri diarahkan ke PayPal bila aktif. */
    public function defaultKey(string $country): string
    {
        $keys = array_keys($this->enabled());

        return $country !== 'ID' && in_array('paypal', $keys, true) ? 'paypal' : ($keys[0] ?? '');
    }

    /** @throws PaymentException */
    public function active(string $key): PaymentGateway
    {
        return $this->enabled()[$key] ?? throw new PaymentException(__('checkout.payment_unavailable'));
    }

    /**
     * Mulai pembayaran dan catat. Mengembalikan URL tujuan pembeli.
     *
     * @throws PaymentException
     */
    public function start(Order $order): string
    {
        $gateway = $this->active($order->payment_method);
        $session = $gateway->start($order);
        $order->payments()->create([
            'gateway' => $gateway->key(),
            'provider_ref' => $session->externalId,
            'status' => 'pending',
            'currency' => $order->currency,
            'amount' => $order->total,
            'redirect_url' => $session->redirectUrl,
        ]);

        return $session->redirectUrl;
    }
}
