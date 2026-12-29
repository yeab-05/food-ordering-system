<?php
session_start();
require_once "../config/db.php";
// STEP 1: Check restaurant owner login
if (!isset($_SESSION['user_id'])) {
    die("Please log in to update order status.");
}

$owner_id = $_SESSION['user_id'];


// STEP 2: Find the owner's restaurant
$stmt = $conn->prepare(
    "SELECT id
     FROM restaurants
     WHERE owner_id = ?
     LIMIT 1"
);

if (!$stmt) {
    die("Database error: " . $conn->error);
}

$stmt->bind_param("i", $owner_id);
$stmt->execute();

$result = $stmt->get_result();
$restaurant = $result->fetch_assoc();

$stmt->close();

if (!$restaurant) {
    die("No restaurant found for your account.");
}

$restaurant_id = $restaurant['id'];


// STEP 3: Validate order ID
if (!isset($_GET['order_id']) || !filter_var($_GET['order_id'], FILTER_VALIDATE_INT)) {
    die("Invalid order ID.");
}

$order_id = $_GET['order_id'];


// STEP 4: Find the order belonging to this restaurant
$stmt = $conn->prepare(
    "SELECT id, order_status
     FROM orders
     WHERE id = ? AND restaurant_id = ?"
);

if (!$stmt) {
    die("Database error: " . $conn->error);
}

$stmt->bind_param("ii", $order_id, $restaurant_id);
$stmt->execute();

$result = $stmt->get_result();
$order = $result->fetch_assoc();

$stmt->close();

if (!$order) {
    die("Order not found or you do not have permission to update it.");
}
// STEP 5: Define allowed status transitions
$allowed_transitions = [
    'pending' => 'confirmed',
    'confirmed' => 'preparing',
    'preparing' => 'ready'
];


// STEP 6: Check whether the order can move to another status
if (!isset($allowed_transitions[$order['order_status']])) {
    die("This order cannot be updated further by the restaurant.");
}

$next_status = $allowed_transitions[$order['order_status']];


// STEP 7: Process the submitted form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['order_status']) ||
        $_POST['order_status'] !== $next_status
    ) {
        die("Invalid order status selected.");
    }

    // Update the order in the database
    $stmt = $conn->prepare(
        "UPDATE orders
         SET order_status = ?
         WHERE id = ?
         AND restaurant_id = ?
         AND order_status = ?"
    );

    if (!$stmt) {
        die("Database error: " . $conn->error);
    }

    $current_status = $order['order_status'];

    $stmt->bind_param(
        "siis",
        $next_status,
        $order_id,
        $restaurant_id,
        $current_status
    );

    if (!$stmt->execute()) {
        die("Failed to update order: " . $stmt->error);
    }

    if ($stmt->affected_rows === 1) {
        echo "Order status updated successfully!";
    } else {
        echo "Order status could not be updated. Please try again.";
    }

    $stmt->close();

} else {

    // STEP 8: Display the status update form
    echo "<h2>Update Order Status</h2>";

    echo "<p>Current Status: " .
         htmlspecialchars($order['order_status']) . "</p>";

    echo "<form method='POST' action='update_order_status.php?order_id=" .
         (int)$order_id . "'>";

    echo "<input type='hidden' name='order_status' value='" .
         htmlspecialchars($next_status, ENT_QUOTES, 'UTF-8') . "'>";

    echo "<p>Next Status: " .
         htmlspecialchars($next_status) . "</p>";

    echo "<button type='submit'>Update Order Status</button>";

    echo "</form>";
}

?>