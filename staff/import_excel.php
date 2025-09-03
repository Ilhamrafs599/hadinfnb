<?php
// import_excel.php

session_start();
require_once '../../vendor/autoload.php';
require_once '../partials/koneksi.php';

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Shared\Date;

// Fungsi untuk mengubah angka bulan menjadi romawi
function getRomanMonth($month) {
    $romans = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
    return $romans[$month - 1];
}

// Fungsi untuk membersihkan dan mengkonversi string angka
function cleanNumber($value) {
    if (is_numeric($value)) {
        return (float) $value;
    }
    $value = str_replace(['Rp ', '.'], '', $value);
    $value = str_replace(',', '.', $value);
    return (float) $value;
}


if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['excel_file'])) {
    $file_mimes = array(
        'application/vnd.ms-excel',
        'application/octet-stream',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/csv',
        'application/csv',
        'text/plain'
    );

    if (in_array($_FILES['excel_file']['type'], $file_mimes)) {
        try {
            $inputFileName = $_FILES['excel_file']['tmp_name'];
            $fileExtension = strtolower(pathinfo($_FILES['excel_file']['name'], PATHINFO_EXTENSION));

            $reader = null;
            if ($fileExtension == 'csv') {
                $reader = new Csv();
                // PENTING: Jika CSV Anda menggunakan titik koma, ubah ini:
                // $reader->setDelimiter(';');
                $reader->setDelimiter(','); // Default: koma
                $reader->setEnclosure('"');
                $reader->setSheetIndex(0);
            } else {
                $reader = IOFactory::createReaderForFile($inputFileName);
            }

            $spreadsheet = $reader->load($inputFileName);
            $sheet = $spreadsheet->getActiveSheet();
            $highestRow = $sheet->getHighestRow();
            $highestColumn = $sheet->getHighestColumn();

            // Ambil daftar produk dari database (nama_produk -> id) untuk validasi dan mapping kolom
            $produk_map_nama_to_id = [];
            $produk_query = $koneksi->query("SELECT id, nama_produk FROM produk");
            while ($p = $produk_query->fetch_assoc()) {
                $produk_map_nama_to_id[strtolower($p['nama_produk'])] = $p['id'];
            }

            // --- Baca Header untuk Pemetaan Kolom Produk dan Kolom Data Tetap ---
            $header_row_main = 3; // Baris 3 untuk header utama seperti 'PENJUALAN', 'PEMBAYARAN'
            $header_row_sub = 4;  // Baris 4 untuk sub-header seperti nama produk, 'Cash/Kredit'

            $col_map_0_based = []; // Untuk menyimpan pemetaan dari nama header ke indeks kolom 0-based

            // Langkah 1: Baca header utama dari baris 3 untuk menemukan rentang kolom yang digabung
            $current_col_idx = 0; // 0-based index
            for ($col = 1; $col <= Coordinate::columnIndexFromString($highestColumn); $col++) {
                $cell_value_row3 = trim($sheet->getCell(Coordinate::stringFromColumnIndex($col) . $header_row_main)->getValue());
                $cell_value_row4 = trim($sheet->getCell(Coordinate::stringFromColumnIndex($col) . $header_row_sub)->getValue());

                // Jika sel di baris 3 memiliki nilai dan bukan bagian dari merge sebelumnya, anggap itu header baru
                if (!empty($cell_value_row3) && !array_key_exists(Coordinate::stringFromColumnIndex($col), $sheet->getMergeCells())) {
                     // Jika ini header 'PENJUALAN', temukan semua produk di bawahnya
                    if (strtoupper($cell_value_row3) === 'PENJUALAN') {
                        $start_produk_col_index_header_check = $col;
                        // Loop untuk menemukan semua nama produk di baris 4 di bawah 'PENJUALAN'
                        for ($p_col = $start_produk_col_index_header_check; $p_col <= Coordinate::columnIndexFromString($highestColumn); $p_col++) {
                            $product_name = trim($sheet->getCell(Coordinate::stringFromColumnIndex($p_col) . $header_row_sub)->getValue());
                            if (!empty($product_name) && isset($produk_map_nama_to_id[strtolower($product_name)])) {
                                $product_column_indices[$p_col] = $produk_map_nama_to_id[strtolower($product_name)];
                                $col_map_0_based[strtoupper($product_name)] = $p_col - 1; // Simpan juga ke map 0-based
                            } else {
                                // Berhenti jika bukan lagi produk atau produk tidak ditemukan
                                // Asumsi kolom produk berurutan
                                $next_header_row3 = trim($sheet->getCell(Coordinate::stringFromColumnIndex($p_col) . $header_row_main)->getValue());
                                if (!empty($next_header_row3) && strtoupper($next_header_row3) !== 'PENJUALAN') {
                                    break; // Ketemu header baru di baris 3
                                }
                                $next_header_row4 = trim($sheet->getCell(Coordinate::stringFromColumnIndex($p_col) . $header_row_sub)->getValue());
                                if (empty($next_header_row4) || !isset($produk_map_nama_to_id[strtolower($next_header_row4)])) {
                                    break; // Tidak ada nama produk yang valid lagi
                                }
                            }
                        }
                        $current_col_idx = $p_col -1; // Sesuaikan indeks saat ini
                    } elseif (strtoupper($cell_value_row3) === 'PEMBAYARAN') {
                        $col_map_0_based['CASH/KREDIT'] = $col - 1;
                        $col_map_0_based['NOMOR INVOICE'] = ($col + 1) - 1; // Kolom berikutnya
                        $current_col_idx = $col + 1;
                    } elseif (strtoupper($cell_value_row3) === 'STATUS PEMBAYARAN KREDIT') {
                        $col_map_0_based['PAID'] = $col - 1;
                        $col_map_0_based['BALANCE'] = ($col + 1) - 1; // Kolom berikutnya
                        $current_col_idx = $col + 1;
                    } else { // Header tidak digabung
                        $col_map_0_based[strtoupper($cell_value_row3)] = $col - 1;
                        // Jika ada sub-header di baris 4, gunakan itu sebagai key
                        if(!empty($cell_value_row4)){
                            $col_map_0_based[strtoupper($cell_value_row4)] = $col - 1;
                        }
                        $current_col_idx = $col;
                    }
                } else { // Sel di baris 3 kosong, kemungkinan bagian dari merge atau memang kosong
                    // Coba baca dari baris 4 jika baris 3 kosong
                    if (!empty($cell_value_row4)) {
                         $col_map_0_based[strtoupper($cell_value_row4)] = $col - 1;
                         $current_col_idx = $col;
                    } else {
                        // Jika tidak ada nilai di baris 3 atau 4, abaikan kolom ini untuk saat ini
                        $current_col_idx = $col;
                    }
                }
            }


            if (empty($product_column_indices)) {
                throw new Exception("Tidak ada kolom produk yang terdeteksi di template Excel. Pastikan nama produk di baris header ke-4 sesuai dengan database dan dimulai setelah kolom 'UNIT KERJA / PK (INVOICE)'.");
            }

            // Definisikan indeks kolom tetap untuk akses yang lebih mudah
            // Menggunakan col_map_0_based
            $col_tanggal_penjualan_idx_excel_0based = $col_map_0_based['TANGGAL'] ?? null;
            $col_nama_pembeli_idx_excel_0based = $col_map_0_based['UNIT KERJA / PK (INVOICE)'] ?? null;

            $col_jumlah_pendapatan_data_idx = $col_map_0_based['JUMLAH PENDAPATAN'] ?? null;
            $col_laba_data_idx = $col_map_0_based['LABA'] ?? null;
            $col_metode_pembayaran_data_idx = $col_map_0_based['CASH/KREDIT'] ?? null;
            $col_keterangan_data_idx = $col_map_0_based['KETERANGAN'] ?? null;


            // Validasi apakah semua kolom penting ditemukan
            $missing_cols = [];
            if (is_null($col_tanggal_penjualan_idx_excel_0based)) $missing_cols[] = 'TANGGAL';
            if (is_null($col_nama_pembeli_idx_excel_0based)) $missing_cols[] = 'UNIT KERJA / PK (INVOICE)';
            if (is_null($col_jumlah_pendapatan_data_idx)) $missing_cols[] = 'JUMLAH PENDAPATAN';
            if (is_null($col_laba_data_idx)) $missing_cols[] = 'LABA';
            if (is_null($col_metode_pembayaran_data_idx)) $missing_cols[] = 'Cash/Kredit (Metode Pembayaran)';
            if (is_null($col_keterangan_data_idx)) $missing_cols[] = 'KETERANGAN';

            if (!empty($missing_cols)) {
                 throw new Exception("Beberapa kolom penting tidak ditemukan di baris header: " . implode(', ', $missing_cols) . ". Pastikan template Excel sesuai.");
            }

            $num_imported = 0;
            $num_skipped = 0;
            $errors = [];

            $koneksi->begin_transaction();

            $stmt = $koneksi->prepare("INSERT INTO penjualan
                (tanggal_penjualan, nama_pembeli, id_produk, jumlah_terjual, harga_satuan, total_harga, biaya_satuan, total_biaya, laba, metode_pembayaran, status_pembayaran, keterangan, nomor_invoice)
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

            for ($row = 5; $row <= $highestRow; $row++) {
                // Ambil seluruh baris sebagai array 0-indexed
                $rowData = $sheet->rangeToArray('A' . $row . ':' . $highestColumn . $row, NULL, TRUE, FALSE)[0];

                // Gunakan getCell() untuk kontrol lebih baik terhadap nilai sel yang diformat
                $cellTanggal = $sheet->getCell(Coordinate::stringFromColumnIndex($col_tanggal_penjualan_idx_excel_0based + 1) . $row);
                $tanggal_penjualan_excel_formatted = trim($cellTanggal->getFormattedValue() ?? '');
                $tanggal_penjualan_excel_raw = $cellTanggal->getValue();

                $nama_pembeli = trim($sheet->getCell(Coordinate::stringFromColumnIndex($col_nama_pembeli_idx_excel_0based + 1) . $row)->getValue() ?? '');

                // Ambil nilai kolom data lainnya menggunakan indeks 0-based
                $total_pendapatan_row_excel = $rowData[$col_jumlah_pendapatan_data_idx] ?? 0;
                $total_laba_row_excel       = $rowData[$col_laba_data_idx] ?? 0;
                $metode_pembayaran          = trim($rowData[$col_metode_pembayaran_data_idx] ?? 'Cash');
                $keterangan                 = trim($rowData[$col_keterangan_data_idx] ?? '');

                $first_col_val = trim($sheet->getCell('A' . $row)->getValue() ?? '');
                $is_total_row = (strpos(strtoupper($first_col_val), 'TOTAL') !== false || strpos(strtoupper($first_col_val), 'MINGGU') !== false);

                if ($is_total_row || (empty($nama_pembeli) && empty($tanggal_penjualan_excel_formatted) && empty($tanggal_penjualan_excel_raw))) {
                    $num_skipped++;
                    continue;
                }

                $total_pendapatan_row = cleanNumber($total_pendapatan_row_excel);
                $total_laba_row = cleanNumber($total_laba_row_excel);
                $total_biaya_row = $total_pendapatan_row - $total_laba_row;

                $valid_row_general = true;
                $error_msg_row = [];

                $tanggal_penjualan = null;
                if (empty($tanggal_penjualan_excel_formatted)) {
                    $error_msg_row[] = "Tanggal kosong";
                    $valid_row_general = false;
                } else {
                    // PRIORITAS 1: Coba sebagai tanggal numerik Excel (nilai mentah)
                    if (is_numeric($tanggal_penjualan_excel_raw) && $tanggal_penjualan_excel_raw > 0 && Date::excelToDateTimeObject($tanggal_penjualan_excel_raw) !== false) {
                        try {
                            $tanggal_penjualan_datetime = Date::excelToDateTimeObject($tanggal_penjualan_excel_raw);
                            $tanggal_penjualan = $tanggal_penjualan_datetime->format('Y-m-d');
                        } catch (Exception $e) {
                            // Fallback to string parsing
                        }
                    }

                    // PRIORITAS 2: Jika belum berhasil, coba sebagai string (formatted value)
                    if (is_null($tanggal_penjualan)) {
                        $parsed_date = strtotime($tanggal_penjualan_excel_formatted);
                        if ($parsed_date !== false) {
                            $tanggal_penjualan = date('Y-m-d', $parsed_date);
                        } else {
                            $tanggal_dot_format = str_replace('/', '-', $tanggal_penjualan_excel_formatted);
                            $parsed_date = strtotime($tanggal_dot_format);
                            if ($parsed_date !== false) {
                                $tanggal_penjualan = date('Y-m-d', $parsed_date);
                            } else {
                                $error_msg_row[] = "Format tanggal tidak valid ('" . htmlspecialchars($tanggal_penjualan_excel_formatted) . "')";
                                $valid_row_general = false;
                            }
                        }
                    }
                }

                if (empty($nama_pembeli)) { $error_msg_row[] = "Nama Pembeli kosong"; $valid_row_general = false; }
                if ($total_pendapatan_row < 0) { $error_msg_row[] = "Jumlah Pendapatan tidak valid (tidak boleh negatif)"; $valid_row_general = false; }
                if (!in_array($metode_pembayaran, ['Cash', 'Kredit'])) {
                    $error_msg_row[] = "Metode Pembayaran tidak valid ('" . htmlspecialchars($metode_pembayaran) . "', harus 'Cash' atau 'Kredit')";
                    $valid_row_general = false;
                }

                if (!$valid_row_general) {
                    $errors[] = "Baris " . $row . ": Data umum tidak valid (" . implode(', ', $error_msg_row) . ")";
                    $num_skipped++;
                    continue;
                }

                $products_in_this_row = [];
                $total_qty_in_row = 0;

                foreach ($product_column_indices as $col_idx_excel_1based => $product_id) {
                    $quantity_terjual_cell_value = $sheet->getCell(Coordinate::stringFromColumnIndex($col_idx_excel_1based) . $row)->getValue();
                    $quantity_terjual = (int) ($quantity_terjual_cell_value ?? 0);

                    if ($quantity_terjual > 0) {
                        $products_in_this_row[] = [
                            'id_produk' => $product_id,
                            'jumlah_terjual' => $quantity_terjual
                        ];
                        $total_qty_in_row += $quantity_terjual;
                    }
                }

                if (empty($products_in_this_row)) {
                    $errors[] = "Baris " . $row . ": Tidak ada produk dengan jumlah terjual > 0 yang ditemukan.";
                    $num_skipped++;
                    continue;
                }

                $avg_harga_satuan = ($total_qty_in_row > 0) ? ($total_pendapatan_row / $total_qty_in_row) : 0;
                $avg_biaya_satuan = ($total_qty_in_row > 0) ? ($total_biaya_row / $total_qty_in_row) : 0;

                foreach ($products_in_this_row as $product_data) {
                    $id_produk = $product_data['id_produk'];
                    $jumlah_terjual = $product_data['jumlah_terjual'];

                    $harga_satuan = $avg_harga_satuan;
                    $biaya_satuan = $avg_biaya_satuan;

                    $total_harga = $jumlah_terjual * $harga_satuan;
                    $total_biaya = $jumlah_terjual * $biaya_satuan;
                    $laba = $total_harga - $total_biaya;
                    $status_pembayaran = ($metode_pembayaran === 'Cash') ? 'Paid' : 'Balance';

                    $tgl_obj = date_create($tanggal_penjualan);
                    $bulan_transaksi = date_format($tgl_obj, 'm');
                    $tahun_transaksi = date_format($tgl_obj, 'Y');

                    $query_count = "SELECT COUNT(*) as count_bulanan FROM penjualan WHERE MONTH(tanggal_penjualan) = ? AND YEAR(tanggal_penjualan) = ?";
                    $stmt_count = $koneksi->prepare($query_count);
                    $stmt_count->bind_param("ii", $bulan_transaksi, $tahun_transaksi);
                    $stmt_count->execute();
                    $result_count = $stmt_count->get_result()->fetch_assoc();
                    $nomor_urut = $result_count['count_bulanan'] + 1;
                    $stmt_count->close();

                    $tgl_d = date_format($tgl_obj, 'd');
                    $bln_romawi = getRomanMonth($bulan_transaksi);
                    $nomor_invoice = "{$nomor_urut}/AKD/{$tgl_d}/{$bln_romawi}/{$tahun_transaksi}";

                    $stmt->bind_param(
                        "ssiidddddssss",
                        $tanggal_penjualan,
                        $nama_pembeli,
                        $id_produk,
                        $jumlah_terjual,
                        $harga_satuan,
                        $total_harga,
                        $biaya_satuan,
                        $total_biaya,
                        $laba,
                        $metode_pembayaran,
                        $status_pembayaran,
                        $keterangan,
                        $nomor_invoice
                    );

                    if ($stmt->execute()) {
                        $num_imported++;
                    } else {
                        $errors[] = "Baris " . $row . " (Produk ID " . $id_produk . "): Gagal menyimpan ke DB (" . $stmt->error . ")";
                        $num_skipped++;
                    }
                }
            }

            $koneksi->commit();

            $_SESSION['pesan'] = ['jenis' => 'success', 'isi' => "Impor selesai! $num_imported data berhasil diimpor."];
            if (!empty($errors)) {
                $_SESSION['pesan']['jenis'] = 'warning';
                $_SESSION['pesan']['isi'] .= "<br>Ada " . count($errors) . " baris data yang gagal diimpor atau memiliki masalah:<br>" . implode("<br>", $errors);
            }

        } catch (Exception $e) {
            $koneksi->rollback();
            $_SESSION['pesan'] = ['jenis' => 'danger', 'isi' => 'Gagal mengimpor file: ' . $e->getMessage()];
        }
    } else {
        $_SESSION['pesan'] = ['jenis' => 'danger', 'isi' => 'Format file tidak didukung. Harap unggah file .xlsx, .xls, atau .csv.'];
    }
} else {
    $_SESSION['pesan'] = ['jenis' => 'danger', 'isi' => 'Tidak ada file yang diunggah atau metode tidak valid.'];
}

$koneksi->close();
header("Location: index.php");
exit();