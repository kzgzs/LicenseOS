<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Filament\Resources;

use App\Filament\Resources\SalesQuoteResource\Pages;
use App\Models\SalesQuote;
use App\Models\SiteSetting;
use App\Services\Sales\ProfessionalSalesService;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\Action;

class SalesQuoteResource extends Resource
{
    protected static ?string $model = SalesQuote::class;
    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?int $navigationSort = 4;

    public static function getModelLabel(): string { return __('专属报价'); }
    public static function getPluralModelLabel(): string { return __('专属报价'); }
    public static function getNavigationGroup(): ?string { return __('专业销售'); }
    public static function getNavigationBadge(): ?string
    {
        return (string) SalesQuote::where('status', 'pending_approval')->count() ?: null;
    }

    public static function table(Table $table): Table
    {
        $symbol = SiteSetting::get('currency_symbol', '¥');
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->label(__('admin.common.id'))->sortable(),
                Tables\Columns\TextColumn::make('product.name')->label(__('产品'))->searchable(),
                Tables\Columns\TextColumn::make('salesProfile.real_name')->label(__('销售人员')),
                Tables\Columns\TextColumn::make('version')->label(__('版本')),
                Tables\Columns\TextColumn::make('amount')->label(__('报价金额'))->prefix($symbol)->numeric(decimalPlaces: 2),
                Tables\Columns\TextColumn::make('total')->label(__('客户总额'))->prefix($symbol)
                    ->state(fn (SalesQuote $record) => number_format($record->total(), 2)),
                Tables\Columns\TextColumn::make('license_months')->label(__('授权月数')),
                Tables\Columns\TextColumn::make('status')->label(__('admin.common.status'))->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'won' => 'success',
                        'approved', 'accepted' => 'info',
                        'pending_approval' => 'warning',
                        'rejected', 'expired', 'revoked' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('valid_until')->label(__('报价有效期'))->dateTime()->placeholder('-'),
                Tables\Columns\TextColumn::make('created_at')->label(__('admin.common.created_at'))->dateTime()->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')->label(__('admin.common.status'))
                    ->options([
                        'pending_approval' => __('待审批'), 'approved' => __('已批准'), 'sent' => __('已发送'),
                        'accepted' => __('客户已确认'), 'won' => __('已成交'), 'rejected' => __('已驳回'),
                        'expired' => __('已过期'),
                    ]),
            ])
            ->actions([
                Action::make('approve')->label(__('批准'))
                    ->visible(fn (SalesQuote $record) => $record->status === 'pending_approval')
                    ->color('success')
                    ->form([Forms\Components\Textarea::make('note')->label(__('审批意见'))->rows(2)])
                    ->action(fn (SalesQuote $record, array $data) => app(ProfessionalSalesService::class)
                        ->reviewQuote(auth()->user(), $record, true, $data['note'] ?? null)),
                Action::make('reject')->label(__('驳回'))
                    ->visible(fn (SalesQuote $record) => $record->status === 'pending_approval')
                    ->color('danger')
                    ->form([Forms\Components\Textarea::make('note')->label(__('驳回原因'))->required()->rows(2)])
                    ->action(fn (SalesQuote $record, array $data) => app(ProfessionalSalesService::class)
                        ->reviewQuote(auth()->user(), $record, false, $data['note'])),
                Action::make('versions')->label(__('版本历史'))
                    ->modalHeading(__('报价版本历史（追加式记录）'))
                    ->modalContent(fn (SalesQuote $record) => view('filament.sales-quote-versions', ['record' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('close')),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListSalesQuotes::route('/')];
    }
}