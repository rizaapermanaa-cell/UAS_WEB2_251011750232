<?php
/**
 * Halaman Tambah Data Buku Perpustakaan (Create + Upload Gambar Cover)
 */

require_once __DIR__ . '/includes/AuthMiddleware.php';
require_once __DIR__ . '/models/BukuModel.php';

$bukuModel = new BukuModel(Database::getConnection());
$errors = [];

$form = [
    'kode_buku'    => $bukuModel->generateNextKode(),
    'judul_buku'   => '',
    'pengarang'    => '',
    'penerbit'     => '',
    'tahun_terbit' => date('Y'),
    'kategori'     => '',
    'jumlah_stok'  => '1',
    'rak_buku'     => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($form as $key => $val) {
        $form[$key] = trim((string) ($_POST[$key] ?? ''));
    }

    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $errors = $bukuModel->validate($form, false);

        $uploadedFilename = null;
        if (empty($errors)) {
            $upload = uploadCoverImage($_FILES['cover_buku'] ?? []);
            if (!$upload['success']) {
                $errors[] = $upload['error'];
            } else {
                $uploadedFilename = $upload['filename'];
            }
        }

        if (empty($errors)) {
            $form['cover_buku'] = $uploadedFilename;
            if ($bukuModel->create($form)) {
                setFlash('success', 'Data buku "' . $form['judul_buku'] . '" berhasil ditambahkan.');
                redirect('buku.php');
            } else {
                // Bersihkan file yang terlanjur diunggah jika query insert gagal
                if ($uploadedFilename && is_file(UPLOAD_DIR_PATH . DIRECTORY_SEPARATOR . $uploadedFilename)) {
                    @unlink(UPLOAD_DIR_PATH . DIRECTORY_SEPARATOR . $uploadedFilename);
                }
                $errors[] = 'Gagal menyimpan data buku ke database.';
            }
        }
    }
}

$pageTitle = 'Tambah Buku - Data Buku Perpustakaan';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="fw-bold mb-1">Tambah Data Buku</h3>
        <p class="text-muted mb-0">Lengkapi formulir di bawah untuk menambahkan buku perpustakaan baru.</p>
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

        <form method="POST" action="tambah.php" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

            <div class="row g-3">
                <div class="col-md-4">
                    <label for="kode_buku" class="form-label fw-medium">Kode Buku <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="kode_buku" name="kode_buku"
                           value="<?= e($form['kode_buku']) ?>" maxlength="20" placeholder="Contoh: BK-006" required>
                </div>

                <div class="col-md-8">
                    <label for="judul_buku" class="form-label fw-medium">Judul Buku <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="judul_buku" name="judul_buku"
                           value="<?= e($form['judul_buku']) ?>" maxlength="150" placeholder="Masukkan judul lengkap buku" required>
                </div>

                <div class="col-md-6">
                    <label for="pengarang" class="form-label fw-medium">Pengarang <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="pengarang" name="pengarang"
                           value="<?= e($form['pengarang']) ?>" maxlength="100" placeholder="Nama pengarang" required>
                </div>

                <div class="col-md-6">
                    <label for="penerbit" class="form-label fw-medium">Penerbit <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="penerbit" name="penerbit"
                           value="<?= e($form['penerbit']) ?>" maxlength="100" placeholder="Nama penerbit" required>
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
                           value="<?= e($form['rak_buku']) ?>" maxlength="30" placeholder="Contoh: Rak A-1" required>
                </div>

                <!-- Field Wajib Upload Gambar/File Cover Buku -->
                <div class="col-12">
                    <label for="cover_buku" class="form-label fw-medium">Upload Cover Buku (Gambar) <span class="text-danger">*</span></label>
                    <div class="d-flex flex-wrap align-items-start gap-3">
                        <div class="cover-preview-box" id="previewBox">
                            <span class="text-muted small text-center px-2">Preview Cover</span>
                        </div>
                        <div class="flex-grow-1" style="max-width: 420px;">
                            <input type="file"
                                   class="form-control"
                                   id="cover_buku"
                                   name="cover_buku"
                                   accept="image/jpeg,image/png,image/webp,image/gif"
                                   required>
                            <div class="form-text">
                                Format yang didukung: JPG, JPEG, PNG, GIF, atau WEBP. Ukuran maksimal 2 MB.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <hr class="my-4">

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-save me-1"></i> Simpan Data
                </button>
                <a href="buku.php" class="btn btn-light border">Batal</a>
            </div>
        </form>
    </div>
</div>

<script>
// Live preview gambar cover buku sebelum diunggah
document.getElementById('cover_buku').addEventListener('change', function (e) {
    const file = e.target.files[0];
    const previewBox = document.getElementById('previewBox');
    if (!file) {
        previewBox.innerHTML = '<span class="text-muted small text-center px-2">Preview Cover</span>';
        return;
    }
    const reader = new FileReader();
    reader.onload = function (ev) {
        previewBox.innerHTML = '<img src="' + ev.target.result + '" alt="Preview Cover">';
    };
    reader.readAsDataURL(file);
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
