<?php

namespace App\Services\AI;

use App\Models\AIConversation;
use App\Models\AIMessage;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class AIChatService
{
    public function __construct(
        private readonly GroqService         $groq,
        private readonly ConversationService $conversations,
        private readonly ToolRegistry        $registry,
        private readonly ToolExecutor        $executor,
        private readonly PromptBuilder       $promptBuilder,
    ) {}

    /**
     * Process a user message within a conversation.
     * Returns the assistant's final response.
     */
    public function sendMessage(
        string         $userMessage,
        AIConversation $conversation,
        User           $user,
        School         $school
    ): array {
        // Validate message length
        $maxLength = config('ai.chat.max_message_length', 2000);
        if (mb_strlen($userMessage) > $maxLength) {
            return [
                'success' => false,
                'message' => "Your message is too long. Please keep it under {$maxLength} characters.",
            ];
        }

        // Persist the user message
        $this->conversations->addMessage($conversation, 'user', $userMessage);

        // Auto-title on first message
        if ($conversation->messages()->count() === 1) {
            $this->conversations->autoTitle($conversation, $userMessage);
        }

        // Build the message history for the API
        $history = $this->conversations->getApiMessages($conversation);

        // Build system prompt
        $systemPrompt = $this->promptBuilder->buildSystemPrompt($user, $school);

        $apiMessages = array_merge(
            [['role' => 'system', 'content' => $systemPrompt]],
            $history
        );

        $tools       = $this->registry->getDefinitions();
        $maxRounds   = config('ai.chat.max_tool_rounds', 5);
        $rounds      = 0;

        try {
            while ($rounds < $maxRounds) {
                $rounds++;

                $response = $this->groq->chat(
                    $apiMessages,
                    $tools,
                    $school->id,
                    $user->id,
                    $conversation->id
                );

                $choice  = $response['choices'][0];
                $message = $choice['message'];
                $finishReason = $choice['finish_reason'] ?? 'stop';

                // If the model wants to call tools (check the message, not just finish_reason)
                if (!empty($message['tool_calls'])) {

                    // Store the assistant's tool-call message
                    $this->conversations->addMessage(
                        $conversation,
                        'assistant',
                        $message['content'] ?? null,
                        $message['tool_calls']
                    );

                    // Add to in-memory context
                    $apiMessages[] = [
                        'role'       => 'assistant',
                        'content'    => $message['content'] ?? null,
                        'tool_calls' => $message['tool_calls'],
                    ];

                    // Execute each tool call
                    foreach ($message['tool_calls'] as $toolCall) {
                        $toolName  = $toolCall['function']['name'] ?? '';
                        $argsRaw   = $toolCall['function']['arguments'] ?? '{}';
                        $arguments = is_string($argsRaw) ? (json_decode($argsRaw, true) ?? []) : (array) $argsRaw;
                        $callId    = $toolCall['id'] ?? 'call_' . uniqid();

                        $result = $this->executor->execute(
                            $toolName,
                            $arguments,
                            $user,
                            $school,
                            $conversation
                        );

                        $resultJson = json_encode($result, JSON_UNESCAPED_UNICODE);

                        // Store tool result message
                        $this->conversations->addMessage(
                            $conversation,
                            'tool',
                            $resultJson,
                            null,
                            ['tool_call_id' => $callId, 'name' => $toolName]
                        );

                        // Add to in-memory context in Groq format
                        $apiMessages[] = [
                            'role'         => 'tool',
                            'tool_call_id' => $callId,
                            'content'      => $resultJson,
                        ];
                    }

                    // Continue loop for model to generate a response
                    continue;
                }

                // Model has finished — persist and return the final response
                $assistantText = $message['content'] ?? '';

                $this->conversations->addMessage($conversation, 'assistant', $assistantText);

                return [
                    'success'  => true,
                    'message'  => $assistantText,
                    'metadata' => [
                        'model'              => $this->groq->getModel(),
                        'tool_rounds'        => $rounds,
                        'conversation_id'    => $conversation->id,
                        'generated_at'       => now()->toIso8601String(),
                    ],
                ];
            }

            // Hit max tool rounds — ask model to summarize
            $apiMessages[] = [
                'role'    => 'user',
                'content' => 'Please summarize what you found so far and answer the question.',
            ];

            $response     = $this->groq->chat($apiMessages, [], $school->id, $user->id, $conversation->id);
            $finalMessage = $response['choices'][0]['message']['content'] ?? 'I was unable to complete the request. Please try rephrasing.';

            $this->conversations->addMessage($conversation, 'assistant', $finalMessage);

            return [
                'success'  => true,
                'message'  => $finalMessage,
                'metadata' => ['model' => $this->groq->getModel(), 'conversation_id' => $conversation->id],
            ];

        } catch (\RuntimeException $e) {
            // Provider error — do NOT return fabricated data
            $errorMsg = 'The AI assistant is currently unavailable. ' . $e->getMessage();
            $this->conversations->addMessage($conversation, 'assistant', $errorMsg);
            return [
                'success' => false,
                'message' => $errorMsg,
            ];
        }
    }
}
