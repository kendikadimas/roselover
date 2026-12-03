<?php

namespace App\Services\Payments;

/** Kejadian pembayaran yang netral terhadap penyedia. */
final readonly class PaymentEvent
{
    public function __construct(
        public string $type,
        public string $externalId,
        public PaymentStatus $status,
        public ?string $orderUuid = null,
        public ?float $amount = null,
        public ?string $currency = null,
        public ?string $captureRef = null,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [...get_object_vars($this), 'status' => $this->status->value];
    }

    /** @param  array<string, mixed>  $d */
    public static function fromArray(array $d): self
    {
        return new self(
            (string) $d['type'],
            (string) $d['externalId'],
            PaymentStatus::from((string) $d['status']),
            $d['orderUuid'] ?? null,
            isset($d['amount']) ? (float) $d['amount'] : null,
            $d['currency'] ?? null,
            $d['captureRef'] ?? null,
        );
    }
}
