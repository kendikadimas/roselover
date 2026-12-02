<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $product_id
 * @property int $variation_id
 * @property string $name
 * @property string $variant
 * @property string $sku
 * @property int $quantity
 * @property int $price_idr
 */
class OrderItem extends Model
{
    public $timestamps = false;

    protected $guarded = [];
}
