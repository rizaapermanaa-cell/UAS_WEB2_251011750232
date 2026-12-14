<?php
/**
 * Halaman Dashboard Utama
 * Menampilkan ringkasan statistik Data Buku Perpustakaan dan daftar buku terbaru.
 */

require_once __DIR__ . '/includes/AuthMiddleware.php';
require_once __DIR__ . '/models/BukuModel.php';

$bukuModel = new BukuModel(Database::getConnection());
$stats = $bukuModel->getStatistics();
$recentBooks = $bukuModel->getPaginated('', 5, 0, 'id_buku', 'DESC');

$pageTitle = 'Dashboard - Data Buku Perpustakaan';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Dashboard Perpustakaan</h3>
        <p class="text-muted mb-0">Ringkasan pengelolaan Data Buku Perpustakaan (NIM Digit Terakhir 2).</p>
    </div>
    <div class="d-flex gap-2">
        <a href="tambah.php" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i> Add Data
        </a>
        <a href="report_pdf.php" target="_blank" class="btn btn-info text-white">
            <i class="bi bi-file-earmark-pdf me-1"></i> Report Data
        </a>
    </div>
</div>

<!-- Kartu Statistik -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card card-clean h-100 border-start border-4 border-primary">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Total Judul Buku</div>
                    <div class="fs-2 fw-bold text-dark mt-1"><?= e((string) $stats['total_judul']) ?></div>
                </div>
                <div class="bg-primary bg-opacity-10 text-primary rounded-3 p-3">
                    <i class="bi bi-book fs-3"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card card-clean h-100 border-start border-4 border-success">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Total Stok Buku</div>
                    <div class="fs-2 fw-bold text-dark mt-1"><?= e((string) $stats['total_stok']) ?></div>
                </div>
                <div class="bg-success bg-opacity-10 text-success rounded-3 p-3">
                    <i class="bi bi-stack fs-3"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card card-clean h-100 border-start border-4 border-info">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Total Kategori</div>
                    <div class="fs-2 fw-bold text-dark mt-1"><?= e((string) $stats['total_kategori']) ?></div>
                </div>
                <div class="bg-info bg-opacity-10 text-info rounded-3 p-3">
                    <i class="bi bi-tags fs-3"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card card-clean h-100 border-start border-4 border-warning">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Stok Menipis (&lt; 5)</div>
                    <div class="fs-2 fw-bold text-dark mt-1"><?= e((string) $stats['stok_menipis']) ?></div>
                </div>
                <div class="bg-warning bg-opacity-10 text-warning rounded-3 p-3">
                    <i class="bi bi-exclamation-triangle fs-3"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tabel Buku Terbaru -->
<div class="card card-clean">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-semibold">
            <i class="bi bi-clock-history me-1 text-primary"></i> Buku Terbaru Ditambahkan
        </h5>
        <a href="buku.php" class="btn btn-sm btn-outline-primary">
            Lihat Semua Data <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Kode</th>
                        <th class="text-center">Cover</th>
                        <th>Judul Buku</th>
                        <th>Pengarang</th>
                        <th>Kategori</th>
                        <th>Tahun</th>
                        <th class="text-center">Stok</th>
                        <th>Rak</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentBooks)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">Belum ada data buku.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recentBooks as $book): ?>
                            <tr>
                                <td class="ps-3 fw-semibold text-primary"><?= e($book['kode_buku']) ?></td>
                                <td class="text-center">
                                    <?= renderCoverThumb($book) ?>
                                </td>
                                <td class="fw-medium"><?= e($book['judul_buku']) ?></td>
                                <td><?= e($book['pengarang']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= e($book['kategori']) ?></span></td>
                                <td><?= e((string) $book['tahun_terbit']) ?></td>
                                <td class="text-center">
                                    <span class="badge <?= (int) $book['jumlah_stok'] < 5 ? 'bg-warning text-dark' : 'bg-success' ?>">
                                        <?= e((string) $book['jumlah_stok']) ?>
                                    </span>
                                </td>
                                <td><?= e($book['rak_buku']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Preview Cover Buku -->
<div class="modal fade" id="coverModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title fw-semibold" id="coverModalTitle">Cover Buku</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-3">
                <img id="coverModalImage" src="" alt="Preview Cover" class="img-fluid rounded border">
            </div>
        </div>
    </div>
</div>

<script>
const coverModal = document.getElementById('coverModal');
if (coverModal) {
    coverModal.addEventListener('show.bs.modal', function (event) {
        const trigger = event.relatedTarget;
        document.getElementById('coverModalTitle').textContent = trigger.getAttribute('data-title');
        document.getElementById('coverModalImage').src = trigger.getAttribute('data-cover');
    });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
