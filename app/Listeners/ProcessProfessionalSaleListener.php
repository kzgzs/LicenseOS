<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Listeners;

use App\Events\OrderPaid;
use App\Services\Sales\ProfessionalSalesService;

/**
 * 专业销售订单支付完成：关闭专属购买入口、固化交易快照、生成结算账。
 */
class ProcessProfessionalSaleListener
{
    public function __construct(
        protected ProfessionalSalesService $salesService,
    ) {}

    public function handle(OrderPaid $event): void
    {
        $order = $event->order;
        if ($order->isProfessionalSale()) {
            $this->salesService->closeAfterPayment($order);
        }
    }
}