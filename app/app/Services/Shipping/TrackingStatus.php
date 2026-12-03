<?php

namespace App\Services\Shipping;

final readonly class TrackingStatus
{
    public function __construct(
        public string $code,
        public string $description,
        public bool $delivered = false,
    ) {}
}
