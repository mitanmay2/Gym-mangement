<?php
/**
 * export.php — Export data as CSV
 * GET: ?type=members|payments|attendance
 */
require_once 'config.php';

// Override JSON header for CSV
header('Content-Type: text/csv; charset=utf-8');

$type = $_GET['type'] ?? 'members';
$db = getDB();

switch ($type) {
    case 'members':
        header('Content-Disposition: attachment; filename="gym_members_' . date('Y-m-d') . '.csv"');
        $stmt = $db->query("SELECT id, name, age, phone, plan, join_date, expiry_date, created_at FROM members ORDER BY id");
        $headers = ['ID', 'Name', 'Age', 'Phone', 'Plan', 'Join Date', 'Expiry Date', 'Created'];
        break;

    case 'payments':
        header('Content-Disposition: attachment; filename="gym_payments_' . date('Y-m-d') . '.csv"');
        $stmt = $db->query("SELECT p.id, m.name, p.amount, p.payment_date, p.note, p.created_at FROM payments p JOIN members m ON p.member_id = m.id ORDER BY p.id");
        $headers = ['ID', 'Member', 'Amount', 'Payment Date', 'Note', 'Created'];
        break;

    case 'attendance':
        header('Content-Disposition: attachment; filename="gym_attendance_' . date('Y-m-d') . '.csv"');
        $stmt = $db->query("SELECT a.id, m.name, a.date, a.status FROM attendance a JOIN members m ON a.member_id = m.id ORDER BY a.date DESC, m.name LIMIT 1000");
        $headers = ['ID', 'Member', 'Date', 'Status'];
        break;

    default:
        header('Content-Type: application/json');
        jsonResponse(['success' => false, 'message' => 'Invalid type. Use: members, payments, attendance'], 400);
}

$output = fopen('php://output', 'w');
// BOM for Excel
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
fputcsv($output, $headers);

while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
    fputcsv($output, $row);
}

fclose($output);
exit;
?>
