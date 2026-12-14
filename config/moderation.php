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
        'timeout' => (int) env('OPENAI_MODERATION_TIMEOUT', 15),
    ],

    'thresholds' => [
        'sexual' => 0.60,
        'sexual/minors' => 0.20,
        'hate' => 0.50,
        'hate/threatening' => 0.35,
        'harassment' => 0.55,
        'harassment/threatening' => 0.40,
        'self-harm' => 0.50,
        'self-harm/intent' => 0.40,
        'self-harm/instructions' => 0.35,
        'violence' => 0.65,
        'violence/graphic' => 0.50,
        'illicit' => 0.65,
        'illicit/violent' => 0.45,
    ],

    'use_default_blocked_keywords' => (bool) env('CONTENT_MODERATION_USE_DEFAULT_KEYWORDS', true),

    'default_blocked_keywords' => [
        // English harsh profanity, slurs, and explicit terms
        'fuck', 'fucking', 'fucked', 'fucker', 'fuckhead', 'fuckface', 'fuckwit', 'fucktard',
        'motherfucker', 'motherfucking',
        'shit', 'bullshit', 'shithead', 'shithole', 'horseshit',
        'bitch', 'bitches', 'bastard',
        'asshole', 'dumbass', 'dipshit', 'jackass', 'smartass', 'fatass',
        'cunt', 'twat', 'wanker', 'bellend', 'douchebag', 'scumbag', 'skank', 'thot',
        'whore', 'slut', 'cocksucker', 'dickhead', 'dickwad', 'pussy', 'titties',
        'retard', 'retarded', 'faggot', 'fag', 'dyke', 'shemale', 'tranny',
        'nigger', 'nigga', 'chink', 'kike', 'spic', 'wetback', 'beaner', 'gook', 'raghead', 'towelhead',
        'kys', 'rape', 'rapist', 'pedo', 'pedophile', 'incest', 'bestiality', 'zoophilia', 'necrophilia',
        'porn', 'pornhub', 'hentai', 'milf', 'blowjob', 'handjob', 'dildo', 'cumshot', 'jizz',

        // Shortened / vowel-dropped English variants
        'fck', 'fuk', 'fuq', 'fking', 'mfkr', 'mofo', 'stfu', 'gtfo',
        'btch', 'sht', 'ashole', 'dmbass', 'rtrd', 'fggt', 'nggr', 'ngga',

        // Indonesian harsh profanity and explicit terms
        'kontol', 'memek', 'ngentot', 'entot', 'pepek', 'jembut', 'tempik', 'itil', 'tetek', 'toket',
        'perek', 'lonte', 'pelacur', 'pecun', 'sundal', 'jalang', 'bispak',
        'bangsat', 'bajingan', 'berengsek', 'brengsek', 'keparat', 'bangke', 'sialan', 'kampret',
        'jancok', 'jancuk', 'dancok', 'diancok', 'diamput',
        'pantek', 'pukimak', 'pukima', 'puki', 'kimak',
        'cibai', 'chibai', 'lanciau', 'lancau', 'sohai',
        'goblok', 'tolol', 'dongo', 'dongok', 'bego', 'begok', 'bloon',
        'anjink', 'anjeng', 'anying', 'njing', 'taek',
        'bacot', 'bacod', 'nyocot', 'cocot',
        'bencong', 'jablay', 'sange', 'mesum', 'cabul', 'bokep', 'colmek', 'coli',
        'ngewe', 'sepong', 'nyepong', 'ngaceng', 'peju', 'openbo',

        // Shortened / vowel-dropped Indonesian variants
        'kntl', 'kntol', 'mmk', 'mmek', 'bgst', 'bgsd', 'bngst', 'bngsat',
        'gblk', 'gblok', 'tll', 'tlol', 'jnck', 'jncok', 'jncuk', 'dncok',
        'ngntt', 'ngntd', 'ngntot', 'pkmk', 'pntk', 'kmk',
        'anjg', 'bjngn', 'brngsk', 'bkp', 'lnte', 'bct',
    ],

    'blocked_keywords' => array_values(array_filter(array_map(
        fn (string $word) => mb_strtolower(trim($word)),
        explode(',', (string) env('CONTENT_MODERATION_BLOCKED_KEYWORDS', ''))
    ))),
];
