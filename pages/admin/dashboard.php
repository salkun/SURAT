<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../index.php");
    exit;
}
require_once '../../config/database.php';

// --- Dashboard Data ---
$count_barang   = $conn->query("SELECT COUNT(*) as total FROM barang")->fetch_assoc()['total'];
$count_supplier = $conn->query("SELECT COUNT(*) as total FROM supplier")->fetch_assoc()['total'];
$count_spb      = $conn->query("SELECT COUNT(*) as total FROM transaksi_spb")->fetch_assoc()['total'];
$total_spend    = $conn->query("SELECT COALESCE(SUM(total_harga), 0) as total FROM transaksi_spb")->fetch_assoc()['total'];

// Recent transactions (last 5)
$recent = $conn->query("SELECT t.*, s.nama_supplier, b.nama_barang, b.satuan 
    FROM transaksi_spb t 
    JOIN supplier s ON t.id_supplier = s.id_supplier 
    JOIN barang b ON t.id_barang = b.id_barang 
    ORDER BY t.tanggal_spb DESC, t.id_spb DESC LIMIT 5");

// Monthly spending data (last 6 months)
$monthly = $conn->query("
    SELECT DATE_FORMAT(tanggal_spb, '%Y-%m') as bulan, 
           SUM(total_harga) as total 
    FROM transaksi_spb 
    WHERE tanggal_spb >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(tanggal_spb, '%Y-%m') 
    ORDER BY bulan ASC
");
$chart_labels = [];
$chart_data = [];
while($m = $monthly->fetch_assoc()) {
    $chart_labels[] = date('M Y', strtotime($m['bulan'] . '-01'));
    $chart_data[] = (float) $m['total'];
}

// Top 5 supplier by transaction count
$top_suppliers = $conn->query("
    SELECT s.nama_supplier, COUNT(*) as jumlah 
    FROM transaksi_spb t 
    JOIN supplier s ON t.id_supplier = s.id_supplier 
    GROUP BY t.id_supplier 
    ORDER BY jumlah DESC LIMIT 5
");
$sup_labels = [];
$sup_data = [];
while($ts = $top_suppliers->fetch_assoc()) {
    $sup_labels[] = $ts['nama_supplier'];
    $sup_data[] = (int) $ts['jumlah'];
}

$current_page = 'dashboard';
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<!-- Page Content -->
<div id="page-content-wrapper">
    <!-- Top Navbar -->
    <div class="top-navbar">
        <div class="top-navbar-left">
            <div>
                <h4>Dashboard</h4>
                <span class="breadcrumb-text"><i class="fas fa-home me-1"></i> Beranda</span>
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
        <!-- Welcome Banner -->
        <div class="welcome-banner animate-fade-in-up">
            <h3><i class="fas fa-hand-sparkles me-2"></i>Selamat Datang, <?= ucfirst($_SESSION['username']) ?>!</h3>
            <p>Kelola data pembelian barang KOPKANUS dengan mudah dan efisien.</p>
            <div class="welcome-date"><i class="fas fa-calendar-day me-1"></i> <?= strftime('%A') ?>, <?= date('d F Y') ?></div>
        </div>

        <!-- Stat Cards Row -->
        <div class="row mb-4">
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="stat-card stat-primary animate-fade-in-up animate-delay-1">
                    <div class="stat-card-header">
                        <div class="stat-card-icon icon-primary">
                            <i class="fas fa-boxes-stacked"></i>
                        </div>
                        <span class="stat-card-badge badge-up"><i class="fas fa-arrow-up"></i> Data</span>
                    </div>
                    <div class="stat-card-label">Total Barang</div>
                    <div class="stat-card-value"><?= number_format($count_barang) ?></div>
                    <div class="stat-card-sub">Item terdaftar di sistem</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="stat-card stat-success animate-fade-in-up animate-delay-2">
                    <div class="stat-card-header">
                        <div class="stat-card-icon icon-success">
                            <i class="fas fa-truck"></i>
                        </div>
                        <span class="stat-card-badge badge-up"><i class="fas fa-arrow-up"></i> Aktif</span>
                    </div>
                    <div class="stat-card-label">Total Supplier</div>
                    <div class="stat-card-value"><?= number_format($count_supplier) ?></div>
                    <div class="stat-card-sub">Supplier terdaftar</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="stat-card stat-warning animate-fade-in-up animate-delay-3">
                    <div class="stat-card-header">
                        <div class="stat-card-icon icon-warning">
                            <i class="fas fa-file-invoice"></i>
                        </div>
                    </div>
                    <div class="stat-card-label">SPB Diterbitkan</div>
                    <div class="stat-card-value"><?= number_format($count_spb) ?></div>
                    <div class="stat-card-sub">Surat pembelian total</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="stat-card stat-info animate-fade-in-up animate-delay-4">
                    <div class="stat-card-header">
                        <div class="stat-card-icon icon-info">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                    </div>
                    <div class="stat-card-label">Total Pengeluaran</div>
                    <div class="stat-card-value" style="font-size:1.4rem;">Rp <?= number_format($total_spend, 0, ',', '.') ?></div>
                    <div class="stat-card-sub">Akumulasi seluruh SPB</div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="dash-card animate-fade-in-up animate-delay-3">
                    <div class="dash-card-header">
                        <h5><i class="fas fa-bolt me-2 text-warning"></i>Aksi Cepat</h5>
                    </div>
                    <div class="dash-card-body">
                        <div class="row">
                            <div class="col-md-3 col-6 mb-3">
                                <a href="transaksi.php" class="quick-action">
                                    <div class="quick-action-icon" style="background: rgba(79,70,229,0.1); color: #4f46e5;">
                                        <i class="fas fa-plus-circle"></i>
                                    </div>
                                    <span>Input SPB Baru</span>
                                </a>
                            </div>
                            <div class="col-md-3 col-6 mb-3">
                                <a href="supplier.php" class="quick-action">
                                    <div class="quick-action-icon" style="background: rgba(16,185,129,0.1); color: #10b981;">
                                        <i class="fas fa-truck"></i>
                                    </div>
                                    <span>Tambah Supplier</span>
                                </a>
                            </div>
                            <div class="col-md-3 col-6 mb-3">
                                <a href="barang.php" class="quick-action">
                                    <div class="quick-action-icon" style="background: rgba(245,158,11,0.1); color: #f59e0b;">
                                        <i class="fas fa-boxes-stacked"></i>
                                    </div>
                                    <span>Tambah Barang</span>
                                </a>
                            </div>
                            <div class="col-md-3 col-6 mb-3">
                                <a href="laporan.php" class="quick-action">
                                    <div class="quick-action-icon" style="background: rgba(6,182,212,0.1); color: #06b6d4;">
                                        <i class="fas fa-chart-bar"></i>
                                    </div>
                                    <span>Lihat Laporan</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="row mb-4">
            <div class="col-lg-8 mb-3">
                <div class="dash-card animate-fade-in-up animate-delay-4" style="height: 100%;">
                    <div class="dash-card-header">
                        <h5><i class="fas fa-chart-line me-2 text-primary"></i>Tren Pengeluaran Bulanan</h5>
                        <span style="font-size:0.75rem; color: var(--text-muted);">6 Bulan Terakhir</span>
                    </div>
                    <div class="dash-card-body">
                        <div class="chart-container">
                            <canvas id="spendingChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 mb-3">
                <div class="dash-card animate-fade-in-up animate-delay-5" style="height: 100%;">
                    <div class="dash-card-header">
                        <h5><i class="fas fa-chart-pie me-2 text-success"></i>Top Supplier</h5>
                    </div>
                    <div class="dash-card-body d-flex align-items-center justify-content-center">
                        <div class="chart-container" style="height: 260px; max-width: 260px;">
                            <canvas id="supplierChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Transactions -->
        <div class="row">
            <div class="col-12">
                <div class="dash-card animate-fade-in-up animate-delay-5">
                    <div class="dash-card-header">
                        <h5><i class="fas fa-clock-rotate-left me-2 text-info"></i>Transaksi SPB Terbaru</h5>
                        <a href="laporan.php" class="btn btn-sm btn-primary">Lihat Semua <i class="fas fa-arrow-right ms-1"></i></a>
                    </div>
                    <div class="dash-card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-modern mb-0">
                                <thead>
                                    <tr>
                                        <th>No. SPB</th>
                                        <th>Tanggal</th>
                                        <th>Supplier</th>
                                        <th>Barang</th>
                                        <th>Qty</th>
                                        <th>Total Harga</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if($recent->num_rows > 0): ?>
                                        <?php while($r = $recent->fetch_assoc()): ?>
                                        <tr>
                                            <td><span class="badge-spb"><?= htmlspecialchars($r['no_spb']) ?></span></td>
                                            <td><?= date('d M Y', strtotime($r['tanggal_spb'])) ?></td>
                                            <td><strong><?= htmlspecialchars($r['nama_supplier']) ?></strong></td>
                                            <td><?= htmlspecialchars($r['nama_barang']) ?></td>
                                            <td><?= $r['jumlah_beli'] ?> <?= htmlspecialchars($r['satuan']) ?></td>
                                            <td><strong style="color: var(--primary);">Rp <?= number_format($r['total_harga'], 0, ',', '.') ?></strong></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4" style="color: var(--text-muted);">
                                                <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                                Belum ada transaksi SPB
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

    </div><!-- /.page-container -->
</div><!-- /#page-content-wrapper -->

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Spending Chart (Bar with gradient)
const spendCtx = document.getElementById('spendingChart').getContext('2d');
const gradient = spendCtx.createLinearGradient(0, 0, 0, 300);
gradient.addColorStop(0, 'rgba(79, 70, 229, 0.8)');
gradient.addColorStop(1, 'rgba(79, 70, 229, 0.1)');

new Chart(spendCtx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($chart_labels) ?>,
        datasets: [{
            label: 'Pengeluaran (Rp)',
            data: <?= json_encode($chart_data) ?>,
            backgroundColor: gradient,
            borderColor: '#4f46e5',
            borderWidth: 2,
            borderRadius: 8,
            borderSkipped: false,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: '#1e293b',
                titleFont: { family: 'Inter', weight: '600' },
                bodyFont: { family: 'Inter' },
                padding: 12,
                cornerRadius: 10,
                callbacks: {
                    label: function(ctx) {
                        return 'Rp ' + ctx.parsed.y.toLocaleString('id-ID');
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                grid: { color: 'rgba(0,0,0,0.04)', drawBorder: false },
                ticks: {
                    font: { family: 'Inter', size: 11 },
                    color: '#94a3b8',
                    callback: function(val) { return 'Rp ' + (val/1000000).toFixed(1) + 'jt'; }
                }
            },
            x: {
                grid: { display: false },
                ticks: { font: { family: 'Inter', size: 11 }, color: '#94a3b8' }
            }
        }
    }
});

// Supplier Doughnut Chart
const supCtx = document.getElementById('supplierChart').getContext('2d');
new Chart(supCtx, {
    type: 'doughnut',
    data: {
        labels: <?= json_encode($sup_labels) ?>,
        datasets: [{
            data: <?= json_encode($sup_data) ?>,
            backgroundColor: ['#4f46e5', '#10b981', '#f59e0b', '#06b6d4', '#ef4444'],
            borderWidth: 0,
            hoverOffset: 8
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '65%',
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    font: { family: 'Inter', size: 11 },
                    padding: 12,
                    usePointStyle: true,
                    pointStyleWidth: 10
                }
            }
        }
    }
});
</script>

<?php require_once '../../includes/footer.php'; ?>
