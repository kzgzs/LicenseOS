<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Filament\Resources\UpdatePackageResource\Pages;

use App\Filament\Resources\UpdatePackageResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListUpdatePackages extends ListRecords
{
    protected static string $resource = UpdatePackageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
