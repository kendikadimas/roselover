<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CatalogRequest extends FormRequest
{
    public const SORTS = ['terbaru', 'termurah', 'termahal', 'nama'];

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'kategori' => ['nullable', 'string', 'max:100'],
            'ukuran' => ['nullable', 'string', 'max:50'],
            'warna' => ['nullable', 'string', 'max:50'],
            'urut' => ['nullable', 'in:'.implode(',', self::SORTS)],
            'page' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ];
    }

    /** URL filter yang tidak valid cukup diarahkan ke katalog polos. */
    protected function getRedirectUrl(): string
    {
        return $this->url();
    }
}
