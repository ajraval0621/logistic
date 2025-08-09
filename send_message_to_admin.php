<?php

session_start();
require_once 'config.php';

$name = $_POST['name'] ?? '';
$email = $_POST['email'] ?? '';
$message = $_POST['message'] ?? '';

if ($name && $email && $message) {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Admin user_id (change as needed, e.g. 1)
    $admin_id = 1;

    // If user is logged in, use their ID, else set to NULL
    $sender_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

    $stmt = $conn->prepare("INSERT INTO messages (sender_id, recipient_id, subject, message, created_at, is_read) VALUES (?, ?, ?, ?, NOW(), 0)");
    $subject = "Contact Form Message from $name";
    if ($sender_id === null) {
        // Use NULL for sender_id if not logged in
        $sender_id_param = null;
        $stmt->bind_param("iiss", $sender_id_param, $admin_id, $subject, $message);
    } else {
        $stmt->bind_param("iiss", $sender_id, $admin_id, $subject, $message);
    }
    $stmt->execute();
    $stmt->close();
    $conn->close();

    header("Location: contact_us.html?success=1");
    exit;
} else {
    header("Location: contact_us.html?error=1");
    exit;
}
?>