<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AIToolExecution extends Model
{
    protected $table = 'ai_tool_executions';

    protected $fillable = [
        'school_id',
        'user_id',
        'conversation_id',
        'message_id',
        'tool_name',
        'parameters',
        'status',
        'result_summary',
        'duration_ms',
    ];

    protected $casts = [
        'parameters' => 'array',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AIConversation::class, 'conversation_id');
    }
}
