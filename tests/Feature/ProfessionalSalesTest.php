<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace Tests\Feature;

use App\Models\SalesAuthorization;
use App\Models\SalesProfile;
use App\Models\SalesPurchaseLink;
use App\Models\SalesSettlement;
use App\Models\SalesTransactionSnapshot;
use App\Models\SiteSetting;
use App\Services\AffiliateRelationshipService;
use App\Services\CommissionService;
use App\Services\Sales\InquiryBotService;
use App\Services\Sales\ProfessionalSalesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesTestData;
use Tests\TestCase;

class ProfessionalSalesTest extends TestCase
{
    use RefreshDatabase, CreatesTestData;

    protected ProfessionalSalesService $svc;
    protected InquiryBotService $bot;

    protected function setUp(): void
    {
        parent::setUp();
        SiteSetting::set('sales_follow_up_hours', '48');
        SiteSetting::clearCache();
        $this->svc = app(ProfessionalSalesService::class);
        $this->bot = app(InquiryBotService::class);
    }

    protected function makeSalesProfile(string $status = 'active'): SalesProfile
    {
        $user = $this->makeUser();
        return SalesProfile::create([
            'user_id' => $user->id,
            'real_name' => '销售' . $user->id,
            'phone' => '13800000000',
            'compliance_commitment' => true,
            'status' => $status,
        ]);
    }

    protected function makeAuthorization($product, SalesProfile $profile, array $attrs = []): SalesAuthorization
    {
        return SalesAuthorization::create(array_merge([
            'product_id' => $product->id,
            'sales_profile_id' => $profile->id,
            'status' => 'active',
            'can_quote' => true,
            'can_create_link' => true,
            'price_min' => 1000,
            'price_max' => 5000,
            'requires_approval' => false,
            'revenue_mode' => 'percent',
            'revenue_rate' => 10,
            'observation_days' => 30,
        ], $attrs));
    }

    protected function collectRequiredNeeds($inquiry): void
    {
        // 问题顺序：称呼/公司/联系方式/行业/规模/使用场景…
        $this->bot->answer($inquiry, '王总');
        $this->bot->answer($inquiry, '跳过');
        $this->bot->answer($inquiry, '13800000000');
        $this->bot->answer($inquiry, '跳过');
        $this->bot->answer($inquiry, '跳过');
        $this->bot->answer($inquiry->fresh(), '企业私有化部署管理系统');
    }

    public function test_bot_notifies_authorized_sales_after_required_needs(): void
    {
        $tenant = $this->makeTenant();
        $product = $this->makeProduct($tenant, ['sales_mode' => 'professional']);
        $p1 = $this->makeSalesProfile();
        $p2 = $this->makeSalesProfile();
        $this->makeAuthorization($product, $p1);
        $this->makeAuthorization($product, $p2);
        $customer = $this->makeUser();

        $inquiry = $this->bot->start($product, $customer);
        $this->assertEquals('collecting', $inquiry->status);

        $this->collectRequiredNeeds($inquiry);

        $this->assertEquals('notified', $inquiry->fresh()->status);
        $this->assertEquals(1, $p1->user->notifications()->count());
        $this->assertEquals(1, $p2->user->notifications()->count());
        // 机器人消息不构成锁定
        $this->assertNull($inquiry->fresh()->assigned_sales_profile_id);
    }

    public function test_first_human_message_locks_reception_atomically(): void
    {
        $tenant = $this->makeTenant();
        $product = $this->makeProduct($tenant, ['sales_mode' => 'professional']);
        $p1 = $this->makeSalesProfile();
        $p2 = $this->makeSalesProfile();
        $this->makeAuthorization($product, $p1);
        $this->makeAuthorization($product, $p2);
        $customer = $this->makeUser();

        $inquiry = $this->bot->start($product, $customer);
        $this->collectRequiredNeeds($inquiry);
        $inquiry->refresh();

        $this->svc->sendSalesMessage($p1, $inquiry, '您好，我是负责本产品的专业销售，请问你的部署规模？');
        $inquiry->refresh();
        $this->assertEquals($p1->id, $inquiry->assigned_sales_profile_id);
        $this->assertNotNull($inquiry->first_message_id);
        $this->assertNotNull($inquiry->follow_up_deadline);

        // 第二位销售尝试接待：拒绝且不泄露接待人身份
        try {
            $this->svc->sendSalesMessage($p2, $inquiry->fresh(), '我也想接待这个客户');
            $this->fail('应当抛出接待已被锁定异常');
        } catch (ValidationException $e) {
            $messages = $e->errors();
            $this->assertStringContainsString('已由专业销售人员接待', $messages['body'][0]);
            $this->assertStringNotContainsString($p1->real_name, $messages['body'][0]);
        }

        // 已接待销售可继续沟通
        $msg = $this->svc->sendSalesMessage($p1, $inquiry->fresh(), '补充一个问题');
        $this->assertEquals('sales', $msg->sender_type);
    }

    public function test_unauthorized_sales_cannot_message(): void
    {
        $tenant = $this->makeTenant();
        $product = $this->makeProduct($tenant, ['sales_mode' => 'professional']);
        $p1 = $this->makeSalesProfile();
        $customer = $this->makeUser();
        $inquiry = $this->bot->start($product, $customer);

        $this->expectException(ValidationException::class);
        $this->svc->sendSalesMessage($p1, $inquiry, '您好');
    }

    public function test_quote_bounds_and_approval(): void
    {
        $tenant = $this->makeTenant();
        $product = $this->makeProduct($tenant, ['sales_mode' => 'professional']);
        $p1 = $this->makeSalesProfile();
        $this->makeAuthorization($product, $p1);
        $admin = $this->makeUser(['role' => 'super_admin']);
        $customer = $this->makeUser();

        $inquiry = $this->bot->start($product, $customer);
        $this->collectRequiredNeeds($inquiry);
        $this->svc->sendSalesMessage($p1, $inquiry->fresh(), '您好，沟通需求');
        $inquiry->refresh();

        // 区间内自动生效
        $inBounds = $this->svc->createQuote($p1, $inquiry, ['amount' => 4000, 'license_months' => 12, 'update_months' => 12]);
        $this->assertEquals('approved', $inBounds->status);

        // 超出上限必须审批
        $outBounds = $this->svc->createQuote($p1, $inquiry->fresh(), ['amount' => 6000, 'license_months' => 12, 'update_months' => 12]);
        $this->assertEquals('pending_approval', $outBounds->status);
        $this->assertEquals(2, $outBounds->version);
        $this->assertEquals(1, $outBounds->versions()->count());

        $this->svc->reviewQuote($admin, $outBounds->fresh(), true, '大客户特批');
        $this->assertEquals('approved', $outBounds->fresh()->status);
    }

    public function test_full_deal_closes_link_and_creates_immutable_snapshot(): void
    {
        $tenant = $this->makeTenant(['commission_rate' => 10]);
        $product = $this->makeProduct($tenant, ['sales_mode' => 'professional', 'price' => 0]);
        $p1 = $this->makeSalesProfile();
        $this->makeAuthorization($product, $p1);
        $customer = $this->makeUser();

        $inquiry = $this->bot->start($product, $customer);
        $this->collectRequiredNeeds($inquiry);
        $this->svc->sendSalesMessage($p1, $inquiry->fresh(), '您好');
        $quote = $this->svc->createQuote($p1, $inquiry->fresh(), [
            'amount' => 4000, 'deployment_fee' => 500, 'license_months' => 12, 'update_months' => 12,
        ]);
        $this->svc->sendQuote($p1, $quote->fresh());
        $this->svc->acceptQuote($customer, $quote->fresh());
        $link = $this->svc->createPurchaseLink($p1, $quote->fresh());

        $this->assertEquals(64, strlen($link->token));
        $this->assertTrue($link->isUsable());

        // 模拟支付完成（金额来自报价，客户端不可改）
        $order = $this->makeOrder($product, $customer, [
            'amount' => $quote->total(),
            'sales_channel' => 'professional',
            'sales_quote_id' => $quote->id,
            'purchase_link_id' => $link->id,
            'referred_by' => null,
            'affiliate_rate_snapshot' => app(CommissionService::class)->buildRateSnapshot($tenant),
        ]);
        $commission = app(CommissionService::class)->calculateForOrder($order->fresh());

        // 专业销售收益按报价固化规则：4500×10%=450；不产生推广佣金
        $this->assertEquals(450.0, (float) $commission->sales_fee);
        $this->assertEquals(0.0, (float) $commission->affiliate_fee);
        $this->assertEquals(4500 - 450 - 450, (float) $commission->developer_income);

        $this->svc->closeAfterPayment($order->fresh());

        $this->assertEquals('used', $link->fresh()->status);
        $this->assertFalse($link->fresh()->isUsable());
        $this->assertEquals('won', $quote->fresh()->status);
        $this->assertEquals('won', $inquiry->fresh()->status);

        $snapshot = SalesTransactionSnapshot::where('order_id', $order->id)->first();
        $this->assertNotNull($snapshot);
        $this->assertEquals(4500.0, (float) $snapshot->snapshot['order_total']);
        $this->assertEquals(450.0, (float) $snapshot->snapshot['sales_fee']);

        // 快照不可修改、不可删除
        try {
            $snapshot->update(['snapshot' => ['order_total' => 1]]);
            $this->fail('快照应当不可修改');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('不可修改', $e->getMessage());
        }

        // 结算进入观察期
        $settlement = SalesSettlement::where('order_id', $order->id)->first();
        $this->assertNotNull($settlement);
        $this->assertEquals('pending_observation', $settlement->status);
        $this->assertEquals(450.0, (float) $settlement->amount);

        // 幂等：重复回调不重复处理
        $this->svc->closeAfterPayment($order->fresh());
        $this->assertEquals(1, SalesTransactionSnapshot::where('order_id', $order->id)->count());
        $this->assertEquals(1, SalesSettlement::where('order_id', $order->id)->count());

        // 观察期届满释放
        SalesSettlement::whereKey($settlement->id)->update(['observation_until' => now()->subDay()]);
        $this->artisan('sales:settlements-release')->assertSuccessful();
        $this->assertEquals('ready', $settlement->fresh()->status);
    }

    public function test_new_link_revokes_previous_one(): void
    {
        $tenant = $this->makeTenant();
        $product = $this->makeProduct($tenant, ['sales_mode' => 'professional']);
        $p1 = $this->makeSalesProfile();
        $this->makeAuthorization($product, $p1);
        $customer = $this->makeUser();

        $inquiry = $this->bot->start($product, $customer);
        $this->collectRequiredNeeds($inquiry);
        $this->svc->sendSalesMessage($p1, $inquiry->fresh(), '您好');
        $quote = $this->svc->createQuote($p1, $inquiry->fresh(), ['amount' => 3000, 'license_months' => 12, 'update_months' => 12]);

        $old = $this->svc->createPurchaseLink($p1, $quote->fresh());
        $new = $this->svc->createPurchaseLink($p1, $quote->fresh());

        $this->assertEquals('revoked', $old->fresh()->status);
        $this->assertEquals('active', $new->fresh()->status);
        $this->assertNotEquals($old->token, $new->token);
    }

    public function test_expired_link_is_closed(): void
    {
        $tenant = $this->makeTenant();
        $product = $this->makeProduct($tenant, ['sales_mode' => 'professional']);
        $p1 = $this->makeSalesProfile();
        $this->makeAuthorization($product, $p1);
        $customer = $this->makeUser();

        $inquiry = $this->bot->start($product, $customer);
        $this->collectRequiredNeeds($inquiry);
        $this->svc->sendSalesMessage($p1, $inquiry->fresh(), '您好');
        $quote = $this->svc->createQuote($p1, $inquiry->fresh(), ['amount' => 3000, 'license_months' => 12, 'update_months' => 12]);
        $link = $this->svc->createPurchaseLink($p1, $quote->fresh());

        SalesPurchaseLink::whereKey($link->id)->update(['expires_at' => now()->subMinute()]);
        $this->assertFalse($link->fresh()->isUsable());
    }

    public function test_professional_sales_isolated_from_affiliate_hierarchy(): void
    {
        $salesUser = $this->makeSalesProfile()->user;
        $normalUser = $this->makeUser();
        $relation = app(AffiliateRelationshipService::class);

        // 专业销售不能作为普通推广上级
        $this->assertFalse($relation->bindParent($normalUser, $salesUser));
        // 专业销售自己也不能绑定上级
        $this->assertFalse($relation->bindParent($salesUser, $normalUser));
        // 普通用户之间正常绑定
        $third = $this->makeUser();
        $this->assertTrue($relation->bindParent($third, $normalUser));
        // 已有上级不可自行更换
        $this->assertFalse($relation->bindParent($third->fresh(), $this->makeUser()));
    }

    public function test_abandon_returns_customer_to_pool_with_audit(): void
    {
        $tenant = $this->makeTenant();
        $product = $this->makeProduct($tenant, ['sales_mode' => 'professional']);
        $p1 = $this->makeSalesProfile();
        $p2 = $this->makeSalesProfile();
        $this->makeAuthorization($product, $p1);
        $this->makeAuthorization($product, $p2);
        $customer = $this->makeUser();

        $inquiry = $this->bot->start($product, $customer);
        $this->collectRequiredNeeds($inquiry);
        $this->svc->sendSalesMessage($p1, $inquiry->fresh(), '您好');

        $this->svc->abandon($p1, $inquiry->fresh(), '客户暂无回应，主动放弃');
        $inquiry->refresh();
        $this->assertNull($inquiry->assigned_sales_profile_id);
        $this->assertEquals('notified', $inquiry->status);

        // 其他销售可重新接待
        $this->svc->sendSalesMessage($p2, $inquiry->fresh(), '您好，我来继续为您服务');
        $this->assertEquals($p2->id, $inquiry->fresh()->assigned_sales_profile_id);

        $this->assertDatabaseHas('sales_activity_logs', ['inquiry_id' => $inquiry->id, 'action' => 'reception_abandoned']);
    }
}