{{--
  版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
  商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
--}}
@extends('layouts.app')
@section('title', __('affiliate.title'))
@section('content')
<div class="flex items-center justify-between mb-8">
    <h1 class="text-3xl font-bold dark:text-white">{{ __('affiliate.title') }}</h1>
    <a href="{{ route('home') }}" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 text-sm text-gray-700 dark:text-gray-200">{{ __('back') }}</a>
</div>

{{-- 佣金账户状态 --}}
<div class="grid md:grid-cols-5 gap-4 mb-6">
    <div class="bg-white dark:bg-gray-800 p-5 rounded-lg shadow-sm">
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('affiliate.total_earnings') }}</p>
        <p class="text-2xl font-bold text-green-600 dark:text-green-400">{{ $currencySymbol }}{{ number_format($totalEarnings, 2) }}</p>
    </div>
    <div class="bg-white dark:bg-gray-800 p-5 rounded-lg shadow-sm">
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('affiliate.available_balance') }}</p>
        <p class="text-2xl font-bold text-blue-600 dark:text-blue-400">{{ $currencySymbol }}{{ number_format($availableBalance, 2) }}</p>
    </div>
    <div class="bg-white dark:bg-gray-800 p-5 rounded-lg shadow-sm">
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('affiliate.pending_amount') }}</p>
        <p class="text-2xl font-bold text-amber-600 dark:text-amber-400">{{ $currencySymbol }}{{ number_format($pendingAmount, 2) }}</p>
        <p class="text-xs text-gray-400 mt-1">{{ __('affiliate.pending_hint', ['days' => $confirmDays]) }}</p>
    </div>
    <div class="bg-white dark:bg-gray-800 p-5 rounded-lg shadow-sm">
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('affiliate.frozen_amount') }}</p>
        <p class="text-2xl font-bold text-gray-600 dark:text-gray-300">{{ $currencySymbol }}{{ number_format($frozenAmount, 2) }}</p>
    </div>
    <div class="bg-white dark:bg-gray-800 p-5 rounded-lg shadow-sm">
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('affiliate.withdrawn_amount') }}</p>
        <p class="text-2xl font-bold text-indigo-600 dark:text-indigo-400">{{ $currencySymbol }}{{ number_format($withdrawnAmount, 2) }}</p>
    </div>
</div>

{{-- 转化统计 --}}
<div class="grid md:grid-cols-4 gap-4 mb-8">
    <div class="bg-white dark:bg-gray-800 p-5 rounded-lg shadow-sm">
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('affiliate.visit_count') }}</p>
        <p class="text-xl font-bold dark:text-white">{{ $visitCount }}</p>
    </div>
    <div class="bg-white dark:bg-gray-800 p-5 rounded-lg shadow-sm">
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('affiliate.customer_count') }}</p>
        <p class="text-xl font-bold dark:text-white">{{ $customerCount }}</p>
    </div>
    <div class="bg-white dark:bg-gray-800 p-5 rounded-lg shadow-sm">
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('affiliate.paid_order_count') }}</p>
        <p class="text-xl font-bold dark:text-white">{{ $paidOrderCount }}</p>
    </div>
    <div class="bg-white dark:bg-gray-800 p-5 rounded-lg shadow-sm">
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('affiliate.paid_order_amount') }}</p>
        <p class="text-xl font-bold dark:text-white">{{ $currencySymbol }}{{ number_format($paidOrderAmount, 2) }}</p>
    </div>
</div>

{{-- 推广链接与规则 --}}
<div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-6 mb-8">
    <h2 class="text-lg font-semibold mb-4 dark:text-white">{{ __('affiliate.your_link') }}</h2>
    <div class="flex gap-2">
        <input type="text" id="affiliate-link" value="{{ $affiliateLink }}" readonly
               class="flex-1 border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2 text-sm bg-gray-50 dark:bg-gray-700 dark:text-gray-200 font-mono">
        <button onclick="copyLink()" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 text-sm">{{ __('affiliate.copy') }}</button>
        <form method="POST" action="{{ route('affiliate.regenerate') }}" onsubmit="return confirm('{{ __('affiliate.confirm_regenerate') }}')">
            @csrf
            <button type="submit" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">{{ __('affiliate.regenerate') }}</button>
        </form>
    </div>
    <p class="text-xs text-gray-400 dark:text-gray-500 mt-2">{{ __('affiliate.link_hint') }}</p>
    <div class="mt-4 grid md:grid-cols-2 gap-3 text-sm text-gray-600 dark:text-gray-300">
        <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg p-3">
            {{ __('affiliate.rule_pool', ['pool' => $poolRate, 'l1' => $level1Share, 'l2' => $level2Share]) }}
        </div>
        <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg p-3">
            {{ __('affiliate.rule_attribution', ['days' => $cookieDays]) }}
        </div>
    </div>
</div>

{{-- 两级团队 --}}
<div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-6 mb-8">
    <h2 class="text-lg font-semibold mb-4 dark:text-white">{{ __('affiliate.team_title') }}</h2>
    <div class="grid md:grid-cols-3 gap-4 text-sm">
        <div>
            <p class="text-gray-500 dark:text-gray-400">{{ __('affiliate.my_parent') }}</p>
            <p class="font-medium dark:text-gray-200">{{ $parent ? \Illuminate\Support\Str::mask($parent->name, '*', 1, 3) : __('affiliate.no_parent') }}</p>
        </div>
        <div>
            <p class="text-gray-500 dark:text-gray-400">{{ __('affiliate.team_count') }}</p>
            <p class="font-medium dark:text-gray-200">{{ $teamCount }}</p>
        </div>
        <div>
            <p class="text-gray-500 dark:text-gray-400">{{ __('affiliate.team_orders') }}</p>
            <p class="font-medium dark:text-gray-200">{{ $teamOrderCount }}</p>
        </div>
    </div>
    <p class="text-xs text-gray-400 dark:text-gray-500 mt-3">{{ __('affiliate.team_hint') }}</p>
</div>

{{-- 提现申请 --}}
<div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-6 mb-8">
    <h2 class="text-lg font-semibold mb-4 dark:text-white">{{ __('affiliate.withdraw_title') }}</h2>
    @if($openWithdrawal)
        <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-700 rounded-lg p-4 text-sm text-amber-800 dark:text-amber-200 mb-4">
            {{ __('affiliate.withdraw_open_notice', ['amount' => number_format((float)$openWithdrawal->amount, 2), 'status' => __('affiliate.wstatus_' . $openWithdrawal->status)]) }}
            @if($openWithdrawal->status === 'pending')
            <form method="POST" action="{{ route('affiliate.withdraw.cancel', $openWithdrawal->id) }}" class="inline ml-2">
                @csrf
                <button type="submit" class="underline font-medium">{{ __('affiliate.withdraw_cancel_btn') }}</button>
            </form>
            @endif
        </div>
    @elseif($availableBalance > 0)
        <form method="POST" action="{{ route('affiliate.withdraw') }}" class="grid md:grid-cols-2 gap-4">
            @csrf
            <div>
                <label class="text-sm text-gray-600 dark:text-gray-400">{{ __('affiliate.withdraw_amount') }}</label>
                <input type="number" name="amount" min="{{ $minPayout }}" max="{{ $availableBalance }}" step="0.01" value="{{ $availableBalance }}" required
                       class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-4 py-2 text-sm mt-1">
                <p class="text-xs text-gray-400 mt-1">{{ __('affiliate.withdraw_min_hint', ['min' => $minPayout]) }}</p>
            </div>
            <div>
                <label class="text-sm text-gray-600 dark:text-gray-400">{{ __('affiliate.account_type') }}</label>
                <select name="account_type" id="account-type" onchange="document.getElementById('bank-name-row').style.display = this.value === 'bank' ? '' : 'none'"
                        class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-4 py-2 text-sm mt-1">
                    <option value="alipay">{{ __('affiliate.account_alipay') }}</option>
                    <option value="wechat">{{ __('affiliate.account_wechat') }}</option>
                    <option value="bank">{{ __('affiliate.account_bank') }}</option>
                </select>
            </div>
            <div>
                <label class="text-sm text-gray-600 dark:text-gray-400">{{ __('affiliate.account_name') }}</label>
                <input type="text" name="account_name" required maxlength="100"
                       class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-4 py-2 text-sm mt-1">
            </div>
            <div>
                <label class="text-sm text-gray-600 dark:text-gray-400">{{ __('affiliate.account_number') }}</label>
                <input type="text" name="account_number" required maxlength="100"
                       class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-4 py-2 text-sm mt-1">
            </div>
            <div id="bank-name-row" style="display:none">
                <label class="text-sm text-gray-600 dark:text-gray-400">{{ __('affiliate.bank_name') }}</label>
                <input type="text" name="bank_name" maxlength="191"
                       class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-4 py-2 text-sm mt-1">
            </div>
            <div class="md:col-span-2">
                <button type="submit" class="px-6 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm">{{ __('affiliate.withdraw_btn') }}</button>
                <p class="text-xs text-gray-400 mt-2">{{ __('affiliate.withdraw_hint') }}</p>
            </div>
        </form>
    @else
        <p class="text-sm text-gray-400">{{ __('affiliate.no_balance') }}</p>
    @endif

    @if($isDeveloper && $availableBalance > 0)
    <form method="POST" action="{{ route('affiliate.transfer') }}" class="flex gap-2 items-end mt-6 pt-4 border-t dark:border-gray-700">
        @csrf
        <div class="flex-1">
            <label class="text-sm text-gray-600 dark:text-gray-400">{{ __('affiliate.transfer_title') }}</label>
            <input type="number" name="amount" min="1" max="{{ $availableBalance }}" step="0.01" value="{{ $availableBalance }}"
                   class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-4 py-2 text-sm mt-1">
        </div>
        <button type="submit" class="px-4 py-2 border border-indigo-300 dark:border-indigo-600 text-indigo-600 dark:text-indigo-300 rounded-lg text-sm hover:bg-indigo-50 dark:hover:bg-indigo-900/30">{{ __('affiliate.transfer_btn') }}</button>
    </form>
    @endif
</div>

{{-- 提现记录 --}}
@if($withdrawals->count())
<div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm mb-8">
    <div class="p-4 border-b dark:border-gray-700"><h2 class="text-lg font-semibold dark:text-white">{{ __('affiliate.withdraw_records') }}</h2></div>
    <table class="w-full text-sm">
        <thead class="bg-gray-50 dark:bg-gray-700">
            <tr>
                <th class="px-4 py-2 text-left dark:text-gray-300">{{ __('affiliate.withdraw_amount') }}</th>
                <th class="px-4 py-2 text-left dark:text-gray-300">{{ __('affiliate.account_type') }}</th>
                <th class="px-4 py-2 text-left dark:text-gray-300">{{ __('status') }}</th>
                <th class="px-4 py-2 text-left dark:text-gray-300">{{ __('orders.date') }}</th>
                <th class="px-4 py-2 text-left dark:text-gray-300">{{ __('affiliate.withdraw_note') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($withdrawals as $w)
            <tr class="border-t dark:border-gray-700">
                <td class="px-4 py-2 dark:text-gray-200">{{ $currencySymbol }}{{ number_format((float)$w->amount, 2) }}</td>
                <td class="px-4 py-2 dark:text-gray-200">{{ __('affiliate.account_' . $w->account_type) }}</td>
                <td class="px-4 py-2 dark:text-gray-200">{{ __('affiliate.wstatus_' . $w->status) }}</td>
                <td class="px-4 py-2 text-gray-500 dark:text-gray-400">{{ $w->created_at->format('Y-m-d H:i') }}</td>
                <td class="px-4 py-2 text-gray-500 dark:text-gray-400">{{ $w->failed_reason ?: ($w->payment_reference ?: '-') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

{{-- 开发者阶梯（平台抽成） --}}
@if($isDeveloper)
<div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-6 mb-8">
    <h2 class="text-lg font-semibold mb-4 dark:text-white">{{ __('affiliate.tier_title') }}</h2>
    <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
        {{ __('affiliate.tier_current') }}:
        <span class="font-bold text-indigo-600 dark:text-indigo-400">{{ __('affiliate.tier_' . $tierKey) }}</span>
        ({{ $currentTier['rate'] }}%)
        · {{ __('affiliate.monthly_sales') }}: {{ $currencySymbol }}{{ number_format($monthlySales, 2) }}
    </p>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="px-4 py-2 text-left dark:text-gray-300">{{ __('affiliate.tier_name') }}</th>
                    <th class="px-4 py-2 text-left dark:text-gray-300">{{ __('affiliate.tier_min_sales') }}</th>
                    <th class="px-4 py-2 text-left dark:text-gray-300">{{ __('affiliate.tier_rate') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($tiers as $key => $tier)
                <tr class="border-t dark:border-gray-700 {{ $key === $tierKey ? 'bg-indigo-50 dark:bg-indigo-900/30' : '' }}">
                    <td class="px-4 py-2 font-medium dark:text-gray-200">{{ __('affiliate.tier_' . $key) }}</td>
                    <td class="px-4 py-2 dark:text-gray-200">{{ $currencySymbol }}{{ number_format($tier['min'], 0) }}+</td>
                    <td class="px-4 py-2 dark:text-gray-200">{{ $tier['rate'] }}%</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

{{-- 最近佣金 --}}
<div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm">
    <div class="p-4 border-b dark:border-gray-700"><h2 class="text-lg font-semibold dark:text-white">{{ __('affiliate.recent_commissions') }}</h2></div>
    <table class="w-full">
        <thead class="bg-gray-50 dark:bg-gray-700">
            <tr>
                <th class="px-4 py-3 text-left text-sm font-medium text-gray-500 dark:text-gray-300">{{ __('orders.order') }}</th>
                <th class="px-4 py-3 text-left text-sm font-medium text-gray-500 dark:text-gray-300">{{ __('orders.product') }}</th>
                <th class="px-4 py-3 text-left text-sm font-medium text-gray-500 dark:text-gray-300">{{ __('orders.amount') }}</th>
                <th class="px-4 py-3 text-left text-sm font-medium text-gray-500 dark:text-gray-300">{{ __('affiliate.my_commission') }}</th>
                <th class="px-4 py-3 text-left text-sm font-medium text-gray-500 dark:text-gray-300">{{ __('affiliate.level') }}</th>
                <th class="px-4 py-3 text-left text-sm font-medium text-gray-500 dark:text-gray-300">{{ __('status') }}</th>
                <th class="px-4 py-3 text-left text-sm font-medium text-gray-500 dark:text-gray-300">{{ __('orders.date') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($recentCommissions as $comm)
            @php
                $isLevel1 = $comm->affiliate_user_id === $user->id;
                $myFee = $isLevel1 ? (float)$comm->affiliate_fee : (float)$comm->affiliate_level2_fee;
            @endphp
            <tr class="border-t dark:border-gray-700">
                <td class="px-4 py-3 text-sm dark:text-gray-200">#{{ $comm->order_id }}</td>
                <td class="px-4 py-3 text-sm dark:text-gray-200">{{ $comm->order->product->name ?? '-' }}</td>
                <td class="px-4 py-3 text-sm dark:text-gray-200">{{ $currencySymbol }}{{ number_format((float)($comm->order->amount ?? 0), 2) }}</td>
                <td class="px-4 py-3 text-sm font-medium text-green-600 dark:text-green-400">{{ $currencySymbol }}{{ number_format($myFee, 2) }}</td>
                <td class="px-4 py-3 text-sm dark:text-gray-200">{{ $isLevel1 ? __('affiliate.level1') : __('affiliate.level2') }}</td>
                <td class="px-4 py-3 text-sm dark:text-gray-200">{{ __('affiliate.cstatus_' . $comm->status) }}</td>
                <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">{{ $comm->created_at->format('Y-m-d') }}</td>
            </tr>
            @empty
            <tr><td colspan="7" class="px-4 py-8 text-center text-gray-400 dark:text-gray-500">{{ __('affiliate.no_commissions') }}</td></tr>
            @endforelse
        </tbody>
    </table>
    @if($recentCommissions->hasPages())
    <div class="p-4 border-t dark:border-gray-700">{{ $recentCommissions->links() }}</div>
    @endif
</div>

<script>
function copyLink() {
    const input = document.getElementById('affiliate-link');
    input.select();
    document.execCommand('copy');
    alert('{{ __('affiliate.copied') }}');
}
</script>
@endsection