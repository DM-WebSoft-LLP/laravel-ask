<?php

declare(strict_types=1);

return [
    /*
     | Which engine turns a question into a plan.
     |   "mock"   — offline, deterministic heuristics (default, no key needed)
     |   "claude" — real natural language via Anthropic (needs an API key)
     */
    'engine' => env('ASK_ENGINE', 'mock'),

    'claude' => [
        'api_key' => env('ANTHROPIC_API_KEY', ''),
        'model' => env('ASK_CLAUDE_MODEL', 'claude-sonnet-5-5'),
    ],

    /*
     | Safety limits. A question can never return more than max_limit rows, and
     | can only use these operators. Columns are allow-listed per model.
     */
    'max_limit' => 100,
    'default_limit' => 50,
    'operators' => ['=', '!=', '>', '<', '>=', '<=', 'like', 'in'],
];
