<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Notifications;

use App\Models\AffiliateWithdrawal;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AffiliateWithdrawalNotification extends Notification
{
    use Queueable;

    public function __construct(
        public AffiliateWithdrawal $withdrawal,
        public string $event,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $title = match ($this->event) {
            'paid' => __('affiliate.notify_paid_title'),
            'rejected' => __('affiliate.notify_rejected_title'),
            default => __('affiliate.notify_failed_title'),
        };
        return [
            'title' => $title,
            'message' => __('affiliate.notify_message', [
                'amount' => number_format((float) $this->withdrawal->amount, 2),
            ]),
            'withdrawal_id' => $this->withdrawal->id,
            'url' => route('affiliate.index'),
        ];
    }
}