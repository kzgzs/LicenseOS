<?php

namespace App\Filament\Resources\SalesViolationResource\Pages;

use App\Filament\Resources\SalesViolationResource;
use Filament\Resources\Pages\ListRecords;

class ListSalesViolations extends ListRecords
{
    protected static string $resource = SalesViolationResource::class;

    protected function getHeaderActions(): array
    {
        return [\Filament\Actions\CreateAction::make()];
    }
}