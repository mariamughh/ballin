<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';

// Reads the logged-in user from the database again, so a deleted account is
// logged out and a new role or name works at once. Returns false if nobody is
// logged in.
function refresh_session_user() {

    global $pdo;

    if (empty($_SESSION['user_id'])) {
        return false;
    }

    $stmt = $pdo->prepare("SELECT name, email, role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        $_SESSION = [];
        return false;
    }

    $_SESSION['name'] = $user['name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];

    return true;

}

function require_login() {

    if (!refresh_session_user()) {
        $base = preg_replace('#/(backend/.*|[^/]*)$#', '', $_SERVER['SCRIPT_NAME']);
        header("Location: $base/login.php");
        exit;
    }

}

function require_role($allowed_roles) {

    require_login();

    if (!in_array(
        $_SESSION['role'],
        (array)$allowed_roles,
        true
    )) {
        http_response_code(403);
        exit("Access denied.");
    }

}

function current_user_id() {

    return $_SESSION['user_id'] ?? null;

}

function current_user_role() {

    return $_SESSION['role'] ?? null;

}
