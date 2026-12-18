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
        // 1. Add cover_image to products table
        if (!Schema::hasColumn('products', 'cover_image')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('cover_image')->nullable()->after('short_description');
            });
        }

        // 2. Laravel built-in notifications table
        if (!Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'cover_image')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('cover_image');
            });
        }

        Schema::dropIfExists('notifications');
    }
};
