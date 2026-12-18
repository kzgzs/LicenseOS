<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Console\Commands;

use Illuminate\Console\Command;

class ResetApiQuotas extends Command
{
    protected $signature = 'api:reset-quotas';
    protected $description = 'Reset monthly API quotas for all active keys';

    public function handle(): int
    {
        $quotaService = app(\App\Services\ApiQuotaService::class);
        $count = $quotaService->resetMonthlyQuotas();
        $this->info("Reset quotas for {$count} API keys.");
        return self::SUCCESS;
    }
}
