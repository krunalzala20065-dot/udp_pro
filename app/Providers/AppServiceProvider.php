<?php

namespace App\Providers;

use App\Models\Announcement;
use App\Models\BusinessProfile;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\SupportTicket;
use App\Models\Task;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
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

            try {
                if (Schema::hasTable('business_profiles')) {
                    $profile = BusinessProfile::current();
                }
                if (Schema::hasTable('products')) {
                    $lowStockAlerts = Product::where('status', 'active')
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
                if (Schema::hasTable('support_tickets')) {
                    $openTicketsCount = SupportTicket::whereIn('status', ['open', 'in_progress'])->count();
                }
                if (auth()->check() && Schema::hasTable('tasks')) {
                    $myTasksCount = Task::where('assigned_to', auth()->id())
                        ->where('status', '!=', 'completed')
                        ->count();
                }
            } catch (\Throwable) {
                // Ignore if database isn't initialized yet.
            }

            $shared = [
                'businessProfile' => $profile ?? new BusinessProfile([
                    'business_name' => 'BizPilot',
                    'currency' => 'INR',
                    'currency_symbol' => '₹',
                    'default_tax_rate' => 10,
                ]),
                'navLowStockAlerts' => $lowStockAlerts,
                'navOverdueAlerts' => $overdueAlerts,
                'navAlertCount' => $lowStockAlerts->count() + $overdueAlerts->count(),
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
