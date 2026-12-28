<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_check.php';
header('Content-Type: application/json');
function out($data, $code = 200) { http_response_code($code); echo json_encode($data); exit; }
require_role('admin');
const MAIN_ADMIN = 'admin@ballin.app';
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    out(['success' => true, 'data' => $pdo->query("SELECT id, name, email, role FROM users ORDER BY id")->fetchAll()]);
}
csrf_check();
$me = $pdo->prepare("SELECT email FROM users WHERE id = ?");
$me->execute([current_user_id()]);
$main = $me->fetchColumn() === MAIN_ADMIN;
$action = $_POST['action'] ?? '';
$role = $_POST['role'] ?? '';
$id = (int) ($_POST['id'] ?? 0);
if ($action !== 'delete' && !in_array($role, ['worker', 'lender', 'admin'], true)) out(['message' => 'Invalid role'], 400);
if ($role === 'admin' && !$main) out(['message' => 'main_only'], 403);
if ($action !== 'add') {
    if ($id === (int) current_user_id()) out(['message' => 'self'], 403);
    $st = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $st->execute([$id]);
    $old = $st->fetchColumn();
    if ($old === false) out(['message' => 'Not found'], 404);
    if ($old === 'admin' && !$main) out(['message' => 'main_only'], 403);
}
function make_boxes($id) {
    global $pdo;
    $pdo->prepare("INSERT IGNORE INTO box_settings (worker_id) VALUES (?)")->execute([$id]);
    foreach (['spending', 'insurance', 'bills', 'savings', 'wages'] as $box) {
        $pdo->prepare("INSERT IGNORE INTO box_balances (worker_id, box_name) VALUES (?, ?)")->execute([$id, $box]);
    }
}
try {
    $pdo->beginTransaction();
    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) out(['message' => 'Invalid data'], 400);
        $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)")
            ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
        if ($role === 'worker') make_boxes($pdo->lastInsertId());
    } elseif ($action === 'role') {
        $pdo->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$role, $id]);
        if ($role === 'worker') make_boxes($id);
    } elseif ($action === 'delete') {
        foreach (['bills', 'box_balances', 'box_settings', 'box_transactions', 'insurance_payments', 'earnings', 'requests', 'wage_payments', 'weekly_salaries'] as $table) {
            $pdo->prepare("DELETE FROM $table WHERE worker_id = ?")->execute([$id]);
        }
        $pdo->prepare("UPDATE requests SET lender_id = NULL WHERE lender_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
    } else {
        out(['message' => 'Invalid action'], 400);
    }
    $pdo->commit();
    out(['success' => true]);
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log($e->getMessage());
    out(['message' => $e->getCode() === '23000' ? 'e_used' : 'oops'], 409);
}
