<?php
// Memuat autoloader Composer dan koneksi database
require_once '../../vendor/autoload.php';
require_once '../partials/koneksi.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

// Set zona waktu
date_default_timezone_set('Asia/Makassar');

// -----------------------------------------------------------------------------
// 1. LOGIKA PENGAMBILAN DATA (Sama seperti di laporan utama, tapi diubah untuk bulan)
// -----------------------------------------------------------------------------

// Ambil tahun yang dipilih atau default ke tahun saat ini
$selected_option = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$is_specific_year = is_numeric($selected_option);

// Ambil daftar produk
$products_query = $koneksi->query("SELECT id, nama_produk FROM produk ORDER BY id ASC");
$products = [];
while ($row = $products_query->fetch_assoc()) {
    $products[$row['id']] = $row['nama_produk'];
}

// Buat array untuk memetakan nomor bulan ke nama bulan dalam Bahasa Indonesia
$bulan_indonesia = [
    1 => "Januari", 2 => "Februari", 3 => "Maret", 4 => "April", 5 => "Mei", 6 => "Juni",
    7 => "Juli", 8 => "Agustus", 9 => "September", 10 => "Oktober", 11 => "November", 12 => "Desember"
];

// Query dasar untuk pivot data penjualan (hanya mengambil nomor bulan)
$sql_pivot_base = "
    SELECT
        YEAR(p.tanggal_penjualan) AS tahun,
        MONTH(p.tanggal_penjualan) AS nomor_bulan,
";

// Buat SUM(CASE) dinamis untuk setiap metrik (qty, revenue, cost, profit)
$case_statements = [];
foreach ($products as $id => $nama_produk) {
    $case_statements[] = "SUM(CASE WHEN p.id_produk = $id THEN p.jumlah_terjual ELSE 0 END) AS 'qty_produk_$id'";
    $case_statements[] = "SUM(CASE WHEN p.id_produk = $id THEN p.total_harga ELSE 0 END) AS 'revenue_produk_$id'";
    $case_statements[] = "SUM(CASE WHEN p.id_produk = $id THEN p.total_biaya ELSE 0 END) AS 'cost_produk_$id'";
    $case_statements[] = "SUM(CASE WHEN p.id_produk = $id THEN p.laba ELSE 0 END) AS 'profit_produk_$id'";
}

$sql_pivot_base .= implode(",\n", $case_statements);
$sql_pivot_base .= " FROM penjualan p ";

if ($is_specific_year) {
    $sql_pivot_base .= " WHERE YEAR(p.tanggal_penjualan) = ? ";
}

$sql_pivot_base .= " GROUP BY tahun, nomor_bulan ORDER BY tahun, nomor_bulan ASC;";

// Siapkan dan eksekusi statement
$stmt = $koneksi->prepare($sql_pivot_base);
if ($is_specific_year) {
    $stmt->bind_param("i", $selected_option);
}
$stmt->execute();
$result = $stmt->get_result();

// Proses data ke dalam array terstruktur
$sales_data = [];
while ($row = $result->fetch_assoc()) {
    if ($is_specific_year) {
        $sales_data[$row['nomor_bulan']] = $row;
    } else {
        $sales_data[$row['tahun']][$row['nomor_bulan']] = $row;
    }
}

// -----------------------------------------------------------------------------
// 2. LOGIKA PEMBUATAN EXCEL DENGAN PHPSPREADSHEET
// -----------------------------------------------------------------------------

$spreadsheet = new Spreadsheet();

// --- Sheet 1: Ringkasan Jumlah Pesanan (Unit) ---
$unit_sheet = $spreadsheet->getActiveSheet();
$unit_sheet->setTitle('Ringkasan Unit');

// Header
$title = 'Ringkasan Jumlah Pesanan (Unit) - ' . ($is_specific_year ? "Tahun $selected_option" : "Semua Tahun");
$unit_sheet->setCellValue('A1', $title);
$unit_sheet->mergeCells('A1:C1');
$unit_sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

$header_columns = ['Bulan'];
foreach($products as $name) { $header_columns[] = $name; }
$header_columns[] = 'TOTAL UNIT';
$unit_sheet->fromArray($header_columns, NULL, 'A3');
$header_range = 'A3:' . $unit_sheet->getHighestColumn() . '3';
$unit_sheet->getStyle($header_range)->getFont()->setBold(true);
$unit_sheet->getStyle($header_range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF4F81BD');
$unit_sheet->getStyle($header_range)->getFont()->getColor()->setARGB('FFFFFFFF');

// Data
$row_number = 4;
if ($is_specific_year) {
    // Logic for a specific year
    $yearly_totals = array_fill_keys(array_keys($products), 0);
    $yearly_grand_total = 0;
    foreach ($bulan_indonesia as $bulan_ke => $nama_bulan) {
        $data = $sales_data[$bulan_ke] ?? null;
        $monthly_total = 0;
        $row_data = [$nama_bulan];
        foreach ($products as $id => $name) {
            $value = $data ? (int)$data["qty_produk_$id"] : 0;
            $row_data[] = $value;
            $monthly_total += $value;
            $yearly_totals[$id] += $value;
        }
        $row_data[] = $monthly_total;
        $yearly_grand_total += $monthly_total;
        $unit_sheet->fromArray($row_data, NULL, 'A' . $row_number++);
    }
    // Yearly Total
    $total_row_data = ['TOTAL ' . $selected_option];
    foreach($yearly_totals as $total) { $total_row_data[] = $total; }
    $total_row_data[] = $yearly_grand_total;
    $unit_sheet->fromArray($total_row_data, NULL, 'A' . $row_number);
    $unit_sheet->getStyle('A'.$row_number.':' . $unit_sheet->getHighestColumn() . $row_number)->getFont()->setBold(true);
} else {
    // Logic for all years
    $grand_total_all_years = 0;
    $grand_product_totals = array_fill_keys(array_keys($products), 0);

    foreach($sales_data as $year => $months) {
        $year_header_row = $row_number;
        $unit_sheet->setCellValue('A' . $row_number, "TAHUN $year");
        $unit_sheet->mergeCells("A$row_number:" . $unit_sheet->getHighestColumn() . $row_number);
        $unit_sheet->getStyle('A' . $row_number)->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $unit_sheet->getStyle('A' . $row_number)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF00529B');
        $row_number++;

        $yearly_totals = array_fill_keys(array_keys($products), 0);
        $yearly_grand_total = 0;

        foreach ($bulan_indonesia as $bulan_ke => $nama_bulan) {
            $data = $months[$bulan_ke] ?? null;
            $monthly_total = 0;
            $row_data = [$nama_bulan];
            foreach ($products as $id => $name) {
                $value = $data ? (int)$data["qty_produk_$id"] : 0;
                $row_data[] = $value;
                $monthly_total += $value;
                $yearly_totals[$id] += $value;
            }
            $row_data[] = $monthly_total;
            $yearly_grand_total += $monthly_total;
            $unit_sheet->fromArray($row_data, NULL, 'A' . $row_number++);
        }

        // Yearly Total
        $total_row_data = ["TOTAL $year"];
        foreach($yearly_totals as $id => $total) {
            $total_row_data[] = $total;
            $grand_product_totals[$id] += $total;
        }
        $total_row_data[] = $yearly_grand_total;
        $grand_total_all_years += $yearly_grand_total;
        $unit_sheet->fromArray($total_row_data, NULL, 'A' . $row_number);
        $unit_sheet->getStyle('A'.$row_number.':' . $unit_sheet->getHighestColumn() . $row_number)->getFont()->setBold(true);
        $row_number++;
    }

    // Grand Total
    $grand_total_row_data = ['GRAND TOTAL KESELURUHAN'];
    foreach($grand_product_totals as $total) { $grand_total_row_data[] = $total; }
    $grand_total_row_data[] = $grand_total_all_years;
    $unit_sheet->fromArray($grand_total_row_data, NULL, 'A' . $row_number);
    $unit_sheet->getStyle('A'.$row_number.':' . $unit_sheet->getHighestColumn() . $row_number)->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
    $unit_sheet->getStyle('A'.$row_number.':' . $unit_sheet->getHighestColumn() . $row_number)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF343A40');
}

// Auto-size columns
foreach (range('A', $unit_sheet->getHighestColumn()) as $col) {
    $unit_sheet->getColumnDimension($col)->setAutoSize(true);
}


// --- Sheet 2: Ringkasan Keuangan ---
$finance_sheet = $spreadsheet->createSheet();
$finance_sheet->setTitle('Ringkasan Keuangan');

// Header
$title_finance = 'Ringkasan Keuangan - ' . ($is_specific_year ? "Tahun $selected_option" : "Semua Tahun");
$finance_sheet->setCellValue('A1', $title_finance);
$finance_sheet->mergeCells('A1:C1');
$finance_sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

$header_columns_finance = ['Bulan', 'Metrik'];
foreach($products as $name) { $header_columns_finance[] = $name; }
$header_columns_finance[] = 'TOTAL';
$finance_sheet->fromArray($header_columns_finance, NULL, 'A3');
$header_range_finance = 'A3:' . $finance_sheet->getHighestColumn() . '3';
$finance_sheet->getStyle($header_range_finance)->getFont()->setBold(true);
$finance_sheet->getStyle($header_range_finance)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF4F81BD');
$finance_sheet->getStyle($header_range_finance)->getFont()->getColor()->setARGB('FFFFFFFF');

// Data
$row_number_finance = 4;
$metrics = ['revenue' => 'Pendapatan (Omset)', 'cost' => 'Biaya', 'profit' => 'Laba'];
if ($is_specific_year) {
    // Logic for a specific year
    $yearly_totals_finance = [];
    foreach($metrics as $key => $name) { 
        $yearly_totals_finance[$key] = array_fill_keys(array_keys($products), 0);
        $yearly_totals_finance[$key]['total'] = 0;
    }
    
    foreach ($bulan_indonesia as $bulan_ke => $nama_bulan) {
        $start_row = $row_number_finance;
        $data = $sales_data[$bulan_ke] ?? null;
        foreach($metrics as $metric_key => $metric_name) {
            $row_data = [$nama_bulan, $metric_name];
            $monthly_metric_total = 0;
            foreach ($products as $id => $name) {
                $value = $data ? (float)$data["{$metric_key}_produk_$id"] : 0;
                $row_data[] = $value;
                $monthly_metric_total += $value;
                $yearly_totals_finance[$metric_key][$id] += $value;
            }
            $row_data[] = $monthly_metric_total;
            $yearly_totals_finance[$metric_key]['total'] += $monthly_metric_total;
            $finance_sheet->fromArray($row_data, NULL, 'A' . $row_number_finance++);
        }
        $finance_sheet->mergeCells('A'.$start_row.':A'.($row_number_finance - 1));
        $finance_sheet->getStyle('A'.$start_row)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
    }
    
    // Yearly Total Header
    $finance_sheet->setCellValue('A' . $row_number_finance, 'TOTAL ' . $selected_option);
    $finance_sheet->mergeCells('A'.$row_number_finance.':B'.$row_number_finance);
    $finance_sheet->getStyle('A'.$row_number_finance)->getFont()->setBold(true);
    $row_number_finance++;

    foreach($metrics as $metric_key => $metric_name) {
        $total_row_data = ['', $metric_name];
        foreach($products as $id => $name) {
            $total_row_data[] = $yearly_totals_finance[$metric_key][$id];
        }
        $total_row_data[] = $yearly_totals_finance[$metric_key]['total'];
        $finance_sheet->fromArray($total_row_data, NULL, 'A' . $row_number_finance);
        $finance_sheet->getStyle('A'.$row_number_finance.':' . $finance_sheet->getHighestColumn() . $row_number_finance)->getFont()->setBold(true);
        $row_number_finance++;
    }

} else {
    // Logic for all years
    $grand_totals_finance = [];
    foreach($metrics as $key => $name) { 
        $grand_totals_finance[$key] = array_fill_keys(array_keys($products), 0);
        $grand_totals_finance[$key]['total'] = 0;
    }

    foreach($sales_data as $year => $months) {
        $finance_sheet->setCellValue('A' . $row_number_finance, "TAHUN $year");
        $finance_sheet->mergeCells("A$row_number_finance:" . $finance_sheet->getHighestColumn() . $row_number_finance);
        $finance_sheet->getStyle('A' . $row_number_finance)->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $finance_sheet->getStyle('A' . $row_number_finance)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF00529B');
        $row_number_finance++;
        
        $yearly_totals_finance = [];
        foreach($metrics as $key => $name) { 
            $yearly_totals_finance[$key] = array_fill_keys(array_keys($products), 0);
            $yearly_totals_finance[$key]['total'] = 0;
        }

        foreach ($bulan_indonesia as $bulan_ke => $nama_bulan) {
            $start_row = $row_number_finance;
            $data = $months[$bulan_ke] ?? null;
            foreach($metrics as $metric_key => $metric_name) {
                $row_data = [$nama_bulan, $metric_name];
                $monthly_metric_total = 0;
                foreach ($products as $id => $name) {
                    $value = $data ? (float)$data["{$metric_key}_produk_$id"] : 0;
                    $row_data[] = $value;
                    $monthly_metric_total += $value;
                    $yearly_totals_finance[$metric_key][$id] += $value;
                }
                $row_data[] = $monthly_metric_total;
                $yearly_totals_finance[$metric_key]['total'] += $monthly_metric_total;
                $finance_sheet->fromArray($row_data, NULL, 'A' . $row_number_finance++);
            }
            $finance_sheet->mergeCells('A'.$start_row.':A'.($row_number_finance - 1));
            $finance_sheet->getStyle('A'.$start_row)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        }

        // Yearly Total Header
        $finance_sheet->setCellValue('A' . $row_number_finance, "TOTAL $year");
        $finance_sheet->mergeCells('A'.$row_number_finance.':B'.$row_number_finance);
        $finance_sheet->getStyle('A'.$row_number_finance)->getFont()->setBold(true);
        $row_number_finance++;

        foreach($metrics as $metric_key => $metric_name) {
            $total_row_data = ['', $metric_name];
            foreach($products as $id => $name) {
                $value = $yearly_totals_finance[$metric_key][$id];
                $total_row_data[] = $value;
                $grand_totals_finance[$metric_key][$id] += $value;
            }
            $total_value = $yearly_totals_finance[$metric_key]['total'];
            $total_row_data[] = $total_value;
            $grand_totals_finance[$metric_key]['total'] += $total_value;
            $finance_sheet->fromArray($total_row_data, NULL, 'A' . $row_number_finance);
            $finance_sheet->getStyle('A'.$row_number_finance.':' . $finance_sheet->getHighestColumn() . $row_number_finance)->getFont()->setBold(true);
            $row_number_finance++;
        }
    }

    // Grand Total Header
    $finance_sheet->setCellValue('A' . $row_number_finance, "GRAND TOTAL KESELURUHAN");
    $finance_sheet->mergeCells('A'.$row_number_finance.':B'.$row_number_finance);
    $finance_sheet->getStyle('A'.$row_number_finance)->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
    $finance_sheet->getStyle('A'.$row_number_finance.':' . $finance_sheet->getHighestColumn() . $row_number_finance)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF343A40');
    $row_number_finance++;
    
    foreach($metrics as $metric_key => $metric_name) {
        $grand_total_row_data = ['', $metric_name];
        foreach($products as $id => $name) {
            $value = $grand_totals_finance[$metric_key][$id];
            $grand_total_row_data[] = $value;
        }
        $grand_total_row_data[] = $grand_totals_finance[$metric_key]['total'];
        $finance_sheet->fromArray($grand_total_row_data, NULL, 'A' . $row_number_finance);
        $finance_sheet->getStyle('A'.$row_number_finance.':' . $finance_sheet->getHighestColumn() . $row_number_finance)->getFont()->setBold(true);
        $row_number_finance++;
    }
}

// Style and format
$currency_format = '"Rp "#,##0;[Red]"Rp "-#,##0';
$last_col = $finance_sheet->getHighestColumn();
$last_row = $finance_sheet->getHighestRow();
$finance_sheet->getStyle('C4:'.$last_col.$last_row)->getNumberFormat()->setFormatCode($currency_format);

// Auto-size columns
foreach (range('A', $last_col) as $col) {
    $finance_sheet->getColumnDimension($col)->setAutoSize(true);
}

// Set active sheet back to the first
$spreadsheet->setActiveSheetIndex(0);

// -----------------------------------------------------------------------------
// 3. OUTPUT EXCEL KE BROWSER
// -----------------------------------------------------------------------------
$filename = "laporan-rekap-" . strtolower($selected_option) . ".xlsx";
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit();
?>