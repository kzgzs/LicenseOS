<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 专业销售资格申请新增必填联系与身份信息（微信/身份证号/所在地区/详细地址）。
 * 列设为 nullable：兼容历史数据；必填约束在申请表单验证层执行。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('sales_profiles', 'wechat')) {
                $table->string('wechat', 100)->nullable()->after('phone');
            }
            if (!Schema::hasColumn('sales_profiles', 'id_card')) {
                $table->string('id_card', 32)->nullable()->after('wechat');
            }
            if (!Schema::hasColumn('sales_profiles', 'region')) {
                $table->string('region', 100)->nullable()->after('id_card');
            }
            if (!Schema::hasColumn('sales_profiles', 'address')) {
                $table->string('address', 255)->nullable()->after('region');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sales_profiles', function (Blueprint $table) {
            foreach (['wechat', 'id_card', 'region', 'address'] as $column) {
                if (Schema::hasColumn('sales_profiles', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};