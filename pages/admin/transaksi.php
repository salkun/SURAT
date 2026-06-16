<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../index.php");
    exit;
}
require_once '../../config/database.php';

// Proses Simpan Transaksi
$success = '';
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_supplier = (int) $_POST['id_supplier'];
    $id_barang   = (int) $_POST['id_barang'];
    $tanggal_spb = $_POST['tanggal_spb'];
    $harga_satuan = (float) $_POST['harga_satuan'];
    $jumlah_beli  = (int) $_POST['jumlah_beli'];
    $total_harga  = $harga_satuan * $jumlah_beli;
    $keterangan   = $_POST['keterangan'];
    
    // Generate no_spb: SPB/YYYY/MM/NNN
    $tahun_bulan = date('Y/m', strtotime($tanggal_spb));
    $prefix = "SPB/" . $tahun_bulan . "/";
    $q_last = $conn->query("SELECT no_spb FROM transaksi_spb WHERE no_spb LIKE '$prefix%' ORDER BY id_spb DESC LIMIT 1");
    if($q_last->num_rows > 0) {
        $last_no  = $q_last->fetch_assoc()['no_spb'];
        $last_num = (int) substr($last_no, -3);
        $new_num  = str_pad($last_num + 1, 3, '0', STR_PAD_LEFT);
    } else {
        $new_num = "001";
    }
    $no_spb = $prefix . $new_num;

    $stmt = $conn->prepare("INSERT INTO transaksi_spb (no_spb, tanggal_spb, id_supplier, id_barang, harga_satuan, jumlah_beli, total_harga, keterangan) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssiidiis", $no_spb, $tanggal_spb, $id_supplier, $id_barang, $harga_satuan, $jumlah_beli, $total_harga, $keterangan);
    $stmt->execute();
    
    $success = $no_spb;
}

$suppliers = $conn->query("SELECT * FROM supplier ORDER BY nama_supplier ASC");

$current_page = 'transaksi';
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div id="page-content-wrapper">
    <div class="top-navbar">
        <div class="top-navbar-left">
            <div>
                <h4>Input Transaksi SPB</h4>
                <span class="breadcrumb-text"><i class="fas fa-home me-1"></i> Beranda / Transaksi / Input SPB</span>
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
        <?php if($success): ?>
        <div class="alert alert-success alert-dismissible fade show animate-fade-in-up" role="alert">
            <div class="d-flex align-items-center gap-3">
                <div style="width:48px; height:48px; border-radius:12px; background: rgba(16,185,129,0.15); display:flex; align-items:center; justify-content:center;">
                    <i class="fas fa-check-circle fa-lg text-success"></i>
                </div>
                <div>
                    <strong>Transaksi Berhasil Disimpan!</strong><br>
                    <span style="font-size:0.85rem;">Nomor SPB: <span class="badge-spb"><?= $success ?></span></span>
                </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <div class="page-header animate-fade-in-up">
            <h2><i class="fas fa-cart-shopping me-2 text-primary"></i>Formulir Pengajuan SPB</h2>
            <p>Lengkapi data di bawah untuk membuat Surat Pembelian Barang baru.</p>
        </div>

        <form method="POST" action="">
            <!-- Tanggal -->
            <div class="dash-card mb-4 animate-fade-in-up animate-delay-1">
                <div class="dash-card-header">
                    <h5><i class="fas fa-calendar-days me-2 text-info"></i>Informasi SPB</h5>
                </div>
                <div class="dash-card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <label class="form-label">Tanggal SPB</label>
                            <input type="date" name="tanggal_spb" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Keterangan / Catatan</label>
                            <input type="text" name="keterangan" class="form-control" placeholder="Opsional — tambahkan catatan jika diperlukan">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Data Supplier -->
            <div class="dash-card mb-4 animate-fade-in-up animate-delay-2">
                <div class="dash-card-header">
                    <h5><i class="fas fa-truck me-2 text-success"></i>Data Supplier</h5>
                </div>
                <div class="dash-card-body">
                    <div class="row">
                        <div class="col-md-5 mb-3">
                            <label class="form-label">Pilih Supplier</label>
                            <select name="id_supplier" id="id_supplier" class="form-select" required>
                                <option value="">— Pilih Supplier —</option>
                                <?php while($s = $suppliers->fetch_assoc()): ?>
                                <option value="<?= $s['id_supplier'] ?>"><?= htmlspecialchars($s['nama_supplier']) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Alamat</label>
                            <input type="text" id="alamat_supplier" class="form-control" readonly placeholder="Otomatis terisi">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">No. Telepon</label>
                            <input type="text" id="telp_supplier" class="form-control" readonly placeholder="Otomatis terisi">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Data Barang -->
            <div class="dash-card mb-4 animate-fade-in-up animate-delay-3">
                <div class="dash-card-header">
                    <h5><i class="fas fa-boxes-stacked me-2 text-warning"></i>Data Barang & Perhitungan</h5>
                </div>
                <div class="dash-card-body">
                    <div class="row mb-3">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Pilih Barang</label>
                            <select name="id_barang" id="id_barang" class="form-select" required disabled>
                                <option value="">— Pilih Supplier Terlebih Dahulu —</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Nama Barang</label>
                            <input type="text" id="nama_barang_display" class="form-control" readonly placeholder="Otomatis terisi">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Satuan</label>
                            <input type="text" id="satuan_display" class="form-control" readonly placeholder="Otomatis terisi">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Harga Satuan (Rp)</label>
                            <input type="number" step="1" min="0" name="harga_satuan" id="harga_satuan" class="form-control" required placeholder="0" oninput="calculateTotal()">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Jumlah Beli</label>
                            <input type="number" min="1" name="jumlah_beli" id="jumlah_beli" class="form-control" required placeholder="0" oninput="calculateTotal()">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Total Harga</label>
                            <div style="background: rgba(79,70,229,0.06); border: 2px solid var(--primary-light); border-radius: 10px; padding: 10px 16px; font-size: 1.1rem; font-weight: 800; color: var(--primary); min-height: 46px; display: flex; align-items: center;">
                                <span id="total_display">Rp 0</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Submit -->
            <div class="d-flex gap-3 animate-fade-in-up animate-delay-4">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-paper-plane me-2"></i>Simpan Transaksi SPB
                </button>
                <a href="dashboard.php" class="btn btn-light btn-lg" style="border-radius:10px; border: 1px solid var(--border-color);">
                    <i class="fas fa-times me-1"></i> Batal
                </a>
            </div>
        </form>

    </div>
</div>

<script>
// Auto-fill Supplier & Load Barang
document.getElementById('id_supplier').addEventListener('change', function() {
    var id = this.value;
    var barangSelect = document.getElementById('id_barang');
    
    // Reset barang
    barangSelect.innerHTML = '<option value="">— Loading... —</option>';
    document.getElementById('nama_barang_display').value = '';
    document.getElementById('satuan_display').value = '';
    
    if(id) {
        // Fetch Supplier Info
        fetch('../../api/get_supplier.php?id=' + id)
        .then(r => r.json())
        .then(data => {
            if(!data.error) {
                document.getElementById('alamat_supplier').value = data.alamat;
                document.getElementById('telp_supplier').value = data.no_telp;
            }
        });
        
        // Fetch Barang list for this Supplier
        fetch('../../api/get_barang_by_supplier.php?id_supplier=' + id)
        .then(r => r.json())
        .then(data => {
            if(data.length > 0) {
                barangSelect.disabled = false;
                barangSelect.innerHTML = '<option value="">— Pilih Barang —</option>';
                data.forEach(b => {
                    var opt = document.createElement('option');
                    opt.value = b.id_barang;
                    opt.textContent = b.kode_barang + ' — ' + b.nama_barang;
                    barangSelect.appendChild(opt);
                });
            } else {
                barangSelect.innerHTML = '<option value="">— Belum ada barang —</option>';
                barangSelect.disabled = true;
            }
        });
    } else {
        document.getElementById('alamat_supplier').value = '';
        document.getElementById('telp_supplier').value = '';
        barangSelect.innerHTML = '<option value="">— Pilih Supplier Terlebih Dahulu —</option>';
        barangSelect.disabled = true;
    }
});

// Auto-fill Barang
document.getElementById('id_barang').addEventListener('change', function() {
    var id = this.value;
    if(id) {
        fetch('../../api/get_barang.php?id=' + id)
        .then(r => r.json())
        .then(data => {
            if(!data.error) {
                document.getElementById('nama_barang_display').value = data.nama_barang;
                document.getElementById('satuan_display').value = data.satuan;
                document.getElementById('harga_satuan').value = data.harga;
                calculateTotal(); // Trigger total calculation
            }
        });
    } else {
        document.getElementById('nama_barang_display').value = '';
        document.getElementById('satuan_display').value = '';
        document.getElementById('harga_satuan').value = '';
        calculateTotal();
    }
});

// Auto-calculate
function calculateTotal() {
    var harga  = parseFloat(document.getElementById('harga_satuan').value) || 0;
    var jumlah = parseInt(document.getElementById('jumlah_beli').value) || 0;
    var total  = harga * jumlah;
    document.getElementById('total_display').textContent = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(total);
}
</script>

<?php require_once '../../includes/footer.php'; ?>
