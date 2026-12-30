```php
<?php

require_once '../includes/auth.php';
require_once '../config/db.php';

// Only administrators can access this page.
requireRole('admin');

$message = '';

// Generate CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Retrieve all users and their roles.
try {

    $sql = "SELECT
                users.id,
                users.full_name,
                users.email,
                users.phone,
                users.status,
                users.created_at,
                roles.role_name
            FROM users
            JOIN roles ON users.role_id = roles.id
            ORDER BY users.id DESC";

    $result = $conn->query($sql);

} catch (Throwable $e) {

    $result = false;
    $message = 'Unable to retrieve users. Please try again.';
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users</title>
</head>

<body>

    <h1>Manage Users</h1>

    <p>
        Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>
    </p>

    <h2>Registered Users</h2>

    <?php if ($message !== ''): ?>

        <p><?php echo htmlspecialchars($message); ?></p>

    <?php elseif ($result && $result->num_rows > 0): ?>

        <table border="1" cellpadding="10">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Registration Date</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php while ($user = $result->fetch_assoc()): ?>

                    <tr>

                        <td>
                            <?php echo (int) $user['id']; ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($user['full_name']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($user['email']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($user['phone'] ?? ''); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($user['role_name']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($user['status'] ?? ''); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($user['created_at'] ?? ''); ?>
                        </td>

                        <td>

                            <a href="edit_user.php?id=<?php echo (int) $user['id']; ?>">
                                Edit
                            </a>

                            <?php if ((int) $user['id'] !== (int) $_SESSION['user_id']): ?>

                                <form action="toggle_user_status.php" method="POST" style="display: inline;">

                                    <input type="hidden" name="user_id" value="<?php echo (int) $user['id']; ?>">

                                    <input type="hidden" name="csrf_token"
                                        value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                                    <button type="submit">
                                        <?php
                                        echo $user['status'] === 'active'
                                            ? 'Deactivate'
                                            : 'Activate';
                                        ?>
                                    </button>

                                </form>

                            <?php else: ?>

                                <span>Current account</span>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endwhile; ?>

            </tbody>

        </table>

    <?php elseif ($result): ?>

        <p>No registered users found.</p>

    <?php else: ?>

        <p>Unable to retrieve users. Please try again.</p>

    <?php endif; ?>

    <br>

    <a href="../index.php">Back to Home</a>

</body>

</html>