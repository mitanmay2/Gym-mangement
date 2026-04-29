<?php
/**
 * get_members.php — Fetch members with optional search/filter
 * GET: ?search=name&filter=active|expired|all
 * Also returns dashboard stats when ?stats=1
 */
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['success' => false, 'message' => 'GET method required'], 405);
}

$db = getDB();

// Dashboard stats mode
if (isset($_GET['stats']) && $_GET['stats'] == '1') {
    $today = date('Y-m-d');

    $total = $db->query("SELECT COUNT(*) FROM members")->fetchColumn();
    $active = $db->prepare("SELECT COUNT(*) FROM members WHERE expiry_date >= ?");
    $active->execute([$today]);
    $activeCount = $active->fetchColumn();
    $expiredCount = $total - $activeCount;

    $revenue = $db->query("SELECT COALESCE(SUM(amount), 0) FROM payments")->fetchColumn();

    // Expiring within 7 days
    $expiring = $db->prepare("SELECT id, name, expiry_date, DATEDIFF(expiry_date, ?) as days_left FROM members WHERE expiry_date >= ? AND expiry_date <= DATE_ADD(?, INTERVAL 7 DAY) ORDER BY expiry_date ASC");
    $expiring->execute([$today, $today, $today]);
    $expiringList = $expiring->fetchAll();

    // Plan distribution
    $plans = $db->query("SELECT plan, COUNT(*) as count FROM members GROUP BY plan")->fetchAll();

    // Monthly joins (last 6 months)
    $monthlyJoins = $db->query("SELECT DATE_FORMAT(join_date, '%Y-%m') as month, COUNT(*) as count FROM members WHERE join_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY month ORDER BY month ASC")->fetchAll();

    // Most popular plan
    $topPlan = $db->query("SELECT plan, COUNT(*) as cnt FROM members GROUP BY plan ORDER BY cnt DESC LIMIT 1")->fetch();

    jsonResponse([
        'success' => true,
        'stats' => [
            'total' => (int)$total,
            'active' => (int)$activeCount,
            'expired' => (int)$expiredCount,
            'revenue' => (float)$revenue,
            'expiring_soon' => $expiringList,
            'plan_distribution' => $plans,
            'monthly_joins' => $monthlyJoins,
            'top_plan' => $topPlan ? $topPlan['plan'] : null
        ]
    ]);
}

// Members list
$search = trim($_GET['search'] ?? '');
$filter = trim($_GET['filter'] ?? 'all');
$today = date('Y-m-d');

$sql = "SELECT * FROM members";
$params = [];
$conditions = [];

if ($search !== '') {
    $conditions[] = "(name LIKE ? OR phone LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($filter === 'active') {
    $conditions[] = "expiry_date >= ?";
    $params[] = $today;
} elseif ($filter === 'expired') {
    $conditions[] = "expiry_date < ?";
    $params[] = $today;
}

if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$members = $stmt->fetchAll();

// Add status field
foreach ($members as &$m) {
    $m['status'] = $m['expiry_date'] >= $today ? 'Active' : 'Expired';
    $m['days_left'] = (int)((strtotime($m['expiry_date']) - strtotime($today)) / 86400);
}

jsonResponse(['success' => true, 'members' => $members, 'count' => count($members)]);
?>
