<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Services;

use Illuminate\Support\Facades\Storage;
use ZipArchive;

/**
 * 产品封面自动提取：从 zip 内按约定位置提取横幅/图标/截图作为产品封面。
 * WP 包遵循官方 assets 目录约定；其它类型按 cover/banner/icon/screenshot 约定。
 */
class ProductAssetExtractorService
{
    private const MAX_BYTES = 2097152; // 2MB

    /**
     * @return array{path: string, url: string}|null
     */
    public function extractCover(string $zipPath, string $type): ?array
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            return null;
        }

        try {
            $names = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $n = $zip->getNameIndex($i);
                if ($n !== false && !str_ends_with($n, '/')) {
                    $names[] = $n;
                }
            }

            $exts = ['png', 'jpg', 'jpeg', 'webp'];
            $candidates = [];

            if (in_array($type, ['wp_plugin', 'wp_theme'], true)) {
                // WP 官方约定：assets/banner-772x250、banner-1544x500、icon-256x250、screenshot-1
                foreach (['banner-772x250', 'banner-1544x500', 'icon-256x256', 'icon-128x128', 'screenshot-1'] as $stem) {
                    foreach ($exts as $e) {
                        $candidates[] = 'assets/' . $stem . '.' . $e;
                    }
                }
            }
            foreach (['cover', 'banner', 'icon', 'screenshot-1', 'screenshot'] as $stem) {
                foreach ($exts as $e) {
                    $candidates[] = $stem . '.' . $e;
                    $candidates[] = 'assets/' . $stem . '.' . $e;
                }
            }

            foreach ($candidates as $cand) {
                foreach ($names as $n) {
                    $ln = strtolower($n);
                    // 允许根目录、插件主文件夹或 assets 子目录（最多两层）
                    if ($ln === $cand || (substr_count($n, '/') <= 2 && str_ends_with($ln, '/' . $cand))) {
                        $stat = $zip->statName($n);
                        $size = $stat['size'] ?? 0;
                        if ($size <= 0 || $size > self::MAX_BYTES) {
                            continue;
                        }
                        $content = $zip->getFromName($n);
                        if ($content === false) {
                            continue;
                        }
                        $ext = strtolower(pathinfo($n, PATHINFO_EXTENSION));
                        $path = 'covers/auto/' . uniqid('auto_', true) . '.' . $ext;
                        Storage::disk('public')->put($path, $content);
                        return ['path' => $path, 'url' => asset('storage/' . $path)];
                    }
                }
            }
            return null;
        } finally {
            $zip->close();
        }
    }
}