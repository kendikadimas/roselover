<?php

namespace App\Services\Shipping;

/** Hasil pembuatan pengiriman. Dokumen berupa isi berkas PDF. */
final readonly class Shipment
{
    public function __construct(
        public string $trackingNumber,
        public ?string $labelPdf = null,
        public ?string $customsInvoicePdf = null,
    ) {}
}
