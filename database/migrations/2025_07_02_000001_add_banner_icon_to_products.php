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
        Schema::table('products', function (Blueprint $table) {
            $table->string('banner_url')->nullable()->after('cover_image');
            $table->string('banner_url_2x')->nullable()->after('banner_url');
            $table->string('icon_url')->nullable()->after('banner_url_2x');
            $table->string('icon_url_2x')->nullable()->after('icon_url');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['banner_url', 'banner_url_2x', 'icon_url', 'icon_url_2x']);
        });
    }
};
