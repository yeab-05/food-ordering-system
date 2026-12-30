<?php
require_once '../includes/auth.php';
require_once '../config/db.php';

$message = '';
$message_type = 'error';

// Get the reset token
$token = $_POST['token'] ?? $_GET['token'] ?? '';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Validate token format
if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
    $message = 'Invalid or missing password reset link.';
} else {

    // Hash the token before checking the database
    $token_hash = hash('sha256', $token);

    // Check whether the token exists and has not expired
    $stmt = $conn->prepare(
        "SELECT user_id
         FROM password_reset_tokens
         WHERE token_hash = ?
         AND expires_at > NOW()
         LIMIT 1"
    );

    $stmt->bind_param("s", $token_hash);
    $stmt->execute();

    $result = $stmt->get_result();
    $valid_token = $result->fetch_assoc();

    $stmt->close();

    if (!$valid_token) {
        $message = 'This password reset link is invalid or has expired.';
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {

        // Check CSRF token
        if (
            !isset($_POST['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
        ) {
            $message = 'Invalid request. Please try again.';
        } else {

            $password = $_POST['password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';

            // Password strength validation
            if (strlen($password) < 8) {
                $message = 'Password must contain at least 8 characters.';
            } elseif (!preg_match('/[A-Z]/', $password)) {
                $message = 'Password must contain at least one uppercase letter.';
            } elseif (!preg_match('/[a-z]/', $password)) {
                $message = 'Password must contain at least one lowercase letter.';
            } elseif (!preg_match('/[0-9]/', $password)) {
                $message = 'Password must contain at least one number.';
            } elseif (!preg_match('/[^A-Za-z0-9]/', $password)) {
                $message = 'Password must contain at least one special character.';
            } elseif ($password !== $confirm_password) {
                $message = 'Passwords do not match.';
            } else {

                $password_hash = password_hash($password, PASSWORD_DEFAULT);

                try {
                    $conn->begin_transaction();

                    // Lock and recheck the token to prevent reuse
                    $stmt = $conn->prepare(
                        "SELECT user_id
                         FROM password_reset_tokens
                         WHERE token_hash = ?
                         AND expires_at > NOW()
                         LIMIT 1
                         FOR UPDATE"
                    );

                    $stmt->bind_param("s", $token_hash);
                    $stmt->execute();

                    $result = $stmt->get_result();
                    $token_record = $result->fetch_assoc();

                    $stmt->close();

                    if (!$token_record) {
                        throw new Exception(
                            'This password reset link is invalid or has expired.'
                        );
                    }

                    $user_id = (int) $token_record['user_id'];

                    // Update the user's password
                    $stmt = $conn->prepare(
                        "UPDATE users
                         SET password_hash = ?
                         WHERE id = ?"
                    );

                    $stmt->bind_param("si", $password_hash, $user_id);
                    $stmt->execute();
                    $stmt->close();

                    // Delete used reset tokens
                    $stmt = $conn->prepare(
                        "DELETE FROM password_reset_tokens
                         WHERE user_id = ?"
                    );

                    $stmt->bind_param("i", $user_id);
                    $stmt->execute();
                    $stmt->close();

                    $conn->commit();

                    $message = 'Your password has been reset successfully. You can now log in.';
                    $message_type = 'success';

                    // Prevent the token from being reused
                    $token = '';

                    // Generate a new CSRF token
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                } catch (Throwable $e) {
                    $conn->rollback();

                    if (
                        $e->getMessage() ===
                        'This password reset link is invalid or has expired.'
                    ) {
                        $message = $e->getMessage();
                    } else {
                        $message = 'Something went wrong. Please try again.';
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
</head>

<body>

    <h2>Reset Your Password</h2>

    <?php if ($message !== ''): ?>
        <p style="color: <?php echo $message_type === 'success' ? 'green' : 'red'; ?>;">
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php endif; ?>

    <?php if (
        $token !== '' && $message_type !== 'success' &&
        preg_match('/^[a-f0-9]{64}$/', $token)
    ): ?>

        <form method="POST" action="reset_password.php">

            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

            <label for="password">New Password:</label><br>
            <input type="password" id="password" name="password" minlength="8" required>
            <br><br>

            <label for="confirm_password">Confirm New Password:</label><br>
            <input type="password" id="confirm_password" name="confirm_password" minlength="8" required>
            <br><br>

            <p>
                Password must contain at least 8 characters,
                including uppercase and lowercase letters,
                a number, and a special character.
            </p>

            <button type="submit">Reset Password</button>

        </form>

    <?php endif; ?>

    <p><a href="login.php">Back to Login</a></p>

</body>

</html>