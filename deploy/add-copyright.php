<?php
/**
 * 版权署名批量添加工具（幂等：已含署名的文件自动跳过）
 * 用法：php deploy/add-copyright.php
 * 范围：项目自有源码（app/config/database/deploy/lang/public/resources/routes/tests 及根目录脚本/文档），
 *       排除 vendor、node_modules、storage、bootstrap/cache、编译产物与二进制/JSON 等无法加注释的文件。
 */

$root = dirname(__DIR__);

$line1 = '版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top';
$line2 = '商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。';
$marker = 'XTZDDJ';

$excludeDirs = ['vendor', 'node_modules', 'storage', '.git', 'cache', 'build', 'assets', 'uploads', 'covers', 'dist', '.idea', '.vscode'];
$skipExt = ['json', 'lock', 'xml', 'svg', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'ico', 'zip', 'pdf', 'mp4', 'mp3', 'woff', 'woff2', 'ttf', 'eot', 'map', 'sqlite', 'db', 'bak', 'log', 'env', 'example'];

$blockComment = "/*\n * {$line1}\n * {$line2}\n */\n";
$hashComment = "# {$line1}\n# {$line2}\n";
$htmlComment = "<!--\n  {$line1}\n  {$line2}\n-->\n";
$bladeComment = "{{--\n  {$line1}\n  {$line2}\n--}}\n";

$stats = ['modified' => 0, 'skipped_has' => 0, 'skipped_type' => 0];

$iter = new RecursiveIteratorIterator(
    new RecursiveCallbackFilterIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        function ($current) use ($excludeDirs) {
            if ($current->isDir()) {
                return !in_array($current->getFilename(), $excludeDirs, true);
            }
            return true;
        }
    )
);

foreach ($iter as $file) {
    if (!$file->isFile()) continue;
    $path = $file->getPathname();
    $ext = strtolower($file->getExtension());
    $name = $file->getFilename();

    if (in_array($ext, $skipExt, true) || str_starts_with($name, '.env')) {
        $stats['skipped_type']++;
        continue;
    }

    $content = @file_get_contents($path);
    if ($content === false || $content === '') { $stats['skipped_type']++; continue; }
    if (str_contains($content, $marker)) { $stats['skipped_has']++; continue; }
    if (!mb_check_encoding($content, 'UTF-8')) { $stats['skipped_type']++; continue; }

    $new = null;
    if (str_ends_with($name, '.blade.php')) {
        $new = $bladeComment . $content;
    } elseif ($ext === 'php') {
        $pos = strpos($content, '<?php');
        if ($pos === false) { $stats['skipped_type']++; continue; }
        $insertAt = $pos + 5;
        $new = substr($content, 0, $insertAt) . "\n" . $blockComment . substr($content, $insertAt);
    } elseif (in_array($ext, ['js', 'ts', 'cs', 'go', 'css', 'scss', 'less', 'java', 'swift', 'kt'], true)) {
        $new = $blockComment . $content;
    } elseif (in_array($ext, ['py', 'sh', 'ps1', 'yml', 'yaml', 'rb', 'pl'], true)) {
        if (str_starts_with($content, '#!')) {
            $nl = strpos($content, "\n");
            $new = substr($content, 0, $nl + 1) . $hashComment . substr($content, $nl + 1);
        } else {
            $new = $hashComment . $content;
        }
    } elseif (in_array($ext, ['md', 'html', 'htm', 'vue'], true)) {
        $new = $htmlComment . $content;
    } else {
        $stats['skipped_type']++;
        continue;
    }

    file_put_contents($path, $new);
    $stats['modified']++;
}

echo "完成：新增署名 {$stats['modified']} 个文件；已有署名跳过 {$stats['skipped_has']}；类型不适用跳过 {$stats['skipped_type']}\n";