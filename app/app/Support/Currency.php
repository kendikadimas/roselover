<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Katalog selalu IDR. Mata uang lain dikonversi memakai "IDR per 1 unit". */
class Currency
{
    /** @return array<string, float> kode => IDR per 1 unit */
    public function rates(): array
    {
        $cached = Cache::get('fx.rates');
        if (is_array($cached)) {
            return $cached;
        }

        $fallback = array_map(fn (array $c) => (float) $c['rate'], (array) config('shop.currencies'));
        try {
            $quotes = implode(',', array_diff(array_keys($fallback), ['USD']));
            $rows = Http::timeout(4)->get((string) config('shop.rates_url'), ['base' => 'USD', 'quotes' => $quotes])->throw()->json();
            $perUsd = array_column($rows, 'rate', 'quote') + ['USD' => 1];
            $rates = $fallback;
            foreach (array_keys($fallback) as $code) {
                if ($code !== 'IDR' && ! empty($perUsd[$code]) && ! empty($perUsd['IDR'])) {
                    $rates[$code] = $perUsd['IDR'] / $perUsd[$code];
                }
            }
            Cache::put('fx.rates', $rates, now()->addHours(6));

            return $rates;
        } catch (Throwable $e) {
            report($e);
            Cache::put('fx.rates', $fallback, now()->addMinutes(5));

            return $fallback;
        }
    }

    public function rate(string $code): float
    {
        return $this->rates()[$code] ?? 1.0;
    }

    public function decimals(string $code): int
    {
        return (int) config("shop.currencies.$code.decimals", 2);
    }

    public function convert(int $idr, string $code, ?float $rate = null): float
    {
        return round($idr / ($rate ?? $this->rate($code)), $this->decimals($code));
    }

    public function current(): string
    {
        $code = (string) session('currency', 'IDR');

        return config()->has("shop.currencies.$code") ? $code : 'IDR';
    }
}
