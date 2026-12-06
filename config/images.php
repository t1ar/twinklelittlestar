<?php

return [
    'disk' => 'public',
    'directory' => 'posts',
    'max_per_post' => 4,
    'max_upload_kb' => 5120,
    'allowed_mimes' => ['jpeg', 'jpg', 'png', 'webp'],
    'max_megapixels' => 25,
    'full_max_edge' => 1600,
    'thumb_max_edge' => 480,
    'webp_quality' => 80,
    'post_throttle_per_minute' => 10,
];
