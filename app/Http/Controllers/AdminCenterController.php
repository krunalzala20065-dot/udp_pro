<?php

namespace App\Http\Controllers;

use App\Mail\CustomerUpdateMail;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\BusinessProfile;
use App\Models\Coupon;
use App\Models\SupportTicket;
use App\Models\SupportTicketReply;
use App\Models\User;
use App\Services\MessagingService;
use App\Services\NotificationService;
use App\Services\SpreadsheetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminCenterController extends Controller
{
    // --- Promo Coupons (Admin & Manager) ---

    public function coupons(): View
    {
        $coupons = Coupon::with('creator')->latest()->get();

        return view('admin.coupons', compact('coupons'));
    }

    public function storeCoupon(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:coupons,code'],
            'description' => ['nullable', 'string', 'max:200'],
            'discount_type' => ['required', Rule::in(['percent', 'fixed'])],
            'discount_value' => ['required', 'numeric', 'min:0.01'],
            'min_order_amount' => ['nullable', 'numeric', 'min:0'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $coupon = Coupon::create([
            'code' => strtoupper(trim($data['code'])),
            'description' => $data['description'] ?? null,
            'discount_type' => $data['discount_type'],
            'discount_value' => $data['discount_value'],
            'min_order_amount' => $data['min_order_amount'] ?? 0,
            'max_uses' => $data['max_uses'] ?? null,
            'used_count' => 0,
            'expires_at' => $data['expires_at'] ?? null,
            'is_active' => true,
            'created_by' => auth()->id(),
        ]);

        ActivityLog::record('admin', 'coupon_created', "Created promo coupon {$coupon->code}.");

        return back()->with('success', "Coupon {$coupon->code} created.");
    }

    public function toggleCoupon(Coupon $coupon): RedirectResponse
    {
        $coupon->update(['is_active' => ! $coupon->is_active]);
        $state = $coupon->is_active ? 'activated' : 'paused';
        ActivityLog::record('admin', 'coupon_toggled', "Coupon {$coupon->code} {$state}.");

        return back()->with('success', "Coupon {$coupon->code} {$state}.");
    }

    public function destroyCoupon(Coupon $coupon): RedirectResponse
    {
        $code = $coupon->code;
        $coupon->delete();
        ActivityLog::record('admin', 'coupon_deleted', "Deleted coupon {$code}.");

        return back()->with('success', "Coupon {$code} deleted.");
    }

    // --- Announcements & Broadcasts (Admin & Manager) ---

    public function announcements(): View
    {
        $announcements = Announcement::with('creator')->latest()->get();

        return view('admin.announcements', compact('announcements'));
    }

    public function storeAnnouncement(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:1500'],
            'target' => ['required', Rule::in(Announcement::TARGETS)],
            'type' => ['required', Rule::in(Announcement::TYPES)],
        ]);

        $announcement = Announcement::create([
            ...$data,
            'is_active' => true,
            'created_by' => auth()->id(),
        ]);

        ActivityLog::record('admin', 'announcement_created', "Published announcement '{$announcement->title}' ({$announcement->target}).");

        return back()->with('success', 'Announcement published.');
    }

    public function toggleAnnouncement(Announcement $announcement): RedirectResponse
    {
        $announcement->update(['is_active' => ! $announcement->is_active]);

        return back()->with('success', 'Announcement status updated.');
    }

    public function destroyAnnouncement(Announcement $announcement): RedirectResponse
    {
        $title = $announcement->title;
        $announcement->delete();
        ActivityLog::record('admin', 'announcement_deleted', "Deleted announcement '{$title}'.");

        return back()->with('success', 'Announcement deleted.');
    }

    // --- Customer Support Ticket Desk (Admin, Manager & Assigned Staff) ---

    public function tickets(Request $request): View
    {
        $user = auth()->user();
        $query = SupportTicket::with(['customer', 'responder', 'assignee']);

        if (! $user->hasRole('admin', 'manager')) {
            $query->where('assigned_to', $user->id);
        }

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('ticket_number', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_email', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($priority = $request->query('priority')) {
            $query->where('priority', $priority);
        }

        $tickets = $query->latest()->paginate(12)->withQueryString();
        $staffMembers = User::where('status', 'active')->where('role', '!=', 'user')->orderBy('name')->get();

        $stats = [
            'open' => SupportTicket::where('status', 'open')->count(),
            'in_progress' => SupportTicket::whereIn('status', ['in_progress', 'waiting_for_user'])->count(),
            'resolved' => SupportTicket::where('status', 'resolved')->count(),
            'urgent' => SupportTicket::whereIn('status', ['open', 'in_progress'])->where('priority', 'urgent')->count(),
            'avg_rating' => round((float) (SupportTicket::whereNotNull('rating')->avg('rating') ?? 0), 1),
        ];

        return view('admin.tickets', compact('tickets', 'stats', 'staffMembers'));
    }

    public function showTicket(SupportTicket $ticket): View
    {
        $ticket->load(['customer', 'responder', 'assignee', 'replies.user']);
        $staffMembers = User::where('status', 'active')->where('role', '!=', 'user')->orderBy('name')->get();

        return view('admin.ticket-show', compact('ticket', 'staffMembers'));
    }

    public function replyTicket(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(SupportTicket::STATUSES)],
            'priority' => ['required', Rule::in(SupportTicket::PRIORITIES)],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'admin_reply' => ['nullable', 'string', 'max:2500'],
            'is_internal_note' => ['nullable', 'boolean'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf,txt', 'max:4096'],
        ]);

        $isInternal = $request->boolean('is_internal_note');
        $payload = [
            'status' => $data['status'],
            'priority' => $data['priority'],
        ];
        if (! empty($data['assigned_to'])) {
            $payload['assigned_to'] = (int) $data['assigned_to'];
        }
        if ($data['status'] === 'resolved' && ! $ticket->resolved_at) {
            $payload['resolved_at'] = now();
        }
        if ($data['status'] === 'closed' && ! $ticket->closed_at) {
            $payload['closed_at'] = now();
        }

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $dir = public_path('uploads/tickets');
            File::ensureDirectoryExists($dir);
            $file = $request->file('attachment');
            $filename = 'staff_'.auth()->id().'_'.time().'.'.$file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $attachmentPath = 'uploads/tickets/'.$filename;
        }

        $replyText = trim((string) ($data['admin_reply'] ?? ''));
        if ($replyText !== '') {
            if (! $isInternal) {
                $payload['admin_reply'] = $replyText;
                $payload['replied_by'] = auth()->id();
                $payload['replied_at'] = now();
                $payload['first_responded_at'] = $ticket->first_responded_at ?? now();
            }

            SupportTicketReply::create([
                'business_id' => $ticket->business_id,
                'ticket_id' => $ticket->id,
                'user_id' => auth()->id(),
                'sender_role' => auth()->user()->role,
                'is_internal_note' => $isInternal,
                'message' => $replyText,
                'attachment_path' => $attachmentPath,
            ]);

            if (! $isInternal && $ticket->customer_email) {
                $portalUser = User::where('email', $ticket->customer_email)->first();
                if ($portalUser) {
                    NotificationService::notify(
                        'support_reply',
                        "Support Update on {$ticket->ticket_number}",
                        Str::limit($replyText, 120),
                        route('user.tickets.show', $ticket),
                        $portalUser->id,
                        $ticket->business_id
                    );
                }

                MessagingService::dispatchEmailEvent(
                    'tickets',
                    $ticket->customer_email,
                    new CustomerUpdateMail(
                        "Update on Support Ticket {$ticket->ticket_number}",
                        "Support Ticket {$ticket->ticket_number}",
                        $ticket->customer_name ?: 'Customer',
                        "Status: ".ucwords(str_replace('_', ' ', $data['status']))."\n\nSupport Team Reply:\n{$replyText}",
                        'View Ticket Conversation',
                        route('user.tickets.show', $ticket)
                    ),
                    "Ticket reply email {$ticket->ticket_number}"
                );
            }

            if (! $isInternal) {
                $profile = BusinessProfile::current();
                MessagingService::dispatchWhatsAppEvent(
                    'tickets',
                    null,
                    "Update from {$profile->business_name} on Ticket {$ticket->ticket_number} (".ucwords(str_replace('_', ' ', $data['status']))."): {$replyText}",
                    $ticket->customer_email,
                    $ticket->customer_id,
                    $profile
                );
            }
        }

        $ticket->update($payload);
        ActivityLog::record('support', 'ticket_updated', "Updated ticket {$ticket->ticket_number} ({$ticket->status}).");

        return back()->with('success', "Ticket {$ticket->ticket_number} updated.");
    }

    public function escalateTicket(SupportTicket $ticket): RedirectResponse
    {
        $ticket->update([
            'priority' => 'urgent',
            'escalated_at' => now(),
        ]);

        ActivityLog::record('support', 'ticket_escalated', "Escalated ticket {$ticket->ticket_number} to Urgent.");

        return back()->with('success', "Ticket {$ticket->ticket_number} escalated to Urgent.");
    }

    // --- Admin Utilities (Admin Only) ---

    public function exportAuditLogs(SpreadsheetService $sheets): StreamedResponse
    {
        $rows = ActivityLog::with('user')
            ->latest()
            ->limit(500)
            ->get()
            ->map(fn (ActivityLog $log) => [
                $log->id,
                $log->created_at?->toDateTimeString(),
                $log->user?->name ?? 'System',
                $log->user?->email ?? '-',
                $log->module,
                $log->action,
                $log->description,
                $log->ip_address,
            ])
            ->all();

        ActivityLog::record('admin', 'audit_exported', 'Exported system security & activity audit logs (CSV).');

        return $sheets->streamCsv(
            'bizpilot_audit_logs_'.date('Ymd_His').'.csv',
            ['ID', 'Timestamp', 'User', 'Email', 'Module', 'Action', 'Description', 'IP Address'],
            $rows
        );
    }

    public function clearSystemCache(): RedirectResponse
    {
        Artisan::call('view:clear');
        Artisan::call('cache:clear');
        Artisan::call('route:clear');

        ActivityLog::record('admin', 'cache_cleared', 'Admin cleared application view, cache, and route caches.');

        return back()->with('success', 'System view, route, and application caches cleared successfully.');
    }
}
