<?php

declare(strict_types=1);

/**
 * Global helpers: XSS escaping, CSRF, flash messages, redirects, session bootstrap.
 */

/**
 * Bootstrap a hardened PHP session (HttpOnly + SameSite=Lax).
 */
function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

/**
 * Escape output for HTML context (OWASP XSS prevention).
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Ensure a CSRF token exists in the session and return it.
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Validate a submitted CSRF token using timing-safe comparison.
 */
function validateCsrf(?string $token): bool
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    if ($sessionToken === '' || $token === null || $token === '') {
        return false;
    }

    return hash_equals($sessionToken, $token);
}

/**
 * Store a one-time flash message in the session.
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Retrieve and clear the flash message, if any.
 *
 * @return array{type: string, message: string}|null
 */
function getFlash(): ?array
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

/**
 * Redirect to a relative URL and terminate the request.
 */
function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/**
 * Set a flash message then redirect.
 */
function redirectWithFlash(string $url, string $type, string $message): never
{
    setFlash($type, $message);
    redirect($url);
}

/**
 * Base URL path of the app (e.g. /MPP_C45).
 */
function basePath(): string
{
    static $base = null;

    if ($base !== null) {
        return $base;
    }

    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $dir = dirname($scriptName);

    // Climb out of modules/* so links resolve from project root.
    while (
        str_ends_with($dir, '/modules/auth')
        || str_ends_with($dir, '/modules/dashboard')
        || str_ends_with($dir, '/modules/barang')
        || str_ends_with($dir, '/modules/kriteria')
        || str_ends_with($dir, '/modules/bobot')
        || str_ends_with($dir, '/modules/analisa')
        || str_ends_with($dir, '/modules/permintaan')
        || str_ends_with($dir, '/modules/laporan')
        || str_ends_with($dir, '/modules')
    ) {
        $dir = dirname($dir);
    }

    $base = rtrim($dir, '/');
    if ($base === '' || $base === '.') {
        $base = '';
    }

    return $base;
}

/**
 * Build an app-relative URL from project root.
 */
function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    $base = basePath();

    if ($path === '') {
        return $base === '' ? '/' : $base . '/';
    }

    return ($base === '' ? '' : $base) . '/' . $path;
}
