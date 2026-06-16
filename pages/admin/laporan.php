<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../index.php");
    exit;
}
require_once '../../config/database.php';

$awal  = isset($_GET['awal'])  ? $_GET['awal']  : date('Y-m-01');
$akhir = isset($_GET['akhir']) ? $_GET['akhir'] : date('Y-m-t');

$stmt = $conn->prepare("
    SELECT t.*, s.nama_supplier, b.nama_barang, b.satuan 
    FROM transaksi_spb t 
    JOIN supplier s ON t.id_supplier = s.id_supplier 
    JOIN barang b ON t.id_barang = b.id_barang 
    WHERE t.tanggal_spb BETWEEN ? AND ? 
    ORDER BY t.tanggal_spb DESC
");
$stmt->bind_param("ss", $awal, $akhir);
$stmt->execute();
$result = $stmt->get_result();

$current_page = 'laporan';
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div id="page-content-wrapper">
    <div class="top-navbar">
        <div class="top-navbar-left">
            <div>
                <h4>Laporan SPB</h4>
                <span class="breadcrumb-text"><i class="fas fa-home me-1"></i> Beranda / Laporan</span>
            </div>
        </div>
        <div class="top-navbar-right">
            <div class="user-info">
                <div class="user-name"><?= ucfirst($_SESSION['username']) ?></div>
                <div class="user-role"><?= strtoupper($_SESSION['role']) ?></div>
            </div>
            <div class="user-avatar"><?= strtoupper(substr($_SESSION['username'], 0, 1)) ?></div>
        </div>
    </div>

    <div class="page-container">
        <div class="page-header animate-fade-in-up">
            <h2><i class="fas fa-chart-bar me-2 text-primary"></i>Laporan Pembelian</h2>
            <p>Filter data berdasarkan rentang tanggal dan cetak laporan.</p>
        </div>

        <!-- Filter Card -->
        <div class="dash-card mb-4 animate-fade-in-up animate-delay-1">
            <div class="dash-card-header">
                <h5><i class="fas fa-filter me-2 text-info"></i>Filter Periode</h5>
            </div>
            <div class="dash-card-body">
                <form method="GET" class="row align-items-end g-3">
                    <div class="col-md-3">
                        <label class="form-label">Tanggal Awal</label>
                        <input type="date" name="awal" class="form-control" value="<?= htmlspecialchars($awal) ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Tanggal Akhir</label>
                        <input type="date" name="akhir" class="form-control" value="<?= htmlspecialchars($akhir) ?>" required>
                    </div>
                    <div class="col-md-6 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search me-1"></i> Tampilkan
                        </button>
                        <button type="button" onclick="window.print()" class="btn btn-success">
                            <i class="fas fa-print me-1"></i> Cetak / Simpan PDF
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Report Table -->
        <div class="dash-card animate-fade-in-up animate-delay-2" id="printArea">
            <div class="dash-card-header" style="text-align: center; flex-direction: column; gap: 4px;">
                <h5 style="font-size:1.1rem; letter-spacing: 0.5px;">LAPORAN PEMBELIAN BARANG — KOPKANUS</h5>
                <span style="font-size:0.8rem; color: var(--text-muted);">
                    Periode: <?= date('d F Y', strtotime($awal)) ?> s/d <?= date('d F Y', strtotime($akhir)) ?>
                </span>
            </div>
            <div class="dash-card-body p-0">
                <div class="table-responsive">
                    <table class="table table-modern mb-0">
                        <thead>
                            <tr>
                                <th style="width:50px;">No</th>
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
                            <?php 
                            $no = 1; 
                            $grand_total = 0;
                            if($result->num_rows > 0):
                                while($row = $result->fetch_assoc()): 
                                    $grand_total += $row['total_harga'];
                            ?>
                            <tr>
                                <td class="fw-bold" style="color: var(--text-muted);"><?= $no++ ?></td>
                                <td><span class="badge-spb"><?= htmlspecialchars($row['no_spb']) ?></span></td>
                                <td><?= date('d/m/Y', strtotime($row['tanggal_spb'])) ?></td>
                                <td><strong><?= htmlspecialchars($row['nama_supplier']) ?></strong></td>
                                <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                                <td class="text-end">Rp <?= number_format($row['harga_satuan'], 0, ',', '.') ?></td>
                                <td class="text-center"><?= $row['jumlah_beli'] ?> <?= htmlspecialchars($row['satuan']) ?></td>
                                <td class="text-end fw-bold">Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></td>
                            </tr>
                            <?php endwhile; ?>
                            <tr style="background: rgba(79,70,229,0.04);">
                                <td colspan="7" class="text-end fw-bold" style="font-size: 0.9rem; color: var(--text-primary);">GRAND TOTAL</td>
                                <td class="text-end fw-bold" style="font-size: 1.05rem; color: var(--primary);">Rp <?= number_format($grand_total, 0, ',', '.') ?></td>
                            </tr>
                            <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-5" style="color: var(--text-muted);">
                                    <i class="fas fa-file-circle-xmark fa-2x mb-2 d-block" style="opacity:0.3;"></i>
                                    Tidak ada transaksi pada periode ini
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    body * { visibility: hidden; }
    #printArea, #printArea * { visibility: visible; }
    #printArea {
        position: absolute;
        left: 0; top: 0;
        width: 100%;
        box-shadow: none !important;
        border: none !important;
    }
    .sidebar, .btn, .top-navbar { display: none !important; }
    #page-content-wrapper { margin-left: 0 !important; }
}
</style>

<?php require_once '../../includes/footer.php'; ?>
