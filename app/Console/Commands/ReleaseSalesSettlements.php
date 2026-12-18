<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Console\Commands;

use App\Models\SalesSettlement;
use Illuminate\Console\Command;

class ReleaseSalesSettlements extends Command
{
    protected $signature = 'sales:settlements-release';

    protected $description = '观察期届满的专业销售结算转为待结算';

    public function handle(): int
    {
        $count = SalesSettlement::releasable()->update(['status' => 'ready']);
        $this->info("已释放 {$count} 笔结算");
        return self::SUCCESS;
    }
}