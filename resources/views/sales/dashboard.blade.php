{{--
  版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
  商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
--}}
@extends('layouts.app')
@section('title', __('sales.workbench_title'))
@section('content')
<div class="flex items-center justify-between mb-6">
    <div>
        <h1 class="text-3xl font-bold dark:text-white">{{ __('sales.workbench_title') }}</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ $profile->real_name }} · {{ __('sales.pstatus_' . $profile->status) }} · {{ __('sales.level_' . $profile->level) }}</p>
    </div>
    <a href="{{ route('sales.settlements') }}" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">{{ __('sales.my_settlements') }}</a>
</div>

{{-- 收益概览 --}}
<div class="grid md:grid-cols-3 gap-4 mb-8">
    <div class="bg-white dark:bg-gray-800 p-5 rounded-lg shadow-sm">
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('sales.settlement_observation') }}</p>
        <p class="text-2xl font-bold text-amber-600 dark:text-amber-400">{{ $currencySymbol }}{{ number_format($settlementSummary['observation'], 2) }}</p>
    </div>
    <div class="bg-white dark:bg-gray-800 p-5 rounded-lg shadow-sm">
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('sales.settlement_ready') }}</p>
        <p class="text-2xl font-bold text-blue-600 dark:text-blue-400">{{ $currencySymbol }}{{ number_format($settlementSummary['ready'], 2) }}</p>
    </div>
    <div class="bg-white dark:bg-gray-800 p-5 rounded-lg shadow-sm">
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('sales.settlement_paid') }}</p>
        <p class="text-2xl font-bold text-green-600 dark:text-green-400">{{ $currencySymbol }}{{ number_format($settlementSummary['paid'], 2) }}</p>
    </div>
</div>

{{-- 新询价 --}}
<div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm mb-8">
    <div class="p-4 border-b dark:border-gray-700 flex items-center justify-between">
        <h2 class="text-lg font-semibold dark:text-white">{{ __('sales.new_inquiries') }}</h2>
        <span class="text-xs text-gray-400">{{ __('sales.new_inquiries_hint') }}</span>
    </div>
    @forelse($newInquiries as $inquiry)
    <a href="{{ route('sales.inquiry', $inquiry->id) }}" class="flex items-center justify-between px-4 py-3 border-b dark:border-gray-700 last:border-0 hover:bg-gray-50 dark:hover:bg-gray-700/50">
        <div>
            <p class="font-medium text-sm dark:text-gray-200">{{ $inquiry->product->name }}</p>
            <p class="text-xs text-gray-400">{{ $inquiry->created_at->format('m-d H:i') }} · {{ __('sales.inquiry_status_' . $inquiry->status) }}</p>
        </div>
        <span class="text-sm text-indigo-600 dark:text-indigo-400">{{ __('sales.go_handle') }} →</span>
    </a>
    @empty
    <p class="px-4 py-8 text-center text-sm text-gray-400">{{ __('sales.no_new_inquiries') }}</p>
    @endforelse
</div>

{{-- 我的客户分栏 --}}
@foreach(['negotiating' => 'sales.bucket_negotiating', 'quoted' => 'sales.bucket_quoted', 'won' => 'sales.bucket_won', 'closed' => 'sales.bucket_closed'] as $key => $labelKey)
<div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm mb-6">
    <div class="p-4 border-b dark:border-gray-700">
        <h2 class="text-lg font-semibold dark:text-white">{{ __($labelKey) }} <span class="text-sm text-gray-400">({{ $buckets[$key]->count() }})</span></h2>
    </div>
    @forelse($buckets[$key] as $inquiry)
    <a href="{{ route('sales.inquiry', $inquiry->id) }}" class="flex items-center justify-between px-4 py-3 border-b dark:border-gray-700 last:border-0 hover:bg-gray-50 dark:hover:bg-gray-700/50">
        <div>
            <p class="font-medium text-sm dark:text-gray-200">{{ $inquiry->product->name }} · {{ $inquiry->needs['name'] ?? __('sales.anonymous_customer') }}</p>
            <p class="text-xs text-gray-400">
                {{ __('sales.last_activity') }}：{{ $inquiry->last_activity_at?->format('m-d H:i') ?? '-' }}
                @if($inquiry->follow_up_deadline && $inquiry->follow_up_deadline->isPast() && !$inquiry->isClosed())
                · <span class="text-red-500">{{ __('sales.follow_up_overdue') }}</span>
                @endif
            </p>
        </div>
        <span class="text-xs px-2 py-1 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300">{{ __('sales.inquiry_status_' . $inquiry->status) }}</span>
    </a>
    @empty
    <p class="px-4 py-6 text-center text-sm text-gray-400">{{ __('sales.empty_bucket') }}</p>
    @endforelse
</div>
@endforeach

{{-- 违规与申诉 --}}
@if($violations->count())
<div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm mb-6">
    <div class="p-4 border-b dark:border-gray-700"><h2 class="text-lg font-semibold dark:text-white">{{ __('sales.my_violations') }}</h2></div>
    @foreach($violations as $violation)
    <div class="px-4 py-3 border-b dark:border-gray-700 last:border-0 text-sm">
        <p class="dark:text-gray-200">{{ $violation->type }} · {{ __('sales.vstatus_' . $violation->status) }} @if($violation->penalty) · {{ __('sales.penalty_' . $violation->penalty) }} @endif</p>
        @if($violation->status === 'confirmed' && !$violation->appeal_status)
        <form method="POST" action="{{ route('sales.appeal', $violation->id) }}" class="mt-2 flex gap-2">
            @csrf
            <input type="text" name="appeal_text" required maxlength="2000" placeholder="{{ __('sales.appeal_placeholder') }}"
                   class="flex-1 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-3 py-1.5 text-xs">
            <button type="submit" class="px-3 py-1.5 border border-gray-300 dark:border-gray-600 rounded-lg text-xs text-gray-700 dark:text-gray-200">{{ __('sales.appeal_btn') }}</button>
        </form>
        @elseif($violation->appeal_status)
        <p class="text-xs text-gray-400 mt-1">{{ __('sales.appeal_status_' . $violation->appeal_status) }}</p>
        @endif
    </div>
    @endforeach
</div>
@endif
@endsection