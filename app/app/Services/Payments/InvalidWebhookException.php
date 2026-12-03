<?php

namespace App\Services\Payments;

use RuntimeException;

/** Kode exception = status HTTP yang dikembalikan ke pengirim. */
class InvalidWebhookException extends RuntimeException
{
    public static function unverified(): self
    {
        return new self('Pengirim webhook tidak terverifikasi.', 401);
    }

    /** Verifikasi sedang tidak bisa dilakukan: minta penyedia mengirim ulang. */
    public static function unavailable(): self
    {
        return new self('Verifikasi webhook sedang tidak tersedia.', 503);
    }

    public static function malformed(): self
    {
        return new self('Isi webhook tidak dikenali.', 400);
    }
}
