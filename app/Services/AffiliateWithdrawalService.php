<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Services;

use App\Models\AffiliateWithdrawal;
use App\Models\SiteSetting;
use App\Models\User;
use App\Notifications\AffiliateWithdrawalNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * 普通推广者独立提现闭环：
 * 申请冻结 → 平台审核 → 真实渠道付款登记 → 成功扣冻结/失败释放。
 * 通过行锁 + 状态机防止重复提交、并发提现、余额为负、重复付款。
 */
class AffiliateWithdrawalService
{
    /**
     * 提交提现申请（冻结金额）。
     */
    public function request(User $user, float $amount, string $accountType, array $accountInfo): AffiliateWithdrawal
    {
        $min = (float) SiteSetting::get('affiliate_min_payout', '100');

        return DB::transaction(function () use ($user, $amount, $accountType, $accountInfo, $min) {
            /** @var User $locked */
            $locked = User::whereKey($user->id)->lockForUpdate()->first();

            if (!$locked->isAffiliateActive()) {
                throw ValidationException::withMessages(['amount' => __('affiliate.withdraw_suspended')]);
            }
            if ($locked->affiliateWithdrawals()->open()->exists()) {
                throw ValidationException::withMessages(['amount' => __('affiliate.withdraw_open_exists')]);
            }
            if ($amount < $min) {
                throw ValidationException::withMessages(['amount' => __('affiliate.withdraw_min', ['min' => $min])]);
            }
            if ($amount > (float) $locked->affiliate_balance) {
                throw ValidationException::withMessages(['amount' => __('affiliate.insufficient_balance')]);
            }

            $locked->decrement('affiliate_balance', $amount);
            $locked->increment('affiliate_frozen', $amount);

            return AffiliateWithdrawal::create([
                'user_id' => $locked->id,
                'amount' => $amount,
                'status' => 'pending',
                'account_type' => $accountType,
                'account_info' => $accountInfo,
            ]);
        });
    }

    /**
     * 用户撤销待审核申请（释放冻结）。
     */
    public function cancel(User $user, AffiliateWithdrawal $withdrawal): void
    {
        if ($withdrawal->user_id !== $user->id || $withdrawal->status !== 'pending') {
            throw ValidationException::withMessages(['amount' => __('affiliate.withdraw_cancel_denied')]);
        }
        $this->release($withdrawal, 'cancelled');
    }

    /**
     * 平台审核通过。
     */
    public function approve(User $admin, AffiliateWithdrawal $withdrawal, ?string $note = null): void
    {
        if ($withdrawal->status !== 'pending') {
            throw ValidationException::withMessages(['status' => __('affiliate.withdraw_state_denied')]);
        }
        $withdrawal->update([
            'status' => 'approved',
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
            'admin_note' => $note,
        ]);
    }

    /**
     * 登记真实付款成功（必须提供付款流水号，数据库余额不等于已付款）。
     */
    public function markPaid(User $admin, AffiliateWithdrawal $withdrawal, string $paymentReference, ?string $voucherPath = null): void
    {
        if ($withdrawal->status !== 'approved') {
            throw ValidationException::withMessages(['status' => __('affiliate.withdraw_state_denied')]);
        }
        if (trim($paymentReference) === '') {
            throw ValidationException::withMessages(['payment_reference' => __('affiliate.withdraw_reference_required')]);
        }

        DB::transaction(function () use ($admin, $withdrawal, $paymentReference, $voucherPath) {
            $locked = AffiliateWithdrawal::whereKey($withdrawal->id)->where('status', 'approved')->lockForUpdate()->first();
            if (!$locked) {
                throw ValidationException::withMessages(['status' => __('affiliate.withdraw_state_denied')]);
            }
            $user = User::whereKey($locked->user_id)->lockForUpdate()->first();
            $amount = (float) $locked->amount;
            $deduct = min($amount, (float) $user->affiliate_frozen);
            $user->decrement('affiliate_frozen', $deduct);
            $user->increment('affiliate_withdrawn', $amount);

            $locked->update([
                'status' => 'paid',
                'payment_reference' => $paymentReference,
                'payment_voucher' => $voucherPath,
                'paid_at' => now(),
                'reviewed_by' => $admin->id,
                'reviewed_at' => $locked->reviewed_at ?? now(),
            ]);

            $user->notify(new AffiliateWithdrawalNotification($locked, 'paid'));
        });
    }

    /**
     * 审核拒绝（释放冻结）。
     */
    public function reject(User $admin, AffiliateWithdrawal $withdrawal, string $reason): void
    {
        if (!in_array($withdrawal->status, ['pending', 'approved'], true)) {
            throw ValidationException::withMessages(['status' => __('affiliate.withdraw_state_denied')]);
        }
        $withdrawal->update([
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
            'admin_note' => $reason,
        ]);
        $this->release($withdrawal, 'rejected', $reason);
    }

    /**
     * 付款失败（释放冻结，可重新申请）。
     */
    public function markFailed(User $admin, AffiliateWithdrawal $withdrawal, string $reason): void
    {
        if ($withdrawal->status !== 'approved') {
            throw ValidationException::withMessages(['status' => __('affiliate.withdraw_state_denied')]);
        }
        $this->release($withdrawal, 'failed', $reason);
    }

    protected function release(AffiliateWithdrawal $withdrawal, string $status, ?string $reason = null): void
    {
        DB::transaction(function () use ($withdrawal, $status, $reason) {
            $locked = AffiliateWithdrawal::whereKey($withdrawal->id)
                ->whereIn('status', ['pending', 'approved'])->lockForUpdate()->first();
            if (!$locked) {
                throw ValidationException::withMessages(['status' => __('affiliate.withdraw_state_denied')]);
            }
            $user = User::whereKey($locked->user_id)->lockForUpdate()->first();
            $amount = (float) $locked->amount;
            $release = min($amount, (float) $user->affiliate_frozen);
            $user->decrement('affiliate_frozen', $release);
            $user->increment('affiliate_balance', $release);

            $locked->update([
                'status' => $status,
                'failed_reason' => $reason,
            ]);

            if (in_array($status, ['rejected', 'failed'], true)) {
                $user->notify(new AffiliateWithdrawalNotification($locked, $status));
            }
        });
    }
}