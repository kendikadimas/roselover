<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Http;

/**
 * Xendit Payment Session, mode PAYMENT_LINK: halaman kartu di-host Xendit.
 * Nomor kartu tidak pernah menyentuh server ini.
 *
 * @see https://docs.xendit.co/apidocs/create-session
 */
class Xendit
{
    public function configured(): bool
    {
        return (string) config('services.xendit.secret_key') !== '';
    }

    public function createSession(Order $order): Payment
    {
        if (! $this->configured()) {
            throw new PaymentException(__('checkout.payment_unavailable'));
        }

        $base = rtrim((string) config('services.xendit.return_base'), '/').($order->locale === 'en' ? '/en' : '');
        $return = "$base/pesanan/$order->uuid";

        $response = Http::withBasicAuth((string) config('services.xendit.secret_key'), '')
            ->acceptJson()
            ->timeout(20)
            ->post('https://api.xendit.co/sessions', [
                // Harus unik per sesi, termasuk saat pembeli mencoba bayar lagi.
                'reference_id' => $order->uuid.'-'.($order->payments()->count() + 1),
                'session_type' => 'PAY',
                'mode' => 'PAYMENT_LINK',
                'amount' => (int) round($order->total),
                'currency' => $order->currency,
                'country' => 'ID',
                'allowed_payment_channels' => ['CARDS'],
                'locale' => $order->locale,
                'description' => 'Roselover #'.$order->number,
                // Xendit hanya menerima URL kembali https.
                ...(str_starts_with($return, 'https://') ? ['success_return_url' => $return, 'cancel_return_url' => $return] : []),
            ]);

        if ($response->failed() || ! $response->json('payment_session_id')) {
            report(new PaymentException('Xendit HTTP '.$response->status().': '.$response->json('error_code').' '.$response->json('message')));
            throw new PaymentException(__('checkout.payment_failed'));
        }

        return $order->payments()->create([
            'provider' => 'xendit',
            'provider_ref' => (string) $response->json('payment_session_id'),
            'status' => 'pending',
            'currency' => $order->currency,
            'amount' => $order->total,
            'redirect_url' => (string) $response->json('payment_link_url'),
        ]);
    }
}
