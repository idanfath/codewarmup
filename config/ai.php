<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Providers
    |--------------------------------------------------------------------------
    |
    | Gemini runs on Vertex AI. The SDK's gemini driver speaks the Interactions
    | API, which Vertex serves under the project and location below. Vertex
    | rejects API keys there, so `key` stays null and App\Services\Ai\VertexAuth
    | adds an OAuth token from the service account to every Vertex request.
    |
    */

    'default' => 'vertex',
    'default_for_embeddings' => 'vertex',

    'providers' => [
        'vertex' => [
            'driver' => 'gemini',
            'key' => null,
            'url' => sprintf(
                'https://aiplatform.googleapis.com/v1/projects/%s/locations/%s/',
                env('VERTEX_PROJECT', ''),
                env('VERTEX_LOCATION', 'global'),
            ),
        ],
    ],

    'vertex' => [
        'project' => env('VERTEX_PROJECT'),
        'location' => env('VERTEX_LOCATION', 'global'),
        // Service account JSON key. Without it, gcloud's application default
        // credentials are used (handy on a developer machine).
        'credentials' => env('VERTEX_CREDENTIALS', storage_path('app/private/google/vertex-sa.json')),
    ],

    /*
    |--------------------------------------------------------------------------
    | Model roles
    |--------------------------------------------------------------------------
    |
    | Every AI task names a role instead of a model, so a model or its thinking
    | level changes here (or in .env) without touching code. Thinking levels:
    | low, medium, high; Gemini 4 models also accept xhigh.
    |
    */

    'roles' => [
        // Problem generation agent, including fixes to blocks it wrote.
        'generate' => [
            'model' => env('AI_GENERATE_MODEL', 'gemini-4-hydrogen'),
            'thinking' => env('AI_GENERATE_THINKING', 'high'),
        ],

        // Review opening, chat, suggested questions, chat history summaries.
        'chat' => [
            'model' => env('AI_CHAT_MODEL', 'gemini-3.8-flash'),
            // At low, Gemini skips thinking on review replies, so there is no trace to show.
            'thinking' => env('AI_CHAT_THINKING', 'medium'),
        ],

        // Duplicate check between a draft and the user's earlier problems.
        'embedding' => [
            'model' => env('AI_EMBEDDING_MODEL', 'gemini-embedding-2'),
            'dimensions' => (int) env('AI_EMBEDDING_DIMENSIONS', 768),
        ],

        // Voice input (Groq Whisper).
        'transcribe' => [
            'key' => env('GROQ_API_KEY'),
            'model' => env('GROQ_TRANSCRIPTION_MODEL', 'whisper-large-v3'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Material parsing
    |--------------------------------------------------------------------------
    |
    | PDFs and photos become text per page. The driver sits behind
    | App\Services\Materials\MaterialParser, so it can be swapped.
    |
    */

    'parser' => [
        'driver' => env('MATERIAL_PARSER', 'llamaparse'),
        'llamaparse' => [
            'key' => env('LLAMAPARSE_API_KEY'),
            'url' => env('LLAMAPARSE_URL', 'https://api.cloud.llamaindex.ai'),
            // fast (1 credit/page) mangles code and tables; cost_effective (3) keeps them.
            'tier' => env('LLAMAPARSE_TIER', 'cost_effective'),
            'poll_seconds' => 2,
            'timeout_seconds' => 180,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Problem generation (SRS 6.3, 6.4)
    |--------------------------------------------------------------------------
    */

    // Conversations are only kept to resume a generation; their title never shows, so no AI call for it.
    'conversations' => [
        'generate_title' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Prices (USD), for the cost estimate in the admin usage log
    |--------------------------------------------------------------------------
    |
    | Official list prices, checked 2026-12-05 (aistudio.google.com/docs/pricing,
    | groq.com/pricing, llamaindex.ai/pricing). Token prices are per 1M tokens;
    | output includes thinking. A model may list dated prices: the newest one
    | whose `from` has passed applies. Unknown models cost 0 (still logged).
    | Web search: 5,000 free a month across Gemini 3+, then $14 per 1,000; the
    | estimate charges every search, so it runs a little high.
    |
    */

    'pricing' => [
        'text' => [
            'gemini-4-hydrogen' => [
                ['from' => null, 'input' => 1.50, 'cached' => 0.075, 'output' => 7.50],
            ],
            'gemini-3.8-flash' => [
                ['from' => null, 'input' => 0.75, 'cached' => 0.075, 'output' => 3.75],
                ['from' => '2027-01-01', 'input' => 1.50, 'cached' => 0.15, 'output' => 7.50],
            ],
            'gemini-embedding-2' => [
                ['from' => null, 'input' => 0.20, 'cached' => 0.20, 'output' => 0],
            ],
        ],
        'web_search' => 0.014,
        // Per hour of audio; Groq bills at least 10 seconds per request.
        'transcription' => [
            'whisper-large-v3' => 0.111,
            'whisper-large-v3-turbo' => 0.04,
        ],
        'transcription_min_seconds' => 10,
        // LlamaParse: credits per page by tier, $1.50 per 1,000 credits.
        'material_parse' => [
            'credits_per_page' => ['fast' => 1, 'cost_effective' => 3, 'agentic' => 10, 'agentic_plus' => 25],
            'per_credit' => 0.0015,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Review chat
    |--------------------------------------------------------------------------
    */

    'review' => [
        // Questions a user may send across all review chats in a rolling window (abuse guard).
        'window_limit' => (int) env('AI_REVIEW_WINDOW_LIMIT', 40),
        'window_hours' => 5,
        // From this many questions left, the chat shows how many remain.
        'warn_from' => 5,
    ],

    'generation' => [
        'max_steps' => (int) env('AI_GENERATE_MAX_STEPS', 18),
        'max_submissions' => 3,
        // Generations a user may start per local day; ones that failed on our side do not count.
        'daily_limit' => (int) env('AI_GENERATE_DAILY_LIMIT', 10),
        'timeout_seconds' => (int) env('AI_GENERATE_TIMEOUT', 900),
        'question_ttl_minutes' => 30,
        // How often the agent may stop to ask the user, at any point of the run.
        'max_question_rounds' => 3,
        // Cosine on title + topics + statement (gemini-embedding-2, 768 dims). Calibrated 2026-12-05:
        // reworded duplicates scored 0.946-0.948, different tasks sharing a topic up to 0.93.
        'similarity_threshold' => 0.94,
        'previous_problems' => 30,
        // Slowest the reference may be on one test, so 3x of it stays under Piston's run cap.
        'reference_time_limit_ms' => 3000,
        // Node runs the Mermaid syntax check on generated diagrams.
        'node_binary' => env('NODE_BINARY', 'node'),
        // Most Mermaid diagrams in the statement, and in the editorial.
        'max_diagrams' => 2,
        // Largest test input, literal or printed by a generator script.
        'max_input_bytes' => 2 * 1024 * 1024,
    ],

];
