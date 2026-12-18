<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


/**
 * 部署脚本公共引导（被 migrate.php / init.php / clear-cache.php 引用）
 * 自动识别站点根目录，无需手动替换任何路径。
 */

function deploy_base_path(): string
{
    return dirname(__DIR__);
}

function deploy_read_env(string $base): array
{
    $env = [];
    $file = $base . '/.env';
    if (!is_file($file)) {
        return $env;
    }
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $k = trim($k);
        $v = trim($v);
        if ($v !== '' && ($v[0] === '"' || $v[0] === "'")) {
            // 带引号的值：取引号内内容
            $quote = $v[0];
            $end = strpos($v, $quote, 1);
            $v = $end === false ? substr($v, 1) : substr($v, 1, $end - 1);
        } else {
            // 不带引号的值：去掉行内注释（如 127.0.0.1 # 备注）
            $pos = strpos($v, ' #');
            if ($pos !== false) {
                $v = trim(substr($v, 0, $pos));
            }
        }
        $env[$k] = $v;
    }
    return $env;
}

/**
 * @return array{0:\Illuminate\Foundation\Application,1:string,2:array}
 */
function deploy_bootstrap(): array
{
    $base = deploy_base_path();

    if (!is_file($base . '/vendor/autoload.php')) {
        fwrite(STDERR, "[错误] 缺少 vendor/autoload.php，请先完成教程第五章（Composer 安装依赖）。\n");
        exit(1);
    }
    if (!is_file($base . '/.env')) {
        fwrite(STDERR, "[错误] 缺少 .env 配置文件，请先完成教程第四章（配置 .env）。\n");
        exit(1);
    }

    // 前置：确保运行目录存在（否则部分服务提供者启动时报错）
    foreach ([
        $base . '/storage/framework/views',
        $base . '/storage/framework/cache',
        $base . '/storage/framework/cache/data',
        $base . '/storage/framework/sessions',
        $base . '/storage/app/public',
        $base . '/storage/logs',
        $base . '/bootstrap/cache',
    ] as $dir) {
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
    }

    // 前置：清理过期的框架引导缓存。
    // 旧的 packages.php/services.php 可能仍引用已卸载的 dev 包
    // （如 nunomaduro/collision），导致 "Class ... not found" 启动失败。
    // 这些缓存均可自动重建，删除安全。
    foreach (glob($base . '/bootstrap/cache/*.php') as $f) {
        @unlink($f);
    }

    $env = deploy_read_env($base);

    // 前置：用 raw PDO 预建数据库缓存表（缓存走 database 时必需；走 Redis/文件时无害）
    if (!empty($env['DB_DATABASE'])) {
        try {
            $pdo = new PDO(
                'mysql:host=' . ($env['DB_HOST'] ?? '127.0.0.1') . ';port=' . ($env['DB_PORT'] ?? '3306') . ';dbname=' . $env['DB_DATABASE'],
                $env['DB_USERNAME'] ?? 'root',
                $env['DB_PASSWORD'] ?? '',
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
            $pdo->exec('CREATE TABLE IF NOT EXISTS cache (`key` VARCHAR(255) NOT NULL PRIMARY KEY, value MEDIUMTEXT NOT NULL, expiration INT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
            $pdo->exec('CREATE TABLE IF NOT EXISTS cache_locks (`key` VARCHAR(255) NOT NULL PRIMARY KEY, owner VARCHAR(255) NOT NULL, expiration INT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        } catch (Throwable $e) {
            echo '[提示] 预建缓存表未成功（若缓存使用 Redis/文件则无影响）：' . $e->getMessage() . "\n";
        }
    }

    require $base . '/vendor/autoload.php';
    $app = require $base . '/bootstrap/app.php';

    try {
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    } catch (Throwable $e) {
        fwrite(STDERR, '[错误] 应用启动失败：' . $e->getMessage() . "\n");
        fwrite(STDERR, "排查建议：\n  1) 命令加 -d opcache.jit=disable 重试；\n  2) 确认 .env 已配置且 APP_KEY 已生成；\n  3) 确认 storage 与 bootstrap/cache 可写（所有者 www，权限 775）；\n  4) Composer 安装须带 --no-scripts，必要时删除 vendor 重装；\n  5) 报 Class ... not found：多为旧包清单缓存或 vendor 不完整，本脚本已自动清理 bootstrap/cache，仍报错请删除 vendor 后按第五章重装。\n");
        exit(1);
    }

    return [$app, $base, $env];
}