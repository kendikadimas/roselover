<?php

namespace App\Services\Shop;

use App\Models\Order;
use App\Models\User;
use App\Services\Shipping\ShippingRateProvider;
use App\Services\WooCommerce\Dto\Customer;
use App\Services\WooCommerce\Dto\Order as WooOrder;
use App\Services\WooCommerce\WooCommerceClient;
use App\Services\WooCommerce\WooCommerceException;
use App\Support\Currency;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Checkout
{
    public function __construct(
        private readonly CartService $cart,
        private readonly ShippingRateProvider $shipping,
        private readonly Currency $currency,
        private readonly WooCommerceClient $woo,
    ) {}

    /** Mata uang yang BENAR-BENAR ditagihkan penyedia (lihat docs/PAYMENT-SHIPPING-SETUP.md). */
    public function chargeCurrency(string $payment): string
    {
        if ($payment === 'paypal') {
            $display = $this->currency->current();

            return in_array($display, (array) config('services.paypal.currencies'), true) ? $display : 'USD';
        }

        return 'IDR';
    }

    /**
     * Satu-satunya perhitungan total: dipakai untuk tampilan maupun pembuatan pesanan.
     *
     * @param  list<CartLine>  $lines
     */
    public function totals(array $lines, string $country, string $payment): Totals
    {
        $subtotal = array_sum(array_map(fn (CartLine $l) => $l->total(), $lines));
        $weight = array_sum(array_map(fn (CartLine $l) => $l->weight * $l->quantity, $lines));
        $shipping = $this->shipping->quote($country, round($weight, 3));
        $total = $subtotal + $shipping->costIdr;
        $code = $this->chargeCurrency($payment);
        $rate = $this->currency->rate($code);

        return new Totals($subtotal, $shipping, 0, $total, $code, $rate, $this->currency->convert($total, $code, $rate), 0);
    }

    /**
     * Cek stok tepat sebelum membuat pesanan, buat pesanan pending di WooCommerce, simpan mirror.
     * Kunci global membuat dua checkout bersamaan saling melihat reservasi masing-masing.
     * ponytail: satu kunci untuk semua; per-SKU bila throughput butuh.
     *
     * @param  array<string, mixed>  $data  hasil CheckoutRequest
     *
     * @throws CartChangedException|WooCommerceException
     */
    public function place(array $data, ?User $user): Order
    {
        return Cache::lock('checkout', 60)->block(20, function () use ($data, $user) {
            ['lines' => $lines, 'notices' => $notices] = $this->cart->resolve();
            if ($lines === [] || $notices !== []) {
                throw new CartChangedException(implode(' ', $notices) ?: __('cart.empty'));
            }

            $totals = $this->totals($lines, $data['country'], $data['payment']);
            // Bukan mempercayai klien: hanya memastikan yang ditagih = yang tadi ditampilkan.
            if (abs((float) $data['expected_total'] - $totals->charge) > 0.001) {
                throw new CartChangedException(__('checkout.stock_changed'));
            }

            $order = $this->mirror($data, $user, $lines, $totals);

            try {
                $woo = WooOrder::fromArray($this->woo->post('orders', $this->payload($order, $lines, $totals)));
            } catch (WooCommerceException $e) {
                // Bila WooCommerce sempat membuat pesanan tapi responsnya hilang, admin perlu mengecek.
                $order->update(['status' => 'failed', 'needs_attention' => true]);
                throw $e;
            }

            $order->update(['wc_order_id' => $woo->id, 'number' => $woo->number, 'status' => 'pending']);
            $this->cart->save([]);

            return $order;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<CartLine>  $lines
     */
    private function mirror(array $data, ?User $user, array $lines, Totals $totals): Order
    {
        return DB::transaction(function () use ($data, $user, $lines, $totals) {
            $order = Order::create([
                'uuid' => (string) Str::uuid(),
                'user_id' => $user?->id,
                'email' => $data['email'],
                'status' => 'creating',
                'locale' => app()->getLocale(),
                'currency' => $totals->currency,
                'total' => $totals->charge,
                'exchange_rate' => $totals->rate,
                'subtotal_idr' => $totals->subtotalIdr,
                'shipping_idr' => $totals->shipping->costIdr,
                'discount_idr' => $totals->discountIdr,
                'total_idr' => $totals->totalIdr,
                'points_redeemed' => $totals->points,
                'address' => array_intersect_key($data, array_flip(['first_name', 'last_name', 'phone', 'line1', 'line2', 'city', 'state', 'postcode', 'country'])),
                'payment_method' => $data['payment'],
            ]);
            $order->items()->createMany(array_map(fn (CartLine $l) => [
                'product_id' => $l->productId,
                'variation_id' => $l->variationId,
                'name' => $l->name,
                'variant' => $l->variant,
                'sku' => $l->sku,
                'quantity' => $l->quantity,
                'price_idr' => $l->price,
            ], $lines));

            return $order;
        });
    }

    /**
     * @param  list<CartLine>  $lines
     * @return array<string, mixed>
     */
    private function payload(Order $order, array $lines, Totals $totals): array
    {
        $a = $order->address;
        $address = [
            'first_name' => $a['first_name'], 'last_name' => $a['last_name'] ?? '',
            'address_1' => $a['line1'] ?? '', 'address_2' => $a['line2'] ?? '', 'city' => $a['city'] ?? '',
            'state' => $a['state'] ?? '', 'postcode' => $a['postcode'] ?? '', 'country' => $a['country'],
        ];

        return array_filter([
            'status' => 'pending',
            'set_paid' => false,
            'currency' => 'IDR',
            'customer_id' => $this->wooCustomerId($order),
            'payment_method' => $order->payment_method,
            'payment_method_title' => $order->payment_method === 'paypal' ? 'PayPal' : 'Kartu (Xendit)',
            'billing' => [...$address, 'email' => $order->email, 'phone' => $a['phone'] ?? ''],
            'shipping' => [...$address, 'phone' => $a['phone'] ?? ''],
            // subtotal/total eksplisit: WooCommerce memakai harga yang sama dengan yang divalidasi.
            'line_items' => array_map(fn (CartLine $l) => array_filter([
                'product_id' => $l->productId,
                'variation_id' => $l->variationId,
                'quantity' => $l->quantity,
                'subtotal' => (string) $l->total(),
                'total' => (string) $l->total(),
            ]), $lines),
            'shipping_lines' => [['method_id' => 'flat_rate', 'method_title' => $totals->shipping->label, 'total' => (string) $totals->shipping->costIdr]],
            'fee_lines' => $totals->discountIdr > 0
                ? [['name' => 'Potongan poin', 'tax_status' => 'none', 'total' => (string) -$totals->discountIdr]]
                : [],
            'meta_data' => [
                ['key' => '_laravel_order_uuid', 'value' => $order->uuid],
                ['key' => '_charge_currency', 'value' => $totals->currency],
                ['key' => '_charge_amount', 'value' => (string) $totals->charge],
                ['key' => '_charge_rate_idr', 'value' => (string) $totals->rate],
            ],
        ], fn ($value) => $value !== null && $value !== []);
    }

    /** Tautkan ke pelanggan WooCommerce bila emailnya sudah terdaftar di sana. */
    private function wooCustomerId(Order $order): ?int
    {
        if ($order->user_id === null) {
            return null;
        }
        try {
            $found = $this->woo->get('customers', ['email' => $order->email]);
        } catch (WooCommerceException) {
            return null;
        }

        return isset($found[0]) ? Customer::fromArray($found[0])->id : null;
    }
}
