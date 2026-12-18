<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Log;
use ZipArchive;

class LicenseProtectionInjector
{
    protected string $detectedPluginFile = '';

    /**
     * @var int|null 探测到的主文件索引 (ZIP 内)
     */
    protected ?int $mainPluginFileIndex = null;

    /**
     * @var string 探测到的父菜单 slug (e.g., 'options-general.php')
     */
    protected string $detectedParentSlug = '';

    /**
     * 向 WP 插件/主题 ZIP 中注入授权保护代码
     *
     * @param string $zipPath ZIP 文件的绝对路径（将被原地替换）
     * @param string $apiUrl LicenseOS API 地址
     * @param string $apiKey API 密钥
     * @param string $productSlug 产品 slug，用于存储完整性哈希
     * @param string $productType 产品类型：'wp_plugin' 或 'wp_theme'
     * @return bool 是否注入成功
     */
    public function inject(string $zipPath, string $apiUrl, string $apiKey, string $productSlug, string $productType = 'wp_plugin', string $version = '1.0.0'): bool
    {
        // Theme injection path
        if ($productType === 'wp_theme') {
            return $this->injectTheme($zipPath, $apiUrl, $apiKey, $productSlug);
        }

        // 非 WP 包全部走通用注入：按技术栈自动选择 SDK 与深层目录；
        // 内容型/移动端等无运行时配置块的类型走「配置 + 完整性清单」模式
        if ($productType !== 'wp_plugin') {
            return $this->injectGeneric($zipPath, $apiUrl, $apiKey, $productSlug, $productType, $version);
        }

        $zip = new ZipArchive();

        try {
            if ($zip->open($zipPath, ZipArchive::CREATE) !== true) {
                return false;
            }

            $mainIndex = $this->findMainPluginFile($zip);
            $this->mainPluginFileIndex = $mainIndex; // 记录主文件索引

            if ($mainIndex === null) {
                Log::warning('[inject] No main plugin file found', [
                    'zip' => basename($zipPath),
                    'numFiles' => $zip->numFiles,
                ]);
                return false;
            }

            // 计算插件目录前缀（如 "move-bottom-menu/" 或 ""）
            $entryName = $zip->getNameIndex($mainIndex);
            $pluginDir = '';
            if ($entryName) {
                $dir = dirname($entryName);
                $pluginDir = ($dir !== '.' && $dir !== '') ? $dir . '/' : '';
            }

            // 注入 SDK 文件（在 Integrity Guard 之前，因为 Guard 会检查 SDK 引用）
            $this->injectSdkFile($zip, $pluginDir);

            // 记录 SDK 文件哈希：运行时守卫据此监控 SDK 被改/被删
            // 注意：本次会话新增的 zip 条目无法立即读取，直接用 SDK 源文件内容计算
            $sdkEntry = $pluginDir . 'includes/licenseos/licenseos-sdk.php';
            $sdkContent = $zip->getFromName($sdkEntry);
            if ($sdkContent === false) {
                $sdkContent = (string) file_get_contents(base_path('app/SDK/WordPress/licenseos-sdk.php'));
            }
            $sdkHash = hash('sha256', $sdkContent);
            SiteSetting::set("sdk_hash_{$productSlug}", $sdkHash);

            $content = $zip->getFromIndex($mainIndex);

            if ($content === false) {
                return false;
            }

            // --- Auto-inject require_once for SDK file ---
            $content = $this->injectSdkRequireOnce($content);

            // Detect the plugin's admin menu slug + parent slug from ZIP PHP files
            $menuInfo = $this->detectAdminPageSlug($zip, $pluginDir);
            $adminPageSlug = $menuInfo['slug'] ?? null;
            if (!$adminPageSlug) {
                $adminPageSlug = $productSlug;
            }
            
            // Debug: Log detected admin page slug
            Log::info('[LicenseProtectionInjector] Admin page slug detection', [
                'detected_slug' => $adminPageSlug,
                'product_slug' => $productSlug,
            ]);

            // Detect plugin option prefix (e.g., mbm_, wpo_, etc.)
            try {
                $optionPrefix = $this->detectPluginOptionPrefix($zip);
            } catch (\Exception $e) {
                Log::warning('[inject] detectPluginOptionPrefix failed', ['error' => $e->getMessage()]);
                $optionPrefix = '';
            }
            
            if (!$optionPrefix || trim($optionPrefix) === '') {
                $optionPrefix = str_replace('-', '_', $productSlug);
            }
            
            // Debug: Log detected option prefix
            Log::info('[LicenseProtectionInjector] Option prefix detection', [
                'detected_prefix' => $optionPrefix,
                'product_slug_converted' => str_replace('-', '_', $productSlug),
            ]);

            $protectionCode = $this->generateProtectionCode($apiUrl, $apiKey, $productSlug, $adminPageSlug, $optionPrefix);

            // Append Integrity Guard to protection code
            $protectionCode = $this->appendIntegrityGuard($protectionCode, $apiUrl, $apiKey, $productSlug, $adminPageSlug, $optionPrefix, $sdkHash);

            // Generate complete initialization code
            $initCode = $this->generateInitCode($apiUrl, $apiKey, $productSlug, $optionPrefix, $adminPageSlug ?: $productSlug, $this->detectedPluginFile, $this->detectedParentSlug ?: 'admin.php');
            
            // Append init code to protection code
            $fullCode = $initCode . "\n" . $protectionCode;

            // Find injection point
            $injected = false;

            // Priority 1: after defined('ABSPATH') check
            if (!$injected && preg_match(
                '/(if\s*\(\s*!\s*defined\s*\(\s*[\'"]ABSPATH[\'"]\s*\)\s*\)\s*.*?;\s*\n)/s',
                $content,
                $match,
                PREG_OFFSET_CAPTURE
            )) {
                $pos = $match[0][1] + strlen($match[0][0]);
                $content = substr($content, 0, $pos) . "\n" . $fullCode . "\n" . substr($content, $pos);
                $injected = true;
            }

            // Priority 2: after Plugin Name: comment block closing */
            if (!$injected && preg_match(
                '/(\*\/\s*\n)/',
                $content,
                $match,
                PREG_OFFSET_CAPTURE
            )) {
                $pos = $match[0][1] + strlen($match[0][0]);
                $content = substr($content, 0, $pos) . "\n" . $fullCode . "\n" . substr($content, $pos);
                $injected = true;
            }

            // Priority 3: after <?php
            if (!$injected && preg_match(
                '/(<\?php\s*\n)/',
                $content,
                $match,
                PREG_OFFSET_CAPTURE
            )) {
                $pos = $match[0][1] + strlen($match[0][0]);
                $content = substr($content, 0, $pos) . "\n" . $fullCode . "\n" . substr($content, $pos);
                $injected = true;
            }

            if (!$injected) {
                return false;
            }

            $zip->addFromString($entryName, $content);

            // 在所有注入完成后，使用与运行时相同的正则提取代码块并计算哈希
            // 确保运行时 Integrity Guard 计算的哈希 === 服务器存储的预期哈希
            if ($productSlug && preg_match(
                '/\/\/ === LicenseOS License Protection ===.*\/\/ === End LicenseOS Integrity Guard ===/s',
                $content,
                $runtimeMatch
            )) {
                $finalHash = hash('sha256', $runtimeMatch[0]);
                $apiKeyHash = hash('sha256', $apiKey);
                SiteSetting::set("integrity_hash_{$productSlug}", $finalHash);
                SiteSetting::set("integrity_api_key_hash_{$productSlug}", $apiKeyHash);
            }

            Log::info('[LicenseProtectionInjector] Main file protection code injected & SDK file injected & require_once injected', [
                'zip'         => basename($zipPath),
                'plugin_file' => $entryName,
                'sdk_file'    => $pluginDir . 'includes/licenseos/licenseos-sdk.php',
                'api_url'     => $apiUrl,
            ]);

            // 已完整注入 LicenseOS（包含所有模块）
            if (str_contains($content, '// === LicenseOS License Protection ===') &&
                str_contains($content, '// === LicenseOS Integrity Guard ===') &&
                str_contains($content, '// === LicenseOS SDK Auto-Loader ===')) {
                Log::info('[LicenseProtectionInjector] Already fully injected with all modules');
                
                // --- 即使主文件已注入，仍需确保二级文件也注入了交叉验证 ---
                $mainFileName = basename($entryName);
                $secondaryTargets = $this->findSecondaryFiles($zip, $mainFileName);
                
                foreach ($secondaryTargets as $secIndex) {
                    $secEntryName = $zip->getNameIndex($secIndex);
                    $secContent = $zip->getFromIndex($secIndex);
                    
                    if ($secContent === false) continue;
                    
                    // 已注入则跳过
                    if (str_contains($secContent, 'LicenseOS Cross-Integrity Check')) {
                        continue;
                    }
                    
                    $guardCode = $this->generateSecondaryGuard($mainFileName);
                    
                    // 注入到闭合标签之前（如果有的话），否则追加到文件末尾
                    $closeTag = strrpos($secContent, '?' . '>');
                    if ($closeTag !== false) {
                        $secContent = substr($secContent, 0, $closeTag) . "\n" . $guardCode . "\n" . substr($secContent, $closeTag);
                    } else {
                        $secContent .= "\n" . $guardCode;
                    }
                    
                    $zip->addFromString($secEntryName, $secContent);
                    
                    Log::info('[LicenseProtectionInjector] Secondary cross-validation code injected (already fully injected path)', [
                        'zip'            => basename($zipPath),
                        'secondary_file' => $secEntryName,
                    ]);
                }
                
                return true;
            }

            // --- 二级文件交叉验证注入 ---
            $mainFileName = basename($entryName);
            $secondaryTargets = $this->findSecondaryFiles($zip, $mainFileName);
            $secondaryInjected = 0;
            
            // Debug: Log secondary targets found
            Log::info('[LicenseProtectionInjector] Secondary injection debug', [
                'main_file' => $mainFileName,
                'secondary_targets_count' => count($secondaryTargets),
                'secondary_target_names' => array_map(fn($idx) => $zip->getNameIndex($idx), $secondaryTargets),
            ]);

            foreach ($secondaryTargets as $secIndex) {
                $secEntryName = $zip->getNameIndex($secIndex);
                $secContent = $zip->getFromIndex($secIndex);

                if ($secContent === false) {
                    continue;
                }

                // 已注入则跳过
                if (str_contains($secContent, 'LicenseOS Cross-Integrity Check')) {
                    $secondaryInjected++;
                    continue;
                }

                $guardCode = $this->generateSecondaryGuard($mainFileName);

                // 注入到闭合标签之前（如果有的话），否则追加到文件末尾
                $closeTag = strrpos($secContent, '?' . '>');
                if ($closeTag !== false) {
                    $secContent = substr($secContent, 0, $closeTag) . "\n" . $guardCode . "\n" . substr($secContent, $closeTag);
                } else {
                    $secContent .= "\n" . $guardCode;
                }

                $zip->addFromString($secEntryName, $secContent);
                $secondaryInjected++;

                Log::info('[LicenseProtectionInjector] Secondary cross-validation code injected', [
                    'zip'            => basename($zipPath),
                    'secondary_file' => $secEntryName,
                ]);
            }

            // 标记全局注入开关
            SiteSetting::set('injection_enabled', '1');

            Log::info('[LicenseProtectionInjector] Successfully injected all modules including secondary checks');

            return true;
        } finally {
            $zip->close();
        }
    }

    /**
     * Inject LicenseOS protection into a WordPress theme ZIP.
     *
     * Follows the same pattern as inject() for plugins:
     * open ZIP → find main file → inject SDK → generate code → write back → close.
     *
     * @param string $zipPath ZIP file path (modified in-place)
     * @param string $apiUrl API URL
     * @param string $apiKey API key
     * @param string $productSlug Product slug
     * @return bool Whether injection succeeded
     */
    protected function injectTheme(string $zipPath, string $apiUrl, string $apiKey, string $productSlug): bool
    {
        $zip = new ZipArchive();

        try {
            if ($zip->open($zipPath, ZipArchive::CREATE) !== true) {
                return false;
            }

            $functionsPhpIndex = $this->findThemeMainFile($zip);

            if ($functionsPhpIndex === null) {
                Log::warning('[LicenseProtectionInjector] Theme main file (functions.php) not found', [
                    'zip' => basename($zipPath),
                ]);
                return false;
            }

            $entryName = $zip->getNameIndex($functionsPhpIndex);
            $themeDir = '';
            if ($entryName) {
                $dir = dirname($entryName);
                $themeDir = ($dir !== '.' && $dir !== '') ? $dir . '/' : '';
            }

            // Inject SDK file
            $this->injectSdkFile($zip, $themeDir);

            // 记录 SDK 文件哈希：运行时守卫据此监控 SDK 被改/被删
            // 注意：本次会话新增的 zip 条目无法立即读取，直接用 SDK 源文件内容计算
            $sdkEntry = $themeDir . 'includes/licenseos/licenseos-sdk.php';
            $sdkContent = $zip->getFromName($sdkEntry);
            if ($sdkContent === false) {
                $sdkContent = (string) file_get_contents(base_path('app/SDK/WordPress/licenseos-sdk.php'));
            }
            $sdkHash = hash('sha256', $sdkContent);
            SiteSetting::set("sdk_hash_{$productSlug}", $sdkHash);

            $content = $zip->getFromIndex($functionsPhpIndex);

            if ($content === false) {
                return false;
            }

            // Auto-inject require_once for SDK file
            $content = $this->injectSdkRequireOnce($content);

            // Detect admin page slug and option prefix
            $menuInfo = $this->detectAdminPageSlug($zip, $themeDir);
            $adminPageSlug = $menuInfo['slug'] ?? null;
            if (!$adminPageSlug) {
                $adminPageSlug = $productSlug;
            }

            try {
                $optionPrefix = $this->detectPluginOptionPrefix($zip);
            } catch (\Exception $e) {
                Log::warning('[injectTheme] detectPluginOptionPrefix failed', ['error' => $e->getMessage()]);
                $optionPrefix = '';
            }

            if (!$optionPrefix || trim($optionPrefix) === '') {
                $optionPrefix = str_replace('-', '_', $productSlug);
            }

            Log::info('[LicenseProtectionInjector] Theme injection debug', [
                'theme_dir'    => $themeDir,
                'admin_slug'   => $adminPageSlug,
                'option_prefix' => $optionPrefix,
                'product_slug' => $productSlug,
            ]);

            // Generate theme-specific initialization code
            $initCode = $this->generateThemeInitCode($apiUrl, $apiKey, $productSlug, $optionPrefix, $adminPageSlug);

            // Generate protection + integrity guard code
            $protectionCode = $this->generateProtectionCode($apiUrl, $apiKey, $productSlug, $adminPageSlug, $optionPrefix);
            $protectionCode = $this->appendIntegrityGuard($protectionCode, $apiUrl, $apiKey, $productSlug, $adminPageSlug, $optionPrefix, $sdkHash);

            $fullCode = $initCode . "\n" . $protectionCode;

            // Find injection point in functions.php
            $injected = false;

            // Priority 1: after defined('ABSPATH') check
            if (!$injected && preg_match(
                '/(if\s*\(\s*!\s*defined\s*\(\s*[\'"]ABSPATH[\'"]\s*\)\s*\)\s*.*?;\s*\n)/s',
                $content,
                $match,
                PREG_OFFSET_CAPTURE
            )) {
                $pos = $match[0][1] + strlen($match[0][0]);
                $content = substr($content, 0, $pos) . "\n" . $fullCode . "\n" . substr($content, $pos);
                $injected = true;
            }

            // Priority 2: after Theme Name: comment block closing */
            if (!$injected && preg_match(
                '/(\*\/\s*\n)/',
                $content,
                $match,
                PREG_OFFSET_CAPTURE
            )) {
                $pos = $match[0][1] + strlen($match[0][0]);
                $content = substr($content, 0, $pos) . "\n" . $fullCode . "\n" . substr($content, $pos);
                $injected = true;
            }

            // Priority 3: after <?php
            if (!$injected && preg_match(
                '/(<\?php\s*\n)/',
                $content,
                $match,
                PREG_OFFSET_CAPTURE
            )) {
                $pos = $match[0][1] + strlen($match[0][0]);
                $content = substr($content, 0, $pos) . "\n" . $fullCode . "\n" . substr($content, $pos);
                $injected = true;
            }

            if (!$injected) {
                return false;
            }

            $zip->addFromString($entryName, $content);

            // Compute integrity hash
            if ($productSlug && preg_match(
                '/\/\/ === LicenseOS License Protection ===.*\/\/ === End LicenseOS Integrity Guard ===/s',
                $content,
                $runtimeMatch
            )) {
                $finalHash = hash('sha256', $runtimeMatch[0]);
                $apiKeyHash = hash('sha256', $apiKey);
                SiteSetting::set("integrity_hash_{$productSlug}", $finalHash);
                SiteSetting::set("integrity_api_key_hash_{$productSlug}", $apiKeyHash);
            }

            Log::info('[LicenseProtectionInjector] Theme protection code injected & SDK file injected', [
                'zip'           => basename($zipPath),
                'theme_file'    => $entryName,
                'sdk_file'      => $themeDir . 'includes/licenseos/licenseos-sdk.php',
                'api_url'       => $apiUrl,
            ]);

            // Secondary files cross-validation
            $mainFileName = basename($entryName);
            $secondaryTargets = $this->findSecondaryFiles($zip, $mainFileName);

            foreach ($secondaryTargets as $secIndex) {
                $secEntryName = $zip->getNameIndex($secIndex);
                $secContent = $zip->getFromIndex($secIndex);

                if ($secContent === false) continue;

                if (str_contains($secContent, 'LicenseOS Cross-Integrity Check')) {
                    continue;
                }

                $guardCode = $this->generateSecondaryGuard($mainFileName);

                $closeTag = strrpos($secContent, '?' . '>');
                if ($closeTag !== false) {
                    $secContent = substr($secContent, 0, $closeTag) . "\n" . $guardCode . "\n" . substr($secContent, $closeTag);
                } else {
                    $secContent .= "\n" . $guardCode;
                }

                $zip->addFromString($secEntryName, $secContent);

                Log::info('[LicenseProtectionInjector] Theme secondary cross-validation code injected', [
                    'zip'            => basename($zipPath),
                    'secondary_file' => $secEntryName,
                ]);
            }

            SiteSetting::set('injection_enabled', '1');

            Log::info('[LicenseProtectionInjector] Theme injection completed successfully');

            return true;
        } finally {
            $zip->close();
        }
    }

    /**
     * Find the main theme file (functions.php) in a theme ZIP.
     * Returns the index of functions.php or null.
     *
     * @param ZipArchive $zip ZIP instance
     * @return int|null Index of functions.php, or null if not found
     */
    protected function findThemeMainFile(ZipArchive $zip): ?int
    {
        $themeDir = '';
        $functionsPhpIndex = null;
        $styleCssFound = false;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (!$name) continue;

            // Determine theme directory (first directory in ZIP)
            $parts = explode('/', $name);
            if (count($parts) > 1 && empty($themeDir)) {
                $themeDir = $parts[0] . '/';
            }

            // Check for style.css (theme identifier)
            if (!$styleCssFound && preg_match('#^' . preg_quote($themeDir, '#') . 'style\.css$#', $name)) {
                $styleContent = $zip->getFromIndex($i);
                if ($styleContent && preg_match('/Theme\s*Name\s*:/i', $styleContent)) {
                    $styleCssFound = true;
                }
            }

            // Check for functions.php
            if ($functionsPhpIndex === null && preg_match('#^' . preg_quote($themeDir, '#') . 'functions\.php$#', $name)) {
                $functionsPhpIndex = $i;
            }
        }

        // Theme must have both style.css (with Theme Name) and functions.php
        if ($styleCssFound && $functionsPhpIndex !== null) {
            return $functionsPhpIndex;
        }

        // Fallback: if we found functions.php in any directory
        if ($functionsPhpIndex !== null) {
            return $functionsPhpIndex;
        }

        return null;
    }

    /**
     * Generate initialization code for WordPress themes.
     *
     * Uses LicenseOS::enableThemeAutoUpdate() and LicenseOS::enableThemeLicenseGate()
     * static methods from the SDK.
     *
     * @param string $apiUrl API URL
     * @param string $apiKey API key
     * @param string $productSlug Product slug
     * @param string $optionPrefix Option prefix
     * @param string $menuSlug Admin page slug
     * @return string PHP code block
     */
    private function generateThemeInitCode(string $apiUrl, string $apiKey, string $productSlug, string $optionPrefix, string $menuSlug): string
    {
        $optionName = $optionPrefix . 'license_key';
        $statusName = $optionPrefix . 'license_status';
        $funcPrefix = str_replace('-', '_', rtrim($optionPrefix, '_'));
        $themeName = ucwords(str_replace(['-', '_'], ' ', $productSlug));

        return <<<PHP
// === LicenseOS Initialization Code ===
if (!defined('LICENSEOS_API_URL')) {
    define('LICENSEOS_API_URL', '{$apiUrl}');
}
if (!defined('LICENSEOS_API_KEY')) {
    define('LICENSEOS_API_KEY', '{$apiKey}');
}
if (!defined('LICENSEOS_PRODUCT_SLUG')) {
    define('LICENSEOS_PRODUCT_SLUG', '{$productSlug}');
}

add_action('after_setup_theme', function () {
    if (!class_exists('LicenseOS')) return;

    LicenseOS::init(
        LICENSEOS_API_URL,
        LICENSEOS_API_KEY,
        get_template_directory()
    );

    \$license_key = get_option('{$optionName}', '');
    if (\$license_key) {
        LicenseOS::enableThemeAutoUpdate('{$productSlug}', \$license_key);
    }

    LicenseOS::enableThemeLicenseGate([
        'theme_dir'    => '{$productSlug}',
        'slug'         => '{$menuSlug}',
        'name'         => '{$themeName}',
        'option_key'   => '{$optionName}',
        'status_key'   => '{$statusName}',
    ]);
});

function {$funcPrefix}_activate_license(\$license_key) {
    if (!class_exists('LicenseOS')) return false;
    \$result = LicenseOS::activate(
        \$license_key,
        \$_SERVER['HTTP_HOST'],
        '{$productSlug}'
    );

    if ((\$result['status'] ?? '') === 'success') {
        update_option('{$optionName}', \$license_key);
        update_option('{$statusName}', 'valid');
        LicenseOS::enableThemeAutoUpdate('{$productSlug}', \$license_key);
        return true;
    }

    return false;
}

function {$funcPrefix}_check_license() {
    if (!class_exists('LicenseOS')) return false;
    \$key = get_option('{$optionName}');
    if (!\$key) return false;

    \$result = LicenseOS::check(\$key);
    \$is_valid = (\$result['status'] ?? '') === 'valid';
    update_option('{$statusName}', \$is_valid ? 'valid' : 'invalid');
    return \$is_valid;
}

function {$funcPrefix}_deactivate_license() {
    if (!class_exists('LicenseOS')) return false;
    \$license_key = get_option('{$optionName}');
    if (!\$license_key) return true;

    \$response = wp_remote_post(
        LICENSEOS_API_URL . '/license/deactivate',
        [
            'body' => [
                'license_key' => \$license_key,
                'domain'      => \$_SERVER['HTTP_HOST'],
            ],
            'headers' => [
                'X-API-KEY' => LICENSEOS_API_KEY,
            ],
            'timeout' => 15,
        ]
    );

    if (!is_wp_error(\$response)) {
        \$result = json_decode(wp_remote_retrieve_body(\$response), true);
        if ((\$result['status'] ?? '') === 'success') {
            delete_option('{$optionName}');
            delete_option('{$statusName}');
            return true;
        }
    }

    return false;
}
// === End LicenseOS Initialization Code ===
PHP;
    }

    /**
     * 从 WP 插件 ZIP 中移除已注入的授权保护代码
     *
     * @param string $zipPath ZIP 文件的绝对路径（将被原地替换）
     * @return bool 是否移除成功（文件未注入过也返回 true）
     */
    /** 非 WP 包注入：写入 license-os/config.json（授权 API 配置）+ manifest.json（原文件逐文件 SHA256）+ README；一键还原即整目录删除。 */
    protected function injectGeneric(string $zipPath, string $apiUrl, string $apiKey, string $productSlug, string $productType, string $version = '1.0.0'): bool
    {
        $zip = new ZipArchive();
        try {
            if ($zip->open($zipPath, ZipArchive::CREATE) !== true) {
                return false;
            }
            // 清理历史遗留的专用目录（新机制不允许 license-os/ 这类暴露机制的目录）
            for ($i = $zip->numFiles - 1; $i >= 0; $i--) {
                $n = $zip->getNameIndex($i);
                if ($n !== false && str_starts_with($n, 'license-os/')) $zip->deleteName($n);
            }
            $names = [];
            $files = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if ($name === false || str_ends_with($name, '/')) continue;
                $names[] = $name;
                $content = $zip->getFromIndex($i);
                if ($content !== false) $files[$name] = hash('sha256', $content);
            }
            $sdk = $this->detectGenericSdk($zip);
            $warningDays = (int) SiteSetting::get('renew_warning_days', '7');
            $productUrl = url('/products/' . $productSlug);
            $cfg = [
                'api_url' => $apiUrl,
                'api_key' => $apiKey,
                'slug' => $productSlug,
                'product_url' => $productUrl,
                'warning_days' => $warningDays,
                'version' => $version,
                'injected_at' => now()->toIso8601String(),
            ];

            // 内容型 / 移动端助手模式：配置 + 逐文件完整性清单（不改任何原代码文件）
            if ($sdk === null || $sdk['lang'] === 'content') {
                $addedSdk = null;
                if ($sdk !== null) {
                    $sdkPath = $sdk['existing'] ?? $sdk['entry'];
                    if ($sdk['existing'] === null) {
                        $src = (string) @file_get_contents(base_path('app/SDK/' . $sdk['source']));
                        if ($src !== '') {
                            $zip->addFromString($sdkPath, $src);
                            $addedSdk = $sdkPath;
                        }
                    }
                    $cfg['sdk_path'] = $sdkPath;
                    $cfg['sdk_integration'] = 'manual';
                }
                $cfg['type'] = $productType;
                $cfg['mode'] = 'content';

                // 保留开发者原有 licenseos.json 元数据，配置键覆盖合并
                $originalManifest = null;
                $existingJson = $zip->getFromName('licenseos.json');
                if ($existingJson !== false) {
                    $originalManifest = $existingJson;
                    $decoded = json_decode($existingJson, true);
                    if (is_array($decoded)) {
                        $cfg = array_merge($decoded, $cfg);
                    }
                }
                $cfgJson = $this->configJson($cfg);

                $manifestFiles = [];
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $n = $zip->getNameIndex($i);
                    if ($n === false || str_ends_with($n, '/')) continue;
                    if (in_array($n, ['licenseos.json', 'licenseos-integrity.json', $addedSdk], true)) continue;
                    $cc = $zip->getFromName($n);
                    if ($cc !== false) $manifestFiles[$n] = hash('sha256', $cc);
                }
                $integrity = [
                    'files' => $manifestFiles,
                    'generated_at' => now()->toIso8601String(),
                    'added_sdk' => $addedSdk,
                    'original_manifest' => $originalManifest,
                ];
                $zip->addFromString('licenseos.json', $cfgJson);
                $zip->addFromString('licenseos-integrity.json', $this->configJson($integrity));
                SiteSetting::set("integrity_hash_{$productSlug}", hash('sha256', $cfgJson));
                SiteSetting::set("integrity_api_key_hash_{$productSlug}", hash('sha256', $apiKey));
                $zip->close();
                return true;
            }

            // 干净包已自带 SDK（保留原位置）→ 原地填配置；否则按栈补放深层目录
            $sdkPath = $sdk['existing'] ?? $sdk['entry'];
            $sdkContent = $sdk['existing'] !== null
                ? (string) $zip->getFromName($sdk['existing'])
                : (string) @file_get_contents(base_path('app/SDK/' . $sdk['source']));
            unset($files[$sdkPath]);
            $manifest = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $n = $zip->getNameIndex($i);
                if ($n === false || str_ends_with($n, '/') || $n === $sdkPath) continue;
                $cc = $zip->getFromIndex($i);
                if ($cc !== false) $manifest[$n] = hash('sha256', $cc);
            }
            $filled = $this->fillSdkConfig($sdkContent, $sdk['lang'], $cfg, $manifest);
            $zip->addFromString($sdkPath, $filled);
            // 防篡改/防删除：往既有主代码文件多处插入钩子（镜像 WP 主文件+副文件交叉守卫）
            // 钩子内嵌 SDK 期望哈希：SDK 被改/被删立即触发风控并关闭产品页面
            $this->insertGenericHooks($zip, $sdk['lang'], $sdkPath, $apiUrl, $apiKey, $productSlug, hash('sha256', $filled));
            // 平台侧哈希绑定：源码态 SDK 用文件哈希，编译态（.NET/Go）用配置块常量哈希
            $codeHash = in_array($sdk['lang'], ['net', 'go'], true)
                ? hash('sha256', $this->configJson($cfg))
                : hash('sha256', $filled);
            SiteSetting::set("integrity_hash_{$productSlug}", $codeHash);
            SiteSetting::set("integrity_api_key_hash_{$productSlug}", hash('sha256', $apiKey));
            $zip->close();
            return true;
        } catch (\Throwable $e) {
            Log::error('[injectGeneric] failed', ['error' => $e->getMessage()]);
            return false;
        }
    }

    private function configJson(array $cfg): string
    {
        return json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** 按语言生成配置块并替换 SDK 内 LICENSEOS-CONFIG 标记区（不新建任何目录） */
    private function fillSdkConfig(string $content, string $lang, array $cfg, array $manifest): string
    {
        $json = $this->configJson($cfg);
        $mjson = json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        switch ($lang) {
            case 'net':
                $block = "// LICENSEOS-CONFIG-BEGIN\n    public static class LicenseOSConfig\n    {\n        public const string ConfigJson = \"" . addslashes($json) . "\";\n        public const string ManifestJson = \"" . addslashes($mjson) . "\";\n    }\n    // LICENSEOS-CONFIG-END";
                break;
            case 'go':
                $block = "// LICENSEOS-CONFIG-BEGIN\nvar ConfigJSON = `" . $json . "`\nvar ManifestJSON = `" . $mjson . "`\n// LICENSEOS-CONFIG-END";
                break;
            case 'py':
                $block = "# LICENSEOS-CONFIG-BEGIN\nCONFIG_JSON = \"" . addslashes($json) . "\"\nMANIFEST_JSON = \"" . addslashes($mjson) . "\"\n# LICENSEOS-CONFIG-END";
                break;
            case 'js':
                $block = "// LICENSEOS-CONFIG-BEGIN\nconst LICENSEOS_CONFIG = " . $json . ";\nLICENSEOS_CONFIG.manifest = " . $mjson . ";\n// LICENSEOS-CONFIG-END";
                break;
            default: // php
                $block = "// LICENSEOS-CONFIG-BEGIN\n\$LICENSEOS_CONFIG = " . var_export(array_merge($cfg, ['manifest' => $manifest]), true) . ";\n// LICENSEOS-CONFIG-END";
                break;
        }
        $prefix = $lang === 'py' ? '#' : '//';
        $delim = $prefix === '#' ? '~' : '#';
        $pat = $delim . $prefix . ' LICENSEOS-CONFIG-BEGIN.*?' . $prefix . ' LICENSEOS-CONFIG-END' . $delim . 's';
        if (preg_match($pat, $content, $m, PREG_OFFSET_CAPTURE)) {
            return substr_replace($content, $block, $m[0][1], strlen($m[0][0]));
        }
        return $content;
    }

    /** 多处插入防篡改钩子：入口钩子 + 主逻辑守卫（删除/篡改即弹窗冻结） */
    private function insertGenericHooks(ZipArchive $zip, string $lang, string $sdkPath, string $apiUrl, string $apiKey, string $slug, string $sdkHash = ''): void
    {
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $n = $zip->getNameIndex($i);
            if ($n !== false && !str_ends_with($n, '/')) $names[] = $n;
        }
        $find = function (array $cands) use ($names): ?string {
            foreach ($cands as $c) foreach ($names as $n) if (strtolower($n) === strtolower($c)) return $n;
            foreach ($cands as $c) foreach ($names as $n) if (str_ends_with(strtolower($n), '/' . strtolower($c))) return $n;
            return null;
        };
        $put = function (string $name, string $content) use ($zip): void { $zip->addFromString($name, $content); };
        $hookOpen = '// === LicenseOS Hook ===';
        $hookClose = '// === End LicenseOS Hook ===';
        if ($lang === 'php') {
            $entry = $find(['index.php', 'public/index.php', 'app.php', 'main.php']);
            if ($entry !== null) {
                $rel = $this->relativePath($entry, $sdkPath);
                $gate = "\$__losSdk = __DIR__ . '/" . $rel . "';\n"
                    . "if (!is_file(\$__losSdk) || hash_file('sha256', \$__losSdk) !== '" . $sdkHash . "') {\n"
                    . "    define('LICENSEOS_TAMPERED', true);\n"
                    . "    \$__losCh = curl_init('" . $apiUrl . "/integrity/report');\n"
                    . "    curl_setopt_array(\$__losCh, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode(['domain' => \$_SERVER['HTTP_HOST'] ?? 'localhost', 'code_hash' => 'sdk-tampered', 'api_key_hash' => hash('sha256', '" . $apiKey . "'), 'product_slug' => '" . $slug . "', 'fingerprint' => md5(php_uname('n') . '|' . '" . $slug . "')]), CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5]);\n"
                    . "    @curl_exec(\$__losCh); curl_close(\$__losCh);\n"
                    . "    header('Content-Type: text/html; charset=utf-8');\n"
                    . "    echo '<!doctype html><html lang=\"zh-CN\"><head><meta charset=\"utf-8\"><title>安全警告</title></head><body style=\"font-family:system-ui,sans-serif;background:#111;color:#eee;display:flex;align-items:center;justify-content:center;height:100vh;margin:0\"><div style=\"max-width:560px;text-align:center\"><h1 style=\"color:#f87171\">安全警告</h1><p>授权组件（SDK）被修改或删除，本产品全部页面已关闭。破解、篡改授权代码属于侵权行为，平台已记录取证并永久作废本证书，情节严重者将依法追究法律责任。</p><p>请到平台重新下载完整产品包并重新安装。</p></div></body></html>';\n"
                    . "    exit;\n"
                    . "}\n";
                $hook = $hookOpen . "\n" . $gate . "if (is_file(__DIR__ . '/" . $rel . "')) { require_once __DIR__ . '/" . $rel . "'; }\nelse { define('LICENSEOS_SDK_MISSING', 1); \$ch = curl_init('" . $apiUrl . "/integrity/report'); curl_setopt_array(\$ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode(['domain' => \$_SERVER['HTTP_HOST'] ?? 'localhost', 'code_hash' => 'sdk-missing', 'api_key_hash' => hash('sha256', '" . $apiKey . "'), 'product_slug' => '" . $slug . "', 'fingerprint' => md5(php_uname('n') . '|' . '" . $slug . "')]), CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5]); @curl_exec(\$ch); curl_close(\$ch); }\n" . $hookClose . "\n";
                $c = (string) $zip->getFromName($entry);
                $put($entry, preg_replace('/^<\?php\s*/', '<?php ' . $hook, $c, 1) ?? $hook . $c);
            }
            // 副文件交叉守卫（多处防删除）
            $sec = 0;
            foreach ($names as $n) {
                if ($sec >= 2) break;
                if (!str_ends_with($n, '.php') || substr_count($n, '/') > 1 || $n === $entry || $n === $sdkPath) continue;
                if (!in_array(basename($n), ['config.php', 'common.php', 'init.php', 'functions.php', 'bootstrap.php'], true)) continue;
                $c = (string) $zip->getFromName($n);
                $put($n, $c . "\n" . $hookOpen . "\nif (function_exists('licenseos_webapp_integrity')) licenseos_webapp_integrity();\n" . $hookClose . "\n");
                $sec++;
            }
        } elseif ($lang === 'net') {
            $prog = $find(['Program.cs']);
            if ($prog !== null) {
                $c = (string) $zip->getFromName($prog);
                $hashLine = "if (!System.IO.File.Exists(\"" . $sdkPath . "\") || System.Convert.ToHexString(System.Security.Cryptography.SHA256.HashData(System.IO.File.ReadAllBytes(\"" . $sdkPath . "\"))).ToLowerInvariant() != \"" . $sdkHash . "\") { LicenseOS.LicenseOSMeta.Tampered = true; }\n";
                $region = str_contains($c, 'EquiLedger')
                    ? "// === LicenseOS Integrity Guard ===\n" . $hashLine . "_ = LicenseOS.IntegrityGuard.ReportAsync(EquiLedger.Engine.LicenseGate.Domain);\n_ = EquiLedger.Engine.RuntimeIntegrity.CheckAsync(LicenseOS.LicenseOSMeta.ApiUrl, LicenseOS.LicenseOSMeta.ApiKey, LicenseOS.LicenseOSMeta.Slug, EquiLedger.Engine.LicenseGate.Domain, \"\");\n// === End LicenseOS Integrity Guard ===\n"
                    : "// === LicenseOS Integrity Guard ===\n" . $hashLine . "_ = LicenseOS.IntegrityGuard.ReportAsync(\"\");\n// === End LicenseOS Integrity Guard ===\n";
                $c2 = preg_replace('/((?:app|host)\.Run\(\);)/', $region . '$1', $c, 1);
                $put($prog, $c2 ?? $c . "\n" . $region);
            }
            $guard = $find(['Guard.cs']);
            if ($guard !== null) {
                $c = (string) $zip->getFromName($guard);
                $region = "// === LicenseOS Guard ===\n        if (LicenseOS.LicenseOSMeta.Injected && string.IsNullOrEmpty(LicenseOS.LicenseOSConfig.ConfigJson))\n            throw new GuardException(\"LicenseInvalid\", \"授权组件被篡改或删除：请到平台重新下载完整包\");\n        // === End LicenseOS Guard ===\n";
                $c2 = preg_replace('/(public static async Task Validate\([^)]*\)\s*\{)/', '$1' . "\n" . $region, $c, 1);
                $put($guard, $c2 ?? $c);
            }
        } elseif ($lang === 'js') {
            $entry = $find(['server.js', 'index.js', 'app.js', 'main.js']);
            if ($entry !== null) {
                $rel = $this->relativePath($entry, $sdkPath);
                $req = str_starts_with($rel, '.') ? $rel : './' . $rel;
                $gate = "(function(){\nvar fs=require('fs'),path=require('path'),crypto=require('crypto');\nvar p=path.join(__dirname,'" . $rel . "');\nvar bad=false;\ntry{bad=!fs.existsSync(p)||crypto.createHash('sha256').update(fs.readFileSync(p)).digest('hex')!=='" . $sdkHash . "';}catch(e){bad=true;}\nif(bad){global.__LICENSEOS_TAMPERED__=true;try{fetch('" . $apiUrl . "/integrity/report',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({domain:require('os').hostname(),code_hash:'sdk-tampered',api_key_hash:crypto.createHash('sha256').update('" . $apiKey . "').digest('hex'),product_slug:'" . $slug . "',fingerprint:crypto.createHash('sha256').update(require('os').hostname()+'|'+'" . $slug . "').digest('hex')})}).catch(function(){});}catch(e){}}\n})();\n";
                $c = (string) $zip->getFromName($entry);
                $put($entry, $hookOpen . "\n" . $gate . "require('" . $req . "');\n" . $hookClose . "\n" . $c);
            }
        } elseif ($lang === 'go') {
            $entry = $find(['main.go']);
            if ($entry !== null) {
                $c = (string) $zip->getFromName($entry);
                // 深层 SDK 需要 import：从 go.mod 读模块名拼出导入路径
                $importPath = '';
                foreach ($names as $n) {
                    if (strtolower(basename($n)) === 'go.mod') {
                        $mod = (string) $zip->getFromName($n);
                        if (preg_match('/^module\s+(\S+)/m', $mod, $mm)) {
                            $sdkDir = trim(dirname($sdkPath), '/.');
                            $importPath = $mm[1] . ($sdkDir !== '' ? '/' . $sdkDir : '');
                        }
                        break;
                    }
                }
                if ($importPath !== '' && !str_contains($c, '"' . $importPath . '"')) {
                    $c = preg_replace('/^(package\s+\w+\s*\n)/m', '$1' . "\nimport \"" . $importPath . "\"\n", $c, 1) ?? $c;
                }
                $region = $hookOpen . "\n\tif !licenseos.VerifySDK(\"" . $sdkPath . "\", \"" . $sdkHash . "\") {\n\t\tlicenseos.Tampered = true\n\t}\n\tgo licenseos.Run()\n" . $hookClose . "\n";
                $c2 = preg_replace('/(func main\(\) \{)/', '$1' . "\n\t" . $region, $c, 1);
                $put($entry, $c2 ?? $c);
            }
        } elseif ($lang === 'py') {
            $entry = $find(['main.py', 'app.py', 'manage.py', 'wsgi.py']);
            if ($entry !== null) {
                $rel = $this->relativePath($entry, $sdkPath);
                $c = (string) $zip->getFromName($entry);
                $gate = "# === LicenseOS SDK Integrity ===\nimport hashlib as _los_h, os as _los_o, urllib.request as _los_u, json as _los_j, socket as _los_s\n_los_p = _los_o.path.join(_los_o.path.dirname(_los_o.path.abspath(__file__)), '" . $rel . "')\ntry:\n    _los_bad = (not _los_o.path.isfile(_los_p)) or _los_h.sha256(open(_los_p, 'rb').read()).hexdigest() != '" . $sdkHash . "'\nexcept OSError:\n    _los_bad = True\nif _los_bad:\n    _los_o.environ['LICENSEOS_TAMPERED'] = '1'\n    try:\n        _los_u.urlopen(_los_u.Request('" . $apiUrl . "/integrity/report', data=_los_j.dumps({'domain': 'localhost', 'code_hash': 'sdk-tampered', 'product_slug': '" . $slug . "', 'fingerprint': _los_h.sha256((_los_s.gethostname() + '|" . $slug . "').encode()).hexdigest()}).encode(), headers={'Content-Type': 'application/json'}), timeout=5).read()\n    except Exception:\n        pass\n# === End LicenseOS SDK Integrity ===\n";
                $hook = "# === LicenseOS Hook ===\nimport importlib.util as _los_il, os as _los_os\n_los_spec = _los_il.spec_from_file_location('licenseos_sdk', _los_os.path.join(_los_os.path.dirname(_los_os.path.abspath(__file__)), '" . $rel . "'))\n_los_mod = _los_il.module_from_spec(_los_spec)\n_los_spec.loader.exec_module(_los_mod)\n_los_mod.install()\n# === End LicenseOS Hook ===\n";
                $put($entry, $gate . $hook . $c);
            }
        }
    }

    /**
     * 非 WP 包按技术栈探测 SDK：优先干净包自带（保留原位置），否则按栈补放深层目录。
     * php/js/py/go/net 五栈支持配置块自动填实；android/ios/figma 放助手类（手动对接）；
     * 其余内容型返回 null，由 injectGeneric 走配置+清单模式。
     */
    protected function detectGenericSdk(ZipArchive $zip): ?array
    {
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $n = $zip->getNameIndex($i);
            if ($n !== false && !str_ends_with($n, '/')) $names[] = $n;
        }
        $hasSuffix = function (string ...$suffixes) use ($names): bool {
            foreach ($names as $n) foreach ($suffixes as $suffix) if (str_ends_with(strtolower($n), $suffix)) return true;
            return false;
        };
        $hasRoot = function (string $base) use ($names): bool {
            foreach ($names as $n) {
                $p = explode('/', $n);
                if (count($p) <= 2 && strtolower(basename($n)) === $base) return true;
            }
            return false;
        };
        $manifestJson = null;
        foreach ($names as $n) {
            if (strtolower(basename($n)) === 'manifest.json' && substr_count($n, '/') <= 1) {
                $j = json_decode((string) $zip->getFromName($n), true);
                if (is_array($j)) { $manifestJson = $j; break; }
            }
        }
        $isChrome = is_array($manifestJson) && isset($manifestJson['manifest_version'])
            && (isset($manifestJson['background']) || isset($manifestJson['content_scripts']) || isset($manifestJson['action']) || isset($manifestJson['browser_action']));
        $isFigma = is_array($manifestJson) && (isset($manifestJson['editorType']) || isset($manifestJson['figma']));

        $stacks = [
            ['lang' => 'net', 'base' => 'licenseoshelper.cs', 'source' => 'DotNet/LicenseOSHelper.cs', 'entry' => 'src/LicenseOS/LicenseOSHelper.cs', 'test' => fn() => $hasSuffix('.csproj') || $hasSuffix('.sln')],
            ['lang' => 'php', 'base' => 'licenseos-sdk.php', 'source' => 'Web App/licenseos-sdk.php', 'entry' => 'includes/licenseos/licenseos-sdk.php', 'test' => fn() => $hasRoot('composer.json')],
            ['lang' => 'go', 'base' => 'licenseos.go', 'source' => 'Go/licenseos.go', 'entry' => 'internal/licenseos/licenseos.go', 'test' => fn() => $hasRoot('go.mod')],
            ['lang' => 'js', 'base' => 'licenseos-sdk.js', 'source' => 'JavaScript/licenseos-sdk.js', 'entry' => 'lib/licenseos/licenseos-sdk.js', 'test' => fn() => $hasRoot('package.json') || $isChrome],
            ['lang' => 'py', 'base' => 'licenseos-sdk.py', 'source' => 'Python/licenseos-sdk.py', 'entry' => 'lib/licenseos/licenseos_sdk.py', 'test' => fn() => $hasRoot('requirements.txt') || $hasRoot('pyproject.toml') || $hasSuffix('.py')],
            ['lang' => 'content', 'base' => 'licenseoshelper.java', 'source' => 'Android/LicenseOSHelper.java', 'entry' => 'app/src/main/java/com/licenseos/sdk/LicenseOSHelper.java', 'test' => fn() => $hasRoot('androidmanifest.xml') || $hasSuffix('build.gradle', 'build.gradle.kts')],
            ['lang' => 'content', 'base' => 'licenseoshelper.swift', 'source' => 'iOS/LicenseOSHelper.swift', 'entry' => 'Sources/LicenseOS/LicenseOSHelper.swift', 'test' => fn() => $hasSuffix('.swift', '.xcodeproj') || $hasRoot('info.plist')],
            ['lang' => 'content', 'base' => 'licenseos-sdk.ts', 'source' => 'Figma/licenseos-sdk.ts', 'entry' => 'src/licenseos/licenseos-sdk.ts', 'test' => fn() => $isFigma],
        ];
        foreach ($stacks as $s) {
            if (!($s['test'])()) continue;
            $existing = null;
            foreach ($names as $n) {
                $bn = strtolower(basename($n));
                if ($bn === $s['base'] || ($s['lang'] === 'py' && $bn === 'licenseos_sdk.py')) { $existing = $n; break; }
            }
            return ['lang' => $s['lang'], 'source' => $s['source'], 'entry' => $s['entry'], 'existing' => $existing];
        }
        return null;
    }

    /** 计算从某文件所在目录到目标文件的相对路径（用于深层 SDK 的引用钩子） */
    private function relativePath(string $fromFile, string $toFile): string
    {
        $fromDir = dirname($fromFile);
        $from = ($fromDir === '.' || $fromDir === '') ? [] : explode('/', trim($fromDir, '/'));
        $to = explode('/', trim($toFile, '/'));
        $file = array_pop($to);
        while ($from && $to && $from[0] === $to[0]) {
            array_shift($from);
            array_shift($to);
        }
        $prefix = str_repeat('../', count($from));
        $dir = $to ? implode('/', $to) . '/' : '';
        return $prefix . $dir . $file;
    }

    public function uninject(string $zipPath): bool
    {
        $zip = new ZipArchive();

        try {
            if ($zip->open($zipPath, ZipArchive::CREATE) !== true) {
                return false;
            }

            // 内容型/助手模式还原：删完整性清单、还原原始 licenseos.json、移除平台补放的助手类
            if ($zip->locateName('licenseos-integrity.json') !== false) {
                $man = json_decode((string) $zip->getFromName('licenseos-integrity.json'), true);
                if (is_array($man)) {
                    if (!empty($man['added_sdk'])) {
                        $zip->deleteName($man['added_sdk']);
                    }
                    if (array_key_exists('original_manifest', $man) && $man['original_manifest'] !== null) {
                        $zip->addFromString('licenseos.json', (string) $man['original_manifest']);
                    } else {
                        $zip->deleteName('licenseos.json');
                    }
                }
                $zip->deleteName('licenseos-integrity.json');
                return true; // finally 统一 close
            }

            // 非 WP 包：剥离各处钩子/守卫插入区 + SDK 配置块重置为空（恢复干净包）；兼容历史 license-os 目录
            $touched = false;
            $isWp = $this->findMainPluginFile($zip) !== null; // WP 包走原有主文件还原流程，不做通用剥离
            $tplMap = ['.cs' => 'DotNet/LicenseOSHelper.cs', '.php' => 'Web App/licenseos-sdk.php', '.go' => 'Go/licenseos.go', '.js' => 'JavaScript/licenseos-sdk.js', '.py' => 'Python/licenseos-sdk.py'];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                if ($isWp) break;
                $n = $zip->getNameIndex($i);
                if ($n === false || str_ends_with($n, '/')) continue;
                $c = $zip->getFromIndex($i);
                if ($c === false) continue;
                $orig = $c;
                $c = preg_replace('#// === LicenseOS (Hook|Integrity Guard|Guard) ===.*?// === End LicenseOS (Hook|Integrity Guard|Guard) ===\n?#s', '', $c);
                $c = preg_replace('#\# === LicenseOS Hook ===.*?\# === End LicenseOS Hook ===\n?#s', '', $c);
                $c = preg_replace('#\# === LicenseOS SDK Integrity ===.*?\# === End LicenseOS SDK Integrity ===\n?#s', '', $c);
                $ext = strtolower(strrchr($n, '.') ?: '');
                if (isset($tplMap[$ext])) {
                    $prefix = $ext === '.py' ? '#' : '//';
                    $delim = $prefix === '#' ? '~' : '#';
                    $pat = $delim . $prefix . ' LICENSEOS-CONFIG-BEGIN.*?' . $prefix . ' LICENSEOS-CONFIG-END' . $delim . 's';
                    if (preg_match($pat, $c, $m, PREG_OFFSET_CAPTURE)) {
                        $tpl = (string) @file_get_contents(base_path('app/SDK/' . $tplMap[$ext]));
                        if ($tpl !== '' && preg_match($pat, $tpl, $tm)) {
                            $c = substr_replace($c, $tm[0], $m[0][1], strlen($m[0][0]));
                        }
                    }
                }
                if ($c !== $orig) {
                    $zip->addFromString($n, $c);
                    $touched = true;
                }
            }
            for ($i = $zip->numFiles - 1; $i >= 0; $i--) {
                $n = $zip->getNameIndex($i);
                if ($n !== false && str_starts_with($n, 'license-os/')) {
                    $zip->deleteName($n);
                    $touched = true;
                }
            }
            if ($touched) {
                return true; // finally 统一 close
            }

            $mainIndex = $this->findMainPluginFile($zip);

            if ($mainIndex === null) {
                return false;
            }

            $content = $zip->getFromIndex($mainIndex);

            if ($content === false) {
                return false;
            }

            // No injection present — nothing to do
            if (!str_contains($content, 'LicenseOS License Protection')) {
                return true;
            }

            // Remove the entire injected block including surrounding blank lines
            // Matches both: legacy (End LicenseOS License Protection) and new (End LicenseOS Integrity Guard)
            $content = preg_replace(
                '/\n*\s*\/\/ === LicenseOS License Protection ===.*?(?:\/\/ === End LicenseOS Integrity Guard ===|\/\/ === End LicenseOS License Protection ===)\n*/s',
                "\n",
                $content
            );

            if ($content === null) {
                return false;
            }

            // Remove the auto-injected SDK require_once block
            $content = preg_replace(
                '/\n*\s*\/\/ === LicenseOS SDK Auto-Loader ===.*?\/\/ === End LicenseOS SDK Auto-Loader ===\n*/s',
                "\n",
                $content
            );

            if ($content === null) {
                return false;
            }

            // Remove initialization code block (NEW!)
            $content = $this->removeInitCodeBlock($content);

            if ($content === null) {
                return false;
            }

            $entryName = $zip->getNameIndex($mainIndex);
            $zip->addFromString($entryName, $content);

            // 删除 SDK 文件（新路径 includes/licenseos/ 及旧版根目录路径）
            $entryDir = dirname($entryName);
            $entryDir = ($entryDir === '.' || $entryDir === '') ? '' : $entryDir . '/';

            $sdkFile = $entryDir . 'includes/licenseos/licenseos-sdk.php';
            if ($zip->locateName($sdkFile) !== false) {
                $zip->deleteName($sdkFile);
            }

            $legacySdkFile = $entryDir . 'licenseos-sdk.php';
            if ($zip->locateName($legacySdkFile) !== false) {
                $zip->deleteName($legacySdkFile);
            }

            // 删除 includes/licenseos 目录（如果为空，仅含 . 和 ..）
            $sdkDir = $entryDir . 'includes/licenseos/';
            $dirIsEmpty = true;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if ($name === false) continue;
                if ($name !== $sdkDir && $name !== $sdkFile && str_starts_with($name, $sdkDir)) {
                    $dirIsEmpty = false;
                    break;
                }
            }
            if ($dirIsEmpty && ($zip->locateName($sdkDir) !== false || $zip->locateName(rtrim($sdkDir, '/')) !== false)) {
                $zip->deleteName(rtrim($sdkDir, '/'));
                $zip->deleteName($sdkDir);
            }

            // --- 清理二级文件的交叉验证代码 ---
            $mainFileName = basename($entryName);
            $secondaryTargets = $this->findSecondaryFiles($zip, $mainFileName);

            foreach ($secondaryTargets as $secIndex) {
                $secEntryName = $zip->getNameIndex($secIndex);
                $secContent = $zip->getFromIndex($secIndex);

                if ($secContent === false) {
                    continue;
                }

                if (!str_contains($secContent, 'LicenseOS Cross-Integrity Check')) {
                    continue;
                }

                $secContent = preg_replace(
                    '/\n*\s*\/\/ === LicenseOS Cross-Integrity Check ===.*?\/\/ === End LicenseOS Cross-Integrity Check ===\n*/s',
                    "\n",
                    $secContent
                );

                if ($secContent !== null) {
                    $zip->addFromString($secEntryName, $secContent);
                }
            }

            // 关闭全局注入开关
            SiteSetting::set('injection_enabled', '0');

            return true;
        } finally {
            $zip->close();
        }
    }

    /**
     * 移除初始化代码块（用于 uninject）
     *
     * @param string $content 文件内容
     * @return string 处理后的内容
     */
    private function removeInitCodeBlock(string $content): string
    {
        return preg_replace(
            '/\n*\s*\/\/ === LicenseOS Initialization Code ===.*?\/\/ === End LicenseOS Initialization Code ===\n*/s',
            "\n",
            $content
        );
    }

    /**
     * Generate complete initialization code for plugin main file
     *
     * @param string $apiUrl API 地址
     * @param string $apiKey API 密钥
     * @param string $productSlug 产品 slug
     * @return string PHP 代码块
     */
    private function generateInitCode(string $apiUrl, string $apiKey, string $productSlug, string $optionPrefix, string $menuSlug, string $pluginFile = '', string $parentSlug = 'admin.php'): string
    {
        $optionName = $optionPrefix . 'license_key';
        $statusName = $optionPrefix . 'license_status';
        $funcPrefix = str_replace('-', '_', rtrim($optionPrefix, '_')); // Normalize: replace hyphens + strip trailing underscore
        $pluginName = ucwords(str_replace(['-', '_'], ' ', $productSlug));
        
        return <<<PHP
// === LicenseOS Initialization Code ===
add_action('plugins_loaded', function () {
    if (!class_exists('LicenseOS')) return;

    LicenseOS::init(
        '{$apiUrl}',
        '{$apiKey}',
        __DIR__
    );

    \$license_key = get_option('{$optionName}', '');
    LicenseOS::enableAutoUpdate(
        '{$productSlug}',
        \$license_key
    );

    LicenseOS::enableLicenseGate([
        'slug'         => '{$menuSlug}',
        'name'         => '{$pluginName}',
        'option_key'   => '{$optionName}',
        'status_key'   => '{$statusName}',
        'parent_slug'  => '{$parentSlug}',
        'page_title'   => '{$pluginName} Settings',
        'product_slug' => '{$productSlug}',
    ]);
});

function {$funcPrefix}_activate_license(\$license_key) {
    if (!class_exists('LicenseOS')) return false;
    \$result = LicenseOS::activate(
        \$license_key,
        \$_SERVER['HTTP_HOST'],
        '{$productSlug}'
    );

    if ((\$result['status'] ?? '') === 'success') {
        update_option('{$optionName}', \$license_key);
        update_option('{$statusName}', 'valid');
        LicenseOS::enableAutoUpdate('{$productSlug}', \$license_key);
        return true;
    }

    return false;
}

function {$funcPrefix}_check_license() {
    if (!class_exists('LicenseOS')) return false;
    \$key = get_option('{$optionName}');
    if (!\$key) return false;

    \$result = LicenseOS::check(\$key);
    \$is_valid = (\$result['status'] ?? '') === 'valid';
    update_option('{$statusName}', \$is_valid ? 'valid' : 'invalid');
    return \$is_valid;
}

function {$funcPrefix}_deactivate_license() {
    if (!class_exists('LicenseOS')) return false;
    \$license_key = get_option('{$optionName}');
    if (!\$license_key) return true;

    \$response = wp_remote_post(
        '{$apiUrl}/license/deactivate',
        [
            'body' => [
                'license_key' => \$license_key,
                'domain'      => \$_SERVER['HTTP_HOST'],
            ],
            'headers' => [
                'X-API-KEY' => '{$apiKey}',
            ],
            'timeout' => 15,
        ]
    );

    if (!is_wp_error(\$response)) {
        \$result = json_decode(wp_remote_retrieve_body(\$response), true);
        if ((\$result['status'] ?? '') === 'success') {
            delete_option('{$optionName}');
            delete_option('{$statusName}');
            return true;
        }
    }

    return false;
}
// === End LicenseOS Initialization Code ===
PHP;
    }

    /**
     * 追加防篡改完整性校验代码（Integrity Guard）
     *
     * 设计决策：Integrity Guard 运行时提取代码块的哈希发送到服务器，
     * 由服务器对比存储的预期哈希。哈希在 inject() 方法中于所有注入完成后
     * 使用与运行时相同的正则提取并计算，确保时序一致。
     *
     * @param string $protectionCode 已有的 Protection 代码块
     * @param string $apiUrl API 地址
     * @param string $apiKey API 密钥
     * @param string $productSlug 产品 slug
     * @return string 包含 Integrity Guard 的完整代码
     */
    protected function appendIntegrityGuard(string $protectionCode, string $apiUrl, string $apiKey, string $productSlug, string $adminPageSlug, string $optionPrefix, string $sdkHash = '', string $sdkRel = 'includes/licenseos/licenseos-sdk.php'): string
    {
        $guard = <<<'GUARD'

// === LicenseOS Integrity Guard ===
if (!function_exists('licenseos_integrity_check')) {
    function licenseos_integrity_check() {
        $file = @file_get_contents(__FILE__);
        if (!$file) return true;

        // SDK file integrity verification：SDK 被修改或删除立即判定篡改
        $sdkFile = plugin_dir_path(__FILE__) . '__SDK_REL__';
        if (!is_file($sdkFile) || hash_file('sha256', $sdkFile) !== '__SDK_HASH__') {
            return false;
        }

        // Extract the full LicenseOS code block (Protection + Integrity Guard)
        if (!preg_match('/\/\/ === LicenseOS License Protection ===.*\/\/ === End LicenseOS Integrity Guard ===/s', $file, $match)) {
            return false;
        }

        $currentHash = hash('sha256', $match[0]);

        $currentApiKey = '__API_KEY__';
        $apiKeyHash = hash('sha256', $currentApiKey);

        $domain = $_SERVER['HTTP_HOST'] ?? '';
        $licenseKey = get_option('__OPTION_NAME__', '');

        // Report integrity status to platform (non-blocking)
        @wp_remote_post('__API_URL__/integrity/report', [
            'headers' => ['Content-Type' => 'application/json'],
            'body' => json_encode([
                'domain'        => $domain,
                'code_hash'     => $currentHash,
                'api_key_hash'  => $apiKeyHash,
                'license_key'   => $licenseKey,
                'api_key'       => $currentApiKey,
                'product_slug'  => '__PRODUCT_SLUG__',
                'fingerprint'   => md5((function_exists('home_url') ? home_url() : ($_SERVER['HTTP_HOST'] ?? '')) . '|' . get_option('licenseos_install_id', '')),
            ]),
            'timeout'  => 5,
            'blocking' => false,
        ]);

        // Cross-integrity: verify secondary files still carry the cross-check marker
        // 递归扫描（限深度 2-3 层），兼容交叉标记被注入到嵌套目录文件的情况
        $pluginDir = plugin_dir_path(__FILE__);
        $crossCheckOk = false;
        $dirs_to_check = ['includes', 'src', 'lib', 'inc'];
        foreach ($dirs_to_check as $dir) {
            $dirPath = $pluginDir . $dir;
            if (!is_dir($dirPath)) continue;

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($dirPath, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::SELF_FIRST
            );
            $iterator->setMaxDepth(2);

            foreach ($iterator as $file) {
                if ($file->isFile() && $file->getExtension() === 'php') {
                    $content = @file_get_contents($file->getPathname());
                    if ($content && strpos($content, 'LicenseOS Cross-Integrity Check') !== false) {
                        $crossCheckOk = true;
                        break 2;
                    }
                }
            }
        }
        if (!$crossCheckOk) {
            // Secondary guard files are missing or tampered
            return false;
        }

        // Local quick check: if API Key is emptied or obviously tampered, fail immediately
        if (strlen($currentApiKey) < 5) {
            return false;
        }
        return true;
    }
}

// Integrity check hook — runs every 6 hours
add_action('admin_init', function() {
    // 快速 API Key 校验（绕过缓存，每次 admin_init 都检查）
    $__apiKey = '__API_KEY__';
    if (strlen($__apiKey) < 5 || $__apiKey === '' || $__apiKey === '__API_KEY__') {
        update_option('licenseos_tampered', true);
        delete_transient('licenseos_integrity_check'); // 清除缓存，强制下次完整检查
    }

    // SDK 文件快速校验（每次 admin_init 都检查，被改/被删立即触发风控）
    $__sdkFile = plugin_dir_path(__FILE__) . '__SDK_REL__';
    if (!is_file($__sdkFile) || hash_file('sha256', $__sdkFile) !== '__SDK_HASH__') {
        update_option('licenseos_tampered', true);
        delete_transient('licenseos_integrity_check');
    }

    $lastCheck = get_transient('licenseos_integrity_check');
    if ($lastCheck === false) {
        $isOk = licenseos_integrity_check();
        set_transient('licenseos_integrity_check', $isOk ? 'ok' : 'tampered', 6 * HOUR_IN_SECONDS);
        if ($isOk) {
            // 校验通过：清除篡改标记（修复误报后自动恢复）
            delete_option('licenseos_tampered');
        } else {
            update_option('licenseos_tampered', true);
            // Feature gate: remove admin menu items for this plugin
            add_action('admin_menu', function() {
                global $menu;
                if (!is_array($menu)) return;
                foreach ($menu as $item) {
                    if (isset($item[2]) && strpos($item[2], '__PRODUCT_SLUG__') !== false) {
                        remove_menu_page($item[2]);
                    }
                }
            }, 999);
        }
    } else if ($lastCheck === 'tampered') {
        update_option('licenseos_tampered', true);
        // Feature gate: remove admin menu items for this plugin
        add_action('admin_menu', function() {
            global $menu;
            if (!is_array($menu)) return;
            foreach ($menu as $item) {
                if (isset($item[2]) && strpos($item[2], '__PRODUCT_SLUG__') !== false) {
                    remove_menu_page($item[2]);
                }
            }
        }, 999);
    }
});

// 篡改时关闭本产品全部后台页面（即使 SDK 文件被删除也生效）
add_action('admin_init', function() {
    if (!get_option('licenseos_tampered', false)) return;
    $matchPage = function() {
        $page = isset($_GET['page']) ? $_GET['page'] : '';
        return $page !== '' && (strpos($page, '__ADMIN_PAGE_SLUG__') === 0 || strpos($page, '__PRODUCT_SLUG__') !== false);
    };
    add_action('admin_head', function() use ($matchPage) {
        if (!$matchPage()) return;
        echo '<style id="licenseos-risk-gate">#wpbody-content > *:not(.licenseos-risk-overlay){display:none!important}</style>';
    }, 1);
    add_action('admin_notices', function() use ($matchPage) {
        if (!$matchPage()) return;
        echo '<div class="licenseos-risk-overlay notice notice-error"><p><strong>安全警告：</strong>授权组件被修改或删除，本产品全部页面已关闭。破解、篡改授权代码属于侵权行为，平台已记录取证并永久作废本证书，情节严重者将依法追究法律责任。请到平台重新下载完整产品包并重新安装。</p></div>';
    }, 1);
}, 0);

// Feature gate: dequeue frontend scripts/styles when tampered (runs outside admin_init so it works on frontend)
add_action('wp_enqueue_scripts', function() {
    if (!get_option('licenseos_tampered', false)) return;
    global $wp_scripts, $wp_styles;
    if (isset($wp_scripts->queue)) {
        foreach ($wp_scripts->queue as $handle) {
            if (strpos($handle, '__PRODUCT_SLUG__') !== false) {
                wp_dequeue_script($handle);
            }
        }
    }
    if (isset($wp_styles->queue)) {
        foreach ($wp_styles->queue as $handle) {
            if (strpos($handle, '__PRODUCT_SLUG__') !== false) {
                wp_dequeue_style($handle);
            }
        }
    }
}, 999);

// Feature gate: remove shortcodes when tampered (init fires before admin_init, so register at module level)
add_action('init', function() {
    if (!get_option('licenseos_tampered', false)) return;
    global $shortcode_tags;
    if (!is_array($shortcode_tags)) return;
    foreach ($shortcode_tags as $tag => $callback) {
        if (strpos($tag, '__PRODUCT_SLUG__') !== false) {
            remove_shortcode($tag);
        }
    }
}, 999);

// Tamper popup — only on the plugin's own admin pages
add_action('admin_footer', function() {
    if (!get_option('licenseos_tampered', false)) return;

    // Only show full-screen popup on the plugin's own settings pages
    $current_page = isset($_GET['page']) ? $_GET['page'] : '';
    if (strpos($current_page, '__ADMIN_PAGE_SLUG__') !== 0) return;

    // Allow dismiss once per session
    if (isset($_GET['licenseos_dismiss']) && wp_verify_nonce($_GET['licenseos_dismiss'], 'dismiss_tamper')) {
        set_transient('licenseos_tamper_dismissed', true, 30 * MINUTE_IN_SECONDS);
        return;
    }
    if (get_transient('licenseos_tamper_dismissed')) return;

    $dismiss_url = wp_nonce_url(add_query_arg('licenseos_dismiss', '1'), 'dismiss_tamper');

    echo '<div id="licenseos-tamper-overlay" style="position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.85);z-index:999999;display:flex;align-items:center;justify-content:center;">';
    echo '<div style="background:#fff;border-radius:12px;padding:40px;max-width:520px;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,0.5);">';
    echo '<div style="font-size:56px;margin-bottom:20px;">🔒</div>';
    echo '<h2 style="color:#dc3232;margin:0 0 16px;font-size:22px;">安全警告</h2>';
    echo '<p style="font-size:16px;line-height:1.8;color:#333;margin:0;">';
    echo '嘿！那个谁！你不可以篡改代码的任何地方，否则不可使用！<br>';
    echo '请到官方下载最新插件版；';
    echo '</p>';
    echo '<a href="' . esc_url($dismiss_url) . '" style="display:inline-block;margin-top:20px;color:#666;font-size:13px;text-decoration:none;">不再显示（本次会话）</a>';
    echo '</div></div>';
});
// === End LicenseOS Integrity Guard ===
GUARD;

        $guard = str_replace('__API_KEY__', $apiKey, $guard);
        $guard = str_replace('__API_URL__', $apiUrl, $guard);
        $guard = str_replace('__PRODUCT_SLUG__', $productSlug, $guard);
        $guard = str_replace('__ADMIN_PAGE_SLUG__', $adminPageSlug, $guard);
        $guard = str_replace('__OPTION_NAME__', $optionPrefix . '_license_key', $guard);
        $guard = str_replace('__SDK_REL__', $sdkRel, $guard);
        $guard = str_replace('__SDK_HASH__', $sdkHash, $guard);

        return $protectionCode . $guard;
    }

    /**
     * 生成授权保护代码片段
     */
    protected function generateProtectionCode(string $apiUrl, string $apiKey, string $productSlug, string $adminPageSlug, string $optionPrefix): string
    {
        $code = <<<'PROT'
// === LicenseOS License Protection ===
if (!function_exists('licenseos_check_license')) {
    function licenseos_check_license() {
        $license_key = get_option('__OPTION_NAME__', '');
        $cached = get_transient('licenseos_check_result');
        if ($cached !== false) {
            return $cached === 'valid';
        }
        $response = wp_remote_post('__API_URL__/license/check', [
            'headers' => [
                'X-API-KEY' => '__API_KEY__',
                'Content-Type' => 'application/json',
            ],
            'body' => json_encode([
                'license_key' => $license_key,
                'domain' => $_SERVER['HTTP_HOST'] ?? '',
                'product' => '__PRODUCT_SLUG__',
            ]),
            'timeout' => 10,
        ]);
        if (is_wp_error($response)) {
            return false;
        }
        $data = json_decode(wp_remote_retrieve_body($response), true);
        $status = $data['status'] ?? '';
        set_transient('licenseos_check_result', $status, 12 * HOUR_IN_SECONDS);
        return $status === 'valid';
    }
}

// === End LicenseOS License Protection ===
PROT;

        $code = str_replace('__API_URL__', $apiUrl, $code);
        $code = str_replace('__API_KEY__', $apiKey, $code);
        $code = str_replace('__OPTION_NAME__', $optionPrefix . '_license_key', $code);
        $code = str_replace('__PRODUCT_SLUG__', $productSlug, $code);

        return $code;
    }

    /**
     * 查找二级注入目标文件（includes/或 src/ 目录下的 PHP 文件）
     *
     * 交叉验证机制：二级文件会检查主文件仍包含 LicenseOS 保护标记。
     * 如果标记被删除则触发篡改警告。
     *
     * @param ZipArchive $zip ZIP 实例
     * @param string $mainFileName 主文件的 basename（用于排除）
     * @return int[] 匹配文件的索引号数组（最多 2 个）
     */
    protected function findSecondaryFiles(ZipArchive $zip, string $mainFileName): array
    {
        $topLevelFiles = [];
        $nestedFiles = [];
        $fileCount = $zip->numFiles;
        $dirTokens = ['includes/', 'src/', 'lib/', 'inc/'];

        for ($i = 0; $i < $fileCount; $i++) {
            $name = $zip->getNameIndex($i);

            if ($name === false || !str_ends_with(strtolower($name), '.php')) {
                continue;
            }

            $normalizedName = str_replace('\\', '/', $name);
            $baseName = basename($normalizedName);

            // 跳过主文件
            if ($baseName === $mainFileName) {
                continue;
            }

            // 只注入 includes/ 或 src/ 目录下的 PHP 文件
            $relativeStart = -1;
            foreach ($dirTokens as $token) {
                $pos = strpos($normalizedName, $token);
                if ($pos !== false) {
                    $relativeStart = $pos + strlen($token);
                    break;
                }
            }
            if ($relativeStart < 0) {
                continue;
            }

            // 跳过 SDK 文件（不能注入自身）
            if (stripos($baseName, 'licenseos-sdk') !== false
                || stripos($baseName, 'licenseos_sdk') !== false) {
                continue;
            }

            // 跳过空文件
            $stat = $zip->statIndex($i);
            if (($stat['size'] ?? 0) <= 0) {
                continue;
            }

            // 计算相对路径深度：顶层文件（直接位于 includes/ 等第一层）优先
            $relativePath = substr($normalizedName, $relativeStart);
            $depth = substr_count($relativePath, '/');

            if ($depth === 0) {
                $topLevelFiles[] = $i;
            } else {
                $nestedFiles[] = $i;
            }
        }

        // 优先使用顶层文件，不足时用嵌套文件补充（最多注入 2 个）
        return array_slice(array_merge($topLevelFiles, $nestedFiles), 0, 2);
    }

    /**
     * 生成二级文件的交叉校验代码（Cross-Integrity Guard）
     *
     * 逻辑：运行时检查插件主文件仍包含 LicenseOS License Protection 标记。
     * 如果标记不存在 → 说明主文件注入代码被删除 → 触发篡改弹窗 + 禁用菜单。
     *
     * @param string $mainFileName 主文件名（basename）
     * @return string PHP 代码块
     */
    protected function generateSecondaryGuard(string $mainFileName): string
    {
        $code = <<<'CROSS'
// === LicenseOS Cross-Integrity Check ===
if (!function_exists('licenseos_cross_check')) {
    function licenseos_cross_check() {
        static $checked = false;
        if ($checked) return;
        $checked = true;

        // 动态向上查找主文件，定位插件根目录（兼容文件位于嵌套目录的情况）
        $currentDir = dirname(__FILE__);
        $mainFileName = '__MAIN_FILE__';
        $pluginRoot = null;
        $maxDepth = 5;
        for ($i = 0; $i < $maxDepth; $i++) {
            if (file_exists($currentDir . '/' . $mainFileName)) {
                $pluginRoot = $currentDir;
                break;
            }
            $parentDir = dirname($currentDir);
            if ($parentDir === $currentDir) break;
            $currentDir = $parentDir;
        }
        if ($pluginRoot === null) {
            $pluginRoot = dirname(dirname(__FILE__)); // 兜底
        }
        $pluginDir = $pluginRoot;
        if (!$pluginDir || !is_dir($pluginDir)) return;

        // 检查主文件是否包含 LicenseOS 保护标记
        $mainFile = $pluginDir . '/' . $mainFileName;
        $hasProtection = false;

        if (is_file($mainFile)) {
            $content = @file_get_contents($mainFile);
            if ($content && strpos($content, 'LicenseOS License Protection') !== false) {
                $hasProtection = true;
            }
        }

        // 兜底：扫描根目录所有 PHP 文件
        if (!$hasProtection) {
            $rootPhpFiles = glob($pluginDir . '/*.php');
            foreach ($rootPhpFiles as $f) {
                $c = @file_get_contents($f);
                if ($c && strpos($c, 'LicenseOS License Protection') !== false) {
                    $hasProtection = true;
                    break;
                }
            }
        }

        if (!$hasProtection) {
            // 主文件的保护代码被删除？ → 标记篡改
            update_option('licenseos_tampered', true);
            update_option('licenseos_cross_tampered', true);

            // 显示篡改弹窗
            add_action('admin_footer', function() {
                if (get_option('licenseos_cross_tampered')) {
                    echo '<div style="position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.9);z-index:999999;display:flex;align-items:center;justify-content:center;">';
                    echo '<div style="background:#fff;border-radius:12px;padding:40px;max-width:520px;text-align:center;">';
                    echo '<div style="font-size:56px;margin-bottom:20px;">🔒</div>';
                    echo '<h2 style="color:#dc3232;margin:0 0 16px;">安全警告</h2>';
                    echo '<p style="font-size:16px;line-height:1.8;color:#333;">';
                    echo '嘿！那个谁！你不可以篡改代码的任何地方，否则不可使用！<br>';
                    echo '请到官方下载最新插件版；';
                    echo '</p></div></div>';
                    echo '<script>document.body.style.overflow="hidden";</script>';
                }
            }, 1);

            // 移除管理员菜单
            add_action('admin_menu', function() {
                global $menu;
                foreach ($menu as $key => $item) {
                    if (isset($item[1]) && $item[1] === 'manage_options') {
                        remove_menu_page($item[2]);
                    }
                }
            }, 999);
        }
    }
    add_action('admin_init', 'licenseos_cross_check');
}
// === End LicenseOS Cross-Integrity Check ===
CROSS;

        return str_replace('__MAIN_FILE__', $mainFileName, $code);
    }

    /**
     * 将 SDK 文件注入到 ZIP 中
     *
     * @param ZipArchive $zip 已打开的 ZIP 对象
     * @param string $pluginDir ZIP 内的插件目录前缀（如 "move-bottom-menu/" 或 ""）
     * @return bool 是否成功注入
     */
    private function injectSdkFile(ZipArchive $zip, string $pluginDir = ''): bool
    {
        $sdkSource = base_path('app/SDK/WordPress/licenseos-sdk.php');

        if (!file_exists($sdkSource)) {
            Log::warning('[LicenseProtectionInjector] SDK source file does not exist', [
                'path' => $sdkSource,
            ]);
            return false;
        }

        $sdkTarget = $pluginDir . 'includes/licenseos/licenseos-sdk.php';

        // If SDK file already exists in ZIP, skip (preserve developer's existing version)
        if ($zip->locateName($sdkTarget) !== false) {
            Log::info('[LicenseProtectionInjector] SDK file already exists in ZIP, skipping injection', [
                'target' => $sdkTarget,
            ]);
            return true;
        }

        // 复制 SDK 文件之前，确保 includes/licenseos/ 目录存在
        $sdkDir = $pluginDir . 'includes/licenseos/';
        if ($zip->locateName($sdkDir) === false && $zip->locateName(rtrim($sdkDir, '/')) === false) {
            $zip->addEmptyDir(rtrim($sdkDir, '/'));
        }

        $sdkContent = file_get_contents($sdkSource);
        $zip->addFromString($sdkTarget, $sdkContent);

        Log::info('[LicenseProtectionInjector] SDK file injected', [
            'target' => $sdkTarget,
        ]);

        return true;
    }

    /**
     * 在主文件中自动添加 require_once 引用 SDK 文件
     *
     * 如果主文件已包含 licenseos-sdk.php 引用则跳过。
     * 使用 file_exists() 包裹，确保即使 SDK 文件存在也不白屏。
     *
     * @param string $content 主文件内容
     * @return string 修改后的主文件内容
     */
    private function injectSdkRequireOnce(string $content): string
    {
        // 已完整注入 LicenseOS 则跳过（检查完整的 Auto-Loader 块）
        if (str_contains($content, '// === LicenseOS SDK Auto-Loader ===')) {
            return $content;
        }

        $requireBlock = <<<'REQUIRE'

// === LicenseOS SDK Auto-Loader ===
if (file_exists(__DIR__ . '/includes/licenseos/licenseos-sdk.php')) {
    require_once __DIR__ . '/includes/licenseos/licenseos-sdk.php';
}
// === End LicenseOS SDK Auto-Loader ===

REQUIRE;

        $injected = false;

        // Priority 1: after defined('ABSPATH') check
        if (!$injected && preg_match(
            '/(if\s*\(\s*!\s*defined\s*\(\s*[\'"]ABSPATH[\'"]\s*\)\s*\)\s*.*?;\s*\n)/s',
            $content,
            $match,
            PREG_OFFSET_CAPTURE
        )) {
            $pos = $match[0][1] + strlen($match[0][0]);
            $content = substr($content, 0, $pos) . $requireBlock . substr($content, $pos);
            $injected = true;
        }

        // Priority 2: after Plugin Name: comment block closing */
        if (!$injected && preg_match(
            '/(\*\/\s*\n)/',
            $content,
            $match,
            PREG_OFFSET_CAPTURE
        )) {
            $pos = $match[0][1] + strlen($match[0][0]);
            $content = substr($content, 0, $pos) . $requireBlock . substr($content, $pos);
            $injected = true;
        }

        // Priority 3: after <?php
        if (!$injected && preg_match(
            '/(<\?php\s*\n)/',
            $content,
            $match,
            PREG_OFFSET_CAPTURE
        )) {
            $pos = $match[0][1] + strlen($match[0][0]);
            $content = substr($content, 0, $pos) . $requireBlock . substr($content, $pos);
            $injected = true;
        }

        return $content;
    }

    /**
     * 从 ZIP 中探测插件的 admin 菜单 slug 及其 parent_slug
     *
     * 扫描所有 PHP 文件，提取 add_menu_page() 的第 4 个参数（menu_slug）。
     * 顶级菜单（add_menu_page / add_theme_page）的 parent_slug 固定为 'admin.php'；
     * 子菜单（add_submenu_page）的 parent_slug 为第 1 个参数。
     *
     * @param ZipArchive $zip ZIP 实例
     * @param string $pluginDir 插件目录前缀（未使用，保留扩展）
     * @return array|null ['slug' => 菜单slug, 'parent_slug' => 父级菜单slug]，未找到返回 null
     */
    protected function detectAdminPageSlug(ZipArchive $zip, string $pluginDir = ''): ?array
    {
        $this->detectedParentSlug = '';
        $fileCount = $zip->numFiles;
        $candidates = [];
        $topLevelSlugs = [];   // 通过 add_menu_page/add_theme_page 注册的顶级菜单 slug
        $submenuParents = [];  // 子菜单 slug => 其 parent_slug

        // WordPress 权限（capability）黑名单：这些是权限而非菜单 slug，禁止作为候选
        $capabilityBlacklist = [
            'manage_options', 'administrator', 'edit_posts', 'edit_pages',
            'publish_posts', 'manage_categories', 'edit_theme_options',
            'edit_others_posts', 'delete_posts', 'upload_files', 'read',
        ];
        $isCapability = function (string $slug) use ($capabilityBlacklist): bool {
            return in_array($slug, $capabilityBlacklist, true);
        };
        
        for ($i = 0; $i < $fileCount; $i++) {
            $name = $zip->getNameIndex($i);
            if (!$name || !str_ends_with(strtolower($name), '.php')) continue;
    
            $content = $zip->getFromIndex($i);
            if (!$content) continue;
    
            // Strategy 1: Match add_menu_page with bracket depth counting
            if (preg_match_all('/add_menu_page\s*\(/', $content, $starts, PREG_OFFSET_CAPTURE)) {
                foreach ($starts[0] as $startMatch) {
                    $pos = $startMatch[1] + strlen($startMatch[0]);
                    $depth = 1;
                    $argsStr = '';
                    $len = strlen($content);
                    while ($pos < $len && $depth > 0) {
                        $ch = $content[$pos];
                        if ($ch === '(') $depth++;
                        elseif ($ch === ')') $depth--;
                        if ($depth > 0) $argsStr .= $ch;
                        $pos++;
                    }
                    // 从 argsStr 中按顶层逗号分割参数
                    $params = [];
                    $current = '';
                    $innerDepth = 0;
                    $inStr = false;
                    $strChar = '';
                    for ($j = 0; $j < strlen($argsStr); $j++) {
                        $c = $argsStr[$j];
                        if ($inStr) {
                            $current .= $c;
                            if ($c === $strChar && ($j === 0 || $argsStr[$j-1] !== '\\')) $inStr = false;
                        } elseif ($c === "'" || $c === '"') {
                            $inStr = true;
                            $strChar = $c;
                            $current .= $c;
                        } elseif ($c === '(') {
                            $innerDepth++;
                            $current .= $c;
                        } elseif ($c === ')') {
                            $innerDepth--;
                            $current .= $c;
                        } elseif ($c === ',' && $innerDepth === 0) {
                            $params[] = trim($current);
                            $current = '';
                        } else {
                            $current .= $c;
                        }
                    }
                    if ($current !== '') $params[] = trim($current);

                    // 第4个参数(index 3)是 menu_slug（顶级菜单，parent_slug 固定为 admin.php）
                    if (isset($params[3])) {
                        if (preg_match('/[\'"]([^\'"]+)[\'"]/' , $params[3], $slugMatch)) {
                            $slug = $slugMatch[1];
                            if (!$isCapability($slug)) {
                                $candidates[$slug] = ($candidates[$slug] ?? 0) + 10;
                                $topLevelSlugs[$slug] = true;
                            }
                        }
                    }
                }
            }
            
            // Strategy 2: add_submenu_page - extract BOTH parent slug (param 1) AND menu slug (param 4)
            if (preg_match_all('/add_submenu_page\s*\(/', $content, $subStarts, PREG_OFFSET_CAPTURE)) {
                foreach ($subStarts[0] as $startMatch) {
                    $pos = $startMatch[1] + strlen($startMatch[0]);
                    $depth = 1;
                    $argsStr = '';
                    $len = strlen($content);
                    while ($pos < $len && $depth > 0) {
                        $ch = $content[$pos];
                        if ($ch === '(') $depth++;
                        elseif ($ch === ')') $depth--;
                        if ($depth > 0) $argsStr .= $ch;
                        $pos++;
                    }
                    // Split by top-level commas (same logic as Strategy 1)
                    $params = [];
                    $current = '';
                    $innerDepth = 0;
                    $inStr = false;
                    $strChar = '';
                    for ($j = 0; $j < strlen($argsStr); $j++) {
                        $c = $argsStr[$j];
                        if ($inStr) {
                            $current .= $c;
                            if ($c === $strChar && ($j === 0 || $argsStr[$j-1] !== '\\')) $inStr = false;
                        } elseif ($c === "'" || $c === '"') {
                            $inStr = true;
                            $strChar = $c;
                            $current .= $c;
                        } elseif ($c === '(') {
                            $innerDepth++;
                            $current .= $c;
                        } elseif ($c === ')') {
                            $innerDepth--;
                            $current .= $c;
                        } elseif ($c === ',' && $innerDepth === 0) {
                            $params[] = trim($current);
                            $current = '';
                        } else {
                            $current .= $c;
                        }
                    }
                    if ($current !== '') $params[] = trim($current);
            
                    // Param 0 = parent slug (e.g., 'options-general.php')
                    $submenuParent = '';
                    if (isset($params[0]) && preg_match('/[\'"]([^\'"]+)[\'"]/' , $params[0], $parentMatch)) {
                        $submenuParent = $parentMatch[1];
                        $this->detectedParentSlug = $submenuParent;
                    }
            
                    // Param 4 = menu slug (e.g., 'fluent-mail')
                    // 注意：add_submenu_page($parent, $page_title, $menu_title, $capability, $menu_slug)
                    // index 3 是 capability，index 4 才是 menu_slug
                    if (isset($params[4]) && preg_match('/[\'"]([^\'"]+)[\'"]/' , $params[4], $slugMatch)) {
                        $slug = $slugMatch[1];
                        if (!$isCapability($slug)) {
                            $candidates[$slug] = ($candidates[$slug] ?? 0) + 7;
                            if ($submenuParent !== '') {
                                $submenuParents[$slug] = $submenuParent;
                            }
                        }
                    }
                }
            }
            
            // Strategy 3: Look for common admin page slug patterns
            if (preg_match('/menu_slug\s*[\'"]([^\'"]+)[\'"]/i', $content, $slugMatch)) {
                if (!$isCapability($slugMatch[1])) {
                    $candidates[$slugMatch[1]] = ($candidates[$slugMatch[1]] ?? 0) + 3; // Low priority
                }
            }
            
            // Strategy 4: add_theme_page (for themes)
            if (preg_match_all('/add_theme_page\s*\(/', $content, $themeStarts, PREG_OFFSET_CAPTURE)) {
                foreach ($themeStarts[0] as $startMatch) {
                    $pos = $startMatch[1] + strlen($startMatch[0]);
                    $depth = 1;
                    $argsStr = '';
                    $len = strlen($content);
                    while ($pos < $len && $depth > 0) {
                        $ch = $content[$pos];
                        if ($ch === '(') $depth++;
                        elseif ($ch === ')') $depth--;
                        if ($depth > 0) $argsStr .= $ch;
                        $pos++;
                    }
                    // Extract strings, skip __() internals
                    if (preg_match_all('/[\'"]([^\'"]+)[\'"]/', $argsStr, $strMatches)) {
                        // add_theme_page($page_title, $menu_title, $capability, $menu_slug, ...)
                        // Find the slug by looking for a string that looks like a slug (contains hyphens)
                        foreach ($strMatches[1] as $str) {
                            if (preg_match('/^[a-z][a-z0-9]*(-[a-z0-9]+)+$/', $str) && !$isCapability($str)) {
                                $candidates[$str] = ($candidates[$str] ?? 0) + 8;
                                $topLevelSlugs[$str] = true; // add_theme_page 创建的也是顶级菜单
                            }
                        }
                    }
                }
            }
        }
        
        if (!empty($candidates)) {
            arsort($candidates);
            $winner = key($candidates);

            // 计算 parent_slug：
            // - 顶级菜单（add_menu_page/add_theme_page）→ 'admin.php'
            // - 胜出 slug 本身就是某个子菜单的 parent → 说明它是顶级菜单 → 'admin.php'
            // - 子菜单 → 检测到的 parent_slug
            if (isset($topLevelSlugs[$winner]) || ($submenuParents[$winner] ?? '') === $winner) {
                $parentSlug = 'admin.php';
            } else {
                $parentSlug = $submenuParents[$winner] ?? 'admin.php';
            }

            $this->detectedParentSlug = $parentSlug;
            return ['slug' => $winner, 'parent_slug' => $parentSlug];
        }

        return null;
    }
    
    /**
     * Detect plugin option prefix by scanning PHP files for get_option/update_option/delete_option calls
     *
     * Example patterns:
     * - mbm_license_key -> mbm_
     * - wpo_minify_options -> wpo_
     * - move_bottom_menu_license_key -> move_bottom_menu_
     *
     * @param ZipArchive $zip ZIP instance
     * @return string Option prefix (without trailing underscore)
     */
    protected function detectPluginOptionPrefix(ZipArchive $zip): string
    {
        $fileCount = $zip->numFiles;
        $prefixCounts = [];
        
        for ($i = 0; $i < $fileCount; $i++) {
            $name = $zip->getNameIndex($i);
            if (!$name || !str_ends_with(strtolower($name), '.php')) continue;
        
            $content = $zip->getFromIndex($i);
            if (!$content) continue;
        
            // Strategy 1: Match get_option/update_option/delete_option with prefix_license pattern
            if (preg_match_all('/(get_|update_|delete_)option\s*\(\s*[\'"]([a-z]+)_license_[a-z]+[\'"]/i', $content, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $match) {
                    if (isset($match[2])) {
                        $prefix = $match[2] . '_';
                        $prefixCounts[$prefix] = ($prefixCounts[$prefix] ?? 0) + 10; // High priority
                    }
                }
            }
                
            // Strategy 2: Match register_setting with option group names
            if (preg_match_all('/register_setting\s*\(\s*[\'"]([a-z]+)_[a-z]+[\'"]/', $content, $regMatches)) {
                foreach ($regMatches[1] as $prefix) {
                    $prefix = $prefix . '_';
                    $prefixCounts[$prefix] = ($prefixCounts[$prefix] ?? 0) + 5; // Medium priority
                }
            }
                
            // Strategy 3: Match common get_option/update_option/delete_option
            if (preg_match_all('/(?:get_|update_|delete_)option\s*\(\s*[\'"]([a-z0-9_-]+)[\'"]/i', $content, $optMatches)) {
                $uniquePrefixes = array_unique(array_filter(array_map(function($optName) {
                    // Extract the first word segment as prefix
                    // e.g., 'fluentmail-settings' -> 'fluentmail_'
                    // e.g., 'woocommerce_settings' -> 'woocommerce_'
                    if (preg_match('/^([a-z][a-z0-9]*)/', $optName, $prefixMatch)) {
                        return $prefixMatch[1] . '_';
                    }
                    return null;
                }, $optMatches[1])));

                if (!empty($uniquePrefixes)) {
                    foreach ($uniquePrefixes as $prefix) {
                        $weight = strlen($prefix) <= 12 ? 3 : 1;
                        $prefixCounts[$prefix] = ($prefixCounts[$prefix] ?? 0) + $weight;
                    }
                }
            }
        }
        
        if (!empty($prefixCounts)) {
            arsort($prefixCounts);
            return key($prefixCounts);
        }
        
        return '';
    }

    /**
     * 查找 ZIP 中的插件主文件索引
     *
     * 遍历 ZIP 内所有 .php 文件，读取前 8KB 内容，
     * 检查是否包含 Plugin Name: 头部标记。
     *
     * @return int|null 匹配文件的索引号，未找到返回 null
     */
    protected function findMainPluginFile(ZipArchive $zip): ?int
    {
        $fileCount = $zip->numFiles;
    
        for ($i = 0; $i < $fileCount; $i++) {
            $name = $zip->getNameIndex($i);
    
            if ($name === false || !str_ends_with(strtolower($name), '.php')) {
                continue;
            }
    
            // Skip files nested too deep (plugin root files are typically at 0-1 level)
            // but don't skip entirely — some plugins have subdirectory structures
            $stat = $zip->statIndex($i);
            $size = $stat['size'] ?? 0;
    
            // Read up to 8KB for header detection
            $readSize = min($size, 8192);
            if ($readSize <= 0) {
                continue;
            }
    
            $stream = $zip->getStream($name);
            if ($stream === false) {
                continue;
            }
    
            $header = fread($stream, $readSize);
            fclose($stream);
    
            if ($header === false) {
                continue;
            }
    
            // Must have BOTH: WordPress plugin header AND security check (ABSPATH or WPINC)
            // to distinguish the real main plugin file from other PHP files in the ZIP
            $hasPluginHeader = (bool) preg_match('/Plugin\s*Name\s*:/i', $header);
            $hasSecurityCheck = (bool) preg_match('/(defined\s*\(\s*[\'"]ABSPATH[\'"]\s*\)|!\s*defined\s*\(\s*[\'"]WPINC[\'"]\s*\))/i', $header);
    
            if ($hasPluginHeader && $hasSecurityCheck) {
                $this->detectedPluginFile = $name;
                return $i;
            }
        }
    
        return null;
    }
    
    /**
     * Verify that injection was successful by checking for required code blocks.
     *
     * @param string $zipPath Absolute path to the ZIP file
     * @return array{status: string, reason?: string, verified?: bool}
     */
    public function verifyInjection(string $zipPath): array
    {
        $zip = new ZipArchive();
            
        if ($zip->open($zipPath) !== true) {
            return ['status' => 'failed', 'reason' => 'Cannot open ZIP file'];
        }

        // 内容型/助手模式校验：licenseos.json 配置 + licenseos-integrity.json 逐文件哈希
        if ($zip->locateName('licenseos-integrity.json') !== false) {
            $cfg = json_decode((string) $zip->getFromName('licenseos.json'), true);
            $man = json_decode((string) $zip->getFromName('licenseos-integrity.json'), true);
            $zip->close();
            if (!is_array($cfg) || empty($cfg['api_key']) || !is_array($man) || empty($man['files'])) {
                return ['status' => 'incomplete', 'reason' => 'licenseos.json / licenseos-integrity.json missing or malformed'];
            }
            $z2 = new ZipArchive();
            if ($z2->open($zipPath) !== true) {
                return ['status' => 'failed', 'reason' => 'Cannot reopen ZIP'];
            }
            $bad = [];
            foreach ($man['files'] as $name => $hash) {
                $cur = $z2->getFromName($name);
                if ($cur === false || hash('sha256', $cur) !== $hash) {
                    $bad[] = $name;
                }
            }
            $z2->close();
            if (!empty($bad)) {
                return ['status' => 'incomplete', 'reason' => 'Integrity mismatch: ' . implode(', ', array_slice($bad, 0, 5))];
            }
            return ['status' => 'success', 'verified' => true, 'mode' => 'content', 'files' => count($man['files'])];
        }

        // 非 WP 包校验：config + manifest 齐全且逐文件哈希一致（篡改即 incomplete）
        if ($zip->locateName('license-os/config.json') !== false) {
            $cfg = json_decode((string) $zip->getFromName('license-os/config.json'), true);
            $man = json_decode((string) $zip->getFromName('license-os/manifest.json'), true);
            $zip->close();
            if (!is_array($cfg) || empty($cfg['api_key']) || !is_array($man) || empty($man['files'])) {
                return ['status' => 'incomplete', 'reason' => 'license-os config/manifest missing or malformed'];
            }
            $z2 = new ZipArchive();
            if ($z2->open($zipPath) !== true) {
                return ['status' => 'failed', 'reason' => 'Cannot reopen ZIP'];
            }
            $bad = [];
            foreach ($man['files'] as $name => $hash) {
                $cur = $z2->getFromName($name);
                if ($cur === false || hash('sha256', $cur) !== $hash) {
                    $bad[] = $name;
                }
            }
            $z2->close();
            if (!empty($bad)) {
                return ['status' => 'incomplete', 'reason' => 'Integrity mismatch: ' . implode(', ', array_slice($bad, 0, 5))];
            }
            return ['status' => 'success', 'verified' => true, 'mode' => 'generic', 'files' => count($man['files'])];
        }

        // 非 WP 包校验：SDK 配置块已填实 + 主代码多处钩子/守卫在位（篡改/删除即 incomplete）
        $sdkOk = false;
        $hookOk = false;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $n = $zip->getNameIndex($i);
            if ($n === false || str_ends_with($n, '/')) continue;
            $c = $zip->getFromIndex($i);
            if ($c === false) continue;
            if (preg_match('#(?://|\#) LICENSEOS-CONFIG-BEGIN(.*?)(?://|\#) LICENSEOS-CONFIG-END#s', $c, $m)) {
                if (str_contains($m[1], 'http')) $sdkOk = true;
            }
            if (str_contains($c, '=== LicenseOS Hook ===') || str_contains($c, '=== LicenseOS Integrity Guard ===') || str_contains($c, '=== LicenseOS Guard ===')) {
                $hookOk = true;
            }
        }
        if ($sdkOk) {
            $zip->close();
            return $hookOk
                ? ['status' => 'success', 'verified' => true, 'mode' => 'generic']
                : ['status' => 'incomplete', 'reason' => 'LicenseOS hook/guard regions missing in main code files'];
        }

        // 使用 inject() 阶段记录的索引，而不是重新扫描
        if ($this->mainPluginFileIndex !== null) {
            $mainIndex = $this->mainPluginFileIndex;
        } else {
            $mainIndex = $this->findMainPluginFile($zip);
            if ($mainIndex === null) {
                $zip->close();
                return ['status' => 'failed', 'reason' => 'No main plugin file found'];
            }
        }
            
        $content = $zip->getFromIndex($mainIndex);
        $zip->close();
            
        if ($content === false) {
            return ['status' => 'failed', 'reason' => 'Cannot read main plugin file'];
        }
            
        // Required code markers that must exist after successful injection
        $requiredMarkers = [
            '// === LicenseOS SDK Auto-Loader ===',
            '// SDK file integrity verification',
            'if (file_exists(__DIR__ . \'/includes/licenseos/licenseos-sdk.php\'))',
            'require_once __DIR__ . \'/includes/licenseos/licenseos-sdk.php\'',
            '// === LicenseOS Initialization Code ===',
            'LicenseOS::init(',
            'LicenseOS::enableAutoUpdate(',
            'LicenseOS::enableLicenseGate([',
            '// === LicenseOS License Protection ===',
            'licenseos_check_license()',
            '// === LicenseOS Integrity Guard ===',
            'licenseos_integrity_check()',
            '$apiKeyHash',
            '// === End LicenseOS Integrity Guard ===',
        ];
            
        $missing = [];
        foreach ($requiredMarkers as $marker) {
            if (strpos($content, $marker) === false) {
                $missing[] = $marker;
            }
        }
            
        if (!empty($missing)) {
            return [
                'status' => 'incomplete',
                'reason' => 'Missing code markers: ' . implode(', ', array_map(function($m) {
                    return '"' . substr($m, 0, 50) . '..."';
                }, $missing)),
                'markers' => $missing,
            ];
        }
            
        return [
            'status' => 'success',
            'verified' => true,
            'code_length' => strlen($content),
        ];
    }
}