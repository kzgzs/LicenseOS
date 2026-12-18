<?php

namespace Tests\Feature;

use App\Models\Activation;
use App\Models\ApiKey;
use App\Models\License;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Services\LicenseProtectionInjector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesTestData;
use Tests\TestCase;
use ZipArchive;

class LicenseSecurityTest extends TestCase
{
    use CreatesTestData;
    use RefreshDatabase;

    private function makeLicense(Product $product, array $attrs = []): License
    {
        return License::create(array_merge([
            'tenant_id' => $product->tenant_id,
            'product_id' => $product->id,
            'license_key' => 'TEST-' . strtoupper(\Illuminate\Support\Str::random(12)),
            'status' => 'active',
            'max_domains' => 5,
            'expire_at' => now()->addYear(),
            'is_trial' => false,
        ], $attrs));
    }

    private function makeApiKey($tenant): string
    {
        $key = 'key-' . \Illuminate\Support\Str::random(20);
        ApiKey::create(['tenant_id' => $tenant->id, 'key' => $key, 'active' => true]);
        return $key;
    }

    private function makeZip(array $files): string
    {
        $path = tempnam(sys_get_temp_dir(), 'los_sec_');
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();
        return $path;
    }

    private function zipContent(string $path, string $name): ?string
    {
        $zip = new ZipArchive();
        $zip->open($path);
        $c = $zip->getFromName($name);
        $zip->close();
        return $c === false ? null : $c;
    }

    public function test_old_license_rejected_after_product_rebuild(): void
    {
        $tenant = $this->makeTenant();
        $product = $this->makeProduct($tenant, ['slug' => 'rebuild-target']);
        $license = $this->makeLicense($product);
        $apiKey = $this->makeApiKey($tenant);
        $headers = ['X-API-KEY' => $apiKey];

        // 场景一：产品被删除（软删除，证书仍在）→ 旧证书必须判不匹配
        $product->delete();

        $res = $this->postJson('/api/v2/license/check', [
            'license_key' => $license->license_key,
            'product' => 'rebuild-target',
            'domain' => 'buyer.example',
        ], $headers);
        $res->assertOk()->assertJsonPath('status', 'invalid')->assertJsonPath('reason', 'product_mismatch');

        $res = $this->postJson('/api/v2/license/activate', [
            'license_key' => $license->license_key,
            'product' => 'rebuild-target',
            'domain' => 'buyer.example',
        ], $headers);
        $res->assertOk()->assertJsonPath('status', 'invalid')->assertJsonPath('reason', 'product_mismatch');

        // 场景二：彻底删除后重建（同 slug、新 id，旧证书随清理消失）→ 旧密钥一律无效
        $product->forceDelete();
        $this->makeProduct($tenant, ['slug' => 'rebuild-target']);

        $res = $this->postJson('/api/v2/license/check', [
            'license_key' => $license->license_key,
            'product' => 'rebuild-target',
            'domain' => 'buyer.example',
        ], $headers);
        $res->assertOk()->assertJsonPath('status', 'invalid');
    }

    public function test_check_without_product_keeps_backward_compatibility(): void
    {
        $tenant = $this->makeTenant();
        $product = $this->makeProduct($tenant);
        $license = $this->makeLicense($product);
        $apiKey = $this->makeApiKey($tenant);

        $res = $this->postJson('/api/v2/license/check', [
            'license_key' => $license->license_key,
        ], ['X-API-KEY' => $apiKey]);
        $res->assertOk()->assertJsonPath('status', 'valid');
    }

    public function test_expired_license_returns_expired(): void
    {
        $tenant = $this->makeTenant();
        $product = $this->makeProduct($tenant);
        $license = $this->makeLicense($product, ['expire_at' => now()->subDay()]);
        $apiKey = $this->makeApiKey($tenant);

        $res = $this->postJson('/api/v2/license/check', [
            'license_key' => $license->license_key,
            'product' => $product->slug,
        ], ['X-API-KEY' => $apiKey]);
        $res->assertOk()->assertJsonPath('status', 'expired');
    }

    public function test_tampered_activation_returns_tampered(): void
    {
        $tenant = $this->makeTenant();
        $product = $this->makeProduct($tenant);
        $license = $this->makeLicense($product);
        Activation::create([
            'license_id' => $license->id,
            'domain' => 'buyer.example',
            'is_tampered' => true,
            'tampered_at' => now(),
        ]);
        $apiKey = $this->makeApiKey($tenant);

        $res = $this->postJson('/api/v2/license/check', [
            'license_key' => $license->license_key,
            'product' => $product->slug,
            'domain' => 'buyer.example',
        ], ['X-API-KEY' => $apiKey]);
        $res->assertOk()->assertJsonPath('status', 'tampered');
    }

    public function test_blacklisted_domain_returns_suspended(): void
    {
        $tenant = $this->makeTenant();
        $product = $this->makeProduct($tenant);
        $license = $this->makeLicense($product);
        $apiKey = $this->makeApiKey($tenant);
        SiteSetting::set('blacklisted_domains', json_encode(['evil.example']));

        $res = $this->postJson('/api/v2/license/check', [
            'license_key' => $license->license_key,
            'product' => $product->slug,
            'domain' => 'evil.example',
        ], ['X-API-KEY' => $apiKey]);
        $res->assertOk()->assertJsonPath('status', 'suspended');
    }

    public function test_wp_injection_embeds_sdk_hash_guard(): void
    {
        $injector = app(LicenseProtectionInjector::class);
        $zipPath = $this->makeZip([
            'my-plugin/my-plugin.php' => "<?php\n/**\n * Plugin Name: Sec Plugin\n * Version: 1.0.0\n */\nif (!defined('ABSPATH')) exit;\n",
        ]);
        $slug = 'sec-plugin';
        $this->assertTrue($injector->inject($zipPath, 'https://example.com/api/v2', 'test-api-key-1234567890', $slug, 'wp_plugin'));

        $main = (string) $this->zipContent($zipPath, 'my-plugin/my-plugin.php');
        $sdk = (string) $this->zipContent($zipPath, 'my-plugin/includes/licenseos/licenseos-sdk.php');
        $expectedHash = hash('sha256', $sdk);

        $this->assertStringContainsString('SDK file integrity verification', $main);
        $this->assertStringContainsString($expectedHash, $main);
        $this->assertStringContainsString('licenseos-risk-gate', $main);
        $this->assertStringContainsString('安全警告', $main);
        $this->assertSame($expectedHash, SiteSetting::get("sdk_hash_{$slug}"));
        $this->assertSame('success', $injector->verifyInjection($zipPath)['status']);
        @unlink($zipPath);
    }

    public function test_generic_hooks_embed_sdk_hash_and_block_on_tamper(): void
    {
        $injector = app(LicenseProtectionInjector::class);
        $apiUrl = 'https://example.com/api/v2';
        $apiKey = 'test-api-key-1234567890';

        // PHP Web App：入口钩子内嵌 SDK 哈希，篡改即输出风险页并 exit
        $zipPath = $this->makeZip(['composer.json' => '{}', 'index.php' => "<?php\necho 1;\n"]);
        $this->assertTrue($injector->inject($zipPath, $apiUrl, $apiKey, 'sec-webapp', 'web_app'));
        $sdkHash = hash('sha256', (string) $this->zipContent($zipPath, 'includes/licenseos/licenseos-sdk.php'));
        $hook = (string) $this->zipContent($zipPath, 'index.php');
        $this->assertStringContainsString($sdkHash, $hook);
        $this->assertStringContainsString('LICENSEOS_TAMPERED', $hook);
        $this->assertStringContainsString('sdk-tampered', $hook);
        $this->assertStringContainsString('exit;', $hook);
        $this->assertTrue($injector->uninject($zipPath));
        $this->assertStringNotContainsString('LICENSEOS_TAMPERED', (string) $this->zipContent($zipPath, 'index.php'));
        @unlink($zipPath);

        // Python：入口哈希校验 + 环境变量冻结
        $zipPath = $this->makeZip(['requirements.txt' => "requests\n", 'main.py' => "print(1)\n"]);
        $this->assertTrue($injector->inject($zipPath, $apiUrl, $apiKey, 'sec-script', 'script'));
        $sdkHash = hash('sha256', (string) $this->zipContent($zipPath, 'lib/licenseos/licenseos_sdk.py'));
        $hook = (string) $this->zipContent($zipPath, 'main.py');
        $this->assertStringContainsString($sdkHash, $hook);
        $this->assertStringContainsString('LICENSEOS_TAMPERED', $hook);
        $this->assertTrue($injector->uninject($zipPath));
        $hookAfter = (string) $this->zipContent($zipPath, 'main.py');
        $this->assertStringNotContainsString('LicenseOS SDK Integrity', $hookAfter);
        $this->assertStringNotContainsString('=== LicenseOS Hook ===', $hookAfter);
        @unlink($zipPath);

        // Go：VerifySDK 哈希校验 + Tampered 置位
        $zipPath = $this->makeZip(['go.mod' => "module example.com/app\n\ngo 1.21\n", 'main.go' => "package main\n\nfunc main() {\n}\n"]);
        $this->assertTrue($injector->inject($zipPath, $apiUrl, $apiKey, 'sec-go', 'api_service'));
        $sdkHash = hash('sha256', (string) $this->zipContent($zipPath, 'internal/licenseos/licenseos.go'));
        $hook = (string) $this->zipContent($zipPath, 'main.go');
        $this->assertStringContainsString('licenseos.VerifySDK', $hook);
        $this->assertStringContainsString($sdkHash, $hook);
        $this->assertStringContainsString('licenseos.Tampered = true', $hook);
        @unlink($zipPath);
    }

    public function test_create_page_puts_upload_before_type_selection(): void
    {
        $tenant = $this->makeTenant();
        $user = $this->makeUser(['role' => 'developer', 'tenant_id' => $tenant->id]);
        $this->actingAs($user);

        $res = $this->get(route('developer.products.create'));
        $res->assertOk();
        $html = $res->getContent();
        $uploadPos = strpos($html, 'id="zip-upload-section"');
        $typePos = strpos($html, 'id="product-type"');
        $this->assertNotFalse($uploadPos);
        $this->assertNotFalse($typePos);
        $this->assertLessThan($typePos, $uploadPos, '上传区必须位于类型选择之前');
    }
}