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
    $conn->query("DELETE FROM supplier WHERE id_supplier = $id");
    header("Location: supplier.php?msg=deleted");
    exit;
}

// Proses Tambah/Edit
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama   = $_POST['nama_supplier'];
    $alamat = $_POST['alamat'];
    $telp   = $_POST['no_telp'];
    
    if(!empty($_POST['id_supplier'])) {
        $id = (int) $_POST['id_supplier'];
        $stmt = $conn->prepare("UPDATE supplier SET nama_supplier=?, alamat=?, no_telp=? WHERE id_supplier=?");
        $stmt->bind_param("sssi", $nama, $alamat, $telp, $id);
        $stmt->execute();
        header("Location: supplier.php?msg=updated");
    } else {
        $stmt = $conn->prepare("INSERT INTO supplier (nama_supplier, alamat, no_telp) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $nama, $alamat, $telp);
        $stmt->execute();
        header("Location: supplier.php?msg=added");
    }
    exit;
}

$search = isset($_GET['search']) ? $_GET['search'] : '';
$where = $search ? "WHERE nama_supplier LIKE '%".addslashes($search)."%' OR alamat LIKE '%".addslashes($search)."%'" : "";
$suppliers = $conn->query("SELECT * FROM supplier $where ORDER BY id_supplier DESC");
$total_supplier = $conn->query("SELECT COUNT(*) as t FROM supplier")->fetch_assoc()['t'];

$current_page = 'supplier';
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div id="page-content-wrapper">
    <!-- Top Navbar -->
    <div class="top-navbar">
        <div class="top-navbar-left">
            <div>
                <h4>Data Supplier</h4>
                <span class="breadcrumb-text"><i class="fas fa-home me-1"></i> Beranda / Data Supplier</span>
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
        <!-- Success Messages -->
        <?php if(isset($_GET['msg'])): ?>
        <div class="alert alert-success alert-dismissible fade show animate-fade-in-up" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <?php 
            if($_GET['msg'] == 'added') echo "Supplier baru berhasil ditambahkan!";
            elseif($_GET['msg'] == 'updated') echo "Data supplier berhasil diperbarui!";
            elseif($_GET['msg'] == 'deleted') echo "Data supplier berhasil dihapus!";
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Header Row -->
        <div class="d-flex justify-content-between align-items-center mb-4 animate-fade-in-up">
            <div class="page-header mb-0">
                <h2>Kelola Supplier</h2>
                <p><?= $total_supplier ?> supplier terdaftar</p>
            </div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalSupplier" onclick="resetForm()">
                <i class="fas fa-plus me-2"></i>Tambah Supplier
            </button>
        </div>

        <!-- Search & Table Card -->
        <div class="dash-card animate-fade-in-up animate-delay-1">
            <div class="dash-card-header">
                <h5><i class="fas fa-truck me-2 text-success"></i>Daftar Supplier</h5>
                <form method="GET" class="d-flex gap-2" style="width: 300px;">
                    <div class="input-group">
                        <input type="text" class="form-control" name="search" placeholder="Cari supplier..." value="<?= htmlspecialchars($search) ?>" style="border-right: 1px solid var(--border-color);">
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
                                <th>Nama Supplier</th>
                                <th>Alamat</th>
                                <th>No. Telepon</th>
                                <th style="width:120px;" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($suppliers->num_rows > 0): ?>
                                <?php $no=1; while($row = $suppliers->fetch_assoc()): ?>
                                <tr>
                                    <td class="fw-bold" style="color: var(--text-muted);"><?= $no++ ?></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <div style="width:38px; height:38px; border-radius:10px; background: rgba(16,185,129,0.1); display:flex; align-items:center; justify-content:center; color: #10b981; font-weight:700; font-size:0.8rem; flex-shrink:0;">
                                                <?= strtoupper(substr($row['nama_supplier'], 0, 2)) ?>
                                            </div>
                                            <strong><?= htmlspecialchars($row['nama_supplier']) ?></strong>
                                        </div>
                                    </td>
                                    <td style="color: var(--text-secondary);"><?= htmlspecialchars($row['alamat']) ?></td>
                                    <td><i class="fas fa-phone-alt me-1" style="font-size:0.7rem; color: var(--text-muted);"></i> <?= htmlspecialchars($row['no_telp']) ?></td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-warning text-white me-1" style="border-radius:8px;"
                                            onclick="editSupplier(<?= $row['id_supplier'] ?>, '<?= addslashes($row['nama_supplier']) ?>', '<?= addslashes($row['alamat']) ?>', '<?= addslashes($row['no_telp']) ?>')"
                                            data-bs-toggle="modal" data-bs-target="#modalSupplier">
                                            <i class="fas fa-pen-to-square"></i>
                                        </button>
                                        <a href="supplier.php?hapus=<?= $row['id_supplier'] ?>" class="btn btn-sm btn-danger" style="border-radius:8px;"
                                            onclick="return confirm('Yakin ingin menghapus supplier ini?')">
                                            <i class="fas fa-trash-can"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5" style="color: var(--text-muted);">
                                        <i class="fas fa-truck fa-2x mb-2 d-block" style="opacity:0.3;"></i>
                                        <?= $search ? 'Tidak ditemukan hasil untuk "'.$search.'"' : 'Belum ada data supplier' ?>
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

<!-- Modal Tambah/Edit Supplier -->
<div class="modal fade" id="modalSupplier" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalTitle"><i class="fas fa-truck me-2 text-primary"></i>Tambah Supplier</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="">
          <div class="modal-body">
              <input type="hidden" name="id_supplier" id="id_supplier">
              <div class="mb-3">
                  <label class="form-label">Nama Supplier</label>
                  <input type="text" name="nama_supplier" id="nama_supplier" class="form-control" required placeholder="Masukkan nama supplier">
              </div>
              <div class="mb-3">
                  <label class="form-label">Alamat</label>
                  <textarea name="alamat" id="alamat" class="form-control" rows="3" required placeholder="Masukkan alamat lengkap"></textarea>
              </div>
              <div class="mb-3">
                  <label class="form-label">No. Telepon</label>
                  <input type="text" name="no_telp" id="no_telp" class="form-control" required placeholder="Contoh: 08123456789">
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
function editSupplier(id, nama, alamat, telp) {
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-pen-to-square me-2 text-warning"></i>Edit Supplier';
    document.getElementById('id_supplier').value = id;
    document.getElementById('nama_supplier').value = nama;
    document.getElementById('alamat').value = alamat;
    document.getElementById('no_telp').value = telp;
}

function resetForm() {
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-truck me-2 text-primary"></i>Tambah Supplier';
    document.getElementById('id_supplier').value = '';
    document.getElementById('nama_supplier').value = '';
    document.getElementById('alamat').value = '';
    document.getElementById('no_telp').value = '';
}

document.getElementById('modalSupplier').addEventListener('hidden.bs.modal', resetForm);
</script>

<?php require_once '../../includes/footer.php'; ?>
