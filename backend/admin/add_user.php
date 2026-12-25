
<?php
require_once __DIR__ . '/../includes/auth_check.php';

require_role(['admin']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add New User</title>
</head>
<body>

<h1>Add New User</h1>

<form action="save_user.php" method="POST">

    <input type="hidden" name="csrf_token"
           value="<?php echo htmlspecialchars(csrf_token()); ?>">

    <label>Name:</label><br>
    <input type="text" name="name" required>

    <br><br>

    <label>Email:</label><br>
    <input type="email" name="email" required>

    <br><br>

    <label>Password:</label><br>
    <input type="password" name="password" minlength="8" required>

    <br><br>

    <label>Role:</label><br>
    <select name="role" required>
        <option value="worker">Worker</option>
        <option value="lender">Lender</option>
        <option value="admin">Admin</option>
    </select>

    <br><br>

    <button type="submit">Add User</button>

</form>

<p><a href="users.php">Back to Users</a></p>

</body>
</html>
