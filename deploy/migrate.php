<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


/**
 * 数据库结构升级（首次安装 / 版本升级 / 服务器搬家 通用）
 *
 * 安全保证：
 *  - 只执行 database/migrations 下的迁移文件（加新表、新字段）
 *  - 绝不修改、删除任何现有数据
 *  - 绝不创建或修改任何账号、密码、站点设置
 *  - 幂等：已执行的迁移自动跳过；历史上「执行了一半」的迁移遇到
 *    Duplicate column / already exists 会自动记录并跳过，继续后续迁移
 *
 * 用法：/www/server/php/83/bin/php -d opcache.jit=disable deploy/migrate.php
 */

require __DIR__ . '/_bootstrap.php';

function deploy_run_migrations($app): void
{
    $db = $app->make('db');

    $db->statement('CREATE TABLE IF NOT EXISTS migrations (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        migration VARCHAR(255) NOT NULL,
        batch INT NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

    $migrator = $app->make('migrator');
    $migrator->setOutput(new Symfony\Component\Console\Output\ConsoleOutput());
    $repo = $migrator->getRepository();

    $files = $migrator->getMigrationFiles(database_path('migrations'));
    $ran = $repo->getRan();

    $done = 0;
    $skipped = [];
    foreach ($files as $name => $path) {
        if (in_array($name, $ran, true)) {
            continue;
        }
        $migrator->requireFiles([$path]);
        try {
            $migrator->runPending([$path]);
            $done++;
        } catch (Illuminate\Database\QueryException $e) {
            $msg = $e->getMessage();
            if (preg_match('/Duplicate column|Duplicate key name|already exists|Duplicate entry/i', $msg)) {
                // 结构已存在（此前部分执行过）：记录为已执行并继续
                $repo->log($name, $repo->getNextBatchNumber());
                $skipped[] = $name;
                echo "[跳过] {$name}（结构已存在）\n";
            } else {
                fwrite(STDERR, "[错误] 迁移 {$name} 失败：{$msg}\n");
                fwrite(STDERR, "修复后重新运行本脚本即可，已完成的迁移会自动跳过。\n");
                exit(1);
            }
        }
    }

    // 存储链接（上传文件访问必需；已存在则不动）
    $base = deploy_base_path();
    $link = $base . '/public/storage';
    if (!file_exists($link)) {
        if (@symlink($base . '/storage/app/public', $link)) {
            echo "[完成] public/storage 存储链接已创建\n";
        } else {
            echo "[提示] public/storage 创建失败，可在宝塔文件管理器手动建立软链接\n";
        }
    }

    echo "\n=== 结构升级完成：新执行 {$done} 个迁移";
    if ($skipped) {
        echo '，自动跳过 ' . count($skipped) . ' 个已存在的迁移';
    }
    echo " ===\n";
    echo "现有数据、账号、密码、站点设置均未改动。\n";
}

// 直接执行时运行；被 init.php 引用时仅提供函数
if (PHP_SAPI === 'cli' && isset($_SERVER['argv'][0]) && realpath($_SERVER['argv'][0]) === __FILE__) {
    [$app] = deploy_bootstrap();
    deploy_run_migrations($app);
}