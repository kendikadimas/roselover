<?php

namespace Tests\Feature\Shop;

use App\Models\Order;
use App\Services\Payments\InvalidWebhookException;
use App\Services\Payments\PaymentEvent;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\PaymentSession;
use App\Services\Payments\PaymentStatus;
use Illuminate\Http\Request;

class FakeGateway implements PaymentGateway
{
    public function key(): string
    {
        return 'fake';
    }

    public function title(): string
    {
        return 'Fake';
    }

    public function configured(): bool
    {
        return true;
    }

    public function chargeCurrency(): string
    {
        return 'IDR';
    }

    public function start(Order $order): PaymentSession
    {
        return new PaymentSession('https://fake.test/pay', 'fake-'.$order->uuid, now()->addMinutes(30));
    }

    public function parseWebhook(Request $request): ?PaymentEvent
    {
        if ($request->header('x-fake-token') !== 'ok') {
            throw InvalidWebhookException::unverified();
        }

        return new PaymentEvent(
            type: (string) $request->input('type'),
            externalId: (string) $request->input('id'),
            status: PaymentStatus::from((string) $request->input('status')),
            orderUuid: $request->input('order'),
            amount: (float) $request->input('amount'),
            currency: (string) $request->input('currency'),
            captureRef: 'cap-1',
        );
    }
}
