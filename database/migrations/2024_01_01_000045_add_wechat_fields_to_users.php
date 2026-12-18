<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'wechat_openid')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('wechat_openid', 128)->unique()->nullable()->after('verified_at');
                $table->string('wechat_unionid', 128)->nullable()->index()->after('wechat_openid');
                $table->string('wechat_nickname', 100)->nullable()->after('wechat_unionid');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'wechat_openid')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn(['wechat_openid', 'wechat_unionid', 'wechat_nickname']);
            });
        }
    }
};
