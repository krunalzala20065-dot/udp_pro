<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\BusinessProfile;
use App\Models\Customer;
use App\Models\Feedback;
use App\Models\HelpContent;
use App\Models\Inquiry;
use App\Models\Invoice;
use App\Models\SupportTicket;
use App\Models\SupportTicketReply;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserEngagementController extends Controller
{
    public function tickets(): View
    {
        $user = auth()->user();
        $tickets = SupportTicket::where('customer_email', $user->email)->latest()->paginate(10);

        return view('user_panel.tickets', compact('user', 'tickets'));
    }

    public function showTicket(SupportTicket $ticket): View
    {
        $user = auth()->user();
        if (strcasecmp((string) $ticket->customer_email, (string) $user->email) !== 0) {
            abort(403, 'You cannot access another customer\'s support ticket.');
        }

        $replies = SupportTicketReply::where('ticket_id', $ticket->id)
            ->where('is_internal_note', false)
            ->with('user')
            ->orderBy('created_at')
            ->get();

        return view('user_panel.ticket-show', compact('user', 'ticket', 'replies'));
    }

    public function storeTicket(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:200'],
            'category' => ['required', Rule::in(SupportTicket::CATEGORIES)],
            'priority' => ['required', Rule::in(SupportTicket::PRIORITIES)],
            'message' => ['required', 'string', 'max:2500'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf,txt,doc,docx', 'max:4096'],
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $dir = public_path('uploads/tickets');
            File::ensureDirectoryExists($dir);
            $file = $request->file('attachment');
            $filename = 'tkt_'.$user->id.'_'.time().'_'.Str::random(4).'.'.$file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $attachmentPath = 'uploads/tickets/'.$filename;
        }

        $customer = Customer::where('email', $user->email)->first();
        $bizId = $user->current_business_id ?? BusinessProfile::where('status', 'active')->orderBy('id')->value('id');

        $ticket = SupportTicket::create([
            'business_id' => $bizId,
            'ticket_number' => 'TKT-'.date('Y').'-'.strtoupper(Str::random(5)),
            'customer_id' => $customer?->id,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'subject' => $data['subject'],
            'category' => $data['category'],
            'priority' => $data['priority'],
            'status' => 'open',
            'message' => $data['message'],
            'attachment_path' => $attachmentPath,
        ]);

        NotificationService::notify(
            'support_ticket',
            "New Support Ticket {$ticket->ticket_number}",
            "{$user->name} opened ticket: {$ticket->subject}",
            route('admin.tickets.show', $ticket),
            null,
            $ticket->business_id
        );

        ActivityLog::record('user_portal', 'ticket_created', "User {$user->email} opened ticket {$ticket->ticket_number}.");

        return back()->with('success', "Support ticket {$ticket->ticket_number} submitted!");
    }

    public function replyTicket(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $user = auth()->user();
        if (strcasecmp((string) $ticket->customer_email, (string) $user->email) !== 0) {
            abort(403);
        }

        $data = $request->validate([
            'message' => ['required', 'string', 'max:2500'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf,txt', 'max:4096'],
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $dir = public_path('uploads/tickets');
            File::ensureDirectoryExists($dir);
            $file = $request->file('attachment');
            $filename = 'reply_'.$user->id.'_'.time().'.'.$file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $attachmentPath = 'uploads/tickets/'.$filename;
        }

        SupportTicketReply::create([
            'business_id' => $ticket->business_id,
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'sender_role' => 'user',
            'is_internal_note' => false,
            'message' => $data['message'],
            'attachment_path' => $attachmentPath,
        ]);

        if (in_array($ticket->status, ['waiting_for_user', 'resolved'], true)) {
            $ticket->update(['status' => 'open']);
        }

        NotificationService::notify(
            'support_reply',
            "Customer Replied on {$ticket->ticket_number}",
            Str::limit($data['message'], 120),
            route('admin.tickets.show', $ticket),
            $ticket->assigned_to,
            $ticket->business_id
        );

        ActivityLog::record('user_portal', 'ticket_replied', "Customer replied to ticket {$ticket->ticket_number}.");

        return back()->with('success', 'Your reply has been added to the ticket.');
    }

    public function toggleTicketStatus(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $user = auth()->user();
        if (strcasecmp((string) $ticket->customer_email, (string) $user->email) !== 0) {
            abort(403);
        }

        $action = $request->input('action', 'close');
        if ($action === 'reopen') {
            $ticket->update(['status' => 'open', 'closed_at' => null]);
            $msg = "Ticket {$ticket->ticket_number} has been reopened.";
        } else {
            $ticket->update(['status' => 'closed', 'closed_at' => now()]);
            $msg = "Ticket {$ticket->ticket_number} has been closed.";
        }

        ActivityLog::record('user_portal', 'ticket_status', $msg);

        return back()->with('success', $msg);
    }

    public function rateTicket(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $user = auth()->user();
        if (strcasecmp((string) $ticket->customer_email, (string) $user->email) !== 0) {
            abort(403);
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'rating_comment' => ['nullable', 'string', 'max:500'],
        ]);

        $ticket->update([
            'rating' => $data['rating'],
            'rating_comment' => $data['rating_comment'] ?? null,
        ]);

        ActivityLog::record('user_portal', 'ticket_rated', "Customer rated {$ticket->ticket_number} ({$data['rating']}/5).");

        return back()->with('success', 'Thank you for rating your support experience!');
    }

    public function inquiries(): View
    {
        $user = auth()->user();
        $inquiries = Inquiry::withoutGlobalScope('business')
            ->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('email', $user->email))
            ->latest()
            ->paginate(10);

        return view('user_panel.inquiries', compact('user', 'inquiries'));
    }

    public function storeInquiry(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $data = $request->validate([
            'category' => ['required', Rule::in(Inquiry::CATEGORIES)],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:2500'],
            'company' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);

        $customer = Customer::where('email', $user->email)->first();
        $bizId = $user->current_business_id ?? BusinessProfile::where('status', 'active')->orderBy('id')->value('id');

        $inquiry = Inquiry::create([
            'business_id' => $bizId,
            'user_id' => $user->id,
            'customer_id' => $customer?->id,
            'inquiry_number' => 'INQ-'.date('Y').'-'.strtoupper(Str::random(5)),
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $data['phone'] ?? $user->phone,
            'company' => $data['company'] ?? $customer?->company,
            'category' => $data['category'],
            'subject' => $data['subject'],
            'message' => $data['message'],
            'status' => 'new',
        ]);

        NotificationService::notify(
            'inquiry_new',
            "New Inquiry {$inquiry->inquiry_number}",
            "{$user->name} submitted a {$inquiry->category} inquiry: {$inquiry->subject}",
            route('admin.inquiries'),
            null,
            $inquiry->business_id
        );

        ActivityLog::record('user_portal', 'inquiry_submitted', "Submitted inquiry {$inquiry->inquiry_number}.");

        return back()->with('success', "Inquiry {$inquiry->inquiry_number} submitted! We will respond soon.");
    }

    public function followUpInquiry(Inquiry $inquiry): RedirectResponse
    {
        $user = auth()->user();
        if ((int) $inquiry->user_id !== (int) $user->id && strcasecmp($inquiry->email, $user->email) !== 0) {
            abort(403);
        }

        $inquiry->update([
            'status' => 'follow_up',
            'follow_up_date' => now()->addDay()->toDateString(),
        ]);

        NotificationService::notify(
            'inquiry_followup',
            "Follow-Up Requested on {$inquiry->inquiry_number}",
            "{$user->name} requested an update on inquiry {$inquiry->inquiry_number}.",
            route('admin.inquiries'),
            $inquiry->assigned_to,
            $inquiry->business_id
        );

        return back()->with('success', "Follow-up request recorded for {$inquiry->inquiry_number}.");
    }

    public function feedback(): View
    {
        $user = auth()->user();
        $feedbacks = Feedback::withoutGlobalScope('business')
            ->where('user_id', $user->id)
            ->latest()
            ->paginate(10);

        return view('user_panel.feedback', compact('user', 'feedbacks'));
    }

    public function storeFeedback(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $data = $request->validate([
            'category' => ['required', Rule::in(Feedback::CATEGORIES)],
            'service_name' => ['nullable', 'string', 'max:120'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:2500'],
        ]);

        $bizId = $user->current_business_id ?? BusinessProfile::where('status', 'active')->orderBy('id')->value('id');

        $fb = Feedback::create([
            'business_id' => $bizId,
            'user_id' => $user->id,
            'category' => $data['category'],
            'service_name' => $data['service_name'] ?? null,
            'rating' => $data['rating'],
            'subject' => $data['subject'],
            'message' => $data['message'],
            'status' => 'new',
        ]);

        NotificationService::notify(
            'feedback_received',
            "New Customer Feedback ({$fb->rating}★)",
            "{$user->name}: {$fb->subject}",
            route('admin.feedback'),
            null,
            $fb->business_id
        );

        ActivityLog::record('user_portal', 'feedback_submitted', "Submitted {$fb->category} feedback ({$fb->rating}/5).");

        return back()->with('success', 'Thank you! Your feedback has been received.');
    }

    public function whatsNew(): View
    {
        $user = auth()->user();
        $profile = BusinessProfile::current();
        $releases = HelpContent::withoutGlobalScope('business')
            ->where('type', 'changelog')
            ->where('is_published', true)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();

        $announcements = Announcement::withoutGlobalScope('business')
            ->where('is_active', true)
            ->whereIn('target', ['portal', 'both'])
            ->latest()
            ->get();

        return view('user_panel.whats-new', compact('user', 'profile', 'releases', 'announcements'));
    }

    public function helpCenter(Request $request): View
    {
        $user = auth()->user();
        $profile = BusinessProfile::current();
        $q = trim((string) $request->query('q', ''));
        $type = (string) $request->query('type', 'all');

        $contents = HelpContent::withoutGlobalScope('business')
            ->where('is_published', true)
            ->whereIn('type', ['faq', 'kb', 'guide', 'tutorial'])
            ->when($type !== 'all', fn ($query) => $query->where('type', $type))
            ->when($q !== '', fn ($query) => $query->where(fn ($sub) => $sub->where('title', 'like', "%{$q}%")->orWhere('body', 'like', "%{$q}%")))
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();

        return view('user_panel.help', compact('user', 'profile', 'contents', 'q', 'type'));
    }

    public function downloads(): View
    {
        $user = auth()->user();
        $customer = Customer::where('email', $user->email)->first();
        $invoices = $customer
            ? Invoice::where('customer_id', $customer->id)->latest('issue_date')->get()
            : collect();

        $guides = HelpContent::withoutGlobalScope('business')
            ->whereIn('type', ['guide', 'tutorial'])
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->get();

        return view('user_panel.downloads', compact('user', 'invoices', 'guides'));
    }

    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $user = auth()->user();
        $results = [];

        $customer = Customer::where('email', $user->email)->first();
        if ($customer) {
            Invoice::where('customer_id', $customer->id)
                ->where('invoice_number', 'like', "%{$q}%")
                ->limit(4)
                ->get()
                ->each(function ($inv) use (&$results) {
                    $results[] = [
                        'type' => 'Invoice',
                        'title' => $inv->invoice_number,
                        'subtitle' => strtoupper($inv->status).' · Balance '.$inv->balanceDue(),
                        'url' => route('pay.show', $inv->ensurePaymentToken()),
                    ];
                });
        }

        SupportTicket::where('customer_email', $user->email)
            ->where(fn ($sub) => $sub->where('ticket_number', 'like', "%{$q}%")->orWhere('subject', 'like', "%{$q}%"))
            ->limit(4)
            ->get()
            ->each(function ($t) use (&$results) {
                $results[] = [
                    'type' => 'Ticket',
                    'title' => $t->ticket_number.' — '.$t->subject,
                    'subtitle' => strtoupper($t->status),
                    'url' => route('user.tickets.show', $t),
                ];
            });

        Inquiry::withoutGlobalScope('business')
            ->where('user_id', $user->id)
            ->where(fn ($sub) => $sub->where('inquiry_number', 'like', "%{$q}%")->orWhere('subject', 'like', "%{$q}%"))
            ->limit(4)
            ->get()
            ->each(function ($inq) use (&$results) {
                $results[] = [
                    'type' => 'Inquiry',
                    'title' => $inq->inquiry_number.' — '.$inq->subject,
                    'subtitle' => strtoupper($inq->status),
                    'url' => route('user.inquiries'),
                ];
            });

        HelpContent::withoutGlobalScope('business')
            ->where('is_published', true)
            ->where('title', 'like', "%{$q}%")
            ->limit(4)
            ->get()
            ->each(function ($hc) use (&$results) {
                $results[] = [
                    'type' => strtoupper($hc->type),
                    'title' => $hc->title,
                    'subtitle' => $hc->summary ?: 'Help Center',
                    'url' => route('user.help', ['q' => $hc->title]),
                ];
            });

        return response()->json(['results' => $results]);
    }
}
