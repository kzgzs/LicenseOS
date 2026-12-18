<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace Database\Seeders;

use App\Models\Product;
use App\Models\SalesAuthorization;
use App\Models\SalesProfile;
use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * 本地演示数据：管理员/开发商/销售/推广两级/客户 + 普通与高价值产品。
 * 幂等：按邮箱 firstOrCreate，可重复执行。
 * 用法：php artisan db:seed --class=LocalDemoSeeder
 */
class LocalDemoSeeder extends Seeder
{
    public function run(): void
    {
        // 站点基础设置
        SiteSetting::set('site_name', 'LicenseOS');
        SiteSetting::set('currency_symbol', '¥');
        SiteSetting::set('affiliate_enabled', '1');
        SiteSetting::set('affiliate_pool_rate', '10');
        SiteSetting::set('affiliate_level1_share', '70');
        SiteSetting::set('affiliate_level2_share', '30');
        SiteSetting::set('affiliate_confirm_days', '7');
        SiteSetting::set('affiliate_min_payout', '100');
        SiteSetting::set('sales_follow_up_hours', '48');
        SiteSetting::set('sales_follow_up_review_hours', '120');
        SiteSetting::clearCache();

        $mkUser = function (string $email, string $name, string $role, array $extra = []) {
            return User::firstOrCreate(
                ['email' => $email],
                array_merge([
                    'name' => $name,
                    'password' => Hash::make('demo123456'),
                    'role' => $role,
                    'affiliate_code' => strtoupper(substr(md5($email), 0, 8)),
                    'email_verified_at' => now(),
                ], $extra)
            );
        };

        // 管理员
        $mkUser('admin@licenseos.local', '平台管理员', 'super_admin');

        // 开发商
        $dev = $mkUser('dev@licenseos.local', '演示开发商', 'developer');
        $tenant = Tenant::firstOrCreate(
            ['email' => 'studio@licenseos.local'],
            ['name' => '演示工作室', 'status' => 'active', 'commission_rate' => 10, 'balance' => 0]
        );
        if (!$dev->tenant_id) {
            $dev->update(['tenant_id' => $tenant->id]);
        }

        // 普通产品
        $normal = Product::firstOrCreate(
            ['slug' => 'demo-normal-product'],
            [
                'tenant_id' => $tenant->id,
                'name' => '演示普通产品',
                'type' => 'web_app',
                'price' => 299,
                'status' => 'published',
                'version' => '1.0.0',
                'description' => '用于演示普通购买与推广佣金流程。',
                'short_description' => '普通公开销售演示产品',
                'sales_mode' => 'normal',
                'affiliate_enabled' => true,
            ]
        );

        // 高价值产品（仅询价）
        $pro = Product::firstOrCreate(
            ['slug' => 'demo-enterprise-suite'],
            [
                'tenant_id' => $tenant->id,
                'name' => '演示企业级管理系统',
                'type' => 'web_app',
                'price' => 0,
                'status' => 'published',
                'version' => '2.0.0',
                'description' => '面向中大型企业的私有化管理系统，含部署实施与年度维护，由专业销售人员一对一报价。',
                'short_description' => '高价值产品 · 专业销售询价演示',
                'sales_mode' => 'professional',
                'affiliate_enabled' => true,
            ]
        );

        // 专业销售人员（正式资格 + 产品授权）
        $salesUser = $mkUser('sales@licenseos.local', '演示专业销售', 'customer');
        $profile = SalesProfile::firstOrCreate(
            ['user_id' => $salesUser->id],
            [
                'real_name' => '演示销售',
                'phone' => '13800000000',
                'company' => '演示销售团队',
                'industry_experience' => '十年企业软件行业经验',
                'sales_experience' => '擅长私有化部署大客户销售',
                'compliance_commitment' => true,
                'status' => 'active',
                'level' => 'senior',
                'reviewed_at' => now(),
            ]
        );
        SalesAuthorization::firstOrCreate(
            ['product_id' => $pro->id, 'sales_profile_id' => $profile->id],
            [
                'status' => 'active',
                'can_quote' => true,
                'can_create_link' => true,
                'price_min' => 5000,
                'price_max' => 50000,
                'requires_approval' => false,
                'revenue_mode' => 'percent',
                'revenue_rate' => 10,
                'observation_days' => 0,
            ]
        );

        // 第二位销售（演示接待权竞争）
        $sales2 = $mkUser('sales2@licenseos.local', '演示销售二号', 'customer');
        $profile2 = SalesProfile::firstOrCreate(
            ['user_id' => $sales2->id],
            [
                'real_name' => '演示销售二号',
                'phone' => '13900000000',
                'compliance_commitment' => true,
                'status' => 'active',
                'reviewed_at' => now(),
            ]
        );
        SalesAuthorization::firstOrCreate(
            ['product_id' => $pro->id, 'sales_profile_id' => $profile2->id],
            [
                'status' => 'active', 'can_quote' => true, 'can_create_link' => true,
                'price_min' => 5000, 'price_max' => 50000,
                'revenue_mode' => 'percent', 'revenue_rate' => 10, 'observation_days' => 0,
            ]
        );

        // 两级推广：A 是 B 的上级；B 有可提现余额便于演示提现
        $a = $mkUser('a@licenseos.local', '推广者A（上级）', 'customer');
        $b = $mkUser('b@licenseos.local', '推广者B（直接）', 'customer', [
            'affiliate_parent_id' => $a->id,
            'affiliate_balance' => 200,
            'affiliate_total_earned' => 200,
        ]);
        if (!$b->affiliate_parent_id) {
            $b->update(['affiliate_parent_id' => $a->id]);
        }
        $mkUser('customer@licenseos.local', '演示客户', 'customer');

        $this->command?->info('演示数据就绪：普通产品 ' . $normal->slug . '，高价值产品 ' . $pro->slug);
    }
}