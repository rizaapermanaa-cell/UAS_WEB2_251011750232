<?php
/**
 * Halaman Utama Data Entri: Data Buku Perpustakaan (Read, Search, Sort, Pagination)
 * Memenuhi ketentuan minimal 6 kolom tabel + kolom gambar cover + tombol Add Data, Report Data, Edit, Delete.
 */

require_once __DIR__ . '/includes/AuthMiddleware.php';
require_once __DIR__ . '/models/BukuModel.php';

$bukuModel = new BukuModel(Database::getConnection());

// Parameter filter, entri per halaman, sorting, dan halaman aktif
$search = trim($_GET['search'] ?? '');
$limit = (int) ($_GET['entries'] ?? 10);
if (!in_array($limit, [5, 10, 25, 50], true)) {
    $limit = 10;
}

$sortBy = $_GET['sort'] ?? 'id_buku';
$sortDir = strtoupper($_GET['dir'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';

$totalFiltered = $bukuModel->countFiltered($search);
$totalPages = max(1, (int) ceil($totalFiltered / $limit));
$page = max(1, min($totalPages, (int) ($_GET['page'] ?? 1)));
$offset = ($page - 1) * $limit;

$books = $bukuModel->getPaginated($search, $limit, $offset, $sortBy, $sortDir);

$startEntry = $totalFiltered > 0 ? $offset + 1 : 0;
$endEntry = min($offset + $limit, $totalFiltered);

/**
 * Helper untuk membuat URL sorting kolom tabel.
 */
function sortLink(string $col, string $label, string $currentSort, string $currentDir, string $search, int $limit): string
{
    $nextDir = ($currentSort === $col && $currentDir === 'ASC') ? 'DESC' : 'ASC';
    $icon = 'bi-arrow-down-up text-muted opacity-50';
    if ($currentSort === $col) {
        $icon = $currentDir === 'ASC' ? 'bi-sort-up text-primary' : 'bi-sort-down text-primary';
    }
    $url = '?' . http_build_query([
        'search'  => $search,
        'entries' => $limit,
        'sort'    => $col,
        'dir'     => $nextDir,
        'page'    => 1,
    ]);
    return '<a href="' . e($url) . '" class="text-decoration-none text-dark d-inline-flex align-items-center gap-1">'
        . e($label) . ' <i class="bi ' . $icon . ' small"></i></a>';
}

$pageTitle = 'Data Buku Perpustakaan';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="text-center mb-3">
    <h3 class="fw-semibold mb-0">Data Buku Perpustakaan</h3>
</div>

<div class="card card-clean">
    <div class="card-body">
        <!-- Baris Tombol Aksi Utama (sesuai contoh tampilan soal) -->
        <div class="d-flex flex-wrap gap-2 mb-3">
            <a href="tambah.php" class="btn btn-primary btn-sm px-3 py-2">
                <i class="bi bi-plus-lg me-1"></i> Add Data
            </a>
            <a href="report_pdf.php" target="_blank" class="btn btn-info text-white btn-sm px-3 py-2">
                <i class="bi bi-file-earmark-pdf-fill me-1"></i> Report Data
            </a>
        </div>

        <!-- Baris Kontrol Show Entries & Search -->
        <form method="GET" action="buku.php" class="row g-2 align-items-center justify-content-between mb-3">
            <input type="hidden" name="sort" value="<?= e($sortBy) ?>">
            <input type="hidden" name="dir" value="<?= e($sortDir) ?>">

            <div class="col-auto d-flex align-items-center gap-2 small">
                <label for="entries" class="mb-0">Show</label>
                <select name="entries" id="entries" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                    <?php foreach ([5, 10, 25, 50] as $opt): ?>
                        <option value="<?= $opt ?>" <?= $limit === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                    <?php endforeach; ?>
                </select>
                <span>entries</span>
            </div>

            <div class="col-auto d-flex align-items-center gap-2 small">
                <label for="search" class="mb-0">Search:</label>
                <div class="input-group input-group-sm">
                    <input type="text"
                           name="search"
                           id="search"
                           class="form-control"
                           value="<?= e($search) ?>"
                           placeholder="Cari kode, judul, pengarang...">
                    <button class="btn btn-outline-secondary" type="submit" title="Cari">
                        <i class="bi bi-search"></i>
                    </button>
                    <?php if ($search !== ''): ?>
                        <a href="buku.php?entries=<?= $limit ?>" class="btn btn-outline-danger" title="Reset Pencarian">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>

        <!-- Tabel Data Buku Perpustakaan (9 Kolom Data + No + Action) -->
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="text-center" style="width: 50px;">No</th>
                        <th class="text-center" style="width: 72px;">Cover</th>
                        <th><?= sortLink('kode_buku', 'Kode Buku', $sortBy, $sortDir, $search, $limit) ?></th>
                        <th><?= sortLink('judul_buku', 'Judul Buku', $sortBy, $sortDir, $search, $limit) ?></th>
                        <th><?= sortLink('pengarang', 'Pengarang', $sortBy, $sortDir, $search, $limit) ?></th>
                        <th><?= sortLink('penerbit', 'Penerbit', $sortBy, $sortDir, $search, $limit) ?></th>
                        <th class="text-center"><?= sortLink('tahun_terbit', 'Tahun', $sortBy, $sortDir, $search, $limit) ?></th>
                        <th><?= sortLink('kategori', 'Kategori', $sortBy, $sortDir, $search, $limit) ?></th>
                        <th class="text-center"><?= sortLink('jumlah_stok', 'Stok', $sortBy, $sortDir, $search, $limit) ?></th>
                        <th><?= sortLink('rak_buku', 'Rak', $sortBy, $sortDir, $search, $limit) ?></th>
                        <th class="text-center" style="width: 145px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($books)): ?>
                        <tr>
                            <td colspan="11" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox fs-4 d-block mb-1"></i>
                                Data buku tidak ditemukan.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = $offset + 1; ?>
                        <?php foreach ($books as $book): ?>
                            <tr>
                                <td class="text-center"><?= $no++ ?></td>
                                <td class="text-center">
                                    <?= renderCoverThumb($book) ?>
                                </td>
                                <td class="fw-semibold text-primary text-nowrap"><?= e($book['kode_buku']) ?></td>
                                <td class="fw-medium"><?= e($book['judul_buku']) ?></td>
                                <td><?= e($book['pengarang']) ?></td>
                                <td><?= e($book['penerbit']) ?></td>
                                <td class="text-center"><?= e((string) $book['tahun_terbit']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= e($book['kategori']) ?></span></td>
                                <td class="text-center">
                                    <span class="badge <?= (int) $book['jumlah_stok'] < 5 ? 'bg-warning text-dark' : 'bg-success' ?>">
                                        <?= e((string) $book['jumlah_stok']) ?>
                                    </span>
                                </td>
                                <td class="text-nowrap"><?= e($book['rak_buku']) ?></td>
                                <td class="text-center text-nowrap">
                                    <a href="edit.php?id=<?= (int) $book['id_buku'] ?>" class="btn btn-success btn-sm">
                                        Edit
                                    </a>
                                    <button type="button"
                                            class="btn btn-danger btn-sm"
                                            data-bs-toggle="modal"
                                            data-bs-target="#deleteModal"
                                            data-id="<?= (int) $book['id_buku'] ?>"
                                            data-judul="<?= e($book['judul_buku']) ?>">
                                        Delete
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Baris Info Entri & Pagination -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 small">
            <div class="text-muted">
                Showing <?= $startEntry ?> to <?= $endEntry ?> of <?= $totalFiltered ?> entries
            </div>

            <nav aria-label="Navigasi Halaman">
                <ul class="pagination pagination-sm mb-0">
                    <?php
                    $buildPageUrl = static function (int $targetPage) use ($search, $limit, $sortBy, $sortDir): string {
                        return '?' . http_build_query([
                            'search'  => $search,
                            'entries' => $limit,
                            'sort'    => $sortBy,
                            'dir'     => $sortDir,
                            'page'    => $targetPage,
                        ]);
                    };
                    ?>
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= e($buildPageUrl(max(1, $page - 1))) ?>">Previous</a>
                    </li>
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                            <a class="page-link" href="<?= e($buildPageUrl($p)) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= e($buildPageUrl(min($totalPages, $page + 1))) ?>">Next</a>
                    </li>
                </ul>
            </nav>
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

<!-- Modal Konfirmasi Hapus Data -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="hapus.php">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                <input type="hidden" name="id_buku" id="deleteBookId" value="">
                <div class="modal-header">
                    <h5 class="modal-title text-danger">
                        <i class="bi bi-trash-fill me-1"></i> Konfirmasi Hapus Buku
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Apakah Anda yakin ingin menghapus data buku <strong id="deleteBookTitle"></strong>?
                    File gambar cover terkait juga akan dihapus.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Ya, Hapus Data</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Mengisi data ke modal preview cover buku
const coverModal = document.getElementById('coverModal');
if (coverModal) {
    coverModal.addEventListener('show.bs.modal', function (event) {
        const trigger = event.relatedTarget;
        document.getElementById('coverModalTitle').textContent = trigger.getAttribute('data-title');
        document.getElementById('coverModalImage').src = trigger.getAttribute('data-cover');
    });
}

// Mengisi data ke modal konfirmasi hapus buku
const deleteModal = document.getElementById('deleteModal');
if (deleteModal) {
    deleteModal.addEventListener('show.bs.modal', function (event) {
        const trigger = event.relatedTarget;
        document.getElementById('deleteBookId').value = trigger.getAttribute('data-id');
        document.getElementById('deleteBookTitle').textContent = trigger.getAttribute('data-judul');
    });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
