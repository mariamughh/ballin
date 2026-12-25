
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_role(['admin']);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    exit("Invalid user ID.");
}

$stmt = $pdo->prepare(
    "SELECT id, name, email, role FROM users WHERE id = ?"
);
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    exit("User not found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit User</title>
</head>
<body>

<h1>Edit User</h1>

<form action="update_user.php" method="POST">

    <input type="hidden" name="csrf_token"
        value="<?php echo htmlspecialchars(csrf_token()); ?>">

    <input type="hidden" name="id"
        value="<?php echo (int)$user['id']; ?>">

    <label>Name:</label><br>
    <input type="text" name="name"
        value="<?php echo htmlspecialchars($user['name']); ?>" required>

    <br><br>

    <label>Email:</label><br>
    <input type="email" name="email"
        value="<?php echo htmlspecialchars($user['email']); ?>" required>

    <br><br>

    <label>Role:</label><br>
    <select name="role" required>
        <option value="worker" <?php echo $user['role'] === 'worker' ? 'selected' : ''; ?>>Worker</option>
        <option value="lender" <?php echo $user['role'] === 'lender' ? 'selected' : ''; ?>>Lender</option>
        <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
    </select>

    <br><br>
    <button type="submit">Save Changes</button>
</form>

<p><a href="users.php">Back to Users</a></p>

</body>
</html>
