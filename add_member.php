<?php
/**
 * add_member.php — Add a new gym member
 * POST: { name, age, phone, plan, join_date }
 */
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'POST method required'], 405);
}

$data = json_decode(file_get_contents('php://input'), true) ?: $_POST;

// Validate required fields
$missing = validateRequired(['name', 'age', 'phone', 'plan', 'join_date'], $data);
if (!empty($missing)) {
    jsonResponse(['success' => false, 'message' => 'Missing fields: ' . implode(', ', $missing)], 400);
}

// Sanitize & validate
$name = trim($data['name']);
$age = (int) $data['age'];
$phone = trim($data['phone']);
$plan = trim($data['plan']);
$joinDate = trim($data['join_date']);

if (strlen($name) < 2 || strlen($name) > 100) {
    jsonResponse(['success' => false, 'message' => 'Name must be 2-100 characters'], 400);
}
if ($age < 10 || $age > 99) {
    jsonResponse(['success' => false, 'message' => 'Age must be between 10 and 99'], 400);
}
if (!preg_match('/^[0-9]{10}$/', $phone)) {
    jsonResponse(['success' => false, 'message' => 'Phone must be 10 digits'], 400);
}
if (!in_array($plan, ['Monthly', 'Quarterly', 'Yearly'])) {
    jsonResponse(['success' => false, 'message' => 'Invalid plan'], 400);
}

// Calculate expiry
$expiryDate = calculateExpiry($joinDate, $plan);

try {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO members (name, age, phone, plan, join_date, expiry_date) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$name, $age, $phone, $plan, $joinDate, $expiryDate]);

    $memberId = $db->lastInsertId();

    // Auto-create initial payment record
    $amount = getPlanPrice($plan);
    $payStmt = $db->prepare("INSERT INTO payments (member_id, amount, payment_date, note) VALUES (?, ?, ?, ?)");
    $payStmt->execute([$memberId, $amount, $joinDate, "Initial $plan membership fee"]);

    jsonResponse([
        'success' => true,
        'message' => 'Member added successfully!',
        'member_id' => $memberId,
        'expiry_date' => $expiryDate
    ], 201);

} catch (PDOException $e) {
    jsonResponse(['success' => false, 'message' => 'Failed to add member: ' . $e->getMessage()], 500);
}
?>
