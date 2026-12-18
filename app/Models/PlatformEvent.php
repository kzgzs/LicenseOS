<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformEvent extends Model
{
    protected $table = 'events';

    protected $fillable = [
        'type', 'payload', 'processed',
    ];

    protected $casts = [
        'payload' => 'array',
        'processed' => 'boolean',
    ];

    public function markProcessed(): void
    {
        $this->update(['processed' => true]);
    }

    public function scopeUnprocessed($query)
    {
        return $query->where('processed', false);
    }

    public static function dispatch(string $type, array $payload): self
    {
        return self::create([
            'type' => $type,
            'payload' => $payload,
        ]);
    }
}
