
<?php

// Connect to database
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

// Only admins can access this page
require_role(['admin']);

// Get all users from database
$stmt = $pdo->query(
    "SELECT id, name, email, role
     FROM users
     ORDER BY id DESC"
);

$users = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin - Manage Users</title>
</head>

<body>

    <h1>Manage Users</h1>

    <!-- Display total users -->
    <p>
        Total Users: <?php echo count($users); ?>
    </p>

    <!-- Add new user button -->
    <a href="add_user.php">
        <button type="button">Add New User</button>
    </a>

    <br><br>

    <!-- Users table -->
    <table border="1" cellpadding="10">

        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>

            <?php foreach ($users as $user): ?>

                <tr>

                    <td>
                        <?php echo (int) $user['id']; ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($user['name']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($user['email']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($user['role']); ?>
                    </td>

                    <td>

                        <!-- Edit user -->
                        <a href="edit_user.php?id=<?php echo (int) $user['id']; ?>">
                            Edit
                        </a>

                        |

                        <!-- Delete user -->
                        <form action="delete_user.php"
                              method="POST"
                              style="display:inline;"
                              onsubmit="return confirm('Are you sure you want to delete this user?');">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?php echo htmlspecialchars(csrf_token()); ?>">

                            <input type="hidden"
                                   name="id"
                                   value="<?php echo (int) $user['id']; ?>">

                            <button type="submit">
                                Delete
                            </button>

                        </form>

                    </td>

                </tr>

            <?php endforeach; ?>

        </tbody>

    </table>

</body>
</html>

