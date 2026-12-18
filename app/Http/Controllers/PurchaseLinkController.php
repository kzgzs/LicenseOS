<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Http\Controllers;

use App\Models\SalesPurchaseLink;
use App\Services\PaymentService;
use Illuminate\Http\Request;

/**
 * 专属购买链接：绑定特定报价与交易条件的订单入口。
 * 成交/撤销/过期后自动关闭，仅保留交易完成提示，不泄露历史成交细节给他人。
 */
class PurchaseLinkController extends Controller
{
    public function __construct(
        protected PaymentService $payment,
    ) {}

    public function show(Request $request, string $token)
    {
        $link = SalesPurchaseLink::where('token', $token)->with(['quote.product', 'quote.inquiry'])->firstOrFail();
        $link->increment('access_count');

        if (!$link->isUsable()) {
            $reason = match ($link->status) {
                'used' => __('sales.link_closed_used'),
                'revoked' => __('sales.link_closed_revoked'),
                default => __('sales.link_closed_expired'),
            };
            return view('buy.closed', compact('link', 'reason'));
        }

        $quote = $link->quote;
        $currencySymbol = \App\Models\SiteSetting::get('currency_symbol', '¥');
        $availableMethods = $this->payment->availableMethods();

        // 指定客户身份验证：链接已绑定客户时仅限该客户购买
        $boundMismatch = $link->customer_user_id && $request->user() && $link->customer_user_id !== $request->user()->id;

        return view('buy.link', compact('link', 'quote', 'currencySymbol', 'availableMethods', 'boundMismatch'));
    }

    /**
     * 发起支付（AJAX，返回网关跳转地址或微信二维码内容）。
     */
    public function pay(Request $request, string $token)
    {
        $link = SalesPurchaseLink::where('token', $token)->with('quote.product')->firstOrFail();

        if (!$link->isUsable()) {
            return response()->json(['error' => __('sales.link_closed')], 410);
        }
        if ($link->customer_user_id && $link->customer_user_id !== $request->user()->id) {
            return response()->json(['error' => __('sales.link_customer_mismatch')], 403);
        }

        $request->validate(['method' => 'sometimes|in:stripe,wechat,alipay,simulated']);
        $available = $this->payment->availableMethods();
        if (empty($available)) {
            return response()->json(['error' => __('sales.no_payment_method')], 503);
        }
        $method = $request->input('method', $available[0]);
        if (!in_array($method, $available, true)) {
            $method = $available[0];
        }

        try {
            $result = $this->payment->createOrderForPurchaseLink($link, $request->user(), $method);
            return response()->json([
                'order_id' => $result['order']->id,
                'checkout_url' => $result['checkout_url'],
                'payment_method' => $method,
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 410);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['error' => __('sales.pay_error')], 500);
        }
    }
}