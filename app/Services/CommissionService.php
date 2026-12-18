<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Services;

use App\Models\Commission;
use App\Models\Order;
use App\Models\Product;
use App\Models\SalesSettlement;
use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * 佣金计算：
 * - 平台基础服务费与推广佣金池分开计算；
 * - 推广佣金池出自开发者份额，不叠加在平台收入之上；
 * - 两级推广（直接推广者 + 唯一上级），比例可配置且合计100%；
 * - 专业销售订单按合同收益独立计算，不进入推广佣金体系；
 * - 订单创建时固化费率快照，成交后按快照计算，费率调整不追溯。
 */
class CommissionService
{
    /**
     * 开发者阶梯平台抽成（平台份额，历史规则保留）。
     */
    public const DEVELOPER_TIERS = [
        'platinum' => ['min' => 100000, 'rate' => 12, 'label' => 'Platinum'],
        'gold'     => ['min' => 20000,  'rate' => 15, 'label' => 'Gold'],
        'silver'   => ['min' => 5000,   'rate' => 18, 'label' => 'Silver'],
        'standard' => ['min' => 0,      'rate' => 20, 'label' => 'Standard'],
    ];

    /**
     * 生成订单费率快照（下单时固化）。
     */
    public function buildRateSnapshot(Tenant $tenant): array
    {
        $monthlySales = $this->getMonthlySales($tenant->id);
        $rate = (float) $this->getDeveloperTier($monthlySales)['rate'];
        if ($tenant->commission_rate && $tenant->commission_rate > 0) {
            $rate = (float) $tenant->commission_rate;
        }

        return [
            'version' => 1,
            'platform_fee_rate' => $rate,
            'pool_rate' => $this->getPoolRate(),
            'level1_share' => $this->getLevel1Share(),
            'level2_share' => $this->getLevel2Share(),
            'confirm_days' => $this->getConfirmDays(),
            'cookie_days' => $this->getAffiliateCookieDays(),
            'captured_at' => now()->toIso8601String(),
        ];
    }

    /**
     * 为已支付订单计算并记录佣金（幂等：已有佣金记录则直接返回）。
     */
    public function calculateForOrder(Order $order): Commission
    {
        if ($order->commission) {
            return $order->commission;
        }

        $tenant = $order->tenant;
        $snapshot = $order->affiliate_rate_snapshot ?: $this->buildRateSnapshot($tenant);
        $amount = (float) $order->amount;

        $platformRate = (float) ($snapshot['platform_fee_rate'] ?? 10);
        $platformFee = round($amount * ($platformRate / 100), 2);
        $developerGross = round($amount - $platformFee, 2);

        $data = [
            'order_id' => $order->id,
            'tenant_id' => $tenant->id,
            'platform_fee' => $platformFee,
            'rate' => $platformRate,
            'developer_tier' => $this->getTierKey($this->getMonthlySales($tenant->id)),
            'status' => 'pending',
            'affiliate_user_id' => null,
            'affiliate_level2_user_id' => null,
            'affiliate_fee' => 0,
            'affiliate_level2_fee' => 0,
            'affiliate_rate' => 0,
            'commission_pool' => 0,
            'sales_profile_id' => null,
            'sales_fee' => 0,
            'developer_income' => $developerGross,
        ];

        if ($order->isProfessionalSale()) {
            // 专业销售：按报价时固化的分账规则计算收益，与推广佣金完全隔离
            $quote = $order->salesQuote;
            if ($quote) {
                $rule = $quote->revenue_snapshot ?: [];
                if (empty($rule)) {
                    $authorization = $quote->salesProfile?->authorizations()
                        ->where('product_id', $order->product_id)->first();
                    if ($authorization) {
                        $rule = [
                            'mode' => $authorization->revenue_mode,
                            'rate' => (float) $authorization->revenue_rate,
                            'fixed' => (float) ($authorization->revenue_fixed ?? 0),
                        ];
                    }
                }
                $salesFee = ($rule['mode'] ?? 'percent') === 'fixed'
                    ? round((float) ($rule['fixed'] ?? 0), 2)
                    : round($amount * ((float) ($rule['rate'] ?? 0) / 100), 2);
                $salesFee = min($salesFee, $developerGross);
                $data['sales_profile_id'] = $quote->sales_profile_id;
                $data['sales_fee'] = $salesFee;
                $data['developer_income'] = round($developerGross - $salesFee, 2);
            }
        } elseif ($this->affiliateEligible($order)) {
            // 普通推广：佣金池出自开发者份额
            $poolRate = (float) ($snapshot['pool_rate'] ?? 10);
            $level1Share = (float) ($snapshot['level1_share'] ?? 70);
            $level2Share = (float) ($snapshot['level2_share'] ?? 30);

            $pool = round(min($amount * ($poolRate / 100), $developerGross), 2);

            $referrer = User::find($order->referred_by);
            $parent = $referrer?->affiliateParent;
            // 上级必须有效：资格正常、非买家本人、非专业销售人员（隔离）
            $parentValid = $parent
                && $parent->id !== $order->user_id
                && $parent->isAffiliateActive()
                && !$parent->isProfessionalSales();

            $level1Fee = $parentValid ? round($pool * ($level1Share / 100), 2) : $pool;
            $level2Fee = $parentValid ? round($pool - $level1Fee, 2) : 0;

            $data['affiliate_user_id'] = $referrer->id;
            $data['affiliate_level2_user_id'] = $parentValid ? $parent->id : null;
            $data['affiliate_fee'] = $level1Fee;
            $data['affiliate_level2_fee'] = $level2Fee;
            $data['affiliate_rate'] = $poolRate;
            $data['commission_pool'] = $pool;
            $data['developer_income'] = round($developerGross - $pool, 2);
        }

        return DB::transaction(function () use ($order, $tenant, $data) {
            $commission = Commission::create($data);

            // 开发者入账（沿用现有余额体系）
            $tenant->increment('balance', $data['developer_income']);

            // 推广佣金进入「待确认」账户，确认期后才可提现
            if ($data['affiliate_user_id'] && $data['affiliate_fee'] > 0) {
                User::whereKey($data['affiliate_user_id'])->increment('affiliate_pending', $data['affiliate_fee']);
            }
            if ($data['affiliate_level2_user_id'] && $data['affiliate_level2_fee'] > 0) {
                User::whereKey($data['affiliate_level2_user_id'])->increment('affiliate_pending', $data['affiliate_level2_fee']);
            }

            return $commission;
        });
    }

    /**
     * 订单是否可产生普通推广佣金。
     */
    protected function affiliateEligible(Order $order): bool
    {
        if (!$order->referred_by || $order->referred_by === $order->user_id) {
            return false;
        }
        if (!SiteSetting::getBoolean('affiliate_enabled', true)) {
            return false;
        }
        $product = $order->product;
        if ($product && !$product->affiliate_enabled) {
            return false;
        }
        $referrer = User::find($order->referred_by);
        return $referrer && $referrer->isAffiliateActive();
    }

    /**
     * 确认到期佣金：待确认 → 可提现余额（由定时任务调用）。
     */
    public function confirmDueCommissions(): int
    {
        $count = 0;
        Commission::where('status', 'pending')
            ->where(function ($q) {
                $q->where('affiliate_fee', '>', 0)->orWhere('affiliate_level2_fee', '>', 0);
            })
            ->chunkById(200, function ($commissions) use (&$count) {
                foreach ($commissions as $commission) {
                    $days = (int) ($commission->order?->affiliate_rate_snapshot['confirm_days'] ?? $this->getConfirmDays());
                    if ($commission->created_at->addDays($days)->isFuture()) {
                        continue;
                    }
                    DB::transaction(function () use ($commission, &$count) {
                        $locked = Commission::whereKey($commission->id)->where('status', 'pending')->lockForUpdate()->first();
                        if (!$locked) {
                            return;
                        }
                        $this->movePendingToBalance($locked->affiliate_user_id, (float) $locked->affiliate_fee);
                        $this->movePendingToBalance($locked->affiliate_level2_user_id, (float) $locked->affiliate_level2_fee);
                        $locked->update(['status' => 'confirmed', 'confirmed_at' => now()]);
                        $count++;
                    });
                }
            });
        return $count;
    }

    protected function movePendingToBalance(?int $userId, float $fee): void
    {
        if (!$userId || $fee <= 0) {
            return;
        }
        $user = User::whereKey($userId)->lockForUpdate()->first();
        if (!$user) {
            return;
        }
        $move = min($fee, (float) $user->affiliate_pending);
        if ($move > 0) {
            $user->decrement('affiliate_pending', $move);
            $user->increment('affiliate_balance', $move);
            $user->increment('affiliate_total_earned', $move);
        }
    }

    /**
     * 退款冲回：保留佣金记录并标记冲回，不物理删除（可审计）。
     */
    public function reverseForOrder(Order $order): void
    {
        $commission = $order->commission;
        if (!$commission || $commission->status === 'reversed') {
            return;
        }

        DB::transaction(function () use ($order, $commission) {
            $order->tenant?->decrement('balance', (float) $commission->developer_income);

            foreach ([
                [$commission->affiliate_user_id, (float) $commission->affiliate_fee],
                [$commission->affiliate_level2_user_id, (float) $commission->affiliate_level2_fee],
            ] as [$userId, $fee]) {
                if (!$userId || $fee <= 0) {
                    continue;
                }
                $user = User::whereKey($userId)->lockForUpdate()->first();
                if (!$user) {
                    continue;
                }
                if ($commission->status === 'confirmed') {
                    // 已确认：从可提现余额冲回（不足部分冻结后续佣金抵扣，余额不为负）
                    $deduct = min($fee, (float) $user->affiliate_balance);
                    if ($deduct > 0) {
                        $user->decrement('affiliate_balance', $deduct);
                        $user->decrement('affiliate_total_earned', $deduct);
                    }
                } else {
                    $deduct = min($fee, (float) $user->affiliate_pending);
                    if ($deduct > 0) {
                        $user->decrement('affiliate_pending', $deduct);
                    }
                }
            }

            $commission->update(['status' => 'reversed', 'reversed_at' => now()]);

            // 专业销售结算同步转异常
            SalesSettlement::where('order_id', $order->id)
                ->whereNotIn('status', ['paid'])
                ->update(['status' => 'exception', 'note' => '订单退款，结算冲回']);
        });
    }

    public function getPendingBalance(int $tenantId): float
    {
        $tenant = Tenant::find($tenantId);
        return $tenant ? $tenant->availableBalance() : 0;
    }

    public function getMonthlySales(int $tenantId): float
    {
        return (float) Order::where('tenant_id', $tenantId)
            ->where('status', 'paid')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('amount');
    }

    public function getDeveloperTier(float $monthlySales): array
    {
        foreach (self::DEVELOPER_TIERS as $tier) {
            if ($monthlySales >= $tier['min']) {
                return $tier;
            }
        }
        return self::DEVELOPER_TIERS['standard'];
    }

    public function getTierKey(float $monthlySales): string
    {
        foreach (self::DEVELOPER_TIERS as $key => $tier) {
            if ($monthlySales >= $tier['min']) {
                return $key;
            }
        }
        return 'standard';
    }

    /** 推广佣金池比例（占订单成交金额，出自开发者份额） */
    public function getPoolRate(): float
    {
        return (float) SiteSetting::get('affiliate_pool_rate', SiteSetting::get('affiliate_rate', '10'));
    }

    public function getLevel1Share(): float
    {
        return (float) SiteSetting::get('affiliate_level1_share', '70');
    }

    public function getLevel2Share(): float
    {
        return (float) SiteSetting::get('affiliate_level2_share', '30');
    }

    public function getConfirmDays(): int
    {
        return (int) SiteSetting::get('affiliate_confirm_days', '7');
    }

    public function getAffiliateCookieDays(): int
    {
        return (int) SiteSetting::get('affiliate_cookie_days', '30');
    }

    public function getMinPayout(): float
    {
        return (float) SiteSetting::get('affiliate_min_payout', '100');
    }

    /** 兼容旧调用：推广佣金比例即佣金池比例 */
    public function getAffiliateRate(): float
    {
        return $this->getPoolRate();
    }
}