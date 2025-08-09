<?php
session_start();
require_once 'config.php';

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    die(json_encode(['success' => false, 'message' => 'Unauthorized']));
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die(json_encode(['success' => false, 'message' => 'Connection failed']));
}

if (isset($_GET['id'])) {
    $customer_id = intval($_GET['id']);
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // First backup the user data
        $backup = $conn->prepare("
            INSERT INTO users_backup (
                original_id, name, surname, email, 
                phone, role, status, created_at
            )
            SELECT 
                id, name, surname, email,
                phone, role, status, created_at
            FROM users 
            WHERE id = ? AND role = 'customer'
        ");
        
        $backup->bind_param("i", $customer_id);
        $backup->execute();
        
        // Then update the status to archived
        $update = $conn->prepare("
            UPDATE users 
            SET status = 'archived' 
            WHERE id = ? AND role = 'customer'
        ");
        
        $update->bind_param("i", $customer_id);
        $update->execute();
        
        // If both operations successful, commit transaction
        $conn->commit();
        
        echo json_encode(['success' => true]);
        
    } catch (Exception $e) {
        // If any operation fails, rollback changes
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    
    $backup->close();
    $update->close();
} else {
    echo json_encode(['success' => false, 'message' => 'No ID provided']);
}

$conn->close();
?>