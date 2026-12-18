<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Filament\Resources;

use App\Filament\Resources\AffiliateWithdrawalResource\Pages;
use App\Models\AffiliateWithdrawal;
use App\Models\SiteSetting;
use App\Services\AffiliateWithdrawalService;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\Action;

class AffiliateWithdrawalResource extends Resource
{
    protected static ?string $model = AffiliateWithdrawal::class;
    protected static ?string $navigationIcon = 'heroicon-o-banknotes';
    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string { return __('推广提现'); }
    public static function getPluralModelLabel(): string { return __('推广提现'); }
    public static function getNavigationGroup(): ?string { return __('推广联盟'); }
    public static function getNavigationBadge(): ?string
    {
        return (string) AffiliateWithdrawal::open()->count() ?: null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->label(__('admin.common.id'))->sortable(),
                Tables\Columns\TextColumn::make('user.name')->label(__('推广者'))->searchable(),
                Tables\Columns\TextColumn::make('user.email')->label(__('邮箱'))->toggleable(),
                Tables\Columns\TextColumn::make('amount')->label(__('admin.common.amount'))
                    ->prefix(SiteSetting::get('currency_symbol', '¥'))->numeric(decimalPlaces: 2),
                Tables\Columns\TextColumn::make('account_type')->label(__('收款方式'))->badge(),
                Tables\Columns\TextColumn::make('account_info.name')->label(__('收款人')),
                Tables\Columns\TextColumn::make('account_info.account')->label(__('收款账号')),
                Tables\Columns\TextColumn::make('status')->label(__('admin.common.status'))->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'pending' => 'warning',
                        'approved' => 'info',
                        'rejected', 'failed' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('payment_reference')->label(__('付款流水号'))->placeholder('-')->toggleable(),
                Tables\Columns\TextColumn::make('created_at')->label(__('admin.common.created_at'))->dateTime()->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')->label(__('admin.common.status'))
                    ->options([
                        'pending' => __('待审核'), 'approved' => __('待付款'), 'paid' => __('已付款'),
                        'rejected' => __('已拒绝'), 'failed' => __('付款失败'), 'cancelled' => __('已撤销'),
                    ]),
            ])
            ->actions([
                Action::make('approve')->label(__('审核通过'))
                    ->visible(fn (AffiliateWithdrawal $record) => $record->status === 'pending')
                    ->color('info')->requiresConfirmation()
                    ->action(fn (AffiliateWithdrawal $record) => app(AffiliateWithdrawalService::class)
                        ->approve(auth()->user(), $record)),
                Action::make('mark_paid')->label(__('登记付款'))
                    ->visible(fn (AffiliateWithdrawal $record) => $record->status === 'approved')
                    ->color('success')
                    ->form([
                        Forms\Components\TextInput::make('payment_reference')->label(__('真实付款流水号'))->required()->maxLength(191),
                        Forms\Components\FileUpload::make('payment_voucher')->label(__('付款凭证'))->directory('withdrawal-vouchers')->visibility('private'),
                        Forms\Components\Textarea::make('admin_note')->label(__('备注'))->rows(2),
                    ])
                    ->action(function (AffiliateWithdrawal $record, array $data) {
                        app(AffiliateWithdrawalService::class)->markPaid(
                            auth()->user(), $record, $data['payment_reference'], $data['payment_voucher'] ?? null
                        );
                        if (!empty($data['admin_note'])) {
                            $record->update(['admin_note' => $data['admin_note']]);
                        }
                    }),
                Action::make('reject')->label(__('拒绝'))
                    ->visible(fn (AffiliateWithdrawal $record) => in_array($record->status, ['pending', 'approved'], true))
                    ->color('danger')
                    ->form([Forms\Components\Textarea::make('reason')->label(__('拒绝原因'))->required()->rows(2)])
                    ->action(fn (AffiliateWithdrawal $record, array $data) => app(AffiliateWithdrawalService::class)
                        ->reject(auth()->user(), $record, $data['reason'])),
                Action::make('mark_failed')->label(__('付款失败'))
                    ->visible(fn (AffiliateWithdrawal $record) => $record->status === 'approved')
                    ->color('danger')
                    ->form([Forms\Components\Textarea::make('reason')->label(__('失败原因'))->required()->rows(2)])
                    ->action(fn (AffiliateWithdrawal $record, array $data) => app(AffiliateWithdrawalService::class)
                        ->markFailed(auth()->user(), $record, $data['reason'])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListAffiliateWithdrawals::route('/')];
    }
}