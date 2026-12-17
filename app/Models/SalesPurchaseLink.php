<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesPurchaseLink extends Model
{
    protected $fillable = [
        'quote_id', 'token', 'status', 'expires_at', 'customer_user_id',
        'order_id', 'used_at', 'revoked_at', 'revoke_reason', 'access_count',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'used_at' => 'datetime',
        'revoked_at' => 'datetime',
        'access_count' => 'integer',
    ];

    public function quote() { return $this->belongsTo(SalesQuote::class, 'quote_id'); }
    public function order() { return $this->belongsTo(Order::class); }
    public function customer() { return $this->belongsTo(User::class, 'customer_user_id'); }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /** 链接是否仍可发起购买 */
    public function isUsable(): bool
    {
        return $this->status === 'active' && !$this->isExpired()
            && $this->quote && $this->quote->isPayable();
    }

    public function url(): string
    {
        return url('/buy/' . $this->token);
    }
}