<?php
// filepath: c:\Users\oquia\OneDrive\Desktop\xampp\htdocs\LOGISTIC_2\calculate_fare.php

session_start();

// Check if the user is logged in (either customer or admin)
if (!isset($_SESSION['user_id'])) {
    // If not logged in, return an error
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

// Get data from POST request
$distance = $_POST['distance'] ?? null; // Distance in kilometers
$start_time = $_POST['start_time'] ?? null; // Start time (you might use this for surge pricing)

// Validate data
if ($distance === null || !is_numeric($distance)) {
    http_response_code(400); // Bad Request
    echo json_encode(['status' => 'error', 'message' => 'Distance is required and must be numeric']);
    exit;
}

$distance = floatval($distance);

// Basic fare calculation (you can customize this)
$base_fare = 5; // Base fare in dollars
$per_km_rate = 1.5; // Rate per kilometer in dollars
$fare = $base_fare + ($distance * $per_km_rate);

// Apply surge pricing (example based on time of day)
/*
if (date('H', strtotime($start_time)) >= 17 && date('H', strtotime($start_time)) < 20) { // 5 PM to 8 PM
    $surge_multiplier = 1.2; // 20% surge
    $fare *= $surge_multiplier;
}
*/

// Round the fare to two decimal places
$fare = round($fare, 2);

// Set the response header to JSON
header('Content-Type: application/json');

// Return the fare as JSON
echo json_encode(['status' => 'success', 'fare' => $fare]);

// Close connection
$conn->close();

?>