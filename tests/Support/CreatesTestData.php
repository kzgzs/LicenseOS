<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace Tests\Support;

use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Str;

trait CreatesTestData
{
    protected function makeTenant(array $attrs = []): Tenant
    {
        return Tenant::create(array_merge([
            'name' => '测试开发商 ' . Str::random(4),
            'email' => 'tenant-' . Str::random(6) . '@test.local',
            'status' => 'active',
            'commission_rate' => 10,
            'balance' => 0,
        ], $attrs));
    }

    protected function makeUser(array $attrs = []): User
    {
        return User::create(array_merge([
            'name' => '用户' . Str::random(4),
            'email' => 'user-' . Str::random(8) . '@test.local',
            'password' => bcrypt('secret123'),
            'role' => 'customer',
            'affiliate_code' => strtoupper(Str::random(8)),
        ], $attrs));
    }

    protected function makeProduct(Tenant $tenant, array $attrs = []): Product
    {
        return Product::create(array_merge([
            'tenant_id' => $tenant->id,
            'name' => '测试产品 ' . Str::random(4),
            'slug' => 'product-' . Str::random(8),
            'type' => 'web_app',
            'price' => 1000,
            'status' => 'published',
            'version' => '1.0.0',
            'description' => '测试描述',
            'sales_mode' => 'normal',
            'affiliate_enabled' => true,
        ], $attrs));
    }

    protected function makeOrder(Product $product, User $buyer, array $attrs = []): Order
    {
        return Order::create(array_merge([
            'tenant_id' => $product->tenant_id,
            'product_id' => $product->id,
            'user_id' => $buyer->id,
            'amount' => $product->price,
            'status' => 'paid',
            'payment_method' => 'stripe',
            'sales_channel' => 'normal',
        ], $attrs));
    }
}