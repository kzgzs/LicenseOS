<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Filament\Resources;

use App\Filament\Resources\CommissionResource\Pages;
use App\Models\Commission;
use App\Models\SiteSetting;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CommissionResource extends Resource
{

    public static function getModelLabel(): string
    {
        return __('佣金');
    }

    public static function getPluralModelLabel(): string
    {
        return __('佣金');
    }

    protected static ?string $model = Commission::class;
    protected static ?string $navigationIcon = 'heroicon-o-calculator';
    protected static ?int $navigationSort = 2;
    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav_group.finance');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->sortable()->label(__('admin.common.id'))->sortable(),
                Tables\Columns\TextColumn::make('order_id'),
                Tables\Columns\TextColumn::make('tenant.name')->searchable(),
                Tables\Columns\TextColumn::make('platform_fee')
                    ->prefix(SiteSetting::get('currency_symbol', '¥'))->numeric(decimalPlaces: 2)->label(__('admin.commission.platform_fee')),
                Tables\Columns\TextColumn::make('developer_income')
                    ->prefix(SiteSetting::get('currency_symbol', '¥'))->numeric(decimalPlaces: 2)->label(__('admin.commission.developer_income')),
                Tables\Columns\TextColumn::make('rate')->suffix('%'),
                Tables\Columns\TextColumn::make('commission_pool')->label(__('推广佣金池'))
                    ->prefix(SiteSetting::get('currency_symbol', '¥'))->numeric(decimalPlaces: 2),
                Tables\Columns\TextColumn::make('affiliate.name')->label(__('一级推广者'))->placeholder('-')->searchable(),
                Tables\Columns\TextColumn::make('affiliate_fee')->label(__('一级佣金'))
                    ->prefix(SiteSetting::get('currency_symbol', '¥'))->numeric(decimalPlaces: 2),
                Tables\Columns\TextColumn::make('affiliateLevel2.name')->label(__('二级推广者'))->placeholder('-')->toggleable(),
                Tables\Columns\TextColumn::make('affiliate_level2_fee')->label(__('二级佣金'))
                    ->prefix(SiteSetting::get('currency_symbol', '¥'))->numeric(decimalPlaces: 2)->toggleable(),
                Tables\Columns\TextColumn::make('salesProfile.real_name')->label(__('专业销售'))->placeholder('-')->toggleable(),
                Tables\Columns\TextColumn::make('sales_fee')->label(__('专业销售收益'))
                    ->prefix(SiteSetting::get('currency_symbol', '¥'))->numeric(decimalPlaces: 2)->toggleable(),
                Tables\Columns\TextColumn::make('status')->label(__('佣金状态'))->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'confirmed' => __('已确认'),
                        'reversed' => __('已冲回'),
                        default => __('待确认'),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'confirmed' => 'success',
                        'reversed' => 'danger',
                        default => 'warning',
                    }),
                Tables\Columns\TextColumn::make('created_at')->label(__('admin.common.created_at'))
                    ->dateTime(timezone: SiteSetting::get('timezone', 'Asia/Shanghai'))
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCommissions::route('/'),
        ];
    }
}
