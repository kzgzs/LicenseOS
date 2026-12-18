<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Http\Controllers\Api\V4;

use App\Http\Controllers\Controller;
use App\Services\RegionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RegionController extends Controller
{
    public function __construct(protected RegionService $regionService) {}

    /**
     * GET /api/v4/regions - List active regions.
     */
    public function index(): JsonResponse
    {
        $regions = $this->regionService->getActiveRegions();
        return response()->json(['data' => $regions]);
    }

    /**
     * GET /api/v4/regions/resolve - Resolve region by country code.
     */
    public function resolve(Request $request): JsonResponse
    {
        $countryCode = $request->query('country', $request->user()?->country_code);
        $region = $this->regionService->resolveByCountry($countryCode);

        return response()->json([
            'data' => $region,
            'meta' => ['country_code' => $countryCode],
        ]);
    }

    /**
     * GET /api/v4/regions/analytics - Region analytics (admin).
     */
    public function analytics(): JsonResponse
    {
        return response()->json(['data' => $this->regionService->getAnalytics()]);
    }
}
