<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Region extends Model
{
    protected $fillable = [
        'code', 'name', 'display_name', 'timezone',
        'primary_currency', 'supported_currencies',
        'stripe_account_id', 'adyen_account_id',
        'is_primary', 'status', 'config',
    ];

    protected $casts = [
        'supported_currencies' => 'array',
        'is_primary' => 'boolean',
        'config' => 'array',
    ];

    public function tenants() { return $this->hasMany(Tenant::class); }
    public function ledgerEntries() { return $this->hasMany(LedgerEntry::class); }

    public function scopeActive($query) { return $query->where('status', 'active'); }

    public function isActive(): bool { return $this->status === 'active'; }

    public function supportsCurrency(string $currency): bool
    {
        if ($this->primary_currency === $currency) return true;
        return in_array($currency, $this->supported_currencies ?? []);
    }
}
