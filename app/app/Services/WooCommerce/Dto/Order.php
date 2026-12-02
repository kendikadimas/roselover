<?php

namespace App\Services\WooCommerce\Dto;

final readonly class Order
{
    /** @param  array<string, mixed>  $meta */
    public function __construct(
        public int $id,
        public string $number,
        public string $status,
        public string $currency,
        public string $total,
        public array $meta,
    ) {}

    /** @param  array<string, mixed>  $d */
    public static function fromArray(array $d): self
    {
        return new self(
            id: (int) $d['id'],
            number: (string) ($d['number'] ?? $d['id']),
            status: (string) $d['status'],
            currency: (string) ($d['currency'] ?? 'IDR'),
            total: (string) ($d['total'] ?? '0'),
            meta: array_column($d['meta_data'] ?? [], 'value', 'key'),
        );
    }
}
