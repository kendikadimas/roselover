<?php

namespace App\Services\Shipping;

/** Tarif dari tabel zona/berat di config/shop.php; resi diisi manual. */
class FlatRateShippingProvider extends UnavailableShippingProvider
{
    public function quote(string $country, float $weightKg): ShippingQuote
    {
        $placeholder = (bool) config('shop.shipping.placeholder');

        foreach ((array) config('shop.shipping.zones') as $zone => $rule) {
            if (! in_array($country, $rule['countries'], true) && ! in_array('*', $rule['countries'], true)) {
                continue;
            }
            // Baris pertama (urut naik) yang batas beratnya menampung paket.
            foreach ($rule['rates'] as $tier) {
                if ($weightKg <= $tier['max_kg']) {
                    $label = $rule['label'].($placeholder ? ' (PLACEHOLDER)' : '');

                    return new ShippingQuote($zone, $label, (int) $tier['rate_idr'], $placeholder);
                }
            }
            throw new ShippingUnavailableException("Berat $weightKg kg melebihi batas zona $zone.");
        }

        throw new ShippingUnavailableException("Tidak ada zona pengiriman untuk $country.");
    }
}
