<?php
require_once '../includes/auth.php';
require_once '../config/db.php';

$message = '';
$email = '';

// Generate CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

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

            // Same response for registered and unregistered emails.
            $message = 'If an active account exists with that email, a password reset link will be available shortly.';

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

                if ($user) {

                    // 4. Generate a secure random token.
                    $token = bin2hex(random_bytes(32));

                    // 5. Hash the token before storing it.
                    $token_hash = hash('sha256', $token);

                    // 6. Start database transaction.
                    $conn->begin_transaction();
                    $transaction_started = true;

                    // Delete previous reset tokens.
                    $user_id = (int) $user['id'];

                    $delete = $conn->prepare(
                        "DELETE FROM password_reset_tokens
                         WHERE user_id = ?"
                    );

                    $delete->bind_param("i", $user_id);
                    $delete->execute();
                    $delete->close();

                    // Insert new token with 30-minute expiry.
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

                    // 7. Create development reset link.
                    $reset_link =
                        "http://localhost/food-ordering-system/auth/reset_password.php?token="
                        . urlencode($token);

                    // Log the link only on the local development server.
                    // It is never displayed in the browser.
                    $server_name = $_SERVER['SERVER_NAME'] ?? '';

                    if (in_array($server_name, ['localhost', '127.0.0.1'], true)) {
                        error_log('Development password reset link: ' . $reset_link);
                    }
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

                // Keep the same response for valid email submissions.
                // Do not reveal account existence or server errors.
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
        Enter your email address to request a password reset.
    </p>

    <?php if ($message !== ''): ?>
        <p><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>

    <form method="POST" action="">

        <input type="hidden" name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

        <label>Email Address:</label><br>

        <input type="email" name="email" maxlength="150"
            value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>" required>

        <br><br>

        <button type="submit">Request Password Reset</button>

    </form>

    <br><br>

    <a href="login.php">Back to Login</a>

</body>

</html>