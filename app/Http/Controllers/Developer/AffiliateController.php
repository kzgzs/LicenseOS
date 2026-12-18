<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Http\Controllers\Developer;

use App\Http\Controllers\Controller;
use App\Models\AffiliateReferralVisit;
use App\Models\Commission;
use App\Models\Order;
use App\Services\AffiliateWithdrawalService;
use App\Services\CommissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AffiliateController extends Controller
{
    public function __construct(
        protected CommissionService $commissionService,
        protected AffiliateWithdrawalService $withdrawalService,
    ) {}

    /**
     * 推广中心：推广链接、两级团队、佣金账户状态、提现闭环。
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if (!$user->affiliate_code) {
            $user->affiliate_code = strtoupper(Str::random(8));
            $user->save();
        }

        $currencySymbol = \App\Models\SiteSetting::get('currency_symbol', '¥');

        // 佣金账户四态
        $pendingAmount = (float) $user->affiliate_pending;
        $availableBalance = (float) $user->affiliate_balance;
        $frozenAmount = (float) $user->affiliate_frozen;
        $withdrawnAmount = (float) $user->affiliate_withdrawn;
        $totalEarnings = (float) $user->affiliate_total_earned;

        // 转化统计（脱敏）
        $visitCount = AffiliateReferralVisit::where('affiliate_user_id', $user->id)->count();
        $paidOrders = Order::where('referred_by', $user->id)->where('status', 'paid');
        $paidOrderCount = (clone $paidOrders)->count();
        $paidOrderAmount = (float) (clone $paidOrders)->sum('amount');
        $customerCount = (clone $paidOrders)->distinct('user_id')->count('user_id');

        // 两级团队
        $parent = $user->affiliateParent;
        $teamCount = $user->affiliateChildren()->count();
        $teamOrderCount = Order::whereIn('referred_by', $user->affiliateChildren()->pluck('id'))
            ->where('status', 'paid')->count();

        // 最近佣金（含一级/二级）
        $recentCommissions = Commission::where(function ($q) use ($user) {
                $q->where('affiliate_user_id', $user->id)->orWhere('affiliate_level2_user_id', $user->id);
            })
            ->with(['order.product'])
            ->latest()
            ->paginate(10);

        // 提现记录
        $withdrawals = $user->affiliateWithdrawals()->latest()->limit(10)->get();
        $openWithdrawal = $user->affiliateWithdrawals()->open()->first();

        // 规则展示
        $poolRate = $this->commissionService->getPoolRate();
        $level1Share = $this->commissionService->getLevel1Share();
        $level2Share = $this->commissionService->getLevel2Share();
        $cookieDays = $this->commissionService->getAffiliateCookieDays();
        $confirmDays = $this->commissionService->getConfirmDays();
        $minPayout = $this->commissionService->getMinPayout();
        $affiliateLink = $user->getAffiliateLink();
        $isDeveloper = $user->isDeveloper() || $user->isSuperAdmin();

        // 开发者阶梯（平台抽成，历史规则保留展示）
        $monthlySales = 0;
        $currentTier = $this->commissionService->getDeveloperTier(0);
        $tierKey = 'standard';
        if ($user->tenant) {
            $monthlySales = $this->commissionService->getMonthlySales($user->tenant->id);
            $currentTier = $this->commissionService->getDeveloperTier($monthlySales);
            $tierKey = $this->commissionService->getTierKey($monthlySales);
        }
        $tiers = CommissionService::DEVELOPER_TIERS;

        return view('developer.affiliate', compact(
            'user', 'currencySymbol', 'pendingAmount', 'availableBalance', 'frozenAmount',
            'withdrawnAmount', 'totalEarnings', 'visitCount', 'paidOrderCount', 'paidOrderAmount',
            'customerCount', 'parent', 'teamCount', 'teamOrderCount', 'recentCommissions',
            'withdrawals', 'openWithdrawal', 'poolRate', 'level1Share', 'level2Share',
            'cookieDays', 'confirmDays', 'minPayout', 'affiliateLink', 'isDeveloper',
            'monthlySales', 'currentTier', 'tierKey', 'tiers'
        ));
    }

    /**
     * 重新生成推广码（旧链接失效，不影响已固化归因的历史订单）。
     */
    public function regenerateCode(Request $request)
    {
        $user = $request->user();
        $user->affiliate_code = strtoupper(Str::random(8));
        $user->save();

        return back()->with('success', __('affiliate.code_regenerated'));
    }

    /**
     * 提交提现申请（冻结金额，平台审核后通过真实渠道付款）。
     */
    public function withdraw(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'account_type' => 'required|in:alipay,wechat,bank',
            'account_name' => 'required|string|max:100',
            'account_number' => 'required|string|max:100',
            'bank_name' => 'nullable|string|max:191',
        ]);

        $accountInfo = [
            'name' => $request->input('account_name'),
            'account' => $request->input('account_number'),
        ];
        if ($request->input('account_type') === 'bank') {
            $accountInfo['bank_name'] = $request->input('bank_name', '');
        }

        $this->withdrawalService->request(
            $request->user(),
            (float) $request->input('amount'),
            $request->input('account_type'),
            $accountInfo,
        );

        return back()->with('success', __('affiliate.withdraw_submitted'));
    }

    /**
     * 撤销待审核的提现申请。
     */
    public function cancelWithdrawal(Request $request, int $id)
    {
        $withdrawal = $request->user()->affiliateWithdrawals()->findOrFail($id);
        $this->withdrawalService->cancel($request->user(), $withdrawal);

        return back()->with('success', __('affiliate.withdraw_cancelled'));
    }

    /**
     * 开发者专属：推广余额转入开发者账户（内部划转，即时到账）。
     */
    public function transferToTenant(Request $request)
    {
        $request->validate(['amount' => 'required|numeric|min:1']);

        $user = $request->user();
        if (!$user->tenant) {
            return back()->with('error', __('affiliate.transfer_no_tenant'));
        }

        $amount = min((float) $request->amount, (float) $user->affiliate_balance);
        if ($amount <= 0) {
            return back()->with('error', __('affiliate.insufficient_balance'));
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($user, $amount) {
            $locked = \App\Models\User::whereKey($user->id)->lockForUpdate()->first();
            $amount = min($amount, (float) $locked->affiliate_balance);
            if ($amount <= 0) {
                return;
            }
            $locked->decrement('affiliate_balance', $amount);
            $locked->tenant->increment('balance', $amount);
        });

        return back()->with('success', __('affiliate.withdraw_success'));
    }
}