<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Services\Sms;

interface SmsProvider
{
    /**
     * Send an SMS message.
     *
     * @param string $phone Phone number (e.g. 13800138000)
     * @param string $templateId Template ID from the provider
     * @param array $params Template variables (key-value)
     * @return bool Success or failure
     */
    public function send(string $phone, string $templateId, array $params = []): bool;
}
