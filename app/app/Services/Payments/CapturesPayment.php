<?php

namespace App\Services\Payments;

use App\Models\Payment;

/** Gateway yang dananya baru ditarik setelah pembeli kembali (server yang menariknya). */
interface CapturesPayment
{
    /**
     * Aman diulang. Null = belum ada hasil pasti; tunggu webhook.
     *
     * @throws PaymentException
     */
    public function capture(Payment $payment): ?PaymentEvent;
}
