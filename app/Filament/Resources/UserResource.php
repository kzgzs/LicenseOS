<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class UserResource extends Resource
{

    public static function getModelLabel(): string
    {
        return __('用户');
    }

    public static function getPluralModelLabel(): string
    {
        return __('用户');
    }

    protected static ?string $model = User::class;
    protected static ?string $navigationIcon = 'heroicon-o-users';
    protected static ?int $navigationSort = 1;
    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav_group.users');
    }



    public static function form(Form $form): Form
    {
        return $form->schema([
            // 1. Account Type
            Forms\Components\Select::make('role')
                ->label(__('admin.user.account_type'))
                ->options([
                    'customer' => __('admin.user.opt.customer'),
                    'developer' => __('admin.user.opt.developer'),
                ])
                ->default('customer')
                ->required()
                ->live()
                ->visible(fn (?User $record): bool => $record === null || ($record->id !== 1 && $record->role !== 'super_admin'))
                ->helperText(__('admin.user.helper.account_type')),

            // 2. Studio / Company Name (Developer only)
            Forms\Components\TextInput::make('tenant_name')
                ->label(__('admin.user.studio_name'))
                ->visible(fn (Forms\Get $get): bool => $get('role') === 'developer')
                ->helperText(__('admin.user.helper.studio')),

            // 3. Name
            Forms\Components\TextInput::make('name')
                ->label(__('admin.user.name'))
                ->required()
                ->maxLength(255)
                ->autocomplete('off'),

            // 4. Email
            Forms\Components\TextInput::make('email')
                ->label(__('admin.user.email'))
                ->email()
                ->required()
                ->unique(ignoreRecord: true)
                ->autocomplete('off')
                ->helperText(__('admin.user.helper.email')),

            // 5. Password
            Forms\Components\TextInput::make('password')
                ->label(fn (?User $record): string => $record ? __('admin.user.reset_password') : __('admin.user.password'))
                ->password()
                ->revealable()
                ->required(fn (?User $record): bool => $record === null)
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? $state : null)
                ->afterStateHydrated(fn (Forms\Components\TextInput $component, ?User $record) => $record ? $component->state('') : null)
                ->autocomplete('new-password')
                ->minLength(6)
                ->helperText(fn (?User $record): string => $record
                    ? __('admin.user.helper.password_keep')
                    : __('admin.user.helper.password_min')),

            // 6. Commission Rate (Developer only)
            Forms\Components\TextInput::make('commission_rate')
                ->label(__('admin.user.commission_rate'))
                ->numeric()
                ->default(10)
                ->suffix('%')
                ->visible(fn (Forms\Get $get): bool => $get('role') === 'developer')
                ->helperText(__('admin.user.helper.commission')),

            // 7. Account Status (Developer only)
            Forms\Components\Select::make('status')
                ->label(__('admin.user.status'))
                ->options(['active' => __('admin.user.opt.active'), 'suspended' => __('admin.user.opt.suspended')])
                ->default('active')
                ->visible(fn (Forms\Get $get): bool => $get('role') === 'developer')
                ->helperText(__('admin.user.helper.status')),

            // 8. Payout Accounts (Developer only)
            Forms\Components\Section::make(__('admin.user.payout_accounts'))
                ->description(__('admin.user.payout_desc'))
                ->visible(fn (Forms\Get $get): bool => $get('role') === 'developer')
                ->schema([
                    Forms\Components\TextInput::make('stripe_account_id')
                        ->label(__('admin.user.stripe_account'))
                        ->placeholder('acct_...')
                        ->maxLength(255)
                        ->helperText(__('admin.user.helper.stripe')),
                    Forms\Components\TextInput::make('alipay_account')
                        ->label(__('admin.user.alipay_account'))
                        ->placeholder(__('payout.alipay_placeholder'))
                        ->maxLength(255)
                        ->helperText(__('admin.user.helper.alipay')),
                    Forms\Components\TextInput::make('wechat_account')
                        ->label(__('admin.user.wechat_pay_account'))
                        ->placeholder(__('payout.wechat_placeholder'))
                        ->maxLength(255)
                        ->helperText(__('admin.user.helper.wechat')),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->sortable()->label(__('admin.common.id'))->sortable(),
                Tables\Columns\TextColumn::make('name')->searchable()->sortable()->label(__('admin.common.name'))->searchable()->sortable(),
                Tables\Columns\TextColumn::make('email')->searchable()->sortable()->label(__('admin.common.email'))->searchable()->sortable(),
                Tables\Columns\TextColumn::make('role')
                    ->label(__('admin.user.account_type'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'super_admin' => __('admin.user.super_admin'),
                        'developer' => __('auth.developer'),
                        'customer' => __('auth.customer'),
                        default => ucfirst($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'super_admin' => 'danger',
                        'developer' => 'success',
                        'customer' => 'info',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('tenant.name')
                    ->label(__('admin.user.studio'))
                    ->getStateUsing(fn (User $record): string => $record->role === 'developer' ? ($record->tenant?->name ?? '-') : '-')
                    ->searchable(),
                Tables\Columns\TextColumn::make('tenant.commission_rate')
                    ->label(__('admin.user.commission'))
                    ->getStateUsing(fn (User $record): string => $record->role === 'developer' ? ($record->tenant?->commission_rate !== null ? number_format($record->tenant->commission_rate, 2) . '%' : '-') : '-')
                    ->default('-'),
                Tables\Columns\TextColumn::make('tenant.status')
                    ->label(__('admin.common.status'))
                    ->getStateUsing(fn (User $record): ?string => $record->role === 'developer' ? $record->tenant?->status : null)
                    ->badge(fn (User $record): bool => $record->role === 'developer')
                    ->color(fn (?string $state): string => match ($state) {
                        'active' => 'success',
                        'suspended' => 'danger',
                        default => 'gray',
                    })
                    ->default('-'),
                Tables\Columns\TextColumn::make('affiliateParent.name')
                    ->label(__('推广上级'))
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('affiliate_status')
                    ->label(__('推广资格'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => $state === 'suspended' ? __('已暂停') : __('正常'))
                    ->color(fn (?string $state): string => $state === 'suspended' ? 'danger' : 'success')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')->label(__('admin.common.created_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('role')
                    ->label(__('admin.user.account_type'))
                    ->options([
                        'super_admin' => __('admin.user.super_admin'),
                        'developer' => __('admin.user.opt.developer'),
                        'customer' => __('admin.user.opt.customer'),
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('correct_affiliate_parent')
                    ->label(__('纠正推广上级'))
                    ->icon('heroicon-o-user-group')
                    ->form([
                        Forms\Components\Select::make('affiliate_parent_id')
                            ->label(__('新上级（留空为解除）'))
                            ->options(User::whereNotNull('affiliate_code')->pluck('name', 'id'))
                            ->searchable(),
                        Forms\Components\Textarea::make('reason')
                            ->label(__('纠错原因（必填，留痕审计，不追溯历史订单佣金）'))
                            ->required()->rows(2),
                    ])
                    ->action(function (User $record, array $data) {
                        $newParent = !empty($data['affiliate_parent_id']) ? User::find($data['affiliate_parent_id']) : null;
                        app(\App\Services\AffiliateRelationshipService::class)
                            ->correctParent(auth()->user(), $record, $newParent, $data['reason']);
                    }),
                Tables\Actions\Action::make('toggle_affiliate_status')
                    ->label(fn (User $record): string => $record->affiliate_status === 'suspended' ? __('恢复推广资格') : __('暂停推广资格'))
                    ->requiresConfirmation()
                    ->action(fn (User $record) => $record->update([
                        'affiliate_status' => $record->affiliate_status === 'suspended' ? 'active' : 'suspended',
                    ])),
                Tables\Actions\DeleteAction::make()
                    ->hidden(fn (User $record): bool => $record->id === 1 || $record->role === 'super_admin'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
