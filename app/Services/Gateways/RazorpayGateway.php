<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Services\Gateways;

class RazorpayGateway implements PaymentGatewayInterface
{
    public function charge(float $amount, string $currency, array $options = []): array
    {
        return [
            'gateway' => 'razorpay',
            'payment_id' => 'pay_' . uniqid(),
            'amount' => $amount,
            'currency' => $currency,
            'status' => 'success',
        ];
    }

    public function refund(string $paymentId, float $amount): array
    {
        return [
            'gateway' => 'razorpay',
            'refund_id' => 'rfnd_' . uniqid(),
            'amount' => $amount,
            'status' => 'refunded',
        ];
    }

    public function createCustomer(array $data): string
    {
        return 'cust_' . uniqid();
    }

    public function getSupportedCurrencies(): array
    {
        return ['INR'];
    }

    public function getSupportedRegions(): array
    {
        return ['IN'];
    }
}
