<?php

declare(strict_types=1);

return [
    // Off by the product owner's decision (ADR 0016). The apps have their own switch, VITE_INVOICE_PHOTOS.
    'enabled' => (bool) env('MEDIA_ENABLED', false),

    // Any private S3-compatible bucket. Supabase Storage in production (ADR 0006); local_photos keeps them on this machine.
    'disk' => env('MEDIA_DISK', 's3'),

    'upload_url_minutes' => 10,
    'view_url_minutes' => 10,

    // The phone compresses to about 0.4 MB. This only stops a broken or hostile client.
    'max_photo_bytes' => 5 * 1024 * 1024,
    'max_photo_side_px' => 1600,

    // Per device. A photo needs two requests, and a phone may return with a hundred of them.
    'requests_per_minute' => 240,
];
