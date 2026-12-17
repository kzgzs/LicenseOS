<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesViolation extends Model
{
    protected $fillable = [
        'sales_profile_id', 'type', 'evidence', 'status', 'penalty',
        'handled_by', 'handled_at', 'appeal_text', 'appeal_status',
    ];

    protected $casts = ['handled_at' => 'datetime'];

    public function salesProfile() { return $this->belongsTo(SalesProfile::class); }
}