<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesQuoteVersion extends Model
{
    public $timestamps = false;

    protected $fillable = ['quote_id', 'version', 'snapshot', 'created_by', 'created_at'];

    protected $casts = [
        'snapshot' => 'array',
        'created_at' => 'datetime',
        'version' => 'integer',
    ];

    public function quote() { return $this->belongsTo(SalesQuote::class, 'quote_id'); }
}