<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Services\Gateways;

class AdyenGateway implements PaymentGatewayInterface
{
    public function charge(float $amount, string $currency, array $options = []): array
    {
        return [
            'gateway' => 'adyen',
            'payment_id' => 'ady_' . uniqid(),
            'amount' => $amount,
            'currency' => $currency,
            'status' => 'success',
        ];
    }

    public function refund(string $paymentId, float $amount): array
    {
        return [
            'gateway' => 'adyen',
            'refund_id' => 'ady_re_' . uniqid(),
            'amount' => $amount,
            'status' => 'refunded',
        ];
    }

    public function createCustomer(array $data): string
    {
        return 'ady_cus_' . uniqid();
    }

    public function getSupportedCurrencies(): array
    {
        return ['EUR', 'GBP', 'CHF', 'SEK', 'NOK', 'DKK', 'PLN'];
    }

    public function getSupportedRegions(): array
    {
        return ['EU', 'CH', 'GB', 'NO', 'SE', 'DK'];
    }
}
