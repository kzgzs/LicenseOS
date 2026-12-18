<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class OrderPaidNotification extends Notification
{
    use Queueable;

    public function __construct(protected Order $order) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => __('notification.order_paid_title'),
            'message' => __('notification.order_paid_message', [
                'product' => $this->order->product?->name ?? 'N/A',
                'amount' => number_format((float) $this->order->amount, 2),
            ]),
            'order_id' => $this->order->id,
            'icon' => 'shopping-cart',
            'url' => route('my-orders'),
        ];
    }
}
