<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Commission extends Model
{
    protected $fillable = [
        'order_id', 'tenant_id', 'affiliate_user_id', 'affiliate_level2_user_id',
        'platform_fee', 'developer_income', 'rate',
        'affiliate_fee', 'affiliate_level2_fee', 'affiliate_rate', 'commission_pool',
        'sales_profile_id', 'sales_fee', 'developer_tier',
        'status', 'confirmed_at', 'reversed_at',
    ];

    protected $casts = [
        'platform_fee' => 'decimal:2',
        'developer_income' => 'decimal:2',
        'affiliate_fee' => 'decimal:2',
        'affiliate_level2_fee' => 'decimal:2',
        'commission_pool' => 'decimal:2',
        'sales_fee' => 'decimal:2',
        'confirmed_at' => 'datetime',
        'reversed_at' => 'datetime',
    ];

    public function order() { return $this->belongsTo(Order::class); }
    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function affiliate() { return $this->belongsTo(User::class, 'affiliate_user_id'); }
    public function affiliateLevel2() { return $this->belongsTo(User::class, 'affiliate_level2_user_id'); }
    public function salesProfile() { return $this->belongsTo(SalesProfile::class); }
}
