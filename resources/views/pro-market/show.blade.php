{{--
  版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
  商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
--}}
@extends('layouts.app')
@section('title', $product->name . ' - ' . __('sales.market_title'))
@section('content')
<nav class="text-sm text-gray-500 dark:text-gray-400 mb-4">
    <a href="{{ route('pro-market.index') }}" class="hover:text-indigo-600">{{ __('sales.market_title') }}</a>
    <span class="mx-2">/</span>
    <span class="dark:text-gray-300">{{ $product->name }}</span>
</nav>

<div class="grid lg:grid-cols-3 gap-8">
    <div class="lg:col-span-2">
        <h1 class="text-3xl font-bold dark:text-white mb-3">{{ $product->name }}</h1>
        <div class="flex flex-wrap gap-2 mb-6">
            <span class="text-xs px-2 py-1 rounded-full bg-purple-100 text-purple-700 dark:bg-purple-900 dark:text-purple-300">{{ __('sales.inquiry_only_badge') }}</span>
            @if($product->category)
            <span class="text-xs px-2 py-1 rounded-full bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300">{{ $product->category->name }}</span>
            @endif
            <span class="text-xs px-2 py-1 rounded-full bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300">{{ \App\Models\Product::TYPES[$product->type] ?? $product->type }}</span>
        </div>

        @if($product->cover_image)
        <img src="{{ Storage::disk('public')->url($product->cover_image) }}" alt="{{ $product->name }}" class="w-full rounded-lg mb-6">
        @endif

        @if($product->screenshots && is_array($product->screenshots) && count($product->screenshots))
        <div class="grid grid-cols-2 gap-3 mb-6">
            @foreach(array_slice($product->screenshots, 0, 4) as $shot)
            @php $url = is_array($shot) ? ($shot['url'] ?? '') : $shot; @endphp
            @if($url)
            <img src="{{ Storage::disk('public')->url($url) }}" alt="{{ $product->name }}" class="w-full rounded-lg border dark:border-gray-700">
            @endif
            @endforeach
        </div>
        @endif

        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-6 prose dark:prose-invert max-w-none">
            {!! nl2br(e($product->getLocalizedDescription())) !!}
        </div>
    </div>

    <div class="lg:col-span-1">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border dark:border-gray-700 p-6 sticky top-8">
            <div class="text-center mb-4">
                <div class="text-2xl font-bold text-purple-600 dark:text-purple-400 mb-1">{{ __('sales.price_on_request') }}</div>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('sales.price_hint') }}</p>
            </div>

            @auth
                @if($existingInquiry)
                <a href="{{ route('inquiries.chat', $existingInquiry->id) }}" class="block w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-medium text-center transition-colors">
                    {{ __('sales.continue_inquiry') }}
                </a>
                @else
                <form method="POST" action="{{ route('pro-market.inquiry', $product->slug) }}">
                    @csrf
                    <button type="submit" class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-medium transition-colors">
                        {{ __('sales.inquiry_btn') }}
                    </button>
                </form>
                @endif
            @else
                <a href="{{ route('login') }}" class="block w-full py-3 bg-gray-500 hover:bg-gray-600 text-white rounded-lg font-medium text-center transition-colors">
                    {{ __('sales.login_to_inquire') }}
                </a>
            @endauth

            <div class="mt-6 space-y-3 text-sm text-gray-600 dark:text-gray-300">
                <div class="flex gap-2"><span>✓</span><span>{{ __('sales.flow_step1') }}</span></div>
                <div class="flex gap-2"><span>✓</span><span>{{ __('sales.flow_step2') }}</span></div>
                <div class="flex gap-2"><span>✓</span><span>{{ __('sales.flow_step3') }}</span></div>
                <div class="flex gap-2"><span>✓</span><span>{{ __('sales.flow_step4') }}</span></div>
            </div>

            <p class="text-xs text-gray-400 mt-6">{{ __('sales.privacy_hint') }}</p>
        </div>
    </div>
</div>
@endsection