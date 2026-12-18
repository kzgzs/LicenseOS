<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AffiliateReferralVisit extends Model
{
    public $timestamps = false;

    protected $fillable = ['affiliate_user_id', 'visitor_user_id', 'session_id', 'ip', 'path', 'user_agent', 'created_at'];

    protected $casts = ['created_at' => 'datetime'];

    public function affiliate() { return $this->belongsTo(User::class, 'affiliate_user_id'); }
}