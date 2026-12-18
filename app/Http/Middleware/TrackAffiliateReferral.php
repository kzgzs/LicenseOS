<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Http\Middleware;

use App\Models\AffiliateReferralVisit;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\AffiliateRelationshipService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackAffiliateReferral
{
    /**
     * 追踪 ?ref=推广码：
     * - 有效期内最后一次有效触点归因（覆盖 Cookie）；
     * - 记录脱敏访问统计；
     * - 登录用户无上级时建立唯一两级关系（专业销售隔离）。
     */
    public function handle(Request $request, Closure $next): Response
    {
        $ref = $request->query('ref');

        if ($ref) {
            $affiliateUser = User::where('affiliate_code', $ref)->first();

            if ($affiliateUser && $affiliateUser->isAffiliateActive()) {
                $cookieDays = (int) SiteSetting::get('affiliate_cookie_days', '30');
                cookie()->queue('affiliate_ref', $affiliateUser->id, $cookieDays * 24 * 60);

                AffiliateReferralVisit::create([
                    'affiliate_user_id' => $affiliateUser->id,
                    'visitor_user_id' => $request->user()?->id,
                    'session_id' => $request->session()->getId(),
                    'ip' => $request->ip(),
                    'path' => mb_substr($request->path(), 0, 500),
                    'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
                    'created_at' => now(),
                ]);

                $visitor = $request->user();
                if ($visitor && $visitor->affiliate_parent_id === null && $visitor->id !== $affiliateUser->id) {
                    app(AffiliateRelationshipService::class)->bindParent($visitor, $affiliateUser);
                }
            }
        }

        return $next($request);
    }
}