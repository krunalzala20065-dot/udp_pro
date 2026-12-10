<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        $user = auth()->user();
        $isPrivileged = $user->hasRole('admin', 'manager');

        $query = Task::with(['assignee', 'creator', 'customer']);

        if (! $isPrivileged) {
            $query->where(function ($q) use ($user) {
                $q->where('assigned_to', $user->id)->orWhere('created_by', $user->id);
            });
        } elseif ($assignee = $request->query('assigned_to')) {
            $query->where('assigned_to', $assignee);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($priority = $request->query('priority')) {
            $query->where('priority', $priority);
        }

        $tasks = $query->orderByRaw("CASE status WHEN 'pending' THEN 1 WHEN 'in_progress' THEN 2 ELSE 3 END")
            ->orderBy('due_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $baseScope = Task::query();
        if (! $isPrivileged) {
            $baseScope->where(fn ($q) => $q->where('assigned_to', $user->id)->orWhere('created_by', $user->id));
        }

        $stats = [
            'pending' => (clone $baseScope)->where('status', 'pending')->count(),
            'in_progress' => (clone $baseScope)->where('status', 'in_progress')->count(),
            'completed' => (clone $baseScope)->where('status', 'completed')->count(),
            'overdue' => (clone $baseScope)->where('status', '!=', 'completed')->whereNotNull('due_date')->whereDate('due_date', '<', now()->toDateString())->count(),
        ];

        $teamUsers = $isPrivileged
            ? User::where('status', 'active')->orderBy('name')->get()
            : collect([$user]);
        $customers = Customer::where('status', 'active')->orderBy('name')->get();

        return view('tasks.index', compact('tasks', 'stats', 'teamUsers', 'customers', 'isPrivileged'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'priority' => ['required', Rule::in(Task::PRIORITIES)],
            'due_date' => ['nullable', 'date'],
        ]);

        // Staff can only assign tasks to themselves; Admin/Manager can assign to any active user.
        $assignedTo = $user->hasRole('admin', 'manager') && ! empty($data['assigned_to'])
            ? (int) $data['assigned_to']
            : $user->id;

        $task = Task::create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'assigned_to' => $assignedTo,
            'created_by' => $user->id,
            'customer_id' => $data['customer_id'] ?: null,
            'priority' => $data['priority'],
            'status' => 'pending',
            'due_date' => $data['due_date'] ?? null,
        ]);

        ActivityLog::record('tasks', 'created', "Created task '{$task->title}'.");

        return back()->with('success', "Task '{$task->title}' added.");
    }

    public function update(Request $request, Task $task): RedirectResponse
    {
        $user = auth()->user();
        if (! $user->hasRole('admin', 'manager') && $task->created_by !== $user->id) {
            abort(403, 'Only managers, admins, or the task creator can edit task details.');
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'priority' => ['required', Rule::in(Task::PRIORITIES)],
            'due_date' => ['nullable', 'date'],
            'assigned_to' => ['nullable', 'exists:users,id'],
        ]);

        $payload = [
            'title' => $data['title'],
            'priority' => $data['priority'],
            'due_date' => $data['due_date'] ?? null,
        ];
        if ($user->hasRole('admin', 'manager') && ! empty($data['assigned_to'])) {
            $payload['assigned_to'] = (int) $data['assigned_to'];
        }

        $task->update($payload);
        ActivityLog::record('tasks', 'updated', "Updated task '{$task->title}'.");

        return back()->with('success', "Task '{$task->title}' updated.");
    }

    public function updateStatus(Request $request, Task $task): RedirectResponse
    {
        $user = auth()->user();
        if (! $user->hasRole('admin', 'manager') && $task->assigned_to !== $user->id && $task->created_by !== $user->id) {
            abort(403, 'You can only update your own tasks.');
        }

        $data = $request->validate([
            'status' => ['required', Rule::in(Task::STATUSES)],
        ]);

        $task->update([
            'status' => $data['status'],
            'completed_at' => $data['status'] === 'completed' ? now() : null,
        ]);

        ActivityLog::record('tasks', 'status_updated', "Marked task '{$task->title}' as {$data['status']}.");

        return back()->with('success', "Task updated to {$data['status']}.");
    }

    public function destroy(Task $task): RedirectResponse
    {
        $user = auth()->user();
        if (! $user->hasRole('admin', 'manager') && $task->created_by !== $user->id) {
            abort(403, 'Only task creator or manager/admin can delete this task.');
        }

        $title = $task->title;
        $task->delete();
        ActivityLog::record('tasks', 'deleted', "Deleted task '{$title}'.");

        return back()->with('success', "Task '{$title}' deleted.");
    }
}
