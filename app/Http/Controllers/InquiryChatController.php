<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Http\Controllers;

use App\Models\SalesInquiry;
use App\Models\SalesQuote;
use App\Services\Sales\InquiryBotService;
use App\Services\Sales\ProfessionalSalesService;
use Illuminate\Http\Request;

/**
 * 客户询价会话：机器人需求收集 + 与接待销售私密沟通 + 报价确认。
 */
class InquiryChatController extends Controller
{
    public function __construct(
        protected InquiryBotService $bot,
        protected ProfessionalSalesService $sales,
    ) {}

    protected function ownInquiry(Request $request, int $id): SalesInquiry
    {
        $inquiry = SalesInquiry::with(['product', 'assignedSales.user'])->findOrFail($id);
        abort_unless($inquiry->customer_user_id === $request->user()->id, 403);
        return $inquiry;
    }

    public function show(Request $request, int $id)
    {
        $inquiry = $this->ownInquiry($request, $id);
        $messages = $inquiry->messages()->oldest('id')->get();
        $quotes = $inquiry->quotes()->whereIn('status', ['sent', 'accepted', 'won'])->latest('version')->get();
        $botActive = !$inquiry->isAssigned()
            && (int) $inquiry->bot_step < count($inquiry->bot_questions ?? [])
            && !$inquiry->isClosed();
        $currencySymbol = \App\Models\SiteSetting::get('currency_symbol', '¥');

        return view('inquiries.chat', compact('inquiry', 'messages', 'quotes', 'botActive', 'currencySymbol'));
    }

    /**
     * 客户回复：机器人收集阶段交给机器人，接待后转为人工沟通。
     */
    public function reply(Request $request, int $id)
    {
        $request->validate(['body' => 'required|string|max:2000']);
        $inquiry = $this->ownInquiry($request, $id);
        abort_if($inquiry->isClosed(), 403);

        $body = trim($request->input('body'));
        $botActive = !$inquiry->isAssigned()
            && (int) $inquiry->bot_step < count($inquiry->bot_questions ?? []);

        if ($botActive) {
            $this->bot->answer($inquiry, $body);
        } else {
            $this->sales->sendCustomerMessage($inquiry, $request->user(), $body);
        }

        return redirect()->route('inquiries.chat', $id);
    }

    /**
     * 轮询消息（JSON）。
     */
    public function poll(Request $request, int $id)
    {
        $inquiry = $this->ownInquiry($request, $id);
        $after = (int) $request->query('after', 0);
        $messages = $inquiry->messages()->where('id', '>', $after)->oldest('id')->get()
            ->map(fn ($m) => [
                'id' => $m->id,
                'sender_type' => $m->sender_type,
                'body' => $m->body,
                'time' => $m->created_at?->format('m-d H:i'),
            ]);

        return response()->json([
            'messages' => $messages,
            'status' => $inquiry->status,
            'assigned' => $inquiry->isAssigned(),
        ]);
    }

    /**
     * 客户确认报价。
     */
    public function acceptQuote(Request $request, int $id, SalesQuote $quote)
    {
        $inquiry = $this->ownInquiry($request, $id);
        abort_unless($quote->inquiry_id === $inquiry->id, 403);
        $this->sales->acceptQuote($request->user(), $quote);

        return back()->with('success', __('sales.quote_accepted_ok'));
    }
}