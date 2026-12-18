<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Filament\Resources;

use App\Filament\Resources\SalesProfileResource\Pages;
use App\Models\SalesProfile;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\Action;

class SalesProfileResource extends Resource
{
    protected static ?string $model = SalesProfile::class;
    protected static ?string $navigationIcon = 'heroicon-o-user-circle';
    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string { return __('专业销售资格'); }
    public static function getPluralModelLabel(): string { return __('专业销售资格'); }
    public static function getNavigationGroup(): ?string { return __('专业销售'); }
    public static function getNavigationBadge(): ?string
    {
        return (string) SalesProfile::where('status', 'pending')->count() ?: null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->label(__('admin.common.id'))->sortable(),
                Tables\Columns\TextColumn::make('real_name')->label(__('姓名'))->searchable(),
                Tables\Columns\TextColumn::make('user.email')->label(__('账号'))->searchable(),
                Tables\Columns\TextColumn::make('phone')->label(__('联系电话')),
                Tables\Columns\TextColumn::make('wechat')->label(__('微信号'))->placeholder('-')->toggleable(),
                Tables\Columns\TextColumn::make('region')->label(__('所在地区'))->placeholder('-')->toggleable(),
                Tables\Columns\TextColumn::make('company')->label(__('公司'))->placeholder('-'),
                Tables\Columns\TextColumn::make('status')->label(__('admin.common.status'))->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'trial' => 'info',
                        'pending' => 'warning',
                        'suspended' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('level')->label(__('等级'))->badge(),
                Tables\Columns\IconColumn::make('compliance_commitment')->label(__('合规承诺'))->boolean(),
                Tables\Columns\TextColumn::make('created_at')->label(__('admin.common.created_at'))->dateTime()->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')->label(__('admin.common.status'))
                    ->options([
                        'pending' => __('待审核'), 'trial' => __('试合作'), 'active' => __('正式'),
                        'suspended' => __('已暂停'), 'revoked' => __('已取消'),
                    ]),
            ])
            ->actions([
                Action::make('review')->label(__('审核'))
                    ->visible(fn (SalesProfile $record) => in_array($record->status, ['pending', 'trial', 'active', 'suspended'], true))
                    ->form([
                        Forms\Components\Select::make('status')->label(__('审核结果'))->required()
                            ->options([
                                'trial' => __('给予试合作资格'),
                                'active' => __('正式资格'),
                                'suspended' => __('暂停资格'),
                                'revoked' => __('取消资格'),
                            ]),
                        Forms\Components\Select::make('level')->label(__('销售等级'))
                            ->options(['junior' => __('初级'), 'senior' => __('资深'), 'expert' => __('专家')]),
                        Forms\Components\Textarea::make('review_note')->label(__('审核意见'))->rows(2),
                    ])
                    ->action(function (SalesProfile $record, array $data) {
                        $record->update([
                            'status' => $data['status'],
                            'level' => $data['level'] ?? $record->level,
                            'reviewed_by' => auth()->id(),
                            'reviewed_at' => now(),
                            'review_note' => $data['review_note'] ?? null,
                        ]);
                        \App\Models\SalesActivityLog::record('profile_reviewed', [
                            'status' => $data['status'], 'note' => $data['review_note'] ?? null,
                        ], null, $record->id);
                    }),
                Action::make('view_experience')->label(__('经历详情'))
                    ->modalHeading(__('销售经历与资源'))
                    ->modalContent(fn (SalesProfile $record) => view('filament.sales-profile-detail', ['record' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('close')),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListSalesProfiles::route('/')];
    }
}