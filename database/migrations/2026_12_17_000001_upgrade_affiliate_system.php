<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 推广联盟升级：两级关系、佣金池出自开发者份额、费率快照、独立提现闭环。
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. 用户：唯一上级 + 独立佣金账户状态（待确认/冻结/已提现）
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'affiliate_parent_id')) {
                $table->unsignedBigInteger('affiliate_parent_id')->nullable()->after('affiliate_code')
                    ->comment('唯一直接上级推广者用户ID');
                $table->index('affiliate_parent_id');
            }
            if (!Schema::hasColumn('users', 'affiliate_pending')) {
                $table->decimal('affiliate_pending', 12, 2)->default(0)->after('affiliate_balance')
                    ->comment('待确认佣金');
            }
            if (!Schema::hasColumn('users', 'affiliate_frozen')) {
                $table->decimal('affiliate_frozen', 12, 2)->default(0)->after('affiliate_pending')
                    ->comment('提现冻结金额');
            }
            if (!Schema::hasColumn('users', 'affiliate_withdrawn')) {
                $table->decimal('affiliate_withdrawn', 12, 2)->default(0)->after('affiliate_frozen')
                    ->comment('累计已提现金额');
            }
            if (!Schema::hasColumn('users', 'affiliate_status')) {
                $table->string('affiliate_status', 20)->default('active')->after('affiliate_withdrawn')
                    ->comment('推广资格状态 active/suspended');
            }
        });

        // 2. 订单：销售渠道区分 + 费率快照（创建时固化，成交后按快照计算）
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'sales_channel')) {
                $table->string('sales_channel', 20)->default('normal')->after('referred_by')
                    ->comment('销售渠道 normal/affiliate/professional');
                $table->index('sales_channel');
            }
            if (!Schema::hasColumn('orders', 'sales_quote_id')) {
                $table->unsignedBigInteger('sales_quote_id')->nullable()->after('sales_channel')
                    ->comment('专业销售报价ID');
            }
            if (!Schema::hasColumn('orders', 'purchase_link_id')) {
                $table->unsignedBigInteger('purchase_link_id')->nullable()->after('sales_quote_id')
                    ->comment('专属购买链接ID');
            }
            if (!Schema::hasColumn('orders', 'affiliate_rate_snapshot')) {
                $table->json('affiliate_rate_snapshot')->nullable()->after('purchase_link_id')
                    ->comment('下单时固化的费率版本快照');
            }
        });

        // 3. 佣金：两级分配 + 专业销售收益 + 状态机（不删除，只冲回）
        Schema::table('commissions', function (Blueprint $table) {
            if (!Schema::hasColumn('commissions', 'affiliate_level2_user_id')) {
                $table->unsignedBigInteger('affiliate_level2_user_id')->nullable()->after('affiliate_user_id')
                    ->comment('二级（上级）推广者用户ID');
            }
            if (!Schema::hasColumn('commissions', 'affiliate_level2_fee')) {
                $table->decimal('affiliate_level2_fee', 12, 2)->default(0)->after('affiliate_fee')
                    ->comment('二级推广佣金');
            }
            if (!Schema::hasColumn('commissions', 'commission_pool')) {
                $table->decimal('commission_pool', 12, 2)->default(0)->after('affiliate_rate')
                    ->comment('推广佣金池总额（出自开发者份额）');
            }
            if (!Schema::hasColumn('commissions', 'sales_profile_id')) {
                $table->unsignedBigInteger('sales_profile_id')->nullable()->after('commission_pool')
                    ->comment('专业销售人员档案ID');
            }
            if (!Schema::hasColumn('commissions', 'sales_fee')) {
                $table->decimal('sales_fee', 12, 2)->default(0)->after('sales_profile_id')
                    ->comment('专业销售合同收益');
            }
            if (!Schema::hasColumn('commissions', 'status')) {
                $table->string('status', 20)->default('pending')->after('developer_tier')
                    ->comment('pending待确认/confirmed已确认/reversed已冲回');
                $table->index('status');
            }
            if (!Schema::hasColumn('commissions', 'confirmed_at')) {
                $table->timestamp('confirmed_at')->nullable()->after('status');
            }
            if (!Schema::hasColumn('commissions', 'reversed_at')) {
                $table->timestamp('reversed_at')->nullable()->after('confirmed_at');
            }
        });

        // 4. 产品：经营类型 + 销售模式 + 普通推广开关
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'sales_mode')) {
                $table->string('sales_mode', 20)->default('normal')->after('status')
                    ->comment('normal普通销售/professional专业销售/both两者');
                $table->index('sales_mode');
            }
            if (!Schema::hasColumn('products', 'affiliate_enabled')) {
                $table->boolean('affiliate_enabled')->default(true)->after('sales_mode')
                    ->comment('是否允许普通推广佣金');
            }
            if (!Schema::hasColumn('products', 'business_type')) {
                $table->string('business_type', 30)->default('developer_authorized')->after('affiliate_enabled')
                    ->comment('developer_authorized开发者授权/platform_operated平台经营/external_procured站外采购');
            }
        });

        // 5. 推广提现记录（独立于开发者 Tenant 提现）
        if (!Schema::hasTable('affiliate_withdrawals')) {
            Schema::create('affiliate_withdrawals', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->decimal('amount', 12, 2);
                $table->string('status', 20)->default('pending')->index()
                    ->comment('pending/approved/paid/rejected/failed/cancelled');
                $table->string('account_type', 20)->comment('alipay/wechat/bank');
                $table->json('account_info')->comment('收款账户信息（姓名/账号/开户行）');
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->string('admin_note', 500)->nullable();
                $table->string('payment_reference', 191)->nullable()->comment('真实付款流水号');
                $table->string('payment_voucher', 500)->nullable()->comment('付款凭证文件路径');
                $table->timestamp('paid_at')->nullable();
                $table->string('failed_reason', 500)->nullable();
                $table->timestamps();
            });
        }

        // 6. 推广关系变更审计（纠错必须留痕，不追溯已成交订单）
        if (!Schema::hasTable('affiliate_relationship_logs')) {
            Schema::create('affiliate_relationship_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('old_parent_id')->nullable();
                $table->unsignedBigInteger('new_parent_id')->nullable();
                $table->unsignedBigInteger('changed_by')->nullable()->comment('操作人（系统绑定为null）');
                $table->string('reason', 500)->nullable();
                $table->timestamps();
            });
        }

        // 7. 推广访问记录（脱敏统计用）
        if (!Schema::hasTable('affiliate_referral_visits')) {
            Schema::create('affiliate_referral_visits', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('affiliate_user_id')->index();
                $table->unsignedBigInteger('visitor_user_id')->nullable();
                $table->string('session_id', 100)->nullable();
                $table->string('ip', 45)->nullable();
                $table->string('path', 500)->nullable();
                $table->string('user_agent', 500)->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('affiliate_referral_visits');
        Schema::dropIfExists('affiliate_relationship_logs');
        Schema::dropIfExists('affiliate_withdrawals');

        Schema::table('products', function (Blueprint $table) {
            foreach (['sales_mode', 'affiliate_enabled', 'business_type'] as $col) {
                if (Schema::hasColumn('products', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
        Schema::table('commissions', function (Blueprint $table) {
            foreach (['affiliate_level2_user_id', 'affiliate_level2_fee', 'commission_pool', 'sales_profile_id', 'sales_fee', 'status', 'confirmed_at', 'reversed_at'] as $col) {
                if (Schema::hasColumn('commissions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
        Schema::table('orders', function (Blueprint $table) {
            foreach (['sales_channel', 'sales_quote_id', 'purchase_link_id', 'affiliate_rate_snapshot'] as $col) {
                if (Schema::hasColumn('orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
        Schema::table('users', function (Blueprint $table) {
            foreach (['affiliate_parent_id', 'affiliate_pending', 'affiliate_frozen', 'affiliate_withdrawn', 'affiliate_status'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};