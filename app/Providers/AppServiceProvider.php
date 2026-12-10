<?php

namespace App\Providers;

use App\Models\Announcement;
use App\Models\AppNotification;
use App\Models\BusinessProfile;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\SupportTicket;
use App\Models\Task;
use App\Services\BusinessContext;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (request()->header('X-Forwarded-Proto') === 'https' || str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Paginator::defaultView('components.pagination');

        View::composer('*', function ($view) {
            $req = request();
            if ($req && $req->attributes->has('bp_shared_view_data')) {
                $view->with($req->attributes->get('bp_shared_view_data'));

                return;
            }

            $profile = null;
            $lowStockAlerts = collect();
            $overdueAlerts = collect();
            $workspaceAnnouncements = collect();
            $openTicketsCount = 0;
            $myTasksCount = 0;
            $accessibleBusinesses = collect();
            $navNotifications = collect();
            $navUnreadCount = 0;
            $userUnreadNotificationsCount = 0;

            try {
                if (Schema::hasTable('business_profiles')) {
                    $profile = BusinessProfile::current();
                }

                $user = auth()->user();
                if ($user) {
                    if (! $user->isPortalUser()) {
                        if (Schema::hasTable('business_profiles')) {
                            $accessibleBusinesses = BusinessContext::accessibleBusinesses();
                        }
                        if (Schema::hasTable('products')) {
                            $lowStockAlerts = Product::where('status', 'active')
                                ->where('type', 'product')
                                ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
                                ->orderBy('stock_quantity')
                                ->limit(5)
                                ->get();
                        }
                        if (Schema::hasTable('invoices')) {
                            $overdueAlerts = Invoice::with('customer')
                                ->where('status', 'overdue')
                                ->orderBy('due_date')
                                ->limit(5)
                                ->get();
                        }
                        if (Schema::hasTable('announcements')) {
                            $workspaceAnnouncements = Announcement::where('is_active', true)
                                ->whereIn('target', ['workspace', 'both'])
                                ->latest()
                                ->limit(2)
                                ->get();
                        }
                        if (Schema::hasTable('support_tickets') && ($user->hasRole('admin', 'manager') || $user->isSuperAdmin())) {
                            $openTicketsCount = SupportTicket::whereIn('status', ['open', 'in_progress'])->count();
                        }
                        if (Schema::hasTable('tasks')) {
                            $myTasksCount = Task::where('assigned_to', $user->id)
                                ->where('status', '!=', 'completed')
                                ->count();
                        }
                        if (Schema::hasTable('app_notifications')) {
                            $isMgrOrAdmin = $user->hasRole('admin', 'manager') || $user->isSuperAdmin();
                            $notifBase = AppNotification::where('is_read', false)->where(function ($q) use ($user, $isMgrOrAdmin) {
                                $q->where('user_id', $user->id);
                                if ($isMgrOrAdmin) {
                                    $q->orWhereNull('user_id');
                                }
                            });
                            $navNotifications = (clone $notifBase)->latest()->limit(6)->get();
                            $navUnreadCount = (clone $notifBase)->count();
                        }
                    } elseif (Schema::hasTable('app_notifications')) {
                        $userUnreadNotificationsCount = AppNotification::withoutGlobalScope('business')
                            ->where('user_id', $user->id)
                            ->where('is_read', false)
                            ->count();
                    }
                }
            } catch (\Throwable) {
                // Ignore if database isn't initialized yet.
            }

            $shared = [
                'businessProfile' => $profile ?? new BusinessProfile([
                    'business_name' => 'BizPilot',
                    'currency' => 'INR',
                    'currency_symbol' => '₹',
                    'default_tax_rate' => 18,
                    'brand_primary_color' => '#059669',
                    'app_version' => '2.0.0',
                ]),
                'accessibleBusinesses' => $accessibleBusinesses,
                'navLowStockAlerts' => $lowStockAlerts,
                'navOverdueAlerts' => $overdueAlerts,
                'navNotifications' => $navNotifications,
                'navUnreadNotificationsCount' => $navUnreadCount,
                'userUnreadNotificationsCount' => $userUnreadNotificationsCount,
                'navAlertCount' => $lowStockAlerts->count() + $overdueAlerts->count() + $navUnreadCount,
                'workspaceAnnouncements' => $workspaceAnnouncements,
                'navOpenTicketsCount' => $openTicketsCount,
                'navMyTasksCount' => $myTasksCount,
            ];

            if ($req) {
                $req->attributes->set('bp_shared_view_data', $shared);
            }

            $view->with($shared);
        });
    }
}
