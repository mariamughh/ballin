
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Invalid request method.");
}

csrf_check();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    exit("Invalid user ID.");
}

if ($id == current_user_id()) {
    exit("You cannot delete your own account.");
}

try {
    $stmt = $pdo->prepare(
        "DELETE FROM users WHERE id = ?"
    );

    $stmt->execute([$id]);

    header("Location: users.php");
    exit;

} catch (PDOException $e) {
    error_log($e->getMessage());
    exit("Cannot delete this user. Check related records.");
}
