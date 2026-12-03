<?php

namespace App\Support;

use Locale;
use ResourceBundle;

class Countries
{
    /** @return array<string, string> kode ISO => nama, terurut (butuh ekstensi intl) */
    public static function list(string $locale): array
    {
        $countries = [];
        foreach (ResourceBundle::create('en', 'ICUDATA-region')?->get('Countries') ?? [] as $code => $unused) {
            if (preg_match('/^[A-Z]{2}$/', (string) $code) && ! in_array($code, ['EU', 'EZ', 'UN', 'ZZ', 'XA', 'XB', 'QO'], true)) {
                $countries[$code] = Locale::getDisplayRegion("-$code", $locale) ?: (string) $code;
            }
        }
        asort($countries);

        return $countries;
    }
}
