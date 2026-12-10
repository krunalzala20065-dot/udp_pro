<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Task;
use App\Services\AiCommandService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AiAssistantController extends Controller
{
    public function index(Request $request): View
    {
        $agentType = $request->query('agent', 'assistant');
        if (! in_array($agentType, ['assistant', 'sales', 'finance', 'crm', 'inventory'], true)) {
            $agentType = 'assistant';
        }

        $conversations = AiConversation::where('user_id', auth()->id())
            ->latest('updated_at')
            ->limit(12)
            ->get();

        $activeConversation = null;
        if ($cid = $request->query('conversation')) {
            $activeConversation = AiConversation::where('user_id', auth()->id())
                ->with('messages')
                ->find($cid);
        }

        if (! $activeConversation) {
            $activeConversation = AiConversation::where('user_id', auth()->id())
                ->where('agent_type', $agentType)
                ->with('messages')
                ->latest('updated_at')
                ->first();
        }

        $aiStatus = AiCommandService::providerStatus();

        return view('ai.assistant', compact('agentType', 'conversations', 'activeConversation', 'aiStatus'));
    }

    public function agents(AiCommandService $aiService): View
    {
        $snapshots = $aiService->getAgentSnapshots();
        $analysis = $aiService->generateBusinessAnalysis();
        $aiStatus = AiCommandService::providerStatus();

        return view('ai.agents', compact('snapshots', 'analysis', 'aiStatus'));
    }

    public function send(Request $request, AiCommandService $aiService): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'agent_type' => ['required', Rule::in(['assistant', 'sales', 'finance', 'crm', 'inventory'])],
            'conversation_id' => ['nullable', 'integer'],
        ]);

        $conversation = null;
        if (! empty($data['conversation_id'])) {
            $conversation = AiConversation::where('user_id', auth()->id())->find($data['conversation_id']);
        }

        if (! $conversation) {
            $conversation = AiConversation::create([
                'user_id' => auth()->id(),
                'agent_type' => $data['agent_type'],
                'title' => mb_strimwidth($data['message'], 0, 48, '...'),
            ]);
        }

        $userMsg = AiMessage::create([
            'conversation_id' => $conversation->id,
            'sender' => 'user',
            'agent_type' => $data['agent_type'],
            'message' => $data['message'],
        ]);

        $result = $aiService->handle($data['message'], $data['agent_type']);

        $botMsg = AiMessage::create([
            'conversation_id' => $conversation->id,
            'sender' => 'assistant',
            'agent_type' => $data['agent_type'],
            'message' => $result['reply'],
            'action_taken' => $result['action_taken'],
            'action_status' => $result['action_status'] ?? null,
            'action_payload' => $result['payload'],
            'pending_action' => $result['pending_action'] ?? null,
        ]);

        $conversation->touch();

        if ($request->expectsJson()) {
            return response()->json([
                'conversation_id' => $conversation->id,
                'user_message' => $userMsg,
                'assistant_message' => $botMsg,
            ]);
        }

        return redirect()->route('ai.assistant', [
            'agent' => $data['agent_type'],
            'conversation' => $conversation->id,
        ]);
    }

    public function confirmAction(Request $request, AiMessage $message, AiCommandService $aiService): JsonResponse|RedirectResponse
    {
        if ($message->conversation?->user_id !== auth()->id()) {
            abort(403);
        }

        if ($message->action_status !== 'pending_confirmation' || empty($message->pending_action)) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Action is no longer pending confirmation.'], 422);
            }

            return back()->with('error', 'This action was already processed.');
        }

        $outcome = $aiService->executeConfirmedAction($message->pending_action);

        $message->update([
            'action_status' => 'executed',
            'action_taken' => $outcome['action_taken'] ?? $message->action_taken,
            'action_payload' => $outcome['payload'] ?? [],
        ]);

        $followUp = AiMessage::create([
            'conversation_id' => $message->conversation_id,
            'sender' => 'assistant',
            'agent_type' => $message->agent_type,
            'message' => $outcome['reply'],
            'action_taken' => $outcome['action_taken'],
            'action_status' => 'executed',
            'action_payload' => $outcome['payload'],
        ]);

        if ($request->expectsJson()) {
            return response()->json(['message' => $followUp, 'original_id' => $message->id]);
        }

        return back()->with('success', 'AI action confirmed and executed.');
    }

    public function cancelAction(Request $request, AiMessage $message): JsonResponse|RedirectResponse
    {
        if ($message->conversation?->user_id !== auth()->id()) {
            abort(403);
        }

        if ($message->action_status === 'pending_confirmation') {
            $message->update(['action_status' => 'cancelled']);
            AiMessage::create([
                'conversation_id' => $message->conversation_id,
                'sender' => 'assistant',
                'agent_type' => $message->agent_type,
                'message' => 'Action cancelled. No changes were saved to the database.',
                'action_status' => 'cancelled',
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json(['cancelled' => true]);
        }

        return back()->with('success', 'AI action cancelled.');
    }

    public function dataEntry(Request $request, AiCommandService $aiService): View
    {
        $analysis = $aiService->generateBusinessAnalysis();
        $aiStatus = AiCommandService::providerStatus();

        return view('ai.data_entry', compact('analysis', 'aiStatus'));
    }

    public function parseDataEntry(Request $request, AiCommandService $aiService): View|RedirectResponse
    {
        $request->validate([
            'raw_text' => ['nullable', 'string', 'max:4000', 'required_without:receipt_file'],
            'receipt_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf,txt,csv', 'max:5120'],
        ]);

        $rawText = (string) $request->input('raw_text', '');
        $receiptPreviewUrl = null;
        $receiptFileName = null;

        if ($request->hasFile('receipt_file')) {
            $file = $request->file('receipt_file');
            $parsed = $aiService->parseReceiptUpload($file, $rawText);
            $dir = public_path('uploads/receipts');
            File::ensureDirectoryExists($dir);
            $ext = strtolower((string) $file->getClientOriginalExtension());
            $savedName = 'receipt_'.auth()->id().'_'.time().'.'.$ext;
            $file->move($dir, $savedName);
            $receiptFileName = $savedName;
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $receiptPreviewUrl = asset('uploads/receipts/'.$savedName);
            }
        } else {
            $parsed = $aiService->parseDataEntry($rawText);
        }

        $analysis = $aiService->generateBusinessAnalysis();
        $aiStatus = AiCommandService::providerStatus();

        return view('ai.data_entry', compact('parsed', 'rawText', 'receiptPreviewUrl', 'receiptFileName', 'analysis', 'aiStatus'));
    }

    public function commitDataEntry(Request $request): RedirectResponse
    {
        $entity = $request->input('entity');

        if ($entity === 'customer') {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:120'],
                'company' => ['nullable', 'string', 'max:150'],
                'email' => ['nullable', 'email', 'max:150'],
                'phone' => ['nullable', 'string', 'max:40'],
                'segment' => ['required', Rule::in(Customer::SEGMENTS)],
            ]);
            if (! empty($data['email']) && Customer::where('email', $data['email'])->exists()) {
                return redirect()->route('ai.data-entry')->with('error', 'Customer with that email already exists.');
            }
            $cust = Customer::create([...$data, 'status' => 'active', 'created_by' => auth()->id()]);
            ActivityLog::record('ai_data_entry', 'customer_saved', "AI Smart Data Entry created customer {$cust->name}.");

            return redirect()->route('customers.show', $cust)->with('success', "AI Data Entry saved customer {$cust->name}.");
        }

        if ($entity === 'expense') {
            $data = $request->validate([
                'title' => ['required', 'string', 'max:150'],
                'category' => ['required', Rule::in(Expense::CATEGORIES)],
                'amount' => ['required', 'numeric', 'min:0.01'],
                'vendor' => ['nullable', 'string', 'max:120'],
                'expense_date' => ['required', 'date'],
            ]);
            $exp = Expense::create([
                ...$data,
                'expense_number' => 'EXP-'.date('Y').'-'.strtoupper(Str::random(5)),
                'payment_method' => 'bank_transfer',
                'status' => 'paid',
                'user_id' => auth()->id(),
            ]);
            ActivityLog::record('ai_data_entry', 'expense_saved', "AI Smart Data Entry recorded expense {$exp->expense_number}.");

            return redirect()->route('finance.index')->with('success', "AI Data Entry recorded expense {$exp->expense_number}.");
        }

        if ($entity === 'income') {
            $data = $request->validate([
                'title' => ['required', 'string', 'max:150'],
                'category' => ['required', Rule::in(Income::CATEGORIES)],
                'amount' => ['required', 'numeric', 'min:0.01'],
                'source' => ['nullable', 'string', 'max:120'],
                'income_date' => ['required', 'date'],
            ]);
            $inc = Income::create([
                ...$data,
                'income_number' => 'INC-'.date('Y').'-'.strtoupper(Str::random(5)),
                'payment_method' => 'bank_transfer',
                'status' => 'received',
                'user_id' => auth()->id(),
            ]);
            ActivityLog::record('ai_data_entry', 'income_saved', "AI Smart Data Entry recorded income {$inc->income_number}.");

            return redirect()->route('finance.index')->with('success', "AI Data Entry recorded income {$inc->income_number}.");
        }

        if ($entity === 'task') {
            $data = $request->validate([
                'title' => ['required', 'string', 'max:150'],
                'priority' => ['required', Rule::in(Task::PRIORITIES)],
                'due_date' => ['nullable', 'date'],
            ]);
            $task = Task::create([
                ...$data,
                'status' => 'pending',
                'assigned_to' => auth()->id(),
                'created_by' => auth()->id(),
            ]);
            ActivityLog::record('ai_data_entry', 'task_saved', "AI Smart Data Entry created task '{$task->title}'.");

            return redirect()->route('tasks.index')->with('success', "AI Data Entry created task '{$task->title}'.");
        }

        return redirect()->route('ai.data-entry')->with('error', 'Unsupported data entry target.');
    }

    public function newConversation(Request $request): RedirectResponse
    {
        $agent = $request->query('agent', 'assistant');
        $conv = AiConversation::create([
            'user_id' => auth()->id(),
            'agent_type' => in_array($agent, ['assistant', 'sales', 'finance', 'crm', 'inventory'], true) ? $agent : 'assistant',
            'title' => 'New '.ucfirst($agent).' Session',
        ]);

        return redirect()->route('ai.assistant', [
            'agent' => $conv->agent_type,
            'conversation' => $conv->id,
        ]);
    }
}
