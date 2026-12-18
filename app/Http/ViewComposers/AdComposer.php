<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Http\ViewComposers;

use App\Services\AdService;
use Illuminate\View\View;

class AdComposer
{
    public function __construct(
        protected AdService $adService
    ) {}

    /**
     * Inject active banner and featured ads into storefront views.
     */
    public function compose(View $view): void
    {
        try {
            $bannerAds = $this->adService->getBannerAds(3);
            $featuredAds = $this->adService->getFeaturedAds(4);

            $view->with('bannerAds', $bannerAds);
            $view->with('featuredAds', $featuredAds);
        } catch (\Throwable $e) {
            // Ads are non-critical; fail silently
            $view->with('bannerAds', collect());
            $view->with('featuredAds', collect());
        }
    }
}
