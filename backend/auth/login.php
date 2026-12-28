
<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Invalid request method.");
}

// Check CSRF token
csrf_check();

// Get login data
$email = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';

// Validate input
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    exit("Please enter a valid email and password.");
}

try {

    // Find user by email
    $stmt = $pdo->prepare(
        "SELECT id, name, email, password_hash, role
         FROM users
         WHERE email = ?
         LIMIT 1"
    );

    $stmt->execute([$email]);

    $user = $stmt->fetch();

    // Verify password
    if (!$user || !password_verify($password, $user['password_hash'])) {
        header("Location: ../../login.php?error=1");
        exit;
    }

    // Regenerate session ID for security
    session_regenerate_id(true);

    // Save user information in session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['name'] = $user['name'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['email'] = $user['email'];

    // Redirect according to role
    switch ($user['role']) {

        case 'worker':
            header("Location: ../../worker-dashboard.html");
            break;

        case 'lender':
            header("Location: ../../lender-workers.html");
            break;

        case 'admin':
            header("Location: ../../admin-users.html");
            break;

        default:
            session_destroy();
            exit("Invalid user role.");
    }

    exit;

} catch (PDOException $e) {

    error_log($e->getMessage());
    exit("Login failed. Please try again.");

}
