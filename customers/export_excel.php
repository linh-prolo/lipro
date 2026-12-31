<?php
// Xuất danh sách khách hàng ra Excel (theo đúng bộ lọc đang chọn ở trang danh sách, không phân trang)
require_once '../config/database.php';
checkLogin();

if (function_exists('isSupplier') && isSupplier()) {
    header('Location: ' . (defined('APP_BASE') ? APP_BASE : '/lipro') . '/shipments/index.php?error=no_permission');
    exit();
}

require_once '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

$conn = getDBConnection();

$search        = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

$where  = [];
$params = [];
$types  = '';
if ($search !== '') {
    $like = '%' . $search . '%';
    $where[] = "(company_name LIKE ? OR short_name LIKE ? OR tax_code LIKE ? OR contact_person LIKE ?)";
    array_push($params, $like, $like, $like, $like);
    $types .= 'ssss';
}
if (in_array($status_filter, ['active', 'inactive'], true)) {
    $where[] = "status = ?";
    $params[] = $status_filter;
    $types   .= 's';
}
$sql = "SELECT short_name, company_name, tax_code, address, contact_person, phone, email, status, created_at
        FROM customers" . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY company_name ASC";
$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Khach hang');

$headers = ['STT', 'Tên viết tắt', 'Tên công ty', 'Mã số thuế', 'Địa chỉ', 'Người liên hệ', 'Số điện thoại', 'Email', 'Trạng thái', 'Ngày tạo'];
foreach ($headers as $i => $h) {
    $sheet->setCellValue(Coordinate::stringFromColumnIndex($i + 1) . '1', $h);
}

$r = 2;
foreach ($rows as $n => $row) {
    $vals = [
        $n + 1,
        $row['short_name'],
        $row['company_name'],
        $row['tax_code'],
        $row['address'],
        $row['contact_person'],
        $row['phone'],
        $row['email'],
        $row['status'] === 'active' ? 'Hoạt động' : 'Ngừng hoạt động',
        $row['created_at'] ? date('d/m/Y', strtotime($row['created_at'])) : '',
    ];
    foreach ($vals as $i => $v) {
        // Ghi mọi ô dạng văn bản để giữ số 0 đầu của MST/số điện thoại
        $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($i + 1) . $r, (string)$v, DataType::TYPE_STRING);
    }
    $r++;
}
$last = max(1, $r - 1);

$sheet->getStyle("A1:J1")->applyFromArray([
    'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0D6EFD']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
]);
$sheet->getStyle("A1:J$last")->applyFromArray([
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CCCCCC']]],
]);
$sheet->getStyle("A2:J$last")->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);
$sheet->getStyle("A2:A$last")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

foreach (['A' => 6, 'B' => 20, 'C' => 45, 'D' => 16, 'E' => 50, 'F' => 22, 'G' => 16, 'H' => 45, 'I' => 16, 'J' => 12] as $col => $w) {
    $sheet->getColumnDimension($col)->setWidth($w);
}
$sheet->freezePane('A2');
$sheet->setAutoFilter("A1:J$last");

$filename = 'Khach-hang-' . date('Ymd-His') . '.xlsx';
while (ob_get_level() > 0) { ob_end_clean(); }
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
