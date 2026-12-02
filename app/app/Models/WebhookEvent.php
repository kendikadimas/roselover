<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $provider
 * @property string $event_id
 * @property string $topic
 * @property array<string, mixed> $payload
 * @property Carbon|null $processed_at
 */
class WebhookEvent extends Model
{
    protected $guarded = [];

    protected $casts = ['payload' => 'array', 'processed_at' => 'datetime'];

    /**
     * Catat event. Null = sudah pernah diterima (dijamin unique constraint, aman terhadap balapan).
     *
     * @param  array<string, mixed>  $payload
     */
    public static function record(string $provider, string $eventId, string $topic, array $payload): ?self
    {
        try {
            return self::create(['provider' => $provider, 'event_id' => $eventId, 'topic' => $topic, 'payload' => $payload]);
        } catch (UniqueConstraintViolationException) {
            return null;
        }
    }
}
