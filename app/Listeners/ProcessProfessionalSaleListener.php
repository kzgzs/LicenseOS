<?php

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