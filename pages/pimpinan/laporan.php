<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'pimpinan') {
    header('Location: ../../login.php');
    exit;
}
require_once '../../config/database.php';

// --- Date range defaults to current month ---
$tglAwal  = isset($_GET['tgl_awal'])  ? $_GET['tgl_awal']  : date('Y-m-01');
$tglAkhir = isset($_GET['tgl_akhir']) ? $_GET['tgl_akhir'] : date('Y-m-t');

$escaped_awal  = $conn->real_escape_string($tglAwal);
$escaped_akhir = $conn->real_escape_string($tglAkhir);

$sql = "
    SELECT t.no_spb, t.tanggal_spb, s.nama_supplier, b.nama_barang,
           t.harga_satuan, t.jumlah_beli, b.satuan, t.total_harga
    FROM transaksi_spb t
    JOIN supplier s ON t.id_supplier = s.id_supplier
    JOIN barang b   ON t.id_barang  = b.id_barang
    WHERE t.tanggal_spb BETWEEN '{$escaped_awal}' AND '{$escaped_akhir}'
    ORDER BY t.tanggal_spb ASC, t.id_spb ASC
";
$result = $conn->query($sql);

// Grand total
$grandTotal = 0;
$rows = [];
if ($result && $result->num_rows > 0) {
    while ($r = $result->fetch_assoc()) {
        $grandTotal += $r['total_harga'];
        $rows[] = $r;
    }
}

// Formatted period
$periodeAwal  = date('d F Y', strtotime($tglAwal));
$periodeAkhir = date('d F Y', strtotime($tglAkhir));

$current_page = 'laporan';
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<!-- Page Content -->
<div id="page-content-wrapper">

    <!-- Top Navbar -->
    <div class="top-navbar">
        <div class="top-navbar-left">
            <h4><i class="fas fa-file-alt me-2"></i>Laporan Pembelian</h4>
            <span class="breadcrumb-text">Beranda / Laporan</span>
        </div>
        <div class="top-navbar-right">
            <div class="user-info">
                <div class="user-name"><?= ucfirst($_SESSION['username']) ?></div>
                <div class="user-role"><?= $_SESSION['role'] ?></div>
            </div>
            <div class="user-avatar"><?= strtoupper(substr($_SESSION['username'], 0, 1)) ?></div>
        </div>
    </div>

    <!-- Page Container -->
    <div class="page-container">

        <!-- Filter Card -->
        <div class="dash-card mb-4 animate-fade-in-up">
            <div class="dash-card-header">
                <h5><i class="fas fa-filter me-2 text-primary"></i>Filter Periode</h5>
            </div>
            <div class="dash-card-body">
                <form method="GET" action="">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label">Tanggal Awal</label>
                            <input type="date" name="tgl_awal" class="form-control" value="<?= htmlspecialchars($tglAwal) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tanggal Akhir</label>
                            <input type="date" name="tgl_akhir" class="form-control" value="<?= htmlspecialchars($tglAkhir) ?>">
                        </div>
                        <div class="col-md-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-fill">
                                <i class="fas fa-search me-1"></i> Filter
                            </button>
                            <button type="button" class="btn btn-success flex-fill" onclick="window.print()">
                                <i class="fas fa-print me-1"></i> Cetak
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Report Card (Printable) -->
        <div class="dash-card animate-fade-in-up animate-delay-1" id="printArea">
            <div class="dash-card-header" style="flex-direction:column; text-align:center; gap:4px;">
                <h5 style="font-size:1.1rem; font-weight:800; letter-spacing:0.5px;">
                    LAPORAN PEMBELIAN BARANG &mdash; KOPKANUS
                </h5>
                <small class="text-muted">
                    Periode: <?= $periodeAwal ?> &mdash; <?= $periodeAkhir ?>
                </small>
            </div>
            <div class="dash-card-body p-0">
                <div class="table-responsive">
                    <table class="table table-modern mb-0">
                        <thead>
                            <tr>
                                <th style="width:45px">No</th>
                                <th>No. SPB</th>
                                <th>Tanggal</th>
                                <th>Supplier</th>
                                <th>Barang</th>
                                <th class="text-end">Harga Satuan</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Total Harga</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($rows) > 0): ?>
                                <?php $no = 1; foreach ($rows as $row): ?>
                                <tr>
                                    <td class="text-muted"><?= $no++ ?></td>
                                    <td><span class="badge-spb"><?= htmlspecialchars($row['no_spb']) ?></span></td>
                                    <td><?= date('d M Y', strtotime($row['tanggal_spb'])) ?></td>
                                    <td><?= htmlspecialchars($row['nama_supplier']) ?></td>
                                    <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                                    <td class="text-end">Rp <?= number_format($row['harga_satuan'], 0, ',', '.') ?></td>
                                    <td class="text-center"><?= number_format($row['jumlah_beli']) ?> <?= htmlspecialchars($row['satuan']) ?></td>
                                    <td class="text-end fw-semibold">Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <!-- Grand Total Row -->
                                <tr style="background:#f8fafc;">
                                    <td colspan="7" class="text-end fw-bold" style="font-size:0.9rem; letter-spacing:0.5px;">
                                        GRAND TOTAL
                                    </td>
                                    <td class="text-end fw-bold" style="font-size:1.05rem; color:var(--primary);">
                                        Rp <?= number_format($grandTotal, 0, ',', '.') ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-5">
                                        <i class="fas fa-folder-open fa-3x mb-3 d-block" style="opacity:.3"></i>
                                        <span class="fw-semibold">Tidak ada data pada periode ini</span>
                                        <br><small>Silakan ubah filter tanggal untuk melihat data.</small>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div><!-- /.page-container -->
</div><!-- /#page-content-wrapper -->

<!-- Print-specific overrides (supplement global print CSS) -->
<style>
@media print {
    body * { visibility: hidden !important; }
    #printArea, #printArea * { visibility: visible !important; }
    #printArea {
        position: absolute;
        left: 0; top: 0;
        width: 100%;
        border: none !important;
        box-shadow: none !important;
    }
    .sidebar, .top-navbar, .btn, .dash-card:not(#printArea) {
        display: none !important;
    }
    #page-content-wrapper {
        margin-left: 0 !important;
    }
    .badge-spb {
        background: none !important;
        padding: 0 !important;
        color: #000 !important;
    }
}
</style>

<?php require_once '../../includes/footer.php'; ?>
