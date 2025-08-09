<?php
// filepath: c:\Users\oquia\OneDrive\Desktop\xampp\htdocs\logistic_2\get_driver_locations.php
session_start();
require_once 'config.php';

// Role verification (optional, but recommended)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection error: ' . $conn->connect_error]);
    exit;
}

// Fetch driver locations
$sql = "SELECT d.id, d.current_latitude, d.current_longitude, u.name, u.surname
        FROM drivers d
        JOIN users u ON d.user_id = u.id
        WHERE d.current_latitude IS NOT NULL AND d.current_longitude IS NOT NULL";
$result = $conn->query($sql);

$drivers = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $drivers[] = $row;
    }
}

$conn->close();

// Set response header to JSON
header('Content-Type: application/json');
echo json_encode($drivers);
?>