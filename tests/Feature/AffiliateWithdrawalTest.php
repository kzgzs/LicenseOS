<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Services\AffiliateWithdrawalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesTestData;
use Tests\TestCase;

class AffiliateWithdrawalTest extends TestCase
{
    use RefreshDatabase, CreatesTestData;

    protected AffiliateWithdrawalService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        SiteSetting::set('affiliate_min_payout', '100');
        SiteSetting::clearCache();
        $this->svc = app(AffiliateWithdrawalService::class);
    }

    protected function userWithBalance(float $balance)
    {
        return $this->makeUser(['affiliate_balance' => $balance]);
    }

    public function test_request_freezes_balance(): void
    {
        $user = $this->userWithBalance(200);
        $withdrawal = $this->svc->request($user, 150, 'alipay', ['name' => '张三', 'account' => 'zhang@test.local']);

        $user->refresh();
        $this->assertEquals('pending', $withdrawal->status);
        $this->assertEquals(50.0, (float) $user->affiliate_balance);
        $this->assertEquals(150.0, (float) $user->affiliate_frozen);
    }

    public function test_below_minimum_rejected(): void
    {
        $user = $this->userWithBalance(200);
        $this->expectException(ValidationException::class);
        $this->svc->request($user, 50, 'alipay', ['name' => '张三', 'account' => 'x']);
    }

    public function test_over_balance_rejected(): void
    {
        $user = $this->userWithBalance(120);
        $this->expectException(ValidationException::class);
        $this->svc->request($user, 150, 'alipay', ['name' => '张三', 'account' => 'x']);
    }

    public function test_open_withdrawal_blocks_duplicate_request(): void
    {
        $user = $this->userWithBalance(300);
        $this->svc->request($user, 100, 'alipay', ['name' => '张三', 'account' => 'x']);

        $this->expectException(ValidationException::class);
        $this->svc->request($user->fresh(), 100, 'alipay', ['name' => '张三', 'account' => 'x']);
    }

    public function test_approve_and_pay_updates_ledger(): void
    {
        $admin = $this->makeUser(['role' => 'super_admin']);
        $user = $this->userWithBalance(200);
        $withdrawal = $this->svc->request($user, 150, 'bank', ['name' => '张三', 'account' => '6222', 'bank_name' => '测试银行']);

        $this->svc->approve($admin, $withdrawal);
        $this->assertEquals('approved', $withdrawal->fresh()->status);

        $this->svc->markPaid($admin, $withdrawal->fresh(), 'PAY-REF-001');

        $user->refresh();
        $paid = $withdrawal->fresh();
        $this->assertEquals('paid', $paid->status);
        $this->assertEquals('PAY-REF-001', $paid->payment_reference);
        $this->assertNotNull($paid->paid_at);
        $this->assertEquals(50.0, (float) $user->affiliate_balance);
        $this->assertEquals(0.0, (float) $user->affiliate_frozen);
        $this->assertEquals(150.0, (float) $user->affiliate_withdrawn);
    }

    public function test_pay_requires_real_reference(): void
    {
        $admin = $this->makeUser(['role' => 'super_admin']);
        $user = $this->userWithBalance(200);
        $withdrawal = $this->svc->request($user, 150, 'alipay', ['name' => '张三', 'account' => 'x']);
        $this->svc->approve($admin, $withdrawal);

        $this->expectException(ValidationException::class);
        $this->svc->markPaid($admin, $withdrawal->fresh(), '   ');
    }

    public function test_double_pay_denied(): void
    {
        $admin = $this->makeUser(['role' => 'super_admin']);
        $user = $this->userWithBalance(200);
        $withdrawal = $this->svc->request($user, 150, 'alipay', ['name' => '张三', 'account' => 'x']);
        $this->svc->approve($admin, $withdrawal);
        $this->svc->markPaid($admin, $withdrawal->fresh(), 'REF-1');

        $this->expectException(ValidationException::class);
        $this->svc->markPaid($admin, $withdrawal->fresh(), 'REF-2');
    }

    public function test_reject_releases_frozen_amount(): void
    {
        $admin = $this->makeUser(['role' => 'super_admin']);
        $user = $this->userWithBalance(200);
        $withdrawal = $this->svc->request($user, 150, 'alipay', ['name' => '张三', 'account' => 'x']);

        $this->svc->reject($admin, $withdrawal, '账户信息不符');

        $user->refresh();
        $this->assertEquals('rejected', $withdrawal->fresh()->status);
        $this->assertEquals(200.0, (float) $user->affiliate_balance);
        $this->assertEquals(0.0, (float) $user->affiliate_frozen);
    }

    public function test_user_can_cancel_pending_request(): void
    {
        $user = $this->userWithBalance(200);
        $withdrawal = $this->svc->request($user, 150, 'alipay', ['name' => '张三', 'account' => 'x']);

        $this->svc->cancel($user->fresh(), $withdrawal);

        $user->refresh();
        $this->assertEquals('cancelled', $withdrawal->fresh()->status);
        $this->assertEquals(200.0, (float) $user->affiliate_balance);
        $this->assertEquals(0.0, (float) $user->affiliate_frozen);
    }

    public function test_suspended_affiliate_cannot_withdraw(): void
    {
        $user = $this->makeUser(['affiliate_balance' => 200, 'affiliate_status' => 'suspended']);
        $this->expectException(ValidationException::class);
        $this->svc->request($user, 150, 'alipay', ['name' => '张三', 'account' => 'x']);
    }
}