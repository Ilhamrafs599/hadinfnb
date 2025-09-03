<?php
// download_template.php

require_once '../vendor/autoload.php'; // Pastikan path ini benar!
require_once '../admin/partials/koneksi.php'; // Tambahkan koneksi ke DB untuk mendapatkan daftar produk

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat; // Untuk format angka


// Ambil daftar produk dari database secara dinamis
$produk_query = $koneksi->query("SELECT id, nama_produk FROM produk ORDER BY id ASC");
$produk_list = [];
while ($p = $produk_query->fetch_assoc()) {
    $produk_list[] = $p;
}
$jumlah_produk = count($produk_list);

// Buat objek Spreadsheet baru
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// --- Hitung posisi kolom secara dinamis ---
// Kolom tetap awal
$col_no_idx = 1; // A
$col_tanggal_idx = 2; // B
$col_unit_kerja_idx = 3; // C

// Kolom produk dimulai setelah unit kerja
$start_produk_col_index = $col_unit_kerja_idx + 1; // Kolom D
$last_produk_col_index = $start_produk_col_index + $jumlah_produk - 1;

// Kolom finansial dan lainnya setelah produk
$col_harga_ref_idx = $last_produk_col_index + 1; // HARGA (referensi)
$col_jumlah_pendapatan_idx = $col_harga_ref_idx + 1; // JUMLAH PENDAPATAN
$col_biaya_ref_idx = $col_jumlah_pendapatan_idx + 1; // BIAYA (referensi)
$col_jumlah_biaya_idx = $col_biaya_ref_idx + 1; // JUMLAH BIAYA
$col_laba_idx = $col_jumlah_biaya_idx + 1; // LABA
$col_metode_pembayaran_idx = $col_laba_idx + 1; // Cash/Kredit
$col_nomor_invoice_ref_idx = $col_metode_pembayaran_idx + 1; // Nomor Invoice (referensi)
$col_paid_ref_idx = $col_nomor_invoice_ref_idx + 1; // Paid (referensi)
$col_balance_ref_idx = $col_paid_ref_idx + 1; // Balance (referensi)
$col_keterangan_idx = $col_balance_ref_idx + 1; // KETERANGAN

// Huruf kolom terakhir
$last_col_letter = Coordinate::stringFromColumnIndex($col_keterangan_idx);

// --- Judul Utama ---
$current_month_year = date('F Y'); // Ambil bulan dan tahun saat ini
$sheet->mergeCells('A1:'.$last_col_letter.'1')->setCellValue('A1', 'LAPORAN DISTRIBUSI AKUADIN ' . strtoupper($current_month_year));
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
$sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// --- Header Tabel (Baris 3 & 4) ---
$headerStyle = [
    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F81BD']]
];
$sheet->getStyle('A3:'.$last_col_letter.'4')->applyFromArray($headerStyle);
$sheet->getStyle('A3:'.$last_col_letter.'4')->getAlignment()->setWrapText(true);

// Header Utama (Baris 3)
$sheet->mergeCells(Coordinate::stringFromColumnIndex($col_no_idx).'3:'.Coordinate::stringFromColumnIndex($col_no_idx).'4')->setCellValue(Coordinate::stringFromColumnIndex($col_no_idx).'3', 'NO.');
$sheet->mergeCells(Coordinate::stringFromColumnIndex($col_tanggal_idx).'3:'.Coordinate::stringFromColumnIndex($col_tanggal_idx).'4')->setCellValue(Coordinate::stringFromColumnIndex($col_tanggal_idx).'3', 'TANGGAL');
$sheet->mergeCells(Coordinate::stringFromColumnIndex($col_unit_kerja_idx).'3:'.Coordinate::stringFromColumnIndex($col_unit_kerja_idx).'4')->setCellValue(Coordinate::stringFromColumnIndex($col_unit_kerja_idx).'3', 'UNIT KERJA / PK (INVOICE)');

// Header PENJUALAN (Produk Dinamis)
$sheet->mergeCells(Coordinate::stringFromColumnIndex($start_produk_col_index).'3:'.Coordinate::stringFromColumnIndex($last_produk_col_index).'3')->setCellValue(Coordinate::stringFromColumnIndex($start_produk_col_index).'3', 'PENJUALAN');
// Sub-header produk (Baris 4)
foreach ($produk_list as $index => $produk) {
    $col_letter = Coordinate::stringFromColumnIndex($start_produk_col_index + $index);
    $sheet->setCellValue($col_letter.'4', $produk['nama_produk']);
    $sheet->getColumnDimension($col_letter)->setWidth(12); // Lebar kolom produk
}

// Header HARGA, JUMLAH PENDAPATAN, BIAYA, JUMLAH BIAYA, LABA (Baris 3 & 4)
$sheet->mergeCells(Coordinate::stringFromColumnIndex($col_harga_ref_idx).'3:'.Coordinate::stringFromColumnIndex($col_harga_ref_idx).'4')->setCellValue(Coordinate::stringFromColumnIndex($col_harga_ref_idx).'3', 'HARGA');
$sheet->mergeCells(Coordinate::stringFromColumnIndex($col_jumlah_pendapatan_idx).'3:'.Coordinate::stringFromColumnIndex($col_jumlah_pendapatan_idx).'4')->setCellValue(Coordinate::stringFromColumnIndex($col_jumlah_pendapatan_idx).'3', 'JUMLAH PENDAPATAN');
$sheet->mergeCells(Coordinate::stringFromColumnIndex($col_biaya_ref_idx).'3:'.Coordinate::stringFromColumnIndex($col_biaya_ref_idx).'4')->setCellValue(Coordinate::stringFromColumnIndex($col_biaya_ref_idx).'3', 'BIAYA');
$sheet->mergeCells(Coordinate::stringFromColumnIndex($col_jumlah_biaya_idx).'3:'.Coordinate::stringFromColumnIndex($col_jumlah_biaya_idx).'4')->setCellValue(Coordinate::stringFromColumnIndex($col_jumlah_biaya_idx).'3', 'JUMLAH BIAYA');
$sheet->mergeCells(Coordinate::stringFromColumnIndex($col_laba_idx).'3:'.Coordinate::stringFromColumnIndex($col_laba_idx).'4')->setCellValue(Coordinate::stringFromColumnIndex($col_laba_idx).'3', 'LABA');

// Header PEMBAYARAN (Baris 3)
$sheet->mergeCells(Coordinate::stringFromColumnIndex($col_metode_pembayaran_idx).'3:'.Coordinate::stringFromColumnIndex($col_nomor_invoice_ref_idx).'3')->setCellValue(Coordinate::stringFromColumnIndex($col_metode_pembayaran_idx).'3', 'PEMBAYARAN');
// Sub-header PEMBAYARAN (Baris 4)
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_metode_pembayaran_idx).'4', 'Cash/Kredit');
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_nomor_invoice_ref_idx).'4', 'Nomor Invoice');

// Header Status Pembayaran Kredit (Baris 3)
$sheet->mergeCells(Coordinate::stringFromColumnIndex($col_paid_ref_idx).'3:'.Coordinate::stringFromColumnIndex($col_balance_ref_idx).'3')->setCellValue(Coordinate::stringFromColumnIndex($col_paid_ref_idx).'3', 'Status Pembayaran Kredit');
// Sub-header Status Pembayaran Kredit (Baris 4)
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_paid_ref_idx).'4', 'Paid');
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_balance_ref_idx).'4', 'Balance');

// Header KETERANGAN (Baris 3 & 4)
$sheet->mergeCells(Coordinate::stringFromColumnIndex($col_keterangan_idx).'3:'.Coordinate::stringFromColumnIndex($col_keterangan_idx).'4')->setCellValue(Coordinate::stringFromColumnIndex($col_keterangan_idx).'3', 'KETERANGAN');

// --- Atur Lebar Kolom Tetap ---
$sheet->getColumnDimension(Coordinate::stringFromColumnIndex($col_no_idx))->setWidth(5);
$sheet->getColumnDimension(Coordinate::stringFromColumnIndex($col_tanggal_idx))->setWidth(15);
$sheet->getColumnDimension(Coordinate::stringFromColumnIndex($col_unit_kerja_idx))->setWidth(30);
$sheet->getColumnDimension(Coordinate::stringFromColumnIndex($col_harga_ref_idx))->setWidth(15);
$sheet->getColumnDimension(Coordinate::stringFromColumnIndex($col_jumlah_pendapatan_idx))->setWidth(20);
$sheet->getColumnDimension(Coordinate::stringFromColumnIndex($col_biaya_ref_idx))->setWidth(15);
$sheet->getColumnDimension(Coordinate::stringFromColumnIndex($col_jumlah_biaya_idx))->setWidth(20);
$sheet->getColumnDimension(Coordinate::stringFromColumnIndex($col_laba_idx))->setWidth(15);
$sheet->getColumnDimension(Coordinate::stringFromColumnIndex($col_metode_pembayaran_idx))->setWidth(15);
$sheet->getColumnDimension(Coordinate::stringFromColumnIndex($col_nomor_invoice_ref_idx))->setWidth(25);
$sheet->getColumnDimension(Coordinate::stringFromColumnIndex($col_paid_ref_idx))->setWidth(15);
$sheet->getColumnDimension(Coordinate::stringFromColumnIndex($col_balance_ref_idx))->setWidth(15);
$sheet->getColumnDimension(Coordinate::stringFromColumnIndex($col_keterangan_idx))->setWidth(30);

// --- Contoh Data (Baris 5 dst) ---
$rowIndex = 5; // Mulai data dari baris ke-5
$today = date('Y-m-d'); // Tanggal hari ini dalam format YYYY-MM-DD
$yesterday = date('Y-m-d', strtotime('-1 day')); // Tanggal kemarin

// Contoh Data 1: Pembelian Cash, Campuran Produk
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_no_idx) . $rowIndex, 1);
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_tanggal_idx) . $rowIndex, $today); // Tanggal YYYY-MM-DD
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_unit_kerja_idx) . $rowIndex, 'CV. Bintang Harapan');

$qty_600ml_ex1 = 10;
$qty_330ml_ex1 = 5;
$qty_galon19l_ex1 = 0;

$harga_satuan_600ml = 2500;
$biaya_satuan_600ml = 1500;
$harga_satuan_330ml = 1800;
$biaya_satuan_330ml = 1000;
$harga_satuan_galon19l = 18000;
$biaya_satuan_galon19l = 9000;

$total_pendapatan_ex1 = ($qty_600ml_ex1 * $harga_satuan_600ml) + ($qty_330ml_ex1 * $harga_satuan_330ml);
$total_biaya_ex1 = ($qty_600ml_ex1 * $biaya_satuan_600ml) + ($qty_330ml_ex1 * $biaya_satuan_330ml);
$laba_ex1 = $total_pendapatan_ex1 - $total_biaya_ex1;

foreach ($produk_list as $index => $produk) {
    $col_letter = Coordinate::stringFromColumnIndex($start_produk_col_index + $index);
    $qty = 0;
    if (strtolower($produk['nama_produk']) == '600 ml') {
        $qty = $qty_600ml_ex1;
    } elseif (strtolower($produk['nama_produk']) == '330 ml') {
        $qty = $qty_330ml_ex1;
    } elseif (strtolower($produk['nama_produk']) == 'galon 19 l') {
        $qty = $qty_galon19l_ex1;
    }
    $sheet->setCellValue($col_letter . $rowIndex, $qty);
}

// Untuk kolom HARGA dan BIAYA (referensi), masukkan contoh harga per unit yang paling dominan atau rata-rata.
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_harga_ref_idx) . $rowIndex, $harga_satuan_600ml);
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_jumlah_pendapatan_idx) . $rowIndex, $total_pendapatan_ex1);
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_biaya_ref_idx) . $rowIndex, $biaya_satuan_600ml);
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_jumlah_biaya_idx) . $rowIndex, $total_biaya_ex1);
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_laba_idx) . $rowIndex, $laba_ex1);
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_metode_pembayaran_idx) . $rowIndex, 'Cash');
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_nomor_invoice_ref_idx) . $rowIndex, 'INV/001/' . date('m/Y'));
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_paid_ref_idx) . $rowIndex, $total_pendapatan_ex1);
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_balance_ref_idx) . $rowIndex, 0);
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_keterangan_idx) . $rowIndex, 'Order rutinan');
$rowIndex++;

// Contoh Data 2: Pembelian Kredit, Hanya Galon
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_no_idx) . $rowIndex, 2);
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_tanggal_idx) . $rowIndex, $yesterday); // Tanggal kemarin
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_unit_kerja_idx) . $rowIndex, 'Toko Kelontong Sejahtera');

$qty_600ml_ex2 = 0;
$qty_330ml_ex2 = 0;
$qty_galon19l_ex2 = 2;

$total_pendapatan_ex2 = ($qty_galon19l_ex2 * $harga_satuan_galon19l);
$total_biaya_ex2 = ($qty_galon19l_ex2 * $biaya_satuan_galon19l);
$laba_ex2 = $total_pendapatan_ex2 - $total_biaya_ex2;

foreach ($produk_list as $index => $produk) {
    $col_letter = Coordinate::stringFromColumnIndex($start_produk_col_index + $index);
    $qty = 0;
    if (strtolower($produk['nama_produk']) == '600 ml') {
        $qty = $qty_600ml_ex2;
    } elseif (strtolower($produk['nama_produk']) == '330 ml') {
        $qty = $qty_330ml_ex2;
    } elseif (strtolower($produk['nama_produk']) == 'galon 19 l') {
        $qty = $qty_galon19l_ex2;
    }
    $sheet->setCellValue($col_letter . $rowIndex, $qty);
}

$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_harga_ref_idx) . $rowIndex, $harga_satuan_galon19l);
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_jumlah_pendapatan_idx) . $rowIndex, $total_pendapatan_ex2);
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_biaya_ref_idx) . $rowIndex, $biaya_satuan_galon19l);
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_jumlah_biaya_idx) . $rowIndex, $total_biaya_ex2);
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_laba_idx) . $rowIndex, $laba_ex2);
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_metode_pembayaran_idx) . $rowIndex, 'Kredit');
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_nomor_invoice_ref_idx) . $rowIndex, 'INV/002/' . date('m/Y', strtotime('-1 day')));
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_paid_ref_idx) . $rowIndex, 0);
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_balance_ref_idx) . $rowIndex, $total_pendapatan_ex2);
$sheet->setCellValue(Coordinate::stringFromColumnIndex($col_keterangan_idx) . $rowIndex, 'Pembayaran minggu depan');
$rowIndex++;


// Terapkan format angka pada kolom-kolom finansial
$currencyCols = [
    Coordinate::stringFromColumnIndex($col_harga_ref_idx),
    Coordinate::stringFromColumnIndex($col_jumlah_pendapatan_idx),
    Coordinate::stringFromColumnIndex($col_biaya_ref_idx),
    Coordinate::stringFromColumnIndex($col_jumlah_biaya_idx),
    Coordinate::stringFromColumnIndex($col_laba_idx),
    Coordinate::stringFromColumnIndex($col_paid_ref_idx),
    Coordinate::stringFromColumnIndex($col_balance_ref_idx)
];
foreach ($currencyCols as $col) {
    // Gunakan FORMAT_NUMBER_COMMA_SEPARATED1 untuk angka tanpa simbol mata uang
    $sheet->getStyle($col.'5:'.$col.$rowIndex)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
}

// Berikan instruksi tambahan di bagian bawah sheet
$rowNotes = $rowIndex + 1; // Mulai dari baris setelah data contoh + 1 baris kosong
$sheet->setCellValue('A' . $rowNotes, 'CATATAN PENTING UNTUK IMPORT DARI FORMAT LAPORAN INI:');
$sheet->getStyle('A' . $rowNotes)->getFont()->setBold(true)->setSize(12);

$sheet->setCellValue('A' . ($rowNotes + 1), '1. Kolom "NO.", "HARGA", "BIAYA", "NOMOR INVOICE", "PAID", dan "BALANCE" di file ini hanya untuk referensi Anda dan TIDAK DIGUNAKAN saat proses impor. Kolom "JUMLAH BIAYA" dan "JUMLAH PENDAPATAN" akan digunakan sebagai total baris.');
$sheet->setCellValue('A' . ($rowNotes + 2), '2. NAMA PRODUK di kolom "PENJUALAN" (misal: "600 ML", "330 ML", "GALON 19 L") harus SAMA PERSIS dengan NAMA PRODUK di database Anda (case-insensitive).');
$sheet->setCellValue('A' . ($rowNotes + 3), '3. Jika ada QTY > 0 untuk suatu produk di suatu baris, sistem akan membuat ENTRI TRANSAKSI TERPISAH untuk produk tersebut di database penjualan.');
$sheet->setCellValue('A' . ($rowNotes + 4), '4. Kolom "TANGGAL" harus dalam format YYYY-MM-DD (contoh: 2025-07-27).');
$sheet->setCellValue('A' . ($rowNotes + 5), '5. Kolom "JUMLAH PENDAPATAN", "JUMLAH BIAYA" dan "LABA" harus angka. Simbol mata uang (Rp) dan pemisah ribuan (titik/koma) akan dihapus otomatis.');
$sheet->setCellValue('A' . ($rowNotes + 6), '6. Kolom "Cash/Kredit" harus diisi "Cash" atau "Kredit".');
$sheet->setCellValue('A' . ($rowNotes + 7), '7. **PERHATIAN: Karena "Harga Satuan" dan "Biaya Satuan" individual per produk tidak ada di laporan ini, sistem AKAN MENGHITUNG NILAI RATA-RATA dari total "JUMLAH PENDAPATAN" dan "LABA" dibagi dengan TOTAL QTY semua produk di baris tersebut. Ini mungkin TIDAK AKURAT jika produk Anda memiliki harga satuan/biaya satuan yang sangat bervariasi. Kolom "HARGA" dan "BIAYA" (per unit) di template ini hanya untuk referensi manual Anda.**');
$sheet->getStyle('A' . ($rowNotes + 7))->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_RED));


// Nama file yang akan diunduh
$fileName = "template_import_penjualan.xlsx";

// Set header HTTP untuk mengunduh file
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $fileName . '"');
header('Cache-Control: max-age=0');

// Simpan file ke output
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit();