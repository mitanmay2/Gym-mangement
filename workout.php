<?php
/**
 * workout.php — Assign and fetch workout plans
 * POST: { member_id, day, workout_plan } — assign
 * GET: ?member_id=X — get weekly schedule
 */
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$db = getDB();

if ($method === 'GET') {
    $memberId = (int)($_GET['member_id'] ?? 0);
    if ($memberId <= 0) {
        jsonResponse(['success' => false, 'message' => 'member_id required'], 400);
    }

    $stmt = $db->prepare("SELECT day, workout_plan FROM workouts WHERE member_id = ? ORDER BY FIELD(day, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday')");
    $stmt->execute([$memberId]);
    $schedule = $stmt->fetchAll();

    jsonResponse(['success' => true, 'schedule' => $schedule]);
}

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    $missing = validateRequired(['member_id', 'day', 'workout_plan'], $data);
    if (!empty($missing)) {
        jsonResponse(['success' => false, 'message' => 'Missing: ' . implode(', ', $missing)], 400);
    }

    $memberId = (int)$data['member_id'];
    $day = trim($data['day']);
    $plan = trim($data['workout_plan']);

    $validDays = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
    if (!in_array($day, $validDays)) {
        jsonResponse(['success' => false, 'message' => 'Invalid day'], 400);
    }

    try {
        $stmt = $db->prepare("INSERT INTO workouts (member_id, day, workout_plan) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE workout_plan = VALUES(workout_plan)");
        $stmt->execute([$memberId, $day, $plan]);
        jsonResponse(['success' => true, 'message' => "Workout assigned for $day!"]);
    } catch (PDOException $e) {
        jsonResponse(['success' => false, 'message' => 'Failed: ' . $e->getMessage()], 500);
    }
}
?>
