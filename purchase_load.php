<?php

session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);
$amount = floatval($data['amount'] ?? 0);

if ($amount < 50) {
    echo json_encode(['success' => false, 'message' => 'Minimum amount is ₱50']);
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

try {
    $conn->begin_transaction();

    // Update user balance
    $stmt = $conn->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
    $stmt->bind_param("di", $amount, $_SESSION['user_id']);
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to update balance");
    }

    // Log the transaction
    $stmt = $conn->prepare("INSERT INTO load_transactions (user_id, amount, type) VALUES (?, ?, 'purchase')");
    $stmt->bind_param("id", $_SESSION['user_id'], $amount);
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to log transaction");
    }

    $conn->commit();
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();