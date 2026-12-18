<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesInquiry extends Model
{
    protected $fillable = [
        'product_id', 'customer_user_id', 'needs', 'bot_questions', 'bot_step',
        'status', 'assigned_sales_profile_id', 'assigned_at', 'first_message_id',
        'lock_rule_version', 'last_activity_at', 'follow_up_deadline', 'last_reminded_at',
    ];

    protected $casts = [
        'needs' => 'array',
        'bot_questions' => 'array',
        'bot_step' => 'integer',
        'assigned_at' => 'datetime',
        'last_activity_at' => 'datetime',
        'follow_up_deadline' => 'datetime',
        'last_reminded_at' => 'datetime',
    ];

    public function product() { return $this->belongsTo(Product::class); }
    public function customer() { return $this->belongsTo(User::class, 'customer_user_id'); }
    public function assignedSales() { return $this->belongsTo(SalesProfile::class, 'assigned_sales_profile_id'); }
    public function messages() { return $this->hasMany(SalesMessage::class, 'inquiry_id'); }
    public function quotes() { return $this->hasMany(SalesQuote::class, 'inquiry_id'); }

    public function isAssigned(): bool { return $this->assigned_sales_profile_id !== null; }

    public function isClosed(): bool
    {
        return in_array($this->status, ['won', 'lost', 'abandoned', 'expired'], true);
    }
}