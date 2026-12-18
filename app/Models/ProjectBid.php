<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectBid extends Model
{
    protected $fillable = [
        'project_id', 'developer_id', 'amount', 'currency',
        'proposal', 'delivery_days', 'status',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'delivery_days' => 'integer',
    ];

    public function project() { return $this->belongsTo(Project::class); }
    public function developer() { return $this->belongsTo(User::class, 'developer_id'); }
    public function contract() { return $this->hasOne(ProjectContract::class, 'bid_id'); }

    public function isPending(): bool { return $this->status === 'pending'; }
    public function isAccepted(): bool { return $this->status === 'accepted'; }
    public function isRejected(): bool { return $this->status === 'rejected'; }
    public function isWithdrawn(): bool { return $this->status === 'withdrawn'; }

    public function scopePending($query) { return $query->where('status', 'pending'); }
}
