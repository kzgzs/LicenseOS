<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class MyLicenseController extends Controller
{
    /**
     * Show the current user's purchased licenses.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $orders = Order::where('user_id', $user->id)
            ->where('status', 'paid')
            ->with(['product', 'licenses.activations'])
            ->latest()
            ->paginate(20);

        $currencySymbol = \App\Models\SiteSetting::get('currency_symbol', '¥');

        return view('my-licenses', compact('orders', 'currencySymbol'));
    }
}
