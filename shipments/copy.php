<?php
// Sao chép lô hàng: giữ khách hàng, shipper/cnee, tuyến, NCC và các dòng chi phí/doanh thu.
// KHÔNG sao chép: MAWB/HAWB, tờ khai, số kiện, GW/CW, ngày đến, hóa đơn, thanh toán, trạng thái khóa.
require_once '../config/database.php';
checkLogin();
requirePost();

$conn = getDBConnection();
$src  = intval($_GET['id'] ?? 0);
if ($src <= 0) { header('Location: index.php'); exit; }

$stmt = $conn->prepare("SELECT * FROM shipments WHERE id = ? AND deleted_at IS NULL");
$stmt->bind_param('i', $src);
$stmt->execute();
$s = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$s) { header('Location: index.php'); exit; }

// Chỉ copy các cột có thật trong bảng (an toàn nếu DB khác nhau giữa máy local và hosting)
function copy_cols($conn, $table, $wanted) {
    $res = $conn->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" . $conn->real_escape_string($table) . "'");
    $have = array_column($res->fetch_all(MYSQLI_ASSOC), 'COLUMN_NAME');
    return array_values(array_intersect($wanted, $have));
}

$conn->begin_transaction();
try {
    $job_no = generateJobNo($conn);
    $notes  = trim(($s['notes'] ?? '') . "\n[Sao chép từ " . $s['job_no'] . "]");
    $uid    = intval($_SESSION['user_id']);

    $ins = $conn->prepare("INSERT INTO shipments
        (job_no, customer_id, shipper, cnee, vessel_flight, pol, pod, warehouse,
         status, notes, is_locked, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, 'no', ?)");
    $ins->bind_param('sisssssssi', $job_no, $s['customer_id'], $s['shipper'], $s['cnee'],
        $s['vessel_flight'], $s['pol'], $s['pod'], $s['warehouse'], $notes, $uid);
    $ins->execute();
    $new = $conn->insert_id;
    $ins->close();

    $conn->query("INSERT INTO shipment_suppliers (shipment_id, supplier_id)
                  SELECT $new, supplier_id FROM shipment_suppliers WHERE shipment_id = $src");

    $sc = copy_cols($conn, 'shipment_sells', ['cost_code_id','description','quantity','unit_price','vat','is_pob','total_amount','notes']);
    if ($sc) {
        $l = implode(',', $sc);
        $conn->query("INSERT INTO shipment_sells (shipment_id, $l, created_by) SELECT $new, $l, $uid FROM shipment_sells WHERE shipment_id = $src");
    }
    $cc = copy_cols($conn, 'shipment_costs', ['cost_code_id','description','quantity','unit_price','vat','total_amount','supplier_id','notes']);
    if ($cc) {
        $l = implode(',', $cc);
        $conn->query("INSERT INTO shipment_costs (shipment_id, $l, created_by) SELECT $new, $l, $uid FROM shipment_costs WHERE shipment_id = $src");
    }

    $conn->commit();
    logActivity($conn, 'create', 'shipments', 'Sao chép lô ' . $s['job_no'] . ' → ' . $job_no);
    header('Location: edit.php?id=' . $new);
    exit;
} catch (Throwable $e) {
    $conn->rollback();
    error_log('copy shipment: ' . $e->getMessage());
    die('Không sao chép được lô hàng. Vui lòng thử lại.');
}
