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

    // Profile & community branding (VPS-optimized)
    'avatar_size' => 256,
    'banner_width' => 1200,
    'banner_height' => 300,
    'profile_media_max_upload_kb' => 2048,
    'profile_media_max_megapixels' => 12,
    'profile_media_webp_quality' => 78,
    'media_upload_throttle_per_minute' => 10,

    // Tier list tile images
    'tierlist_directory' => 'tierlists',
    'tierlist_max_items' => 30,
    'tierlist_max_images' => 20,
    'tierlist_max_tiers' => 10,
    'tierlist_min_tiers' => 2,
    'tierlist_tile_edge' => 240,
    'tierlist_max_upload_kb' => 3072,
    'tierlist_webp_quality' => 78,

    // Comment images
    'comment_directory' => 'comments',
    'comment_max_upload_kb' => 5120,
    'comment_full_max_edge' => 1600,
    'comment_thumb_max_edge' => 480,
    'comment_webp_quality' => 80,
];
