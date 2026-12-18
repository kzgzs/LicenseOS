<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payout extends Model
{
    protected $fillable = [
        'tenant_id', 'amount', 'fee', 'method', 'status',
        'reference_id', 'note',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function markProcessing(): void
    {
        $this->update(['status' => 'processing']);
    }

    public function markPaid(): void
    {
        $this->update(['status' => 'paid']);
    }

    public function markFailed(): void
    {
        $this->update(['status' => 'failed']);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }
}
