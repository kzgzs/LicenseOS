<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


/**
 * 发布后台界面资产（一条命令完成原来 8.1 + 8.2 + 8.3 三步）
 *  - 发布 Filament 全部 CSS/JS/字体到 public/
 *  - 自动修正资产文件名（Livewire 登录依赖）
 *  - 发布 Livewire JS
 * 不依赖 artisan，任何环境可用。升级代码后必须重新执行。
 *
 * 用法：/www/server/php/83/bin/php deploy/assets.php
 */

$base = dirname(__DIR__);
$vendorFilament = $base . '/vendor/filament';
if (!is_dir($vendorFilament)) {
    fwrite(STDERR, "[错误] 缺少 vendor/filament，请先完成第五章 Composer 安装。\n");
    exit(1);
}

$counts = ['js' => 0, 'css' => 0, 'fonts' => 0];

// 1) Filament 各包 dist → public/{js,css,fonts}/filament/{包名}
foreach (glob($vendorFilament . '/*/dist', GLOB_ONLYDIR) as $dist) {
    $package = basename(dirname($dist));
    $distNorm = str_replace('\\', '/', $dist);
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dist, RecursiveDirectoryIterator::SKIP_DOTS)
    );
    foreach ($iterator as $file) {
        if (!$file->isFile()) {
            continue;
        }
        $ext = strtolower($file->getExtension());
        if ($ext === 'js') {
            $targetBase = $base . '/public/js/filament/' . $package;
        } elseif ($ext === 'css') {
            $targetBase = $base . '/public/css/filament/' . $package;
        } elseif (in_array($ext, ['woff', 'woff2', 'ttf', 'otf'], true)) {
            $targetBase = $base . '/public/fonts/filament/' . $package;
            $ext = 'fonts';
        } else {
            continue;
        }
        $relative = substr(str_replace('\\', '/', $file->getPathname()), strlen($distNorm) + 1);
        $target = $targetBase . '/' . $relative;
        @mkdir(dirname($target), 0755, true);
        if (copy($file->getPathname(), $target)) {
            $counts[$ext]++;
        }
    }
}
echo "Filament 发布：{$counts['js']} 个 JS + {$counts['css']} 个 CSS + {$counts['fonts']} 个字体\n";

// 2) 文件名修正（注册器按 support.js/app.js 等名称加载）
$js = $base . '/public/js/filament';
$css = $base . '/public/css/filament';
$map = [
    "$js/support/index.js" => "$js/support/support.js",
    "$js/filament/index.js" => "$js/filament/app.js",
    "$js/notifications/index.js" => "$js/notifications/notifications.js",
    "$js/forms/index.js" => "$js/forms/forms.js",
    "$js/tables/index.js" => "$js/tables/tables.js",
    "$css/support/index.css" => "$css/support/support.css",
    "$css/filament/theme.css" => "$css/filament/app.css",
    "$css/forms/index.css" => "$css/forms/forms.css",
];
foreach ($map as $src => $dst) {
    if (file_exists($src) && !file_exists($dst)) {
        copy($src, $dst);
        echo '文件名修正：' . basename($dst) . "\n";
    }
}

// 3) Livewire（后台表单交互核心，缺失会导致登录按钮无反应）
$livewireSrc = $base . '/vendor/livewire/livewire/dist';
$livewireDst = $base . '/public/vendor/livewire';
if (is_dir($livewireSrc)) {
    @mkdir($livewireDst, 0755, true);
    $n = 0;
    $srcNorm = str_replace('\\', '/', $livewireSrc);
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($livewireSrc, RecursiveDirectoryIterator::SKIP_DOTS)
    );
    foreach ($iterator as $file) {
        if (!$file->isFile()) {
            continue;
        }
        $relative = substr(str_replace('\\', '/', $file->getPathname()), strlen($srcNorm) + 1);
        $target = $livewireDst . '/' . $relative;
        @mkdir(dirname($target), 0755, true);
        if (copy($file->getPathname(), $target)) {
            $n++;
        }
    }
    echo "Livewire 发布：{$n} 个文件\n";
} else {
    echo "[提示] 未找到 livewire dist（若 Composer 安装完整则不应出现）\n";
}

echo "=== 资产发布完成 ===\n";