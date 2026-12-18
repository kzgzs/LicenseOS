<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Console\Commands;

use App\Models\SalesActivityLog;
use App\Models\SalesInquiry;
use App\Models\SiteSetting;
use App\Models\User;
use App\Notifications\SalesNotification;
use Illuminate\Console\Command;

/**
 * 接待权跟进检查：超时提醒销售，长期失联转平台复核。
 * 客户暂无回应不自动取消接待权。
 */
class CheckSalesFollowUp extends Command
{
    protected $signature = 'sales:follow-up-check';

    protected $description = '检查专业销售接待跟进时限（提醒/复核）';

    public function handle(): int
    {
        $reviewHours = (int) SiteSetting::get('sales_follow_up_review_hours', '120');
        $reminded = 0;
        $escalated = 0;

        SalesInquiry::whereNotNull('assigned_sales_profile_id')
            ->whereNotIn('status', ['won', 'lost', 'abandoned', 'expired'])
            ->whereNotNull('follow_up_deadline')
            ->with(['assignedSales.user', 'product'])
            ->chunkById(200, function ($inquiries) use ($reviewHours, &$reminded, &$escalated) {
                foreach ($inquiries as $inquiry) {
                    if ($inquiry->follow_up_deadline->isFuture()) {
                        continue;
                    }
                    $salesUser = $inquiry->assignedSales?->user;
                    $idleHours = $inquiry->last_activity_at ? $inquiry->last_activity_at->diffInHours(now()) : 0;

                    // 超过复核时限：通知平台介入
                    if ($idleHours >= $reviewHours) {
                        SalesActivityLog::record('follow_up_review_required', [
                            'idle_hours' => $idleHours,
                        ], $inquiry->id, $inquiry->assigned_sales_profile_id);
                        User::whereIn('role', ['super_admin', 'moderator'])->each(function ($admin) use ($inquiry) {
                            $admin->notify(new SalesNotification(
                                __('sales.notify_followup_review_title'),
                                __('sales.notify_followup_review_message', ['id' => $inquiry->id]),
                                url('/admin/sales-inquiries/' . $inquiry->id . '/edit'),
                            ));
                        });
                        $inquiry->update(['follow_up_deadline' => now()->addHours($reviewHours)]);
                        $escalated++;
                        continue;
                    }

                    // 每日最多提醒一次
                    if ($inquiry->last_reminded_at && $inquiry->last_reminded_at->gt(now()->subDay())) {
                        continue;
                    }
                    if ($salesUser) {
                        $salesUser->notify(new SalesNotification(
                            __('sales.notify_followup_title'),
                            __('sales.notify_followup_message', ['product' => $inquiry->product?->name ?? '']),
                            route('sales.inquiry', $inquiry->id),
                        ));
                    }
                    SalesActivityLog::record('follow_up_reminded', [], $inquiry->id, $inquiry->assigned_sales_profile_id);
                    $inquiry->update(['last_reminded_at' => now()]);
                    $reminded++;
                }
            });

        $this->info("提醒 {$reminded} 条，转复核 {$escalated} 条");
        return self::SUCCESS;
    }
}