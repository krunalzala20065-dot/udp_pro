<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AutomationLog;
use App\Models\AutomationRule;
use App\Services\AutomationEngineService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AutomationController extends Controller
{
    public function index(): View
    {
        $rules = AutomationRule::with('creator')->latest()->get();
        $logs = AutomationLog::with('rule')->latest('executed_at')->limit(20)->get();

        return view('automations.index', compact('rules', 'logs'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'trigger_type' => ['required', Rule::in(array_keys(AutomationRule::TRIGGERS))],
            'description' => ['nullable', 'string', 'max:500'],
            'threshold_value' => ['nullable', 'numeric', 'min:0'],
        ]);

        $config = [];
        if ($data['trigger_type'] === 'vip_upgrade') {
            $config['min_spent'] = (float) ($data['threshold_value'] ?: 5000);
        } elseif ($data['trigger_type'] === 'low_stock' && $data['threshold_value'] !== null) {
            $config['threshold'] = (int) $data['threshold_value'];
        } elseif ($data['trigger_type'] === 'inactive_customer') {
            $config['inactive_days'] = (int) ($data['threshold_value'] ?: 60);
        }

        $actionMap = [
            'low_stock' => 'create_alert',
            'overdue_invoice' => 'update_status',
            'payment_reminder' => 'send_reminder',
            'vip_upgrade' => 'upgrade_segment',
            'inactive_customer' => 'create_alert',
            'overdue_ticket' => 'escalate_ticket',
            'unresolved_inquiry' => 'create_alert',
            'followup_reminder' => 'create_alert',
            'daily_digest' => 'generate_report',
            'weekly_summary' => 'generate_report',
        ];

        $rule = AutomationRule::create([
            'name' => $data['name'],
            'trigger_type' => $data['trigger_type'],
            'action_type' => $actionMap[$data['trigger_type']] ?? 'create_alert',
            'description' => $data['description'] ?? null,
            'condition_config' => $config ?: null,
            'is_active' => true,
            'created_by' => auth()->id(),
        ]);

        ActivityLog::record('automation', 'rule_created', "Created automation rule '{$rule->name}'.");

        return back()->with('success', "Automation rule '{$rule->name}' created.");
    }

    public function toggle(AutomationRule $rule): RedirectResponse
    {
        $rule->update(['is_active' => ! $rule->is_active]);
        $state = $rule->is_active ? 'enabled' : 'paused';

        return back()->with('success', "Rule '{$rule->name}' {$state}.");
    }

    public function runSingle(AutomationRule $rule, AutomationEngineService $engine): RedirectResponse
    {
        $log = $engine->runRule($rule);

        return back()->with('success', $log->summary);
    }

    public function runAll(AutomationEngineService $engine): RedirectResponse
    {
        $logs = $engine->runAllActive();

        return back()->with('success', 'Executed '.count($logs).' active automation rule(s).');
    }

    public function destroy(AutomationRule $rule): RedirectResponse
    {
        $name = $rule->name;
        $rule->delete();
        ActivityLog::record('automation', 'rule_deleted', "Deleted automation rule '{$name}'.");

        return back()->with('success', "Automation rule '{$name}' deleted.");
    }
}
