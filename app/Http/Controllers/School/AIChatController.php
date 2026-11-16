<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\AIConversation;
use App\Services\AI\AIChatService;
use App\Services\AI\ConversationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AIChatController extends Controller
{
    public function __construct(
        private readonly AIChatService      $chatService,
        private readonly ConversationService $conversationService,
    ) {}

    /**
     * Render the AI chat page.
     */
    public function index(): Response
    {
        $school = school();
        return response(view('school.ai.chat', compact('school')));
    }

    /**
     * List conversations for the current user.
     */
    public function listConversations(Request $request): JsonResponse
    {
        $user   = auth()->user();
        $school = school();

        $conversations = $this->conversationService->listForUser($user->id, $school->id, 20);

        return response()->json([
            'data' => $conversations->map(fn(AIConversation $c) => [
                'id'              => $c->id,
                'title'           => $c->title,
                'last_message_at' => $c->last_message_at?->diffForHumans(),
                'created_at'      => $c->created_at->toDateTimeString(),
            ]),
            'current_page' => $conversations->currentPage(),
            'last_page'    => $conversations->lastPage(),
        ]);
    }

    /**
     * Create a new conversation.
     */
    public function createConversation(Request $request): JsonResponse
    {
        $user   = auth()->user();
        $school = school();

        $conversation = $this->conversationService->create($user->id, $school->id);

        return response()->json([
            'id'    => $conversation->id,
            'title' => $conversation->title,
        ], 201);
    }

    /**
     * Get a conversation (must be owned by the authenticated user in this school).
     */
    public function showConversation(Request $request, $conversationId): JsonResponse
    {
        $user   = auth()->user();
        $school = school();

        $conversation = $this->conversationService->findForUser((int) $conversationId, $user->id, $school->id);

        if (!$conversation) {
            return response()->json(['message' => 'Conversation not found.'], 404);
        }

        return response()->json([
            'id'    => $conversation->id,
            'title' => $conversation->title,
        ]);
    }

    /**
     * Delete a conversation (must be owned by the authenticated user in this school).
     */
    public function deleteConversation(Request $request, $conversationId): JsonResponse
    {
        $user   = auth()->user();
        $school = school();

        $deleted = $this->conversationService->deleteForUser((int) $conversationId, $user->id, $school->id);

        if (!$deleted) {
            return response()->json(['message' => 'Conversation not found.'], 404);
        }

        return response()->json(['message' => 'Conversation deleted.']);
    }

    /**
     * Send a message — auto-creates a conversation if conversation_id is omitted.
     */
    public function sendMessage(Request $request): JsonResponse
    {
        $user   = auth()->user();
        $school = school();

        $validated = $request->validate([
            'message'          => ['required', 'string', 'max:' . config('ai.chat.max_message_length', 2000)],
            'conversation_id'  => ['nullable', 'integer'],
        ]);

        // Create conversation if not provided
        if (empty($validated['conversation_id'])) {
            $conversation = $this->conversationService->create($user->id, $school->id);
        } else {
            $conversation = $this->conversationService->findForUser(
                (int) $validated['conversation_id'],
                $user->id,
                $school->id
            );
        }

        if (!$conversation) {
            return response()->json(['message' => 'Conversation not found.'], 404);
        }

        $result = $this->chatService->sendMessage(
            $validated['message'],
            $conversation,
            $user,
            $school
        );

        // Include conversation info so frontend can track it
        $result['conversation_id'] = $conversation->id;
        $result['conversation_title'] = $conversation->title;

        return response()->json($result);
    }

    /**
     * Get paginated messages for a conversation.
     */
    public function listMessages(Request $request, $conversationId): JsonResponse
    {
        $user   = auth()->user();
        $school = school();

        $conversation = $this->conversationService->findForUser((int) $conversationId, $user->id, $school->id);

        if (!$conversation) {
            return response()->json(['message' => 'Conversation not found.'], 404);
        }

        $messages = $conversation->messages()
            ->whereIn('role', ['user', 'assistant'])
            ->orderBy('id')
            ->paginate(50);

        return response()->json([
            'data' => $messages->map(fn($m) => [
                'id'         => $m->id,
                'role'       => $m->role,
                'content'    => $m->content,
                'created_at' => $m->created_at->toIso8601String(),
            ]),
            'current_page' => $messages->currentPage(),
            'last_page'    => $messages->lastPage(),
        ]);
    }
}
