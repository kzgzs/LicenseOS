<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace Tests\Feature;

use App\Models\SalesProfile;
use App\Models\SiteSetting;
use App\Services\Sales\InquiryBotService;
use App\Services\Sales\ProfessionalSalesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesTestData;
use Tests\TestCase;

/**
 * 页面冒烟测试：前台新页面 + 后台新资源页可正常渲染。
 */
class PageSmokeTest extends TestCase
{
    use RefreshDatabase, CreatesTestData;

    public function test_public_pages_render(): void
    {
        $tenant = $this->makeTenant();
        $this->makeProduct($tenant, ['sales_mode' => 'professional']);
        $this->makeProduct($tenant, ['sales_mode' => 'normal']);

        $this->get('/')->assertSuccessful();
        $this->get('/marketplace')->assertSuccessful();
        $this->get('/pro-market')->assertSuccessful();
    }

    public function test_inquiry_only_product_redirects_from_normal_page(): void
    {
        $tenant = $this->makeTenant();
        $product = $this->makeProduct($tenant, ['sales_mode' => 'professional']);

        $this->get('/products/' . $product->slug)
            ->assertRedirect(route('pro-market.show', $product->slug));
        $this->get('/pro-market/' . $product->slug)->assertSuccessful();
    }

    public function test_affiliate_center_renders(): void
    {
        $user = $this->makeUser(['affiliate_balance' => 120, 'affiliate_pending' => 30]);
        $this->actingAs($user)->get('/affiliate')->assertSuccessful();
    }

    public function test_sales_apply_and_workbench_render(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user)->get('/sales/apply')->assertSuccessful();

        // 无资格访问工作台被拒绝
        $this->actingAs($user)->get('/sales')->assertForbidden();

        SalesProfile::create([
            'user_id' => $user->id, 'real_name' => '测试销售', 'phone' => '13800000000',
            'compliance_commitment' => true, 'status' => 'active',
        ]);
        $this->actingAs($user->fresh())->get('/sales')->assertSuccessful();
        $this->actingAs($user->fresh())->get('/sales/settlements')->assertSuccessful();
    }

    public function test_customer_inquiry_chat_and_sales_views_render(): void
    {
        SiteSetting::set('sales_follow_up_hours', '48');
        SiteSetting::clearCache();

        $tenant = $this->makeTenant();
        $product = $this->makeProduct($tenant, ['sales_mode' => 'professional']);
        $customer = $this->makeUser();
        $salesUser = $this->makeUser();
        $profile = SalesProfile::create([
            'user_id' => $salesUser->id, 'real_name' => '测试销售', 'phone' => '13800000000',
            'compliance_commitment' => true, 'status' => 'active',
        ]);
        \App\Models\SalesAuthorization::create([
            'product_id' => $product->id, 'sales_profile_id' => $profile->id,
            'status' => 'active', 'can_quote' => true, 'can_create_link' => true,
            'price_min' => 1000, 'price_max' => 5000,
            'revenue_mode' => 'percent', 'revenue_rate' => 10, 'observation_days' => 0,
        ]);

        // 客户发起询价
        $this->actingAs($customer)->post('/pro-market/' . $product->slug . '/inquiry')
            ->assertRedirect();
        $inquiry = \App\Models\SalesInquiry::where('customer_user_id', $customer->id)->firstOrFail();

        $this->actingAs($customer)->get('/inquiries/' . $inquiry->id)->assertSuccessful();
        // 他人不可查看客户会话（切换身份需重置会话指纹）
        $this->flushSession();
        $this->actingAs($salesUser)->get('/inquiries/' . $inquiry->id)->assertForbidden();

        // 销售查看脱敏摘要页
        $this->actingAs($salesUser)->get('/sales/inquiries/' . $inquiry->id)->assertSuccessful();

        // 锁定后客户与销售均可渲染完整会话
        app(ProfessionalSalesService::class)->sendSalesMessage($profile, $inquiry->fresh(), '您好，我是专业销售');
        $this->actingAs($salesUser)->get('/sales/inquiries/' . $inquiry->id)->assertSuccessful();
        $this->flushSession();
        $this->actingAs($customer)->get('/inquiries/' . $inquiry->id)->assertSuccessful();

        // 报价与链接页面
        $quote = app(ProfessionalSalesService::class)->createQuote($profile, $inquiry->fresh(), [
            'amount' => 3000, 'license_months' => 12, 'update_months' => 12,
        ]);
        $link = app(ProfessionalSalesService::class)->createPurchaseLink($profile, $quote->fresh());
        $this->get('/buy/' . $link->token)->assertSuccessful();

        // 撤销后显示关闭页
        app(ProfessionalSalesService::class)->revokeLink($salesUser, $link->fresh(), '测试撤销');
        $this->get('/buy/' . $link->token)->assertSuccessful();
    }

    public function test_ui_enhancements_render(): void
    {
        // 前台：版本号徽标 + 风格切换按钮
        $home = $this->get('/');
        $home->assertSuccessful();
        $home->assertSee('data-ui-style-slot', false);
        $home->assertSee(config('app.version'), false);

        // 登录页：风格引擎 + 加大验证码
        $login = $this->get('/login');
        $login->assertSuccessful();
        $login->assertSee('UiStyles', false);
        $login->assertSee('h-10 flex-shrink-0 rounded cursor-pointer border', false);

        // 后台：侧栏收窄 + 风格按钮 + 品牌版本号
        $admin = $this->makeUser(['role' => 'super_admin']);
        $this->flushSession();
        $panel = $this->actingAs($admin)->get('/admin/settings');
        $panel->assertSuccessful();
        $panel->assertSee('--sidebar-width: 13rem', false);
        $panel->assertSee('data-ui-style-slot', false);
        $panel->assertSee(config('app.version'), false);
    }

    public function test_sales_apply_requires_captcha_and_contact_fields(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user);

        // 缺验证码 → 拒绝
        $this->post(route('sales.apply.store'), [])->assertSessionHasErrors(['captcha']);

        // 验证码正确但缺新增必填字段 → 拒绝
        session(['captcha_code' => 'abc12']);
        $this->post(route('sales.apply.store'), [
            'captcha' => 'ABC12',
            'real_name' => '张三', 'phone' => '13800000000',
            'industry_experience' => '五年企业软件销售', 'sales_experience' => '擅长大客户成交',
            'compliance_commitment' => '1',
        ])->assertSessionHasErrors(['wechat', 'id_card', 'region', 'address']);

        // 完整资料 → 创建待审核资格
        session(['captcha_code' => 'abc12']);
        $this->post(route('sales.apply.store'), [
            'captcha' => 'ABC12',
            'real_name' => '张三', 'phone' => '13800000000',
            'wechat' => 'wx_zhangsan', 'id_card' => '110101199003077758',
            'region' => '河南省南阳市', 'address' => '卧龙区某某路1号',
            'industry_experience' => '五年企业软件销售', 'sales_experience' => '擅长大客户成交',
            'compliance_commitment' => '1',
        ])->assertRedirect(route('sales.apply'));

        $profile = SalesProfile::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('pending', $profile->status);
        $this->assertSame('wx_zhangsan', $profile->wechat);
        $this->assertSame('河南省南阳市', $profile->region);
    }

    public function test_admin_resources_render(): void
    {
        $admin = $this->makeUser(['role' => 'super_admin']);

        $pages = [
            '/admin/affiliate-withdrawals',
            '/admin/sales-profiles',
            '/admin/sales-authorizations',
            '/admin/sales-authorizations/create',
            '/admin/sales-inquiries',
            '/admin/sales-quotes',
            '/admin/sales-purchase-links',
            '/admin/sales-settlements',
            '/admin/sales-violations',
            '/admin/sales-violations/create',
            '/admin/commissions',
            '/admin/users',
            '/admin/products/create',
            '/admin/settings',
        ];

        foreach ($pages as $page) {
            $response = $this->actingAs($admin)->get($page);
            $this->assertTrue(
                in_array($response->status(), [200, 302], true),
                "页面 {$page} 返回异常状态 {$response->status()}"
            );
        }
    }
}