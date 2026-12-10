<?php

namespace App\Http\Controllers;

use App\Mail\CustomerUpdateMail;
use App\Models\AccountDeletionRequest;
use App\Models\ActivityLog;
use App\Models\BusinessProfile;
use App\Models\Customer;
use App\Models\Feedback;
use App\Models\HelpContent;
use App\Models\Inquiry;
use App\Models\LoginHistory;
use App\Models\Task;
use App\Models\User;
use App\Services\AiCommandService;
use App\Services\BackupService;
use App\Services\MessagingService;
use App\Services\NotificationService;
use App\Services\SpreadsheetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminOpsController extends Controller
{
    // --- Inquiry Management (Admin & Manager & Staff view/respond) ---

    public function inquiries(Request $request): View
    {
        $query = Inquiry::with(['user', 'customer', 'assignee']);
        $user = auth()->user();

        if (! $user->hasRole('admin', 'manager')) {
            $query->where('assigned_to', $user->id);
        }

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('inquiry_number', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($cat = $request->query('category')) {
            $query->where('category', $cat);
        }

        $inquiries = $query->latest()->paginate(12)->withQueryString();
        $staffMembers = User::where('status', 'active')->where('role', '!=', 'user')->orderBy('name')->get();

        $stats = [
            'new' => Inquiry::where('status', 'new')->count(),
            'follow_up' => Inquiry::where('status', 'follow_up')->count(),
            'responded' => Inquiry::where('status', 'responded')->count(),
            'converted' => Inquiry::where('status', 'converted')->count(),
        ];

        return view('admin.inquiries', compact('inquiries', 'staffMembers', 'stats'));
    }

    public function updateInquiry(Request $request, Inquiry $inquiry): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Inquiry::STATUSES)],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'follow_up_date' => ['nullable', 'date'],
            'admin_response' => ['nullable', 'string', 'max:2500'],
            'internal_notes' => ['nullable', 'string', 'max:2500'],
        ]);

        $payload = [
            'status' => $data['status'],
            'assigned_to' => ! empty($data['assigned_to']) ? (int) $data['assigned_to'] : $inquiry->assigned_to,
            'follow_up_date' => $data['follow_up_date'] ?? $inquiry->follow_up_date,
            'internal_notes' => $data['internal_notes'] ?? $inquiry->internal_notes,
        ];

        if (! empty(trim((string) ($data['admin_response'] ?? '')))) {
            $payload['admin_response'] = trim($data['admin_response']);
            $payload['responded_at'] = now();
            if ($inquiry->user_id) {
                NotificationService::notify(
                    'inquiry_response',
                    "Response to Inquiry {$inquiry->inquiry_number}",
                    Str::limit($payload['admin_response'], 120),
                    route('user.inquiries'),
                    $inquiry->user_id,
                    $inquiry->business_id
                );
            }
            $profile = BusinessProfile::current();
            if ($inquiry->email) {
                MessagingService::dispatchEmailEvent(
                    'inquiries',
                    $inquiry->email,
                    new CustomerUpdateMail(
                        "Response to Inquiry {$inquiry->inquiry_number}: {$inquiry->subject}",
                        "Inquiry Update {$inquiry->inquiry_number}",
                        $inquiry->name ?: 'Customer',
                        $payload['admin_response'],
                        'View Your Inquiries',
                        route('user.inquiries'),
                        $profile
                    ),
                    "Inquiry response email {$inquiry->inquiry_number}",
                    $profile
                );
            }

            MessagingService::dispatchWhatsAppEvent(
                'inquiries',
                $inquiry->phone,
                "Response from {$profile->business_name} for Inquiry {$inquiry->inquiry_number} ({$inquiry->subject}):\n{$payload['admin_response']}",
                $inquiry->email,
                $inquiry->customer_id,
                $profile
            );
        }

        $inquiry->update($payload);
        ActivityLog::record('admin', 'inquiry_updated', "Updated inquiry {$inquiry->inquiry_number} ({$inquiry->status}).");

        return back()->with('success', "Inquiry {$inquiry->inquiry_number} updated.");
    }

    public function convertInquiryToCustomer(Inquiry $inquiry): RedirectResponse
    {
        if ($inquiry->customer_id) {
            return back()->with('error', 'This inquiry is already linked to a CRM Customer.');
        }

        $customer = Customer::where('email', $inquiry->email)->first();
        if (! $customer) {
            $customer = Customer::create([
                'business_id' => $inquiry->business_id,
                'name' => $inquiry->name,
                'email' => $inquiry->email,
                'phone' => $inquiry->phone,
                'company' => $inquiry->company,
                'segment' => 'lead',
                'status' => 'active',
                'notes' => "Converted from Inquiry {$inquiry->inquiry_number}: {$inquiry->subject}",
                'created_by' => auth()->id(),
            ]);
        }

        $inquiry->update([
            'customer_id' => $customer->id,
            'status' => 'converted',
        ]);

        ActivityLog::record('crm', 'inquiry_converted', "Converted inquiry {$inquiry->inquiry_number} to customer {$customer->name}.");

        return back()->with('success', "Inquiry converted to CRM Customer '{$customer->name}'.");
    }

    public function exportInquiries(SpreadsheetService $sheets): StreamedResponse
    {
        $rows = Inquiry::with('assignee')->latest()->get()->map(fn (Inquiry $i) => [
            $i->inquiry_number,
            $i->created_at?->toDateTimeString(),
            $i->name,
            $i->email,
            $i->category,
            $i->subject,
            $i->status,
            $i->assignee?->name ?? 'Unassigned',
            $i->follow_up_date?->toDateString() ?? '-',
        ])->all();

        return $sheets->streamCsv(
            'bizpilot_inquiries_'.date('Ymd').'.csv',
            ['Inquiry #', 'Created', 'Name', 'Email', 'Category', 'Subject', 'Status', 'Assignee', 'Follow-Up Date'],
            $rows
        );
    }

    // --- Feedback Management (Admin & Manager) ---

    public function feedback(Request $request): View
    {
        $query = Feedback::with(['user', 'linkedTask']);

        if ($cat = $request->query('category')) {
            $query->where('category', $cat);
        }
        if ($rating = $request->query('rating')) {
            $query->where('rating', (int) $rating);
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $feedbacks = $query->latest()->paginate(12)->withQueryString();
        $avgRating = round((float) (Feedback::avg('rating') ?? 0), 1);

        return view('admin.feedback', compact('feedbacks', 'avgRating'));
    }

    public function updateFeedback(Request $request, Feedback $feedback): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Feedback::STATUSES)],
            'admin_response' => ['nullable', 'string', 'max:2000'],
        ]);

        $feedback->update([
            'status' => $data['status'],
            'admin_response' => $data['admin_response'] ?? $feedback->admin_response,
        ]);

        if ($feedback->user_id && ! empty($data['admin_response'])) {
            NotificationService::notify(
                'feedback_reply',
                "Update on your Feedback: {$feedback->subject}",
                Str::limit($data['admin_response'], 120),
                route('user.feedback'),
                $feedback->user_id,
                $feedback->business_id
            );
        }

        ActivityLog::record('admin', 'feedback_updated', "Updated feedback #{$feedback->id} to {$data['status']}.");

        return back()->with('success', 'Feedback status and response saved.');
    }

    public function convertFeedbackToTask(Feedback $feedback): RedirectResponse
    {
        if ($feedback->linked_task_id) {
            return back()->with('error', 'This feedback is already converted to a task.');
        }

        $task = Task::create([
            'business_id' => $feedback->business_id,
            'title' => '[Feedback] '.Str::limit($feedback->subject, 130),
            'description' => "Rating: {$feedback->rating}/5 ({$feedback->category})\n\n{$feedback->message}",
            'assigned_to' => auth()->id(),
            'created_by' => auth()->id(),
            'priority' => $feedback->rating <= 2 ? 'high' : 'medium',
            'status' => 'pending',
            'due_date' => now()->addDays(7)->toDateString(),
        ]);

        $feedback->update([
            'linked_task_id' => $task->id,
            'status' => 'in_development',
        ]);

        ActivityLog::record('tasks', 'feedback_converted', "Converted feedback #{$feedback->id} into Task #{$task->id}.");

        return back()->with('success', 'Feedback converted into an operational development task.');
    }

    // --- Content, Changelog, FAQs & Help CMS ---

    public function contentIndex(Request $request): View
    {
        $type = $request->query('type', 'all');
        $items = HelpContent::when($type !== 'all', fn ($q) => $q->where('type', $type))
            ->orderBy('sort_order')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.content', compact('items', 'type'));
    }

    public function storeContent(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(HelpContent::TYPES)],
            'category' => ['nullable', 'string', 'max:60'],
            'version' => ['nullable', 'string', 'max:30'],
            'title' => ['required', 'string', 'max:200'],
            'summary' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string', 'max:10000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        HelpContent::create([
            ...$data,
            'slug' => Str::slug($data['title']).'-'.strtolower(Str::random(4)),
            'sort_order' => $data['sort_order'] ?? 0,
            'is_published' => true,
            'created_by' => auth()->id(),
            'published_at' => now(),
        ]);

        ActivityLog::record('admin', 'content_created', "Published {$data['type']}: {$data['title']}.");

        return back()->with('success', 'Content published cleanly.');
    }

    public function toggleContent(HelpContent $helpContent): RedirectResponse
    {
        $helpContent->update(['is_published' => ! $helpContent->is_published]);

        return back()->with('success', 'Publish status toggled.');
    }

    public function destroyContent(HelpContent $helpContent): RedirectResponse
    {
        $helpContent->delete();

        return back()->with('success', 'Content item deleted.');
    }

    // --- Account Deletion Requests Governance (Admin Only) ---

    public function deletionRequests(): View
    {
        $requests = AccountDeletionRequest::with(['user', 'reviewer'])
            ->latest('requested_at')
            ->paginate(15);

        return view('admin.deletion-requests', compact('requests'));
    }

    public function reviewDeletionRequest(Request $request, AccountDeletionRequest $deletionRequest): RedirectResponse
    {
        if ($deletionRequest->status !== 'pending') {
            return back()->with('error', 'This deletion request has already been processed.');
        }

        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'admin_decision_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($deletionRequest, $data) {
            $deletionRequest->update([
                'status' => $data['decision'],
                'reviewed_by' => auth()->id(),
                'admin_decision_notes' => $data['admin_decision_notes'] ?? null,
                'reviewed_at' => now(),
            ]);

            $targetUser = $deletionRequest->user;
            if ($targetUser) {
                if ($data['decision'] === 'approved') {
                    // Retain financial/invoice records for compliance; deactivate & revoke all sessions
                    $targetUser->update([
                        'status' => 'inactive',
                        'deactivated_at' => now(),
                    ]);
                    if (Schema::hasTable('sessions')) {
                        DB::table('sessions')->where('user_id', $targetUser->id)->delete();
                    }
                    ActivityLog::record('privacy', 'deletion_approved', "Approved deletion & deactivated user {$targetUser->email} (financial records retained).");
                } else {
                    NotificationService::notify(
                        'account_privacy',
                        'Account Deletion Request Reviewed',
                        $data['admin_decision_notes'] ?: 'Your deletion request was declined by an administrator.',
                        route('user.settings'),
                        $targetUser->id
                    );
                    ActivityLog::record('privacy', 'deletion_rejected', "Rejected deletion request for {$targetUser->email}.");
                }
            }
        });

        return back()->with('success', "Deletion request marked as {$data['decision']}.");
    }

    // --- Advanced Audit & Security Logs Explorer ---

    public function auditLogs(Request $request): View
    {
        $logsQuery = ActivityLog::with('user')->latest();
        if ($search = trim((string) $request->query('q', ''))) {
            $logsQuery->where(fn ($q) => $q->where('description', 'like', "%{$search}%")->orWhere('action', 'like', "%{$search}%"));
        }
        if ($module = $request->query('module')) {
            $logsQuery->where('module', $module);
        }
        if ($userId = $request->query('user_id')) {
            $logsQuery->where('user_id', $userId);
        }
        if ($start = $request->query('start_date')) {
            $logsQuery->whereDate('created_at', '>=', $start);
        }
        if ($end = $request->query('end_date')) {
            $logsQuery->whereDate('created_at', '<=', $end);
        }

        $logs = $logsQuery->paginate(20)->withQueryString();

        $loginEvents = LoginHistory::with('user')
            ->when($request->boolean('failed_only'), fn ($q) => $q->where('succeeded', false))
            ->latest('created_at')
            ->limit(25)
            ->get();

        $modules = ActivityLog::select('module')->distinct()->orderBy('module')->pluck('module');
        $users = User::orderBy('name')->get(['id', 'name', 'email']);

        return view('admin.audit-logs', compact('logs', 'loginEvents', 'modules', 'users'));
    }

    // --- Centralized Admin Settings & Backups ---

    public function settings(BackupService $backups): View
    {
        $profile = BusinessProfile::current();
        $backupFiles = $backups->listBackups();

        return view('admin.settings', compact('profile', 'backupFiles'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:150'],
            'brand_primary_color' => ['nullable', 'string', 'max:20'],
            'app_version' => ['required', 'string', 'max:30'],
            'maintenance_mode' => ['nullable', 'boolean'],
            'logo_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'favicon_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,ico,webp', 'max:1024'],
            'session_timeout_mins' => ['nullable', 'integer', 'min:15', 'max:1440'],
            'support_sla_hours' => ['nullable', 'integer', 'min:1', 'max:168'],
            'mail_mailer' => ['nullable', Rule::in(['log', 'smtp', 'sendmail', 'array', 'brevo', 'resend', 'email_webhook'])],
            'mail_host' => ['nullable', 'string', 'max:350'],
            'mail_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'mail_encryption' => ['nullable', Rule::in(['tls', 'ssl', 'none'])],
            'mail_username' => ['nullable', 'string', 'max:150'],
            'mail_password' => ['nullable', 'string', 'max:200'],
            'mail_from_address' => ['nullable', 'email', 'max:150'],
            'mail_from_name' => ['nullable', 'string', 'max:120'],
            'mail_auto_enabled' => ['nullable', 'boolean'],
            'mail_events' => ['nullable', 'array'],
            'wa_mode' => ['nullable', Rule::in(['link_only', 'webhook', 'meta_cloud'])],
            'wa_webhook_url' => $request->input('wa_mode') === 'webhook'
                ? ['nullable', 'url', 'max:255']
                : ['nullable', 'string', 'max:255'],
            'wa_phone_number_id' => ['nullable', 'string', 'max:100'],
            'wa_access_token' => ['nullable', 'string', 'max:1500'],
            'wa_auto_enabled' => ['nullable', 'boolean'],
            'wa_events' => ['nullable', 'array'],
            'ai_provider' => ['nullable', Rule::in(['local', 'openai', 'gemini'])],
            'ai_model' => ['nullable', 'string', 'max:100'],
            'ai_base_url' => ['nullable', 'url', 'max:255'],
            'ai_api_key' => ['nullable', 'string', 'max:300'],
        ]);

        $profile = BusinessProfile::current();
        $prevMail = $profile->mail_settings ?? [];
        $prevWa = $profile->whatsapp_settings ?? [];
        $prevAi = $profile->ai_settings ?? [];

        $mailHost = rtrim(trim((string) ($data['mail_host'] ?? ($prevMail['host'] ?? ''))), ',');
        $mailFrom = ! empty($data['mail_from_address']) ? trim((string) $data['mail_from_address']) : ($prevMail['from_address'] ?? null);
        $rawMailUser = ! empty($data['mail_username']) ? trim((string) $data['mail_username']) : ($prevMail['username'] ?? null);
        if ($mailHost && str_contains(strtolower($mailHost), 'gmail') && $rawMailUser && ! str_contains($rawMailUser, '@') && $mailFrom) {
            $rawMailUser = $mailFrom;
        }
        $rawMailPass = (string) ($data['mail_password'] ?? '');
        $cleanMailPass = $rawMailPass !== ''
            ? (str_contains(strtolower($mailHost), 'gmail')
                ? preg_replace('/\s+/', '', $rawMailPass)
                : trim($rawMailPass))
            : ($prevMail['password'] ?? null);

        $payload = [
            'business_name' => $data['business_name'],
            'brand_primary_color' => ($data['brand_primary_color'] ?? null) ?: '#059669',
            'app_version' => $data['app_version'],
            'maintenance_mode' => $request->boolean('maintenance_mode'),
            'security_settings' => [
                'session_timeout_mins' => (int) ($data['session_timeout_mins'] ?? 120),
                'support_sla_hours' => (int) ($data['support_sla_hours'] ?? 24),
            ],
            'mail_settings' => [
                'mailer' => $data['mail_mailer'] ?? ($prevMail['mailer'] ?? config('mail.default', 'log')),
                'host' => $mailHost ?: null,
                'port' => ! empty($data['mail_port']) ? (int) $data['mail_port'] : ($prevMail['port'] ?? 587),
                'encryption' => $data['mail_encryption'] ?? ($prevMail['encryption'] ?? 'tls'),
                'username' => $rawMailUser,
                'password' => $cleanMailPass,
                'from_address' => $mailFrom,
                'from_name' => $data['mail_from_name'] ?? ($prevMail['from_name'] ?? $data['business_name']),
                'auto_enabled' => $request->has('mail_controls_present')
                    ? $request->boolean('mail_auto_enabled')
                    : ($prevMail['auto_enabled'] ?? true),
                'events' => $request->has('mail_controls_present')
                    ? collect(['welcome', 'orders', 'invoices', 'payments', 'tickets', 'inquiries', 'reminders'])
                        ->mapWithKeys(fn ($k) => [$k => (bool) data_get($data['mail_events'] ?? [], $k, false)])
                        ->all()
                    : ($prevMail['events'] ?? [
                        'welcome' => true,
                        'orders' => true,
                        'invoices' => true,
                        'payments' => true,
                        'tickets' => true,
                        'inquiries' => true,
                        'reminders' => true,
                    ]),
            ],
            'whatsapp_settings' => [
                'mode' => $data['wa_mode'] ?? ($prevWa['mode'] ?? 'link_only'),
                'webhook_url' => ! empty($data['wa_webhook_url']) && filter_var(trim((string) $data['wa_webhook_url']), FILTER_VALIDATE_URL)
                    ? trim((string) $data['wa_webhook_url'])
                    : (($data['wa_mode'] ?? ($prevWa['mode'] ?? 'link_only')) === 'webhook' ? null : ($prevWa['webhook_url'] ?? null)),
                'phone_number_id' => ! empty($data['wa_phone_number_id'])
                    ? (preg_replace('/\D+/', '', (string) $data['wa_phone_number_id']) ?: null)
                    : (preg_replace('/\D+/', '', (string) ($prevWa['phone_number_id'] ?? '')) ?: null),
                'access_token' => ! empty($data['wa_access_token'])
                    ? (preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\s]+/u', '', (string) $data['wa_access_token']) ?: null)
                    : ($prevWa['access_token'] ?? null),
                'auto_enabled' => $request->has('wa_controls_present')
                    ? $request->boolean('wa_auto_enabled')
                    : ($prevWa['auto_enabled'] ?? true),
                'events' => $request->has('wa_controls_present')
                    ? collect(['orders', 'invoices', 'payments', 'tickets', 'inquiries', 'reminders', 'welcome'])
                        ->mapWithKeys(fn ($k) => [$k => (bool) data_get($data['wa_events'] ?? [], $k, false)])
                        ->all()
                    : ($prevWa['events'] ?? [
                        'orders' => true,
                        'invoices' => true,
                        'payments' => true,
                        'tickets' => true,
                        'inquiries' => true,
                        'reminders' => true,
                        'welcome' => true,
                    ]),
            ],
            'ai_settings' => [
                'provider' => $data['ai_provider'] ?? ($prevAi['provider'] ?? config('services.ai.provider', 'local')),
                'model' => $data['ai_model'] ?? ($prevAi['model'] ?? config('services.ai.model', 'gpt-4o-mini')),
                'base_url' => $data['ai_base_url'] ?? ($prevAi['base_url'] ?? config('services.ai.base_url')),
                'api_key' => ! empty($data['ai_api_key']) ? $data['ai_api_key'] : ($prevAi['api_key'] ?? null),
            ],
        ];

        $dir = public_path('uploads/branding');
        if ($request->hasFile('logo_file')) {
            File::ensureDirectoryExists($dir);
            $f = $request->file('logo_file');
            $name = 'logo_'.time().'.'.$f->getClientOriginalExtension();
            $f->move($dir, $name);
            $payload['logo_path'] = 'uploads/branding/'.$name;
        }
        if ($request->hasFile('favicon_file')) {
            File::ensureDirectoryExists($dir);
            $f = $request->file('favicon_file');
            $name = 'favicon_'.time().'.'.$f->getClientOriginalExtension();
            $f->move($dir, $name);
            $payload['favicon_path'] = 'uploads/branding/'.$name;
        }

        if ($profile->exists) {
            $profile->update($payload);
        } else {
            $payload['user_id'] = auth()->id();
            $payload['status'] = 'active';
            $payload['currency'] = 'INR';
            $payload['currency_symbol'] = '₹';
            $payload['default_tax_rate'] = 18.00;
            $payload['invoice_prefix'] = 'INV-';
            BusinessProfile::create($payload);
        }
        ActivityLog::record('admin', 'settings_updated', 'Updated platform settings, SMTP mail, WhatsApp, AI & branding configuration.');

        return back()->with('success', 'System, Mail, WhatsApp & AI settings saved.');
    }

    public function sendTestEmail(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'test_email' => ['required', 'email', 'max:150'],
        ]);

        $profile = BusinessProfile::current();
        $mailer = MessagingService::effectiveMailDriver($profile);
        $res = MessagingService::sendMailable(
            $data['test_email'],
            new CustomerUpdateMail(
                "Test Email from {$profile->business_name}",
                'SMTP & Mail Delivery Test',
                'Administrator',
                "Your BizPilot mail transport ('{$mailer}') is working properly.\nTimestamp: ".now()->toDateTimeString()
            ),
            'Admin test email'
        );

        return back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function sendTestWhatsApp(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'test_phone' => ['required', 'string', 'min:8', 'max:30'],
        ]);

        $profile = BusinessProfile::current();
        $res = MessagingService::dispatchWhatsApp(
            $data['test_phone'],
            "Hello from {$profile->business_name}! Your BizPilot WhatsApp auto-notification setup is working.",
            $profile
        );

        return back()->with($res['sent'] ? 'success' : 'error', $res['detail']);
    }

    public function disableAutoWhatsApp(): RedirectResponse
    {
        $profile = BusinessProfile::current();
        if ($profile->exists) {
            $wa = $profile->whatsapp_settings ?? [];
            $wa['mode'] = 'link_only';
            $wa['auto_enabled'] = false;
            $profile->update(['whatsapp_settings' => $wa]);
        }
        ActivityLog::record('admin', 'whatsapp_reverted', 'Reverted WhatsApp dispatch mode to manual link-only.');

        return back()->with('success', 'Auto-WhatsApp turned OFF (reverted to manual wa.me links). Saved API/webhook settings were kept safely.');
    }

    public function testAiConnection(): RedirectResponse
    {
        $status = AiCommandService::providerStatus();
        if (! $status['external_ready']) {
            return back()->with('success', 'Built-in Local Hindi/English AI Operations Engine is active and healthy (no external API key configured).');
        }

        $provider = $status['provider'];
        $apiKey = (string) config('services.ai.api_key', '');
        $model = (string) config('services.ai.model', 'gpt-4o-mini');

        try {
            if ($provider === 'openai') {
                $baseUrl = rtrim((string) config('services.ai.base_url', 'https://api.openai.com/v1'), '/');
                $res = Http::withToken($apiKey)->timeout(8)->post($baseUrl.'/chat/completions', [
                    'model' => $model,
                    'max_tokens' => 15,
                    'messages' => [['role' => 'user', 'content' => 'Say OK']],
                ]);
                if ($res->successful()) {
                    return back()->with('success', "OpenAI ({$model}) connected successfully.");
                }

                return back()->with('error', 'OpenAI API responded with status '.$res->status());
            }
            if ($provider === 'gemini') {
                $res = Http::timeout(8)->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
                    'contents' => [['parts' => [['text' => 'Say OK']]]],
                ]);
                if ($res->successful()) {
                    return back()->with('success', "Google Gemini ({$model}) connected successfully.");
                }

                return back()->with('error', 'Gemini API responded with status '.$res->status());
            }
        } catch (\Throwable $e) {
            return back()->with('error', 'AI API check failed: '.$e->getMessage());
        }

        return back()->with('success', $status['label']);
    }

    public function createBackup(Request $request, BackupService $backups): RedirectResponse
    {
        $type = $request->input('type', 'db');
        if ($type === 'code') {
            $file = $backups->createCodeBackup();
            $msg = $file ? "Code backup created: {$file}" : 'ZipArchive extension unavailable for code backup.';
        } else {
            $file = $backups->createDatabaseBackup();
            $msg = "Database SQL backup created: {$file}";
        }

        ActivityLog::record('admin', 'backup_created', $msg);

        return back()->with('success', $msg);
    }

    public function downloadBackup(string $filename, BackupService $backups): BinaryFileResponse
    {
        $safe = basename($filename);
        $path = $backups->backupDirectory().DIRECTORY_SEPARATOR.$safe;
        if (! is_file($path)) {
            abort(404);
        }

        return response()->download($path);
    }
}
