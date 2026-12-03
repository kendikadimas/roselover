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

    public static function malformed(): self
    {
        return new self('Isi webhook tidak dikenali.', 400);
    }
}
