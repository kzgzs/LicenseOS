<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Sales\InquiryBotService;
use Illuminate\Http\Request;

/**
 * 高价值产品专用市场：公开展示、不公开标价、询价入口。
 */
class ProMarketController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::published()->proMarket()
            ->with(['tenant', 'category'])
            ->when($request->query('q'), function ($q, $keyword) {
                $q->where(function ($sub) use ($keyword) {
                    $sub->where('name', 'like', "%{$keyword}%")
                        ->orWhere('short_description', 'like', "%{$keyword}%");
                });
            })
            ->latest()
            ->paginate(12);

        return view('pro-market.index', compact('products'));
    }

    public function show(string $slug)
    {
        $product = Product::published()->proMarket()->where('slug', $slug)
            ->with(['tenant', 'category', 'versions'])
            ->firstOrFail();

        // 已有进行中询价则直接进入会话
        $existingInquiry = null;
        if (auth()->check()) {
            $existingInquiry = \App\Models\SalesInquiry::where('product_id', $product->id)
                ->where('customer_user_id', auth()->id())
                ->whereNotIn('status', ['won', 'lost', 'abandoned', 'expired'])
                ->latest()->first();
        }

        return view('pro-market.show', compact('product', 'existingInquiry'));
    }

    /**
     * 发起询价（登录客户），机器人开始收集需求。
     */
    public function startInquiry(Request $request, string $slug)
    {
        $product = Product::published()->proMarket()->where('slug', $slug)->firstOrFail();
        $user = $request->user();

        $existing = \App\Models\SalesInquiry::where('product_id', $product->id)
            ->where('customer_user_id', $user->id)
            ->whereNotIn('status', ['won', 'lost', 'abandoned', 'expired'])
            ->latest()->first();
        if ($existing) {
            return redirect()->route('inquiries.chat', $existing->id);
        }

        $inquiry = app(InquiryBotService::class)->start($product, $user);

        return redirect()->route('inquiries.chat', $inquiry->id);
    }
}