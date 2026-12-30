<?php
require_once '../includes/auth.php';
require_once '../config/db.php';

requireLogin();

$message = '';
$message_type = 'error';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get current user information
$user_id = (int) $_SESSION['user_id'];

$stmt = $conn->prepare(
    "SELECT full_name, email, phone
     FROM users
     WHERE id = ?"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();

$stmt->close();

if (!$user) {
    exit("User account not found.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $message = 'Invalid request. Please refresh the page and try again.';
    } else {

        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        // Validate required fields
        if ($full_name === '' || $email === '') {
            $message = 'Full name and email are required.';

        } elseif (
            strlen($full_name) > 100 ||
            strlen($email) > 150 ||
            strlen($phone) > 20
        ) {
            $message = 'One or more fields exceed the allowed length.';

        } elseif (
            !preg_match(
                "/^[\p{L}\p{M}]+(?:[ '\x{2019}-][\p{L}\p{M}]+)*$/u",
                $full_name
            )
        ) {
            $message = 'Please enter a valid name using letters, spaces, hyphens, or apostrophes.';

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = 'Please enter a valid email address.';

        } elseif (
            $phone !== '' && !preg_match(
                '/^(?:0[79][0-9]{8}|\+251[79][0-9]{8})$/',
                $phone
            )
        ) {
            $message = 'Enter a valid Ethiopian mobile number, for example 0912345678 or +251912345678.';

        } else {

            // Check whether another user already uses this email
            $stmt = $conn->prepare(
                "SELECT id
                 FROM users
                 WHERE email = ? AND id != ?
                 LIMIT 1"
            );

            $stmt->bind_param("si", $email, $user_id);
            $stmt->execute();

            $duplicate = $stmt->get_result()->fetch_assoc();

            $stmt->close();

            if ($duplicate) {
                $message = 'This email address is already registered.';
            } else {

                try {
                    $stmt = $conn->prepare(
                        "UPDATE users
                         SET full_name = ?, email = ?, phone = ?
                         WHERE id = ?"
                    );

                    $stmt->bind_param(
                        "sssi",
                        $full_name,
                        $email,
                        $phone,
                        $user_id
                    );

                    $stmt->execute();
                    $stmt->close();

                    // Update session information
                    $_SESSION['full_name'] = $full_name;
                    $_SESSION['email'] = $email;

                    // Update displayed information
                    $user['full_name'] = $full_name;
                    $user['email'] = $email;
                    $user['phone'] = $phone;

                    $message = 'Profile updated successfully.';
                    $message_type = 'success';

                } catch (mysqli_sql_exception $e) {
                    $message = 'Unable to update your profile. Please try again.';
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
    <title>My Profile</title>
</head>

<body>

    <h2>My Profile</h2>

    <?php if ($message !== ''): ?>
        <p style="color: <?php echo $message_type === 'success' ? 'green' : 'red'; ?>;">
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php endif; ?>

    <form method="POST" action="profile.php">

        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

        <label for="full_name">Full Name:</label><br>
        <input type="text" id="full_name" name="full_name" maxlength="100"
            value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
        <br><br>

        <label for="email">Email:</label><br>
        <input type="email" id="email" name="email" maxlength="150"
            value="<?php echo htmlspecialchars($user['email']); ?>" required>
        <br><br>

        <label for="phone">Phone Number:</label><br>
        <input type="tel" id="phone" name="phone" maxlength="13" placeholder="0912345678 or +251912345678"
            value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
        <br><br>

        <button type="submit">Update Profile</button>

    </form>

    <p><a href="../index.php">Back to Home</a></p>

</body>

</html>