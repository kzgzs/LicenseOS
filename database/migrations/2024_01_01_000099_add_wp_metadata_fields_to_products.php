<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('license')->nullable()->after('version');
            $table->string('license_uri')->nullable()->after('license');
            $table->string('text_domain')->nullable()->after('license_uri');
            $table->string('wp_tags')->nullable()->after('text_domain');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['license', 'license_uri', 'text_domain', 'wp_tags']);
        });
    }
};
