<?php

declare(strict_types=1);

/**
 * Authentication & RBAC middleware (OWASP A01 Broken Access Control).
 */

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/database.php';

startSecureSession();

/**
 * Whether the current session represents a logged-in user.
 */
function isAuthenticated(): bool
{
    $userId = (int) ($_SESSION['user_id'] ?? 0);
    $username = (string) ($_SESSION['username'] ?? '');
    $role = (string) ($_SESSION['role'] ?? '');

    return $userId > 0
        && $username !== ''
        && in_array($role, ['admin', 'user'], true);
}

/**
 * Require a valid login session; otherwise redirect to login.
 */
function requireLogin(): void
{
    if (isAuthenticated()) {
        return;
    }

    redirectWithFlash(url('modules/auth/login.php'), 'warning', 'Silakan login terlebih dahulu.');
}

/**
 * Check whether a role is in the allowed list (pure helper for tests/RBAC).
 *
 * @param list<string> $allowedRoles
 */
function roleIsAllowed(string $role, array $allowedRoles): bool
{
    return in_array($role, $allowedRoles, true);
}

/**
 * Require one of the allowed roles; otherwise respond with HTTP 403.
 *
 * @param list<string> $allowedRoles
 */
function requireRole(array $allowedRoles): void
{
    requireLogin();

    $role = (string) ($_SESSION['role'] ?? '');

    if (roleIsAllowed($role, $allowedRoles)) {
        return;
    }

    http_response_code(403);
    $safeRole = e($role);
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>403 Forbidden</title>'
        . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">'
        . '</head><body class="bg-light">'
        . '<div class="container py-5">'
        . '<div class="alert alert-danger" role="alert">'
        . '<h1 class="h4">403 — Akses Ditolak</h1>'
        . '<p class="mb-0">Anda tidak memiliki hak akses untuk halaman ini'
        . ($safeRole !== '' ? ' (role: <strong>' . $safeRole . '</strong>)' : '')
        . '.</p>'
        . '<a class="btn btn-outline-secondary btn-sm mt-3" href="' . e(url('modules/dashboard/index.php')) . '">Kembali ke Dashboard</a>'
        . '</div></div></body></html>';
    exit;
}

/**
 * Current logged-in user snapshot for views.
 *
 * @return array{id: int, username: string, nama_lengkap: string, role: string}|null
 */
function currentUser(): ?array
{
    if (!isAuthenticated()) {
        return null;
    }

    return [
        'id'           => (int) $_SESSION['user_id'],
        'username'     => (string) $_SESSION['username'],
        'nama_lengkap' => (string) ($_SESSION['nama_lengkap'] ?? ''),
        'role'         => (string) $_SESSION['role'],
    ];
}
