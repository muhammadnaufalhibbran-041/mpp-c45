<?php

declare(strict_types=1);

/**
 * Application entry point — route to dashboard or login.
 */

require_once __DIR__ . '/config/auth_check.php';

if (isAuthenticated()) {
    redirect(url('modules/dashboard/index.php'));
}

redirect(url('modules/auth/login.php'));
