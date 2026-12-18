{{--
  版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
  商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
--}}
@extends('layouts.app')
@section('title', __('sales.link_closed_title'))
@section('content')
<div class="max-w-md mx-auto text-center py-16">
    <div class="text-5xl mb-6">🔒</div>
    <h1 class="text-2xl font-bold dark:text-white mb-3">{{ __('sales.link_closed_title') }}</h1>
    <p class="text-gray-500 dark:text-gray-400 mb-8">{{ $reason }}</p>
    @if($link->quote && $link->quote->product)
    <a href="{{ route('pro-market.show', $link->quote->product->slug) }}" class="inline-block px-6 py-3 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700">
        {{ __('sales.back_to_product') }}
    </a>
    @endif
    <p class="text-xs text-gray-400 mt-8">{{ __('sales.closed_privacy_hint') }}</p>
</div>
@endsection