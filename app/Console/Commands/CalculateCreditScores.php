<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Console\Commands;

use App\Services\CreditScoreService;
use Illuminate\Console\Command;

class CalculateCreditScores extends Command
{
    protected $signature = 'freelance:calculate-scores {--user= : Calculate for a specific user ID}';
    protected $description = 'Calculate or update developer credit scores';

    public function handle(CreditScoreService $service): int
    {
        if ($userId = $this->option('user')) {
            $score = $service->calculate((int) $userId);
            $this->info("User {$userId}: score={$score->composite_score}, tier={$score->tier}");
            return self::SUCCESS;
        }

        $count = $service->calculateAll();
        $this->info("Calculated credit scores for {$count} developers.");
        return self::SUCCESS;
    }
}
