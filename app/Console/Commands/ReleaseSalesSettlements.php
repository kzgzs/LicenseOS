<?php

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