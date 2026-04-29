<?php
/**
 * attendance.php — Mark and fetch attendance
 * POST: { member_id, date, status } — mark attendance
 * POST: { bulk: [{ member_id, status }], date } — bulk mark
 * GET: ?member_id=X — get history for a member
 * GET: ?date=YYYY-MM-DD — get attendance for a date
 */
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$db = getDB();

if ($method === 'GET') {
    $memberId = (int)($_GET['member_id'] ?? 0);
    $date = $_GET['date'] ?? '';

    if ($memberId > 0) {
        // Get attendance history for a member
        $stmt = $db->prepare("SELECT date, status FROM attendance WHERE member_id = ? ORDER BY date DESC LIMIT 60");
        $stmt->execute([$memberId]);
        $history = $stmt->fetchAll();

        // Calculate attendance percentage
        $totalDays = $db->prepare("SELECT COUNT(*) FROM attendance WHERE member_id = ?");
        $totalDays->execute([$memberId]);
        $total = (int)$totalDays->fetchColumn();

        $presentDays = $db->prepare("SELECT COUNT(*) FROM attendance WHERE member_id = ? AND status = 'Present'");
        $presentDays->execute([$memberId]);
        $present = (int)$presentDays->fetchColumn();

        $pct = $total > 0 ? round(($present / $total) * 100) : 0;

        jsonResponse([
            'success' => true,
            'history' => $history,
            'total_days' => $total,
            'present_days' => $present,
            'percentage' => $pct
        ]);
    }

    if ($date !== '') {
        // Get all attendance for a specific date
        $stmt = $db->prepare("SELECT a.*, m.name FROM attendance a JOIN members m ON a.member_id = m.id WHERE a.date = ? ORDER BY m.name");
        $stmt->execute([$date]);
        jsonResponse(['success' => true, 'attendance' => $stmt->fetchAll()]);
    }

    // Get today's attendance status for all members
    $today = date('Y-m-d');
    $stmt = $db->prepare("
        SELECT m.id, m.name, COALESCE(a.status, 'Not Marked') as status
        FROM members m
        LEFT JOIN attendance a ON m.id = a.member_id AND a.date = ?
        WHERE m.expiry_date >= ?
        ORDER BY m.name
    ");
    $stmt->execute([$today, $today]);
    jsonResponse(['success' => true, 'members' => $stmt->fetchAll(), 'date' => $today]);
}

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    // Bulk attendance
    if (isset($data['bulk']) && is_array($data['bulk'])) {
        $date = $data['date'] ?? date('Y-m-d');
        $stmt = $db->prepare("INSERT INTO attendance (member_id, date, status) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE status = VALUES(status)");

        $count = 0;
        foreach ($data['bulk'] as $entry) {
            $mid = (int)($entry['member_id'] ?? 0);
            $status = ($entry['status'] === 'Present') ? 'Present' : 'Absent';
            if ($mid > 0) {
                $stmt->execute([$mid, $date, $status]);
                $count++;
            }
        }
        jsonResponse(['success' => true, 'message' => "Attendance saved for $count members"]);
    }

    // Single attendance
    $missing = validateRequired(['member_id', 'status'], $data);
    if (!empty($missing)) {
        jsonResponse(['success' => false, 'message' => 'Missing: ' . implode(', ', $missing)], 400);
    }

    $memberId = (int)$data['member_id'];
    $date = $data['date'] ?? date('Y-m-d');
    $status = ($data['status'] === 'Present') ? 'Present' : 'Absent';

    try {
        $stmt = $db->prepare("INSERT INTO attendance (member_id, date, status) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE status = VALUES(status)");
        $stmt->execute([$memberId, $date, $status]);
        jsonResponse(['success' => true, 'message' => 'Attendance marked']);
    } catch (PDOException $e) {
        jsonResponse(['success' => false, 'message' => 'Failed: ' . $e->getMessage()], 500);
    }
}
?>
