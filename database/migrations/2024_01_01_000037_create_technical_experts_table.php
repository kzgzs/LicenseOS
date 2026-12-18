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
        if (!Schema::hasTable('technical_experts')) {
            Schema::create('technical_experts', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('specialty')->nullable(); // e.g. WordPress, PHP, Server
                $table->text('description')->nullable();
                $table->string('contact_method')->nullable(); // WeChat/QQ/Email/Telegram
                $table->string('contact_value')->nullable();
                $table->string('avatar')->nullable();
                $table->boolean('active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('technical_experts');
    }
};
