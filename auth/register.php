<?php
require_once '../includes/auth.php';
require_once '../config/db.php';

$message = '';
$full_name = '';
$email = '';
$phone = '';

// Generate CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. Verify CSRF token.
    if (
        !isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $message = 'Invalid request. Please refresh the page.';

    } else {

        // 2. Receive form data.
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        // 3. Validate required fields.
        if (
            $full_name === '' ||
            $email === '' ||
            $password === '' ||
            $confirm_password === ''
        ) {
            $message = 'Please fill in all required fields.';

            // 4. Check field lengths.
        } elseif (
            strlen($full_name) > 100 ||
            strlen($email) > 150 ||
            strlen($phone) > 20
        ) {
            $message = 'One or more fields exceed the allowed length.';

            // 5. Validate name.
        } elseif (
            !preg_match(
                "/^[\p{L}\p{M}]+(?:[ '\x{2019}-][\p{L}\p{M}]+)*$/u",
                $full_name
            )
        ) {
            $message = 'Please enter a valid name using letters.';

            // 6. Validate email.
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = 'Please enter a valid email address.';

            // 7. Validate Ethiopian mobile number.
        } elseif (
            $phone !== '' &&
            !preg_match('/^(?:0[79][0-9]{8}|\+251[79][0-9]{8})$/', $phone)
        ) {
            $message = 'Please enter a valid Ethiopian mobile number, such as 0912345678 or +251912345678.';

            // 8. Check password length.
        } elseif (strlen($password) < 8) {
            $message = 'Password must contain at least 8 characters.';

            // 9. Require uppercase letter.
        } elseif (!preg_match('/[A-Z]/', $password)) {
            $message = 'Password must contain at least one uppercase letter.';

            // 10. Require lowercase letter.
        } elseif (!preg_match('/[a-z]/', $password)) {
            $message = 'Password must contain at least one lowercase letter.';

            // 11. Require number.
        } elseif (!preg_match('/[0-9]/', $password)) {
            $message = 'Password must contain at least one number.';

            // 12. Require special character.
        } elseif (!preg_match('/[^A-Za-z0-9]/', $password)) {
            $message = 'Password must contain at least one special character.';

            // 13. Confirm password.
        } elseif ($password !== $confirm_password) {
            $message = 'Passwords do not match.';

        } else {

            try {

                // 14. Check whether email already exists.
                $check = $conn->prepare(
                    "SELECT id FROM users WHERE email = ?"
                );

                $check->bind_param("s", $email);
                $check->execute();

                $result = $check->get_result();
                $email_exists = $result->num_rows > 0;

                $check->close();

                if ($email_exists) {
                    $message = 'This email is already registered.';

                } else {

                    // 15. Hash the password.
                    $password_hash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    // 16. Assign customer role.
                    $role_id = 2;

                    // 17. Insert new user.
                    $stmt = $conn->prepare(
                        "INSERT INTO users
                        (full_name, email, phone, password_hash, role_id)
                        VALUES (?, ?, ?, ?, ?)"
                    );

                    $stmt->bind_param(
                        "ssssi",
                        $full_name,
                        $email,
                        $phone,
                        $password_hash,
                        $role_id
                    );

                    if ($stmt->execute()) {

                        $message = 'Registration successful! You can now log in.';

                        // Generate a fresh CSRF token.
                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                        // Clear form fields.
                        $full_name = '';
                        $email = '';
                        $phone = '';

                    } else {
                        $message = 'Registration failed. Please try again.';
                    }

                    $stmt->close();
                }

            } catch (mysqli_sql_exception $e) {

                if ($e->getCode() === 1062) {
                    $message = 'This email is already registered.';
                } else {
                    $message = 'A database error occurred. Please try again.';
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
    <title>Student Registration</title>
</head>

<body>

    <h2>Create Your Account</h2>

    <?php if ($message !== ''): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <form method="POST" action="">

        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

        <label>Full Name:</label><br>
        <input type="text" name="full_name" maxlength="100" value="<?php echo htmlspecialchars($full_name); ?>"
            required>
        <br><br>

        <label>Email:</label><br>
        <input type="email" name="email" maxlength="150" value="<?php echo htmlspecialchars($email); ?>" required>
        <br><br>

        <label>Phone Number:</label><br>
        <input type="tel" name="phone" maxlength="13" placeholder="0912345678 or +251912345678"
            value="<?php echo htmlspecialchars($phone); ?>">
        <br><br>

        <label>Password:</label><br>
        <input type="password" name="password" minlength="8" required>
        <p>
            Password must contain at least 8 characters,
            an uppercase letter, a lowercase letter,
            a number, and a special character.
        </p>

        <label>Confirm Password:</label><br>
        <input type="password" name="confirm_password" minlength="8" required>
        <br><br>

        <button type="submit">Register</button>

    </form>

    <p>
        Already have an account?
        <a href="login.php">Login here</a>
    </p>

</body>

</html>