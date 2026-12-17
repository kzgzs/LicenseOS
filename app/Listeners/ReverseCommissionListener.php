<?php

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