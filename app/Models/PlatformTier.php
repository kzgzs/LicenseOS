<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformTier extends Model
{
    protected $fillable = [
        'name', 'type', 'level', 'commission_discount', 'api_quota_bonus',
        'priority_ranking', 'featured_eligible', 'promotion_access',
        'benefits', 'requirements',
    ];

    protected $casts = [
        'level' => 'integer',
        'commission_discount' => 'decimal:2',
        'api_quota_bonus' => 'integer',
        'priority_ranking' => 'boolean',
        'featured_eligible' => 'boolean',
        'promotion_access' => 'boolean',
        'benefits' => 'array',
        'requirements' => 'array',
    ];

    public function scopeDeveloper($query) { return $query->where('type', 'developer'); }
    public function scopeUser($query) { return $query->where('type', 'user'); }

    public function scopeByLevel($query, int $level)
    {
        return $query->where('level', $level);
    }

    /**
     * Get the effective commission rate for this tier.
     */
    public function effectiveCommissionRate(float $baseRate): float
    {
        return max(0, $baseRate - $this->commission_discount);
    }
}
