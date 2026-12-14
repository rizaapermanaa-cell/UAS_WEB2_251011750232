<?php
/**
 * Endpoint Hapus Data Buku Perpustakaan (Delete + Hapus File Gambar)
 * Hanya menerima request POST dengan CSRF token yang valid.
 */

require_once __DIR__ . '/includes/AuthMiddleware.php';
require_once __DIR__ . '/models/BukuModel.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    setFlash('warning', 'Metode request tidak valid untuk menghapus data.');
    redirect('buku.php');
}

if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
    setFlash('danger', 'Token keamanan tidak valid.');
    redirect('buku.php');
}

$id = (int) ($_POST['id_buku'] ?? 0);
if ($id <= 0) {
    setFlash('danger', 'ID buku tidak valid.');
    redirect('buku.php');
}

$bukuModel = new BukuModel(Database::getConnection());
if ($bukuModel->deleteWithFile($id, UPLOAD_DIR_PATH)) {
    setFlash('success', 'Data buku dan file cover berhasil dihapus.');
} else {
    setFlash('danger', 'Data buku tidak ditemukan atau gagal dihapus.');
}

redirect('buku.php');
