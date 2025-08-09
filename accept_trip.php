<?php
// filepath: c:\Users\oquia\OneDrive\Desktop\xampp\htdocs\LOGISTIC_2\accept_trip.php

session_start();

// Check if the user is logged in and is a driver
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'driver') {
    // If not logged in or not a driver, return an error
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
$trip_id = $_POST['trip_id'] ?? null;
$driver_id = $_SESSION['user_id']; // Get driver ID from session

// Validate data
if ($trip_id === null || !is_numeric($trip_id)) {
    http_response_code(400); // Bad Request
    echo json_encode(['status' => 'error', 'message' => 'Trip ID is required and must be numeric']);
    exit;
}

$trip_id = intval($trip_id); // Convert trip_id to integer

// Prepare and execute the SQL query to update the reservation with the driver ID
$sql = "UPDATE reservations SET driver_id = ? WHERE id = ? AND driver_id IS NULL"; // Only accept if no driver is assigned yet

$stmt = $conn->prepare($sql);

// Check if the prepare statement was successful
if ($stmt === false) {
    http_response_code(500); // Internal Server Error
    echo json_encode(['status' => 'error', 'message' => 'Prepare statement failed: ' . $conn->error]);
    exit;
}

$stmt->bind_param("ii", $driver_id, $trip_id);

// Execute the statement
if ($stmt->execute()) {
    // Check if any rows were affected (i.e., if the trip was found and updated)
    if ($stmt->affected_rows > 0) {
        // If update successful, return success message
        echo json_encode(['status' => 'success', 'message' => 'Trip accepted successfully']);
    } else {
        // If no rows were affected, it means the trip was not found or already assigned
        http_response_code(404); // Not Found
        echo json_encode(['status' => 'error', 'message' => 'Trip not found or already accepted by another driver']);
    }
} else {
    // If update failed, return error message
    http_response_code(500); // Internal Server Error
    echo json_encode(['status' => 'error', 'message' => 'Trip acceptance failed: ' . $stmt->error]);
}

// Close statement and connection
$stmt->close();
$conn->close();

?>