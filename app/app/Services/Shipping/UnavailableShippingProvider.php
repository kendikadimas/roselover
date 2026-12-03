<?php

namespace App\Services\Shipping;

use App\Models\Order;
use Carbon\CarbonInterface;

/** Dasar: semua operasi "belum tersedia" sampai kelas turunan benar-benar mengisinya. */
abstract class UnavailableShippingProvider implements ShippingRateProvider
{
    public function quote(string $country, float $weightKg): ShippingQuote
    {
        $this->unavailable('tarif');
    }

    public function createShipment(Order $order): Shipment
    {
        $this->unavailable('pembuatan resi');
    }

    public function schedulePickup(CarbonInterface $date, array $trackingNumbers): string
    {
        $this->unavailable('jadwal pickup');
    }

    public function track(string $trackingNumber): TrackingStatus
    {
        $this->unavailable('pelacakan');
    }

    private function unavailable(string $operation): never
    {
        throw new ShippingNotAvailableException(class_basename(static::class).": $operation belum tersedia.");
    }
}
