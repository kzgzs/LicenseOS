@if($snapshot)
<pre class="text-xs whitespace-pre-wrap">{{ json_encode($snapshot->snapshot, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>
<p class="text-xs text-gray-400 mt-2">{{ __('sales.snapshot_created_at') }}：{{ $snapshot->created_at?->format('Y-m-d H:i:s') }}</p>
@else
<p class="text-sm text-gray-400">{{ __('sales.no_snapshot') }}</p>
@endif