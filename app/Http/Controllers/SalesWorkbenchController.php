<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Http\Controllers;

use App\Models\SalesActivityLog;
use App\Models\SalesAuthorization;
use App\Models\SalesInquiry;
use App\Models\SalesProfile;
use App\Models\SalesPurchaseLink;
use App\Models\SalesQuote;
use App\Models\SalesSettlement;
use App\Models\SalesViolation;
use App\Services\Sales\ProfessionalSalesService;
use Illuminate\Http\Request;

/**
 * 专业销售独立工作台（移动端友好）：
 * 待处理询价、接待会话、报价、专属链接、结算、纪律申诉。
 * 仅能访问自己被授权接待的客户。
 */
class SalesWorkbenchController extends Controller
{
    public function __construct(
        protected ProfessionalSalesService $sales,
    ) {}

    protected function profile(Request $request): SalesProfile
    {
        $profile = $request->user()->salesProfile;
        abort_unless($profile && $profile->isActive(), 403, __('sales.profile_required'));
        return $profile;
    }

    /**
     * 工作台首页：按状态分栏统计 + 待处理列表。
     */
    public function dashboard(Request $request)
    {
        $profile = $this->profile($request);
        $productIds = SalesAuthorization::active()->where('sales_profile_id', $profile->id)->pluck('product_id');

        // 新询价（未接待、我有授权）
        $newInquiries = SalesInquiry::whereIn('product_id', $productIds)
            ->whereNull('assigned_sales_profile_id')
            ->whereIn('status', ['notified'])
            ->with('product')->latest()->limit(20)->get();

        // 我的接待（按状态分栏）
        $myInquiries = SalesInquiry::where('assigned_sales_profile_id', $profile->id)
            ->with(['product', 'quotes'])
            ->latest('last_activity_at')->limit(100)->get();

        $buckets = [
            'negotiating' => $myInquiries->where('status', 'assigned'),
            'quoted' => $myInquiries->where('status', 'quoted'),
            'won' => $myInquiries->where('status', 'won'),
            'closed' => $myInquiries->whereIn('status', ['lost', 'abandoned', 'expired']),
        ];

        $pendingQuotes = SalesQuote::where('sales_profile_id', $profile->id)->where('status', 'pending_approval')->count();
        $settlements = SalesSettlement::where('sales_profile_id', $profile->id)->latest()->limit(10)->get();
        $settlementSummary = [
            'observation' => (float) SalesSettlement::where('sales_profile_id', $profile->id)->where('status', 'pending_observation')->sum('amount'),
            'ready' => (float) SalesSettlement::where('sales_profile_id', $profile->id)->whereIn('status', ['ready', 'partial'])->sum('amount'),
            'paid' => (float) SalesSettlement::where('sales_profile_id', $profile->id)->where('status', 'paid')->sum('amount'),
        ];
        $violations = SalesViolation::where('sales_profile_id', $profile->id)->latest()->limit(5)->get();
        $currencySymbol = \App\Models\SiteSetting::get('currency_symbol', '¥');

        return view('sales.dashboard', compact(
            'profile', 'newInquiries', 'buckets', 'pendingQuotes',
            'settlements', 'settlementSummary', 'violations', 'currencySymbol'
        ));
    }

    /**
     * 资格申请表单。
     */
    public function applyForm(Request $request)
    {
        $existing = $request->user()->salesProfile;
        return view('sales.apply', compact('existing'));
    }

    public function apply(Request $request)
    {
        $user = $request->user();
        if ($user->salesProfile && in_array($user->salesProfile->status, ['pending', 'trial', 'active', 'suspended'], true)) {
            return back()->with('error', __('sales.apply_exists'));
        }

        $sessionCode = (string) session('captcha_code', '');
        if ($sessionCode === '' || strtolower((string) $request->input('captcha', '')) !== $sessionCode) {
            return back()->withErrors(['captcha' => '图形验证码不正确，请重新输入。'])->withInput();
        }
        session()->forget('captcha_code');

        $data = $request->validate([
            'real_name' => 'required|string|max:100',
            'phone' => 'required|string|max:50',
            'wechat' => 'required|string|max:100',
            'id_card' => ['required', 'string', 'regex:/^\d{17}[\dXx]$/'],
            'region' => 'required|string|max:100',
            'address' => 'required|string|max:255',
            'company' => 'nullable|string|max:191',
            'industry_experience' => 'required|string|max:2000',
            'sales_experience' => 'required|string|max:2000',
            'client_resources' => 'nullable|string|max:2000',
            'compliance_commitment' => 'accepted',
        ], [
            'real_name.required' => '请填写真实姓名。',
            'phone.required' => '请填写联系电话。',
            'wechat.required' => '请填写微信号。',
            'id_card.required' => '请填写身份证号。',
            'id_card.regex' => '身份证号格式不正确（应为18位）。',
            'region.required' => '请填写所在地区。',
            'address.required' => '请填写详细地址。',
            'industry_experience.required' => '请填写行业经验。',
            'sales_experience.required' => '请填写销售经验。',
            'compliance_commitment.accepted' => '请勾选合规承诺。',
        ]);

        SalesProfile::updateOrCreate(
            ['user_id' => $user->id],
            array_merge($data, [
                'compliance_commitment' => true,
                'status' => 'pending',
                'reviewed_by' => null,
                'reviewed_at' => null,
                'review_note' => null,
            ])
        );

        return redirect()->route('sales.apply')->with('success', __('sales.apply_submitted'));
    }

    /**
     * 询价会话（销售视角）：
     * - 我接待的：完整资料与沟通；
     * - 未接待且我有授权：脱敏摘要 + 发送消息争取接待权；
     * - 他人已接待：仅通用提示，不泄露任何身份与私密内容。
     */
    public function inquiry(Request $request, int $id)
    {
        $profile = $this->profile($request);
        $inquiry = SalesInquiry::with(['product', 'customer', 'assignedSales'])->findOrFail($id);

        $mine = $inquiry->assigned_sales_profile_id === $profile->id;
        $authorization = $this->sales->effectiveAuthorization($profile, $inquiry->product_id);

        if (!$mine && !$authorization) {
            abort(403);
        }

        $takenByOther = $inquiry->isAssigned() && !$mine;
        $messages = collect();
        $needs = [];
        $quotes = collect();
        $links = collect();

        if ($mine) {
            $messages = $inquiry->messages()->oldest('id')->get();
            $needs = $inquiry->needs ?? [];
            $quotes = $inquiry->quotes()->latest('version')->get();
            $links = SalesPurchaseLink::whereIn('quote_id', $quotes->pluck('id'))->latest()->get();
        } elseif (!$takenByOther) {
            // 脱敏摘要：仅接单所需信息，不含称呼/联系方式
            $all = $inquiry->needs ?? [];
            $needs = array_intersect_key($all, array_flip(['industry', 'company_size', 'existing_systems', 'use_case', 'deployment_env', 'purchase_timeline', 'budget_range']));
        }

        $currencySymbol = \App\Models\SiteSetting::get('currency_symbol', '¥');

        return view('sales.inquiry', compact(
            'profile', 'inquiry', 'mine', 'takenByOther', 'authorization',
            'messages', 'needs', 'quotes', 'links', 'currencySymbol'
        ));
    }

    /**
     * 发送人工消息（首条成功者原子锁定接待权）。
     */
    public function sendMessage(Request $request, int $id)
    {
        $profile = $this->profile($request);
        $request->validate(['body' => 'required|string|max:2000']);
        $inquiry = SalesInquiry::findOrFail($id);

        $this->sales->sendSalesMessage($profile, $inquiry, $request->input('body'));

        return redirect()->route('sales.inquiry', $id);
    }

    /**
     * 轮询消息（仅我接待的会话）。
     */
    public function poll(Request $request, int $id)
    {
        $profile = $this->profile($request);
        $inquiry = SalesInquiry::findOrFail($id);
        abort_unless($inquiry->assigned_sales_profile_id === $profile->id, 403);

        $after = (int) $request->query('after', 0);
        $messages = $inquiry->messages()->where('id', '>', $after)->oldest('id')->get()
            ->map(fn ($m) => [
                'id' => $m->id,
                'sender_type' => $m->sender_type,
                'body' => $m->body,
                'time' => $m->created_at?->format('m-d H:i'),
            ]);

        return response()->json(['messages' => $messages, 'status' => $inquiry->status]);
    }

    /**
     * 创建报价（权限边界内自动生效，超出转审批）。
     */
    public function storeQuote(Request $request, int $id)
    {
        $profile = $this->profile($request);
        $inquiry = SalesInquiry::findOrFail($id);

        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'deployment_fee' => 'nullable|numeric|min:0',
            'service_fee' => 'nullable|numeric|min:0',
            'maintenance_fee' => 'nullable|numeric|min:0',
            'license_months' => 'required|integer|min:1|max:1200',
            'update_months' => 'required|integer|min:0|max:1200',
            'deliverables' => 'nullable|string|max:2000',
            'payment_terms' => 'nullable|string|max:1000',
            'valid_until' => 'nullable|date|after:now',
        ]);

        $quote = $this->sales->createQuote($profile, $inquiry, $data);

        $msg = $quote->status === 'pending_approval'
            ? __('sales.quote_pending_approval_ok')
            : __('sales.quote_created_ok');

        return redirect()->route('sales.inquiry', $id)->with('success', $msg);
    }

    public function sendQuote(Request $request, int $id, SalesQuote $quote)
    {
        $profile = $this->profile($request);
        abort_unless($quote->inquiry_id === $id, 404);
        $this->sales->sendQuote($profile, $quote);

        return back()->with('success', __('sales.quote_sent_ok'));
    }

    public function createLink(Request $request, int $id, SalesQuote $quote)
    {
        $profile = $this->profile($request);
        abort_unless($quote->inquiry_id === $id, 404);
        $link = $this->sales->createPurchaseLink($profile, $quote);

        return back()->with('success', __('sales.link_created_ok'))->with('link_url', $link->url());
    }

    public function revokeLink(Request $request, int $id, SalesPurchaseLink $link)
    {
        $profile = $this->profile($request);
        abort_unless($link->quote->sales_profile_id === $profile->id, 403);
        $this->sales->revokeLink($request->user(), $link, __('sales.link_revoked_by_sales'));

        return back()->with('success', __('sales.link_revoked_ok'));
    }

    public function abandon(Request $request, int $id)
    {
        $profile = $this->profile($request);
        $request->validate(['reason' => 'required|string|max:500']);
        $inquiry = SalesInquiry::findOrFail($id);
        $this->sales->abandon($profile, $inquiry, $request->input('reason'));

        return redirect()->route('sales.dashboard')->with('success', __('sales.abandoned_ok'));
    }

    /**
     * 我的结算账。
     */
    public function settlements(Request $request)
    {
        $profile = $this->profile($request);
        $settlements = SalesSettlement::where('sales_profile_id', $profile->id)
            ->with(['order.product'])->latest()->paginate(20);
        $currencySymbol = \App\Models\SiteSetting::get('currency_symbol', '¥');

        return view('sales.settlements', compact('settlements', 'currencySymbol'));
    }

    /**
     * 违规申诉。
     */
    public function appeal(Request $request, SalesViolation $violation)
    {
        $profile = $this->profile($request);
        abort_unless($violation->sales_profile_id === $profile->id, 403);
        $request->validate(['appeal_text' => 'required|string|max:2000']);

        $violation->update([
            'appeal_text' => $request->input('appeal_text'),
            'appeal_status' => 'pending',
        ]);

        return back()->with('success', __('sales.appeal_submitted'));
    }
}