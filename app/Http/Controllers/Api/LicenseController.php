<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Services\LicenseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LicenseController extends Controller
{
    public function __construct(
        protected LicenseService $licenseService,
    ) {}

    public function activate(Request $request)
    {
        $request->validate([
            'license_key' => 'required|string',
            'domain' => 'required|string',
        ]);

        // 产品绑定校验：旧产品（已删除/重建）的证书不能激活到新产品
        if ($resp = $this->verifyProductBinding($request)) {
            return $resp;
        }

        $result = $this->licenseService->activate(
            $request->input('license_key'),
            $request->input('domain'),
            $request->ip(),
        );

        return response()->json($result);
    }

    public function check(Request $request)
    {
        $request->validate([
            'license_key' => 'required|string',
        ]);

        $result = $this->licenseService->check($request->input('license_key'));

        // 1. 许可证不存在，直接返回
        if ($result['status'] === 'invalid') {
            return response()->json($result);
        }

        // 1.5 产品绑定校验：证书必须属于当前请求的产品（防旧证书复用漏洞）
        if ($resp = $this->verifyProductBinding($request)) {
            return $resp;
        }
        $productSlug = (string) $request->input('product', '');
        if ($productSlug !== '') {
            $result['product_slug'] = $productSlug;
        }

        // 2. 篡改检查：is_tampered=true 时强制返回 tampered 状态
        if (!empty($result['is_tampered'])) {
            $result['status'] = 'tampered';
            $result['tamper_warning'] = '许可证因检测到代码篡改已被暂停，请联系平台管理员';
            return response()->json($result);
        }

        // 3. 黑名单检查：请求域名在 blacklisted_domains 中时返回 suspended 状态
        $rawBlacklist = (string) SiteSetting::get('blacklisted_domains', '');
        $blacklistedDomains = json_decode($rawBlacklist, true);
        if (!is_array($blacklistedDomains)) {
            $blacklistedDomains = array_filter(array_map('trim', explode(',', $rawBlacklist)));
        }
        $domain = $request->input('domain', '');
        if ($domain && in_array($domain, $blacklistedDomains)) {
            $result['status'] = 'suspended';
            $result['tamper_warning'] = '此域名已被平台暂停授权，请联系平台管理员';
            return response()->json($result);
        }

        // 3.5 站点指纹黑名单：换域名也逃不掉
        $fingerprint = (string) $request->input('fingerprint', '');
        if ($fingerprint !== '') {
            $fpList = json_decode((string) SiteSetting::get('blacklisted_fingerprints', '[]'), true) ?: [];
            if (in_array($fingerprint, $fpList)) {
                $result['status'] = 'suspended';
                $result['tamper_warning'] = '此站点已被平台暂停授权，请联系平台管理员';
                return response()->json($result);
            }
        }

        // 4. 正常返回许可证状态
        return response()->json($result);
    }

    /**
     * 校验请求中的 product（slug）与许可证归属是否一致。
     * 产品删除重建后 id 变化，旧证书必须失效。未传 product 时保持旧行为兼容。
     */
    private function verifyProductBinding(Request $request)
    {
        $productSlug = (string) $request->input('product', '');
        if ($productSlug === '') {
            return null;
        }
        $product = Product::where('slug', $productSlug)->first();
        $license = License::where('license_key', $request->input('license_key'))->first();
        if (!$product || !$license || (int) $license->product_id !== (int) $product->id) {
            return response()->json([
                'status' => 'invalid',
                'reason' => 'product_mismatch',
                'message' => '许可证与当前产品不匹配（产品可能已删除重建），请重新购买并激活。',
            ]);
        }
        return null;
    }

    /**
     * SDK 调用此端点确认 mu-plugin 删除请求合法，然后执行本地删除。
     *
     * 流程：
     * 1. 平台 uninjectNow 调用 WP 站点的 SDK 端点
     * 2. SDK 回调平台 removeGuardian 验证删除请求合法性
     * 3. 平台返回确认后 SDK 执行本地 mu-plugin 文件删除
     *
     * POST /api/v2/license/remove-guardian
     */
    public function removeGuardian(Request $request)
    {
        $request->validate([
            'product_slug' => 'required|string',
            'license_key'  => 'required|string',
            'domain'       => 'required|string',
        ]);

        $productSlug = $request->input('product_slug');
        $licenseKey  = $request->input('license_key');
        $domain      = $request->input('domain');

        // 验证产品存在
        $product = Product::where('slug', $productSlug)->first();
        if (!$product) {
            return response()->json(['status' => 'error', 'message' => 'Product not found.'], 404);
        }

        // 验证许可证合法且域名匹配
        $license = License::where('license_key', $licenseKey)
            ->where('product_id', $product->id)
            ->first();

        if (!$license) {
            return response()->json(['status' => 'error', 'message' => 'License not found.'], 404);
        }

        $domainMatch = $license->activations()
            ->where('domain', $domain)
            ->exists();

        if (!$domainMatch) {
            return response()->json(['status' => 'error', 'message' => 'Domain not activated.'], 403);
        }

        // 检查该产品是否已清除注入记录
        $latestPackage = $product->versions()->latest('id')->first();
        $guardianActive = $latestPackage && !empty($latestPackage->injection_modules);

        Log::info('[removeGuardian] SDK 请求删除 mu-plugin', [
            'product' => $productSlug,
            'domain'  => $domain,
            'guardian_active' => $guardianActive,
        ]);

        return response()->json([
            'status'            => 'ok',
            'delete_mu_plugin'  => true,
            'guardian_active'   => $guardianActive,
            'message'           => 'Guardian removal authorized.',
        ]);
    }
}
