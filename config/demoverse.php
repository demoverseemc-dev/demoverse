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
            // Project galleries (Premium phase 2). Counted per project by plan: premium.plans.*.photos_per_project.
            'gallery' => ['dir' => 'projects/gallery', 'max_edge' => 2400],
            // A frame captured in the browser when a video is uploaded.
            'video_thumbnail' => ['dir' => 'videos/thumbnails', 'max_edge' => 1280],
            // Premium only: kept as uploaded (no canvas re-encode) so the animation survives.
            'avatar_animated' => ['dir' => 'avatars/animated', 'max_edge' => 512, 'animated' => true, 'premium' => 'animated_avatar'],
            'banner_animated' => ['dir' => 'covers/animated', 'max_edge' => 2000, 'animated' => true, 'premium' => 'profile_customization'],
        ],
        // Animated uploads may only be GIF or WebP.
        'animated_mimes' => ['gif', 'webp'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Videos
    |--------------------------------------------------------------------------
    |
    | Project videos are sent in chunks (so no single request is larger than
    | chunk_bytes, whatever the PHP upload limits are), assembled on the local
    | disk, checked (type, size and real duration read from the file) and then
    | moved to the uploads disk. Length and size limits come from the member's
    | plan (config/premium.php).
    |
    */

    'videos' => [
        'dir' => 'videos',
        'chunk_bytes' => 5 * 1024 * 1024,
        'temp_disk' => 'local',
        'temp_dir' => 'video-chunks',
        // Unfinished uploads are discarded after this many hours.
        'session_hours' => 6,
        // Real file types (sniffed from content) => stored extension.
        'types' => [
            'video/mp4' => 'mp4',
            'video/quicktime' => 'mov',
            'video/webm' => 'webm',
        ],

        /*
         | Optional server-side processing with FFmpeg (off unless FFMPEG_BINARY is set). When on, every new
         | gallery video is converted on the queue to H.264/AAC MP4 (web-optimized, at most max_height pixels
         | tall) and gets a poster frame if the browser didn't send one. The original is kept whenever the
         | conversion fails or wouldn't help. Existing videos only change when `php artisan
         | demoverse:process-videos` is run. ffprobe (optional) reads the length of files the built-in reader
         | can't.
         */
        'ffmpeg' => [
            'binary' => env('FFMPEG_BINARY'),
            'ffprobe' => env('FFPROBE_BINARY'),
            'timeout' => (int) env('FFMPEG_TIMEOUT', 1800),
            'crf' => (int) env('FFMPEG_CRF', 23),
            'preset' => env('FFMPEG_PRESET', 'veryfast'),
            'max_height' => (int) env('FFMPEG_MAX_HEIGHT', 1080),
            'audio_bitrate' => '128k',
            'thumbnail_max_edge' => 1280,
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
    | DEMOVERSE_PRIVATE_DISK can be "r2_private" (a separate Cloudflare R2
    | bucket with no public access). Files are still streamed through the same
    | authorized route. Copy existing private files first with
    | `php artisan demoverse:copy-storage` (see DEPLOYMENT.md).
    |
    */

    'messaging' => [
        'group_max_members' => (int) env('DEMOVERSE_GROUP_MAX_MEMBERS', 32),
        'attachments' => [
            'disk' => env('DEMOVERSE_PRIVATE_DISK', 'local'),
            'max_kb' => 8192,
            'max_per_message' => 4,
            'max_edge' => 2400,
            'mimes' => ['jpg', 'jpeg', 'png', 'webp', 'gif'],
        ],
        'group_avatar_max_edge' => 512,
        'reactions' => ['❤️', '😂', '🔥', '👍', '😮', '🎨', '💜'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue on hosting without long-running processes
    |--------------------------------------------------------------------------
    |
    | Shared hosting usually allows a cron job but not a permanent
    | `queue:work` process. With this on, the scheduler (cron runs
    | `schedule:run` every minute) starts a short-lived worker each minute
    | that processes waiting jobs (notification emails, video conversion)
    | and exits. Leave it off where a real worker (Supervisor) runs.
    |
    */

    'queue' => [
        'work_via_scheduler' => (bool) env('QUEUE_WORK_VIA_SCHEDULER', false),
        'max_seconds' => (int) env('QUEUE_WORK_MAX_SECONDS', 50),
    ],

];
