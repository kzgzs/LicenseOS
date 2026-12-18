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
        Schema::table('update_packages', function (Blueprint $table) {
            $table->string('original_file_url')->nullable()->after('file_url');
            $table->boolean('has_original')->default(false)->after('original_file_url');
            $table->json('injection_modules')->nullable()->after('has_original');
        });
    }

    public function down(): void
    {
        Schema::table('update_packages', function (Blueprint $table) {
            $table->dropColumn(['original_file_url', 'has_original', 'injection_modules']);
        });
    }
};
