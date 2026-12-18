<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Listeners;

use App\Events\OrderPaid;
use App\Notifications\OrderPaidNotification;
use App\Services\LicenseService;

class GenerateLicenseListener
{
    public function __construct(
        protected LicenseService $licenseService,
    ) {}

    public function handle(OrderPaid $event): void
    {
        $this->licenseService->generateForOrder($event->order);

        // Notify buyer via in-app notification
        if ($event->order->user) {
            $event->order->user->notify(new OrderPaidNotification($event->order));
        }
    }
}
