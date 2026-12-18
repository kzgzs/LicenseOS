<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Http\Controllers;

use App\Models\CmsPage;

class CmsPageController extends Controller
{
    public function show(string $slug)
    {
        $locale = app()->getLocale();
        $shortLang = explode('_', $locale)[0]; // zh_CN -> zh

        // Try locale-specific slug (e.g., terms-zh, terms-en), then fall back to base slug
        $page = CmsPage::where('slug', $slug . '-' . $shortLang)
            ->where('status', 'published')
            ->first()
            ?? CmsPage::where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        return view('cms-page', compact('page'));
    }
}
