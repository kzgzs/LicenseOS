<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


/**
 * 清除全部缓存（升级 / 搬家 / 改配置后执行）
 *  - 删除 bootstrap/cache 下的配置/路由/服务缓存文件
 *  - 删除已编译的 Blade 视图缓存
 *  - 清空应用缓存（站点设置等）
 *  - 重置 OPcache（如可用）
 *
 * 用法：/www/server/php/83/bin/php -d opcache.jit=disable deploy/clear-cache.php
 */

require __DIR__ . '/_bootstrap.php';

[$app, $base] = deploy_bootstrap();

// 1) 框架引导缓存
$n = 0;
foreach (glob($base . '/bootstrap/cache/*.php') as $f) {
    if (@unlink($f)) {
        $n++;
    }
}
echo "已删除引导缓存文件：{$n} 个\n";

// 2) 编译视图
$n = 0;
foreach (glob($base . '/storage/framework/views/*.php') as $f) {
    if (@unlink($f)) {
        $n++;
    }
}
echo "已删除编译视图：{$n} 个\n";

// 3) 应用缓存（站点设置等）
try {
    $app->make('cache')->flush();
    echo "应用缓存已清空\n";
} catch (Throwable $e) {
    echo '[提示] 应用缓存清空失败（可手动清理 Redis/缓存目录）：' . $e->getMessage() . "\n";
}

// 4) OPcache
if (function_exists('opcache_reset')) {
    @opcache_reset();
    echo "OPcache 已重置\n";
}

echo "=== 缓存清理完成 ===\n";