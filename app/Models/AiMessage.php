<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiMessage extends Model
{
    protected $fillable = [
        'conversation_id',
        'sender',
        'agent_type',
        'message',
        'action_taken',
        'action_status',
        'action_payload',
        'pending_action',
    ];

    protected function casts(): array
    {
        return [
            'action_payload' => 'array',
            'pending_action' => 'array',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AiConversation::class, 'conversation_id');
    }
}
