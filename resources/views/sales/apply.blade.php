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
        <label class="flex items-start gap-2 text-sm text-gray-600 dark:text-gray-300">
            <input type="checkbox" name="compliance_commitment" value="1" required class="mt-1">
            <span>{{ __('sales.compliance_text') }}</span>
        </label>
        <button type="submit" class="px-6 py-2 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700">{{ __('sales.apply_submit') }}</button>
    </form>
    @endif
</div>
@endsection