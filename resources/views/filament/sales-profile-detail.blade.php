{{--
  版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
  商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
--}}
<div class="space-y-3 text-sm">
    <div class="grid grid-cols-2 gap-3">
        <div><b>{{ __('sales.wechat') }}：</b>{{ $record->wechat ?: '-' }}</div>
        <div><b>{{ __('sales.id_card') }}：</b>{{ $record->id_card ?: '-' }}</div>
        <div><b>{{ __('sales.region') }}：</b>{{ $record->region ?: '-' }}</div>
        <div><b>{{ __('sales.address') }}：</b>{{ $record->address ?: '-' }}</div>
    </div>
    <div><b>{{ __('sales.industry_experience') }}：</b><p class="whitespace-pre-wrap mt-1">{{ $record->industry_experience ?: '-' }}</p></div>
    <div><b>{{ __('sales.sales_experience') }}：</b><p class="whitespace-pre-wrap mt-1">{{ $record->sales_experience ?: '-' }}</p></div>
    <div><b>{{ __('sales.client_resources') }}：</b><p class="whitespace-pre-wrap mt-1">{{ $record->client_resources ?: '-' }}</p></div>
</div>