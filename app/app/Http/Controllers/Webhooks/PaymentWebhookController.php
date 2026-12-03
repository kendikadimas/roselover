<?php

namespace App\Http\Controllers\Webhooks;

use App\Jobs\ProcessWebhook;
use App\Models\WebhookEvent;
use App\Services\Payments\InvalidWebhookException;
use App\Services\Payments\PaymentManager;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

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
            // Dedupe per gateway + jenis event + id eksternal. Catat dan antrekan dalam satu
            // transaksi: gagal salah satu = penyedia akan mengirim ulang.
            DB::transaction(function () use ($gateway, $event) {
                $record = WebhookEvent::record($gateway, "$event->type:$event->externalId", $event->type, $event->toArray());
                if ($record) {
                    ProcessWebhook::dispatch($record->id);
                }
            });
        }

        return response('ok');
    }
}
