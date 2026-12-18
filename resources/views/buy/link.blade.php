{{--
  版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
  商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
--}}
@extends('layouts.app')
@section('title', __('sales.buy_title'))
@section('content')
<div class="max-w-xl mx-auto">
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border dark:border-gray-700 p-8">
        <h1 class="text-2xl font-bold dark:text-white mb-1">{{ $quote->product->name }}</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mb-6">{{ __('sales.buy_subtitle', ['version' => $quote->version]) }}</p>

        <div class="space-y-2 text-sm text-gray-600 dark:text-gray-300 mb-6">
            <div class="flex justify-between"><span>{{ __('sales.quote_amount') }}</span><span>{{ $currencySymbol }}{{ number_format((float)$quote->amount, 2) }}</span></div>
            @if((float)$quote->deployment_fee > 0)<div class="flex justify-between"><span>{{ __('sales.deployment_fee') }}</span><span>{{ $currencySymbol }}{{ number_format((float)$quote->deployment_fee, 2) }}</span></div>@endif
            @if((float)$quote->service_fee > 0)<div class="flex justify-between"><span>{{ __('sales.service_fee') }}</span><span>{{ $currencySymbol }}{{ number_format((float)$quote->service_fee, 2) }}</span></div>@endif
            @if((float)$quote->maintenance_fee > 0)<div class="flex justify-between"><span>{{ __('sales.maintenance_fee') }}</span><span>{{ $currencySymbol }}{{ number_format((float)$quote->maintenance_fee, 2) }}</span></div>@endif
            <div class="flex justify-between"><span>{{ __('sales.license_months') }}</span><span>{{ $quote->license_months }}</span></div>
            <div class="flex justify-between"><span>{{ __('sales.update_months') }}</span><span>{{ $quote->update_months }}</span></div>
            <div class="flex justify-between"><span>{{ __('sales.valid_until') }}</span><span>{{ $link->expires_at?->format('Y-m-d H:i') ?? '-' }}</span></div>
            <div class="flex justify-between pt-3 border-t dark:border-gray-700 text-lg font-bold dark:text-white">
                <span>{{ __('sales.quote_total') }}</span><span>{{ $currencySymbol }}{{ number_format($quote->total(), 2) }}</span>
            </div>
        </div>

        @if($quote->deliverables)
        <p class="text-xs text-gray-400 mb-6">{{ $quote->deliverables }}</p>
        @endif

        @if($boundMismatch)
            <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-700 rounded-lg p-4 text-sm text-red-700 dark:text-red-300">{{ __('sales.link_customer_mismatch') }}</div>
        @elseif(empty($availableMethods))
            <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-700 rounded-lg p-4 text-sm text-amber-800 dark:text-amber-200">{{ __('sales.no_payment_method') }}</div>
        @else
            @auth
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">{{ __('payment.method') }}</label>
                <div class="flex gap-2">
                    @foreach($availableMethods as $method)
                    <button type="button" data-method="{{ $method }}" class="pay-method-btn flex-1 py-2 px-3 rounded-lg border-2 text-sm font-medium {{ $loop->first ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300' : 'border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-300' }}">
                        {{ __('payment.' . $method) }}
                    </button>
                    @endforeach
                </div>
            </div>
            <button type="button" id="pay-btn" class="w-full py-3 bg-green-600 hover:bg-green-700 text-white rounded-lg font-medium transition-colors">
                {{ __('sales.pay_now') }} · {{ $currencySymbol }}{{ number_format($quote->total(), 2) }}
            </button>
            <div id="pay-error" class="hidden mt-3 text-sm text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/20 p-3 rounded-lg"></div>
            @else
            <a href="{{ route('login') }}" class="block w-full py-3 bg-gray-500 hover:bg-gray-600 text-white rounded-lg font-medium text-center">{{ __('sales.login_to_pay') }}</a>
            @endauth
        @endif

        <p class="text-xs text-gray-400 mt-6 text-center">{{ __('sales.buy_privacy_hint') }}</p>
    </div>
</div>

{{-- 微信扫码弹窗 --}}
<div id="wechat-qr-modal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center">
    <div class="bg-white rounded-lg p-8 max-w-sm w-full mx-4 text-center">
        <h3 class="text-xl font-bold text-gray-900 mb-2">{{ __('product.wechat_pay') }}</h3>
        <p class="text-gray-500 text-sm mb-4">{{ __('product.wechat_scan') }}</p>
        <div id="wechat-qr" class="flex justify-center mb-4"></div>
        <p class="text-gray-400 text-xs mb-4">{{ __('product.wechat_waiting') }}</p>
        <button type="button" onclick="document.getElementById('wechat-qr-modal').classList.add('hidden')" class="text-gray-500 text-sm underline">{{ __('cancel') }}</button>
    </div>
</div>

@auth
<script src="https://cdn.bootcdn.net/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
(function () {
    var selectedMethod = '{{ $availableMethods[0] ?? 'wechat' }}';
    var btns = document.querySelectorAll('.pay-method-btn');
    btns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            selectedMethod = btn.dataset.method;
            btns.forEach(function (b) {
                b.className = 'pay-method-btn flex-1 py-2 px-3 rounded-lg border-2 text-sm font-medium ' + (b === btn
                    ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300'
                    : 'border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-300');
            });
        });
    });

    var payBtn = document.getElementById('pay-btn');
    if (!payBtn) return;
    payBtn.addEventListener('click', function () {
        payBtn.disabled = true;
        payBtn.textContent = '{{ __('sales.pay_processing') }}';
        fetch('{{ route('buy.pay', $link->token) }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ method: selectedMethod })
        })
        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); })
        .then(function (res) {
            if (!res.ok || res.data.error) {
                showError(res.data.error || '{{ __('sales.pay_error') }}');
                return;
            }
            if (selectedMethod === 'wechat') {
                showQr(res.data.checkout_url, res.data.order_id);
            } else {
                window.location.href = res.data.checkout_url;
            }
        })
        .catch(function () { showError('{{ __('sales.pay_error') }}'); });
    });

    function showError(msg) {
        var box = document.getElementById('pay-error');
        box.textContent = msg;
        box.classList.remove('hidden');
        payBtn.disabled = false;
        payBtn.textContent = '{{ __('sales.pay_now') }}';
    }

    function showQr(codeUrl, orderId) {
        var modal = document.getElementById('wechat-qr-modal');
        var box = document.getElementById('wechat-qr');
        box.innerHTML = '';
        if (typeof QRCode !== 'undefined') {
            new QRCode(box, { text: codeUrl, width: 200, height: 200 });
        } else {
            box.textContent = codeUrl;
        }
        modal.classList.remove('hidden');
        var timer = setInterval(function () {
            fetch('/checkout/status/' + orderId, { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (d.paid) {
                        clearInterval(timer);
                        window.location.href = '/checkout/success?session_id=' + orderId;
                    }
                })
                .catch(function () {});
        }, 3000);
    }
})();
</script>
@endauth
@endsection