<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Notifications;

use App\Models\License;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LicenseExpiringNotification extends Notification
{
    use Queueable;

    public function __construct(protected License $license) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $daysLeft = $this->license->expire_at
            ? now()->diffInDays($this->license->expire_at, false)
            : null;

        return [
            'title' => __('notification.license_expiring_title'),
            'message' => __('notification.license_expiring_message', [
                'product' => $this->license->product?->name ?? 'N/A',
                'days' => max(0, (int) $daysLeft),
            ]),
            'license_id' => $this->license->id,
            'icon' => 'exclamation-triangle',
            'url' => route('my-licenses'),
        ];
    }
}
