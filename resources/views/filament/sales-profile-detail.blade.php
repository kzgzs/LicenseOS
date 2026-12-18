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