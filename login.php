<?php
/**
 * Halaman Login (Autentikasi Pengguna)
 * Menggunakan tabel `login` (username & password) dengan mekanisme Session & Cookie.
 */

require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/models/AuthModel.php';
require_once __DIR__ . '/includes/Helpers.php';

// Jika sudah login, langsung arahkan ke dashboard
if (currentUser() !== null) {
    redirect('index.php');
}

$error = '';
$oldUsername = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $oldUsername = trim($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $remember = isset($_POST['remember']);

    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } elseif ($oldUsername === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $authModel = new AuthModel(Database::getConnection());
        $user = $authModel->authenticate($oldUsername, $password);

        if ($user !== null) {
            loginUserSession($user, $remember);
            setFlash('success', 'Selamat datang kembali, ' . $user['nama_lengkap'] . '!');
            redirect('index.php');
        } else {
            $error = 'Username atau password salah.';
        }
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Data Buku Perpustakaan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="auth-body">

<div class="card auth-card p-4 p-md-4 bg-white">
    <div class="text-center mb-4">
        <div class="d-inline-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary rounded-circle mb-2" style="width:52px;height:52px;">
            <i class="bi bi-book-half fs-3"></i>
        </div>
        <h3 class="text-primary fw-semibold mb-1">Login</h3>
        <p class="text-muted small mb-0">Sistem Informasi Data Buku Perpustakaan</p>
    </div>

    <?php if ($flash !== null): ?>
        <div class="alert alert-<?= e($flash['type']) ?> py-2 small" role="alert">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger py-2 small" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-1"></i><?= e($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="login.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

        <div class="mb-3">
            <label for="username" class="form-label fw-medium">Username</label>
            <input type="text"
                   class="form-control"
                   id="username"
                   name="username"
                   value="<?= e($oldUsername) ?>"
                   placeholder="Enter your username"
                   required
                   autofocus>
        </div>

        <div class="mb-3">
            <label for="password" class="form-label fw-medium">Password</label>
            <input type="password"
                   class="form-control"
                   id="password"
                   name="password"
                   placeholder="Enter your password"
                   required>
        </div>

        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" id="remember" name="remember">
            <label class="form-check-label small text-muted" for="remember">
                Remember me (Cookie 7 hari)
            </label>
        </div>

        <div class="d-grid mb-3">
            <button type="submit" class="btn btn-primary fw-medium">
                <i class="bi bi-box-arrow-in-right me-1"></i> Login
            </button>
        </div>

        <div class="text-center small text-muted">
            Don't have an account? <a href="register.php" class="text-decoration-none fw-medium">Register</a>
        </div>
    </form>

    <div class="mt-3 pt-3 border-top text-center small text-muted">
        Demo Akun: <code>admin</code> / <code>admin123</code>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
