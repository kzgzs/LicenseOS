<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesMessage extends Model
{
    public $timestamps = false;

    protected $fillable = ['inquiry_id', 'sender_type', 'sender_user_id', 'body', 'is_human', 'created_at'];

    protected $casts = [
        'is_human' => 'boolean',
        'created_at' => 'datetime',
    ];

    public function inquiry() { return $this->belongsTo(SalesInquiry::class, 'inquiry_id'); }
    public function sender() { return $this->belongsTo(User::class, 'sender_user_id'); }
}