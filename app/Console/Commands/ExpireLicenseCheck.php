<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Console\Commands;

use App\Models\License;
use Illuminate\Console\Command;

class ExpireLicenseCheck extends Command
{
    protected $signature = 'license:expire-check';
    protected $description = 'Mark expired licenses as expired';

    public function handle(): int
    {
        $count = License::where('status', 'active')
            ->where('expire_at', '<', now())
            ->update(['status' => 'expired']);

        $this->info("Expired {$count} licenses.");
        return self::SUCCESS;
    }
}
