<?php

namespace App\Console\Commands;

use App\Models\SalesPurchaseLink;
use App\Models\SalesQuote;
use Illuminate\Console\Command;

class ExpireSalesLinks extends Command
{
    protected $signature = 'sales:expire-links';

    protected $description = '过期专属购买链接与报价自动失效';

    public function handle(): int
    {
        $links = SalesPurchaseLink::where('status', 'active')
            ->whereNotNull('expires_at')->where('expires_at', '<=', now())
            ->update(['status' => 'expired']);

        $quotes = SalesQuote::whereIn('status', ['approved', 'sent', 'accepted'])
            ->whereNotNull('valid_until')->where('valid_until', '<=', now())
            ->update(['status' => 'expired']);

        // 报价失效时其活跃链接立即失效
        $staleQuoteIds = SalesQuote::whereIn('status', ['expired', 'revoked', 'rejected'])->pluck('id');
        $links += SalesPurchaseLink::where('status', 'active')
            ->whereIn('quote_id', $staleQuoteIds)
            ->update(['status' => 'expired']);

        $this->info("链接失效 {$links} 条，报价失效 {$quotes} 条");
        return self::SUCCESS;
    }
}