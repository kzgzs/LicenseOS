<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Mail;

use App\Models\ProjectContract;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReviewInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public ProjectContract $contract,
        public string $reviewerName,
        public string $revieweeName
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('mail.review_invitation_subject', ['project' => $this->contract->project->title]),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.review-invitation',
        );
    }
}
