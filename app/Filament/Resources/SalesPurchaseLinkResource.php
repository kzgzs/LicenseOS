<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Filament\Resources;

use App\Filament\Resources\SalesPurchaseLinkResource\Pages;
use App\Models\SalesPurchaseLink;
use App\Services\Sales\ProfessionalSalesService;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\Action;

class SalesPurchaseLinkResource extends Resource
{
    protected static ?string $model = SalesPurchaseLink::class;
    protected static ?string $navigationIcon = 'heroicon-o-link';
    protected static ?int $navigationSort = 5;

    public static function getModelLabel(): string { return __('专属购买链接'); }
    public static function getPluralModelLabel(): string { return __('专属购买链接'); }
    public static function getNavigationGroup(): ?string { return __('专业销售'); }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->label(__('admin.common.id'))->sortable(),
                Tables\Columns\TextColumn::make('quote.product.name')->label(__('产品'))->searchable(),
                Tables\Columns\TextColumn::make('quote.salesProfile.real_name')->label(__('销售人员')),
                Tables\Columns\TextColumn::make('status')->label(__('admin.common.status'))->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success', 'used' => 'info',
                        'revoked', 'expired' => 'danger', default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('expires_at')->label(__('到期时间'))->dateTime()->placeholder('-'),
                Tables\Columns\TextColumn::make('access_count')->label(__('访问次数')),
                Tables\Columns\TextColumn::make('order_id')->label(__('成交订单'))->placeholder('-'),
                Tables\Columns\TextColumn::make('used_at')->label(__('成交时间'))->dateTime()->placeholder('-')->toggleable(),
                Tables\Columns\TextColumn::make('revoke_reason')->label(__('撤销原因'))->placeholder('-')->toggleable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')->label(__('admin.common.status'))
                    ->options(['active' => __('生效'), 'used' => __('已成交关闭'), 'revoked' => __('已撤销'), 'expired' => __('已过期')]),
            ])
            ->actions([
                Action::make('revoke')->label(__('撤销链接'))
                    ->visible(fn (SalesPurchaseLink $record) => $record->status === 'active')
                    ->color('danger')
                    ->form([Forms\Components\Textarea::make('reason')->label(__('撤销原因'))->required()->rows(2)])
                    ->action(fn (SalesPurchaseLink $record, array $data) => app(ProfessionalSalesService::class)
                        ->revokeLink(auth()->user(), $record, $data['reason'])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListSalesPurchaseLinks::route('/')];
    }
}