<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\Coupon;
use App\Models\SupportTicket;
use App\Services\SpreadsheetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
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

    // --- Customer Support Ticket Desk (Admin & Manager) ---

    public function tickets(Request $request): View
    {
        $query = SupportTicket::with(['customer', 'responder']);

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

        $stats = [
            'open' => SupportTicket::where('status', 'open')->count(),
            'in_progress' => SupportTicket::where('status', 'in_progress')->count(),
            'resolved' => SupportTicket::where('status', 'resolved')->count(),
            'urgent' => SupportTicket::whereIn('status', ['open', 'in_progress'])->where('priority', 'urgent')->count(),
        ];

        return view('admin.tickets', compact('tickets', 'stats'));
    }

    public function replyTicket(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(SupportTicket::STATUSES)],
            'priority' => ['required', Rule::in(SupportTicket::PRIORITIES)],
            'admin_reply' => ['nullable', 'string', 'max:2500'],
        ]);

        $payload = [
            'status' => $data['status'],
            'priority' => $data['priority'],
        ];

        if (! empty(trim((string) ($data['admin_reply'] ?? '')))) {
            $payload['admin_reply'] = trim($data['admin_reply']);
            $payload['replied_by'] = auth()->id();
            $payload['replied_at'] = now();
        }

        $ticket->update($payload);
        ActivityLog::record('support', 'ticket_updated', "Updated ticket {$ticket->ticket_number} ({$ticket->status}).");

        return back()->with('success', "Ticket {$ticket->ticket_number} updated.");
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
