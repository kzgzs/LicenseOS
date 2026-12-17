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