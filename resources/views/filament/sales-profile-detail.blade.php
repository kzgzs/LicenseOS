<div class="space-y-3 text-sm">
    <div><b>{{ __('sales.industry_experience') }}：</b><p class="whitespace-pre-wrap mt-1">{{ $record->industry_experience ?: '-' }}</p></div>
    <div><b>{{ __('sales.sales_experience') }}：</b><p class="whitespace-pre-wrap mt-1">{{ $record->sales_experience ?: '-' }}</p></div>
    <div><b>{{ __('sales.client_resources') }}：</b><p class="whitespace-pre-wrap mt-1">{{ $record->client_resources ?: '-' }}</p></div>
</div>