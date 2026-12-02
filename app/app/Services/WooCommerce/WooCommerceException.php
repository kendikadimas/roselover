<?php

namespace App\Services\WooCommerce;

use RuntimeException;

class WooCommerceException extends RuntimeException
{
    public function __construct(string $message, public readonly int $status = 0, public readonly string $errorCode = '')
    {
        parent::__construct($message);
    }
}
