<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Http\Controllers\Api\V3;

use App\Http\Controllers\Controller;
use App\Services\CouponService;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    public function __construct(
        protected CouponService $couponService,
    ) {}

    /**
     * Validate a coupon code and get discount details.
     * POST /api/v3/coupons/validate
     */
    public function validateCoupon(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:50',
            'product_id' => 'required|exists:products,id',
            'price' => 'required|numeric|min:0',
        ]);

        $result = $this->couponService->apply(
            $request->input('code'),
            $request->input('price'),
            $request->input('product_id'),
        );

        if (!$result['success']) {
            return response()->json(['error' => $result['error']], 422);
        }

        return response()->json($result);
    }

    /**
     * Get available coupons for a product.
     * GET /api/v3/coupons/available?product_id=1
     */
    public function available(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
        ]);

        $coupons = $this->couponService->getAvailableForProduct(
            $request->input('product_id'),
        );

        return response()->json(['coupons' => $coupons]);
    }
}
