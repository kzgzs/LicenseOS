<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace Tests\Feature;

use App\Models\Product;
use App\Models\UpdatePackage;
use App\Services\LicenseProtectionInjector;
use App\Services\ProductTypeDetectorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CreatesTestData;
use Tests\TestCase;
use ZipArchive;

class ProductAutomationTest extends TestCase
{
    use CreatesTestData;
    use RefreshDatabase;

    private string $png1x1 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    private function makeZip(array $files): string
    {
        $path = tempnam(sys_get_temp_dir(), 'los_zip_');
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();
        return $path;
    }

    private function zipNames(string $path): array
    {
        $zip = new ZipArchive();
        $zip->open($path);
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }
        $zip->close();
        return $names;
    }

    private function zipContent(string $path, string $name): ?string
    {
        $zip = new ZipArchive();
        $zip->open($path);
        $c = $zip->getFromName($name);
        $zip->close();
        return $c === false ? null : $c;
    }

    private function wpPluginZip(): string
    {
        return $this->makeZip([
            'my-plugin/my-plugin.php' => "<?php\n/**\n * Plugin Name: My Test Plugin\n * Version: 2.1.0\n * Author: Tester\n * Description: A test plugin.\n */\nif (!defined('ABSPATH')) exit;\n",
            'my-plugin/readme.txt' => "=== My Test Plugin ===\nContributors: tester\nTags: test\nRequires at least: 6.0\nTested up to: 6.7\nRequires PHP: 7.4\n\n== Description ==\nFull description here.\n\n== Installation ==\nUpload and activate.\n\n== FAQ ==\n= Q? =\nA.\n",
            'my-plugin/assets/banner-772x250.png' => base64_decode($this->png1x1),
        ]);
    }

    public function test_type_detection_covers_all_stacks(): void
    {
        $detector = app(ProductTypeDetectorService::class);
        $cases = [
            'wp_plugin' => $this->wpPluginZip(),
            'wp_theme' => $this->makeZip(['style.css' => "/*\nTheme Name: T\n*/\n", 'functions.php' => '<?php ']),
            'script' => $this->makeZip(['requirements.txt' => "requests\n", 'main.py' => "print(1)\n"]),
            'web_app' => $this->makeZip(['package.json' => '{}', 'index.js' => 'console.log(1);']),
            'api_service' => $this->makeZip(['go.mod' => "module example.com/app\n\ngo 1.21\n", 'main.go' => "package main\n\nfunc main() {\n}\n"]),
            'desktop_app' => $this->makeZip(['app.csproj' => '<Project/>', 'Program.cs' => 'app.Run();']),
            'laravel_package' => $this->makeZip(['composer.json' => '{"require":{"laravel/framework":"^11.0"}}', 'src/ServiceProvider.php' => '<?php ']),
            'chrome_extension' => $this->makeZip(['manifest.json' => '{"manifest_version":3,"background":{"service_worker":"bg.js"}}']),
            'figma_plugin' => $this->makeZip(['manifest.json' => '{"editorType":["figma"],"main":"code.js"}']),
            'android_app' => $this->makeZip(['app/src/main/AndroidManifest.xml' => '<manifest/>', 'build.gradle' => 'apply plugin: "com.android.application"']),
            'ios_app' => $this->makeZip(['Info.plist' => '<plist/>', 'App.swift' => 'import SwiftUI']),
            'ebook' => $this->makeZip(['book.pdf' => '%PDF-1.4 test']),
            'course' => $this->makeZip(['lesson-1.mp4' => 'video']),
            'template' => $this->makeZip(['index.html' => '<html></html>']),
        ];
        foreach ($cases as $expected => $zipPath) {
            $this->assertSame($expected, $detector->detect($zipPath)['type'], '识别失败：' . $expected);
            @unlink($zipPath);
        }

        // licenseos.json 声明优先
        $zip = $this->makeZip(['licenseos.json' => '{"type":"script","name":"清单产品"}', 'index.html' => '<html></html>']);
        $r = $detector->detect($zip);
        $this->assertSame('script', $r['type']);
        $this->assertSame('清单产品', $r['manifest']['name']);
        @unlink($zip);
    }

    public function test_parse_zip_auto_fills_type_metadata_and_cover(): void
    {
        Storage::fake('public');
        $tenant = $this->makeTenant();
        $user = $this->makeUser(['role' => 'developer', 'tenant_id' => $tenant->id]);
        $this->actingAs($user);

        $zipPath = $this->wpPluginZip();
        $upload = new UploadedFile($zipPath, 'my-plugin.zip', 'application/zip', null, true);
        $res = $this->postJson(route('developer.products.parse-zip'), ['file' => $upload]);
        $res->assertOk()->assertJsonPath('success', true);
        $m = $res->json('metadata');
        $this->assertSame('wp_plugin', $m['detected_type']);
        $this->assertSame('My Test Plugin', $m['name']);
        $this->assertSame('2.1.0', $m['version']);
        $this->assertNotEmpty($m['cover_path']);
        Storage::disk('public')->assertExists($m['cover_path']);
        $this->assertNotEmpty($m['manifest_template_url']);
        @unlink($zipPath);
    }

    public function test_store_uses_auto_cover_and_keeps_original_uninjected(): void
    {
        Storage::fake('public');
        $tenant = $this->makeTenant();
        $user = $this->makeUser(['role' => 'developer', 'tenant_id' => $tenant->id]);
        $this->actingAs($user);

        $coverPath = 'covers/auto/test_cover.png';
        Storage::disk('public')->put($coverPath, base64_decode($this->png1x1));

        $zipPath = $this->wpPluginZip();
        $upload = new UploadedFile($zipPath, 'my-plugin.zip', 'application/zip', null, true);
        $res = $this->post(route('developer.products.store'), [
            'name' => 'My Test Plugin',
            'slug' => 'my-test-plugin-auto',
            'type' => 'wp_plugin',
            'price' => 99,
            'version' => '2.1.0',
            'file' => $upload,
            'auto_cover_path' => $coverPath,
        ]);
        $res->assertRedirect();
        $res->assertSessionHasNoErrors();
        $product = Product::where('slug', 'my-test-plugin-auto')->firstOrFail();
        $this->assertSame($coverPath, $product->cover_image);

        // 创建阶段绝不注入：原始包原样保存
        $package = UpdatePackage::where('product_id', $product->id)->firstOrFail();
        $this->assertEmpty($package->injection_modules);
        @unlink($zipPath);
    }

    public function test_generic_injection_places_sdk_in_deep_folders(): void
    {
        $injector = app(LicenseProtectionInjector::class);
        $apiUrl = 'https://example.com/api/v2';
        $apiKey = 'test-api-key-1234567890';

        $cases = [
            'web_app' => [
                'files' => ['composer.json' => '{}', 'index.php' => "<?php\necho 1;\n", 'config.php' => "<?php\nreturn [];\n"],
                'sdk' => 'includes/licenseos/licenseos-sdk.php',
                'hookFile' => 'index.php',
                'hookNeedle' => 'includes/licenseos/licenseos-sdk.php',
            ],
            'script' => [
                'files' => ['requirements.txt' => "requests\n", 'main.py' => "print(1)\n"],
                'sdk' => 'lib/licenseos/licenseos_sdk.py',
                'hookFile' => 'main.py',
                'hookNeedle' => 'lib/licenseos/licenseos_sdk.py',
            ],
            'api_service' => [
                'files' => ['go.mod' => "module example.com/app\n\ngo 1.21\n", 'main.go' => "package main\n\nfunc main() {\n}\n"],
                'sdk' => 'internal/licenseos/licenseos.go',
                'hookFile' => 'main.go',
                'hookNeedle' => 'example.com/app/internal/licenseos',
            ],
            'desktop_app' => [
                'files' => ['app.csproj' => '<Project/>', 'Program.cs' => "var app = builder.Build();\napp.Run();\n"],
                'sdk' => 'src/LicenseOS/LicenseOSHelper.cs',
                'hookFile' => 'Program.cs',
                'hookNeedle' => 'LicenseOS Integrity Guard',
            ],
            'chrome_extension' => [
                'files' => ['manifest.json' => '{"manifest_version":3,"background":{"service_worker":"index.js"}}', 'index.js' => "console.log(1);\n"],
                'sdk' => 'lib/licenseos/licenseos-sdk.js',
                'hookFile' => 'index.js',
                'hookNeedle' => './lib/licenseos/licenseos-sdk.js',
            ],
        ];

        foreach ($cases as $type => $case) {
            $slug = 'deep-' . $type;
            $zipPath = $this->makeZip($case['files']);
            $ok = $injector->inject($zipPath, $apiUrl, $apiKey, $slug, $type);
            $this->assertTrue($ok, '注入失败：' . $type);
            $names = $this->zipNames($zipPath);
            $this->assertContains($case['sdk'], $names, '深层 SDK 缺失：' . $type);
            $hook = $this->zipContent($zipPath, $case['hookFile']);
            $this->assertStringContainsString('LicenseOS', $hook);
            $this->assertStringContainsString($case['hookNeedle'], $hook, '钩子路径错误：' . $type);
            $verify = $injector->verifyInjection($zipPath);
            $this->assertSame('success', $verify['status'], '校验失败：' . $type . ' ' . ($verify['reason'] ?? ''));

            // 撤销注入：钩子剥离，恢复干净包
            $this->assertTrue($injector->uninject($zipPath));
            $hookAfter = $this->zipContent($zipPath, $case['hookFile']);
            $this->assertStringNotContainsString('=== LicenseOS Hook ===', $hookAfter);
            $this->assertStringNotContainsString('=== LicenseOS Integrity Guard ===', $hookAfter);
            @unlink($zipPath);
        }
    }

    public function test_content_mode_injection_and_restore(): void
    {
        $injector = app(LicenseProtectionInjector::class);
        $apiUrl = 'https://example.com/api/v2';
        $apiKey = 'test-api-key-1234567890';

        // 电子书：配置 + 完整性清单，无运行时 SDK
        $zipPath = $this->makeZip(['book.pdf' => '%PDF-1.4 test', 'licenseos.json' => '{"name":"我的书","version":"1.0.0"}']);
        $this->assertTrue($injector->inject($zipPath, $apiUrl, $apiKey, 'ebook-demo', 'ebook'));
        $names = $this->zipNames($zipPath);
        $this->assertContains('licenseos.json', $names);
        $this->assertContains('licenseos-integrity.json', $names);
        $cfg = json_decode($this->zipContent($zipPath, 'licenseos.json'), true);
        $this->assertSame('我的书', $cfg['name']); // 开发者元数据保留
        $this->assertSame($apiKey, $cfg['api_key']);
        $verify = $injector->verifyInjection($zipPath);
        $this->assertSame('success', $verify['status']);
        $this->assertSame('content', $verify['mode']);
        $this->assertTrue($injector->uninject($zipPath));
        $namesAfter = $this->zipNames($zipPath);
        $this->assertNotContains('licenseos-integrity.json', $namesAfter);
        $restored = json_decode($this->zipContent($zipPath, 'licenseos.json'), true);
        $this->assertSame('我的书', $restored['name']);
        $this->assertArrayNotHasKey('api_key', $restored);
        @unlink($zipPath);

        // Android：助手类放入深层目录 + 配置清单
        $zipPath = $this->makeZip(['app/src/main/AndroidManifest.xml' => '<manifest/>', 'build.gradle' => 'android {}']);
        $this->assertTrue($injector->inject($zipPath, $apiUrl, $apiKey, 'android-demo', 'android_app'));
        $this->assertContains('app/src/main/java/com/licenseos/sdk/LicenseOSHelper.java', $this->zipNames($zipPath));
        $this->assertSame('success', $injector->verifyInjection($zipPath)['status']);
        $this->assertTrue($injector->uninject($zipPath));
        $this->assertNotContains('app/src/main/java/com/licenseos/sdk/LicenseOSHelper.java', $this->zipNames($zipPath));
        @unlink($zipPath);
    }

    public function test_manifest_templates_exist_for_all_types_and_downloadable(): void
    {
        foreach (array_keys(Product::TYPES) as $type) {
            $file = base_path('app/SDK/manifests/' . $type . '.json');
            $this->assertFileExists($file, '缺少清单模板：' . $type);
            $tpl = json_decode((string) file_get_contents($file), true);
            $this->assertSame($type, $tpl['type']);
            $this->assertArrayHasKey('sdk', $tpl);
            $this->assertArrayHasKey('protection', $tpl);
        }

        $tenant = $this->makeTenant();
        $user = $this->makeUser(['role' => 'developer', 'tenant_id' => $tenant->id]);
        $this->actingAs($user);
        $res = $this->get(route('developer.products.manifest-template', ['type' => 'wp_plugin']));
        $res->assertOk();
        $this->assertStringContainsString('wp_plugin', (string) file_get_contents($res->getFile()->getPathname()));
    }
}