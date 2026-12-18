{{--
  版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
  商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
--}}
@extends('layouts.app')
@section('title', $title ?? config('app.name', 'Platform'))
@section('content')
<div class="text-center py-20">
    <h1 class="text-4xl font-bold text-gray-900 mb-4">{{ $title ?? 'Coming Soon' }}</h1>
    <p class="text-lg text-gray-500 mb-8">{{ $message ?? 'This page is under construction.' }}</p>
    <a href="/" class="px-6 py-3 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">Back to Home</a>
</div>
@endsection
