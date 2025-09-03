<?php
// export_excel.php

require_once '../vendor/autoload.php';
require_once '../admin/partials/koneksi.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

// LANGKAH 1: Ambil daftar produk dari database secara dinamis
$produk_query = $koneksi->query("SELECT id, nama_produk FROM produk ORDER BY id ASC");
$produk_list = [];
while ($p = $produk_query->fetch_assoc()) {
    $produk_list[] = $p;
}
$jumlah_produk = count($produk_list);

// LANGKAH 2: Siapkan pemetaan ID produk ke kolom Excel
$produk_column_map = [];
$start_produk_col_index = 4;
foreach ($produk_list as $index => $produk) {
    $col_index = $start_produk_col_index + $index;
    $produk_column_map[$produk['id']] = Coordinate::stringFromColumnIndex($col_index);
}

// LANGKAH 3: Ambil semua data penjualan dan kelompokkan berdasarkan tanggal
$filter_bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('Y-m');
list($tahun, $bulan) = explode('-', $filter_bulan);
$query_penjualan = "SELECT p.*, pr.nama_produk FROM penjualan p JOIN produk pr ON p.id_produk = pr.id WHERE YEAR(p.tanggal_penjualan) = ? AND MONTH(p.tanggal_penjualan) = ? ORDER BY p.tanggal_penjualan, p.id ASC";
$stmt = $koneksi->prepare($query_penjualan);
$stmt->bind_param("ii", $tahun, $bulan);
$stmt->execute();
$hasil_penjualan = $stmt->get_result();

$data_by_date = [];
while ($row = $hasil_penjualan->fetch_assoc()) {
    $date = date('Y-m-d', strtotime($row['tanggal_penjualan']));
    $data_by_date[$date][] = $row;
}

// 4. Buat objek Spreadsheet baru
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// === STYLING DAN PENGISIAN DATA ===

// Hitung posisi kolom secara dinamis
$last_produk_col_index = $start_produk_col_index + $jumlah_produk - 1;
$harga_col_index = $last_produk_col_index + 1;
$jumlah_pendapatan_col_index = $harga_col_index + 1;
$biaya_col_index = $jumlah_pendapatan_col_index + 1;
$jumlah_biaya_col_index = $biaya_col_index + 1;
$laba_col_index = $jumlah_biaya_col_index + 1;
$metode_col_index = $laba_col_index + 1;
$invoice_col_index = $metode_col_index + 1;
$paid_col_index = $invoice_col_index + 1;
$balance_col_index = $paid_col_index + 1;
$keterangan_col_index = $balance_col_index + 1;
$last_col_letter = Coordinate::stringFromColumnIndex($keterangan_col_index);

// Judul Utama
$sheet->mergeCells('A1:'.$last_col_letter.'1')->setCellValue('A1', 'LAPORAN DISTRIBUSI AKUADIN ' . strtoupper(date('F Y', strtotime($filter_bulan))));
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
$sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Style untuk Header Tabel
$headerStyle = [
    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F81BD']]
];
$sheet->getStyle('A3:'.$last_col_letter.'4')->applyFromArray($headerStyle);
$sheet->getStyle('A3:'.$last_col_letter.'4')->getAlignment()->setWrapText(true);
$sheet->getStyle(Coordinate::stringFromColumnIndex($jumlah_pendapatan_col_index).'3:'.Coordinate::stringFromColumnIndex($jumlah_biaya_col_index).'3')->getFill()->getStartColor()->setRGB('C6E0B4');
$sheet->getStyle(Coordinate::stringFromColumnIndex($laba_col_index).'3')->getFill()->getStartColor()->setRGB('A9D08E');

// Bangun header Excel secara dinamis
$sheet->mergeCells('A3:A4')->setCellValue('A3', 'NO');
$sheet->mergeCells('B3:B4')->setCellValue('B3', 'TANGGAL');
$sheet->mergeCells('C3:C4')->setCellValue('C3', 'UNIT KERJA/PK (INVOICE)');
$start_produk_col_letter = Coordinate::stringFromColumnIndex($start_produk_col_index);
$end_produk_col_letter = Coordinate::stringFromColumnIndex($last_produk_col_index);
$sheet->mergeCells($start_produk_col_letter.'3:'.$end_produk_col_letter.'3')->setCellValue($start_produk_col_letter.'3', 'PENJUALAN');
foreach ($produk_list as $index => $produk) {
    $col_letter = Coordinate::stringFromColumnIndex($start_produk_col_index + $index);
    $sheet->setCellValue($col_letter.'4', $produk['nama_produk']);
}
$current_col = $harga_col_index;
$headers_kanan = [
    'HARGA', 'JUMLAH PENDAPATAN', 'BIAYA', 'JUMLAH BIAYA', 'LABA',
    'PEMBAYARAN' => ['Cash/Kredit', 'Nomor Invoice'],
    'Status Pembayaran Kredit' => ['Paid', 'Balance'],
    'KETERANGAN'
];
foreach ($headers_kanan as $key => $value) {
    $col_letter = Coordinate::stringFromColumnIndex($current_col);
    if (is_array($value)) {
        $sub_cols = count($value);
        $sheet->mergeCells($col_letter.'3:'.Coordinate::stringFromColumnIndex($current_col + $sub_cols - 1).'3')->setCellValue($col_letter.'3', $key);
        foreach ($value as $sub_value) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($current_col).'4', $sub_value);
            $current_col++;
        }
    } else {
        $sheet->mergeCells($col_letter.'3:'.$col_letter.'4')->setCellValue($col_letter.'3', $value);
        $current_col++;
    }
}

// Penyesuaian lebar kolom
$sheet->getColumnDimension('A')->setWidth(5);
$sheet->getColumnDimension('B')->setWidth(12);
$sheet->getColumnDimension('C')->setWidth(35);
$sheet->getColumnDimension(Coordinate::stringFromColumnIndex($harga_col_index))->setWidth(15);
$sheet->getColumnDimension(Coordinate::stringFromColumnIndex($jumlah_pendapatan_col_index))->setWidth(18);
$sheet->getColumnDimension(Coordinate::stringFromColumnIndex($biaya_col_index))->setWidth(15);
$sheet->getColumnDimension(Coordinate::stringFromColumnIndex($jumlah_biaya_col_index))->setWidth(18);
$sheet->getColumnDimension(Coordinate::stringFromColumnIndex($laba_col_index))->setWidth(18);
$sheet->getColumnDimension(Coordinate::stringFromColumnIndex($invoice_col_index))->setWidth(20);
$sheet->getColumnDimension(Coordinate::stringFromColumnIndex($paid_col_index))->setWidth(18);
$sheet->getColumnDimension(Coordinate::stringFromColumnIndex($balance_col_index))->setWidth(18);
$sheet->getColumnDimension(Coordinate::stringFromColumnIndex($keterangan_col_index))->setWidth(30);

// Loop data penjualan dengan logika subtotal harian & mingguan
$rowNumber = 5;
$no = 1;
$grand_total = array_fill_keys(array_keys($produk_column_map), 0);
$grand_total += ['pendapatan' => 0, 'biaya' => 0, 'laba' => 0, 'paid' => 0, 'balance' => 0];
$weekly_total = $grand_total;
$current_week = null;
$week_counter = 1;
$oddRowStyle = ['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F2F2F2']]];
$subtotalStyle = ['font' => ['bold' => true], 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFFF00']]];
$weeklyTotalStyle = ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '00B050']]];

foreach ($data_by_date as $date => $sales_records) {
    $week_of_year = date('W', strtotime($date));
    if ($current_week !== null && $week_of_year !== $current_week) {
        $sheet->mergeCells('A'.$rowNumber.':C'.$rowNumber)->setCellValue('A'.$rowNumber, 'TOTAL MINGGU ' . $week_counter);
        foreach ($produk_column_map as $id => $col_letter) { $sheet->setCellValue($col_letter.$rowNumber, $weekly_total[$id] > 0 ? $weekly_total[$id] : ''); }
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($jumlah_pendapatan_col_index).$rowNumber, $weekly_total['pendapatan']);
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($jumlah_biaya_col_index).$rowNumber, $weekly_total['biaya']);
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($laba_col_index).$rowNumber, $weekly_total['laba']);
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($paid_col_index).$rowNumber, $weekly_total['paid']);
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($balance_col_index).$rowNumber, $weekly_total['balance']);
        $sheet->getStyle('A'.$rowNumber.':'.$last_col_letter.$rowNumber)->applyFromArray($weeklyTotalStyle);
        $rowNumber++;
        $weekly_total = array_fill_keys(array_keys($weekly_total), 0);
        $week_counter++;
    }
    $current_week = $week_of_year;

    $subtotal = array_fill_keys(array_keys($produk_column_map), 0);
    $subtotal += ['pendapatan' => 0, 'biaya' => 0, 'laba' => 0, 'paid' => 0, 'balance' => 0];

    foreach ($sales_records as $row) {
        if($no % 2 != 0){
            $sheet->getStyle('A'.$rowNumber.':'.$last_col_letter.$rowNumber)->applyFromArray($oddRowStyle);
        }
        $sheet->setCellValue('A' . $rowNumber, $no++);
        $sheet->setCellValue('B' . $rowNumber, date('d/m/Y', strtotime($row['tanggal_penjualan'])));
        $sheet->setCellValue('C' . $rowNumber, $row['nama_pembeli']);

        if (isset($produk_column_map[$row['id_produk']])) {
            $qty_col = $produk_column_map[$row['id_produk']];
            $sheet->setCellValue($qty_col . $rowNumber, $row['jumlah_terjual']);
            $subtotal[$row['id_produk']] += $row['jumlah_terjual'];
            $weekly_total[$row['id_produk']] += $row['jumlah_terjual'];
            $grand_total[$row['id_produk']] += $row['jumlah_terjual'];
        }
        
        $paid = ($row['status_pembayaran'] == 'Paid') ? $row['total_harga'] : 0;
        $balance = ($row['status_pembayaran'] == 'Balance') ? $row['total_harga'] : 0;
        
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($harga_col_index) . $rowNumber, $row['harga_satuan']);
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($jumlah_pendapatan_col_index) . $rowNumber, $row['total_harga']);
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($biaya_col_index) . $rowNumber, $row['biaya_satuan']);
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($jumlah_biaya_col_index) . $rowNumber, $row['total_biaya']);
        $laba_cell = Coordinate::stringFromColumnIndex($laba_col_index) . $rowNumber;
        $sheet->setCellValue($laba_cell, $row['laba']);
        $sheet->getStyle($laba_cell)->getFont()->setBold(true);
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($metode_col_index) . $rowNumber, $row['metode_pembayaran']);
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($invoice_col_index) . $rowNumber, $row['nomor_invoice'] ?? '');
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($paid_col_index) . $rowNumber, $paid);
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($balance_col_index) . $rowNumber, $balance);
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($keterangan_col_index) . $rowNumber, $row['keterangan']);

        $subtotal['pendapatan'] += $row['total_harga']; $subtotal['biaya'] += $row['total_biaya']; $subtotal['laba'] += $row['laba']; $subtotal['paid'] += $paid; $subtotal['balance'] += $balance;
        $weekly_total['pendapatan'] += $row['total_harga']; $weekly_total['biaya'] += $row['total_biaya']; $weekly_total['laba'] += $row['laba']; $weekly_total['paid'] += $paid; $weekly_total['balance'] += $balance;
        $grand_total['pendapatan'] += $row['total_harga']; $grand_total['biaya'] += $row['total_biaya']; $grand_total['laba'] += $row['laba']; $grand_total['paid'] += $paid; $grand_total['balance'] += $balance;

        $rowNumber++;
    }

    $sheet->mergeCells('A'.$rowNumber.':C'.$rowNumber);
    foreach ($produk_column_map as $id => $col_letter) { $sheet->setCellValue($col_letter.$rowNumber, $subtotal[$id] > 0 ? $subtotal[$id] : ''); }
    $sheet->setCellValue(Coordinate::stringFromColumnIndex($jumlah_pendapatan_col_index).$rowNumber, $subtotal['pendapatan']);
    $sheet->setCellValue(Coordinate::stringFromColumnIndex($jumlah_biaya_col_index).$rowNumber, $subtotal['biaya']);
    $sheet->setCellValue(Coordinate::stringFromColumnIndex($laba_col_index).$rowNumber, $subtotal['laba']);
    $sheet->setCellValue(Coordinate::stringFromColumnIndex($paid_col_index).$rowNumber, $subtotal['paid']);
    $sheet->setCellValue(Coordinate::stringFromColumnIndex($balance_col_index).$rowNumber, $subtotal['balance']);
    $sheet->getStyle('A'.$rowNumber.':'.$last_col_letter.$rowNumber)->applyFromArray($subtotalStyle);
    $rowNumber++;
}

if (!empty($data_by_date)) {
    $sheet->mergeCells('A'.$rowNumber.':C'.$rowNumber)->setCellValue('A'.$rowNumber, 'TOTAL MINGGU ' . $week_counter);
    foreach ($produk_column_map as $id => $col_letter) { $sheet->setCellValue($col_letter.$rowNumber, $weekly_total[$id] > 0 ? $weekly_total[$id] : ''); }
    $sheet->setCellValue(Coordinate::stringFromColumnIndex($jumlah_pendapatan_col_index).$rowNumber, $weekly_total['pendapatan']);
    $sheet->setCellValue(Coordinate::stringFromColumnIndex($jumlah_biaya_col_index).$rowNumber, $weekly_total['biaya']);
    $sheet->setCellValue(Coordinate::stringFromColumnIndex($laba_col_index).$rowNumber, $weekly_total['laba']);
    $sheet->setCellValue(Coordinate::stringFromColumnIndex($paid_col_index).$rowNumber, $weekly_total['paid']);
    $sheet->setCellValue(Coordinate::stringFromColumnIndex($balance_col_index).$rowNumber, $weekly_total['balance']);
    $sheet->getStyle('A'.$rowNumber.':'.$last_col_letter.$rowNumber)->applyFromArray($weeklyTotalStyle);
    $rowNumber++;
}

if (!empty($data_by_date)) {
    $sheet->mergeCells('A'.$rowNumber.':C'.$rowNumber)->setCellValue('A'.$rowNumber, 'GRAND TOTAL');
    $sheet->getStyle('A'.$rowNumber)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    foreach($produk_column_map as $id => $col_letter) { $sheet->setCellValue($col_letter.$rowNumber, $grand_total[$id] > 0 ? $grand_total[$id] : ''); }
    $sheet->setCellValue(Coordinate::stringFromColumnIndex($jumlah_pendapatan_col_index).$rowNumber, $grand_total['pendapatan']);
    $sheet->setCellValue(Coordinate::stringFromColumnIndex($jumlah_biaya_col_index).$rowNumber, $grand_total['biaya']);
    $sheet->setCellValue(Coordinate::stringFromColumnIndex($laba_col_index).$rowNumber, $grand_total['laba']);
    $sheet->setCellValue(Coordinate::stringFromColumnIndex($paid_col_index).$rowNumber, $grand_total['paid']);
    $sheet->setCellValue(Coordinate::stringFromColumnIndex($balance_col_index).$rowNumber, $grand_total['balance']);
    $totalStyle = ['font' => ['bold' => true], 'borders' => ['top' => ['borderStyle' => Border::BORDER_THICK]], 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9D9D9']]];
    $sheet->getStyle('A'.$rowNumber.':'.$last_col_letter.$rowNumber)->applyFromArray($totalStyle);
}

$currencyFormat = '#,##0';
$sheet->getStyle(Coordinate::stringFromColumnIndex($harga_col_index).'5:'.Coordinate::stringFromColumnIndex($balance_col_index).$rowNumber)->getNumberFormat()->setFormatCode($currencyFormat);

$fileName = "Laporan-Distribusi-AKUADIN-" . $filter_bulan . ".xlsx";
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $fileName . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit();