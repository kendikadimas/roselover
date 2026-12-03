<?php

namespace App\Http\Controllers\Webhooks;

use App\Jobs\ProcessWebhook;
use App\Services\Payments\InvalidWebhookException;
use App\Services\Payments\PaymentManager;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PaymentWebhookController
{
    public function __invoke(Request $request, string $gateway, PaymentManager $payments): Response
    {
        $driver = $payments->get($gateway);
        abort_if($driver === null, 404);

        try {
            $event = $driver->parseWebhook($request);
        } catch (InvalidWebhookException $e) {
            abort($e->getCode());
        }

        if ($event !== null) {
            ProcessWebhook::accept($gateway, $event);
        }

        return response('ok');
    }
}
