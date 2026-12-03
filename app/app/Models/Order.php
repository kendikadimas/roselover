<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Mirror pesanan WooCommerce.
 *
 * @property int $id
 * @property string $uuid
 * @property int|null $wc_order_id
 * @property string|null $number
 * @property int|null $user_id
 * @property string $email
 * @property string $status
 * @property bool $needs_attention
 * @property string $locale
 * @property string $currency
 * @property float $total
 * @property float $exchange_rate
 * @property int $subtotal_idr
 * @property int $shipping_idr
 * @property int $discount_idr
 * @property int $total_idr
 * @property int $points_redeemed
 * @property array<string, string> $address
 * @property string $payment_method
 * @property Carbon|null $paid_at
 * @property string|null $shipping_courier
 * @property string|null $tracking_number
 * @property Carbon|null $pickup_date
 * @property Carbon $created_at
 * @property Collection<int, OrderItem> $items
 */
class Order extends Model
{
    protected $guarded = [];

    protected $casts = [
        'address' => 'array',
        'needs_attention' => 'boolean',
        'total' => 'float',
        'exchange_rate' => 'float',
        'paid_at' => 'datetime',
        'pickup_date' => 'date',
    ];

    public function payable(): bool
    {
        return $this->status === 'pending'
            && $this->created_at->gt(now()->subMinutes((int) config('shop.payment_window_minutes')));
    }

    /** Dana hanya boleh ditarik selama stoknya masih ditahan untuk pesanan ini. */
    public function capturable(): bool
    {
        return $this->status === 'pending'
            && $this->created_at->gt(now()->subMinutes((int) config('shop.reservation_minutes')));
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
