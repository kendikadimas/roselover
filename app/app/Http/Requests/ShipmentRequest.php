<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ShipmentRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'courier' => ['required', 'string', 'max:40'],
            'tracking_number' => ['required', 'string', 'regex:/^[A-Za-z0-9 \-]{4,60}$/'],
            'pickup_date' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
