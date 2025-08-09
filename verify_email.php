<?php

require_once 'vendor/autoload.php';

$conn = new mysqli("localhost", "root", "", "logistic_db");
$token = $_GET['token'] ?? '';
if ($token) {
    $stmt = $conn->prepare("UPDATE users SET email_verified=1, verify_token=NULL WHERE verify_token=?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    if ($stmt->affected_rows > 0) {
        echo "<div style='text-align:center; font-family: sans-serif;'>";
        echo "<h2>Your email address has been verified!</h2>";
        echo "<p>You can now <a href='login.php'>login</a>.</p>";
        echo "</div>";
    } else {
        echo "<div style='text-align:center; font-family: sans-serif;'>";
        echo "<h2>Invalid or expired verification link.</h2>";
        echo "</div>";
    }
    $stmt->close();
} else {
    echo "<div style='text-align:center; font-family: sans-serif;'>";
    echo "<h2>No token provided.</h2>";
    echo "</div>";
}
$conn->close();
?>