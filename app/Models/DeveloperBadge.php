<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeveloperBadge extends Model
{
    public const TYPES = [
        'verified'     => ['label' => 'Verified', 'icon' => 'heroicon-o-check-badge', 'color' => 'blue'],
        'top_rated'    => ['label' => 'Top Rated', 'icon' => 'heroicon-o-star', 'color' => 'yellow'],
        'fast_delivery' => ['label' => 'Fast Delivery', 'icon' => 'heroicon-o-bolt', 'color' => 'green'],
        'specialist'   => ['label' => 'Specialist', 'icon' => 'heroicon-o-academic-cap', 'color' => 'purple'],
        'partner'      => ['label' => 'Platform Partner', 'icon' => 'heroicon-o-handshake', 'color' => 'indigo'],
    ];

    protected $fillable = [
        'user_id', 'badge_type', 'label', 'description',
        'icon', 'awarded_at', 'expires_at', 'awarded_by',
    ];

    protected $casts = [
        'awarded_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function user() { return $this->belongsTo(User::class); }
    public function awardedByUser() { return $this->belongsTo(User::class, 'awarded_by'); }

    public function isActive(): bool
    {
        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }
        return true;
    }

    public function scopeActive($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
        });
    }

    public function getColorAttribute(): string
    {
        return self::TYPES[$this->badge_type]['color'] ?? 'gray';
    }

    public function getIconNameAttribute(): string
    {
        return $this->icon ?? (self::TYPES[$this->badge_type]['icon'] ?? 'heroicon-o-tag');
    }
}
