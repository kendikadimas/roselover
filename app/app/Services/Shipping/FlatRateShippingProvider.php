<?php

namespace App\Services\Shipping;

/** PLACEHOLDER: tarif flat per zona dari config/shop.php. Bukan tarif DHL. */
class FlatRateShippingProvider implements ShippingRateProvider
{
    public function quote(string $country, float $weightKg): ShippingQuote
    {
        foreach ((array) config('shop.shipping.zones') as $zone => $rule) {
            if (in_array($country, $rule['countries'], true) || in_array('*', $rule['countries'], true)) {
                if ($weightKg > $rule['max_kg']) {
                    throw new ShippingUnavailableException("Berat $weightKg kg melebihi batas zona $zone.");
                }

                return new ShippingQuote($zone, $rule['label'].' (PLACEHOLDER)', (int) $rule['rate_idr'], true);
            }
        }

        throw new ShippingUnavailableException("Tidak ada zona pengiriman untuk $country.");
    }
}
