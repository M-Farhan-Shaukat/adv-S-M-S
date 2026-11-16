<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AIConversation extends Model
{
    use SoftDeletes;

    protected $table = 'ai_conversations';

    protected $fillable = [
        'school_id',
        'user_id',
        'title',
        'last_message_at',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(AIMessage::class, 'conversation_id')->orderBy('id');
    }

    public function toolExecutions(): HasMany
    {
        return $this->hasMany(AIToolExecution::class, 'conversation_id');
    }

    /**
     * Scope to conversations owned by a user in a specific school.
     */
    public function scopeForUser($query, int $userId, int $schoolId)
    {
        return $query->where('user_id', $userId)->where('school_id', $schoolId);
    }
}
