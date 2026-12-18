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
        // Add other_contact field
        if (!Schema::hasColumn('contact_submissions', 'other_contact')) {
            Schema::table('contact_submissions', function (Blueprint $table) {
                $table->string('other_contact')->nullable()->after('phone');
            });
        }

        // Add replied_at field
        if (!Schema::hasColumn('contact_submissions', 'replied_at')) {
            Schema::table('contact_submissions', function (Blueprint $table) {
                $table->timestamp('replied_at')->nullable()->after('admin_reply');
            });
        }

        // Clean up wechat/qq if they were added previously
        if (Schema::hasColumn('contact_submissions', 'wechat')) {
            Schema::table('contact_submissions', function (Blueprint $table) {
                $table->dropColumn(['wechat', 'qq']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('contact_submissions', 'other_contact')) {
            Schema::table('contact_submissions', function (Blueprint $table) {
                $table->dropColumn('other_contact');
            });
        }
        if (Schema::hasColumn('contact_submissions', 'replied_at')) {
            Schema::table('contact_submissions', function (Blueprint $table) {
                $table->dropColumn('replied_at');
            });
        }
    }
};
