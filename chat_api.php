<?php
// filepath: c:\Users\oquia\OneDrive\Desktop\xampp\htdocs\logistic_2\chat_api.php

session_start();
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die(json_encode(['success' => false, 'message' => "Connection failed: " . $conn->connect_error]));
}

// Function to fetch chat messages
function getChatMessages($conn, $reservation_id) {
    $stmt = $conn->prepare("SELECT c.id, c.sender_id, c.message, c.created_at, u.name FROM chats c JOIN users u ON c.sender_id = u.id WHERE c.reservation_id = ? ORDER BY c.created_at ASC");
    $stmt->bind_param("i", $reservation_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $messages = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $messages;
}

// Function to send a new chat message
function sendMessage($conn, $reservation_id, $sender_id, $message) {
    $stmt = $conn->prepare("INSERT INTO chats (reservation_id, sender_id, message) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $reservation_id, $sender_id, $message);
    if ($stmt->execute()) {
        $stmt->close();
        return true;
    } else {
        $stmt->close();
        return false;
    }
}

// API endpoint to fetch chat messages
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['reservation_id'])) {
    $reservation_id = $_GET['reservation_id'];
    $messages = getChatMessages($conn, $reservation_id);
    echo json_encode(['success' => true, 'messages' => $messages]);
    exit;
}

// API endpoint to send a new chat message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reservation_id']) && isset($_POST['message'])) {
    $reservation_id = $_POST['reservation_id'];
    $sender_id = $_SESSION['user_id'];
    $message = $_POST['message'];

    if (sendMessage($conn, $reservation_id, $sender_id, $message)) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to send message']);
    }
    exit;
}

// Accept ride request
if (isset($_POST['accept_ride'])) {
    $reservation_id = $_POST['reservation_id'];

    // Create a new chat entry
    $stmt = $conn->prepare("INSERT INTO chats (reservation_id, sender_id, message) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $reservation_id, $_SESSION['user_id'], 'Chat started');
    $stmt->execute();
    $chat_id = $conn->insert_id;
    $stmt->close();

    // Update the reservations table with the new chat_id
    $stmt = $conn->prepare("UPDATE reservations SET driver_id = ?, status = 'accepted', chat_id = ? WHERE id = ? AND status = 'pending'");
    $stmt->bind_param("iii", $_SESSION['user_id'], $chat_id, $reservation_id);

    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => $stmt->error]);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);

$conn->close();
?>