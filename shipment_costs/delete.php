<?php
require_once '../config/database.php';
checkLogin();
requirePost();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$shipment_id = isset($_GET['shipment_id']) ? intval($_GET['shipment_id']) : 0;

if ($id == 0 || $shipment_id == 0) {
    header("Location: ../shipments/index.php");
    exit();
}

$conn = getDBConnection();

denyIfShipmentLocked($conn, $shipment_id);

// Chỉ xóa dòng chi phí thuộc đúng lô hàng
$stmt = $conn->prepare("DELETE FROM shipment_costs WHERE id = ? AND shipment_id = ?");
$stmt->bind_param("ii", $id, $shipment_id);

if ($stmt->execute()) {
    header("Location: manage.php?shipment_id=$shipment_id&success=deleted");
} else {
    header("Location: manage.php?shipment_id=$shipment_id&error=delete_failed");
}

$stmt->close();
$conn->close();
exit();
?>