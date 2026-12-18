<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Providers;

use App\Events\AdClicked;
use App\Events\OrderPaid;
use App\Events\OrderProcessedV4;
use App\Events\OrderRefunded;
use App\Events\PayoutRequested;
use App\Listeners\CalculateCommissionListener;
use App\Listeners\GenerateLicenseListener;
use App\Listeners\ProcessOrderV4Listener;
use App\Listeners\ProcessPayoutListener;
use App\Listeners\RecordAdRevenueListener;
use App\Listeners\RecordCommissionRevenueListener;
use App\Listeners\ReverseCommissionListener;
use App\Listeners\UpdateProductStatsListener;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        OrderPaid::class => [
            GenerateLicenseListener::class,
            CalculateCommissionListener::class,
            \App\Listeners\ProcessProfessionalSaleListener::class,
            UpdateProductStatsListener::class,
            RecordCommissionRevenueListener::class,
        ],

        OrderRefunded::class => [
            ReverseCommissionListener::class,
        ],

        PayoutRequested::class => [
            ProcessPayoutListener::class,
        ],

        AdClicked::class => [
            RecordAdRevenueListener::class,
        ],

        OrderProcessedV4::class => [
            ProcessOrderV4Listener::class,
        ],
    ];

    public function boot(): void
    {
        //
    }
}
