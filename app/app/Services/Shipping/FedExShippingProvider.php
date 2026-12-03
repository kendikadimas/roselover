<?php

namespace App\Services\Shipping;

/**
 * Kerangka Tahap B. BELUM ada pemanggilan HTTP ke FedEx; jangan set `shop.shipping.provider=fedex`.
 * Prasyarat dan hal yang belum terbukti: docs/PENGIRIMAN.md.
 */
class FedExShippingProvider extends UnavailableShippingProvider {}
