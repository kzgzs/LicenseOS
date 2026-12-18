<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesAuthorization extends Model
{
    protected $fillable = [
        'product_id', 'sales_profile_id', 'status', 'expires_at',
        'region_scope', 'industry_scope', 'can_quote',
        'price_min', 'price_max', 'requires_approval', 'can_create_link',
        'revenue_mode', 'revenue_rate', 'revenue_fixed', 'observation_days',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'can_quote' => 'boolean',
        'requires_approval' => 'boolean',
        'can_create_link' => 'boolean',
        'price_min' => 'decimal:2',
        'price_max' => 'decimal:2',
        'revenue_rate' => 'decimal:2',
        'revenue_fixed' => 'decimal:2',
        'observation_days' => 'integer',
    ];

    public function product() { return $this->belongsTo(Product::class); }
    public function salesProfile() { return $this->belongsTo(SalesProfile::class); }

    public function scopeActive($q)
    {
        return $q->where('status', 'active')
            ->where(function ($sub) {
                $sub->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }

    public function isEffective(): bool
    {
        return $this->status === 'active'
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    /** 报价是否在自主权限区间内 */
    public function withinPriceBounds(float $amount): bool
    {
        if ($this->price_min !== null && $amount < (float) $this->price_min) {
            return false;
        }
        if ($this->price_max !== null && $amount > (float) $this->price_max) {
            return false;
        }
        return true;
    }

    /** 按授权规则计算销售收益（不得超过开发者毛收入，由调用方封顶） */
    public function revenueFor(float $orderAmount): float
    {
        if ($this->revenue_mode === 'fixed') {
            return round((float) ($this->revenue_fixed ?? 0), 2);
        }
        return round($orderAmount * ((float) $this->revenue_rate / 100), 2);
    }
}