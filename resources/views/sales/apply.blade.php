{{--
  版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
  商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
--}}
@extends('layouts.app')
@section('title', __('sales.apply_title'))
@section('content')
<div class="max-w-2xl mx-auto">
    <h1 class="text-3xl font-bold dark:text-white mb-2">{{ __('sales.apply_title') }}</h1>
    <p class="text-gray-500 dark:text-gray-400 mb-8">{{ __('sales.apply_subtitle') }}</p>

    @if($existing)
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-6 mb-6">
        <p class="text-sm text-gray-600 dark:text-gray-300">
            {{ __('sales.apply_current_status') }}：
            <span class="font-semibold">{{ __('sales.pstatus_' . $existing->status) }}</span>
            @if($existing->review_note) · {{ $existing->review_note }} @endif
        </p>
        @if($existing->isActive())
        <a href="{{ route('sales.dashboard') }}" class="inline-block mt-4 px-5 py-2 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700">{{ __('sales.enter_workbench') }}</a>
        @endif
    </div>
    @endif

    @if(!$existing || in_array($existing->status, ['revoked'], true))
    <form method="POST" action="{{ route('sales.apply.store') }}" class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-6 space-y-4">
        @csrf
        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="text-sm text-gray-600 dark:text-gray-400">{{ __('sales.real_name') }} *</label>
                <input type="text" name="real_name" required maxlength="100" value="{{ old('real_name') }}"
                       class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-4 py-2 text-sm mt-1">
            </div>
            <div>
                <label class="text-sm text-gray-600 dark:text-gray-400">{{ __('sales.phone') }} *</label>
                <input type="text" name="phone" required maxlength="50" value="{{ old('phone') }}"
                       class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-4 py-2 text-sm mt-1">
            </div>
        </div>
        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="text-sm text-gray-600 dark:text-gray-400">{{ __('sales.wechat') }} *</label>
                <input type="text" name="wechat" required maxlength="100" value="{{ old('wechat') }}"
                       class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-4 py-2 text-sm mt-1">
                @error('wechat') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="text-sm text-gray-600 dark:text-gray-400">{{ __('sales.id_card') }} *</label>
                <input type="text" name="id_card" required maxlength="18" value="{{ old('id_card') }}"
                       class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-4 py-2 text-sm mt-1">
                @error('id_card') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
        </div>
        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="text-sm text-gray-600 dark:text-gray-400">{{ __('sales.region') }} *</label>
                <input type="text" name="region" required maxlength="100" value="{{ old('region') }}" placeholder="{{ __('sales.region_placeholder') }}"
                       class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-4 py-2 text-sm mt-1">
                @error('region') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="text-sm text-gray-600 dark:text-gray-400">{{ __('sales.address') }} *</label>
                <input type="text" name="address" required maxlength="255" value="{{ old('address') }}" placeholder="{{ __('sales.address_placeholder') }}"
                       class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-4 py-2 text-sm mt-1">
                @error('address') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
        </div>
        <div>
            <label class="text-sm text-gray-600 dark:text-gray-400">{{ __('sales.company') }}</label>
            <input type="text" name="company" maxlength="191" value="{{ old('company') }}"
                   class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-4 py-2 text-sm mt-1">
        </div>
        <div>
            <label class="text-sm text-gray-600 dark:text-gray-400">{{ __('sales.industry_experience') }} *</label>
            <textarea name="industry_experience" required rows="3" maxlength="2000"
                      class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-4 py-2 text-sm mt-1">{{ old('industry_experience') }}</textarea>
        </div>
        <div>
            <label class="text-sm text-gray-600 dark:text-gray-400">{{ __('sales.sales_experience') }} *</label>
            <textarea name="sales_experience" required rows="3" maxlength="2000"
                      class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-4 py-2 text-sm mt-1">{{ old('sales_experience') }}</textarea>
        </div>
        <div>
            <label class="text-sm text-gray-600 dark:text-gray-400">{{ __('sales.client_resources') }}</label>
            <textarea name="client_resources" rows="2" maxlength="2000"
                      class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-4 py-2 text-sm mt-1">{{ old('client_resources') }}</textarea>
        </div>
        <div>
            <label class="text-sm text-gray-600 dark:text-gray-400">{{ __('sales.captcha') }} *</label>
            <div class="flex items-center gap-3 mt-1">
                <input type="text" name="captcha" required maxlength="5" autocomplete="off" value="{{ old('captcha') }}"
                       placeholder="{{ __('sales.captcha_placeholder') }}"
                       class="flex-1 min-w-0 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-4 py-2 text-sm">
                <img src="{{ route('captcha.generate') }}" alt="Captcha" id="apply-captcha-img"
                     class="h-10 flex-shrink-0 rounded cursor-pointer border" title="点击刷新"
                     onclick="this.src='{{ route('captcha.generate') }}?t='+Date.now()">
            </div>
            @error('captcha') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>
        <label class="flex items-start gap-2 text-sm text-gray-600 dark:text-gray-300">
            <input type="checkbox" name="compliance_commitment" value="1" required class="mt-1">
            <span>{{ __('sales.compliance_text') }}</span>
        </label>
        <div class="flex justify-center pt-2">
            <button type="submit" class="px-8 py-2 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700">{{ __('sales.apply_submit') }}</button>
        </div>
    </form>
    @endif
</div>
@endsection