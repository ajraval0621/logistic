<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: login.php");
    exit;
}

if (isset($_GET['id'])) {
    $customer_id = intval($_GET['id']);
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Delete related records first
        $conn->query("DELETE FROM reservations WHERE customer_id = $customer_id");
        
        // Then delete the user
        $conn->query("DELETE FROM users WHERE id = $customer_id AND role = 'customer'");
        
        $conn->commit();
        header("Location: manage_customers.php?msg=deleted");
    } catch (Exception $e) {
        $conn->rollback();
        header("Location: manage_customers.php?error=delete_failed");
    }
}

$conn->close();