<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace Tests\Feature;

use App\Models\Commission;
use App\Models\SiteSetting;
use App\Services\CommissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesTestData;
use Tests\TestCase;

class AffiliateCommissionTest extends TestCase
{
    use RefreshDatabase, CreatesTestData;

    protected CommissionService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        SiteSetting::set('affiliate_enabled', '1');
        SiteSetting::set('affiliate_pool_rate', '10');
        SiteSetting::set('affiliate_level1_share', '70');
        SiteSetting::set('affiliate_level2_share', '30');
        SiteSetting::set('affiliate_confirm_days', '7');
        SiteSetting::clearCache();
        $this->svc = app(CommissionService::class);
    }

    public function test_two_level_split_comes_from_developer_share(): void
    {
        $tenant = $this->makeTenant(['commission_rate' => 10]);
        $product = $this->makeProduct($tenant, ['price' => 1000]);
        $parent = $this->makeUser();
        $referrer = $this->makeUser(['affiliate_parent_id' => $parent->id]);
        $buyer = $this->makeUser();

        $order = $this->makeOrder($product, $buyer, [
            'referred_by' => $referrer->id,
            'sales_channel' => 'affiliate',
            'affiliate_rate_snapshot' => $this->svc->buildRateSnapshot($tenant),
        ]);

        $commission = $this->svc->calculateForOrder($order->fresh());

        // 平台10%固定份额；佣金池10%出自开发者份额；两级70/30
        $this->assertEquals(100.0, (float) $commission->platform_fee);
        $this->assertEquals(100.0, (float) $commission->commission_pool);
        $this->assertEquals(70.0, (float) $commission->affiliate_fee);
        $this->assertEquals(30.0, (float) $commission->affiliate_level2_fee);
        $this->assertEquals(800.0, (float) $commission->developer_income);
        $this->assertEquals($referrer->id, $commission->affiliate_user_id);
        $this->assertEquals($parent->id, $commission->affiliate_level2_user_id);
        $this->assertEquals('pending', $commission->status);

        $this->assertEquals(70.0, (float) $referrer->fresh()->affiliate_pending);
        $this->assertEquals(30.0, (float) $parent->fresh()->affiliate_pending);
        $this->assertEquals(800.0, (float) $tenant->fresh()->balance);
    }

    public function test_no_parent_direct_referrer_gets_full_pool(): void
    {
        $tenant = $this->makeTenant(['commission_rate' => 10]);
        $product = $this->makeProduct($tenant, ['price' => 1000]);
        $referrer = $this->makeUser();
        $buyer = $this->makeUser();

        $order = $this->makeOrder($product, $buyer, [
            'referred_by' => $referrer->id,
            'sales_channel' => 'affiliate',
            'affiliate_rate_snapshot' => $this->svc->buildRateSnapshot($tenant),
        ]);

        $commission = $this->svc->calculateForOrder($order->fresh());

        $this->assertEquals(100.0, (float) $commission->affiliate_fee);
        $this->assertEquals(0.0, (float) $commission->affiliate_level2_fee);
        $this->assertNull($commission->affiliate_level2_user_id);
    }

    public function test_self_referral_earns_nothing(): void
    {
        $tenant = $this->makeTenant(['commission_rate' => 10]);
        $product = $this->makeProduct($tenant, ['price' => 1000]);
        $buyer = $this->makeUser();

        $order = $this->makeOrder($product, $buyer, [
            'referred_by' => $buyer->id,
            'sales_channel' => 'affiliate',
            'affiliate_rate_snapshot' => $this->svc->buildRateSnapshot($tenant),
        ]);

        $commission = $this->svc->calculateForOrder($order->fresh());

        $this->assertEquals(0.0, (float) $commission->affiliate_fee);
        $this->assertEquals(900.0, (float) $commission->developer_income);
    }

    public function test_product_affiliate_toggle_off_blocks_commission(): void
    {
        $tenant = $this->makeTenant(['commission_rate' => 10]);
        $product = $this->makeProduct($tenant, ['price' => 1000, 'affiliate_enabled' => false]);
        $referrer = $this->makeUser();
        $buyer = $this->makeUser();

        $order = $this->makeOrder($product, $buyer, [
            'referred_by' => $referrer->id,
            'sales_channel' => 'affiliate',
            'affiliate_rate_snapshot' => $this->svc->buildRateSnapshot($tenant),
        ]);

        $commission = $this->svc->calculateForOrder($order->fresh());
        $this->assertEquals(0.0, (float) $commission->affiliate_fee);
        $this->assertEquals(0.0, (float) $commission->commission_pool);
    }

    public function test_rate_snapshot_is_not_retroactive(): void
    {
        $tenant = $this->makeTenant(['commission_rate' => 10]);
        $product = $this->makeProduct($tenant, ['price' => 1000]);
        $referrer = $this->makeUser();
        $buyer = $this->makeUser();

        $order = $this->makeOrder($product, $buyer, [
            'referred_by' => $referrer->id,
            'sales_channel' => 'affiliate',
            'affiliate_rate_snapshot' => $this->svc->buildRateSnapshot($tenant),
        ]);

        // 下单后调整费率，不追溯已创建订单
        SiteSetting::set('affiliate_pool_rate', '20');
        SiteSetting::clearCache();

        $commission = $this->svc->calculateForOrder($order->fresh());
        $this->assertEquals(100.0, (float) $commission->commission_pool);
    }

    public function test_confirm_period_moves_pending_to_balance(): void
    {
        $tenant = $this->makeTenant(['commission_rate' => 10]);
        $product = $this->makeProduct($tenant, ['price' => 1000]);
        $referrer = $this->makeUser();
        $buyer = $this->makeUser();

        $order = $this->makeOrder($product, $buyer, [
            'referred_by' => $referrer->id,
            'sales_channel' => 'affiliate',
            'affiliate_rate_snapshot' => $this->svc->buildRateSnapshot($tenant),
        ]);
        $commission = $this->svc->calculateForOrder($order->fresh());

        // 未到期不确认
        $this->assertEquals(0, $this->svc->confirmDueCommissions());

        // 超过确认期后确认
        Commission::whereKey($commission->id)->update(['created_at' => now()->subDays(8)]);
        $this->assertEquals(1, $this->svc->confirmDueCommissions());

        $referrer->refresh();
        $this->assertEquals('confirmed', $commission->fresh()->status);
        $this->assertEquals(0.0, (float) $referrer->affiliate_pending);
        $this->assertEquals(100.0, (float) $referrer->affiliate_balance);
        $this->assertEquals(100.0, (float) $referrer->affiliate_total_earned);
    }

    public function test_refund_reverses_but_keeps_record(): void
    {
        $tenant = $this->makeTenant(['commission_rate' => 10]);
        $product = $this->makeProduct($tenant, ['price' => 1000]);
        $parent = $this->makeUser();
        $referrer = $this->makeUser(['affiliate_parent_id' => $parent->id]);
        $buyer = $this->makeUser();

        $order = $this->makeOrder($product, $buyer, [
            'referred_by' => $referrer->id,
            'sales_channel' => 'affiliate',
            'affiliate_rate_snapshot' => $this->svc->buildRateSnapshot($tenant),
        ]);
        $commission = $this->svc->calculateForOrder($order->fresh());

        $this->svc->reverseForOrder($order->fresh());

        $fresh = $commission->fresh();
        $this->assertNotNull($fresh, '佣金记录必须保留，不可物理删除');
        $this->assertEquals('reversed', $fresh->status);
        $this->assertNotNull($fresh->reversed_at);
        $this->assertEquals(0.0, (float) $referrer->fresh()->affiliate_pending);
        $this->assertEquals(0.0, (float) $parent->fresh()->affiliate_pending);
        $this->assertEquals(0.0, (float) $tenant->fresh()->balance);
    }

    public function test_professional_order_never_earns_affiliate_commission(): void
    {
        $tenant = $this->makeTenant(['commission_rate' => 10]);
        $product = $this->makeProduct($tenant, ['price' => 1000, 'sales_mode' => 'professional']);
        $referrer = $this->makeUser();
        $buyer = $this->makeUser();

        $order = $this->makeOrder($product, $buyer, [
            'referred_by' => $referrer->id,
            'sales_channel' => 'professional',
            'affiliate_rate_snapshot' => $this->svc->buildRateSnapshot($tenant),
        ]);

        $commission = $this->svc->calculateForOrder($order->fresh());
        $this->assertEquals(0.0, (float) $commission->affiliate_fee);
        $this->assertEquals(0.0, (float) $commission->affiliate_level2_fee);
        $this->assertEquals(0.0, (float) $commission->commission_pool);
    }
}