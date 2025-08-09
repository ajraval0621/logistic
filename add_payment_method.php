<?php

session_start();
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
}

// Handle delete
if (isset($_POST['delete_id'])) {
    $id = intval($_POST['delete_id']);
    $stmt = $conn->prepare("DELETE FROM payment_methods WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $id, $_SESSION['user_id']);
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => $stmt->error]);
    }
    $stmt->close();
    $conn->close();
    exit;
}

// If setting as default, remove existing default
if (isset($_POST['is_default']) && $_POST['is_default'] === 'on') {
    $stmt = $conn->prepare("UPDATE payment_methods SET is_default = 0 WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
}

$stmt = $conn->prepare("
    INSERT INTO payment_methods (user_id, type, name, details, is_default) 
    VALUES (?, ?, ?, ?, ?)
");

$is_default = isset($_POST['is_default']) ? 1 : 0;
$stmt->bind_param("isssi", 
    $_SESSION['user_id'],
    $_POST['type'],
    $_POST['name'],
    $_POST['details'],
    $is_default
);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => $conn->error]);
}