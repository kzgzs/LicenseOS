<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesViolation extends Model
{
    protected $fillable = [
        'sales_profile_id', 'type', 'evidence', 'status', 'penalty',
        'handled_by', 'handled_at', 'appeal_text', 'appeal_status',
    ];

    protected $casts = ['handled_at' => 'datetime'];

    public function salesProfile() { return $this->belongsTo(SalesProfile::class); }
}