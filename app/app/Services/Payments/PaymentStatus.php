<?php

namespace App\Services\Payments;

enum PaymentStatus: string
{
    case Paid = 'paid';
    case Expired = 'expired';
    case Failed = 'failed';
}
