<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Services;

use App\Models\Product;
use ZipArchive;

/**
 * 产品类型自动识别：上传 zip 后按包内特征判定产品类型。
 * 优先级：licenseos.json 清单声明 > WP 头部 > 各技术栈特征文件 > 内容特征 > 兜底。
 */
class ProductTypeDetectorService
{
    /**
     * @return array{type: string, reason: string, manifest: array|null}
     */
    public function detect(string $zipPath): array
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            return ['type' => 'other', 'reason' => '无法打开 ZIP', 'manifest' => null];
        }

        try {
            $names = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $n = $zip->getNameIndex($i);
                if ($n !== false && !str_ends_with($n, '/')) {
                    $names[] = $n;
                }
            }
            $lower = array_map('strtolower', $names);
            $base = array_map('basename', $lower);

            $has = function (string ...$candidates) use ($base, $lower): bool {
                foreach ($candidates as $c) {
                    if (in_array($c, $base, true)) return true;
                    foreach ($lower as $n) if (str_ends_with($n, '/' . $c)) return true;
                }
                return false;
            };
            $suffix = function (string ...$exts) use ($lower): bool {
                foreach ($lower as $n) foreach ($exts as $e) if (str_ends_with($n, $e)) return true;
                return false;
            };
            $read = function (string $needle) use ($zip, $names): ?string {
                foreach ($names as $n) {
                    if (strtolower(basename($n)) === $needle) {
                        $c = $zip->getFromName($n);
                        return $c === false ? null : $c;
                    }
                }
                return null;
            };

            // 1) licenseos.json 清单声明（根目录或一级子目录）
            $manifest = null;
            foreach ($names as $n) {
                if (strtolower(basename($n)) === 'licenseos.json' && substr_count($n, '/') <= 1) {
                    $j = json_decode((string) $zip->getFromName($n), true);
                    if (is_array($j)) { $manifest = $j; break; }
                }
            }
            if ($manifest && !empty($manifest['type']) && array_key_exists($manifest['type'], Product::TYPES)) {
                return ['type' => $manifest['type'], 'reason' => 'licenseos.json 清单声明', 'manifest' => $manifest];
            }

            // 2) WordPress 插件 / 主题
            foreach ($names as $n) {
                if (!str_ends_with(strtolower($n), '.php')) continue;
                $stat = $zip->statName($n);
                $size = $stat['size'] ?? 0;
                if ($size <= 0) continue;
                $stream = $zip->getStream($n);
                if ($stream === false) continue;
                $header = fread($stream, min($size, 8192));
                fclose($stream);
                if ($header && preg_match('/Plugin\s*Name\s*:/i', $header)) {
                    return ['type' => 'wp_plugin', 'reason' => '检测到 Plugin Name 插件头部', 'manifest' => $manifest];
                }
            }
            $style = $read('style.css');
            if ($style && preg_match('/Theme\s*Name\s*:/i', $style)) {
                return ['type' => 'wp_theme', 'reason' => '检测到 style.css 主题头部', 'manifest' => $manifest];
            }

            // 3) 浏览器扩展 / Figma / Shopify
            $mj = $read('manifest.json');
            if ($mj) {
                $m = json_decode($mj, true);
                if (is_array($m)) {
                    if (isset($m['manifest_version']) && (isset($m['background']) || isset($m['content_scripts']) || isset($m['action']) || isset($m['browser_action']))) {
                        return ['type' => 'chrome_extension', 'reason' => '检测到 Chrome 扩展 manifest.json', 'manifest' => $manifest];
                    }
                    if (isset($m['editorType']) || isset($m['figma']) || (isset($m['api']) && str_contains($mj, 'figma'))) {
                        return ['type' => 'figma_plugin', 'reason' => '检测到 Figma 插件 manifest.json', 'manifest' => $manifest];
                    }
                }
            }
            if ($has('shopify.app.toml') || $suffix('shopify.extension.toml')) {
                return ['type' => 'shopify_app', 'reason' => '检测到 Shopify 应用配置', 'manifest' => $manifest];
            }

            // 4) 移动端
            if ($has('androidmanifest.xml') || $suffix('build.gradle', 'build.gradle.kts')) {
                return ['type' => 'android_app', 'reason' => '检测到 Android 工程特征', 'manifest' => $manifest];
            }
            if ($suffix('.xcodeproj', '.swift') || $has('info.plist')) {
                return ['type' => 'ios_app', 'reason' => '检测到 iOS 工程特征', 'manifest' => $manifest];
            }

            // 5) 桌面 / 后端技术栈
            if ($suffix('.csproj', '.sln')) {
                return ['type' => 'desktop_app', 'reason' => '检测到 .NET 工程文件', 'manifest' => $manifest];
            }
            if ($has('go.mod')) {
                return ['type' => 'api_service', 'reason' => '检测到 Go 模块（go.mod）', 'manifest' => $manifest];
            }
            $composer = $read('composer.json');
            if ($composer) {
                if (str_contains($composer, 'laravel/framework')) {
                    return ['type' => 'laravel_package', 'reason' => '检测到 Laravel 依赖声明', 'manifest' => $manifest];
                }
                return ['type' => 'web_app', 'reason' => '检测到 PHP composer.json', 'manifest' => $manifest];
            }
            if ($has('package.json')) {
                return ['type' => 'web_app', 'reason' => '检测到 Node package.json', 'manifest' => $manifest];
            }
            if ($has('requirements.txt', 'pyproject.toml', 'setup.py') || $suffix('.py')) {
                return ['type' => 'script', 'reason' => '检测到 Python 工程特征', 'manifest' => $manifest];
            }

            // 6) 内容型
            if ($suffix('.epub', '.pdf') && !$suffix('.php', '.js', '.py', '.go', '.cs')) {
                return ['type' => 'ebook', 'reason' => '包内以 PDF/EPUB 文档为主', 'manifest' => $manifest];
            }
            if ($suffix('.mp4', '.mov', '.m3u8', '.webm')) {
                return ['type' => 'course', 'reason' => '包内含视频课程文件', 'manifest' => $manifest];
            }
            if ($has('index.html', 'index.htm') && !$suffix('.php')) {
                return ['type' => 'template', 'reason' => '检测到静态 HTML 模板', 'manifest' => $manifest];
            }
            if ($suffix('.php', '.js', '.ts', '.java', '.cs', '.go', '.py', '.rb', '.rs')) {
                return ['type' => 'source_code', 'reason' => '包内以源代码文件为主', 'manifest' => $manifest];
            }

            return ['type' => 'other', 'reason' => '未识别到明确特征，可手动选择类型', 'manifest' => $manifest];
        } finally {
            $zip->close();
        }
    }
}