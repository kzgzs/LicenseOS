<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Console\Commands;

use Illuminate\Console\Command;

class ExpireAdCampaigns extends Command
{
    protected $signature = 'ads:expire';
    protected $description = 'Expire ad campaigns that have passed their end date';

    public function handle(): int
    {
        $adService = app(\App\Services\AdService::class);
        $count = $adService->expireAds();
        $this->info("Expired {$count} ad campaigns.");
        return self::SUCCESS;
    }
}
