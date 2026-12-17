<?php

namespace App\Filament\Resources\SalesQuoteResource\Pages;

use App\Filament\Resources\SalesQuoteResource;
use Filament\Resources\Pages\ListRecords;

class ListSalesQuotes extends ListRecords
{
    protected static string $resource = SalesQuoteResource::class;
}