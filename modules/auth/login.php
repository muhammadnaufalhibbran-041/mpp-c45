<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/auth_check.php';

if (isAuthenticated()) {
    redirect(url('modules/dashboard/index.php'));
}

$errorMessage = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!validateCsrf($_POST['csrf_token'] ?? null)) {
        $errorMessage = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $errorMessage = 'Username dan password wajib diisi.';
        } else {
            try {
                $stmt = db()->prepare(
                    'SELECT id, username, password, nama_lengkap, role
                     FROM users
                     WHERE username = :username
                     LIMIT 1'
                );
                $stmt->execute(['username' => $username]);
                $user = $stmt->fetch();

                if ($user === false || !password_verify($password, (string) $user['password'])) {
                    $errorMessage = 'Username atau password salah.';
                } else {
                    session_regenerate_id(true);

                    $_SESSION['user_id'] = (int) $user['id'];
                    $_SESSION['username'] = (string) $user['username'];
                    $_SESSION['nama_lengkap'] = (string) $user['nama_lengkap'];
                    $_SESSION['role'] = (string) $user['role'];
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    setFlash('success', 'Login berhasil. Selamat datang, ' . $user['nama_lengkap'] . '.');
                    redirect(url('modules/dashboard/index.php'));
                }
            } catch (PDOException $e) {
                error_log('Login query failed: ' . $e->getMessage());
                $errorMessage = 'Terjadi kesalahan sistem. Silakan coba lagi.';
            }
        }
    }
}

$flash = getFlash();
$token = csrfToken();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login — MPP C4.5 Inventory</title>
    <meta name="color-scheme" content="light dark">
    <link rel="icon" type="image/png" href="<?= e(url('assets/img/logo-mpp.png')) ?>">
    <link rel="apple-touch-icon" href="<?= e(url('assets/img/logo-mpp.png')) ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/css/custom.css')) ?>" rel="stylesheet">
    <script src="<?= e(url('assets/js/theme.js')) ?>"></script>
</head>
<body class="login-body">
<button
    type="button"
    class="theme-toggle theme-toggle-login"
    data-theme-toggle
    aria-label="Aktifkan mode gelap"
    aria-pressed="false"
    title="Mode gelap"
>
    <i class="bi bi-moon-stars icon-moon" aria-hidden="true"></i>
    <i class="bi bi-sun icon-sun" aria-hidden="true"></i>
</button>
<div class="login-shell">
    <div class="login-panel">
        <div class="login-brand-block text-center mb-3">
            <img
                src="<?= e(url('assets/img/logo-mpp.png')) ?>"
                alt="Logo Grha Tiyasa MPP Kota Bogor"
                class="login-logo"
                width="140"
                height="44"
            >
            <p class="login-brand mb-0 mt-3">MPP C4.5</p>
        </div>
        <p class="login-tagline text-center">Inventory gudang &amp; klasifikasi kelayakan stok dengan Decision Tree C4.5.</p>

        <?php if ($flash !== null): ?>
            <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show d-flex align-items-start gap-2" role="alert">
                <i class="bi bi-info-circle mt-1"></i>
                <div class="flex-grow-1"><?= e($flash['message']) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if ($errorMessage !== ''): ?>
            <div class="alert alert-danger d-flex align-items-start gap-2" role="alert">
                <i class="bi bi-exclamation-triangle mt-1"></i>
                <div><?= e($errorMessage) ?></div>
            </div>
        <?php endif; ?>

        <form method="post" action="" autocomplete="off" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($token) ?>">

            <div class="mb-3">
                <label for="username" class="form-label">Username</label>
                <input
                    type="text"
                    class="form-control"
                    id="username"
                    name="username"
                    value="<?= e((string) ($_POST['username'] ?? '')) ?>"
                    placeholder="Masukkan username"
                    required
                    autofocus
                >
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <div class="input-group login-password-group">
                    <input
                        type="password"
                        class="form-control"
                        id="password"
                        name="password"
                        placeholder="Masukkan password"
                        required
                        autocomplete="current-password"
                    >
                    <button
                        type="button"
                        class="btn btn-outline-secondary"
                        id="togglePassword"
                        aria-label="Tampilkan password"
                        aria-pressed="false"
                        title="Tampilkan password"
                    >
                        <i class="bi bi-eye" id="togglePasswordIcon" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2">
                <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke sistem
            </button>
        </form>

        <div class="login-hint mt-3">
            Akses tersedia untuk <strong>Admin gudang</strong> (kelola &amp; analisa)
            dan <strong>User/tenan</strong> (ajukan permintaan barang layak).
            Gunakan akun yang diberikan administrator.
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/login.js')) ?>"></script>
</body>
</html>
