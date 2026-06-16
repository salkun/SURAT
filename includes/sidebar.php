<?php
// Determine active page from $current_page variable set before including this file
$active = isset($current_page) ? $current_page : '';
?>
<!-- Sidebar -->
<nav class="sidebar" id="sidebar-wrapper">
    <div class="sidebar-heading">
        <a href="#" class="sidebar-brand">
            <div class="sidebar-brand-icon">
                <i class="fas fa-file-invoice-dollar"></i>
            </div>
            <div>
                <div class="sidebar-brand-text">SPB KOPKANUS</div>
                <div class="sidebar-brand-sub">Sistem Pembelian Barang</div>
            </div>
        </a>
    </div>

    <div class="sidebar-menu">
        <?php if($_SESSION['role'] == 'admin'): ?>
            <span class="sidebar-menu-label">Menu Utama</span>
            <div class="list-group list-group-flush">
                <a href="dashboard.php" class="list-group-item list-group-item-action <?= $active == 'dashboard' ? 'active' : '' ?>">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="supplier.php" class="list-group-item list-group-item-action <?= $active == 'supplier' ? 'active' : '' ?>">
                    <i class="fas fa-truck"></i> Data Supplier
                </a>
                <a href="barang.php" class="list-group-item list-group-item-action <?= $active == 'barang' ? 'active' : '' ?>">
                    <i class="fas fa-boxes-stacked"></i> Data Barang
                </a>
            </div>

            <span class="sidebar-menu-label">Transaksi</span>
            <div class="list-group list-group-flush">
                <a href="transaksi.php" class="list-group-item list-group-item-action <?= $active == 'transaksi' ? 'active' : '' ?>">
                    <i class="fas fa-cart-shopping"></i> Input SPB
                </a>
                <a href="laporan.php" class="list-group-item list-group-item-action <?= $active == 'laporan' ? 'active' : '' ?>">
                    <i class="fas fa-chart-bar"></i> Laporan
                </a>
            </div>

        <?php elseif($_SESSION['role'] == 'pimpinan'): ?>
            <span class="sidebar-menu-label">Menu Utama</span>
            <div class="list-group list-group-flush">
                <a href="dashboard.php" class="list-group-item list-group-item-action <?= $active == 'dashboard' ? 'active' : '' ?>">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="riwayat.php" class="list-group-item list-group-item-action <?= $active == 'riwayat' ? 'active' : '' ?>">
                    <i class="fas fa-clock-rotate-left"></i> Riwayat Transaksi
                </a>
                <a href="laporan.php" class="list-group-item list-group-item-action <?= $active == 'laporan' ? 'active' : '' ?>">
                    <i class="fas fa-chart-bar"></i> Laporan
                </a>
            </div>
        <?php endif; ?>

        <span class="sidebar-menu-label">Akun</span>
        <div class="list-group list-group-flush">
            <a href="../../logout.php" class="list-group-item list-group-item-action text-danger">
                <i class="fas fa-right-from-bracket"></i> Keluar
            </a>
        </div>
    </div>
</nav>
<!-- /#sidebar-wrapper -->
