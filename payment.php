<?php
/**
 * payment.php — Add and fetch payments
 * POST: { member_id, amount, payment_date, note } — add payment
 * GET: ?member_id=X — get payment history for member
 * GET: (no params) — get all payments
 */
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$db = getDB();

if ($method === 'GET') {
    $memberId = (int)($_GET['member_id'] ?? 0);

    if ($memberId > 0) {
        $stmt = $db->prepare("SELECT p.*, m.name FROM payments p JOIN members m ON p.member_id = m.id WHERE p.member_id = ? ORDER BY p.payment_date DESC");
        $stmt->execute([$memberId]);
        $payments = $stmt->fetchAll();
        $total = array_sum(array_column($payments, 'amount'));
        jsonResponse(['success' => true, 'payments' => $payments, 'total' => $total]);
    }

    // All payments
    $stmt = $db->query("SELECT p.*, m.name FROM payments p JOIN members m ON p.member_id = m.id ORDER BY p.payment_date DESC LIMIT 100");
    $payments = $stmt->fetchAll();
    $total = $db->query("SELECT COALESCE(SUM(amount), 0) FROM payments")->fetchColumn();
    jsonResponse(['success' => true, 'payments' => $payments, 'total' => (float)$total]);
}

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    $missing = validateRequired(['member_id', 'amount', 'payment_date'], $data);
    if (!empty($missing)) {
        jsonResponse(['success' => false, 'message' => 'Missing: ' . implode(', ', $missing)], 400);
    }

    $memberId = (int)$data['member_id'];
    $amount = (float)$data['amount'];
    $payDate = trim($data['payment_date']);
    $note = trim($data['note'] ?? '');

    if ($amount <= 0) {
        jsonResponse(['success' => false, 'message' => 'Amount must be positive'], 400);
    }

    // Verify member exists
    $check = $db->prepare("SELECT id FROM members WHERE id = ?");
    $check->execute([$memberId]);
    if (!$check->fetch()) {
        jsonResponse(['success' => false, 'message' => 'Member not found'], 404);
    }

    try {
        $stmt = $db->prepare("INSERT INTO payments (member_id, amount, payment_date, note) VALUES (?, ?, ?, ?)");
        $stmt->execute([$memberId, $amount, $payDate, $note]);
        jsonResponse(['success' => true, 'message' => 'Payment recorded!', 'id' => $db->lastInsertId()], 201);
    } catch (PDOException $e) {
        jsonResponse(['success' => false, 'message' => 'Failed: ' . $e->getMessage()], 500);
    }
}
?>
