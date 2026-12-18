<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Filament\Resources;

use App\Filament\Resources\SalesAuthorizationResource\Pages;
use App\Models\Product;
use App\Models\SalesAuthorization;
use App\Models\SalesProfile;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SalesAuthorizationResource extends Resource
{
    protected static ?string $model = SalesAuthorization::class;
    protected static ?string $navigationIcon = 'heroicon-o-key';
    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string { return __('产品销售授权'); }
    public static function getPluralModelLabel(): string { return __('产品销售授权'); }
    public static function getNavigationGroup(): ?string { return __('专业销售'); }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make(__('授权对象'))->schema([
                Forms\Components\Select::make('product_id')->label(__('产品'))
                    ->options(Product::proMarket()->pluck('name', 'id'))
                    ->searchable()->required(),
                Forms\Components\Select::make('sales_profile_id')->label(__('专业销售人员'))
                    ->options(SalesProfile::whereIn('status', ['trial', 'active'])->get()->mapWithKeys(fn ($p) => [$p->id => $p->real_name . '（' . $p->user?->email . '）']))
                    ->searchable()->required(),
                Forms\Components\Select::make('status')->label(__('授权状态'))
                    ->options(['active' => __('生效'), 'suspended' => __('暂停'), 'revoked' => __('已撤销')])
                    ->default('active')->required(),
                Forms\Components\DateTimePicker::make('expires_at')->label(__('授权到期时间')),
                Forms\Components\TextInput::make('region_scope')->label(__('销售区域范围'))->maxLength(191),
                Forms\Components\TextInput::make('industry_scope')->label(__('行业范围'))->maxLength(191),
            ])->columns(2),
            Forms\Components\Section::make(__('报价权限'))->schema([
                Forms\Components\Toggle::make('can_quote')->label(__('允许报价'))->default(true),
                Forms\Components\Toggle::make('can_create_link')->label(__('允许生成专属购买链接'))->default(true),
                Forms\Components\Toggle::make('requires_approval')->label(__('所有报价均需平台审批'))->default(false),
                Forms\Components\TextInput::make('price_min')->label(__('自主报价下限'))->numeric()->minValue(0),
                Forms\Components\TextInput::make('price_max')->label(__('自主报价上限'))->numeric()->minValue(0)
                    ->helperText(__('超出区间的报价必须平台审批')),
            ])->columns(2),
            Forms\Components\Section::make(__('收益与结算规则'))->schema([
                Forms\Components\Select::make('revenue_mode')->label(__('收益方式'))
                    ->options(['percent' => __('按成交金额比例'), 'fixed' => __('固定销售服务费')])
                    ->default('percent')->required()->live(),
                Forms\Components\TextInput::make('revenue_rate')->label(__('成交比例(%)'))
                    ->numeric()->minValue(0)->maxValue(100)->default(10)
                    ->visible(fn (Forms\Get $get) => $get('revenue_mode') === 'percent'),
                Forms\Components\TextInput::make('revenue_fixed')->label(__('固定服务费'))
                    ->numeric()->minValue(0)
                    ->visible(fn (Forms\Get $get) => $get('revenue_mode') === 'fixed'),
                Forms\Components\TextInput::make('observation_days')->label(__('结算观察期(天)'))
                    ->numeric()->minValue(0)->maxValue(365)->default(0)
                    ->helperText(__('客户稳定使用一段时间后再结算销售收益，0表示无观察期')),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->label(__('admin.common.id'))->sortable(),
                Tables\Columns\TextColumn::make('product.name')->label(__('产品'))->searchable(),
                Tables\Columns\TextColumn::make('salesProfile.real_name')->label(__('销售人员'))->searchable(),
                Tables\Columns\TextColumn::make('status')->label(__('admin.common.status'))->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success', 'suspended' => 'warning', default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('price_min')->label(__('报价下限'))->placeholder('-'),
                Tables\Columns\TextColumn::make('price_max')->label(__('报价上限'))->placeholder('-'),
                Tables\Columns\IconColumn::make('requires_approval')->label(__('全部需审批'))->boolean(),
                Tables\Columns\TextColumn::make('revenue_mode')->label(__('收益方式'))->badge(),
                Tables\Columns\TextColumn::make('revenue_rate')->label(__('比例%'))->suffix('%'),
                Tables\Columns\TextColumn::make('observation_days')->label(__('观察期(天)')),
                Tables\Columns\TextColumn::make('expires_at')->label(__('到期时间'))->dateTime()->placeholder('-'),
            ])
            ->defaultSort('id', 'desc')
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSalesAuthorizations::route('/'),
            'create' => Pages\CreateSalesAuthorization::route('/create'),
            'edit' => Pages\EditSalesAuthorization::route('/{record}/edit'),
        ];
    }
}