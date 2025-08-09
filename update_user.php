<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = intval($_POST['user_id']);
    $name = $conn->real_escape_string($_POST['name']);
    $username = $conn->real_escape_string($_POST['username']);
    $phone = $conn->real_escape_string($_POST['phone']);
    
    $conn->begin_transaction();
    
    try {
        // Update user information
        $stmt = $conn->prepare("UPDATE users SET name = ?, username = ?, phone = ? WHERE id = ?");
        $stmt->bind_param("sssi", $name, $username, $phone, $user_id);
        $stmt->execute();
        
        // Update driver license if applicable
        if (isset($_POST['license_number'])) {
            $license = $conn->real_escape_string($_POST['license_number']);
            $stmt = $conn->prepare("UPDATE drivers SET license_number = ? WHERE user_id = ?");
            $stmt->bind_param("si", $license, $user_id);
            $stmt->execute();
        }
        
        // Log the action
        $details = "Updated user profile: $name ($username)";
        $stmt = $conn->prepare("INSERT INTO user_logs (user_id, action, details, ip_address) VALUES (?, 'profile_update', ?, ?)");
        $stmt->bind_param("iss", $user_id, $details, $_SERVER['REMOTE_ADDR']);
        $stmt->execute();
        
        $conn->commit();
        header("Location: manage_users.php?msg=updated");
    } catch (Exception $e) {
        $conn->rollback();
        header("Location: manage_users.php?error=" . urlencode($e->getMessage()));
    }
}

$conn->close();