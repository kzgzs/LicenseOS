<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class SetLanguage
{
    public function handle(Request $request, Closure $next)
    {
        $defaultLocale = \App\Models\SiteSetting::get('default_locale', 'zh_CN');
        $lang = $request->query('lang') ?? $request->session()->get('lang', $defaultLocale);

        if (!in_array($lang, ['en', 'zh_CN'])) {
            $lang = $defaultLocale;
        }

        App::setLocale($lang);

        if ($request->query('lang')) {
            $request->session()->put('lang', $lang);
        }

        return $next($request);
    }
}
