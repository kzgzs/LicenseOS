<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Listeners;

use App\Events\AdClicked;
use App\Models\RevenueRecord;

class RecordAdRevenueListener
{
    public function handle(AdClicked $event): void
    {
        $ad = $event->ad;

        // Record revenue from ad click
        RevenueRecord::record('ad', $ad->bid_price, $ad, 'Ad click revenue: ' . $ad->title);
    }
}
