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
        Schema::table('activations', function (Blueprint $table) {
            if (!Schema::hasColumn('activations', 'fingerprint')) {
                $table->string('fingerprint', 64)->nullable()->after('domain');
                $table->index('fingerprint');
            }
        });
    }

    public function down(): void
    {
        Schema::table('activations', function (Blueprint $table) {
            if (Schema::hasColumn('activations', 'fingerprint')) {
                $table->dropIndex(['fingerprint']);
                $table->dropColumn('fingerprint');
            }
        });
    }
};