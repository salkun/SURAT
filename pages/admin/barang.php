<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../index.php");
    exit;
}
require_once '../../config/database.php';

// Proses Hapus
if(isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    $conn->query("DELETE FROM barang WHERE id_barang = $id");
    header("Location: barang.php?msg=deleted");
    exit;
}

// Proses Tambah/Edit
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_sup = (int) $_POST['id_supplier'];
    $kode   = $_POST['kode_barang'];
    $nama   = $_POST['nama_barang'];
    $satuan = $_POST['satuan'];
    $harga  = (float) $_POST['harga'];
    $stok   = (int) $_POST['stok'];
    
    if(!empty($_POST['id_barang'])) {
        $id = (int) $_POST['id_barang'];
        $stmt = $conn->prepare("UPDATE barang SET id_supplier=?, kode_barang=?, nama_barang=?, satuan=?, harga=?, stok=? WHERE id_barang=?");
        $stmt->bind_param("isssdii", $id_sup, $kode, $nama, $satuan, $harga, $stok, $id);
        $stmt->execute();
        header("Location: barang.php?msg=updated");
    } else {
        $stmt = $conn->prepare("INSERT INTO barang (id_supplier, kode_barang, nama_barang, satuan, harga, stok) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssdi", $id_sup, $kode, $nama, $satuan, $harga, $stok);
        $stmt->execute();
        header("Location: barang.php?msg=added");
    }
    exit;
}

$search = isset($_GET['search']) ? $_GET['search'] : '';
$where = $search ? "WHERE b.kode_barang LIKE '%".addslashes($search)."%' OR b.nama_barang LIKE '%".addslashes($search)."%' OR s.nama_supplier LIKE '%".addslashes($search)."%'" : "";
$barangs = $conn->query("SELECT b.*, s.nama_supplier FROM barang b LEFT JOIN supplier s ON b.id_supplier = s.id_supplier $where ORDER BY b.id_barang DESC");
$total_barang = $conn->query("SELECT COUNT(*) as t FROM barang")->fetch_assoc()['t'];

$suppliers = $conn->query("SELECT id_supplier, nama_supplier FROM supplier ORDER BY nama_supplier ASC");

$current_page = 'barang';
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div id="page-content-wrapper">
    <div class="top-navbar">
        <div class="top-navbar-left">
            <div>
                <h4>Data Barang</h4>
                <span class="breadcrumb-text"><i class="fas fa-home me-1"></i> Beranda / Data Barang</span>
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
        <?php if(isset($_GET['msg'])): ?>
        <div class="alert alert-success alert-dismissible fade show animate-fade-in-up" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <?php 
            if($_GET['msg'] == 'added') echo "Barang baru berhasil ditambahkan!";
            elseif($_GET['msg'] == 'updated') echo "Data barang berhasil diperbarui!";
            elseif($_GET['msg'] == 'deleted') echo "Data barang berhasil dihapus!";
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mb-4 animate-fade-in-up">
            <div class="page-header mb-0">
                <h2>Kelola Barang</h2>
                <p><?= $total_barang ?> barang terdaftar</p>
            </div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalBarang" onclick="resetForm()">
                <i class="fas fa-plus me-2"></i>Tambah Barang
            </button>
        </div>

        <div class="dash-card animate-fade-in-up animate-delay-1">
            <div class="dash-card-header">
                <h5><i class="fas fa-boxes-stacked me-2 text-warning"></i>Daftar Barang</h5>
                <form method="GET" class="d-flex gap-2" style="width: 300px;">
                    <div class="input-group">
                        <input type="text" class="form-control" name="search" placeholder="Cari kode/nama/supplier..." value="<?= htmlspecialchars($search) ?>" style="border-right: 1px solid var(--border-color);">
                        <button class="btn btn-outline-secondary" type="submit"><i class="fas fa-search"></i></button>
                    </div>
                </form>
            </div>
            <div class="dash-card-body p-0">
                <div class="table-responsive">
                    <table class="table table-modern mb-0">
                        <thead>
                            <tr>
                                <th style="width:60px;">#</th>
                                <th>Kode Barang</th>
                                <th>Nama Barang</th>
                                <th>Supplier</th>
                                <th class="text-end">Harga</th>
                                <th class="text-center">Stok & Satuan</th>
                                <th style="width:120px;" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($barangs->num_rows > 0): ?>
                                <?php $no=1; while($row = $barangs->fetch_assoc()): ?>
                                <tr>
                                    <td class="fw-bold" style="color: var(--text-muted);"><?= $no++ ?></td>
                                    <td><span class="badge-spb"><?= htmlspecialchars($row['kode_barang']) ?></span></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <div style="width:38px; height:38px; border-radius:10px; background: rgba(245,158,11,0.1); display:flex; align-items:center; justify-content:center; color: #f59e0b; font-size:0.9rem; flex-shrink:0;">
                                                <i class="fas fa-cube"></i>
                                            </div>
                                            <strong><?= htmlspecialchars($row['nama_barang']) ?></strong>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="text-muted"><i class="fas fa-truck me-2"></i><?= htmlspecialchars($row['nama_supplier']) ?></span>
                                    </td>
                                    <td class="text-end fw-semibold text-primary">
                                        Rp <?= number_format($row['harga'], 0, ',', '.') ?>
                                    </td>
                                    <td class="text-center">
                                        <div style="display:flex; flex-direction:column; align-items:center; gap:4px;">
                                            <span style="font-size:1.1rem; font-weight:700; color:var(--text-primary);"><?= number_format($row['stok']) ?></span>
                                            <span style="background: rgba(6,182,212,0.1); color: #06b6d4; padding: 2px 8px; border-radius: 4px; font-weight: 600; font-size: 0.75rem;">
                                                <?= htmlspecialchars($row['satuan']) ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-warning text-white me-1" style="border-radius:8px;"
                                            onclick="editBarang(<?= $row['id_barang'] ?>, <?= $row['id_supplier'] ?>, '<?= addslashes($row['kode_barang']) ?>', '<?= addslashes($row['nama_barang']) ?>', '<?= addslashes($row['satuan']) ?>', <?= $row['harga'] ?>, <?= $row['stok'] ?>)"
                                            data-bs-toggle="modal" data-bs-target="#modalBarang">
                                            <i class="fas fa-pen-to-square"></i>
                                        </button>
                                        <a href="barang.php?hapus=<?= $row['id_barang'] ?>" class="btn btn-sm btn-danger" style="border-radius:8px;"
                                            onclick="return confirm('Yakin ingin menghapus barang ini?')">
                                            <i class="fas fa-trash-can"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5" style="color: var(--text-muted);">
                                        <i class="fas fa-box-open fa-2x mb-2 d-block" style="opacity:0.3;"></i>
                                        <?= $search ? 'Tidak ditemukan hasil untuk "'.$search.'"' : 'Belum ada data barang' ?>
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

<!-- Modal -->
<div class="modal fade" id="modalBarang" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalTitle"><i class="fas fa-boxes-stacked me-2 text-primary"></i>Tambah Barang</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="">
          <div class="modal-body">
              <input type="hidden" name="id_barang" id="id_barang">
              <div class="mb-3">
                  <label class="form-label">Pilih Supplier</label>
                  <select name="id_supplier" id="id_supplier" class="form-select" required>
                      <option value="">— Pilih Supplier —</option>
                      <?php while($sup = $suppliers->fetch_assoc()): ?>
                      <option value="<?= $sup['id_supplier'] ?>"><?= htmlspecialchars($sup['nama_supplier']) ?></option>
                      <?php endwhile; ?>
                  </select>
              </div>
              <div class="mb-3">
                  <label class="form-label">Kode Barang</label>
                  <input type="text" name="kode_barang" id="kode_barang" class="form-control" required placeholder="Contoh: BRG-001">
              </div>
              <div class="mb-3">
                  <label class="form-label">Nama Barang</label>
                  <input type="text" name="nama_barang" id="nama_barang" class="form-control" required placeholder="Masukkan nama barang">
              </div>
              <div class="row">
                  <div class="col-md-6 mb-3">
                      <label class="form-label">Harga Satuan (Rp)</label>
                      <input type="number" step="1" min="0" name="harga" id="harga" class="form-control" required placeholder="0">
                  </div>
                  <div class="col-md-6 mb-3">
                      <label class="form-label">Stok Tersedia</label>
                      <input type="number" min="0" name="stok" id="stok" class="form-control" required placeholder="0">
                  </div>
              </div>
              <div class="mb-3">
                  <label class="form-label">Satuan</label>
                  <input type="text" name="satuan" id="satuan" class="form-control" required placeholder="Contoh: Rim, Sak, Pcs">
              </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-light" data-bs-dismiss="modal" style="border-radius:10px;">Batal</button>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan</button>
          </div>
      </form>
    </div>
  </div>
</div>

<script>
function editBarang(id, id_sup, kode, nama, satuan, harga, stok) {
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-pen-to-square me-2 text-warning"></i>Edit Barang';
    document.getElementById('id_barang').value = id;
    document.getElementById('id_supplier').value = id_sup;
    document.getElementById('kode_barang').value = kode;
    document.getElementById('nama_barang').value = nama;
    document.getElementById('satuan').value = satuan;
    document.getElementById('harga').value = harga;
    document.getElementById('stok').value = stok;
}

function resetForm() {
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-boxes-stacked me-2 text-primary"></i>Tambah Barang';
    document.getElementById('id_barang').value = '';
    document.getElementById('id_supplier').value = '';
    document.getElementById('kode_barang').value = '';
    document.getElementById('nama_barang').value = '';
    document.getElementById('satuan').value = '';
    document.getElementById('harga').value = '';
    document.getElementById('stok').value = '';
}

document.getElementById('modalBarang').addEventListener('hidden.bs.modal', resetForm);
</script>

<?php require_once '../../includes/footer.php'; ?>
