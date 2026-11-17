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
            ->whereNotNull('content')
            ->where('content', '!=', '')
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

    /**
     * Export conversation as CSV (Excel-compatible).
     */
    public function exportCsv(Request $request, $conversationId): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $user   = auth()->user();
        $school = school();

        $conversation = $this->conversationService->findForUser((int) $conversationId, $user->id, $school->id);
        if (!$conversation) { abort(404); }

        $messages = $conversation->messages()->whereIn('role', ['user', 'assistant'])->orderBy('id')->get();

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="conversation-' . $conversationId . '.csv"',
        ];

        $callback = function () use ($messages, $conversation, $school) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['School', $school->name]);
            fputcsv($handle, ['Conversation', $conversation->title]);
            fputcsv($handle, ['Exported At', now()->format('Y-m-d H:i:s')]);
            fputcsv($handle, []);
            fputcsv($handle, ['Date & Time', 'Role', 'Message']);
            foreach ($messages as $m) {
                fputcsv($handle, [
                    $m->created_at->format('Y-m-d H:i:s'),
                    ucfirst($m->role),
                    $m->content,
                ]);
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Print-friendly view for PDF export (browser print-to-PDF).
     */
    public function exportPdf(Request $request, $conversationId): \Illuminate\Http\Response
    {
        $user   = auth()->user();
        $school = school();

        $conversation = $this->conversationService->findForUser((int) $conversationId, $user->id, $school->id);
        if (!$conversation) { abort(404); }

        $messages = $conversation->messages()->whereIn('role', ['user', 'assistant'])->orderBy('id')->get();

        $html  = '<!DOCTYPE html><html><head><meta charset="UTF-8">';
        $html .= '<title>' . e($conversation->title) . '</title><style>';
        $html .= 'body{font-family:Arial,sans-serif;margin:40px;color:#1e293b;font-size:13px;}';
        $html .= 'h1{font-size:1.3rem;margin-bottom:4px;}';
        $html .= '.meta{color:#64748b;font-size:.8rem;border-bottom:2px solid #e2e8f0;padding-bottom:10px;margin-bottom:16px;}';
        $html .= '.msg{margin-bottom:14px;padding:10px 12px;border-radius:6px;page-break-inside:avoid;}';
        $html .= '.user{background:#eff6ff;border-left:3px solid #2563eb;}';
        $html .= '.bot{background:#f0fdf4;border-left:3px solid #10b981;}';
        $html .= '.role{font-weight:700;font-size:.75rem;text-transform:uppercase;margin-bottom:4px;}';
        $html .= '.user .role{color:#2563eb;}.bot .role{color:#10b981;}';
        $html .= '.content{line-height:1.5;white-space:pre-wrap;}';
        $html .= '.time{font-size:.7rem;color:#94a3b8;margin-top:4px;}';
        $html .= '.actions{margin-bottom:16px;}@media print{.actions{display:none;}}';
        $html .= '</style></head><body>';
        $html .= '<div class="actions"><button onclick="window.print()" style="padding:8px 16px;background:#2563eb;color:#fff;border:none;border-radius:6px;cursor:pointer;font-size:13px;">Print / Save as PDF</button></div>';
        $html .= '<h1>' . e($school->name) . ' — AI Assistant Report</h1>';
        $html .= '<div class="meta">Conversation: ' . e($conversation->title) . '<br>Generated: ' . now()->format('d M Y, h:i A') . '</div>';

        foreach ($messages as $m) {
            $cls   = $m->role === 'user' ? 'user' : 'bot';
            $label = $m->role === 'user' ? 'You' : 'AI Assistant';
            $html .= '<div class="msg ' . $cls . '">';
            $html .= '<div class="role">' . $label . '</div>';
            $html .= '<div class="content">' . nl2br(e($m->content)) . '</div>';
            $html .= '<div class="time">' . $m->created_at->format('d M Y, h:i A') . '</div>';
            $html .= '</div>';
        }
        $html .= '</body></html>';

        return response($html)->header('Content-Type', 'text/html');
    }
}
