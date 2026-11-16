<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AIMessage extends Model
{
    protected $table = 'ai_messages';

    protected $fillable = [
        'conversation_id',
        'role',
        'content',
        'tool_calls',
        'metadata',
    ];

    protected $casts = [
        'tool_calls' => 'array',
        'metadata'   => 'array',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AIConversation::class, 'conversation_id');
    }

    /**
     * Return this message in the format Groq's API expects.
     */
    public function toApiFormat(): array
    {
        $msg = ['role' => $this->role];

        if (!empty($this->content)) {
            $msg['content'] = $this->content;
        }

        if (!empty($this->tool_calls)) {
            $msg['tool_calls'] = $this->tool_calls;
        }

        return $msg;
    }
}
