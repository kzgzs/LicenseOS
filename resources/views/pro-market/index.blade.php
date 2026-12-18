{{--
  版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
  商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
--}}
@extends('layouts.app')
@section('title', __('sales.market_title'))
@section('content')
<div class="mb-8">
    <h1 class="text-3xl font-bold dark:text-white">{{ __('sales.market_title') }}</h1>
    <p class="text-gray-500 dark:text-gray-400 mt-2">{{ __('sales.market_subtitle') }}</p>
</div>

<form method="GET" class="mb-6 flex gap-2">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('sales.market_search') }}"
           class="flex-1 max-w-md border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-4 py-2 text-sm">
    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700">{{ __('search') }}</button>
</form>

<div class="grid md:grid-cols-3 gap-6">
    @forelse($products as $product)
    <a href="{{ route('pro-market.show', $product->slug) }}" class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border dark:border-gray-700 overflow-hidden hover:shadow-md transition-shadow">
        @if($product->cover_image)
        <img src="{{ Storage::disk('public')->url($product->cover_image) }}" alt="{{ $product->name }}" class="w-full h-40 object-cover">
        @else
        <div class="w-full h-40 bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center text-white text-2xl font-bold">{{ mb_substr($product->name, 0, 1) }}</div>
        @endif
        <div class="p-5">
            <h2 class="font-semibold text-lg dark:text-white mb-1">{{ $product->name }}</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 line-clamp-2 mb-3">{{ $product->getLocalizedShortDescription() ?: mb_substr(strip_tags($product->getLocalizedDescription()), 0, 80) }}</p>
            <div class="flex items-center justify-between">
                <span class="text-xs px-2 py-1 rounded-full bg-purple-100 text-purple-700 dark:bg-purple-900 dark:text-purple-300">{{ __('sales.inquiry_only_badge') }}</span>
                <span class="text-sm text-indigo-600 dark:text-indigo-400 font-medium">{{ __('sales.inquiry_btn') }} →</span>
            </div>
        </div>
    </a>
    @empty
    <div class="md:col-span-3 text-center py-16 text-gray-400">{{ __('sales.market_empty') }}</div>
    @endforelse
</div>

@if($products->hasPages())
<div class="mt-8">{{ $products->links() }}</div>
@endif
@endsection