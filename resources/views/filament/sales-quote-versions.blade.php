{{--
  版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
  商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
--}}
<div class="space-y-3 text-sm">
    @foreach($record->versions()->orderByDesc('version')->get() as $version)
    <div class="border rounded-lg p-3">
        <div class="font-semibold mb-1">{{ __('sales.quote_card_title', ['version' => $version->version]) }} · {{ $version->created_at?->format('Y-m-d H:i') }}</div>
        <pre class="text-xs whitespace-pre-wrap">{{ json_encode($version->snapshot, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>
    </div>
    @endforeach
</div>