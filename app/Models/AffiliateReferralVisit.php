<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AffiliateReferralVisit extends Model
{
    public $timestamps = false;

    protected $fillable = ['affiliate_user_id', 'visitor_user_id', 'session_id', 'ip', 'path', 'user_agent', 'created_at'];

    protected $casts = ['created_at' => 'datetime'];

    public function affiliate() { return $this->belongsTo(User::class, 'affiliate_user_id'); }
}