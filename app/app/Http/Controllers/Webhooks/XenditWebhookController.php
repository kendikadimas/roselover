<?php

namespace App\Http\Controllers\Webhooks;

use App\Jobs\ProcessWebhook;
use App\Models\WebhookEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class XenditWebhookController
{
    public function __invoke(Request $request): Response
    {
        $token = (string) config('services.xendit.webhook_token');
        abort_if($token === '' || ! hash_equals($token, (string) $request->header('x-callback-token')), 401);

        $topic = (string) $request->input('event');
        $session = (string) $request->input('data.payment_session_id');
        abort_if($topic === '' || $session === '', 400);

        // Dokumentasi tidak menyediakan ID event; sesi + jenis event unik untuk satu transisi.
        // Catat dan antrekan dalam satu transaksi: gagal salah satu = Xendit akan mengirim ulang.
        DB::transaction(function () use ($request, $topic, $session) {
            $event = WebhookEvent::record('xendit', "$topic:$session", $topic, $request->only(['event', 'created', 'data']));
            if ($event) {
                ProcessWebhook::dispatch($event->id);
            }
        });

        return response('ok');
    }
}
