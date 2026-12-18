<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Http\Controllers\Developer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $tenant = $request->user()->tenant;

        if (!$tenant) {
            return view('developer.orders', [
                'orders' => collect(),
                'noTenant' => true,
            ]);
        }

        $orders = $tenant->orders()
            ->with('product')
            ->latest()
            ->paginate(20);

        return view('developer.orders', [
            'orders' => $orders,
            'tenant' => $tenant,
        ]);
    }
}
