<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\Activation;
use App\Models\Product;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class IntegrityController extends Controller
{
    public function report(Request $request)
    {
        $request->validate([
            'domain'        => 'required|string|max:255',
            'code_hash'     => 'nullable|string',
            'fingerprint'   => 'nullable|string',
            'api_key_hash'  => 'nullable|string',
            'license_key'   => 'nullable|string',
            'api_key'       => 'nullable|string',
            'product_slug'  => 'nullable|string',
        ]);

        $domain       = $request->input('domain');
        $codeHash     = $request->input('code_hash');
        $apiKeyHash   = $request->input('api_key_hash');
        $licenseKey   = $request->input('license_key', '');
        $apiKey       = $request->input('api_key', '');
        $productSlug  = $request->input('product_slug', '');
        $fingerprint  = (string) $request->input('fingerprint', '');

        // 查找产品
        $product = null;
        if ($productSlug) {
            $product = Product::where('slug', $productSlug)->first();
        }

        // 获取预期哈希
        $expectedCodeHash   = $product ? SiteSetting::get("integrity_hash_{$productSlug}", '') : '';
        $expectedApiKeyHash = $product ? SiteSetting::get("integrity_api_key_hash_{$productSlug}", '') : '';

        // 比对哈希
        $codeHashMatch   = empty($expectedCodeHash) || ($codeHash === $expectedCodeHash);
        $apiKeyHashMatch = empty($expectedApiKeyHash) || ($apiKeyHash === $expectedApiKeyHash);
        $isValid         = $codeHashMatch && $apiKeyHashMatch;

        // 查找许可证
        $license = null;
        if ($licenseKey) {
            $license = License::where('license_key', $licenseKey)->first();
        }

        // 记录日志
        DB::table('domain_integrity_logs')->insert([
            'product_id'    => $product?->id,
            'license_id'    => $license?->id,
            'domain'        => $domain,
            'code_hash'     => $codeHash,
            'expected_hash' => $expectedCodeHash,
            'api_key_hash'  => $apiKeyHash,
            'is_valid'      => $isValid,
            'ip_address'    => $request->ip(),
            'created_at'    => now(),
        ]);

        if (!$isValid) {
            Log::warning('[IntegrityGuard] 代码篡改检测', [
                'domain'       => $domain,
                'product'      => $productSlug,
                'code_match'   => $codeHashMatch,
                'api_key_match' => $apiKeyHashMatch,
            ]);

            // 标记许可证为篡改
            if ($license) {
                $license->update([
                    'is_tampered' => true,
                    'tampered_at' => now(),
                ]);

                // 同时更新该域名的激活记录篡改状态（永久作废，重新激活不能复活）
                $actUpdate = ['is_tampered' => true, 'tampered_at' => now()];
                if ($fingerprint !== '') {
                    $actUpdate['fingerprint'] = $fingerprint;
                }
                Activation::where('license_id', $license->id)
                    ->where('domain', $domain)
                    ->update($actUpdate);
            }

            // 将域名加入黑名单
            $blacklist = json_decode(SiteSetting::get('blacklisted_domains', '[]'), true) ?: [];
            if (!in_array($domain, $blacklist)) {
                $blacklist[] = $domain;
                SiteSetting::set('blacklisted_domains', json_encode($blacklist));
            }

            // 站点指纹一并拉黑：换域名也逃不掉
            if ($fingerprint !== '') {
                $fpList = json_decode((string) SiteSetting::get('blacklisted_fingerprints', '[]'), true) ?: [];
                if (!in_array($fingerprint, $fpList)) {
                    $fpList[] = $fingerprint;
                    SiteSetting::set('blacklisted_fingerprints', json_encode($fpList));
                }
            }

            return response()->json([
                'status'  => 'tampered',
                'message' => 'Code integrity check failed. Your domain has been recorded.',
            ]);
        }

        // 正常上报也记录站点指纹，便于管理员解封时按指纹清理黑名单
        if ($license && $domain && $fingerprint !== '') {
            Activation::where('license_id', $license->id)
                ->where('domain', $domain)
                ->update(['fingerprint' => $fingerprint]);
        }

        return response()->json([
            'status'  => 'ok',
            'message' => 'Integrity check passed.',
        ]);
    }
}
