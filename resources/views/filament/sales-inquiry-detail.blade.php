{{--
  版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
  商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
--}}
<div class="space-y-2 text-sm">
    @foreach(($record->needs ?? []) as $key => $value)
    @if($value)
    <div class="flex gap-2"><b class="min-w-24">{{ __('sales.need_' . $key) }}：</b><span>{{ $value }}</span></div>
    @endif
    @endforeach
    <div class="pt-2 border-t mt-2">
        <b>{{ __('sales.communication') }}：</b>
        <div class="max-h-80 overflow-y-auto mt-2 space-y-2">
            @foreach($record->messages()->oldest('id')->limit(200)->get() as $message)
            <div class="text-xs">
                <span class="text-gray-400">[{{ $message->sender_type }} {{ $message->created_at?->format('m-d H:i') }}]</span>
                {{ $message->body }}
            </div>
            @endforeach
        </div>
    </div>
</div>