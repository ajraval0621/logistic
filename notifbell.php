<?php
session_start();
require_once 'config.php';

// Only allow super admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    http_response_code(403);
    exit('Forbidden');
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    http_response_code(500);
    exit('Database connection error');
}

// Fetch latest 5 contact messages for admin (recipient_id = 1)
$messages = $conn->query("
    SELECT m.id, m.subject, m.message, m.created_at
    FROM messages m
    WHERE m.recipient_id = 1
    ORDER BY m.created_at DESC
    LIMIT 5
");

$data = [];
if ($messages && $messages->num_rows > 0) {
    while ($msg = $messages->fetch_assoc()) {
        $data[] = [
            'id' => $msg['id'],
            'subject' => $msg['subject'],
            'message' => $msg['message'],
            'created_at' => date('M d, Y H:i', strtotime($msg['created_at']))
        ];
    }
}

header('Content-Type: application/json');
echo json_encode($data);

$conn->close();
?>