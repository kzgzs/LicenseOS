<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Console\Commands;

use Illuminate\Console\Command;

class UpdateExchangeRates extends Command
{
    protected $signature = 'exchange:rates-update';
    protected $description = 'Update currency exchange rates from external API';

    public function handle(): int
    {
        $ledgerService = app(\App\Services\LedgerService::class);
        $ledgerService->updateExchangeRates();
        $this->info('Exchange rates updated successfully.');
        return self::SUCCESS;
    }
}
