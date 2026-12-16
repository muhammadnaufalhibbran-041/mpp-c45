<?php

declare(strict_types=1);

/**
 * Placeholder protected page — verifies requireRole(['admin']) returns HTTP 403 for user.
 * Full CRUD is implemented in Fase 2.
 */

require_once __DIR__ . '/../../config/auth_check.php';
requireRole(['admin']);

$user = currentUser();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Modul Barang (Admin) — MPP C4.5</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<main class="container py-5">
    <div class="alert alert-success" role="alert">
        Akses Admin berhasil. Halaman modul barang penuh akan tersedia di Fase 2.
    </div>
    <p class="mb-3">Login sebagai: <strong><?= e($user['username'] ?? '') ?></strong> (<?= e($user['role'] ?? '') ?>)</p>
    <a class="btn btn-secondary" href="<?= e(url('modules/dashboard/index.php')) ?>">Kembali ke Dashboard</a>
</main>
</body>
</html>
