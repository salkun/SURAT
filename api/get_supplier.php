<?php
session_start();
if(!isset($_SESSION['user_id'])) exit;
require_once '../config/database.php';

if(isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM supplier WHERE id_supplier = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if($row = $result->fetch_assoc()) {
        echo json_encode($row);
    } else {
        echo json_encode(['error' => 'Not found']);
    }
}
?>
