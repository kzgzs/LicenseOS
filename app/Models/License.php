<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class License extends Model
{
    protected $fillable = [
        'tenant_id', 'product_id', 'order_id',
        'license_key', 'status', 'max_domains', 'expire_at', 'is_trial',
        'is_tampered', 'tampered_at',
    ];

    protected $casts = [
        'expire_at' => 'datetime',
        'is_trial' => 'boolean',
        'is_tampered' => 'boolean',
        'tampered_at' => 'datetime',
    ];

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function product() { return $this->belongsTo(Product::class); }
    public function order() { return $this->belongsTo(Order::class); }
    public function activations() { return $this->hasMany(Activation::class); }
}
