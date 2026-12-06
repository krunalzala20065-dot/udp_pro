@extends('layouts.app')
@section('title', 'AI Assistant')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">BizPilot AI Command Assistant</h1>
        <p class="bp-page-sub">Query live business metrics or execute database actions using natural language</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        @foreach(['assistant' => 'Operations AI', 'sales' => 'Sales Agent', 'finance' => 'Finance Agent', 'crm' => 'CRM Agent'] as $key => $label)
            <a href="{{ route('ai.assistant', ['agent' => $key]) }}"
               class="bp-btn bp-btn-sm {{ $agentType === $key ? 'bp-btn-primary' : 'bp-btn-outline' }}">{{ $label }}</a>
        @endforeach
    </div>
</div>

<div class="bp-ai-layout">
    <!-- Conversation History Sidebar -->
    <div class="bp-card" style="display:flex;flex-direction:column;">
        <div class="bp-card-head">
            <h2 class="bp-card-title">Sessions</h2>
            <a href="{{ route('ai.new', ['agent' => $agentType]) }}" class="bp-btn bp-btn-sm bp-btn-soft">+ New</a>
        </div>
        <div style="padding:10px;display:flex;flex-direction:column;gap:6px;overflow-y:auto;">
            @forelse($conversations as $conv)
                <a href="{{ route('ai.assistant', ['agent' => $conv->agent_type, 'conversation' => $conv->id]) }}"
                   style="padding:10px 12px;border-radius:9px;border:1px solid {{ $activeConversation?->id === $conv->id ? 'var(--bp-primary)' : 'var(--bp-border)' }};background:{{ $activeConversation?->id === $conv->id ? 'var(--bp-primary-soft)' : '#fff' }};color:var(--bp-text);">
                    <div style="font-weight:600;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $conv->title }}</div>
                    <div style="font-size:11px;color:var(--bp-text-muted);text-transform:uppercase;">{{ $conv->agent_type }} · {{ $conv->updated_at?->diffForHumans() }}</div>
                </a>
            @empty
                <div style="padding:20px;text-align:center;color:var(--bp-text-muted);font-size:12.5px;">Start a conversation to see history.</div>
            @endforelse
        </div>
    </div>

    <!-- Active Chat Window -->
    <div class="bp-card bp-chat-window">
        <div class="bp-card-head">
            <div>
                <h2 class="bp-card-title">Active Agent: {{ strtoupper($agentType) }}</h2>
                <div style="font-size:12px;color:var(--bp-text-muted);">Connected to live MySQL operations data</div>
            </div>
            <span class="bp-badge bp-badge-emerald">Online</span>
        </div>

        <div class="bp-chat-messages" id="bpAiMessages">
            @if($activeConversation && $activeConversation->messages->count() > 0)
                @foreach($activeConversation->messages as $msg)
                    <div class="bp-msg {{ $msg->sender === 'user' ? 'bp-msg-user' : 'bp-msg-assistant' }}">
                        {!! preg_replace('/`([^`]+)`/', '<code>$1</code>', preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', e($msg->message))) !!}
                        @if(!empty($msg->action_payload['url']))
                            <div style="margin-top:10px;">
                                <a href="{{ $msg->action_payload['url'] }}" class="bp-btn bp-btn-sm bp-btn-soft">
                                    {{ $msg->action_payload['label'] ?? 'View Record' }} →
                                </a>
                            </div>
                        @endif
                    </div>
                @endforeach
            @else
                <div class="bp-msg bp-msg-assistant">
                    Hello <strong>{{ auth()->user()->name }}</strong>! I'm your <strong>{{ ucfirst($agentType) }} AI</strong>. Ask me for live analytics or issue commands like creating customers, logging expenses, restocking SKUs, or running automations.
                </div>
            @endif
        </div>

        <div class="bp-prompt-chips">
            <button type="button" class="bp-chip" data-prompt="show low stock products">Low stock alerts</button>
            <button type="button" class="bp-chip" data-prompt="show overdue invoices">Overdue invoices</button>
            <button type="button" class="bp-chip" data-prompt="revenue and net profit summary">Profit summary</button>
            <button type="button" class="bp-chip" data-prompt="top customers by spending">Top customers</button>
            <button type="button" class="bp-chip" data-prompt="run automation rules">Run automations</button>
            <button type="button" class="bp-chip" data-prompt="help">Command guide</button>
        </div>

        <form id="bpAiChatForm" method="POST" action="{{ route('ai.send') }}" style="padding:14px 16px;border-top:1px solid var(--bp-border);display:flex;gap:10px;background:#fff;">
            @csrf
            <input type="hidden" name="agent_type" value="{{ $agentType }}">
            <input type="hidden" name="conversation_id" value="{{ $activeConversation?->id }}">
            <input type="text" name="message" class="bp-input" placeholder="Type a command, e.g. 'create customer Elena Cruz email elena@cruz.io segment vip'..." required autocomplete="off">
            <button type="submit" class="bp-btn bp-btn-primary">Send</button>
        </form>
    </div>
</div>
@endsection
