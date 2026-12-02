<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $order_id
 * @property string $provider
 * @property string $provider_ref
 * @property string|null $capture_ref
 * @property string $status
 * @property string $currency
 * @property float $amount
 * @property string|null $redirect_url
 * @property Order $order
 */
class Payment extends Model
{
    protected $guarded = [];

    protected $casts = ['amount' => 'float'];

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
