{{--
  版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
  商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
--}}
@extends('layouts.app')
@section('title', __('sales.inquiry_detail_title'))
@section('content')
<div class="max-w-5xl mx-auto">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold dark:text-white">{{ $inquiry->product->name }}</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ __('sales.inquiry_status_' . $inquiry->status) }} · #{{ $inquiry->id }}</p>
        </div>
        <a href="{{ route('sales.dashboard') }}" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">{{ __('sales.back_workbench') }}</a>
    </div>

    @if($takenByOther)
        {{-- 他人已接待：仅通用提示，不泄露接待人身份与私密内容 --}}
        <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-700 rounded-lg p-6 text-amber-800 dark:text-amber-200">
            {{ __('sales.already_taken') }}
        </div>
    @else
    <div class="grid lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2">
            {{-- 消息区 --}}
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border dark:border-gray-700 mb-6">
                <div class="p-4 border-b dark:border-gray-700">
                    <h2 class="font-semibold dark:text-white">{{ $mine ? __('sales.communication') : __('sales.masked_preview') }}</h2>
                </div>
                @if($mine)
                <div id="message-list" class="p-5 space-y-4 max-h-[55vh] overflow-y-auto">
                    @foreach($messages as $message)
                    <div class="flex {{ $message->sender_type === 'sales' ? 'justify-end' : 'justify-start' }}" data-mid="{{ $message->id }}">
                        <div class="max-w-[80%] rounded-lg px-4 py-2 text-sm {{ $message->sender_type === 'sales' ? 'bg-indigo-600 text-white' : ($message->sender_type === 'customer' ? 'bg-green-50 dark:bg-green-900/30 text-gray-800 dark:text-gray-200 border border-green-200 dark:border-green-700' : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300') }}">
                            <div class="text-xs opacity-70 mb-1">
                                @if($message->sender_type === 'bot'){{ __('sales.sender_bot') }}@elseif($message->sender_type === 'customer'){{ __('sales.sender_customer') }}@elseif($message->sender_type === 'system'){{ __('sales.sender_system') }}@else{{ __('sales.sender_me') }}@endif
                                · {{ $message->created_at?->format('m-d H:i') }}
                            </div>
                            <div class="whitespace-pre-wrap">{{ $message->body }}</div>
                        </div>
                    </div>
                    @endforeach
                </div>
                @if(!$inquiry->isClosed())
                <form method="POST" action="{{ route('sales.message', $inquiry->id) }}" class="p-4 border-t dark:border-gray-700 flex gap-2">
                    @csrf
                    <input type="text" name="body" required maxlength="2000" autocomplete="off" placeholder="{{ __('sales.sales_reply_placeholder') }}"
                           class="flex-1 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-4 py-2 text-sm">
                    <button type="submit" class="px-5 py-2 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700">{{ __('send') }}</button>
                </form>
                @endif
                @else
                <div class="p-5">
                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">{{ __('sales.masked_hint') }}</p>
                    <form method="POST" action="{{ route('sales.message', $inquiry->id) }}" class="flex gap-2">
                        @csrf
                        <input type="text" name="body" required maxlength="2000" placeholder="{{ __('sales.first_message_placeholder') }}"
                               class="flex-1 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-4 py-2 text-sm">
                        <button type="submit" class="px-5 py-2 bg-green-600 text-white rounded-lg text-sm hover:bg-green-700">{{ __('sales.send_first_message') }}</button>
                    </form>
                    <p class="text-xs text-gray-400 mt-2">{{ __('sales.lock_rule_hint') }}</p>
                </div>
                @endif
            </div>

            @if($mine)
            {{-- 报价管理 --}}
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border dark:border-gray-700 mb-6">
                <div class="p-4 border-b dark:border-gray-700"><h2 class="font-semibold dark:text-white">{{ __('sales.quotes_title') }}</h2></div>
                <div class="p-5 space-y-4">
                    @foreach($quotes as $quote)
                    <div class="border dark:border-gray-700 rounded-lg p-4">
                        <div class="flex items-center justify-between mb-2">
                            <span class="font-medium text-sm dark:text-gray-200">{{ __('sales.quote_card_title', ['version' => $quote->version]) }} · {{ $currencySymbol }}{{ number_format($quote->total(), 2) }}</span>
                            <span class="text-xs px-2 py-1 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300">{{ __('sales.qstatus_' . $quote->status) }}</span>
                        </div>
                        @if($quote->approval_note)<p class="text-xs text-gray-400 mb-2">{{ $quote->approval_note }}</p>@endif
                        <div class="flex flex-wrap gap-2">
                            @if($quote->status === 'approved')
                            <form method="POST" action="{{ route('sales.quote.send', [$inquiry->id, $quote->id]) }}">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 bg-indigo-600 text-white rounded-lg text-xs hover:bg-indigo-700">{{ __('sales.send_quote_btn') }}</button>
                            </form>
                            @endif
                            @if(in_array($quote->status, ['approved', 'sent', 'accepted'], true) && $authorization && $authorization->can_create_link)
                            <form method="POST" action="{{ route('sales.link.create', [$inquiry->id, $quote->id]) }}">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 bg-green-600 text-white rounded-lg text-xs hover:bg-green-700">{{ __('sales.create_link_btn') }}</button>
                            </form>
                            @endif
                        </div>
                        @php $quoteLinks = $links->where('quote_id', $quote->id); @endphp
                        @foreach($quoteLinks as $link)
                        <div class="mt-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg p-3 text-xs">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <span class="text-gray-500 dark:text-gray-400">{{ __('sales.link_status_' . $link->status) }} · {{ __('sales.valid_until') }} {{ $link->expires_at?->format('Y-m-d H:i') ?? '-' }}</span>
                                @if($link->status === 'active')
                                <form method="POST" action="{{ route('sales.link.revoke', [$inquiry->id, $link->id]) }}">
                                    @csrf
                                    <button type="submit" class="text-red-500 underline">{{ __('sales.revoke_link_btn') }}</button>
                                </form>
                                @endif
                            </div>
                            @if($link->status === 'active')
                            <div class="flex gap-2">
                                <input type="text" readonly value="{{ $link->url() }}" id="link-{{ $link->id }}"
                                       class="flex-1 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded px-2 py-1 font-mono">
                                <button type="button" onclick="copyText('link-{{ $link->id }}')" class="px-2 py-1 border border-gray-300 dark:border-gray-600 rounded text-gray-600 dark:text-gray-300">{{ __('affiliate.copy') }}</button>
                            </div>
                            @endif
                        </div>
                        @endforeach
                    </div>
                    @endforeach

                    @if(!$inquiry->isClosed() && $authorization && $authorization->can_quote)
                    <details class="border dark:border-gray-700 rounded-lg p-4" {{ $quotes->isEmpty() ? 'open' : '' }}>
                        <summary class="cursor-pointer font-medium text-sm dark:text-gray-200">{{ __('sales.new_quote') }}</summary>
                        <form method="POST" action="{{ route('sales.quote.store', $inquiry->id) }}" class="grid md:grid-cols-2 gap-3 mt-4">
                            @csrf
                            <div>
                                <label class="text-xs text-gray-500 dark:text-gray-400">{{ __('sales.quote_amount') }} *</label>
                                <input type="number" name="amount" step="0.01" min="0.01" required
                                       class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-3 py-2 text-sm mt-1">
                                @if($authorization->price_min !== null || $authorization->price_max !== null)
                                <p class="text-xs text-gray-400 mt-1">{{ __('sales.price_bounds_hint', ['min' => $authorization->price_min ?? '0', 'max' => $authorization->price_max ?? '∞']) }}</p>
                                @endif
                            </div>
                            <div>
                                <label class="text-xs text-gray-500 dark:text-gray-400">{{ __('sales.valid_until') }}</label>
                                <input type="date" name="valid_until"
                                       class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-3 py-2 text-sm mt-1">
                            </div>
                            <div>
                                <label class="text-xs text-gray-500 dark:text-gray-400">{{ __('sales.deployment_fee') }}</label>
                                <input type="number" name="deployment_fee" step="0.01" min="0" value="0"
                                       class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-3 py-2 text-sm mt-1">
                            </div>
                            <div>
                                <label class="text-xs text-gray-500 dark:text-gray-400">{{ __('sales.service_fee') }}</label>
                                <input type="number" name="service_fee" step="0.01" min="0" value="0"
                                       class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-3 py-2 text-sm mt-1">
                            </div>
                            <div>
                                <label class="text-xs text-gray-500 dark:text-gray-400">{{ __('sales.maintenance_fee') }}</label>
                                <input type="number" name="maintenance_fee" step="0.01" min="0" value="0"
                                       class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-3 py-2 text-sm mt-1">
                            </div>
                            <div>
                                <label class="text-xs text-gray-500 dark:text-gray-400">{{ __('sales.license_months') }} *</label>
                                <input type="number" name="license_months" min="1" max="1200" value="12" required
                                       class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-3 py-2 text-sm mt-1">
                            </div>
                            <div>
                                <label class="text-xs text-gray-500 dark:text-gray-400">{{ __('sales.update_months') }} *</label>
                                <input type="number" name="update_months" min="0" max="1200" value="12" required
                                       class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-3 py-2 text-sm mt-1">
                            </div>
                            <div class="md:col-span-2">
                                <label class="text-xs text-gray-500 dark:text-gray-400">{{ __('sales.deliverables') }}</label>
                                <textarea name="deliverables" rows="2" maxlength="2000"
                                          class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-3 py-2 text-sm mt-1"></textarea>
                            </div>
                            <div class="md:col-span-2">
                                <label class="text-xs text-gray-500 dark:text-gray-400">{{ __('sales.payment_terms') }}</label>
                                <input type="text" name="payment_terms" maxlength="1000"
                                       class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-3 py-2 text-sm mt-1">
                            </div>
                            <div class="md:col-span-2">
                                <button type="submit" class="px-5 py-2 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700">{{ __('sales.submit_quote') }}</button>
                                @if($authorization->requires_approval)
                                <span class="text-xs text-gray-400 ml-2">{{ __('sales.all_quotes_need_approval') }}</span>
                                @endif
                            </div>
                        </form>
                    </details>
                    @endif
                </div>
            </div>

            {{-- 放弃接待 --}}
            @if(!$inquiry->isClosed())
            <details class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border dark:border-gray-700 p-4 mb-6">
                <summary class="cursor-pointer text-sm text-gray-500 dark:text-gray-400">{{ __('sales.abandon_title') }}</summary>
                <form method="POST" action="{{ route('sales.abandon', $inquiry->id) }}" class="mt-3 flex gap-2">
                    @csrf
                    <input type="text" name="reason" required maxlength="500" placeholder="{{ __('sales.abandon_reason') }}"
                           class="flex-1 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 rounded-lg px-3 py-2 text-sm">
                    <button type="submit" class="px-4 py-2 border border-red-300 dark:border-red-700 text-red-600 dark:text-red-400 rounded-lg text-sm">{{ __('sales.abandon_btn') }}</button>
                </form>
            </details>
            @endif
            @endif
        </div>

        {{-- 客户需求档案 --}}
        <div class="lg:col-span-1">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border dark:border-gray-700 p-5 sticky top-8">
                <h2 class="font-semibold dark:text-white mb-4">{{ $mine ? __('sales.customer_needs') : __('sales.masked_needs') }}</h2>
                <dl class="space-y-3 text-sm">
                    @foreach($needs as $key => $value)
                    @if($value)
                    <div>
                        <dt class="text-gray-400 text-xs">{{ __('sales.need_' . $key) }}</dt>
                        <dd class="dark:text-gray-200 mt-0.5">{{ $value }}</dd>
                    </div>
                    @endif
                    @endforeach
                    @if(empty(array_filter($needs)))
                    <p class="text-gray-400 text-sm">{{ __('sales.needs_collecting') }}</p>
                    @endif
                </dl>
                @if($mine && $inquiry->follow_up_deadline)
                <p class="text-xs text-gray-400 mt-4 pt-3 border-t dark:border-gray-700">
                    {{ __('sales.follow_up_deadline') }}：{{ $inquiry->follow_up_deadline->format('Y-m-d H:i') }}
                </p>
                @endif
            </div>
        </div>
    </div>
    @endif
</div>

<script>
function copyText(id) {
    var input = document.getElementById(id);
    input.select();
    document.execCommand('copy');
    alert('{{ __('affiliate.copied') }}');
}
(function () {
    var list = document.getElementById('message-list');
    if (!list) return;
    list.scrollTop = list.scrollHeight;
    var lastId = {{ $messages->max('id') ?? 0 }};
    setInterval(function () {
        fetch('{{ route('sales.poll', $inquiry->id) }}?after=' + lastId, { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
                if (!data) return;
                (data.messages || []).forEach(function (m) {
                    lastId = Math.max(lastId, m.id);
                    var wrap = document.createElement('div');
                    wrap.className = 'flex justify-start';
                    var cls = m.sender_type === 'customer'
                        ? 'bg-green-50 dark:bg-green-900/30 text-gray-800 dark:text-gray-200 border border-green-200 dark:border-green-700'
                        : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300';
                    var label = m.sender_type === 'customer' ? '{{ __('sales.sender_customer') }}' : (m.sender_type === 'bot' ? '{{ __('sales.sender_bot') }}' : '{{ __('sales.sender_system') }}');
                    wrap.innerHTML = '<div class="max-w-[80%] rounded-lg px-4 py-2 text-sm ' + cls + '"><div class="text-xs opacity-70 mb-1">' + label + ' · ' + (m.time || '') + '</div><div class="whitespace-pre-wrap"></div></div>';
                    wrap.querySelector('.whitespace-pre-wrap').textContent = m.body;
                    list.appendChild(wrap);
                    list.scrollTop = list.scrollHeight;
                });
            })
            .catch(function () {});
    }, 5000);
})();
</script>
@endsection