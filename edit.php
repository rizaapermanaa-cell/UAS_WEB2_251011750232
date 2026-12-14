<?php
/**
 * Halaman Edit Data Buku Perpustakaan (Update + Opsional Ganti Cover Gambar)
 */

require_once __DIR__ . '/includes/AuthMiddleware.php';
require_once __DIR__ . '/models/BukuModel.php';

$bukuModel = new BukuModel(Database::getConnection());
$id = (int) ($_GET['id'] ?? $_POST['id_buku'] ?? 0);
$book = $bukuModel->findById($id);

if ($book === null) {
    setFlash('danger', 'Data buku tidak ditemukan.');
    redirect('buku.php');
}

$errors = [];
$form = [
    'id_buku'      => (string) $book['id_buku'],
    'kode_buku'    => $book['kode_buku'],
    'judul_buku'   => $book['judul_buku'],
    'pengarang'    => $book['pengarang'],
    'penerbit'     => $book['penerbit'],
    'tahun_terbit' => (string) $book['tahun_terbit'],
    'kategori'     => $book['kategori'],
    'jumlah_stok'  => (string) $book['jumlah_stok'],
    'rak_buku'     => $book['rak_buku'],
    'cover_buku'   => $book['cover_buku'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['kode_buku', 'judul_buku', 'pengarang', 'penerbit', 'tahun_terbit', 'kategori', 'jumlah_stok', 'rak_buku'] as $key) {
        $form[$key] = trim((string) ($_POST[$key] ?? ''));
    }

    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $errors = $bukuModel->validate($form, true);

        $coverFilename = $book['cover_buku'];
        $hasNewFile = isset($_FILES['cover_buku']) && $_FILES['cover_buku']['error'] !== UPLOAD_ERR_NO_FILE;

        if (empty($errors) && $hasNewFile) {
            $upload = uploadCoverImage($_FILES['cover_buku'], $book['cover_buku']);
            if (!$upload['success']) {
                $errors[] = $upload['error'];
            } else {
                $coverFilename = $upload['filename'];
            }
        }

        if (empty($errors)) {
            $form['cover_buku'] = $coverFilename;
            if ($bukuModel->update($id, $form)) {
                setFlash('success', 'Data buku "' . $form['judul_buku'] . '" berhasil diperbarui.');
                redirect('buku.php');
            } else {
                $errors[] = 'Gagal memperbarui data buku.';
            }
        }
    }
}

$pageTitle = 'Edit Buku - Data Buku Perpustakaan';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="fw-bold mb-1">Edit Data Buku</h3>
        <p class="text-muted mb-0">Perbarui informasi buku <strong><?= e($book['kode_buku']) ?></strong>.</p>
    </div>
    <a href="buku.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="card card-clean">
    <div class="card-body p-4">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <div class="fw-semibold mb-1"><i class="bi bi-exclamation-circle me-1"></i> Periksa kembali input Anda:</div>
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="edit.php?id=<?= (int) $book['id_buku'] ?>" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="id_buku" value="<?= (int) $book['id_buku'] ?>">

            <div class="row g-3">
                <div class="col-md-4">
                    <label for="kode_buku" class="form-label fw-medium">Kode Buku <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="kode_buku" name="kode_buku"
                           value="<?= e($form['kode_buku']) ?>" maxlength="20" required>
                </div>

                <div class="col-md-8">
                    <label for="judul_buku" class="form-label fw-medium">Judul Buku <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="judul_buku" name="judul_buku"
                           value="<?= e($form['judul_buku']) ?>" maxlength="150" required>
                </div>

                <div class="col-md-6">
                    <label for="pengarang" class="form-label fw-medium">Pengarang <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="pengarang" name="pengarang"
                           value="<?= e($form['pengarang']) ?>" maxlength="100" required>
                </div>

                <div class="col-md-6">
                    <label for="penerbit" class="form-label fw-medium">Penerbit <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="penerbit" name="penerbit"
                           value="<?= e($form['penerbit']) ?>" maxlength="100" required>
                </div>

                <div class="col-md-3">
                    <label for="tahun_terbit" class="form-label fw-medium">Tahun Terbit <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="tahun_terbit" name="tahun_terbit"
                           value="<?= e($form['tahun_terbit']) ?>" min="1900" max="<?= (int) date('Y') + 1 ?>" required>
                </div>

                <div class="col-md-4">
                    <label for="kategori" class="form-label fw-medium">Kategori <span class="text-danger">*</span></label>
                    <select class="form-select" id="kategori" name="kategori" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php foreach (getKategoriBukuList() as $kat): ?>
                            <option value="<?= e($kat) ?>" <?= $form['kategori'] === $kat ? 'selected' : '' ?>>
                                <?= e($kat) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <label for="jumlah_stok" class="form-label fw-medium">Jumlah Stok <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="jumlah_stok" name="jumlah_stok"
                           value="<?= e($form['jumlah_stok']) ?>" min="0" required>
                </div>

                <div class="col-md-3">
                    <label for="rak_buku" class="form-label fw-medium">Lokasi Rak <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="rak_buku" name="rak_buku"
                           value="<?= e($form['rak_buku']) ?>" maxlength="30" required>
                </div>

                <!-- Field Update Cover Gambar -->
                <div class="col-12">
                    <label for="cover_buku" class="form-label fw-medium">Ganti Cover Buku (Opsional)</label>
                    <div class="d-flex flex-wrap align-items-start gap-3">
                        <div class="cover-preview-box" id="previewBox">
                            <?php if (!empty($book['cover_buku']) && is_file(__DIR__ . '/uploads/' . $book['cover_buku'])): ?>
                                <img src="uploads/<?= e($book['cover_buku']) ?>" alt="Cover Saat Ini">
                            <?php else: ?>
                                <span class="text-muted small text-center px-2">Belum ada cover</span>
                            <?php endif; ?>
                        </div>
                        <div class="flex-grow-1" style="max-width: 420px;">
                            <input type="file"
                                   class="form-control"
                                   id="cover_buku"
                                   name="cover_buku"
                                   accept="image/jpeg,image/png,image/webp,image/gif">
                            <div class="form-text">
                                Kosongkan jika tidak ingin mengganti cover. Format: JPG, JPEG, PNG, GIF, WEBP (Maks. 2 MB).
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <hr class="my-4">

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-success px-4">
                    <i class="bi bi-check-circle me-1"></i> Update Data
                </button>
                <a href="buku.php" class="btn btn-light border">Batal</a>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('cover_buku').addEventListener('change', function (e) {
    const file = e.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function (ev) {
        document.getElementById('previewBox').innerHTML = '<img src="' + ev.target.result + '" alt="Preview Cover Baru">';
    };
    reader.readAsDataURL(file);
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
