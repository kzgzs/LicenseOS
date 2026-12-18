<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;

class ValidateApiKey
{
    public function handle(Request $request, Closure $next): mixed
    {
        $key = $request->header('X-API-KEY') ?? $request->query('api_key');

        if (!$key) {
            return response()->json([
                'error' => 'unauthorized',
                'message' => 'API key is required. Pass it via X-API-KEY header.',
            ], 401);
        }

        $apiKey = ApiKey::where('key', $key)
            ->where('active', true)
            ->with('tenant')
            ->first();

        if (!$apiKey) {
            return response()->json([
                'error' => 'unauthorized',
                'message' => 'Invalid or inactive API key.',
            ], 403);
        }

        if (!$apiKey->tenant->isActive()) {
            return response()->json([
                'error' => 'forbidden',
                'message' => 'Tenant account is suspended.',
            ], 403);
        }

        $request->merge(['_api_key' => $apiKey]);
        app()->instance('current_tenant', $apiKey->tenant);

        return $next($request);
    }
}
