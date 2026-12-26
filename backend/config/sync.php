<?php

declare(strict_types=1);

return [
    'max_batch_size' => 50,

    // Per device. Enough to empty a queue of several days in minutes.
    'requests_per_minute' => 60,
];
