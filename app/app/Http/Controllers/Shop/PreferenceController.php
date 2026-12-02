<?php

namespace App\Http\Controllers\Shop;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PreferenceController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'currency' => ['required', Rule::in(array_keys((array) config('shop.currencies')))],
        ]);
        $request->session()->put('currency', $data['currency']);

        return back();
    }
}
