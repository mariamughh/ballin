<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_check.php';
header('Content-Type: application/json');
function out($data, $code = 200) { http_response_code($code); echo json_encode($data); exit; }
require_login();
$st = $pdo->prepare("SELECT name, job, password_hash FROM users WHERE id = ?");
$st->execute([current_user_id()]);
$user = $st->fetch();
if ($_SERVER['REQUEST_METHOD'] === 'GET') out(['success' => true, 'data' => ['name' => $user['name'], 'job' => $user['job']]]);
csrf_check();
$name = trim($_POST['name'] ?? '');
$job = trim($_POST['job'] ?? '');
$new = $_POST['newPassword'] ?? '';
// Both columns hold at most 100 characters.
if ($name === '' || mb_strlen($name) > 100) out(['message' => 'Invalid name'], 400);
if (mb_strlen($job) > 100) out(['message' => 'Invalid job'], 400);
if ($new !== '' && strlen($new) < 8) out(['message' => 'e_pw'], 400);
if ($new !== '' && !password_verify($_POST['oldPassword'] ?? '', $user['password_hash'])) out(['message' => 'pw_bad'], 403);
$hash = $new !== '' ? password_hash($new, PASSWORD_DEFAULT) : $user['password_hash'];
$pdo->prepare("UPDATE users SET name = ?, job = ?, password_hash = ? WHERE id = ?")
    ->execute([$name, $job, $hash, current_user_id()]);
$_SESSION['name'] = $name;
out(['success' => true]);
