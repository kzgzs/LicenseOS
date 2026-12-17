<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AffiliateRelationshipLog extends Model
{
    protected $fillable = ['user_id', 'old_parent_id', 'new_parent_id', 'changed_by', 'reason'];

    public function user() { return $this->belongsTo(User::class); }
    public function oldParent() { return $this->belongsTo(User::class, 'old_parent_id'); }
    public function newParent() { return $this->belongsTo(User::class, 'new_parent_id'); }
}