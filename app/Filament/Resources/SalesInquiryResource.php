<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Filament\Resources;

use App\Filament\Resources\SalesInquiryResource\Pages;
use App\Models\SalesInquiry;
use App\Models\SalesProfile;
use App\Services\Sales\ProfessionalSalesService;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\Action;

class SalesInquiryResource extends Resource
{
    protected static ?string $model = SalesInquiry::class;
    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';
    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string { return __('客户询价'); }
    public static function getPluralModelLabel(): string { return __('客户询价'); }
    public static function getNavigationGroup(): ?string { return __('专业销售'); }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->label(__('admin.common.id'))->sortable(),
                Tables\Columns\TextColumn::make('product.name')->label(__('产品'))->searchable(),
                Tables\Columns\TextColumn::make('needs.name')->label(__('客户称呼'))->placeholder('-'),
                Tables\Columns\TextColumn::make('needs.company')->label(__('企业'))->placeholder('-')->toggleable(),
                Tables\Columns\TextColumn::make('status')->label(__('admin.common.status'))->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'won' => 'success',
                        'assigned', 'quoted' => 'info',
                        'notified' => 'warning',
                        'lost', 'expired' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('assignedSales.real_name')->label(__('接待销售'))->placeholder(__('未接待')),
                Tables\Columns\TextColumn::make('assigned_at')->label(__('锁定时间'))->dateTime()->placeholder('-')->toggleable(),
                Tables\Columns\TextColumn::make('last_activity_at')->label(__('最近活动'))->dateTime()->sortable(),
                Tables\Columns\TextColumn::make('follow_up_deadline')->label(__('跟进时限'))->dateTime()->placeholder('-')->toggleable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')->label(__('admin.common.status'))
                    ->options([
                        'collecting' => __('需求收集中'), 'notified' => __('待接待'), 'assigned' => __('洽谈中'),
                        'quoted' => __('已报价'), 'won' => __('已成交'), 'lost' => __('已流失'),
                        'abandoned' => __('已放弃'), 'expired' => __('已失效'),
                    ]),
            ])
            ->actions([
                Action::make('needs_detail')->label(__('需求详情'))
                    ->modalHeading(__('客户需求档案'))
                    ->modalContent(fn (SalesInquiry $record) => view('filament.sales-inquiry-detail', ['record' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('close')),
                Action::make('reassign')->label(__('转交/解除接待'))
                    ->visible(fn (SalesInquiry $record) => !$record->isClosed())
                    ->color('warning')
                    ->form([
                        Forms\Components\Select::make('sales_profile_id')->label(__('转交给（留空为解除接待）'))
                            ->options(SalesProfile::whereIn('status', ['trial', 'active'])->pluck('real_name', 'id'))
                            ->searchable(),
                        Forms\Components\Textarea::make('reason')->label(__('原因（必填，留痕审计）'))->required()->rows(2),
                    ])
                    ->action(function (SalesInquiry $record, array $data) {
                        $profile = !empty($data['sales_profile_id']) ? SalesProfile::find($data['sales_profile_id']) : null;
                        app(ProfessionalSalesService::class)->reassign(auth()->user(), $record, $profile, $data['reason']);
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListSalesInquiries::route('/')];
    }
}