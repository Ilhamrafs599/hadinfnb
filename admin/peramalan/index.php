<?php
session_start();

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
  header('Location: ../admin/auth/login.php');
  exit;
}

$nama_user_login = $_SESSION['nama_lengkap'];
$peran_user_login = $_SESSION['peran'];

require_once '../partials/koneksi.php';

$data_models = null;
$product_names = [];
$sql = "SELECT id, nama_produk FROM produk ORDER BY id ASC";
$result = $koneksi->query($sql);

if ($result->num_rows > 0) {
  while ($row = $result->fetch_assoc()) {
    $product_names[$row['id']] = $row['nama_produk'];
  }
}

$product_id_selected = isset($_GET['product_id']) ? (int)$_GET['product_id'] : (empty($product_names) ? 1 : array_key_first($product_names));
$forecast_length_selected = isset($_GET['forecast_length']) ? (int)$_GET['forecast_length'] : 3;

if (isset($_GET['product_id'])) {
  $product_id = (int)$_GET['product_id'];
  $forecast_length = (int)$_GET['forecast_length'];

// Jalur Python, tetap seperti semula
$python_path = 'C:\\Users\\MSI MODERN\\AppData\\Local\\Programs\\Python\\Python311\\python.exe';

// Gunakan escapeshellarg() untuk setiap argumen
// Ini memastikan jalur dengan spasi diapit tanda kutip dengan benar
$command = escapeshellarg($python_path) . " " . escapeshellarg("forecast.py") . " " . escapeshellarg($product_id) . " " . escapeshellarg($forecast_length);


  $json_output = shell_exec($command);
  $data_models = json_decode($json_output, true);

  if (!$data_models || isset($data_models['error'])) {
    $error_message = isset($data_models['error']) ? $data_models['error'] : "Tidak ada output dari script Python atau terjadi error internal.";
    die("Terjadi error: " . htmlspecialchars($error_message));
  }
  $best_model_name = $data_models['best_model_name'] ?? 'additive';
}

function format_num($num, $decimals = 2)
{
  return number_format($num, $decimals, ',', '.');
}
function format_pct($num)
{
  return number_format($num * 100, 2) . '%';
}
function format_param($num)
{
  return number_format($num, 4, ',', '.');
}

$current_product_name = $product_names[$product_id_selected] ?? 'Unknown Product';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <title>Analisis Peramalan | Akuadin</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" href="../../dist/assets/images/favicon.svg" type="image/x-icon">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap" id="main-font-link">
  <link rel="stylesheet" href="../../dist/assets/fonts/tabler-icons.min.css">
  <link rel="stylesheet" href="../../dist/assets/css/style.css" id="main-style-link">
  <link rel="stylesheet" href="../../dist/assets/css/style-preset.css">

  <script id="MathJax-script" async src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js"></script>

  <style>
    .formula-code {
      font-size: 1.1em !important;
      background-color: #e9ecef;
      padding: 0.2rem 0.4rem;
      border-radius: 0.25rem;
    }

    .rumus-gambar {
      max-width: 100%;
      height: auto;
      padding: 10px;
      background: #fff;
      border: 1px solid #ddd;
    }
  </style>
</head>

<body data-pc-preset="preset-1" data-pc-direction="ltr" data-pc-theme="light">
  <div class="loader-bg">
    <div class="loader-track">
      <div class="loader-fill"></div>
    </div>
  </div>
  <?php include '../partials/sidebar.php'; ?>
  <?php include '../partials/navbar.php'; ?>
  <div class="pc-container">
    <div class="pc-content">
      <div class="page-header">
        <div class="page-block">
          <div class="row align-items-center">
            <div class="col-md-12">
              <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="../dashboard/index.html">Akuadin</a></li>
                <li class="breadcrumb-item"><a href="javascript: void(0)">Analisis dan Peramalan</a></li>
              </ul>
            </div>
          </div>
        </div>
      </div>
      <div class="row">
        <div class="col-12">
          <div class="card">
            <div class="card-header">
              <h5 class="card-title">Filter Data</h5>
            </div>
            <div class="card-body">
              <form method="GET" action="" id="filterForm">
                <div class="row align-items-end">
                  <div class="col-md-5"><label class="form-label">Pilih Produk:</label><select name="product_id" class="form-select"><?php foreach ($product_names as $id => $name) : ?><option value="<?= $id ?>" <?= $product_id_selected == $id ? 'selected' : '' ?>><?= $name ?></option><?php endforeach; ?></select></div>
                  <div class="col-md-4"><label class="form-label">Periode Ramalan (Bulan):</label><input type="number" name="forecast_length" class="form-control" value="<?= $forecast_length_selected ?>" min="1" max="48" required></div>
                  <div class="col-md-3"><button type="submit" class="btn btn-primary w-100" id="analyzeButton">Terapkan Analisis</button></div>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>

      <?php if ($data_models) : ?>
        <div class="row">
          <div class="col-lg-12">
            <div class="card">
              <div class="card-header">
                <h5 class="card-title">Grafik Perbandingan Model untuk <?= htmlspecialchars($current_product_name) ?></h5>
              </div>
              <div class="card-body">
                <div id="comparisonChart"></div>
              </div>
            </div>
          </div>
        </div>

        <div class="row">
          <div class="col-lg-6">
            <div class="card h-100">
              <div class="card-header">
                <h5 class="card-title mb-0">Hasil Ramalan Aditif <?php if ($best_model_name == 'additive') echo '<span class="badge bg-success ms-2"><i class="ti ti-thumb-up me-1"></i> Terbaik</span>'; ?></h5>
              </div>
              <div class="card-body">
                <p class="text-muted">MAPE: <?= format_pct($data_models['additive']['errors']['mape']) ?></p>
                <table class="table table-sm table-striped table-bordered">
                  <thead class="table-light">
                    <tr>
                      <th>Periode</th>
                      <th>Hasil Ramalan</th>
                    </tr>
                  </thead>
                  <tbody><?php foreach ($data_models['additive']['forecast_labels'] as $i => $lbl) : ?>
                      <tr>
                        <td><?= $lbl ?></td>
                        <td class="text-success fw-bold"><?= format_num($data_models['additive']['forecast_data'][$i], 0) ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
          <?php if (!isset($data_models['multiplicative']['error'])) : ?>
            <div class="col-lg-6">
              <div class="card h-100">
                <div class="card-header">
                  <h5 class="card-title mb-0">Hasil Ramalan Multiplikatif <?php if ($best_model_name == 'multiplicative') echo '<span class="badge bg-success ms-2"><i class="ti ti-thumb-up me-1"></i> Terbaik</span>'; ?></h5>
                </div>
                <div class="card-body">
                  <p class="text-muted">MAPE: <?= format_pct($data_models['multiplicative']['errors']['mape']) ?></p>
                  <table class="table table-sm table-striped table-bordered">
                    <thead class="table-light">
                      <tr>
                        <th>Periode</th>
                        <th>Hasil Ramalan</th>
                      </tr>
                    </thead>
                    <tbody><?php foreach ($data_models['multiplicative']['forecast_labels'] as $i => $lbl) : ?>
                        <tr>
                          <td><?= $lbl ?></td>
                          <td class="text-success fw-bold"><?= format_num($data_models['multiplicative']['forecast_data'][$i], 0) ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          <?php endif; ?>
        </div>

        <div class="row mt-4">
          <div class="col-12 text-center">
            <button class="btn btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#calculationDetails" aria-expanded="false" aria-controls="calculationDetails">
              <i class="ti ti-calculator me-2"></i> Lihat Rincian Perhitungan Lengkap
            </button>
          </div>
        </div>

        <div class="collapse" id="calculationDetails">
          <hr class="my-5">
          <?php if (!empty($data_models['initialization_details'])) : $init = $data_models['initialization_details']; ?>
            <h4 class="mb-4 text-center">Tahap 1: Inisiasi Data (Perhitungan Manual)</h4>
            <div class="row">
              <div class="col-12">
                <div class="card">
                  <div class="card-header">
                    <h5 class="card-title">Inisiasi Data</h5>
                  </div>
                  <div class="card-body">
                    <p class="text-muted">Menggunakan data dari 12-24 bulan pertama untuk menghitung nilai awal (Level, Tren, Musiman) sesuai dengan rumus yang ditetapkan.</p>
                    <div class="row mt-4">
                      <div class="col-md-6">
                        <h6>1. Nilai Awal Level (Lₛ)</h6>
                        <div class="bg-light p-3 rounded mb-3">
                          <p><strong>Rumus:</strong> <code class="formula-code">Lₛ = 1/s (Y₁...Y₁₂)</code></p>
                          <p><strong>Proses:</strong> <code class="formula-code">(<?= implode(' + ', array_map(function ($n) {
                                                                                    return format_num($n, 0);
                                                                                  }, $init['first_12_data'])) ?>) / 12 = <?= format_num($init['sum_12_data'], 0) ?> / 12</code></p>
                          <hr>
                          <p class="fs-5 fw-bold">Hasil Level Awal: <code class="formula-code text-primary"><?= format_num($init['level']) ?></code></p>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <h6>2. Nilai Awal Tren (bₛ)</h6>
                        <div class="bg-light p-3 rounded mb-3">
                          <p><strong>Rumus:</strong> <code class="formula-code" style="font-size:1em">b<sub>s</sub> = (1/s) * [ (Y<sub>s+1</sub>-Y<sub>1</sub>)/s + ... ]</code></p>
                          <p><strong>Proses:</strong></p>
                          <?php
                          $y1 = $init['first_12_data'];
                          $y2 = $init['second_12_data'];
                          $term1 = "(" . format_num($y2[0], 0) . " - " . format_num($y1[0], 0) . ")/12";
                          $term2 = "(" . format_num($y2[1], 0) . " - " . format_num($y1[1], 0) . ")/12";
                          $term12 = "(" . format_num($y2[11], 0) . " - " . format_num($y1[11], 0) . ")/12";
                          ?>
                          <p><code class="formula-code" style="font-size: 0.9em; text-align: center; display: block;">
                              (1/12) * [ <?= $term1 ?> + <?= $term2 ?> + ... + <?= $term12 ?> ]
                            </code></p>
                          <hr>
                          <p class="fs-5 fw-bold">Hasil Tren Awal: <code class="formula-code text-info"><?= format_num($init['trend']) ?></code></p>
                        </div>
                      </div>
                    </div>
                    <div class="row">
                      <div class="col-md-6">
                        <h6 class="mt-3">3. Faktor Musiman Awal - Aditif</h6>
                        <div class="table-responsive">
                          <table class="table table-sm table-bordered table-striped text-center">
                            <thead class="table-light">
                              <tr>
                                <th>Periode</th>
                                <th>Data (Yp)</th>
                                <th>Rumus (Yp - Lₛ)</th>
                                <th>Faktor (Sp)</th>
                              </tr>
                            </thead>
                            <tbody><?php foreach ($init['first_12_labels'] as $index => $label): ?><tr>
                                  <td><?= $label ?></td>
                                  <td><?= format_num($init['first_12_data'][$index], 0) ?></td>
                                  <td><code class="formula-code"><?= format_num($init['first_12_data'][$index], 0) ?> - <?= format_num($init['level']) ?></code></td>
                                  <td class="fw-bold text-warning"><?= format_num($init['seasonal_factors_additive'][$index]) ?></td>
                                </tr><?php endforeach; ?></tbody>
                          </table>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <h6 class="mt-3">4. Faktor Musiman Awal - Multiplikatif</h6>
                        <div class="table-responsive">
                          <table class="table table-sm table-bordered table-striped text-center">
                            <thead class="table-light">
                              <tr>
                                <th>Periode</th>
                                <th>Data (Yp)</th>
                                <th>Rumus (Yp / Lₛ)</th>
                                <th>Faktor (Sp)</th>
                              </tr>
                            </thead>
                            <tbody><?php foreach ($init['first_12_labels'] as $index => $label): ?><tr>
                                  <td><?= $label ?></td>
                                  <td><?= format_num($init['first_12_data'][$index], 0) ?></td>
                                  <td><code class="formula-code"><?= format_num($init['first_12_data'][$index], 0) ?> / <?= format_num($init['level']) ?></code></td>
                                  <td class="fw-bold text-warning"><?= format_num($init['seasonal_factors_multiplicative'][$index], 4) ?></td>
                                </tr><?php endforeach; ?></tbody>
                          </table>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          <?php endif; ?>

          <hr class="my-5">
          <h4 class="mb-4 text-center">Tahap 2: Proses Pemulusan (Smoothing)</h4>
          <div class="row">
            <div class="col-lg-6">
              <div class="card">
                <div class="card-header">
                  <h5 class="card-title mb-0">Analisis Model Aditif</h5>
                </div>
                <div class="card-body">
                  <div class="d-flex justify-content-between mb-2"><span>MSE</span> <span class="fw-bold text-muted"><?= format_num($data_models['additive']['errors']['mse']) ?></span></div>
                  <div class="d-flex justify-content-between mb-3"><span>MAPE</span> <span class="fw-bold text-muted"><?= format_pct($data_models['additive']['errors']['mape']) ?></span></div>
                  <div class="d-flex justify-content-between small"><span>Alpha (α)</span> <span class="fw-bold text-muted"><?= format_param($data_models['additive']['params']['alpha']) ?></span></div>
                  <div class="d-flex justify-content-between small"><span>Beta (β)</span> <span class="fw-bold text-muted"><?= format_param($data_models['additive']['params']['beta']) ?></span></div>
                  <div class="d-flex justify-content-between small"><span>Gamma (γ)</span> <span class="fw-bold text-muted"><?= format_param($data_models['additive']['params']['gamma']) ?></span></div>
                </div>
              </div>
            </div>
            <div class="col-lg-6">
              <div class="card">
                <div class="card-header">
                  <h5 class="card-title mb-0">Analisis Model Multiplikatif</h5>
                </div>
                <div class="card-body"><?php if (isset($data_models['multiplicative']['error'])) : ?><div class="alert alert-warning" role="alert"><?= htmlspecialchars($data_models['multiplicative']['error']) ?></div><?php else : ?><div class="d-flex justify-content-between mb-2"><span>MSE</span> <span class="fw-bold text-muted"><?= format_num($data_models['multiplicative']['errors']['mse']) ?></span></div>
                    <div class="d-flex justify-content-between mb-3"><span>MAPE</span> <span class="fw-bold text-muted"><?= format_pct($data_models['multiplicative']['errors']['mape']) ?></span></div>
                    <div class="d-flex justify-content-between small"><span>Alpha (α)</span> <span class="fw-bold text-muted"><?= format_param($data_models['multiplicative']['params']['alpha']) ?></span></div>
                    <div class="d-flex justify-content-between small"><span>Beta (β)</span> <span class="fw-bold text-muted"><?= format_param($data_models['multiplicative']['params']['beta']) ?></span></div>
                    <div class="d-flex justify-content-between small"><span>Gamma (γ)</span> <span class="fw-bold text-muted"><?= format_param($data_models['multiplicative']['params']['gamma']) ?></span></div><?php endif; ?>
                </div>
              </div>
            </div>
          </div>
          <div class="row">
            <div class="col-12">
              <div class="card">
                <div class="card-header">
                  <h5 class="card-title">Rincian Perhitungan (Model Aditif)</h5>
                </div>
                <div class="card-body table-responsive">
                  <table class="table table-sm table-striped table-bordered">
                    <thead class="table-light">
                      <tr>
                        <th>Periode</th>
                        <th>Data (Yt)</th>
                        <th>Level (Lt)</th>
                        <th>Trend (Tt)</th>
                        <th>Musiman (St)</th>
                        <th>Ramalan (Ft)</th>
                        <th>Error</th>
                        <th>Aksi</th>
                      </tr>
                    </thead>
                    <tbody><?php foreach ($data_models['additive']['calculation_details'] as $index => $row) : ?><tr>
                          <td><?= $row['periode'] ?></td>
                          <td><?= format_num($row['data_yt'], 0) ?></td><?php if ($index < 12) : ?><td colspan="6" class="text-center text-muted"><em>Periode Inisiasi</em></td><?php else : ?>
                            <td><?= format_num($row['level_lt']) ?></td>
                            <td><?= format_num($row['trend_tt']) ?></td>
                            <td><?= format_num($row['musiman_st']) ?></td>
                            <td><?= format_num($row['ramalan_ft']) ?></td>
                            <td class="text-danger"><?= format_num($row['error']) ?></td>
                            <td><button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#calculationModal" data-model="additive" data-periode="<?= $row['periode'] ?>" data-yt="<?= $row['data_yt'] ?>" data-lt="<?= $row['level_lt'] ?>" data-tt="<?= $row['trend_tt'] ?>" data-st="<?= $row['musiman_st'] ?>" data-lt-prev="<?= $row['prev_level'] ?>" data-tt-prev="<?= $row['prev_trend'] ?>" data-st-prev="<?= $row['prev_seasonal'] ?>" data-alpha="<?= $data_models['additive']['params']['alpha'] ?>" data-beta="<?= $data_models['additive']['params']['beta'] ?>" data-gamma="<?= $data_models['additive']['params']['gamma'] ?>">Rincian</button></td>
                          <?php endif; ?>
                        </tr><?php endforeach; ?></tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
          <?php if (!isset($data_models['multiplicative']['error'])) : ?><div class="row">
              <div class="col-12">
                <div class="card">
                  <div class="card-header">
                    <h5 class="card-title">Rincian Perhitungan (Model Multiplikatif)</h5>
                  </div>
                  <div class="card-body table-responsive">
                    <table class="table table-sm table-striped table-bordered">
                      <thead class="table-light">
                        <tr>
                          <th>Periode</th>
                          <th>Data (Yt)</th>
                          <th>Level (Lt)</th>
                          <th>Trend (Tt)</th>
                          <th>Musiman (St)</th>
                          <th>Ramalan (Ft)</th>
                          <th>Error</th>
                          <th>Aksi</th>
                        </tr>
                      </thead>
                      <tbody><?php foreach ($data_models['multiplicative']['calculation_details'] as $index => $row) : ?><tr>
                            <td><?= $row['periode'] ?></td>
                            <td><?= format_num($row['data_yt'], 0) ?></td><?php if ($index < 12) : ?><td colspan="6" class="text-center text-muted"><em>Periode Inisiasi</em></td><?php else : ?>
                              <td><?= format_num($row['level_lt']) ?></td>
                              <td><?= format_num($row['trend_tt']) ?></td>
                              <td><?= format_num($row['musiman_st'], 4) ?></td>
                              <td><?= format_num($row['ramalan_ft']) ?></td>
                              <td class="text-danger"><?= format_num($row['error']) ?></td>
                              <td><button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#calculationModal" data-model="multiplicative" data-periode="<?= $row['periode'] ?>" data-yt="<?= $row['data_yt'] ?>" data-lt="<?= $row['level_lt'] ?>" data-tt="<?= $row['trend_tt'] ?>" data-st="<?= $row['musiman_st'] ?>" data-lt-prev="<?= $row['prev_level'] ?>" data-tt-prev="<?= $row['prev_trend'] ?>" data-st-prev="<?= $row['prev_seasonal'] ?>" data-alpha="<?= $data_models['multiplicative']['params']['alpha'] ?>" data-beta="<?= $data_models['multiplicative']['params']['beta'] ?>" data-gamma="<?= $data_models['multiplicative']['params']['gamma'] ?>">Rincian</button></td>
                            <?php endif; ?>
                          </tr><?php endforeach; ?></tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div><?php endif; ?>

          <hr class="my-5">
          <h4 class="mb-4 text-center">Tahap 3: Peramalan (Forecasting)</h4>
          <div class="row">
            <div class="col-lg-6">
              <div class="card h-100">
                <div class="card-header">
                  <h5 class="card-title">Proses Peramalan (Model Aditif)</h5>
                </div>
                <div class="card-body table-responsive">
                  <div class="text-center mb-3">
                    <p class="fw-bold mb-1">Rumus:</p><code class="formula-code">F<sub>t+h</sub> = Lₜ + (h * Tₜ) + Sₜ₊ₕ₋ₘ</code>
                  </div>
                  <table class="table table-sm table-striped table-bordered">
                    <thead class="table-light">
                      <tr>
                        <th>Periode</th>
                        <th>Proses Perhitungan</th>
                        <th>Hasil Ramalan</th>
                      </tr>
                    </thead>
                    <tbody><?php $d = $data_models['additive'];
                            $l = $d['final_components']['last_level'];
                            $t = $d['final_components']['last_trend'];
                            foreach ($d['forecast_labels'] as $i => $lbl) : $h = $i + 1;
                              $sf = $d['final_components']['seasonal_factors'][$i % 12]; ?>
                        <tr>
                          <td><?= $lbl ?> (h=<?= $h ?>)</td>
                          <td><code class="formula-code"><?= format_num($l) ?> + (<?= $h ?> * <?= format_num($t) ?>) + (<?= format_num($sf) ?>)</code></td>
                          <td class="text-success fw-bold"><?= format_num($d['forecast_data'][$i], 0) ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
            <?php if (!isset($data_models['multiplicative']['error'])) : ?>
              <div class="col-lg-6">
                <div class="card h-100">
                  <div class="card-header">
                    <h5 class="card-title">Proses Peramalan (Model Multiplikatif)</h5>
                  </div>
                  <div class="card-body table-responsive">
                    <div class="text-center mb-3">
                      <p class="fw-bold mb-1">Rumus:</p><code class="formula-code">F<sub>t+h</sub> = (Lₜ + h * Tₜ) * Sₜ₊ₕ₋ₘ</code>
                    </div>
                    <table class="table table-sm table-striped table-bordered">
                      <thead class="table-light">
                        <tr>
                          <th>Periode</th>
                          <th>Proses Perhitungan</th>
                          <th>Hasil Ramalan</th>
                        </tr>
                      </thead>
                      <tbody><?php $d = $data_models['multiplicative'];
                              $l = $d['final_components']['last_level'];
                              $t = $d['final_components']['last_trend'];
                              foreach ($d['forecast_labels'] as $i => $lbl) : $h = $i + 1;
                                $sf = $d['final_components']['seasonal_factors'][$i % 12]; ?>
                          <tr>
                            <td><?= $lbl ?> (h=<?= $h ?>)</td>
                            <td><code class="formula-code">(<?= format_num($l) ?> + <?= $h ?> * <?= format_num($t) ?>) * <?= format_num($sf, 4) ?></code></td>
                            <td class="text-success fw-bold"><?= format_num($d['forecast_data'][$i], 0) ?></td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            <?php endif; ?>
          </div>

          <hr class="my-5">
          <h4 class="mb-4 text-center">Tahap 4: Akurasi Peramalan</h4>
          <div class="row">
            <div class="col-12">
              <div class="card">
                <div class="card-header">
                  <h5 class="card-title">Akurasi Model Aditif</h5>
                </div>
                <div class="card-body">
                  <p>Akurasi model diukur menggunakan Mean Squared Error (MSE) dan Mean Absolute Percentage Error (MAPE) terhadap hasil ramalan data historis (in-sample forecast).</p>
                  <div class="row">
                    <div class="col-md-6">
                      <h6>1. Mean Squared Error (MSE)</h6>
                      <p class="text-muted">MSE menghitung rata-rata dari kuadrat selisih antara nilai aktual dan nilai ramalan. Metrik ini memberikan "beban" lebih besar pada kesalahan yang besar. Semakin kecil nilainya, semakin baik modelnya.</p>
                      <p><strong>Rumus:</strong> $$MSE = \frac{1}{n} \sum_{t=13}^{N} (Y_t - F_t)^2$$</p>
                    </div>
                    <div class="col-md-6">
                      <h6>2. Mean Absolute Percentage Error (MAPE)</h6>
                      <p class="text-muted">MAPE mengukur rata-rata persentase kesalahan absolut. Ini memberikan indikasi kesalahan dalam bentuk persentase, sehingga lebih mudah diinterpretasikan. Semakin kecil persentasenya, semakin akurat peramalannya.</p>
                      <p><strong>Rumus:</strong> $$MAPE = \frac{1}{n} \sum_{t=13}^{N} \left| \frac{Y_t - F_t}{Y_t} \right| \times 100\%$$</p>
                    </div>
                  </div>
                  <h6 class="mt-4">Tabel Perhitungan Akurasi (Model Aditif)</h6>
                  <div class="table-responsive">
                    <table class="table table-sm table-striped table-bordered text-center">
                      <thead class="table-light">
                        <tr>
                          <th>Periode (t)</th>
                          <th>Data Aktual (Yt)</th>
                          <th>Ramalan (Ft)</th>
                          <th>Error (Yt - Ft)</th>
                          <th>Error Kuadrat (Yt - Ft)²</th>
                          <th>|Error| / Yt</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                        $additive_details = array_slice($data_models['additive']['calculation_details'], 12);
                        $total_squared_error_add = 0;
                        $total_abs_percent_error_add = 0;
                        $n_add = count($additive_details);
                        foreach ($additive_details as $row) :
                          $squared_error = pow($row['error'], 2);
                          $total_squared_error_add += $squared_error;
                          $abs_percent_error = $row['data_yt'] != 0 ? abs($row['error'] / $row['data_yt']) : 0;
                          $total_abs_percent_error_add += $abs_percent_error;
                        ?>
                          <tr>
                            <td><?= $row['periode'] ?></td>
                            <td><?= format_num($row['data_yt'], 0) ?></td>
                            <td><?= format_num($row['ramalan_ft']) ?></td>
                            <td class="text-danger"><?= format_num($row['error']) ?></td>
                            <td><?= format_num($squared_error) ?></td>
                            <td><?= format_pct($abs_percent_error) ?></td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                      <tfoot class="table-light fw-bold">
                        <tr>
                          <td colspan="4">Total Akumulasi</td>
                          <td><?= format_num($total_squared_error_add) ?></td>
                          <td><?= format_pct($total_abs_percent_error_add) ?></td>
                        </tr>
                      </tfoot>
                    </table>
                  </div>
                  <div class="row mt-4">
                    <div class="col-md-6">
                      <div class="bg-light p-3 rounded">
                        <p><strong>Proses MSE:</strong> <code class="formula-code"><?= format_num($total_squared_error_add) ?> / <?= $n_add ?></code></p>
                        <hr>
                        <p class="fs-5 fw-bold">Hasil Akhir MSE: <code class="formula-code text-primary"><?= format_num($data_models['additive']['errors']['mse']) ?></code></p>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="bg-light p-3 rounded">
                        <p><strong>Proses MAPE:</strong> <code class="formula-code"><?= format_pct($total_abs_percent_error_add) ?> / <?= $n_add ?></code></p>
                        <hr>
                        <p class="fs-5 fw-bold">Hasil Akhir MAPE: <code class="formula-code text-primary"><?= format_pct($data_models['additive']['errors']['mape']) ?></code></p>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <?php if (!isset($data_models['multiplicative']['error'])) : ?>
            <div class="row">
              <div class="col-12">
                <div class="card">
                  <div class="card-header">
                    <h5 class="card-title">Akurasi Model Multiplikatif</h5>
                  </div>
                  <div class="card-body">
                    <h6 class="mt-2">Tabel Perhitungan Akurasi (Model Multiplikatif)</h6>
                    <div class="table-responsive">
                      <table class="table table-sm table-striped table-bordered text-center">
                        <thead class="table-light">
                          <tr>
                            <th>Periode (t)</th>
                            <th>Data Aktual (Yt)</th>
                            <th>Ramalan (Ft)</th>
                            <th>Error (Yt - Ft)</th>
                            <th>Error Kuadrat (Yt - Ft)²</th>
                            <th>|Error| / Yt</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php
                          $multiplicative_details = array_slice($data_models['multiplicative']['calculation_details'], 12);
                          $total_squared_error_mul = 0;
                          $total_abs_percent_error_mul = 0;
                          $n_mul = count($multiplicative_details);
                          foreach ($multiplicative_details as $row) :
                            $squared_error = pow($row['error'], 2);
                            $total_squared_error_mul += $squared_error;
                            $abs_percent_error = $row['data_yt'] != 0 ? abs($row['error'] / $row['data_yt']) : 0;
                            $total_abs_percent_error_mul += $abs_percent_error;
                          ?>
                            <tr>
                              <td><?= $row['periode'] ?></td>
                              <td><?= format_num($row['data_yt'], 0) ?></td>
                              <td><?= format_num($row['ramalan_ft']) ?></td>
                              <td class="text-danger"><?= format_num($row['error']) ?></td>
                              <td><?= format_num($squared_error) ?></td>
                              <td><?= format_pct($abs_percent_error) ?></td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light fw-bold">
                          <tr>
                            <td colspan="4">Total Akumulasi</td>
                            <td><?= format_num($total_squared_error_mul) ?></td>
                            <td><?= format_pct($total_abs_percent_error_mul) ?></td>
                          </tr>
                        </tfoot>
                      </table>
                    </div>
                    <div class="row mt-4">
                      <div class="col-md-6">
                        <div class="bg-light p-3 rounded">
                          <p><strong>Proses MSE:</strong> <code class="formula-code"><?= format_num($total_squared_error_mul) ?> / <?= $n_mul ?></code></p>
                          <hr>
                          <p class="fs-5 fw-bold">Hasil Akhir MSE: <code class="formula-code text-primary"><?= format_num($data_models['multiplicative']['errors']['mse']) ?></code></p>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="bg-light p-3 rounded">
                          <p><strong>Proses MAPE:</strong> <code class="formula-code"><?= format_pct($total_abs_percent_error_mul) ?> / <?= $n_mul ?></code></p>
                          <hr>
                          <p class="fs-5 fw-bold">Hasil Akhir MAPE: <code class="formula-code text-primary"><?= format_pct($data_models['multiplicative']['errors']['mape']) ?></code></p>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          <?php endif; ?>
        </div>

      <?php else : ?>
        <div class="row">
          <div class="col-12">
            <div class="card">
              <div class="card-body text-center">
                <h5 class="card-title">Memulai Analisis</h5>
                <p class="text-muted">Silakan pilih produk dan periode peramalan di atas.</p>
              </div>
            </div>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="modal fade" id="calculationModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Rincian Perhitungan untuk Periode <span id="modal-periode" class="text-primary"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <p>Berikut rincian perhitungan <strong><span id="modal-model-name"></span></strong> untuk mendapatkan nilai Level (Lₜ), Tren (Tₜ), dan Musiman (Sₜ).</p>
          <div id="modal-content-additive" class="d-none">
            <hr>
            <h6>1. Perhitungan Level (Lₜ)</h6>
            <div class="bg-light p-3 rounded mb-3">
              <p><strong>Rumus:</strong> <code class="formula-code">Lₜ = α(Yₜ - Sₜ₋ₛ) + (1-α)(Lₜ₋₁ + Tₜ₋₁)</code></p>
              <hr>
              <p><strong>Keterangan Variabel:</strong></p>
              <ul class="list-unstyled" id="add-level-vars"></ul>
              <hr>
              <p><strong>Proses Perhitungan:</strong></p>
              <p><code class="formula-code" id="add-level-calc"></code></p>
              <hr>
              <p class="fs-5 fw-bold">Hasil: <code class="formula-code text-primary" id="add-level-result"></code></p>
            </div>
            <h6>2. Perhitungan Tren (Tₜ)</h6>
            <div class="bg-light p-3 rounded mb-3">
              <p><strong>Rumus:</strong> <code class="formula-code">Tₜ = β(Lₜ - Lₜ₋₁) + (1-β)Tₜ₋₁</code></p>
              <hr>
              <p><strong>Keterangan Variabel:</strong></p>
              <ul class="list-unstyled" id="add-trend-vars"></ul>
              <hr>
              <p><strong>Proses Perhitungan:</strong></p>
              <p><code class="formula-code" id="add-trend-calc"></code></p>
              <hr>
              <p class="fs-5 fw-bold">Hasil: <code class="formula-code text-info" id="add-trend-result"></code></p>
            </div>
            <h6>3. Perhitungan Musiman (Sₜ)</h6>
            <div class="bg-light p-3 rounded">
              <p><strong>Rumus:</strong> <code class="formula-code">Sₜ = γ(Yₜ - Lₜ) + (1-γ)Sₜ₋ₛ</code></p>
              <hr>
              <p><strong>Keterangan Variabel:</strong></p>
              <ul class="list-unstyled" id="add-season-vars"></ul>
              <hr>
              <p><strong>Proses Perhitungan:</strong></p>
              <p><code class="formula-code" id="add-season-calc"></code></p>
              <hr>
              <p class="fs-5 fw-bold">Hasil: <code class="formula-code text-warning" id="add-season-result"></code></p>
            </div>
          </div>
          <div id="modal-content-multiplicative" class="d-none">
            <hr>
            <h6>1. Perhitungan Level (Lₜ)</h6>
            <div class="bg-light p-3 rounded mb-3">
              <p><strong>Rumus:</strong> <code class="formula-code">Lₜ = α(Yₜ / Sₜ₋ₛ) + (1-α)(Lₜ₋₁ + Tₜ₋₁)</code></p>
              <hr>
              <p><strong>Keterangan Variabel:</strong></p>
              <ul class="list-unstyled" id="mul-level-vars"></ul>
              <hr>
              <p><strong>Proses Perhitungan:</strong></p>
              <p><code class="formula-code" id="mul-level-calc"></code></p>
              <hr>
              <p class="fs-5 fw-bold">Hasil: <code class="formula-code text-primary" id="mul-level-result"></code></p>
            </div>
            <h6>2. Perhitungan Tren (Tₜ)</h6>
            <div class="bg-light p-3 rounded mb-3">
              <p><strong>Rumus:</strong> <code class="formula-code">Tₜ = β(Lₜ - Lₜ₋₁) + (1-β)Tₜ₋₁</code></p<hr>
              <p><strong>Keterangan Variabel:</strong></p>
              <ul class="list-unstyled" id="mul-trend-vars"></ul>
              <hr>
              <p><strong>Proses Perhitungan:</strong></p>
              <p><code class="formula-code" id="mul-trend-calc"></code></p>
              <hr>
              <p class="fs-5 fw-bold">Hasil: <code class="formula-code text-info" id="mul-trend-result"></code></p>
            </div>
            <h6>3. Perhitungan Musiman (Sₜ)</h6>
            <div class="bg-light p-3 rounded">
              <p><strong>Rumus:</strong> <code class="formula-code">Sₜ = γ(Yₜ / Lₜ) + (1-γ)Sₜ₋ₛ</code></p<hr>
              <p><strong>Keterangan Variabel:</strong></p>
              <ul class="list-unstyled" id="mul-season-vars"></ul>
              <hr>
              <p><strong>Proses Perhitungan:</strong></p>
              <p><code class="formula-code" id="mul-season-calc"></code></p>
              <hr>
              <p class="fs-5 fw-bold">Hasil: <code class="formula-code text-warning" id="mul-season-result"></code></p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <footer class="pc-footer">
    <div class="footer-wrapper container-fluid">
      <div class="row">
        <div class="col-sm my-1">
          <p class="m-0">Akuadin &copy; <?= date('Y') ?></p>
        </div>
      </div>
    </div>
  </footer>

  <script src="../../dist/assets/js/plugins/popper.min.js"></script>
  <script src="../../dist/assets/js/plugins/simplebar.min.js"></script>
  <script src="../../dist/assets/js/plugins/bootstrap.min.js"></script>
  <script src="../../dist/assets/js/pcoded.js"></script>
  <script src="../../dist/assets/js/plugins/feather.min.js"></script>
  <script src="../../dist/assets/js/plugins/apexcharts.min.js"></script>

  <?php if ($data_models) : ?>
    <script>
      const allData = <?= json_encode($data_models) ?>;
      const historicalLabels = allData.additive.historical_labels;
      const historicalData = allData.additive.historical_data;
      const forecastLabels = allData.additive.forecast_labels;
      let apexSeries = [];
      apexSeries.push({
        name: "Data Aktual",
        type: "area",
        data: historicalData
      });
      apexSeries.push({
        name: "Ramalan Aditif",
        type: "line",
        data: [...new Array(historicalData.length).fill(null), ...allData.additive.forecast_data]
      });
      if (allData.multiplicative && !allData.multiplicative.error) {
        apexSeries.push({
          name: "Ramalan Multiplikatif",
          type: "line",
          data: [...new Array(historicalData.length).fill(null), ...allData.multiplicative.forecast_data]
        })
      }
      apexSeries.push({
        name: "Model Fit (Aditif)",
        type: "line",
        data: allData.additive.in_sample_forecast
      });
      if (allData.multiplicative && !allData.multiplicative.error) {
        apexSeries.push({
          name: "Model Fit (Multiplikatif)",
          type: "line",
          data: allData.multiplicative.in_sample_forecast
        })
      }
      const apexOptions = {
        series: apexSeries,
        chart: {
          height: 500,
          type: "line",
          zoom: {
            enabled: !0
          },
          toolbar: {
            show: !0
          },
          events: {
            mounted: function(e) {
              e.hideSeries("Model Fit (Aditif)");
              if (allData.multiplicative && !allData.multiplicative.error) {
                e.hideSeries("Model Fit (Multiplikatif)")
              }
            }
          }
        },
        colors: ["#008FFB", "#00E396", "#FF4560", "#775DD0", "#FEB019"],
        stroke: {
          curve: "smooth",
          width: [3, 3, 3, 2, 2],
          dashArray: [0, 5, 2, 0, 0]
        },
        fill: {
          type: "solid",
          opacity: [.35, 1, 1, 1, 1]
        },
        markers: {
          size: 4,
          hover: {
            size: 6
          }
        },
        xaxis: {
          categories: [...historicalLabels, ...forecastLabels],
          tickAmount: 10
        },
        yaxis: {
          title: {
            text: "Jumlah Unit Terjual"
          },
          labels: {
            formatter: function(e) {
              return e.toFixed(0)
            }
          }
        },
        legend: {
          position: "top",
          horizontalAlign: "center",
          floating: !1
        },
        tooltip: {
          shared: !1,
          intersect: !0
        }
      };
      const chart = new ApexCharts(document.querySelector("#comparisonChart"), apexOptions);
      chart.render();
      document.addEventListener("DOMContentLoaded", function() {
        const e = document.getElementById("calculationModal");
        e.addEventListener("show.bs.modal", function(t) {
          const n = t.relatedTarget,
            a = (e, t = 2) => parseFloat(e).toLocaleString("id-ID", {
              minimumFractionDigits: t,
              maximumFractionDigits: t
            }),
            o = e => parseFloat(e).toLocaleString("id-ID", {
              minimumFractionDigits: 4,
              maximumFractionDigits: 4
            }),
            l = n.getAttribute("data-model"),
            s = n.getAttribute("data-periode"),
            i = parseFloat(n.getAttribute("data-yt")),
            r = parseFloat(n.getAttribute("data-lt")),
            d = parseFloat(n.getAttribute("data-tt")),
            c = parseFloat(n.getAttribute("data-st")),
            m = parseFloat(n.getAttribute("data-lt-prev")),
            u = parseFloat(n.getAttribute("data-tt-prev")),
            p = parseFloat(n.getAttribute("data-st-prev")),
            f = parseFloat(n.getAttribute("data-alpha")),
            g = parseFloat(n.getAttribute("data-beta")),
            b = parseFloat(n.getAttribute("data-gamma"));
          document.getElementById("modal-periode").textContent = s;
          const h = document.getElementById("modal-content-additive"),
            E = document.getElementById("modal-content-multiplicative");
          if ("additive" === l) {
            document.getElementById("modal-model-name").textContent = "Model Aditif", h.classList.remove("d-none"), E.classList.add("d-none");
            let e = `<li><code>α</code> (Alpha): <strong>${o(f)}</strong></li>`;
            e += `<li><code>Yₜ</code> (Data Aktual): <strong>${a(i,0)}</strong></li>`, e += `<li><code>Sₜ₋ₛ</code> (Musiman Sama Tahun Lalu): <strong>${a(p)}</strong></li>`, e += `<li><code>Lₜ₋₁</code> (Level Sebelumnya): <strong>${a(m)}</strong></li>`, e += `<li><code>Tₜ₋₁</code> (Tren Sebelumnya): <strong>${a(u)}</strong></li>`, document.getElementById("add-level-vars").innerHTML = e, document.getElementById("add-level-calc").textContent = `${o(f)} * (${a(i,0)} - ${a(p)}) + (1-${o(f)}) * (${a(m)} + ${a(u)})`, document.getElementById("add-level-result").textContent = `Lₜ = ${a(r)}`;
            let t = `<li><code>β</code> (Beta): <strong>${o(g)}</strong></li>`;
            t += `<li><code>Lₜ</code> (Level Periode Ini): <strong>${a(r)}</strong></li>`, t += `<li><code>Lₜ₋₁</code> (Level Sebelumnya): <strong>${a(m)}</strong></li>`, t += `<li><code>Tₜ₋₁</code> (Tren Sebelumnya): <strong>${a(u)}</strong></li>`, document.getElementById("add-trend-vars").innerHTML = t, document.getElementById("add-trend-calc").textContent = `${o(g)} * (${a(r)} - ${a(m)}) + (1-${o(g)}) * ${a(u)}`, document.getElementById("add-trend-result").textContent = `Tₜ = ${a(d)}`;
            let n = `<li><code>γ</code> (Gamma): <strong>${o(b)}</strong></li>`;
            n += `<li><code>Yₜ</code> (Data Aktual): <strong>${a(i,0)}</strong></li>`, n += `<li><code>Lₜ</code> (Level Periode Ini): <strong>${a(r)}</strong></li>`, n += `<li><code>Sₜ₋ₛ</code> (Musiman Sama Tahun Lalu): <strong>${a(p)}</strong></li>`, document.getElementById("add-season-vars").innerHTML = n, document.getElementById("add-season-calc").textContent = `${o(b)} * (${a(i,0)} - ${a(r)}) + (1-${o(b)}) * ${a(p)}`, document.getElementById("add-season-result").textContent = `Sₜ = ${a(c)}`
          } else {
            document.getElementById("modal-model-name").textContent = "Model Multiplikatif", h.classList.add("d-none"), E.classList.remove("d-none");
            let e = `<li><code>α</code> (Alpha): <strong>${o(f)}</strong></li>`;
            e += `<li><code>Yₜ</code> (Data Aktual): <strong>${a(i,0)}</strong></li>`, e += `<li><code>Sₜ₋ₛ</code> (Musiman Sama Tahun Lalu): <strong>${o(p)}</strong></li>`, e += `<li><code>Lₜ₋₁</code> (Level Sebelumnya): <strong>${a(m)}</strong></li>`, e += `<li><code>Tₜ₋₁</code> (Tren Sebelumnya): <strong>${a(u)}</strong></li>`, document.getElementById("mul-level-vars").innerHTML = e, document.getElementById("mul-level-calc").textContent = `${o(f)} * (${a(i,0)} / ${o(p)}) + (1-${o(f)}) * (${a(m)} + ${a(u)})`, document.getElementById("mul-level-result").textContent = `Lₜ = ${a(r)}`;
            let t = `<li><code>β</code> (Beta): <strong>${o(g)}</strong></li>`;
            t += `<li><code>Lₜ</code> (Level Periode Ini): <strong>${a(r)}</strong></li>`, t += `<li><code>Lₜ₋₁</code> (Level Sebelumnya): <strong>${a(m)}</strong></li>`, t += `<li><code>Tₜ₋₁</code> (Tren Sebelumnya): <strong>${a(u)}</strong></li>`, document.getElementById("mul-trend-vars").innerHTML = t, document.getElementById("mul-trend-calc").textContent = `${o(g)} * (${a(r)} - ${a(m)}) + (1-${o(g)}) * ${a(u)}`, document.getElementById("mul-trend-result").textContent = `Tₜ = ${a(d)}`;
            let n = `<li><code>γ</code> (Gamma): <strong>${o(b)}</strong></li>`;
            n += `<li><code>Yₜ</code> (Data Aktual): <strong>${a(i,0)}</strong></li>`, n += `<li><code>Lₜ</code> (Level Periode Ini): <strong>${a(r)}</strong></li>`, n += `<li><code>Sₜ₋ₛ</code> (Musiman Sama Tahun Lalu): <strong>${o(p)}</strong></li>`, document.getElementById("mul-season-vars").innerHTML = n, document.getElementById("mul-season-calc").textContent = `${o(b)} * (${a(i,0)} / ${a(r)}) + (1-${o(b)}) * ${o(p)}`, document.getElementById("mul-season-result").textContent = `Sₜ = ${o(c)}`
          }
        })
      });
    </script>
  <?php endif; ?>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const filterForm = document.getElementById('filterForm');
      if (filterForm) {
        filterForm.addEventListener('submit', function() {
          const btn = document.getElementById('analyzeButton');
          if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Menganalisis...';
          }
        });
      }
    });
  </script>
</body>

</html>