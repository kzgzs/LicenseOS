<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Providers;

use App\Http\Middleware\Authenticate as AppAuthenticate;
use App\Http\Middleware\SetLocaleFromSettings;
use App\Models\SiteSetting;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

use Filament\View\PanelsRenderHook;

class FilamentServiceProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->favicon(function () {
                return SiteSetting::get('site_favicon') ?: asset('favicon.ico');
            })
            ->login(false)
            ->brandName(function () {
                try {
                    $name = __(SiteSetting::get('site_name', config('app.name', 'Platform')));
                } catch (\Throwable $e) {
                    $name = config('app.name', 'Platform');
                }
                // 版本号以小号徽标渲染，脚本会将其移出品牌链接（不带链接）
                return new \Illuminate\Support\HtmlString(
                    e($name) . ' <span class="fi-brand-version">' . e(config('app.version', 'V7')) . '</span>'
                );
            })
            ->colors([
                'primary' => Color::Blue,
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => '<style>
                    .fi-section .animate-spin,
                    .fi-ta .animate-spin,
                    .fi-btn .animate-spin,
                    .fi-input-wrp .animate-spin,
                    .fi-modal .animate-spin,
                    .fi-wi .animate-spin { display: none !important; }
                    .fi-loading .animate-spin,
                    .fi-btn.fi-loading .animate-spin,
                    .fi-input-wrp.fi-loading .animate-spin,
                    .fi-ta-action.fi-loading .animate-spin { display: inline-block !important; }
                    /* 侧栏收窄，给内容区留更多空间 */
                    :root { --sidebar-width: 13rem; }
                    .fi-sidebar-nav { padding: .75rem .5rem; }
                    .fi-sidebar-item-button { padding: .5rem .625rem; font-size: .8125rem; }
                    .fi-sidebar-group-label { font-size: .6875rem; }
                    /* 统一由风格按钮管理明暗，隐藏面板自带的三态切换 */
                    .fi-theme-switcher { display: none !important; }
                </style>' . view('partials.ui-styles')->render(),
            )
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn (): string => '<div data-ui-style-slot="compact"></div>',
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                SetLocaleFromSettings::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                AppAuthenticate::class,
                \App\Http\Middleware\FilamentAdminAccess::class,
            ]);
    }
}
