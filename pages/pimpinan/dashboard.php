<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'pimpinan') {
    header('Location: ../../login.php');
    exit;
}
require_once '../../config/database.php';

// --- Data Queries ---
$totalBarang    = $conn->query("SELECT COUNT(*) AS total FROM barang")->fetch_assoc()['total'];
$totalSupplier  = $conn->query("SELECT COUNT(*) AS total FROM supplier")->fetch_assoc()['total'];
$totalSPB       = $conn->query("SELECT COUNT(*) AS total FROM transaksi_spb")->fetch_assoc()['total'];
$totalPengeluaran = $conn->query("SELECT COALESCE(SUM(total_harga),0) AS total FROM transaksi_spb")->fetch_assoc()['total'];

// Last 5 transactions
$recentTrx = $conn->query("
    SELECT t.no_spb, t.tanggal_spb, s.nama_supplier, b.nama_barang, t.total_harga
    FROM transaksi_spb t
    JOIN supplier s ON t.id_supplier = s.id_supplier
    JOIN barang b   ON t.id_barang  = b.id_barang
    ORDER BY t.tanggal_spb DESC, t.id_spb DESC
    LIMIT 5
");

// Last 3 transactions for activity timeline
$activityTrx = $conn->query("
    SELECT t.no_spb, t.tanggal_spb, s.nama_supplier, t.total_harga
    FROM transaksi_spb t
    JOIN supplier s ON t.id_supplier = s.id_supplier
    ORDER BY t.tanggal_spb DESC, t.id_spb DESC
    LIMIT 3
");

// Monthly spending – last 6 months
$chartData = $conn->query("
    SELECT DATE_FORMAT(tanggal_spb, '%Y-%m') AS bulan,
           SUM(total_harga) AS total
    FROM transaksi_spb
    WHERE tanggal_spb >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(tanggal_spb, '%Y-%m')
    ORDER BY bulan ASC
");
$chartLabels = [];
$chartValues = [];
while ($row = $chartData->fetch_assoc()) {
    $dt = DateTime::createFromFormat('Y-m', $row['bulan']);
    $chartLabels[] = $dt ? $dt->format('M Y') : $row['bulan'];
    $chartValues[] = (float) $row['total'];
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
            <h4><i class="fas fa-tachometer-alt me-2"></i>Dashboard Pimpinan</h4>
            <span class="breadcrumb-text">Beranda / Dashboard</span>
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

        <!-- Welcome Banner -->
        <div class="welcome-banner animate-fade-in-up">
            <h3>👋 Selamat Datang, <?= ucfirst($_SESSION['username']) ?>!</h3>
            <p>Berikut ringkasan data pembelian barang KOPKANUS SPB terkini.</p>
            <p class="welcome-date">
                <i class="fas fa-calendar-alt me-1"></i>
                <?= strftime('%A') ?>, <?= date('d F Y') ?> &mdash;
                <i class="fas fa-clock me-1"></i>
                <span id="liveClock"><?= date('H:i:s') ?></span>
            </p>
        </div>

        <!-- Stat Cards Row -->
        <div class="row g-4 mb-4">
            <!-- Total Barang -->
            <div class="col-xl-3 col-md-6 animate-fade-in-up animate-delay-1">
                <div class="stat-card stat-primary">
                    <div class="stat-card-header">
                        <div>
                            <div class="stat-card-label">Total Barang</div>
                            <div class="stat-card-value"><?= number_format($totalBarang) ?></div>
                            <div class="stat-card-sub">Item terdaftar</div>
                        </div>
                        <div class="stat-card-icon icon-primary">
                            <i class="fas fa-boxes"></i>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Total Supplier -->
            <div class="col-xl-3 col-md-6 animate-fade-in-up animate-delay-2">
                <div class="stat-card stat-success">
                    <div class="stat-card-header">
                        <div>
                            <div class="stat-card-label">Total Supplier</div>
                            <div class="stat-card-value"><?= number_format($totalSupplier) ?></div>
                            <div class="stat-card-sub">Supplier aktif</div>
                        </div>
                        <div class="stat-card-icon icon-success">
                            <i class="fas fa-truck"></i>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Total SPB -->
            <div class="col-xl-3 col-md-6 animate-fade-in-up animate-delay-3">
                <div class="stat-card stat-warning">
                    <div class="stat-card-header">
                        <div>
                            <div class="stat-card-label">Total SPB Diterbitkan</div>
                            <div class="stat-card-value"><?= number_format($totalSPB) ?></div>
                            <div class="stat-card-sub">Surat pembelian</div>
                        </div>
                        <div class="stat-card-icon icon-warning">
                            <i class="fas fa-file-invoice"></i>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Total Pengeluaran -->
            <div class="col-xl-3 col-md-6 animate-fade-in-up animate-delay-4">
                <div class="stat-card stat-info">
                    <div class="stat-card-header">
                        <div>
                            <div class="stat-card-label">Total Pengeluaran</div>
                            <div class="stat-card-value">Rp <?= number_format($totalPengeluaran, 0, ',', '.') ?></div>
                            <div class="stat-card-sub">Seluruh transaksi</div>
                        </div>
                        <div class="stat-card-icon icon-info">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Chart Row -->
        <div class="row g-4 mb-4">
            <div class="col-12 animate-fade-in-up animate-delay-2">
                <div class="dash-card">
                    <div class="dash-card-header">
                        <h5><i class="fas fa-chart-bar me-2 text-primary"></i>Pengeluaran 6 Bulan Terakhir</h5>
                    </div>
                    <div class="dash-card-body">
                        <div class="chart-container">
                            <canvas id="spendingChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Transactions & Quick Summary -->
        <div class="row g-4 mb-4">
            <!-- Recent Transactions -->
            <div class="col-lg-8 animate-fade-in-up animate-delay-3">
                <div class="dash-card">
                    <div class="dash-card-header">
                        <h5><i class="fas fa-receipt me-2 text-primary"></i>Transaksi SPB Terbaru</h5>
                        <a href="riwayat.php" class="btn btn-sm btn-outline-secondary">Lihat Semua</a>
                    </div>
                    <div class="dash-card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-modern mb-0">
                                <thead>
                                    <tr>
                                        <th>No SPB</th>
                                        <th>Tanggal</th>
                                        <th>Supplier</th>
                                        <th>Barang</th>
                                        <th class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($recentTrx && $recentTrx->num_rows > 0): ?>
                                        <?php while ($trx = $recentTrx->fetch_assoc()): ?>
                                        <tr>
                                            <td><span class="badge-spb"><?= htmlspecialchars($trx['no_spb']) ?></span></td>
                                            <td><?= date('d M Y', strtotime($trx['tanggal_spb'])) ?></td>
                                            <td><?= htmlspecialchars($trx['nama_supplier']) ?></td>
                                            <td><?= htmlspecialchars($trx['nama_barang']) ?></td>
                                            <td class="text-end fw-semibold">Rp <?= number_format($trx['total_harga'], 0, ',', '.') ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">
                                                <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                                Belum ada transaksi
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Summary / Activity Timeline -->
            <div class="col-lg-4 animate-fade-in-up animate-delay-4">
                <div class="dash-card">
                    <div class="dash-card-header">
                        <h5><i class="fas fa-bolt me-2 text-warning"></i>Ringkasan Cepat</h5>
                    </div>
                    <div class="dash-card-body">
                        <?php
                        $dotClasses = ['dot-primary', 'dot-success', 'dot-warning'];
                        $idx = 0;
                        if ($activityTrx && $activityTrx->num_rows > 0):
                            while ($act = $activityTrx->fetch_assoc()):
                        ?>
                        <div class="activity-item">
                            <div class="activity-dot <?= $dotClasses[$idx % 3] ?>"></div>
                            <div class="activity-content">
                                <div class="activity-text">
                                    SPB <strong><?= htmlspecialchars($act['no_spb']) ?></strong> &mdash;
                                    <?= htmlspecialchars($act['nama_supplier']) ?>
                                </div>
                                <div class="activity-time">
                                    <i class="fas fa-calendar-day me-1"></i><?= date('d M Y', strtotime($act['tanggal_spb'])) ?>
                                    &middot; Rp <?= number_format($act['total_harga'], 0, ',', '.') ?>
                                </div>
                            </div>
                        </div>
                        <?php $idx++; endwhile; else: ?>
                        <p class="text-muted text-center mb-0">Belum ada aktivitas.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    </div><!-- /.page-container -->
</div><!-- /#page-content-wrapper -->

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// Live clock
function updateClock() {
    const now = new Date();
    const h = String(now.getHours()).padStart(2,'0');
    const m = String(now.getMinutes()).padStart(2,'0');
    const s = String(now.getSeconds()).padStart(2,'0');
    document.getElementById('liveClock').textContent = h + ':' + m + ':' + s;
}
setInterval(updateClock, 1000);

// Spending Chart
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('spendingChart').getContext('2d');

    const gradient = ctx.createLinearGradient(0, 0, 0, 300);
    gradient.addColorStop(0, 'rgba(79, 70, 229, 0.35)');
    gradient.addColorStop(1, 'rgba(79, 70, 229, 0.02)');

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [{
                label: 'Total Pengeluaran (Rp)',
                data: <?= json_encode($chartValues) ?>,
                backgroundColor: gradient,
                borderColor: '#4f46e5',
                borderWidth: 2,
                borderRadius: 8,
                borderSkipped: false,
                barPercentage: 0.55,
                categoryPercentage: 0.7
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
                        label: function(context) {
                            return 'Rp ' + new Intl.NumberFormat('id-ID').format(context.parsed.y);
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
                        callback: function(value) {
                            return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
                        }
                    }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { family: 'Inter', size: 11, weight: '500' } }
                }
            }
        }
    });
});
</script>

<?php require_once '../../includes/footer.php'; ?>
