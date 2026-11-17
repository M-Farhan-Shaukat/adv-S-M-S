<?php

namespace App\Services\AI;

use App\Models\AIUsageLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Chat-completion service.
 *
 * Uses Groq when a valid API key is configured.
 * Falls back to a local Ollama instance (OpenAI-compatible endpoint)
 * when the Groq key is missing or invalid, so the assistant remains
 * functional during development.
 */
class GroqService
{
    private string $apiKey;
    private string $model;
    private int $timeout;
    private string $baseUrl;
    private string $provider;
    private string $ollamaUrl;
    private string $ollamaModel;

    public function __construct()
    {
        $this->apiKey  = config('ai.groq.api_key', '');
        $this->model   = config('ai.groq.model', 'openai/gpt-oss-120b');
        $this->timeout = config('ai.groq.timeout', 30);
        $this->baseUrl = config('ai.groq.base_url', 'https://api.groq.com/openai/v1');

        // Ollama fallback config
        $this->ollamaUrl   = env('OLLAMA_HOST', 'http://localhost:11434') . '/v1';
        $this->ollamaModel = env('OLLAMA_MODEL', 'llama3.2:1b');

        // Decide which provider to use
        $this->provider = $this->resolveProvider();
    }

    /**
     * Use Groq if a non-placeholder key exists; otherwise fall back to Ollama.
     */
    private function resolveProvider(): string
    {
        if (!empty($this->apiKey) && $this->apiKey !== 'your_groq_key_here') {
            return 'groq';
        }
        Log::info('AI: Groq key not set, falling back to Ollama');
        return 'ollama';
    }

    /**
     * Send a chat-completion request.
     *
     * @param  array  $messages   OpenAI-format message objects.
     * @param  array  $tools      Optional tool definitions.
     * @param  int    $schoolId   For usage logging.
     * @param  int    $userId     For usage logging.
     * @param  int|null $convId   For usage logging.
     * @return array              The parsed response body.
     * @throws \RuntimeException  On provider errors.
     */
    public function chat(
        array $messages,
        array $tools = [],
        int $schoolId = 0,
        int $userId = 0,
        ?int $convId = null
    ): array {
        $payload = [
            'model'      => $this->getActiveModel(),
            'messages'   => $messages,
            'max_tokens' => config('ai.chat.max_output_tokens', 4096),
        ];

        if (!empty($tools)) {
            $payload['tools']       = $tools;
            $payload['tool_choice'] = 'auto';
        }

        $start  = microtime(true);
        $status = 'success';

        try {
            $response = $this->sendRequest($payload);
            $durationMs = (int) ((microtime(true) - $start) * 1000);

            if ($response->status() === 429) {
                // Retry once after a short delay
                Log::info('AI: Rate limited, waiting 5s and retrying...');
                sleep(5);
                $response = $this->sendRequest($payload);
                $durationMs = (int) ((microtime(true) - $start) * 1000);

                if ($response->status() === 429) {
                    $status = 'rate_limited';
                    $this->logUsage($schoolId, $userId, $convId, 0, 0, 0, $durationMs, $status);
                    throw new \RuntimeException('Server bohot zyada requests pe限制 ho gaya. Thodi der baad try karein.');
                }
            }

            if (!$response->successful()) {
                $status = 'failed';
                $this->logUsage($schoolId, $userId, $convId, 0, 0, 0, $durationMs, $status);
                Log::error('AI provider error', [
                    'provider' => $this->provider,
                    'status'   => $response->status(),
                    'school'   => $schoolId,
                    'body'     => substr($response->body(), 0, 500),
                ]);

                // If Groq fails with 401, try Ollama fallback once
                if ($this->provider === 'groq' && $response->status() === 401) {
                    Log::info('AI: Groq 401, falling back to Ollama');
                    $this->provider = 'ollama';
                    $payload['model'] = $this->getActiveModel();
                    $response = $this->sendRequest($payload);
                    $durationMs = (int) ((microtime(true) - $start) * 1000);

                    if (!$response->successful()) {
                        $this->logUsage($schoolId, $userId, $convId, 0, 0, 0, $durationMs, 'failed');
                        throw new \RuntimeException('AI provider returned an error. Please try again.');
                    }
                } else {
                    throw new \RuntimeException('AI provider returned an error. Please try again.');
                }
            }

            $body = $response->json();

            if (!isset($body['choices'][0])) {
                $status = 'failed';
                $this->logUsage($schoolId, $userId, $convId, 0, 0, 0, $durationMs, $status);
                throw new \RuntimeException('AI provider returned an unexpected response format.');
            }

            $usage = $body['usage'] ?? [];
            $this->logUsage(
                $schoolId, $userId, $convId,
                $usage['prompt_tokens'] ?? 0,
                $usage['completion_tokens'] ?? 0,
                $usage['total_tokens'] ?? 0,
                $durationMs,
                $status
            );

            return $body;

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            $durationMs = (int) ((microtime(true) - $start) * 1000);
            $this->logUsage($schoolId, $userId, $convId, 0, 0, 0, $durationMs, 'timeout');
            throw new \RuntimeException('AI provider connection timed out. Please try again.');
        }
    }

    /**
     * Send the HTTP request to whichever provider is active.
     */
    private function sendRequest(array $payload)
    {
        if ($this->provider === 'groq') {
            return Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type'  => 'application/json',
            ])
            ->timeout($this->timeout)
            ->post($this->baseUrl . '/chat/completions', $payload);
        }

        // Ollama — OpenAI-compatible endpoint
        return Http::withHeaders([
            'Content-Type' => 'application/json',
        ])
        ->timeout($this->timeout)
        ->post($this->ollamaUrl . '/chat/completions', $payload);
    }

    /**
     * Get the model name for the active provider.
     */
    private function getActiveModel(): string
    {
        return $this->provider === 'groq' ? $this->model : $this->ollamaModel;
    }

    private function logUsage(
        int $schoolId,
        int $userId,
        ?int $convId,
        int $inputTokens,
        int $outputTokens,
        int $totalTokens,
        int $durationMs,
        string $status
    ): void {
        try {
            AIUsageLog::create([
                'school_id'       => $schoolId,
                'user_id'         => $userId,
                'conversation_id' => $convId,
                'model'           => $this->getActiveModel(),
                'input_tokens'    => $inputTokens,
                'output_tokens'   => $outputTokens,
                'total_tokens'    => $totalTokens,
                'duration_ms'     => $durationMs,
                'status'          => $status,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to write AI usage log: ' . $e->getMessage());
        }
    }

    public function getModel(): string
    {
        return $this->getActiveModel();
    }

    public function getProvider(): string
    {
        return $this->provider;
    }
}
