{{--
  版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
  商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
--}}
@extends('layouts.app')
@section('title', 'Application Submitted')
@section('content')
<div class="max-w-md mx-auto mt-16 text-center">
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-8">
        <div class="text-5xl mb-4">&#9989;</div>
        <h2 class="text-2xl font-bold mb-2 dark:text-white">Application Submitted</h2>
        <p class="text-gray-600 dark:text-gray-300 mb-6">
            Your developer application has been received and is under review.
            You will receive an email once it is approved.
        </p>
        <p class="text-sm text-gray-400 dark:text-gray-500 mb-6">
            Typical review time: 1-2 business days
        </p>
        <a href="{{ route('home') }}" class="px-6 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">Back to Home</a>
    </div>
</div>
@endsection
