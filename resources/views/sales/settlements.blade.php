{{--
  版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
  商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
--}}
@extends('layouts.app')
@section('title', __('sales.my_settlements'))
@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-3xl font-bold dark:text-white">{{ __('sales.my_settlements') }}</h1>
    <a href="{{ route('sales.dashboard') }}" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">{{ __('sales.back_workbench') }}</a>
</div>

<div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 dark:bg-gray-700">
            <tr>
                <th class="px-4 py-3 text-left dark:text-gray-300">{{ __('orders.order') }}</th>
                <th class="px-4 py-3 text-left dark:text-gray-300">{{ __('orders.product') }}</th>
                <th class="px-4 py-3 text-left dark:text-gray-300">{{ __('sales.settlement_amount') }}</th>
                <th class="px-4 py-3 text-left dark:text-gray-300">{{ __('status') }}</th>
                <th class="px-4 py-3 text-left dark:text-gray-300">{{ __('sales.observation_until') }}</th>
                <th class="px-4 py-3 text-left dark:text-gray-300">{{ __('sales.paid_at') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($settlements as $settlement)
            <tr class="border-t dark:border-gray-700">
                <td class="px-4 py-3 dark:text-gray-200">#{{ $settlement->order_id }}</td>
                <td class="px-4 py-3 dark:text-gray-200">{{ $settlement->order->product->name ?? '-' }}</td>
                <td class="px-4 py-3 font-medium text-green-600 dark:text-green-400">{{ $currencySymbol }}{{ number_format((float)$settlement->amount, 2) }}</td>
                <td class="px-4 py-3 dark:text-gray-200">{{ __('sales.sstatus_' . $settlement->status) }}</td>
                <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $settlement->observation_until?->format('Y-m-d') ?? '-' }}</td>
                <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $settlement->paid_at?->format('Y-m-d') ?? '-' }}</td>
            </tr>
            @empty
            <tr><td colspan="6" class="px-4 py-10 text-center text-gray-400">{{ __('sales.no_settlements') }}</td></tr>
            @endforelse
        </tbody>
    </table>
    @if($settlements->hasPages())
    <div class="p-4 border-t dark:border-gray-700">{{ $settlements->links() }}</div>
    @endif
</div>
<p class="text-xs text-gray-400 mt-4">{{ __('sales.settlement_hint') }}</p>
@endsection