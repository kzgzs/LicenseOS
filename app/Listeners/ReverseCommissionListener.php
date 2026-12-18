<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Listeners;

use App\Events\OrderRefunded;
use App\Services\CommissionService;
use Illuminate\Contracts\Queue\ShouldQueue;

class ReverseCommissionListener implements ShouldQueue
{
    public int $tries = 3;
    public int $backoff = 30;

    public function __construct(
        protected CommissionService $commissionService,
    ) {}

    public function handle(OrderRefunded $event): void
    {
        $order = $event->order;

        // 冲回佣金与收益（保留记录标记冲回，不物理删除，保证可审计）
        $this->commissionService->reverseForOrder($order);

        // Revoke associated licenses
        $order->licenses()->update(['status' => 'revoked']);
    }
}