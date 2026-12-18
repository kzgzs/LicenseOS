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
        Schema::table('review_replies', function (Blueprint $table) {
            $table->foreignId('review_parent_id')->nullable()->after('review_id')->constrained('reviews')->nullOnDelete();
            $table->enum('reply_type', ['developer', 'platform'])->default('platform')->after('content');
        });
    }

    public function down(): void
    {
        Schema::table('review_replies', function (Blueprint $table) {
            $table->dropForeign(['review_parent_id']);
            $table->dropColumn(['review_parent_id', 'reply_type']);
        });
    }
};
