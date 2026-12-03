<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\ShipmentRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\Shop\OrderStatus;
use App\Services\WooCommerce\WooCommerceException;
use App\Support\Countries;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Pengiriman Tahap A: salin data ke portal kurir, lalu isi resi di sini. */
class ShipmentController
{
    public function index(Request $request): Response
    {
        $shipped = $request->query('tab') === 'dikirim';
        $countries = Countries::list('en'); // portal kurir memakai nama negara bahasa Inggris

        $orders = Order::query()->with('items')
            ->when($shipped,
                fn ($q) => $q->where('status', 'completed')->whereNotNull('tracking_number')->latest('updated_at'),
                fn ($q) => $q->where('status', 'processing')->oldest('paid_at'))
            ->paginate(20)->withQueryString()
            ->through(fn (Order $o) => [
                'uuid' => $o->uuid,
                'number' => $o->number,
                'needsAttention' => $o->needs_attention,
                'name' => trim(($o->address['first_name'] ?? '').' '.($o->address['last_name'] ?? '')),
                'email' => $o->email,
                'phone' => $o->address['phone'] ?? '',
                'street' => trim(($o->address['line1'] ?? '').' '.($o->address['line2'] ?? '')),
                'city' => $o->address['city'] ?? '',
                'state' => $o->address['state'] ?? '',
                'postcode' => $o->address['postcode'] ?? '',
                'country' => $o->address['country'] ?? '',
                'countryName' => $countries[$o->address['country'] ?? ''] ?? '',
                'weightKg' => round($o->items->sum(fn (OrderItem $i) => (float) ($i->weight_kg ?? config('shop.shipping.default_item_weight_kg')) * $i->quantity), 3),
                'valueIdr' => $o->subtotal_idr - $o->discount_idr,
                'items' => $o->items->map(fn (OrderItem $i) => [
                    'name' => trim("$i->name $i->variant"), 'sku' => $i->sku, 'quantity' => $i->quantity, 'dimensions' => $i->dimensions,
                ])->values(),
                'courier' => $o->shipping_courier,
                'trackingNumber' => $o->tracking_number,
                'pickupDate' => $o->pickup_date?->toDateString(),
            ]);

        return Inertia::render('admin/shipments', ['orders' => $orders, 'tab' => $shipped ? 'dikirim' : 'diproses']);
    }

    public function store(ShipmentRequest $request, Order $order, OrderStatus $status): RedirectResponse
    {
        /** @var array{courier: string, tracking_number: string, pickup_date: string} $data */
        $data = $request->validated();

        try {
            $ok = $status->ship($order, $data['courier'], $data['tracking_number'], $data['pickup_date']);
        } catch (WooCommerceException $e) {
            report($e);

            return back()->with('error', 'WooCommerce tidak bisa dihubungi; tidak ada yang diubah.');
        }

        return $ok
            ? back()->with('success', "Resi pesanan #$order->number tersimpan.")
            : back()->with('error', "Pesanan #$order->number tidak berstatus diproses, jadi tidak bisa dikirim.");
    }
}
