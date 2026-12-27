<?php

declare(strict_types=1);

// Vercel's entry point. It lives in /api, so without these two lines Laravel would drop "/api" from every URL.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

require __DIR__.'/../public/index.php';
