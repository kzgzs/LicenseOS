<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Filament\Resources;

use App\Filament\Resources\SalesViolationResource\Pages;
use App\Models\SalesActivityLog;
use App\Models\SalesViolation;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\Action;

class SalesViolationResource extends Resource
{
    protected static ?string $model = SalesViolation::class;
    protected static ?string $navigationIcon = 'heroicon-o-shield-exclamation';
    protected static ?int $navigationSort = 7;

    public static function getModelLabel(): string { return __('销售纪律'); }
    public static function getPluralModelLabel(): string { return __('销售纪律'); }
    public static function getNavigationGroup(): ?string { return __('专业销售'); }

    public static function form(Forms\Form $form): Forms\Form
    {
        return $form->schema([
            Forms\Components\Select::make('sales_profile_id')->label(__('销售人员'))
                ->relationship('salesProfile', 'real_name')->searchable()->required(),
            Forms\Components\Select::make('type')->label(__('违规类型'))->required()
                ->options([
                    '抢夺客户' => __('抢夺客户'),
                    '私下联系他人客户' => __('私下联系他人客户'),
                    '绕过接待锁定' => __('绕过接待锁定'),
                    '虚假消息抢锁' => __('虚假消息抢锁'),
                    '泄露商务资料' => __('泄露商务资料'),
                    '诱导绕开平台付款' => __('诱导绕开平台付款'),
                    '其他' => __('其他'),
                ]),
            Forms\Components\Textarea::make('evidence')->label(__('证据材料'))->required()->rows(4)
                ->helperText(__('处罚必须有证据，不能仅凭举报认定')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->label(__('admin.common.id'))->sortable(),
                Tables\Columns\TextColumn::make('salesProfile.real_name')->label(__('销售人员'))->searchable(),
                Tables\Columns\TextColumn::make('type')->label(__('违规类型')),
                Tables\Columns\TextColumn::make('status')->label(__('admin.common.status'))->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'confirmed' => 'danger', 'reported' => 'warning', default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('penalty')->label(__('处罚'))->placeholder('-'),
                Tables\Columns\TextColumn::make('appeal_status')->label(__('申诉状态'))->placeholder('-'),
                Tables\Columns\TextColumn::make('created_at')->label(__('admin.common.created_at'))->dateTime()->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->actions([
                Action::make('confirm')->label(__('认定并处罚'))
                    ->visible(fn (SalesViolation $record) => $record->status === 'reported')
                    ->color('danger')
                    ->form([
                        Forms\Components\Select::make('penalty')->label(__('处罚措施'))->required()
                            ->options([
                                'warn' => __('提醒/警告'),
                                'suspend_inquiries' => __('暂停接收新询价'),
                                'suspend' => __('暂停专业销售资格'),
                                'revoke' => __('取消专业销售资格'),
                            ]),
                        Forms\Components\Textarea::make('note')->label(__('处理说明'))->rows(2),
                    ])
                    ->action(function (SalesViolation $record, array $data) {
                        $record->update([
                            'status' => 'confirmed',
                            'penalty' => $data['penalty'],
                            'handled_by' => auth()->id(),
                            'handled_at' => now(),
                        ]);
                        $profile = $record->salesProfile;
                        if ($profile) {
                            match ($data['penalty']) {
                                'suspend_inquiries', 'suspend' => $profile->update(['status' => 'suspended']),
                                'revoke' => $profile->update(['status' => 'revoked']),
                                default => null,
                            };
                        }
                        SalesActivityLog::record('violation_confirmed', [
                            'violation_id' => $record->id, 'penalty' => $data['penalty'], 'note' => $data['note'] ?? null,
                        ], null, $record->sales_profile_id);
                    }),
                Action::make('dismiss')->label(__('不成立'))
                    ->visible(fn (SalesViolation $record) => $record->status === 'reported')
                    ->color('gray')->requiresConfirmation()
                    ->action(fn (SalesViolation $record) => $record->update([
                        'status' => 'dismissed', 'handled_by' => auth()->id(), 'handled_at' => now(),
                    ])),
                Action::make('review_appeal')->label(__('申诉处理'))
                    ->visible(fn (SalesViolation $record) => $record->appeal_status === 'pending')
                    ->color('info')
                    ->modalDescription(fn (SalesViolation $record) => $record->appeal_text)
                    ->form([
                        Forms\Components\Select::make('appeal_status')->label(__('申诉结果'))
                            ->options(['accepted' => __('申诉成立，撤销处罚'), 'rejected' => __('申诉不成立')])->required(),
                    ])
                    ->action(function (SalesViolation $record, array $data) {
                        $record->update(['appeal_status' => $data['appeal_status']]);
                        if ($data['appeal_status'] === 'accepted') {
                            $record->update(['status' => 'dismissed', 'penalty' => null]);
                            $profile = $record->salesProfile;
                            if ($profile && in_array($profile->status, ['suspended', 'revoked'], true)) {
                                $profile->update(['status' => 'active']);
                            }
                        }
                        SalesActivityLog::record('appeal_reviewed', [
                            'violation_id' => $record->id, 'result' => $data['appeal_status'],
                        ], null, $record->sales_profile_id);
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSalesViolations::route('/'),
            'create' => Pages\CreateSalesViolation::route('/create'),
        ];
    }
}