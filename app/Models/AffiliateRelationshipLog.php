<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AffiliateRelationshipLog extends Model
{
    protected $fillable = ['user_id', 'old_parent_id', 'new_parent_id', 'changed_by', 'reason'];

    public function user() { return $this->belongsTo(User::class); }
    public function oldParent() { return $this->belongsTo(User::class, 'old_parent_id'); }
    public function newParent() { return $this->belongsTo(User::class, 'new_parent_id'); }
}