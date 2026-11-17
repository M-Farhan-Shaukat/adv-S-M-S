<?php

namespace App\Services\AI;

use App\Models\AIConversation;
use App\Models\AIMessage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ConversationService
{
    /**
     * Create a new conversation for the given user and school.
     */
    public function create(int $userId, int $schoolId, string $title = 'New Conversation'): AIConversation
    {
        return AIConversation::create([
            'user_id'   => $userId,
            'school_id' => $schoolId,
            'title'     => $title,
        ]);
    }

    /**
     * List conversations for a user in a school, most-recent first.
     */
    public function listForUser(int $userId, int $schoolId, int $perPage = 20): LengthAwarePaginator
    {
        return AIConversation::forUser($userId, $schoolId)
            ->orderByDesc('last_message_at')
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    /**
     * Find a conversation and verify it belongs to the given user and school.
     * Returns null if not found or access is denied.
     */
    public function findForUser(int $conversationId, int $userId, int $schoolId): ?AIConversation
    {
        return AIConversation::where('id', $conversationId)
            ->where('user_id', $userId)
            ->where('school_id', $schoolId)
            ->first();
    }

    /**
     * Add a message to a conversation and update last_message_at.
     */
    public function addMessage(
        AIConversation $conversation,
        string $role,
        ?string $content,
        ?array $toolCalls = null,
        ?array $metadata = null
    ): AIMessage {
        $message = AIMessage::create([
            'conversation_id' => $conversation->id,
            'role'            => $role,
            'content'         => $content,
            'tool_calls'       => $toolCalls,
            'metadata'         => $metadata,
        ]);

        $conversation->update(['last_message_at' => now()]);

        return $message;
    }

    /**
     * Load conversation history in Groq API format.
     *
     * Only includes user and assistant TEXT messages — tool messages and
     * assistant tool-call messages are excluded to avoid format errors
     * (missing tool_call_id) when replaying history in follow-up turns.
     * The model can still call tools for new queries based on context.
     */
    public function getApiMessages(AIConversation $conversation, int $limit = 20): array
    {
        return AIMessage::where('conversation_id', $conversation->id)
            ->whereIn('role', ['user', 'assistant'])
            ->whereNotNull('content')
            ->where('content', '!=', '')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values()
            ->map(function (AIMessage $m) {
                return [
                    'role'    => $m->role,
                    'content' => $m->content,
                ];
            })
            ->toArray();
    }

    /**
     * Delete a conversation (soft delete). Only the owner may do this.
     */
    public function deleteForUser(int $conversationId, int $userId, int $schoolId): bool
    {
        $conversation = $this->findForUser($conversationId, $userId, $schoolId);
        if (!$conversation) {
            return false;
        }
        $conversation->delete();
        return true;
    }

    /**
     * Auto-title a conversation from the first user message (truncated).
     */
    public function autoTitle(AIConversation $conversation, string $firstMessage): void
    {
        $title = mb_substr($firstMessage, 0, 60);
        if (mb_strlen($firstMessage) > 60) {
            $title .= '…';
        }
        $conversation->update(['title' => $title]);
    }
}
