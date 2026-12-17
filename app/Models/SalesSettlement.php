<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesSettlement extends Model
{
    protected $fillable = [
        'order_id', 'sales_profile_id', 'amount', 'status',
        'observation_until', 'paid_at', 'payment_reference', 'note',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'observation_until' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function order() { return $this->belongsTo(Order::class); }
    public function salesProfile() { return $this->belongsTo(SalesProfile::class); }

    public function scopeReleasable($q)
    {
        return $q->where('status', 'pending_observation')
            ->whereNotNull('observation_until')
            ->where('observation_until', '<=', now());
    }
}