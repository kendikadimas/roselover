<?php

namespace App\Services\WooCommerce\Dto;

final readonly class Customer
{
    public function __construct(
        public int $id,
        public string $email,
        public string $firstName,
        public string $lastName,
    ) {}

    /** @param  array<string, mixed>  $d */
    public static function fromArray(array $d): self
    {
        return new self((int) $d['id'], (string) $d['email'], (string) ($d['first_name'] ?? ''), (string) ($d['last_name'] ?? ''));
    }
}
