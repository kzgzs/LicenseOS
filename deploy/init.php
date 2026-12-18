<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


/**
 * 首次安装初始化（仅全新站点使用！升级 / 搬家请用 migrate.php）
 *
 * 行为：
 *  1) 先执行与 migrate.php 完全相同的结构升级
 *  2) 仅当数据库中【不存在任何超级管理员】时，才创建默认超管
 *     admin@licenseos.com / 123456（登录后请立即修改密码）
 *  3) 已存在超管时：不创建、不修改任何账号与密码，直接跳过
 *
 * 用法：/www/server/php/83/bin/php -d opcache.jit=disable deploy/init.php
 */

require __DIR__ . '/migrate.php';

[$app] = deploy_bootstrap();
deploy_run_migrations($app);

$db = $app->make('db');

if ($db->table('users')->where('role', 'super_admin')->exists()) {
    echo "\n[跳过] 已存在超级管理员，未创建/未修改任何账号与密码。\n";
    echo "=== 初始化完成 ===\n";
    exit(0);
}

$tenant = $db->table('tenants')->first();
if (!$tenant) {
    $tenantId = $db->table('tenants')->insertGetId([
        'name' => 'LicenseOS',
        'email' => 'admin@licenseos.com',
        'commission_rate' => 10,
        'status' => 'active',
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s'),
    ]);
} else {
    $tenantId = $tenant->id;
}

$db->table('users')->insertGetId([
    'name' => 'Admin',
    'email' => 'admin@licenseos.com',
    'password' => password_hash('123456', PASSWORD_BCRYPT),
    'role' => 'super_admin',
    'tenant_id' => $tenantId,
    'email_verified_at' => date('Y-m-d H:i:s'),
    'created_at' => date('Y-m-d H:i:s'),
    'updated_at' => date('Y-m-d H:i:s'),
]);

echo "\n=== 首次初始化完成 ===\n";
echo "默认超管：admin@licenseos.com / 123456\n";
echo "⚠️ 请立即登录后台修改默认密码！\n";