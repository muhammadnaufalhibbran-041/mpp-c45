<?php

declare(strict_types=1);

/**
 * Opens HTML document and loads Bootstrap 5 + DataTables CSS.
 * Expected vars: $pageTitle (string), optional $activeMenu (string).
 */

if (!isset($pageTitle) || !is_string($pageTitle)) {
    $pageTitle = 'MPP C4.5';
}

$currentUser = currentUser();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrfToken()) ?>">
    <meta name="color-scheme" content="light dark">
    <title><?= e($pageTitle) ?> — MPP C4.5</title>
    <link rel="icon" type="image/png" href="<?= e(url('assets/img/logo-mpp.png')) ?>">
    <link rel="apple-touch-icon" href="<?= e(url('assets/img/logo-mpp.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/css/custom.css')) ?>" rel="stylesheet">
    <?php if (!empty($pageStyles) && is_array($pageStyles)): ?>
        <?php foreach ($pageStyles as $styleHref): ?>
            <link href="<?= e((string) $styleHref) ?>" rel="stylesheet">
        <?php endforeach; ?>
    <?php endif; ?>
    <script src="<?= e(url('assets/js/theme.js')) ?>"></script>
</head>
<body class="app-body">
<div class="d-flex" id="wrapper">
