<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExchangeRate extends Model
{
    protected $fillable = ['from_currency', 'to_currency', 'rate', 'fetched_at'];

    protected $casts = [
        'rate' => 'decimal:6',
        'fetched_at' => 'datetime',
    ];

    /**
     * Get current exchange rate.
     */
    public static function getRate(string $from, string $to): float
    {
        if ($from === $to) return 1.0;

        $rate = self::where('from_currency', $from)
            ->where('to_currency', $to)
            ->latest('fetched_at')
            ->first();

        return $rate?->rate ?? 1.0;
    }

    /**
     * Convert amount between currencies.
     */
    public static function convert(float $amount, string $from, string $to): float
    {
        return round($amount * self::getRate($from, $to), 4);
    }
}
