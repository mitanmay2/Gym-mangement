<?php
/**
 * delete_member.php — Delete a member by ID
 * POST: { id } or DELETE with ?id=
 * Cascades to attendance, workouts, payments via FK
 */
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $id = (int)($data['id'] ?? 0);
} elseif ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
} else {
    jsonResponse(['success' => false, 'message' => 'POST or DELETE required'], 405);
}

if ($id <= 0) {
    jsonResponse(['success' => false, 'message' => 'Valid member ID required'], 400);
}

try {
    $db = getDB();
    $stmt = $db->prepare("DELETE FROM members WHERE id = ?");
    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {
        jsonResponse(['success' => false, 'message' => 'Member not found'], 404);
    }

    jsonResponse(['success' => true, 'message' => 'Member deleted successfully']);
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'message' => 'Delete failed: ' . $e->getMessage()], 500);
}
?>
