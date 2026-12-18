<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Http\Controllers\Api\V3;

use App\Http\Controllers\Controller;
use App\Models\Category;

class CategoryController extends Controller
{
    /**
     * List all top-level categories with children and product counts.
     * GET /api/v3/categories
     */
    public function index()
    {
        $categories = Category::topLevel()
            ->ordered()
            ->with(['children' => function ($q) {
                $q->ordered()->withCount('products');
            }])
            ->withCount('products')
            ->get();

        return response()->json(['data' => $categories]);
    }
}
