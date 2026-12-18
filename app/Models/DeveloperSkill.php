<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeveloperSkill extends Model
{
    public const LEVELS = [
        1 => 'Beginner',
        2 => 'Intermediate',
        3 => 'Advanced',
        4 => 'Expert',
        5 => 'Master',
    ];

    protected $fillable = [
        'user_id', 'skill', 'level', 'verified',
    ];

    protected $casts = [
        'level' => 'integer',
        'verified' => 'boolean',
    ];

    public function user() { return $this->belongsTo(User::class); }

    public function getLevelLabelAttribute(): string
    {
        return self::LEVELS[$this->level] ?? 'Unknown';
    }

    public static function levelOptions(): array
    {
        $result = [];
        foreach (self::LEVELS as $key => $label) {
            $result[$key] = 'skill.level_' . $key;
        }
        return $result;
    }
}
