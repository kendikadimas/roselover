<?php

namespace App\Services\Shipping;

/** Titik ganti untuk DHL asli (MyDHL API) saat akun tersedia. */
interface ShippingRateProvider
{
    /** @throws ShippingUnavailableException */
    public function quote(string $country, float $weightKg): ShippingQuote;
}
