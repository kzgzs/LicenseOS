<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Services\Gateways;

interface PaymentGatewayInterface
{
    public function charge(float $amount, string $currency, array $options = []): array;
    public function refund(string $paymentId, float $amount): array;
    public function createCustomer(array $data): string;
    public function getSupportedCurrencies(): array;
    public function getSupportedRegions(): array;
}
