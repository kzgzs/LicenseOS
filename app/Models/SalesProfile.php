<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesProfile extends Model
{
    protected $fillable = [
        'user_id', 'real_name', 'phone', 'wechat', 'id_card', 'region', 'address', 'company',
        'industry_experience', 'sales_experience', 'client_resources',
        'compliance_commitment', 'status', 'level',
        'reviewed_by', 'reviewed_at', 'review_note',
    ];

    protected $casts = [
        'compliance_commitment' => 'boolean',
        'reviewed_at' => 'datetime',
    ];

    public function user() { return $this->belongsTo(User::class); }
    public function authorizations() { return $this->hasMany(SalesAuthorization::class); }
    public function inquiries() { return $this->hasMany(SalesInquiry::class, 'assigned_sales_profile_id'); }
    public function settlements() { return $this->hasMany(SalesSettlement::class); }
    public function violations() { return $this->hasMany(SalesViolation::class); }

    /** 试合作与正式资格均可开展业务 */
    public function isActive(): bool
    {
        return in_array($this->status, ['trial', 'active'], true);
    }

    public function canReceiveInquiries(): bool
    {
        return $this->isActive();
    }
}