<?php
require_once 'includes/auth.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Food Ordering and Delivery System</title>
</head>

<body>

    <header>
        <h1>Haramaya University Food Ordering System</h1>

        <nav>
            <a href="index.php">Home</a>

            <?php if (isLoggedIn()): ?>

                <a href="customer/profile.php">My Profile</a>

                <?php if (hasRole('admin')): ?>
                    <a href="admin/manage_users.php">Manage Users</a>
                <?php endif; ?>

                <?php if (hasRole('restaurant_owner')): ?>
                    <a href="restaurant/manage_orders.php">Manage Orders</a>
                <?php endif; ?>

                <?php if (hasRole('customer')): ?>
                    <a href="customer/order_history.php">My Orders</a>
                <?php endif; ?>

                <?php if (hasRole('delivery_person')): ?>
                    <a href="delivery/dashboard.php">Delivery Dashboard</a>
                <?php endif; ?>

                <a href="auth/logout.php">Logout</a>

            <?php else: ?>

                <a href="auth/login.php">Login</a>
                <a href="auth/register.php">Register</a>

            <?php endif; ?>
        </nav>
    </header>

    <main>

        <h2>Welcome to Our Food Ordering System</h2>

        <p>
            Order food conveniently from the university cafeteria
            and receive it through pickup or delivery.
        </p>

        <?php if (isLoggedIn()): ?>

            <h3>
                Welcome,
                <?php echo htmlspecialchars($_SESSION['full_name']); ?>!
            </h3>

            <p>
                Your account role:
                <?php echo htmlspecialchars($_SESSION['role']); ?>
            </p>

            <p>You are successfully logged in.</p>

        <?php else: ?>

            <p>Please log in or register to use our system.</p>

            <a href="auth/login.php">Login to Your Account</a>

            <br><br>

            <a href="auth/register.php">Create an Account</a>

        <?php endif; ?>

    </main>

    <footer>
        <p>&copy; 2026 Haramaya University Food Ordering System</p>
    </footer>

</body>

</html>