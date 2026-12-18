<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        // Process unprocessed platform events every minute
        $schedule->command('platform:process-events')->everyMinute();

        // Auto-expire licenses daily
        $schedule->command('license:expire-check')->daily();

        // Expire finished ad campaigns daily
        $schedule->command('ads:expire')->dailyAt('00:05');

        // Reset API quotas monthly
        $schedule->command('api:reset-quotas')->monthlyOn(1, '00:00');

        // Evaluate developer tiers weekly
        $schedule->command('tiers:evaluate')->weeklyOn(1, '02:00');

        // Update exchange rates every 6 hours
        $schedule->command('exchange:rates-update')->everySixHours();

        // Auto-approve freelance milestones after review period
        $schedule->command('freelance:auto-approve')->hourly();

        // Calculate developer credit scores daily
        $schedule->command('freelance:calculate-scores')->dailyAt('03:00');

        // 推广佣金确认期届满自动确认
        $schedule->command('affiliate:confirm-commissions')->hourly();

        // 专业销售接待跟进检查
        $schedule->command('sales:follow-up-check')->hourly();

        // 专业销售结算观察期释放
        $schedule->command('sales:settlements-release')->dailyAt('02:30');

        // 专属链接与报价过期失效
        $schedule->command('sales:expire-links')->dailyAt('00:10');
    }

    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');
        require base_path('routes/console.php');
    }
}
