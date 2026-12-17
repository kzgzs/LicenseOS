<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 交易快照：成交后不可修改、不可删除（依法保留交易证据）。
 */
class SalesTransactionSnapshot extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'order_id', 'quote_id', 'inquiry_id', 'product_id',
        'sales_profile_id', 'customer_user_id', 'snapshot', 'created_at',
    ];

    protected $casts = [
        'snapshot' => 'array',
        'created_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::updating(function () {
            throw new \RuntimeException('交易快照不可修改');
        });
        static::deleting(function () {
            throw new \RuntimeException('交易快照不可删除');
        });
    }

    public function order() { return $this->belongsTo(Order::class); }
    public function quote() { return $this->belongsTo(SalesQuote::class, 'quote_id'); }
    public function product() { return $this->belongsTo(Product::class); }
    public function salesProfile() { return $this->belongsTo(SalesProfile::class); }
}