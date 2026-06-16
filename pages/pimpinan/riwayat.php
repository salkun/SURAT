<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'pimpinan') {
    header('Location: ../../login.php');
    exit;
}
require_once '../../config/database.php';

// --- Search ---
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$sql = "
    SELECT t.no_spb, t.tanggal_spb, s.nama_supplier, b.nama_barang,
           t.jumlah_beli, b.satuan, t.total_harga
    FROM transaksi_spb t
    JOIN supplier s ON t.id_supplier = s.id_supplier
    JOIN barang b   ON t.id_barang  = b.id_barang
";

if ($search !== '') {
    $escaped = $conn->real_escape_string($search);
    $sql .= " WHERE t.no_spb LIKE '%{$escaped}%'
              OR s.nama_supplier LIKE '%{$escaped}%'
              OR b.nama_barang   LIKE '%{$escaped}%'";
}
$sql .= " ORDER BY t.tanggal_spb DESC, t.id_spb DESC";

$result = $conn->query($sql);

$current_page = 'riwayat';
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<!-- Page Content -->
<div id="page-content-wrapper">

    <!-- Top Navbar -->
    <div class="top-navbar">
        <div class="top-navbar-left">
            <h4><i class="fas fa-history me-2"></i>Riwayat Transaksi</h4>
            <span class="breadcrumb-text">Beranda / Riwayat Transaksi</span>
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

        <!-- Search Card -->
        <div class="dash-card mb-4 animate-fade-in-up">
            <div class="dash-card-body">
                <form method="GET" action="">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0" style="border-radius:10px 0 0 10px; border:1.5px solid var(--border-color); border-right:none;">
                            <i class="fas fa-search text-muted"></i>
                        </span>
                        <input type="text" name="search" class="form-control border-start-0"
                               placeholder="Cari berdasarkan No SPB, Supplier, atau Barang..."
                               value="<?= htmlspecialchars($search) ?>"
                               style="border-left:none; border-radius:0 10px 10px 0;">
                        <button type="submit" class="btn btn-primary ms-2">
                            <i class="fas fa-search me-1"></i> Cari
                        </button>
                        <?php if ($search !== ''): ?>
                            <a href="riwayat.php" class="btn btn-outline-secondary ms-2">
                                <i class="fas fa-times me-1"></i> Reset
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Results Table -->
        <div class="dash-card animate-fade-in-up animate-delay-1">
            <div class="dash-card-header">
                <h5><i class="fas fa-list-alt me-2 text-primary"></i>Data Transaksi SPB</h5>
                <?php if ($result): ?>
                    <span class="badge bg-primary rounded-pill"><?= $result->num_rows ?> data</span>
                <?php endif; ?>
            </div>
            <div class="dash-card-body p-0">
                <div class="table-responsive">
                    <table class="table table-modern mb-0">
                        <thead>
                            <tr>
                                <th style="width:50px">No</th>
                                <th>No. SPB</th>
                                <th>Tanggal</th>
                                <th>Supplier</th>
                                <th>Barang</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Total Harga</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result && $result->num_rows > 0): ?>
                                <?php $no = 1; while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td class="text-muted"><?= $no++ ?></td>
                                    <td><span class="badge-spb"><?= htmlspecialchars($row['no_spb']) ?></span></td>
                                    <td><?= date('d M Y', strtotime($row['tanggal_spb'])) ?></td>
                                    <td><?= htmlspecialchars($row['nama_supplier']) ?></td>
                                    <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                                    <td class="text-center"><?= number_format($row['jumlah_beli']) ?> <?= htmlspecialchars($row['satuan']) ?></td>
                                    <td class="text-end fw-semibold">Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-5">
                                        <i class="fas fa-folder-open fa-3x mb-3 d-block" style="opacity:.3"></i>
                                        <span class="fw-semibold">Tidak ada data transaksi</span>
                                        <?php if ($search !== ''): ?>
                                            <br><small>Coba ubah kata kunci pencarian Anda.</small>
                                        <?php endif; ?>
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

<?php require_once '../../includes/footer.php'; ?>
