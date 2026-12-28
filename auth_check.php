
<?php

require_once __DIR__ . '/security.php';

function require_login() {

    if (empty($_SESSION['user_id'])) {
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
