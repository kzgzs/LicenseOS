<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesActivityLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['inquiry_id', 'sales_profile_id', 'actor_user_id', 'action', 'detail', 'created_at'];

    protected $casts = [
        'detail' => 'array',
        'created_at' => 'datetime',
    ];

    public function inquiry() { return $this->belongsTo(SalesInquiry::class, 'inquiry_id'); }
    public function salesProfile() { return $this->belongsTo(SalesProfile::class); }

    public static function record(string $action, array $detail = [], ?int $inquiryId = null, ?int $salesProfileId = null, ?int $actorUserId = null): self
    {
        return self::create([
            'inquiry_id' => $inquiryId,
            'sales_profile_id' => $salesProfileId,
            'actor_user_id' => $actorUserId ?? auth()->id(),
            'action' => $action,
            'detail' => $detail,
            'created_at' => now(),
        ]);
    }
}