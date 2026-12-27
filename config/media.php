<?php

return [

    /*
    | Filesystem disk for uploaded media. Files are never served directly from this disk:
    | every request goes through the app so private, pending and rejected media stay protected.
    | The default "local" disk stores files in storage/app/private, outside the web root.
    */
    'disk' => env('MEDIA_DISK', 'local'),

    // Maximum upload sizes in kilobytes. PHP's upload_max_filesize and post_max_size must be at
    // least this large (see README), otherwise the lower PHP limit applies.
    'max_photo_kb' => (int) env('MEDIA_MAX_PHOTO_KB', 10240),
    'max_video_kb' => (int) env('MEDIA_MAX_VIDEO_KB', 102400),

    'max_photos_per_upload' => (int) env('MEDIA_MAX_PHOTOS_PER_UPLOAD', 10),

    // Largest photo width/height accepted, which also bounds the memory used for thumbnails.
    'max_photo_dimension' => (int) env('MEDIA_MAX_PHOTO_DIMENSION', 6000),

    // Uploads allowed per user per minute.
    'uploads_per_minute' => (int) env('MEDIA_UPLOADS_PER_MINUTE', 10),

    // Media descriptions: optional unless MEDIA_DESCRIPTION_REQUIRED=true, up to this many characters.
    'description_required' => (bool) env('MEDIA_DESCRIPTION_REQUIRED', false),
    'description_max_length' => (int) env('MEDIA_DESCRIPTION_MAX_LENGTH', 2000),

    'thumbnail_width' => 600,

    // Optional path to ffmpeg for video thumbnails, e.g. /usr/bin/ffmpeg. Leave empty to skip them.
    'ffmpeg_path' => env('MEDIA_FFMPEG_PATH'),

    'per_page' => 12,

];
