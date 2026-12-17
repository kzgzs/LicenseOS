<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesMessage extends Model
{
    public $timestamps = false;

    protected $fillable = ['inquiry_id', 'sender_type', 'sender_user_id', 'body', 'is_human', 'created_at'];

    protected $casts = [
        'is_human' => 'boolean',
        'created_at' => 'datetime',
    ];

    public function inquiry() { return $this->belongsTo(SalesInquiry::class, 'inquiry_id'); }
    public function sender() { return $this->belongsTo(User::class, 'sender_user_id'); }
}