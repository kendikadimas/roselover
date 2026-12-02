<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property array<string, int> $items
 */
class Cart extends Model
{
    protected $guarded = [];

    protected $casts = ['items' => 'array'];
}
