<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    /**
     * Apply shared save rules (free toggle, trial fallback, readme_sections sync).
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return ProductResource::applyProductSaveRules($data);
    }

    /**
     * forceFill so non-fillable-but-real columns (e.g. license_protection_enabled)
     * are persisted; plain Model::create() would silently drop them.
     */
    protected function handleRecordCreation(array $data): Model
    {
        $zip = $data['plugin_zip'] ?? null;
        unset($data['plugin_zip']); // 表单临时字段，无对应列
        $record = new (static::getModel());
        $record->forceFill($data)->save();
        if ($zip && in_array($record->type, ProductResource::PACKAGE_TYPES)) {
            ProductResource::registerPackageFromZip($record, $zip);
        }

        return $record;
    }
}
