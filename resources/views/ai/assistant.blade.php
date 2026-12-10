@extends('layouts.app')
@section('title', 'AI Assistant')

@section('content')
<div class="bp-page-head">
    <div>
        <h1 class="bp-page-title">BizPilot AI Command Assistant</h1>
        <p class="bp-page-sub">{{ $aiStatus['label'] ?? 'Hindi & English Natural-Language Operations Engine' }}</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        @foreach(['assistant' => 'Operations AI', 'sales' => 'Sales Agent', 'finance' => 'Finance Agent', 'crm' => 'CRM Agent', 'inventory' => 'Inventory Agent'] as $key => $label)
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
                   style="padding:10px 12px;border-radius:9px;border:1px solid {{ $activeConversation?->id === $conv->id ? 'var(--bp-primary)' : 'var(--bp-border)' }};background:{{ $activeConversation?->id === $conv->id ? 'var(--bp-primary-soft)' : 'var(--bp-surface)' }};color:var(--bp-text);">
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
                <div style="font-size:12px;color:var(--bp-text-muted);">Hindi / English Commands · Confirmation required before saving changes</div>
            </div>
            <span class="bp-badge {{ ($aiStatus['external_ready'] ?? false) ? 'bp-badge-indigo' : 'bp-badge-emerald' }}">
                {{ ($aiStatus['external_ready'] ?? false) ? strtoupper($aiStatus['provider']) : 'Local AI Ready' }}
            </span>
        </div>

        <div class="bp-chat-messages" id="bpAiMessages">
            @if($activeConversation && $activeConversation->messages->count() > 0)
                @foreach($activeConversation->messages as $msg)
                    <div class="bp-msg {{ $msg->sender === 'user' ? 'bp-msg-user' : 'bp-msg-assistant' }}">
                        {!! preg_replace('/`([^`]+)`/', '<code>$1</code>', preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', e($msg->message))) !!}

                        @if($msg->action_status === 'pending_confirmation')
                            <div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap;">
                                <form method="POST" action="{{ route('ai.confirm', $msg) }}" style="display:inline;">
                                    @csrf
                                    <button type="submit" class="bp-btn bp-btn-sm bp-btn-emerald">Confirm & Execute</button>
                                </form>
                                <form method="POST" action="{{ route('ai.cancel', $msg) }}" style="display:inline;">
                                    @csrf
                                    <button type="submit" class="bp-btn bp-btn-sm bp-btn-outline">Cancel</button>
                                </form>
                            </div>
                        @elseif($msg->action_status === 'executed')
                            <div style="margin-top:6px;"><span class="bp-badge bp-badge-emerald">Confirmed & Executed</span></div>
                        @elseif($msg->action_status === 'cancelled')
                            <div style="margin-top:6px;"><span class="bp-badge bp-badge-slate">Cancelled</span></div>
                        @endif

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
                    Namaste <strong>{{ auth()->user()->name }}</strong>! Main aapka <strong>{{ ucfirst($agentType) }} AI</strong> hoon. Aap English ya Hindi mein puch sakte hain (e.g. <code>kam stock batao</code>, <code>baki bill dikhao</code>, <code>munafa kitna hua</code>) ya actions stage kar sakte hain (<code>naya customer ...</code>, <code>kharcha likho ...</code>).
                </div>
            @endif
        </div>

        <div class="bp-prompt-chips">
            <button type="button" class="bp-chip" data-prompt="kam stock batao">Kam stock batao</button>
            <button type="button" class="bp-chip" data-prompt="baki invoice dikhao">Baki bills</button>
            <button type="button" class="bp-chip" data-prompt="munafa aur revenue batao">Munafa & Revenue</button>
            <button type="button" class="bp-chip" data-prompt="top customers by spending">Top customers</button>
            <button type="button" class="bp-chip" data-prompt="automation chalao">Automation chalao</button>
            <button type="button" class="bp-chip" data-prompt="help">Command guide</button>
        </div>

        <form id="bpAiChatForm"
              method="POST"
              action="{{ route('ai.send') }}"
              data-confirm-template="{{ url('/ai-assistant/confirm/__ID__') }}"
              data-cancel-template="{{ url('/ai-assistant/cancel/__ID__') }}"
              style="padding:14px 16px;border-top:1px solid var(--bp-border);display:flex;gap:10px;">
            @csrf
            <input type="hidden" name="agent_type" value="{{ $agentType }}">
            <input type="hidden" name="conversation_id" value="{{ $activeConversation?->id }}">
            <input type="text" name="message" class="bp-input" placeholder="Hindi ya English command likhein, e.g. 'kam stock batao' ya 'create customer ...'" required autocomplete="off">
            <button type="submit" class="bp-btn bp-btn-primary">Send</button>
        </form>
    </div>
</div>
@endsection
