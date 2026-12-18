<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesSettlement extends Model
{
    protected $fillable = [
        'order_id', 'sales_profile_id', 'amount', 'status',
        'observation_until', 'paid_at', 'payment_reference', 'note',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'observation_until' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function order() { return $this->belongsTo(Order::class); }
    public function salesProfile() { return $this->belongsTo(SalesProfile::class); }

    public function scopeReleasable($q)
    {
        return $q->where('status', 'pending_observation')
            ->whereNotNull('observation_until')
            ->where('observation_until', '<=', now());
    }
}