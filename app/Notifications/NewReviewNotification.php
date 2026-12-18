<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Notifications;

use App\Models\Review;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewReviewNotification extends Notification
{
    use Queueable;

    public function __construct(protected Review $review) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => __('notification.new_review_title'),
            'message' => __('notification.new_review_message', [
                'product' => $this->review->product?->name ?? 'N/A',
                'rating' => $this->review->rating,
            ]),
            'review_id' => $this->review->id,
            'icon' => 'star',
            'url' => route('developer.reviews.index'),
        ];
    }
}
