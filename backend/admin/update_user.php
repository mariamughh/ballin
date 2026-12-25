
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
$name = trim($_POST['name'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$role = $_POST['role'] ?? '';

if (!$id || $name === '' || strlen($name) > 100) {
    exit("Invalid user information.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit("Invalid email.");
}

if (!in_array($role, ['worker', 'lender', 'admin'], true)) {
    exit("Invalid role.");
}

// Prevent changing your own admin role
if ($id == current_user_id() && $role !== 'admin') {
    exit("You cannot change your own admin role.");
}

try {
    $stmt = $pdo->prepare(
        "UPDATE users
         SET name = ?, email = ?, role = ?
         WHERE id = ?"
    );

    $stmt->execute([$name, $email, $role, $id]);

    header("Location: users.php");
    exit;

} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        exit("This email is already registered.");
    }

    error_log($e->getMessage());
    exit("Update failed.");
}
