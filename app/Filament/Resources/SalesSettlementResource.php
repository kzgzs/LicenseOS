<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Filament\Resources;

use App\Filament\Resources\SalesSettlementResource\Pages;
use App\Models\SalesSettlement;
use App\Models\SiteSetting;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\Action;
use Illuminate\Validation\ValidationException;

class SalesSettlementResource extends Resource
{
    protected static ?string $model = SalesSettlement::class;
    protected static ?string $navigationIcon = 'heroicon-o-calculator';
    protected static ?int $navigationSort = 6;

    public static function getModelLabel(): string { return __('专业销售结算'); }
    public static function getPluralModelLabel(): string { return __('专业销售结算'); }
    public static function getNavigationGroup(): ?string { return __('专业销售'); }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->label(__('admin.common.id'))->sortable(),
                Tables\Columns\TextColumn::make('order_id')->label(__('订单')),
                Tables\Columns\TextColumn::make('order.product.name')->label(__('产品'))->searchable(),
                Tables\Columns\TextColumn::make('salesProfile.real_name')->label(__('销售人员'))->searchable(),
                Tables\Columns\TextColumn::make('amount')->label(__('结算金额'))
                    ->prefix(SiteSetting::get('currency_symbol', '¥'))->numeric(decimalPlaces: 2),
                Tables\Columns\TextColumn::make('status')->label(__('admin.common.status'))->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'ready', 'partial' => 'info',
                        'pending_observation' => 'warning',
                        'exception' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('observation_until')->label(__('观察期截止'))->dateTime()->placeholder('-'),
                Tables\Columns\TextColumn::make('payment_reference')->label(__('付款流水号'))->placeholder('-')->toggleable(),
                Tables\Columns\TextColumn::make('paid_at')->label(__('结算时间'))->dateTime()->placeholder('-'),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')->label(__('admin.common.status'))
                    ->options([
                        'pending_observation' => __('观察期'), 'ready' => __('待结算'), 'partial' => __('部分结算'),
                        'paid' => __('已结算'), 'exception' => __('结算异常'),
                    ]),
            ])
            ->actions([
                Action::make('mark_paid')->label(__('登记结算付款'))
                    ->visible(fn (SalesSettlement $record) => in_array($record->status, ['ready', 'partial'], true))
                    ->color('success')
                    ->form([
                        Forms\Components\TextInput::make('payment_reference')->label(__('真实付款流水号'))->required()->maxLength(191),
                        Forms\Components\Textarea::make('note')->label(__('备注'))->rows(2),
                    ])
                    ->action(function (SalesSettlement $record, array $data) {
                        \Illuminate\Support\Facades\DB::transaction(function () use ($record, $data) {
                            $locked = SalesSettlement::whereKey($record->id)
                                ->whereIn('status', ['ready', 'partial'])->lockForUpdate()->first();
                            if (!$locked) {
                                throw ValidationException::withMessages(['status' => __('状态已变化，请刷新')]);
                            }
                            $locked->update([
                                'status' => 'paid',
                                'paid_at' => now(),
                                'payment_reference' => $data['payment_reference'],
                                'note' => $data['note'] ?? $locked->note,
                            ]);
                            \App\Models\SalesActivityLog::record('settlement_paid', [
                                'settlement_id' => $locked->id, 'reference' => $data['payment_reference'],
                            ], null, $locked->sales_profile_id);
                        });
                    }),
                Action::make('snapshot')->label(__('交易快照'))
                    ->modalHeading(__('成交交易快照（不可修改）'))
                    ->modalContent(function (SalesSettlement $record) {
                        $snapshot = \App\Models\SalesTransactionSnapshot::where('order_id', $record->order_id)->first();
                        return view('filament.sales-snapshot', ['snapshot' => $snapshot]);
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('close')),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListSalesSettlements::route('/')];
    }
}