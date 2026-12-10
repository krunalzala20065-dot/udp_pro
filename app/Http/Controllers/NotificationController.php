<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $userId = auth()->id();
        $isManagerOrAdmin = auth()->user()?->hasRole('admin', 'manager') || auth()->user()?->isSuperAdmin();

        $query = AppNotification::query()
            ->where(function ($q) use ($userId, $isManagerOrAdmin) {
                $q->where('user_id', $userId);
                if ($isManagerOrAdmin) {
                    $q->orWhereNull('user_id');
                }
            })
            ->latest();

        if ($request->query('filter') === 'unread') {
            $query->where('is_read', false);
        }
        if ($type = $request->query('type')) {
            $query->where('type', $type);
        }

        $notifications = $query->paginate(15)->withQueryString();
        $unreadCount = AppNotification::where('is_read', false)
            ->where(function ($q) use ($userId, $isManagerOrAdmin) {
                $q->where('user_id', $userId);
                if ($isManagerOrAdmin) {
                    $q->orWhereNull('user_id');
                }
            })
            ->count();

        return view('notifications.index', compact('notifications', 'unreadCount'));
    }

    public function markRead(AppNotification $notification): RedirectResponse
    {
        $this->authorizeAccess($notification);

        $notification->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        return back()->with('success', 'Notification marked as read.');
    }

    public function markAllRead(): RedirectResponse
    {
        $userId = auth()->id();
        $isManagerOrAdmin = auth()->user()?->hasRole('admin', 'manager') || auth()->user()?->isSuperAdmin();

        AppNotification::where('is_read', false)
            ->where(function ($q) use ($userId, $isManagerOrAdmin) {
                $q->where('user_id', $userId);
                if ($isManagerOrAdmin) {
                    $q->orWhereNull('user_id');
                }
            })
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return back()->with('success', 'All notifications marked as read.');
    }

    public function destroy(AppNotification $notification): RedirectResponse
    {
        $this->authorizeAccess($notification);
        $notification->delete();

        return back()->with('success', 'Notification deleted.');
    }

    private function authorizeAccess(AppNotification $notification): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403);
        }
        if ($notification->user_id !== null && (int) $notification->user_id !== (int) $user->id && ! $user->isAdmin()) {
            abort(403, 'You cannot access another user\'s notification.');
        }
        if ($notification->user_id === null && $user->isPortalUser()) {
            abort(403);
        }
    }
}
