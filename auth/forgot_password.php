<?php
require_once '../includes/auth.php';
require_once '../config/db.php';

$message = '';
$reset_link = '';
$email = '';

// Generate CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Track whether a database transaction has started.
    $transaction_started = false;

    // 1. Verify CSRF token.
    if (
        !isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $message = 'Invalid request. Please refresh the page.';

    } else {

        // 2. Get and validate email.
        $email = trim($_POST['email'] ?? '');

        if (
            $email === '' ||
            strlen($email) > 150 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            $message = 'Please enter a valid email address.';

        } else {

            try {

                // 3. Find an active account.
                $stmt = $conn->prepare(
                    "SELECT id FROM users
                     WHERE email = ? AND status = 'active'"
                );

                $stmt->bind_param("s", $email);
                $stmt->execute();

                $user = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                // Use a generic message for privacy.
                $message = 'If an active account exists with that email, a password reset link has been generated.';

                if ($user) {

                    // 4. Generate a secure random token.
                    $token = bin2hex(random_bytes(32));

                    // 5. Hash the token before storing it.
                    $token_hash = hash('sha256', $token);

                    // 6. Start database transaction.
                    $conn->begin_transaction();
                    $transaction_started = true;

                    // Delete previous reset tokens for this user.
                    $delete = $conn->prepare(
                        "DELETE FROM password_reset_tokens
                         WHERE user_id = ?"
                    );

                    $user_id = (int) $user['id'];

                    $delete->bind_param("i", $user_id);
                    $delete->execute();
                    $delete->close();

                    // Insert the new token with a 30-minute expiry.
                    $insert = $conn->prepare(
                        "INSERT INTO password_reset_tokens
                         (user_id, token_hash, expires_at)
                         VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))"
                    );

                    $insert->bind_param(
                        "is",
                        $user_id,
                        $token_hash
                    );

                    $insert->execute();
                    $insert->close();

                    // Save database changes.
                    $conn->commit();
                    $transaction_started = false;

                    // 7. Create local development reset link.
                    $reset_link =
                        "http://localhost/food-ordering-system/auth/reset_password.php?token="
                        . urlencode($token);
                }

            } catch (Throwable $e) {

                // Roll back only if a transaction was started.
                if ($transaction_started) {
                    try {
                        $conn->rollback();
                    } catch (Throwable $ignored) {
                        // Ignore rollback errors.
                    }
                }

                // Do not expose database or server errors.
                $message = 'Unable to process your request. Please try again.';
                $reset_link = '';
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
    <title>Forgot Password</title>
</head>

<body>

    <h1>Forgot Password</h1>

    <p>
        Enter your registered email address to request a password reset.
    </p>

    <?php if ($message !== ''): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <form method="POST" action="">

        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

        <label>Email Address:</label><br>

        <input type="email" name="email" maxlength="150" value="<?php echo htmlspecialchars($email); ?>" required>

        <br><br>

        <button type="submit">Request Password Reset</button>

    </form>

    <?php if ($reset_link !== ''): ?>

        <hr>

        <h3>Development Reset Link</h3>

        <p>
            This link is displayed for local project demonstration.
            In a production system, it must be sent privately by email.
        </p>

        <a href="<?php echo htmlspecialchars($reset_link, ENT_QUOTES, 'UTF-8'); ?>">
            Reset My Password
        </a>

    <?php endif; ?>

    <br><br>

    <a href="login.php">Back to Login</a>

</body>

</html>