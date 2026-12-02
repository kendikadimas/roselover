<?php

namespace App\Services\WooCommerce;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

final class Html
{
    /** Deskripsi produk dari wp-admin dirender sebagai HTML, jadi disaring dulu. */
    public static function clean(string $html): string
    {
        static $sanitizer;
        $sanitizer ??= new HtmlSanitizer((new HtmlSanitizerConfig)->allowSafeElements());

        return trim($sanitizer->sanitize($html));
    }
}
