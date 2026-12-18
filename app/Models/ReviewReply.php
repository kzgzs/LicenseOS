<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReviewReply extends Model
{
    protected $fillable = [
        'review_id', 'review_parent_id', 'user_id', 'content', 'reply_type',
    ];

    protected $casts = [
        'reply_type' => 'string',
    ];

    public function review()
    {
        return $this->belongsTo(Review::class);
    }

    public function reviewParent()
    {
        return $this->belongsTo(Review::class, 'review_parent_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
