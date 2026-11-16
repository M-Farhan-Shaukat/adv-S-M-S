<?php

return [
    /*
     * AI Provider configuration for the conversational School Assistant.
     * Keep separate from the OCR/question-generation service (AIQuestionService).
     */

    'provider' => env('AI_PROVIDER', 'groq'),

    'groq' => [
        'api_key' => env('GROQ_API_KEY', ''),
        'model'   => env('GROQ_MODEL', 'openai/gpt-oss-120b'),
        'timeout' => (int) env('GROQ_TIMEOUT', 30),
        'base_url' => 'https://api.groq.com/openai/v1',
    ],

    'chat' => [
        'max_tool_rounds'   => (int) env('AI_MAX_TOOL_ROUNDS', 5),
        'max_output_tokens' => (int) env('AI_MAX_OUTPUT_TOKENS', 4096),
        'max_message_length' => (int) env('AI_MAX_MESSAGE_LENGTH', 2000),
        'max_messages_per_minute' => (int) env('AI_RATE_LIMIT_MESSAGES', 10),
        'max_requests_per_school_per_minute' => (int) env('AI_RATE_LIMIT_SCHOOL', 30),
        'max_tool_result_rows' => (int) env('AI_MAX_TOOL_ROWS', 100),
    ],
];
