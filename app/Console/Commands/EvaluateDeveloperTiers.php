<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Console\Commands;

use Illuminate\Console\Command;

class EvaluateDeveloperTiers extends Command
{
    protected $signature = 'tiers:evaluate';
    protected $description = 'Evaluate and update developer tier levels based on performance';

    public function handle(): int
    {
        $tierService = app(\App\Services\TierService::class);
        $results = $tierService->evaluateAllDevelopers();

        $this->info("Evaluated all developers. " . count($results) . " tier changes:");

        foreach ($results as $change) {
            $this->line("  Tenant #{$change['tenant_id']}: {$change['old_level']} → {$change['new_level']}");
        }

        return self::SUCCESS;
    }
}
