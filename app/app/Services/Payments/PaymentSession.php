<?php

namespace App\Services\Payments;

use Carbon\CarbonInterface;

final readonly class PaymentSession
{
    public function __construct(
        public string $redirectUrl,
        public string $externalId,
        public CarbonInterface $expiresAt,
    ) {}
}
