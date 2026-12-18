<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesQuote extends Model
{
    protected $fillable = [
        'inquiry_id', 'product_id', 'sales_profile_id', 'version',
        'amount', 'deployment_fee', 'service_fee', 'maintenance_fee',
        'license_months', 'update_months', 'deliverables', 'payment_terms',
        'valid_until', 'status', 'revenue_snapshot',
        'approved_by', 'approved_at', 'approval_note',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'deployment_fee' => 'decimal:2',
        'service_fee' => 'decimal:2',
        'maintenance_fee' => 'decimal:2',
        'license_months' => 'integer',
        'update_months' => 'integer',
        'valid_until' => 'datetime',
        'revenue_snapshot' => 'array',
        'approved_at' => 'datetime',
        'version' => 'integer',
    ];

    public function inquiry() { return $this->belongsTo(SalesInquiry::class, 'inquiry_id'); }
    public function product() { return $this->belongsTo(Product::class); }
    public function salesProfile() { return $this->belongsTo(SalesProfile::class); }
    public function versions() { return $this->hasMany(SalesQuoteVersion::class, 'quote_id'); }
    public function purchaseLinks() { return $this->hasMany(SalesPurchaseLink::class, 'quote_id'); }

    /** 客户应付总额 = 产品报价 + 部署 + 服务 + 维护 */
    public function total(): float
    {
        return round((float) $this->amount + (float) $this->deployment_fee
            + (float) $this->service_fee + (float) $this->maintenance_fee, 2);
    }

    public function isExpired(): bool
    {
        return $this->valid_until !== null && $this->valid_until->isPast();
    }

    /** 可生成购买链接的状态 */
    public function canGenerateLink(): bool
    {
        return in_array($this->status, ['approved', 'sent', 'accepted'], true) && !$this->isExpired();
    }

    /** 可付款的状态（链接存在且有效时） */
    public function isPayable(): bool
    {
        return $this->canGenerateLink();
    }
}