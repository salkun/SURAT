<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if(isset($_GET['id_supplier'])) {
    $id_supplier = (int) $_GET['id_supplier'];
    
    $stmt = $conn->prepare("SELECT id_barang, kode_barang, nama_barang, satuan, harga, stok FROM barang WHERE id_supplier = ? ORDER BY nama_barang ASC");
    $stmt->bind_param("i", $id_supplier);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $barangs = [];
    while($row = $result->fetch_assoc()) {
        $barangs[] = $row;
    }
    
    echo json_encode($barangs);
} else {
    echo json_encode(['error' => 'Parameter id_supplier tidak ditemukan']);
}
