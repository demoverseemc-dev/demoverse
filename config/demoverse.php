<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Brand
    |--------------------------------------------------------------------------
    |
    | The public brand name is read from APP_NAME so it can be changed in one
    | place. The tagline is used in page titles and the footer.
    |
    */

    'brand' => env('APP_NAME', 'DEMOVERSE'),

    'tagline' => 'Where Creativity Meets Collaboration.',

    /*
    |--------------------------------------------------------------------------
    | Social links shown in the footer
    |--------------------------------------------------------------------------
    |
    | Only links with a configured URL are rendered. Leave empty to hide.
    |
    */

    'social' => [
        'discord' => env('DEMOVERSE_DISCORD_URL'),
        'x' => env('DEMOVERSE_X_URL'),
        'youtube' => env('DEMOVERSE_YOUTUBE_URL'),
        'instagram' => env('DEMOVERSE_INSTAGRAM_URL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Uploads
    |--------------------------------------------------------------------------
    |
    | Images are stored on the "public" disk. Sizes are in kilobytes. Images
    | are downscaled in the browser before upload (see resources/js/uploader.js)
    | because the PHP GD/Imagick extensions are not guaranteed to be present.
    |
    */

    'uploads' => [
        // "public" (this server) or "r2" (Cloudflare R2, see config/filesystems.php).
        'disk' => env('DEMOVERSE_UPLOADS_DISK', 'public'),
        'max_kb' => 8192,
        'mimes' => ['jpg', 'jpeg', 'png', 'webp', 'gif'],
        'kinds' => [
            'avatar' => ['dir' => 'avatars', 'max_edge' => 512],
            'cover' => ['dir' => 'covers', 'max_edge' => 2000],
            'portfolio' => ['dir' => 'portfolio', 'max_edge' => 2400],
            'project' => ['dir' => 'projects', 'max_edge' => 2000],
            'commission' => ['dir' => 'commissions', 'max_edge' => 2000],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Contact
    |--------------------------------------------------------------------------
    */

    'contact_email' => env('DEMOVERSE_CONTACT_EMAIL'),

    /*
    |--------------------------------------------------------------------------
    | Polling intervals (milliseconds)
    |--------------------------------------------------------------------------
    |
    | Messaging and notifications update by polling JSON endpoints. No
    | websocket server is required. See README for the Reverb upgrade path.
    |
    */

    'polling' => [
        'messages_ms' => 4000,
        'inbox_ms' => 15000,
        'notifications_ms' => 30000,
    ],

    /*
    |--------------------------------------------------------------------------
    | Messaging
    |--------------------------------------------------------------------------
    |
    | Message images and group avatars are private: they live on the "local"
    | disk (storage/app/private) and are only streamed to active participants
    | through an authorized route. They never get a public URL. Sizes are in
    | kilobytes; images are downscaled in the browser before upload.
    |
    */

    'messaging' => [
        'group_max_members' => (int) env('DEMOVERSE_GROUP_MAX_MEMBERS', 32),
        'attachments' => [
            'disk' => 'local',
            'max_kb' => 8192,
            'max_per_message' => 4,
            'max_edge' => 2400,
            'mimes' => ['jpg', 'jpeg', 'png', 'webp', 'gif'],
        ],
        'group_avatar_max_edge' => 512,
        'reactions' => ['❤️', '😂', '🔥', '👍', '😮', '🎨', '💜'],
    ],

];
