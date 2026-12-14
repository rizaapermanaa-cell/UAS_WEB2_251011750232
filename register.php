<?php
/**
 * Halaman Register Akun Baru
 * Menyimpan akun baru ke dalam tabel `login` dengan password ter-hash (bcrypt).
 */

require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/models/AuthModel.php';
require_once __DIR__ . '/includes/Helpers.php';

if (currentUser() !== null) {
    redirect('index.php');
}

$errors = [];
$old = [
    'nama_lengkap' => '',
    'username'     => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['nama_lengkap'] = trim($_POST['nama_lengkap'] ?? '');
    $old['username'] = trim($_POST['username'] ?? '');

    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $authModel = new AuthModel(Database::getConnection());
        $errors = $authModel->validate($_POST);

        if (empty($errors)) {
            $ok = $authModel->register(
                $old['username'],
                (string) ($_POST['password'] ?? ''),
                $old['nama_lengkap']
            );

            if ($ok) {
                setFlash('success', 'Registrasi berhasil! Silakan login dengan akun Anda.');
                redirect('login.php');
            } else {
                $errors[] = 'Gagal mendaftarkan akun. Silakan coba lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Data Buku Perpustakaan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="auth-body">

<div class="card auth-card p-4 bg-white">
    <div class="text-center mb-3">
        <h3 class="text-primary fw-semibold mb-1">Register</h3>
        <p class="text-muted small mb-0">Buat Akun Sistem Perpustakaan</p>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger py-2 small" role="alert">
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="register.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

        <div class="mb-3">
            <label for="nama_lengkap" class="form-label fw-medium">Nama Lengkap</label>
            <input type="text"
                   class="form-control"
                   id="nama_lengkap"
                   name="nama_lengkap"
                   value="<?= e($old['nama_lengkap']) ?>"
                   placeholder="Masukkan nama lengkap"
                   required>
        </div>

        <div class="mb-3">
            <label for="username" class="form-label fw-medium">Username</label>
            <input type="text"
                   class="form-control"
                   id="username"
                   name="username"
                   value="<?= e($old['username']) ?>"
                   placeholder="Masukkan username (min. 3 karakter)"
                   required>
        </div>

        <div class="mb-3">
            <label for="password" class="form-label fw-medium">Password</label>
            <input type="password"
                   class="form-control"
                   id="password"
                   name="password"
                   placeholder="Minimal 6 karakter"
                   required>
        </div>

        <div class="mb-3">
            <label for="confirm_password" class="form-label fw-medium">Konfirmasi Password</label>
            <input type="password"
                   class="form-control"
                   id="confirm_password"
                   name="confirm_password"
                   placeholder="Ulangi password"
                   required>
        </div>

        <div class="d-grid mb-3">
            <button type="submit" class="btn btn-primary fw-medium">
                <i class="bi bi-person-plus me-1"></i> Register
            </button>
        </div>

        <div class="text-center small text-muted">
            Already have an account? <a href="login.php" class="text-decoration-none fw-medium">Login</a>
        </div>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
