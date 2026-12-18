<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Services;

use App\Models\AffiliateRelationshipLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * 两级推广关系管理：
 * - 每个推广者只有一个有效直接上级；
 * - 建立后不可自行更换，纠错须平台审核并留痕；
 * - 专业销售人员不进入推广上下级体系；
 * - 不追溯改变已成交订单的佣金归属。
 */
class AffiliateRelationshipService
{
    /**
     * 尝试为用户绑定唯一上级（注册或首次有效推广触点）。
     * 返回是否绑定成功。
     */
    public function bindParent(User $user, User $parent, ?int $changedBy = null, ?string $reason = null): bool
    {
        if ($user->id === $parent->id) {
            return false;
        }

        return DB::transaction(function () use ($user, $parent, $changedBy, $reason) {
            $locked = User::whereKey($user->id)->lockForUpdate()->first();
            if ($locked->affiliate_parent_id !== null) {
                return false; // 已有上级，不可自行更换
            }
            if (!$parent->isAffiliateActive() || $parent->isProfessionalSales() || $locked->isProfessionalSales()) {
                return false; // 资格异常或专业销售隔离
            }
            if ($this->wouldCreateCycle($locked, $parent)) {
                return false;
            }

            $locked->update(['affiliate_parent_id' => $parent->id]);
            AffiliateRelationshipLog::create([
                'user_id' => $locked->id,
                'old_parent_id' => null,
                'new_parent_id' => $parent->id,
                'changed_by' => $changedBy,
                'reason' => $reason ?? '推广链接首次有效触点绑定',
            ]);
            return true;
        });
    }

    /**
     * 平台纠错更换上级（必须留痕，不影响历史订单佣金）。
     */
    public function correctParent(User $admin, User $user, ?User $newParent, string $reason): void
    {
        DB::transaction(function () use ($admin, $user, $newParent, $reason) {
            $locked = User::whereKey($user->id)->lockForUpdate()->first();
            $old = $locked->affiliate_parent_id;
            if ($newParent && $this->wouldCreateCycle($locked, $newParent)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['parent' => __('affiliate.parent_cycle')]);
            }
            $locked->update(['affiliate_parent_id' => $newParent?->id]);
            AffiliateRelationshipLog::create([
                'user_id' => $locked->id,
                'old_parent_id' => $old,
                'new_parent_id' => $newParent?->id,
                'changed_by' => $admin->id,
                'reason' => $reason,
            ]);
        });
    }

    /** 防止循环绑定：上级的祖先链中不得包含该用户 */
    protected function wouldCreateCycle(User $user, User $parent): bool
    {
        $cursor = $parent;
        $seen = [$user->id => true];
        while ($cursor) {
            if (isset($seen[$cursor->id])) {
                return true;
            }
            $seen[$cursor->id] = true;
            $cursor = $cursor->affiliate_parent_id ? User::find($cursor->affiliate_parent_id) : null;
        }
        return false;
    }
}