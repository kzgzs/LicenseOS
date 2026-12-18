<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AffiliateWithdrawal extends Model
{
    protected $fillable = [
        'user_id', 'amount', 'status', 'account_type', 'account_info',
        'reviewed_by', 'reviewed_at', 'admin_note',
        'payment_reference', 'payment_voucher', 'paid_at', 'failed_reason',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'account_info' => 'array',
        'reviewed_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public const STATUSES = ['pending', 'approved', 'paid', 'rejected', 'failed', 'cancelled'];

    public function user() { return $this->belongsTo(User::class); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewed_by'); }

    public function isOpen(): bool { return in_array($this->status, ['pending', 'approved'], true); }
    public function scopeOpen($q) { return $q->whereIn('status', ['pending', 'approved']); }
}