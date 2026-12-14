<?php
/**
 * Report PDF Data Buku Perpustakaan
 * Menggunakan library FPDF (PHP Native) dengan pewarisan class (OOP)
 * untuk mencetak seluruh data buku beserta foto cover ke dalam dokumen PDF siap unduh/cetak.
 */

require_once __DIR__ . '/includes/AuthMiddleware.php';
require_once __DIR__ . '/models/BukuModel.php';
require_once __DIR__ . '/libs/fpdf/fpdf.php';

/**
 * Subclass FPDF untuk kustomisasi Header, Footer, dan rendering foto cover buku.
 */
class BukuReportPDF extends FPDF
{
    private string $printedBy;

    /** @var string[] Daftar file gambar sementara yang dibuat saat render PDF */
    private array $tempFiles = [];

    public function __construct(string $orientation, string $unit, string $size, string $printedBy)
    {
        parent::__construct($orientation, $unit, $size);
        $this->printedBy = $printedBy;
    }

    /**
     * Header otomatis di setiap halaman PDF.
     */
    public function Header(): void
    {
        // Kop Laporan
        $this->SetFont('Arial', 'B', 15);
        $this->SetTextColor(13, 110, 253);
        $this->Cell(0, 7, $this->toPdfText('LAPORAN DATA BUKU PERPUSTAKAAN'), 0, 1, 'C');

        $this->SetFont('Arial', '', 10);
        $this->SetTextColor(75, 85, 99);
        $this->Cell(0, 5, $this->toPdfText('Universitas Pamulang - Program Studi Sistem Informasi S-1 (UAS Pemrograman Web 2)'), 0, 1, 'C');

        $this->SetFont('Arial', 'I', 8.5);
        $this->Cell(
            0,
            5,
            $this->toPdfText('Dicetak pada: ' . date('d/m/Y H:i:s') . ' WIB | Petugas: ' . $this->printedBy),
            0,
            1,
            'C'
        );

        // Garis pemisah kop
        $this->SetDrawColor(13, 110, 253);
        $this->SetLineWidth(0.6);
        $this->Line(10, $this->GetY() + 2, 287, $this->GetY() + 2);
        $this->Ln(6);

        // Header Tabel (total lebar = 277 mm)
        $this->SetFillColor(13, 110, 253);
        $this->SetTextColor(255, 255, 255);
        $this->SetDrawColor(200, 208, 218);
        $this->SetLineWidth(0.2);
        $this->SetFont('Arial', 'B', 9);

        $headers = [
            ['No', 10, 'C'],
            ['Kode', 20, 'C'],
            ['Judul Buku', 61, 'L'],
            ['Pengarang', 45, 'L'],
            ['Penerbit', 38, 'L'],
            ['Tahun', 14, 'C'],
            ['Kategori', 35, 'L'],
            ['Stok', 14, 'C'],
            ['Rak', 20, 'C'],
            ['Cover', 20, 'C'],
        ];

        foreach ($headers as [$label, $width, $align]) {
            $this->Cell($width, 8, $this->toPdfText($label), 1, 0, $align, true);
        }
        $this->Ln();
    }

    /**
     * Footer otomatis di setiap halaman PDF.
     */
    public function Footer(): void
    {
        $this->SetY(-14);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(107, 114, 128);
        $this->Cell(0, 8, $this->toPdfText('Halaman ' . $this->PageNo() . ' dari {nb}'), 0, 0, 'R');
    }

    /**
     * Mengembalikan batas koordinat Y sebelum auto page break.
     */
    public function getPageBreakLimit(): float
    {
        return $this->PageBreakTrigger;
    }

    /**
     * Mengonversi string UTF-8 ke ISO-8859-1 agar aman dirender oleh FPDF.
     */
    public function toPdfText(string $text, int $maxChars = 0): string
    {
        if ($maxChars > 0 && mb_strlen($text) > $maxChars) {
            $text = mb_substr($text, 0, $maxChars - 3) . '...';
        }

        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $text);
            if ($converted !== false) {
                return $converted;
            }
        }

        return mb_convert_encoding($text, 'ISO-8859-1', 'UTF-8');
    }

    /**
     * Menggambar foto cover buku secara proporsional di dalam sel tabel PDF.
     */
    public function renderCoverCell(string $coverFilename, float $cellWidth, float $cellHeight, bool $fill): void
    {
        $cellX = $this->GetX();
        $cellY = $this->GetY();

        // Gambar bingkai & latar belakang sel terlebih dahulu
        $this->Cell($cellWidth, $cellHeight, '', 1, 1, 'C', $fill);

        $filePath = $coverFilename !== ''
            ? UPLOAD_DIR_PATH . DIRECTORY_SEPARATOR . basename($coverFilename)
            : '';

        $imgInfo = ($filePath !== '' && is_file($filePath))
            ? $this->prepareCoverForPdf($filePath)
            : null;

        if ($imgInfo !== null) {
            $maxW = $cellWidth - 4;
            $maxH = $cellHeight - 4;
            $scale = min($maxW / $imgInfo['w'], $maxH / $imgInfo['h']);
            $drawW = $imgInfo['w'] * $scale;
            $drawH = $imgInfo['h'] * $scale;

            $imgX = $cellX + ($cellWidth - $drawW) / 2;
            $imgY = $cellY + ($cellHeight - $drawH) / 2;

            try {
                $this->Image($imgInfo['path'], $imgX, $imgY, $drawW, $drawH, $imgInfo['type']);
                return;
            } catch (Throwable $e) {
                // Fallback ke teks jika FPDF gagal membaca gambar tertentu
            }
        }

        // Tampilkan keterangan jika belum ada foto cover
        $savedY = $this->GetY();
        $this->SetXY($cellX, $cellY);
        $this->SetFont('Arial', 'I', 7.5);
        $this->SetTextColor(148, 163, 184);
        $this->Cell($cellWidth, $cellHeight, 'No Foto', 0, 0, 'C');
        $this->SetXY($this->lMargin, $savedY);
    }

    /**
     * Menghapus seluruh file PNG sementara yang dibuat selama render PDF.
     */
    public function cleanupTempFiles(): void
    {
        foreach ($this->tempFiles as $tmp) {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        }
        $this->tempFiles = [];
    }

    /**
     * Menyiapkan file gambar (JPG/PNG/GIF/WEBP/SVG) agar kompatibel dengan FPDF.
     *
     * @return array{path: string, type: string, w: int, h: int}|null
     */
    private function prepareCoverForPdf(string $filePath): ?array
    {
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        if ($ext === 'svg') {
            return $this->renderSvgCoverToPng($filePath);
        }

        $info = @getimagesize($filePath);
        if ($info === false || empty($info[0]) || empty($info[1])) {
            return null;
        }

        $w = (int) $info[0];
        $h = (int) $info[1];
        $type = (int) $info[2];

        if ($type === IMAGETYPE_JPEG) {
            return ['path' => $filePath, 'type' => 'JPG', 'w' => $w, 'h' => $h];
        }

        if ($type === IMAGETYPE_PNG) {
            // FPDF menolak PNG interlaced, konversi via GD ke PNG non-interlaced jika perlu
            $header = @file_get_contents($filePath, false, null, 0, 29);
            $isInterlaced = ($header !== false && strlen($header) >= 29 && $header[28] !== "\x00");
            if (!$isInterlaced) {
                return ['path' => $filePath, 'type' => 'PNG', 'w' => $w, 'h' => $h];
            }

            if (function_exists('imagecreatefrompng')) {
                $im = @imagecreatefrompng($filePath);
                if ($im !== false) {
                    $tmpPath = $this->saveGdAsTempPng($im);
                    imagedestroy($im);
                    if ($tmpPath !== null) {
                        return ['path' => $tmpPath, 'type' => 'PNG', 'w' => $w, 'h' => $h];
                    }
                }
            }
            return null;
        }

        if ($type === IMAGETYPE_GIF && function_exists('imagepng') && function_exists('imagecreatefromgif')) {
            return ['path' => $filePath, 'type' => 'GIF', 'w' => $w, 'h' => $h];
        }

        if ($type === IMAGETYPE_WEBP && function_exists('imagecreatefromwebp')) {
            $im = @imagecreatefromwebp($filePath);
            if ($im !== false) {
                $tmpPath = $this->saveGdAsTempPng($im);
                imagedestroy($im);
                if ($tmpPath !== null) {
                    return ['path' => $tmpPath, 'type' => 'PNG', 'w' => $w, 'h' => $h];
                }
            }
        }

        return null;
    }

    /**
     * Merender cover buku SVG bawaan menjadi thumbnail PNG menggunakan GD agar tampil di FPDF.
     *
     * @return array{path: string, type: string, w: int, h: int}|null
     */
    private function renderSvgCoverToPng(string $svgPath): ?array
    {
        if (!function_exists('imagecreatetruecolor') || !function_exists('imagepng')) {
            return null;
        }

        $svgContent = @file_get_contents($svgPath);
        if ($svgContent === false) {
            return null;
        }

        // Ambil warna gradasi & teks dari SVG sampel
        preg_match_all('/stop-color="(#[0-9a-fA-F]{6})"/', $svgContent, $colorMatches);
        $hex1 = $colorMatches[1][0] ?? '#1d4ed8';
        $hex2 = $colorMatches[1][1] ?? '#3b82f6';

        preg_match_all('/<text[^>]*>(.*?)<\/text>/s', $svgContent, $textMatches);
        $kodeText = html_entity_decode(trim($textMatches[1][0] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8');
        $judulText = html_entity_decode(trim($textMatches[1][1] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8');
        $katText = html_entity_decode(trim($textMatches[1][2] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8');

        $w = 180;
        $h = 240;
        $im = imagecreatetruecolor($w, $h);
        if ($im === false) {
            return null;
        }

        [$r1, $g1, $b1] = sscanf($hex1, '#%02x%02x%02x') ?: [29, 78, 216];
        [$r2, $g2, $b2] = sscanf($hex2, '#%02x%02x%02x') ?: [59, 130, 246];

        for ($y = 0; $y < $h; $y++) {
            $ratio = $y / max(1, $h - 1);
            $r = (int) round($r1 + ($r2 - $r1) * $ratio);
            $g = (int) round($g1 + ($g2 - $g1) * $ratio);
            $b = (int) round($b1 + ($b2 - $b1) * $ratio);
            $lineColor = imagecolorallocate($im, $r, $g, $b);
            imageline($im, 0, $y, $w - 1, $y, $lineColor);
        }

        $white = imagecolorallocate($im, 255, 255, 255);
        $borderColor = imagecolorallocatealpha($im, 255, 255, 255, 70);
        imagerectangle($im, 12, 14, $w - 13, $h - 15, $borderColor);

        $drawCentered = static function ($img, int $font, string $text, int $yPos, int $color) use ($w): void {
            if ($text === '') {
                return;
            }
            $maxChars = (int) floor(($w - 28) / max(1, imagefontwidth($font)));
            if (strlen($text) > $maxChars) {
                $text = substr($text, 0, max(1, $maxChars - 3)) . '...';
            }
            $textW = imagefontwidth($font) * strlen($text);
            $xPos = (int) max(10, ($w - $textW) / 2);
            imagestring($img, $font, $xPos, $yPos, $text, $color);
        };

        $drawCentered($im, 4, $kodeText, 48, $white);
        $drawCentered($im, 3, $judulText, 112, $white);
        $drawCentered($im, 2, $katText, 182, $white);

        $tmpPath = $this->saveGdAsTempPng($im);
        imagedestroy($im);

        if ($tmpPath === null) {
            return null;
        }

        return ['path' => $tmpPath, 'type' => 'PNG', 'w' => $w, 'h' => $h];
    }

    /**
     * Menyimpan GD image resource ke file PNG sementara non-interlaced.
     */
    private function saveGdAsTempPng($gdImage): ?string
    {
        $base = tempnam(sys_get_temp_dir(), 'pdf_cov_');
        if ($base === false) {
            return null;
        }

        $pngPath = $base . '.png';
        @unlink($base);

        imageinterlace($gdImage, false);
        imagesavealpha($gdImage, true);
        if (!@imagepng($gdImage, $pngPath)) {
            @unlink($pngPath);
            return null;
        }

        $this->tempFiles[] = $pngPath;
        return $pngPath;
    }
}

$bukuModel = new BukuModel(Database::getConnection());
$books = $bukuModel->getAllForReport();
$user = currentUser();
$printedBy = ($user['nama_lengkap'] ?? $user['username'] ?? 'Admin');

// Inisialisasi dokumen PDF Landscape A4 (total lebar isi = 277 mm)
$pdf = new BukuReportPDF('L', 'mm', 'A4', $printedBy);
$pdf->AliasNbPages();
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(true, 18);
$pdf->AddPage();

$totalStok = 0;
$rowHeight = 22.0;

try {
    if (empty($books)) {
        $pdf->SetFont('Arial', '', 9);
        $pdf->SetTextColor(107, 114, 128);
        $pdf->SetDrawColor(210, 214, 220);
        $pdf->Cell(277, 12, $pdf->toPdfText('Belum ada data buku perpustakaan yang tersimpan.'), 1, 1, 'C');
    } else {
        $no = 1;
        foreach ($books as $idx => $row) {
            if ($pdf->GetY() + $rowHeight > $pdf->getPageBreakLimit()) {
                $pdf->AddPage();
            }

            $totalStok += (int) $row['jumlah_stok'];
            $fill = ($idx % 2 === 1);

            $pdf->SetFont('Arial', '', 8.5);
            $pdf->SetTextColor(31, 41, 55);
            $pdf->SetDrawColor(210, 214, 220);
            $pdf->SetFillColor(246, 248, 251);

            $pdf->Cell(10, $rowHeight, (string) $no++, 1, 0, 'C', $fill);
            $pdf->Cell(20, $rowHeight, $pdf->toPdfText($row['kode_buku'], 14), 1, 0, 'C', $fill);
            $pdf->Cell(61, $rowHeight, $pdf->toPdfText($row['judul_buku'], 38), 1, 0, 'L', $fill);
            $pdf->Cell(45, $rowHeight, $pdf->toPdfText($row['pengarang'], 28), 1, 0, 'L', $fill);
            $pdf->Cell(38, $rowHeight, $pdf->toPdfText($row['penerbit'], 24), 1, 0, 'L', $fill);
            $pdf->Cell(14, $rowHeight, (string) $row['tahun_terbit'], 1, 0, 'C', $fill);
            $pdf->Cell(35, $rowHeight, $pdf->toPdfText($row['kategori'], 22), 1, 0, 'L', $fill);
            $pdf->Cell(14, $rowHeight, (string) $row['jumlah_stok'], 1, 0, 'C', $fill);
            $pdf->Cell(20, $rowHeight, $pdf->toPdfText($row['rak_buku'], 14), 1, 0, 'C', $fill);
            $pdf->renderCoverCell((string) ($row['cover_buku'] ?? ''), 20, $rowHeight, $fill);
        }

        // Baris Ringkasan Total
        if ($pdf->GetY() + 8 > $pdf->getPageBreakLimit()) {
            $pdf->AddPage();
        }
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->SetTextColor(31, 41, 55);
        $pdf->SetDrawColor(210, 214, 220);
        $pdf->SetFillColor(229, 240, 255);
        $pdf->Cell(223, 8, $pdf->toPdfText('Total Judul Buku: ' . count($books) . ' Judul | Total Stok Keseluruhan:'), 1, 0, 'R', true);
        $pdf->Cell(14, 8, (string) $totalStok, 1, 0, 'C', true);
        $pdf->Cell(40, 8, '', 1, 1, 'C', true);
    }

    // Pastikan tidak ada buffer output kotor sebelum mengirim header PDF
    if (ob_get_length()) {
        ob_end_clean();
    }

    $pdf->Output('I', 'Laporan_Data_Buku_Perpustakaan_' . date('Ymd_His') . '.pdf');
} finally {
    $pdf->cleanupTempFiles();
}
exit;
