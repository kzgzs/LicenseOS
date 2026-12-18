{{--
  版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
  商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
--}}
@if($snapshot)
<pre class="text-xs whitespace-pre-wrap">{{ json_encode($snapshot->snapshot, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>
<p class="text-xs text-gray-400 mt-2">{{ __('sales.snapshot_created_at') }}：{{ $snapshot->created_at?->format('Y-m-d H:i:s') }}</p>
@else
<p class="text-sm text-gray-400">{{ __('sales.no_snapshot') }}</p>
@endif