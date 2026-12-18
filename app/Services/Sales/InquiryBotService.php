<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Services\Sales;

use App\Models\Product;
use App\Models\SalesInquiry;
use App\Models\SalesMessage;
use App\Models\User;

/**
 * 询价机器人：分步收集客户需求，必要信息齐全后通知授权销售人员。
 * 机器人回复不构成接待权锁定。
 */
class InquiryBotService
{
    /** 触发通知的必要字段 */
    public const REQUIRED_KEYS = ['name', 'contact', 'use_case'];

    /**
     * 按产品类型生成问题序列（企业管理类问规模/部署，技术类问现有系统/接口）。
     */
    public function questionsFor(Product $product): array
    {
        $technical = in_array($product->type, [
            'api_service', 'laravel_package', 'source_code', 'script',
            'chrome_extension', 'figma_plugin', 'wp_plugin', 'wp_theme', 'shopify_app',
        ], true);

        $questions = [
            ['key' => 'name', 'question' => __('sales.bot_q_name'), 'required' => true],
            ['key' => 'company', 'question' => __('sales.bot_q_company'), 'required' => false],
            ['key' => 'contact', 'question' => __('sales.bot_q_contact'), 'required' => true],
            ['key' => 'industry', 'question' => __('sales.bot_q_industry'), 'required' => false],
        ];

        if ($technical) {
            $questions[] = ['key' => 'existing_systems', 'question' => __('sales.bot_q_existing_systems'), 'required' => false];
        } else {
            $questions[] = ['key' => 'company_size', 'question' => __('sales.bot_q_company_size'), 'required' => false];
        }

        $questions = array_merge($questions, [
            ['key' => 'use_case', 'question' => __('sales.bot_q_use_case'), 'required' => true],
            ['key' => 'pain_points', 'question' => __('sales.bot_q_pain_points'), 'required' => false],
            ['key' => 'goals', 'question' => __('sales.bot_q_goals'), 'required' => false],
            ['key' => 'deployment_env', 'question' => __('sales.bot_q_deployment_env'), 'required' => false],
            ['key' => 'purchase_timeline', 'question' => __('sales.bot_q_purchase_timeline'), 'required' => false],
            ['key' => 'budget_range', 'question' => __('sales.bot_q_budget_range'), 'required' => false],
            ['key' => 'extra_notes', 'question' => __('sales.bot_q_extra_notes'), 'required' => false],
        ]);

        return $questions;
    }

    /**
     * 创建询价会话并发出首个机器人问题。
     */
    public function start(Product $product, User $customer): SalesInquiry
    {
        $questions = $this->questionsFor($product);

        $inquiry = SalesInquiry::create([
            'product_id' => $product->id,
            'customer_user_id' => $customer->id,
            'needs' => [],
            'bot_questions' => $questions,
            'bot_step' => 0,
            'status' => 'collecting',
            'last_activity_at' => now(),
        ]);

        $this->botSay($inquiry, __('sales.bot_welcome', ['product' => $product->name]));
        $this->botSay($inquiry, $questions[0]['question'] . __('sales.bot_skip_hint'));

        return $inquiry;
    }

    /**
     * 客户回答当前问题；返回是否仍有后续问题。
     */
    public function answer(SalesInquiry $inquiry, string $text): bool
    {
        $questions = $inquiry->bot_questions ?? [];
        $step = (int) $inquiry->bot_step;
        if ($step >= count($questions)) {
            return false;
        }

        $current = $questions[$step];
        $needs = $inquiry->needs ?? [];
        $skip = trim($text) === __('sales.bot_skip_word') && !($current['required'] ?? false);
        $needs[$current['key']] = $skip ? null : trim($text);

        $inquiry->update([
            'needs' => $needs,
            'bot_step' => $step + 1,
            'last_activity_at' => now(),
        ]);

        // 必要信息齐全 → 通知授权销售人员（仅一次）
        if ($inquiry->status === 'collecting' && $this->requiredCollected($needs)) {
            app(ProfessionalSalesService::class)->notifyAuthorizedSales($inquiry);
        }

        // 已有销售接待后机器人不再追问
        if ($inquiry->isAssigned()) {
            return false;
        }

        $next = $questions[$step + 1] ?? null;
        if ($next) {
            $this->botSay($inquiry, $next['question'] . __('sales.bot_skip_hint'));
            return true;
        }

        $this->botSay($inquiry, __('sales.bot_done'));
        return false;
    }

    public function requiredCollected(array $needs): bool
    {
        foreach (self::REQUIRED_KEYS as $key) {
            if (trim((string) ($needs[$key] ?? '')) === '') {
                return false;
            }
        }
        return true;
    }

    public function botSay(SalesInquiry $inquiry, string $body): SalesMessage
    {
        return SalesMessage::create([
            'inquiry_id' => $inquiry->id,
            'sender_type' => 'bot',
            'body' => $body,
            'is_human' => false,
            'created_at' => now(),
        ]);
    }
}