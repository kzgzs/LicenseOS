<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Http\Middleware;

use App\Models\SiteSetting;
use Closure;
use Illuminate\Http\Request;

class SetLocaleFromSettings
{
    public function handle(Request $request, Closure $next)
    {
        $locale = 'zh_CN'; // default

        try {
            $settingValue = SiteSetting::get('default_locale', null);
            if ($settingValue && in_array($settingValue, ['zh_CN', 'en'])) {
                $locale = $settingValue;
            }
        } catch (\Throwable $e) {
            // DB not ready, use config fallback
            $locale = config('app.locale', 'zh_CN');
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
