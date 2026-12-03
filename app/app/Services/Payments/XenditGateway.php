<?php

namespace App\Services\Payments;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Xendit Payment Session, mode PAYMENT_LINK: halaman kartu di-host Xendit.
 * Belum diuji dengan kunci asli, lihat docs/SPIKE-CHECKOUT.md.
 *
 * @see https://docs.xendit.co/apidocs/create-session
 */
class XenditGateway implements PaymentGateway
{
    public function key(): string
    {
        return 'xendit';
    }

    public function title(): string
    {
        return 'Kartu (Xendit)';
    }

    public function configured(): bool
    {
        return (string) config('services.xendit.secret_key') !== '';
    }

    public function chargeCurrency(): string
    {
        return 'IDR';
    }

    public function start(Order $order): PaymentSession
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

        $expires = $response->json('expires_at');

        return new PaymentSession(
            (string) $response->json('payment_link_url'),
            (string) $response->json('payment_session_id'),
            // Bawaan Xendit 30 menit bila respons tidak menyebutkannya.
            $expires ? Date::parse($expires) : now()->addMinutes(30),
        );
    }

    public function parseWebhook(Request $request): ?PaymentEvent
    {
        $token = (string) config('services.xendit.webhook_token');
        if ($token === '' || ! hash_equals($token, (string) $request->header('x-callback-token'))) {
            throw InvalidWebhookException::unverified();
        }

        $topic = (string) $request->input('event');
        $session = (string) $request->input('data.payment_session_id');
        if ($topic === '' || $session === '') {
            throw InvalidWebhookException::malformed();
        }

        $status = match ($topic) {
            'payment_session.completed' => PaymentStatus::Paid,
            'payment_session.expired' => PaymentStatus::Expired,
            default => null,
        };
        if ($status === null) {
            return null;
        }

        // reference_id yang kita kirim = "<uuid pesanan>-<urutan>".
        $uuid = substr((string) $request->input('data.reference_id'), 0, 36);
        $amount = $request->input('data.amount');

        return new PaymentEvent(
            type: $topic,
            externalId: $session,
            status: $status,
            orderUuid: Str::isUuid($uuid) ? $uuid : null,
            amount: is_numeric($amount) ? (float) $amount : null,
            currency: $request->input('data.currency'),
            captureRef: $request->input('data.payment_id'),
        );
    }
}
