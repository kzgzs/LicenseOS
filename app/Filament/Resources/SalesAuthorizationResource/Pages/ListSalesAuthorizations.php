<?php

namespace App\Filament\Resources\SalesAuthorizationResource\Pages;

use App\Filament\Resources\SalesAuthorizationResource;
use Filament\Resources\Pages\ListRecords;

class ListSalesAuthorizations extends ListRecords
{
    protected static string $resource = SalesAuthorizationResource::class;

    protected function getHeaderActions(): array
    {
        return [\Filament\Actions\CreateAction::make()];
    }
}