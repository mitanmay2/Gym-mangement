<?php
/**
 * login.php — Admin authentication using PHP sessions
 * POST: { username, password } → login
 * GET: ?action=check → check session
 * GET: ?action=logout → destroy session
 */
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

// GET: check login status or logout
if ($method === 'GET') {
    $action = $_GET['action'] ?? '';

    if ($action === 'logout') {
        session_destroy();
        jsonResponse(['success' => true, 'message' => 'Logged out']);
    }

    if ($action === 'check') {
        $loggedIn = isset($_SESSION['admin_id']);
        jsonResponse([
            'success' => true,
            'logged_in' => $loggedIn,
            'username' => $loggedIn ? $_SESSION['admin_user'] : null
        ]);
    }

    jsonResponse(['success' => false, 'message' => 'Invalid action'], 400);
}

// POST: login
if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    $missing = validateRequired(['username', 'password'], $data);
    if (!empty($missing)) {
        jsonResponse(['success' => false, 'message' => 'Username and password required'], 400);
    }

    $db = getDB();
    $stmt = $db->prepare("SELECT id, username, password FROM admins WHERE username = ?");
    $stmt->execute([trim($data['username'])]);
    $admin = $stmt->fetch();

    if (!$admin || !password_verify($data['password'], $admin['password'])) {
        jsonResponse(['success' => false, 'message' => 'Invalid credentials'], 401);
    }

    $_SESSION['admin_id'] = $admin['id'];
    $_SESSION['admin_user'] = $admin['username'];

    jsonResponse(['success' => true, 'message' => 'Login successful', 'username' => $admin['username']]);
}
?>
