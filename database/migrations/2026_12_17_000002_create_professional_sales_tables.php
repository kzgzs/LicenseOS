<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 高价值产品专业销售体系：资格、授权、询价接待锁定、报价审批、专属链接、交易快照、独立结算。
 * 与普通推广联盟在数据层面完全隔离。
 */
return new class extends Migration
{
    public function up(): void
    {
        // 专业销售人员档案（独立申请审核，与推广上下级无关）
        if (!Schema::hasTable('sales_profiles')) {
            Schema::create('sales_profiles', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->unique();
                $table->string('real_name', 100);
                $table->string('phone', 50);
                $table->string('company', 191)->nullable();
                $table->text('industry_experience')->nullable();
                $table->text('sales_experience')->nullable();
                $table->text('client_resources')->nullable();
                $table->boolean('compliance_commitment')->default(false);
                $table->string('status', 20)->default('pending')->index()
                    ->comment('pending待审核/trial试合作/active正式/suspended暂停/revoked取消');
                $table->string('level', 20)->default('junior')->comment('junior/senior/expert');
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->string('review_note', 500)->nullable();
                $table->timestamps();
            });
        }

        // 产品—销售人员授权（多对多，含报价边界与收益规则）
        if (!Schema::hasTable('sales_authorizations')) {
            Schema::create('sales_authorizations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('product_id')->index();
                $table->unsignedBigInteger('sales_profile_id')->index();
                $table->string('status', 20)->default('active')->comment('active/suspended/revoked');
                $table->timestamp('expires_at')->nullable();
                $table->string('region_scope', 191)->nullable();
                $table->string('industry_scope', 191)->nullable();
                $table->boolean('can_quote')->default(true);
                $table->decimal('price_min', 12, 2)->nullable()->comment('自主报价下限');
                $table->decimal('price_max', 12, 2)->nullable()->comment('自主报价上限，超出需审批');
                $table->boolean('requires_approval')->default(false)->comment('所有报价均需平台审批');
                $table->boolean('can_create_link')->default(true);
                $table->string('revenue_mode', 20)->default('percent')->comment('percent按成交比例/fixed固定服务费');
                $table->decimal('revenue_rate', 5, 2)->default(10)->comment('成交金额百分比');
                $table->decimal('revenue_fixed', 12, 2)->nullable();
                $table->unsignedInteger('observation_days')->default(0)->comment('结算观察期天数');
                $table->timestamps();
                $table->unique(['product_id', 'sales_profile_id']);
            });
        }

        // 客户询价会话
        if (!Schema::hasTable('sales_inquiries')) {
            Schema::create('sales_inquiries', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('product_id')->index();
                $table->unsignedBigInteger('customer_user_id')->nullable()->index();
                $table->json('needs')->nullable()->comment('机器人收集的需求字段');
                $table->json('bot_questions')->nullable()->comment('本次会话的问题序列');
                $table->unsignedInteger('bot_step')->default(0);
                $table->string('status', 20)->default('collecting')->index()
                    ->comment('collecting/notified/assigned/quoted/won/lost/abandoned/expired');
                $table->unsignedBigInteger('assigned_sales_profile_id')->nullable()->index();
                $table->timestamp('assigned_at')->nullable();
                $table->unsignedBigInteger('first_message_id')->nullable();
                $table->unsignedInteger('lock_rule_version')->default(1);
                $table->timestamp('last_activity_at')->nullable();
                $table->timestamp('follow_up_deadline')->nullable();
                $table->timestamp('last_reminded_at')->nullable();
                $table->timestamps();
            });
        }

        // 询价消息（机器人/客户/销售/系统）
        if (!Schema::hasTable('sales_messages')) {
            Schema::create('sales_messages', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('inquiry_id')->index();
                $table->string('sender_type', 20)->comment('bot/customer/sales/system');
                $table->unsignedBigInteger('sender_user_id')->nullable();
                $table->text('body');
                $table->boolean('is_human')->default(false);
                $table->timestamp('created_at')->nullable();
            });
        }

        // 专属报价（含审批与收益快照）
        if (!Schema::hasTable('sales_quotes')) {
            Schema::create('sales_quotes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('inquiry_id')->index();
                $table->unsignedBigInteger('product_id')->index();
                $table->unsignedBigInteger('sales_profile_id')->index();
                $table->unsignedInteger('version')->default(1);
                $table->decimal('amount', 12, 2)->comment('产品报价金额');
                $table->decimal('deployment_fee', 12, 2)->default(0);
                $table->decimal('service_fee', 12, 2)->default(0);
                $table->decimal('maintenance_fee', 12, 2)->default(0);
                $table->unsignedInteger('license_months')->default(12);
                $table->unsignedInteger('update_months')->default(12);
                $table->text('deliverables')->nullable();
                $table->text('payment_terms')->nullable();
                $table->timestamp('valid_until')->nullable();
                $table->string('status', 20)->default('draft')->index()
                    ->comment('draft/pending_approval/approved/rejected/sent/accepted/won/expired/revoked');
                $table->json('revenue_snapshot')->nullable()->comment('报价时固化的分账规则');
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->string('approval_note', 500)->nullable();
                $table->timestamps();
            });
        }

        // 报价版本历史（追加式，不可覆盖）
        if (!Schema::hasTable('sales_quote_versions')) {
            Schema::create('sales_quote_versions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('quote_id')->index();
                $table->unsignedInteger('version');
                $table->json('snapshot');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }

        // 专属购买链接（不可预测令牌，成交后自动关闭）
        if (!Schema::hasTable('sales_purchase_links')) {
            Schema::create('sales_purchase_links', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('quote_id')->index();
                $table->string('token', 64)->unique();
                $table->string('status', 20)->default('active')->index()->comment('active/used/revoked/expired');
                $table->timestamp('expires_at')->nullable();
                $table->unsignedBigInteger('customer_user_id')->nullable();
                $table->unsignedBigInteger('order_id')->nullable();
                $table->timestamp('used_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->string('revoke_reason', 500)->nullable();
                $table->unsignedInteger('access_count')->default(0);
                $table->timestamps();
            });
        }

        // 交易快照（成交证据，永久保持成交时状态）
        if (!Schema::hasTable('sales_transaction_snapshots')) {
            Schema::create('sales_transaction_snapshots', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('order_id')->unique();
                $table->unsignedBigInteger('quote_id')->index();
                $table->unsignedBigInteger('inquiry_id')->nullable();
                $table->unsignedBigInteger('product_id')->index();
                $table->unsignedBigInteger('sales_profile_id')->nullable();
                $table->unsignedBigInteger('customer_user_id')->nullable();
                $table->json('snapshot');
                $table->timestamp('created_at')->nullable();
            });
        }

        // 专业销售结算账（独立于推广佣金账）
        if (!Schema::hasTable('sales_settlements')) {
            Schema::create('sales_settlements', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('order_id')->unique();
                $table->unsignedBigInteger('sales_profile_id')->index();
                $table->decimal('amount', 12, 2);
                $table->string('status', 20)->default('pending_observation')->index()
                    ->comment('pending_observation观察期/ready待结算/partial部分结算/paid已结算/exception异常');
                $table->timestamp('observation_until')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->string('payment_reference', 191)->nullable();
                $table->string('note', 500)->nullable();
                $table->timestamps();
            });
        }

        // 销售业务审计日志（接待权变更/报价审批/链接事件/纪律处理）
        if (!Schema::hasTable('sales_activity_logs')) {
            Schema::create('sales_activity_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('inquiry_id')->nullable()->index();
                $table->unsignedBigInteger('sales_profile_id')->nullable()->index();
                $table->unsignedBigInteger('actor_user_id')->nullable();
                $table->string('action', 50);
                $table->json('detail')->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }

        // 销售违规与申诉
        if (!Schema::hasTable('sales_violations')) {
            Schema::create('sales_violations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('sales_profile_id')->index();
                $table->string('type', 50)->comment('抢单/私下联系/绕过锁定/虚假消息/泄露资料/绕开平台等');
                $table->text('evidence')->nullable();
                $table->string('status', 20)->default('reported')->comment('reported/confirmed/dismissed');
                $table->string('penalty', 30)->nullable()->comment('warn/suspend_inquiries/suspend/revoke');
                $table->unsignedBigInteger('handled_by')->nullable();
                $table->timestamp('handled_at')->nullable();
                $table->text('appeal_text')->nullable();
                $table->string('appeal_status', 20)->nullable()->comment('pending/accepted/rejected');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_violations');
        Schema::dropIfExists('sales_activity_logs');
        Schema::dropIfExists('sales_settlements');
        Schema::dropIfExists('sales_transaction_snapshots');
        Schema::dropIfExists('sales_purchase_links');
        Schema::dropIfExists('sales_quote_versions');
        Schema::dropIfExists('sales_quotes');
        Schema::dropIfExists('sales_messages');
        Schema::dropIfExists('sales_inquiries');
        Schema::dropIfExists('sales_authorizations');
        Schema::dropIfExists('sales_profiles');
    }
};