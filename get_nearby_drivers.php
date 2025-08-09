<?php
// filepath: c:\Users\oquia\OneDrive\Desktop\xampp\htdocs\LOGISTIC_2\get_nearby_drivers.php

session_start();

// Check if the user is logged in and is a customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    // If not logged in or not a customer, return an error
    http_response_code(403); // Forbidden
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

// Database connection details
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "logistic_db";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    http_response_code(500); // Internal Server Error
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed: ' . $conn->connect_error]);
    exit;
}

// Get customer's location from the request (you might get this from a form or session)
$latitude = $_GET['latitude'] ?? null;
$longitude = $_GET['longitude'] ?? null;
$radius = $_GET['radius'] ?? 5; // km, default to 5km

// Validate data
if ($latitude === null || $longitude === null) {
    http_response_code(400); // Bad Request
    echo json_encode(['status' => 'error', 'message' => 'Latitude and longitude are required']);
    exit;
}

if (!is_numeric($latitude) || !is_numeric($longitude) || !is_numeric($radius)) {
    http_response_code(400); // Bad Request
    echo json_encode(['status' => 'error', 'message' => 'Latitude, longitude, and radius must be numeric values']);
    exit;
}

$latitude = floatval($latitude);
$longitude = floatval($longitude);
$radius = floatval($radius);

// SQL query to find nearby drivers
$sql = "SELECT id, name, latitude, longitude, (
    6371 * acos(
      cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) +
      sin(radians(?)) * sin(radians(latitude))
    )
  ) AS distance
FROM drivers
HAVING distance < ?
ORDER BY distance
LIMIT 20";

$stmt = $conn->prepare($sql);
$stmt->bind_param("dddd", $latitude, $longitude, $latitude, $radius);
$stmt->execute();
$result = $stmt->get_result();

// Check if the query was successful
if ($result === false) {
    http_response_code(500); // Internal Server Error
    echo json_encode(['status' => 'error', 'message' => 'Query failed: ' . $conn->error]);
    exit;
}

// Fetch the results as an associative array
$drivers = $result->fetch_all(MYSQLI_ASSOC);

// Set the response header to JSON
header('Content-Type: application/json');

// Return the results as JSON
echo json_encode(['status' => 'success', 'drivers' => $drivers]);

// Close statement and connection
$stmt->close();
$conn->close();

?>