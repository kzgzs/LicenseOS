<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Listeners;

use App\Events\OrderPaid;
use App\Models\RevenueRecord;
use App\Services\TierService;

class RecordCommissionRevenueListener
{
    public function __construct(
        protected TierService $tierService
    ) {}

    public function handle(OrderPaid $event): void
    {
        $order = $event->order;
        $tenant = $order->tenant;

        // Record commission as platform revenue
        $rate = $this->tierService->getEffectiveCommissionRate($tenant);
        $platformFee = $order->amount * ($rate / 100);

        RevenueRecord::record('commission', $platformFee, $order, 'Sales commission: Order #' . $order->id);

        // Update tenant stats
        $tenant->increment('total_sales');
        $tenant->increment('total_revenue', $order->amount * 100); // store in cents

        // Re-evaluate developer tier
        $this->tierService->evaluateDeveloperTier($tenant);
    }
}
