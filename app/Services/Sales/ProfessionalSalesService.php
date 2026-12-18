<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Services\Sales;

use App\Models\Order;
use App\Models\SalesActivityLog;
use App\Models\SalesAuthorization;
use App\Models\SalesInquiry;
use App\Models\SalesMessage;
use App\Models\SalesProfile;
use App\Models\SalesPurchaseLink;
use App\Models\SalesQuote;
use App\Models\SalesQuoteVersion;
use App\Models\SalesSettlement;
use App\Models\SalesTransactionSnapshot;
use App\Models\SiteSetting;
use App\Models\User;
use App\Notifications\SalesNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * 专业销售核心业务：
 * - 首条有效人工消息原子锁定接待权（服务器端条件更新，防并发抢单）；
 * - 报价权限边界与审批；
 * - 专属购买链接（不可预测令牌、有效期、撤销、成交自动关闭）；
 * - 成交快照与独立结算。
 */
class ProfessionalSalesService
{
    /**
     * 通知该产品全部有效授权销售人员（多名同时收到，仅一人可锁定）。
     */
    public function notifyAuthorizedSales(SalesInquiry $inquiry): void
    {
        $authorizations = SalesAuthorization::active()
            ->where('product_id', $inquiry->product_id)
            ->with('salesProfile.user')
            ->get();

        foreach ($authorizations as $authorization) {
            $profile = $authorization->salesProfile;
            if (!$profile || !$profile->canReceiveInquiries() || !$profile->user) {
                continue;
            }
            $profile->user->notify(new SalesNotification(
                __('sales.notify_new_inquiry_title'),
                __('sales.notify_new_inquiry_message', ['product' => $inquiry->product?->name ?? '']),
                route('sales.inquiry', $inquiry->id),
                ['inquiry_id' => $inquiry->id],
            ));
        }

        $inquiry->update(['status' => 'notified']);
        SalesMessage::create([
            'inquiry_id' => $inquiry->id,
            'sender_type' => 'system',
            'body' => __('sales.system_notified'),
            'created_at' => now(),
        ]);
        SalesActivityLog::record('inquiry_notified', ['product_id' => $inquiry->product_id], $inquiry->id);
    }

    /**
     * 销售人员发送人工消息：第一位成功发送者原子锁定接待权。
     * 打开会话/查看摘要/机器人回复均不构成锁定。
     */
    public function sendSalesMessage(SalesProfile $profile, SalesInquiry $inquiry, string $body): SalesMessage
    {
        $body = trim($body);
        if ($body === '' || mb_strlen($body) < 2) {
            throw ValidationException::withMessages(['body' => __('sales.message_too_short')]);
        }
        if (!$profile->isActive()) {
            throw ValidationException::withMessages(['body' => __('sales.profile_inactive')]);
        }
        if ($inquiry->isClosed()) {
            throw ValidationException::withMessages(['body' => __('sales.inquiry_closed')]);
        }

        $authorization = $this->effectiveAuthorization($profile, $inquiry->product_id);
        if (!$authorization) {
            throw ValidationException::withMessages(['body' => __('sales.not_authorized')]);
        }

        if ($inquiry->isAssigned() && $inquiry->assigned_sales_profile_id !== $profile->id) {
            // 不泄露接待人身份与任何私密内容
            throw ValidationException::withMessages(['body' => __('sales.already_taken')]);
        }

        if (!$inquiry->isAssigned()) {
            $followUpHours = (int) SiteSetting::get('sales_follow_up_hours', '48');
            // 原子锁定：仅当仍未分配时更新成功，数据库保证只有一人胜出
            $won = SalesInquiry::whereKey($inquiry->id)
                ->whereNull('assigned_sales_profile_id')
                ->update([
                    'assigned_sales_profile_id' => $profile->id,
                    'assigned_at' => now(),
                    'status' => 'assigned',
                    'follow_up_deadline' => now()->addHours($followUpHours),
                    'last_activity_at' => now(),
                    'lock_rule_version' => 1,
                ]);
            if ($won !== 1) {
                throw ValidationException::withMessages(['body' => __('sales.already_taken')]);
            }
            $inquiry->refresh();
            SalesActivityLog::record('reception_locked', [
                'sales_profile_id' => $profile->id,
                'rule_version' => 1,
            ], $inquiry->id, $profile->id, $profile->user_id);
        }

        $message = SalesMessage::create([
            'inquiry_id' => $inquiry->id,
            'sender_type' => 'sales',
            'sender_user_id' => $profile->user_id,
            'body' => $body,
            'is_human' => true,
            'created_at' => now(),
        ]);

        $updates = ['last_activity_at' => now()];
        if (!$inquiry->first_message_id) {
            $updates['first_message_id'] = $message->id;
        }
        $inquiry->update($updates);

        // 通知客户有销售接入
        if ($inquiry->customer) {
            $inquiry->customer->notify(new SalesNotification(
                __('sales.notify_sales_joined_title'),
                __('sales.notify_sales_joined_message', ['product' => $inquiry->product?->name ?? '']),
                route('inquiries.chat', $inquiry->id),
                ['inquiry_id' => $inquiry->id],
            ));
        }

        return $message;
    }

    /**
     * 客户发送消息（仅会话本人）。
     */
    public function sendCustomerMessage(SalesInquiry $inquiry, User $customer, string $body): SalesMessage
    {
        $message = SalesMessage::create([
            'inquiry_id' => $inquiry->id,
            'sender_type' => 'customer',
            'sender_user_id' => $customer->id,
            'body' => trim($body),
            'is_human' => true,
            'created_at' => now(),
        ]);
        $inquiry->update(['last_activity_at' => now()]);

        if ($inquiry->assignedSales?->user) {
            $inquiry->assignedSales->user->notify(new SalesNotification(
                __('sales.notify_customer_reply_title'),
                __('sales.notify_customer_reply_message', ['product' => $inquiry->product?->name ?? '']),
                route('sales.inquiry', $inquiry->id),
                ['inquiry_id' => $inquiry->id],
            ));
        }
        return $message;
    }

    /**
     * 创建报价（权限边界内自动生效，超出必须审批）。
     */
    public function createQuote(SalesProfile $profile, SalesInquiry $inquiry, array $data): SalesQuote
    {
        if ($inquiry->assigned_sales_profile_id !== $profile->id) {
            throw ValidationException::withMessages(['amount' => __('sales.not_assigned_to_you')]);
        }
        $authorization = $this->effectiveAuthorization($profile, $inquiry->product_id);
        if (!$authorization || !$authorization->can_quote) {
            throw ValidationException::withMessages(['amount' => __('sales.quote_not_allowed')]);
        }

        $amount = (float) $data['amount'];
        $needsApproval = $authorization->requires_approval || !$authorization->withinPriceBounds($amount);

        $version = (int) $inquiry->quotes()->max('version') + 1;

        $quote = SalesQuote::create([
            'inquiry_id' => $inquiry->id,
            'product_id' => $inquiry->product_id,
            'sales_profile_id' => $profile->id,
            'version' => $version,
            'amount' => $amount,
            'deployment_fee' => (float) ($data['deployment_fee'] ?? 0),
            'service_fee' => (float) ($data['service_fee'] ?? 0),
            'maintenance_fee' => (float) ($data['maintenance_fee'] ?? 0),
            'license_months' => (int) ($data['license_months'] ?? 12),
            'update_months' => (int) ($data['update_months'] ?? 12),
            'deliverables' => $data['deliverables'] ?? null,
            'payment_terms' => $data['payment_terms'] ?? null,
            'valid_until' => $data['valid_until'] ?? now()->addDays(7),
            'status' => $needsApproval ? 'pending_approval' : 'approved',
            'revenue_snapshot' => [
                'mode' => $authorization->revenue_mode,
                'rate' => (float) $authorization->revenue_rate,
                'fixed' => (float) ($authorization->revenue_fixed ?? 0),
                'observation_days' => (int) $authorization->observation_days,
            ],
            'approved_by' => $needsApproval ? null : null,
            'approved_at' => $needsApproval ? null : now(),
            'approval_note' => $needsApproval ? null : __('sales.auto_approved_in_bounds'),
        ]);

        SalesQuoteVersion::create([
            'quote_id' => $quote->id,
            'version' => $version,
            'snapshot' => $quote->only([
                'amount', 'deployment_fee', 'service_fee', 'maintenance_fee',
                'license_months', 'update_months', 'deliverables', 'payment_terms',
                'valid_until', 'status', 'revenue_snapshot',
            ]),
            'created_by' => $profile->user_id,
            'created_at' => now(),
        ]);

        SalesActivityLog::record('quote_created', [
            'quote_id' => $quote->id, 'amount' => $amount, 'needs_approval' => $needsApproval,
        ], $inquiry->id, $profile->id, $profile->user_id);

        if ($needsApproval) {
            $this->notifyAdmins(__('sales.notify_quote_approval_title'), __('sales.notify_quote_approval_message', ['amount' => number_format($quote->total(), 2)]), url('/admin/sales-quotes'));
        }

        return $quote;
    }

    /**
     * 平台审批报价。
     */
    public function reviewQuote(User $admin, SalesQuote $quote, bool $approve, ?string $note = null): void
    {
        if ($quote->status !== 'pending_approval') {
            throw ValidationException::withMessages(['status' => __('sales.quote_state_denied')]);
        }
        $quote->update([
            'status' => $approve ? 'approved' : 'rejected',
            'approved_by' => $admin->id,
            'approved_at' => now(),
            'approval_note' => $note,
        ]);
        SalesActivityLog::record($approve ? 'quote_approved' : 'quote_rejected', [
            'quote_id' => $quote->id, 'note' => $note,
        ], $quote->inquiry_id, $quote->sales_profile_id, $admin->id);

        if ($quote->salesProfile?->user) {
            $quote->salesProfile->user->notify(new SalesNotification(
                $approve ? __('sales.notify_quote_approved_title') : __('sales.notify_quote_rejected_title'),
                __('sales.notify_quote_review_message', ['amount' => number_format($quote->total(), 2)]),
                route('sales.inquiry', $quote->inquiry_id),
            ));
        }
    }

    /**
     * 向客户发送报价（会话内系统消息 + 状态 sent）。
     */
    public function sendQuote(SalesProfile $profile, SalesQuote $quote): void
    {
        if ($quote->sales_profile_id !== $profile->id || !in_array($quote->status, ['approved'], true)) {
            throw ValidationException::withMessages(['status' => __('sales.quote_state_denied')]);
        }
        $quote->update(['status' => 'sent']);
        $quote->inquiry->update(['status' => 'quoted', 'last_activity_at' => now()]);

        SalesMessage::create([
            'inquiry_id' => $quote->inquiry_id,
            'sender_type' => 'system',
            'body' => __('sales.quote_sent_message', [
                'version' => $quote->version,
                'total' => number_format($quote->total(), 2),
                'months' => $quote->license_months,
                'valid' => $quote->valid_until?->format('Y-m-d') ?? '-',
            ]),
            'created_at' => now(),
        ]);

        if ($quote->inquiry->customer) {
            $quote->inquiry->customer->notify(new SalesNotification(
                __('sales.notify_quote_sent_title'),
                __('sales.notify_quote_sent_message', ['product' => $quote->product?->name ?? '']),
                route('inquiries.chat', $quote->inquiry_id),
            ));
        }
    }

    /**
     * 客户确认报价。
     */
    public function acceptQuote(User $customer, SalesQuote $quote): void
    {
        if ($quote->inquiry->customer_user_id !== $customer->id || $quote->status !== 'sent') {
            throw ValidationException::withMessages(['status' => __('sales.quote_state_denied')]);
        }
        $quote->update(['status' => 'accepted']);
        SalesActivityLog::record('quote_accepted', ['quote_id' => $quote->id], $quote->inquiry_id, $quote->sales_profile_id, $customer->id);

        if ($quote->salesProfile?->user) {
            $quote->salesProfile->user->notify(new SalesNotification(
                __('sales.notify_quote_accepted_title'),
                __('sales.notify_quote_accepted_message', ['amount' => number_format($quote->total(), 2)]),
                route('sales.inquiry', $quote->inquiry_id),
            ));
        }
    }

    /**
     * 生成专属购买链接（撤销同报价旧链接，令牌不可预测）。
     */
    public function createPurchaseLink(SalesProfile $profile, SalesQuote $quote): SalesPurchaseLink
    {
        if ($quote->sales_profile_id !== $profile->id) {
            throw ValidationException::withMessages(['status' => __('sales.not_assigned_to_you')]);
        }
        $authorization = $this->effectiveAuthorization($profile, $quote->product_id);
        if (!$authorization || !$authorization->can_create_link) {
            throw ValidationException::withMessages(['status' => __('sales.link_not_allowed')]);
        }
        if (!$quote->canGenerateLink()) {
            throw ValidationException::withMessages(['status' => __('sales.quote_state_denied')]);
        }

        return DB::transaction(function () use ($profile, $quote) {
            SalesPurchaseLink::where('quote_id', $quote->id)->where('status', 'active')
                ->update(['status' => 'revoked', 'revoked_at' => now(), 'revoke_reason' => __('sales.link_replaced')]);

            $link = SalesPurchaseLink::create([
                'quote_id' => $quote->id,
                'token' => Str::random(64),
                'status' => 'active',
                'expires_at' => $quote->valid_until ?? now()->addDays(7),
                'customer_user_id' => $quote->inquiry->customer_user_id,
            ]);

            SalesActivityLog::record('link_created', ['link_id' => $link->id, 'quote_id' => $quote->id], $quote->inquiry_id, $profile->id, $profile->user_id);
            return $link;
        });
    }

    /**
     * 撤销链接。
     */
    public function revokeLink(User $actor, SalesPurchaseLink $link, string $reason): void
    {
        if ($link->status !== 'active') {
            return;
        }
        $link->update(['status' => 'revoked', 'revoked_at' => now(), 'revoke_reason' => $reason]);
        SalesActivityLog::record('link_revoked', ['link_id' => $link->id, 'reason' => $reason], $link->quote->inquiry_id, $link->quote->sales_profile_id, $actor->id);
    }

    /**
     * 成交后处理：关闭原购买入口、报价成交、生成不可变快照与结算账。
     * 关闭的是本次专属报价入口，产品仍可继续展示与询价。
     */
    public function closeAfterPayment(Order $order): void
    {
        if (!$order->isProfessionalSale() || !$order->sales_quote_id) {
            return;
        }
        if (SalesTransactionSnapshot::where('order_id', $order->id)->exists()) {
            return; // 幂等：回调重复触发不重复处理
        }

        $quote = $order->salesQuote;
        $link = $order->purchaseLink;
        $inquiry = $quote->inquiry;
        $commission = $order->commission;
        $product = $order->product;
        $rule = $quote->revenue_snapshot ?? [];

        DB::transaction(function () use ($order, $quote, $link, $inquiry, $commission, $product, $rule) {
            if ($link && $link->status === 'active') {
                $link->update(['status' => 'used', 'used_at' => now(), 'order_id' => $order->id]);
            }
            $quote->update(['status' => 'won']);
            if ($inquiry && !$inquiry->isClosed()) {
                $inquiry->update(['status' => 'won', 'last_activity_at' => now()]);
            }

            SalesTransactionSnapshot::create([
                'order_id' => $order->id,
                'quote_id' => $quote->id,
                'inquiry_id' => $inquiry?->id,
                'product_id' => $order->product_id,
                'sales_profile_id' => $quote->sales_profile_id,
                'customer_user_id' => $order->user_id,
                'snapshot' => [
                    'product_name' => $product->name,
                    'product_version' => $product->version,
                    'product_business_type' => $product->business_type,
                    'quote_version' => $quote->version,
                    'quote_amount' => (float) $quote->amount,
                    'deployment_fee' => (float) $quote->deployment_fee,
                    'service_fee' => (float) $quote->service_fee,
                    'maintenance_fee' => (float) $quote->maintenance_fee,
                    'order_total' => (float) $order->amount,
                    'license_months' => $quote->license_months,
                    'update_months' => $quote->update_months,
                    'deliverables' => $quote->deliverables,
                    'payment_terms' => $quote->payment_terms,
                    'revenue_rule' => $rule,
                    'platform_fee' => (float) ($commission->platform_fee ?? 0),
                    'sales_fee' => (float) ($commission->sales_fee ?? 0),
                    'developer_income' => (float) ($commission->developer_income ?? 0),
                    'approval' => [
                        'approved_by' => $quote->approved_by,
                        'approved_at' => $quote->approved_at?->toIso8601String(),
                        'note' => $quote->approval_note,
                    ],
                    'paid_at' => now()->toIso8601String(),
                    'payment_method' => $order->payment_method,
                    'payment_intent_id' => $order->payment_intent_id,
                ],
                'created_at' => now(),
            ]);

            $salesFee = (float) ($commission->sales_fee ?? 0);
            if ($salesFee > 0) {
                $observationDays = (int) ($rule['observation_days'] ?? 0);
                SalesSettlement::create([
                    'order_id' => $order->id,
                    'sales_profile_id' => $quote->sales_profile_id,
                    'amount' => $salesFee,
                    'status' => $observationDays > 0 ? 'pending_observation' : 'ready',
                    'observation_until' => $observationDays > 0 ? now()->addDays($observationDays) : null,
                ]);
            }

            SalesActivityLog::record('deal_closed', [
                'order_id' => $order->id, 'quote_id' => $quote->id, 'total' => (float) $order->amount,
            ], $inquiry?->id, $quote->sales_profile_id);
        });
    }

    /**
     * 平台重新分配/解除接待权（必须留痕）。
     */
    public function reassign(User $admin, SalesInquiry $inquiry, ?SalesProfile $newProfile, string $reason): void
    {
        $old = $inquiry->assigned_sales_profile_id;
        $followUpHours = (int) SiteSetting::get('sales_follow_up_hours', '48');
        $inquiry->update([
            'assigned_sales_profile_id' => $newProfile?->id,
            'assigned_at' => $newProfile ? now() : null,
            'first_message_id' => $newProfile ? $inquiry->first_message_id : null,
            'status' => $newProfile ? 'assigned' : 'notified',
            'follow_up_deadline' => $newProfile ? now()->addHours($followUpHours) : null,
            'last_activity_at' => now(),
        ]);
        SalesActivityLog::record('reception_reassigned', [
            'old_profile_id' => $old, 'new_profile_id' => $newProfile?->id, 'reason' => $reason,
        ], $inquiry->id, $newProfile?->id, $admin->id);
    }

    /**
     * 销售人员主动放弃接待（留痕，客户回到待接待池）。
     */
    public function abandon(SalesProfile $profile, SalesInquiry $inquiry, string $reason): void
    {
        if ($inquiry->assigned_sales_profile_id !== $profile->id) {
            throw ValidationException::withMessages(['status' => __('sales.not_assigned_to_you')]);
        }
        $inquiry->update([
            'assigned_sales_profile_id' => null,
            'assigned_at' => null,
            'first_message_id' => null,
            'status' => 'notified',
            'follow_up_deadline' => null,
            'last_activity_at' => now(),
        ]);
        SalesActivityLog::record('reception_abandoned', ['reason' => $reason], $inquiry->id, $profile->id, $profile->user_id);
        $this->notifyAuthorizedSales($inquiry);
    }

    public function effectiveAuthorization(SalesProfile $profile, int $productId): ?SalesAuthorization
    {
        return SalesAuthorization::active()
            ->where('product_id', $productId)
            ->where('sales_profile_id', $profile->id)
            ->first();
    }

    protected function notifyAdmins(string $title, string $message, string $url): void
    {
        User::whereIn('role', ['super_admin', 'moderator'])->chunkById(100, function ($admins) use ($title, $message, $url) {
            foreach ($admins as $admin) {
                $admin->notify(new SalesNotification($title, $message, $url));
            }
        });
    }
}