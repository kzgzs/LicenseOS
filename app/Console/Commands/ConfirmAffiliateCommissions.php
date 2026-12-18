<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Console\Commands;

use App\Services\CommissionService;
use Illuminate\Console\Command;

class ConfirmAffiliateCommissions extends Command
{
    protected $signature = 'affiliate:confirm-commissions';

    protected $description = '确认超过确认期的推广佣金（待确认 → 可提现余额）';

    public function handle(CommissionService $service): int
    {
        $count = $service->confirmDueCommissions();
        $this->info("已确认 {$count} 笔推广佣金");
        return self::SUCCESS;
    }
}