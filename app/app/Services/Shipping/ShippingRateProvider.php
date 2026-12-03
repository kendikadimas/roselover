<?php

namespace App\Services\Shipping;

use App\Models\Order;
use Carbon\CarbonInterface;

/**
 * Satu kurir. Dipilih lewat config `shop.shipping.provider`.
 * Tahap A hanya memakai quote(); resi diisi manual di panel admin.
 * Tiga operasi lain menunggu Tahap B (API kurir), lihat docs/PENGIRIMAN.md.
 */
interface ShippingRateProvider
{
    /** @throws ShippingUnavailableException */
    public function quote(string $country, float $weightKg): ShippingQuote;

    /** @throws ShippingNotAvailableException */
    public function createShipment(Order $order): Shipment;

    /**
     * @param  list<string>  $trackingNumbers
     * @return string kode konfirmasi pickup
     *
     * @throws ShippingNotAvailableException
     */
    public function schedulePickup(CarbonInterface $date, array $trackingNumbers): string;

    /** @throws ShippingNotAvailableException */
    public function track(string $trackingNumber): TrackingStatus;
}
