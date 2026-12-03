<?php

namespace App\Services\Shipping;

use RuntimeException;

/** Operasi belum dibangun. Berbeda dari ShippingUnavailableException (tujuan/berat tidak dilayani). */
class ShippingNotAvailableException extends RuntimeException {}
