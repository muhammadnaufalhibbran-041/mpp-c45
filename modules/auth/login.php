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
                    // Prevent session fixation (OWASP A07)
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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container min-vh-100 d-flex align-items-center justify-content-center py-4">
    <div class="col-12 col-sm-10 col-md-6 col-lg-4">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h1 class="h4 text-center mb-1">MPP C4.5</h1>
                <p class="text-muted text-center small mb-4">Sistem Inventory Gudang &amp; Klasifikasi Kelayakan</p>

                <?php if ($flash !== null): ?>
                    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
                        <?= e($flash['message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <?php if ($errorMessage !== ''): ?>
                    <div class="alert alert-danger" role="alert"><?= e($errorMessage) ?></div>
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
                            required
                            autofocus
                        >
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input
                            type="password"
                            class="form-control"
                            id="password"
                            name="password"
                            required
                        >
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Masuk</button>
                </form>
            </div>
        </div>
        <p class="text-center text-muted small mt-3 mb-0">Gunakan akun yang telah diberikan administrator.</p>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
