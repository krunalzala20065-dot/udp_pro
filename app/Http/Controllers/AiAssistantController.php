<?php

namespace App\Http\Controllers;

use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Services\AiCommandService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AiAssistantController extends Controller
{
    public function index(Request $request): View
    {
        $agentType = $request->query('agent', 'assistant');
        if (! in_array($agentType, ['assistant', 'sales', 'finance', 'crm'], true)) {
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

        return view('ai.assistant', compact('agentType', 'conversations', 'activeConversation'));
    }

    public function agents(AiCommandService $aiService): View
    {
        $snapshots = $aiService->getAgentSnapshots();

        return view('ai.agents', compact('snapshots'));
    }

    public function send(Request $request, AiCommandService $aiService): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'agent_type' => ['required', Rule::in(['assistant', 'sales', 'finance', 'crm'])],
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
            'action_payload' => $result['payload'],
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

    public function newConversation(Request $request): RedirectResponse
    {
        $agent = $request->query('agent', 'assistant');
        $conv = AiConversation::create([
            'user_id' => auth()->id(),
            'agent_type' => in_array($agent, ['assistant', 'sales', 'finance', 'crm'], true) ? $agent : 'assistant',
            'title' => 'New '.ucfirst($agent).' Session',
        ]);

        return redirect()->route('ai.assistant', [
            'agent' => $conv->agent_type,
            'conversation' => $conv->id,
        ]);
    }
}
