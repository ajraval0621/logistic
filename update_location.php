<?php
// filepath: c:\Users\oquia\OneDrive\Desktop\xampp\htdocs\logistic_2\update_location.php
require_once 'config.php';

session_start(); // Start the session (if not already started)

// Check if the user is logged in and is a driver
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'driver') {
    // If not logged in or not a driver, return an error
    http_response_code(403); // Forbidden
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $driver_id = $_SESSION['user_id']; // Use the logged-in driver's ID
    $latitude = $_POST['latitude'];
    $longitude = $_POST['longitude'];

    // Validate data
    if ($latitude === null || $longitude === null) {
        http_response_code(400); // Bad Request
        echo json_encode(['status' => 'error', 'message' => 'Latitude and longitude are required']);
        exit;
    }

    // Validate that latitude and longitude are numbers
    if (!is_numeric($latitude) || !is_numeric($longitude)) {
        http_response_code(400); // Bad Request
        echo json_encode(['status' => 'error', 'message' => 'Latitude and longitude must be numeric values']);
        exit;
    }

    $stmt = $conn->prepare("UPDATE drivers SET current_latitude = ?, current_longitude = ? WHERE id = ?");

    // Check if the prepare statement was successful
    if ($stmt === false) {
        http_response_code(500); // Internal Server Error
        echo json_encode(['status' => 'error', 'message' => 'Prepare statement failed: ' . $conn->error]);
        exit;
    }

    $stmt->bind_param("ddi", $latitude, $longitude, $driver_id);

    // Execute the statement
    if ($stmt->execute()) {
        // If update successful, return success message
        echo json_encode(['status' => 'success', 'message' => 'Location updated successfully']);
    } else {
        // If update failed, return error message
        http_response_code(500); // Internal Server Error
        echo json_encode(['status' => 'error', 'message' => 'Location update failed: ' . $stmt->error]);
    }

    $stmt->close();
} else {
    echo "Invalid request";
}

$conn->close();
?>