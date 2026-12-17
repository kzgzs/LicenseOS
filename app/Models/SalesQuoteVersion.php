<?php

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