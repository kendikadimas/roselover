<?php

namespace App\Services\Payments;

use App\Models\Order;
use Illuminate\Http\Request;

/** Satu penyedia pembayaran. Nomor kartu tidak boleh pernah melewati server ini. */
interface PaymentGateway
{
    /** Dipakai di URL webhook, kolom payments.gateway, dan orders.payment_method. */
    public function key(): string;

    /** Judul metode bayar yang ditulis ke pesanan WooCommerce. */
    public function title(): string;

    public function configured(): bool;

    /** Mata uang yang BENAR-BENAR ditagihkan. */
    public function chargeCurrency(): string;

    /** @throws PaymentException */
    public function start(Order $order): PaymentSession;

    /**
     * Verifikasi pengirim lalu terjemahkan. Null = event sah yang tidak perlu ditindaklanjuti.
     *
     * @throws InvalidWebhookException
     */
    public function parseWebhook(Request $request): ?PaymentEvent;
}
