<?php

return [
    'enabled' => (bool) env('CONTENT_MODERATION_ENABLED', true),

    // 'auto' uses OpenAI omni-moderation-latest when OPENAI_API_KEY is set, otherwise 'local'.
    'driver' => (string) env('CONTENT_MODERATION_DRIVER', 'auto'),

    // When true, blocks submissions if the OpenAI Moderation API is unreachable or errors.
    'fail_closed' => (bool) env('CONTENT_MODERATION_FAIL_CLOSED', false),

    // Downscale uploaded images in memory to this max edge before sending to OpenAI.
    'image_max_edge' => (int) env('CONTENT_MODERATION_IMAGE_MAX_EDGE', 512),

    'openai' => [
        'model' => (string) env('OPENAI_MODERATION_MODEL', 'omni-moderation-latest'),
        'endpoint' => (string) env('OPENAI_MODERATION_ENDPOINT', 'https://api.openai.com/v1/moderations'),
        'timeout' => (int) env('OPENAI_MODERATION_TIMEOUT', 6),
    ],

    'thresholds' => [
        'sexual' => 0.70,
        'sexual/minors' => 0.25,
        'hate' => 0.70,
        'hate/threatening' => 0.50,
        'harassment' => 0.80,
        'harassment/threatening' => 0.55,
        'self-harm' => 0.55,
        'self-harm/intent' => 0.45,
        'self-harm/instructions' => 0.40,
        'violence' => 0.75,
        'violence/graphic' => 0.60,
        'illicit' => 0.75,
        'illicit/violent' => 0.55,
    ],

    'blocked_keywords' => array_values(array_filter(array_map(
        fn (string $word) => mb_strtolower(trim($word)),
        explode(',', (string) env('CONTENT_MODERATION_BLOCKED_KEYWORDS', ''))
    ))),
];
