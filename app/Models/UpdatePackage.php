<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UpdatePackage extends Model
{
    protected $fillable = [
        'product_id', 'version', 'file_url', 'original_file_url', 'has_original', 'injection_modules', 'changelog',
    ];

    protected $casts = [
        'has_original' => 'boolean',
        'injection_modules' => 'array',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeForProduct($query, $productId)
    {
        return $query->where('product_id', $productId);
    }
}
