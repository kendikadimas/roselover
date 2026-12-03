<?php

namespace App\Http\Requests;

use App\Services\Payments\PaymentManager;
use App\Support\Countries;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s()]{6,20}$/'],
            'first_name' => ['required', 'string', 'max:60'],
            'last_name' => ['required', 'string', 'max:60'],
            'line1' => ['required', 'string', 'max:190'],
            'line2' => ['nullable', 'string', 'max:190'],
            'city' => ['required', 'string', 'max:90'],
            'state' => ['nullable', 'string', 'max:90'],
            'postcode' => ['required', 'string', 'max:20'],
            'country' => ['required', Rule::in(array_keys(Countries::list('en')))],
            'payment' => ['required', Rule::in(array_keys(app(PaymentManager::class)->enabled()))],
            'expected_total' => ['required', 'numeric', 'min:0'],
        ];
    }
}
