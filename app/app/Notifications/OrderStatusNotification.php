<?php

namespace App\Notifications;

use App\Models\Order;
use App\Support\Seo;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Number;

class OrderStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Order $order, public readonly string $event)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $number = ['number' => (string) $this->order->number];
        $mail = (new MailMessage)
            ->subject(__("mail.subject_$this->event", $number))
            ->greeting(__('order.thanks'))
            ->line(__("mail.intro_$this->event"));

        if ($this->event === 'shipped') {
            $mail->line(__('mail.tracking', ['courier' => (string) $this->order->shipping_courier, 'number' => (string) $this->order->tracking_number]));
        }

        foreach ($this->order->items as $item) {
            $mail->line(trim("$item->quantity × $item->name $item->variant"));
        }

        return $mail
            ->line(__('checkout.total').': '.$this->order->currency.' '.Number::format($this->order->total, precision: $this->order->currency === 'IDR' ? 0 : 2, locale: $this->order->locale))
            ->action(__('order.view'), Seo::url('pesanan/'.$this->order->uuid, $this->order->locale));
    }
}
