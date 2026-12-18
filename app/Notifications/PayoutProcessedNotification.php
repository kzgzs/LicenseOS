<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Notifications;

use App\Models\Payout;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PayoutProcessedNotification extends Notification
{
    use Queueable;

    public function __construct(protected Payout $payout) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => __('notification.payout_processed_title'),
            'message' => __('notification.payout_processed_message', [
                'amount' => number_format((float) $this->payout->amount, 2),
            ]),
            'payout_id' => $this->payout->id,
            'icon' => 'banknotes',
            'url' => route('developer.payouts.index'),
        ];
    }
}
