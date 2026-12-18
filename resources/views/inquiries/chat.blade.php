{{--
  版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
  商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
--}}
@extends('layouts.app')
@section('title', __('sales.inquiry_chat_title'))
@section('content')
<div class="max-w-3xl mx-auto">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold dark:text-white">{{ __('sales.inquiry_chat_title') }}</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                <a href="{{ route('pro-market.show', $inquiry->product->slug) }}" class="hover:text-indigo-600">{{ $inquiry->product->name }}</a>
                · {{ __('sales.inquiry_status_' . $inquiry->status) }}
            </p>
        </div>
        <a href="{{ route('pro-market.index') }}" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">{{ __('back') }}</a>
    </div>

    {{-- 报价卡片 --}}
    @foreach($quotes as $quote)
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-indigo-200 dark:border-indigo-700 p-5 mb-4">
        <div class="flex items-center justify-between mb-3">
            <h2 class="font-semibold dark:text-white">{{ __('sales.quote_card_title', ['version' => $quote->version]) }}</h2>
            <span class="text-xs px-2 py-1 rounded-full bg-indigo-100 text-indigo-700 dark:bg-indigo-900 dark:text-indigo-300">{{ __('sales.qstatus_' . $quote->status) }}</span>
        </div>
        <div class="grid grid-cols-2 gap-2 text-sm text-gray-600 dark:text-gray-300 mb-3">
            <div>{{ __('sales.quote_amount') }}：{{ $currencySymbol }}{{ number_format((float)$quote->amount, 2) }}</div>
            <div>{{ __('sales.quote_total') }}：<b>{{ $currencySymbol }}{{ number_format($quote->total(), 2) }}</b></div>
            <div>{{ __('sales.license_months') }}：{{ $quote->license_months }}</div>
            <div>{{ __('sales.update_months') }}：{{ $quote->update_months }}</div>
            @if((float)$quote->deployment_fee > 0)<div>{{ __('sales.deployment_fee') }}：{{ $currencySymbol }}{{ number_format((float)$quote->deployment_fee, 2) }}</div>@endif
            @if((float)$quote->service_fee > 0)<div>{{ __('sales.service_fee') }}：{{ $currencySymbol }}{{ number_format((float)$quote->service_fee, 2) }}</div>@endif
            @if((float)$quote->maintenance_fee > 0)<div>{{ __('sales.maintenance_fee') }}：{{ $currencySymbol }}{{ number_format((float)$quote->maintenance_fee, 2) }}</div>@endif
            <div>{{ __('sales.valid_until') }}：{{ $quote->valid_until?->format('Y-m-d') ?? '-' }}</div>
        </div>
        @if($quote->deliverables)<p class="text-sm text-gray-500 dark:text-gray-400 mb-3">{{ $quote->deliverables }}</p>@endif
        @if($quote->status === 'sent')
        <form method="POST" action="{{ route('inquiries.quote.accept', [$inquiry->id, $quote->id]) }}">
            @csrf
            <button type="submit" class="px-5 py-2 bg-green-600 text-white rounded-lg text-sm hover:bg-green-700">{{ __('sales.accept_quote_btn') }}</button>
        </form>
        @elseif($quote->status === 'accepted')
        <p class="text-sm text-green-600 dark:text-green-400">{{ __('sales.quote_accepted_wait_link') }}</p>
        @elseif($quote->status === 'won')
        <p class="text-sm text-green-600 dark:text-green-400">{{ __('sales.deal_done_hint') }}</p>
        @endif
    </div>
    @endforeach

    {{-- 消息区 --}}
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border dark:border-gray-700 mb-4">
        <div id="message-list" class="p-5 space-y-4 max-h-[60vh] overflow-y-auto">
            @foreach($messages as $message)
            <div class="flex {{ $message->sender_type === 'customer' ? 'justify-end' : 'justify-start' }}" data-mid="{{ $message->id }}">
                <div class="max-w-[80%] rounded-lg px-4 py-2 text-sm {{ $message->sender_type === 'customer' ? 'bg-indigo-600 text-white' : ($message->sender_type === 'sales' ? 'bg-green-50 dark:bg-green-900/30 text-gray-800 dark:text-gray-200 border border-green-200 dark:border-green-700' : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300') }}">
                    <div class="text-xs opacity-70 mb-1">
                        @if($message->sender_type === 'bot'){{ __('sales.sender_bot') }}@elseif($message->sender_type === 'sales'){{ __('sales.sender_sales') }}@elseif($message->sender_type === 'system'){{ __('sales.sender_system') }}@else{{ __('sales.sender_me') }}@endif
                        · {{ $message->created_at?->format('m-d H:i') }}
                    </div>
                    <div class="whitespace-pre-wrap">{{ $message->body }}</div>
                </div>
            </div>
            @endforeach
        </div>

        @if(!$inquiry->isClosed())
        <form method="POST" action="{{ route('inquiries.reply', $inquiry->id) }}" class="p-4 border-t dark:border-gray-700 flex gap-2">
            @csrf
            <input type="text" name="body" required maxlength="2000" autocomplete="off"
                   placeholder="{{ $botActive ? __('sales.answer_bot_placeholder') : __('sales.reply_placeholder') }}"
                   class="flex-1 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-4 py-2 text-sm">
            <button type="submit" class="px-5 py-2 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700">{{ __('send') }}</button>
        </form>
        @else
        <div class="p-4 border-t dark:border-gray-700 text-sm text-gray-400 text-center">{{ __('sales.inquiry_closed_hint') }}</div>
        @endif
    </div>
</div>

<script>
(function () {
    var list = document.getElementById('message-list');
    if (list) list.scrollTop = list.scrollHeight;
    var lastId = {{ $messages->max('id') ?? 0 }};
    var closed = {{ $inquiry->isClosed() ? 'true' : 'false' }};
    if (closed) return;
    setInterval(function () {
        fetch('{{ route('inquiries.poll', $inquiry->id) }}?after=' + lastId, { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                (data.messages || []).forEach(function (m) {
                    lastId = Math.max(lastId, m.id);
                    var wrap = document.createElement('div');
                    wrap.className = 'flex justify-start';
                    var cls = m.sender_type === 'sales'
                        ? 'bg-green-50 dark:bg-green-900/30 text-gray-800 dark:text-gray-200 border border-green-200 dark:border-green-700'
                        : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300';
                    var label = m.sender_type === 'bot' ? '{{ __('sales.sender_bot') }}' : (m.sender_type === 'sales' ? '{{ __('sales.sender_sales') }}' : '{{ __('sales.sender_system') }}');
                    wrap.innerHTML = '<div class="max-w-[80%] rounded-lg px-4 py-2 text-sm ' + cls + '"><div class="text-xs opacity-70 mb-1">' + label + ' · ' + (m.time || '') + '</div><div class="whitespace-pre-wrap"></div></div>';
                    wrap.querySelector('.whitespace-pre-wrap').textContent = m.body;
                    list.appendChild(wrap);
                    list.scrollTop = list.scrollHeight;
                });
                if (data.status === 'won' || data.status === 'lost') { location.reload(); }
            })
            .catch(function () {});
    }, 5000);
})();
</script>
@endsection