<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectReview extends Model
{
    protected $fillable = [
        'contract_id', 'reviewer_id', 'reviewee_id',
        'rating', 'comment', 'communication', 'quality', 'timeliness',
    ];

    protected $casts = [
        'rating' => 'integer',
        'communication' => 'integer',
        'quality' => 'integer',
        'timeliness' => 'integer',
    ];

    public function contract() { return $this->belongsTo(ProjectContract::class, 'contract_id'); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewer_id'); }
    public function reviewee() { return $this->belongsTo(User::class, 'reviewee_id'); }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('reviewee_id', $userId);
    }

    public function getAvgSubScoreAttribute(): float
    {
        return round(($this->communication + $this->quality + $this->timeliness) / 3, 1);
    }
}
