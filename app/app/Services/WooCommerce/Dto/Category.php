<?php

namespace App\Services\WooCommerce\Dto;

final readonly class Category
{
    public function __construct(
        public int $id,
        public string $name,
        public string $slug,
        public int $count,
        public ?string $image,
    ) {}

    /** @param  array<string, mixed>  $d */
    public static function fromArray(array $d): self
    {
        return new self((int) $d['id'], (string) $d['name'], (string) $d['slug'], (int) ($d['count'] ?? 0), $d['image']['src'] ?? null);
    }
}
