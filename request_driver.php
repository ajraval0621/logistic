<?php
// filepath: c:\Users\oquia\OneDrive\Desktop\xampp\htdocs\LOGISTIC_2\request_driver.php

session_start(); // Make sure to start the session
$conn = new mysqli("localhost", "root", "", "logistic_db");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if customer is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    echo "Error: You must be logged in as a customer to request a driver.";
    exit;
}

// Get customer ID
$customer_id = $_SESSION['user_id'];

// Get customer's location and destination from POST data
$customer_latitude = $_POST['latitude'] ?? null;
$customer_longitude = $_POST['longitude'] ?? null;
$destination_latitude = $_POST['destination_latitude'] ?? null;
$destination_longitude = $_POST['destination_longitude'] ?? null;
$radius = 5; // Kilometers

// Validate input
if ($customer_latitude === null || $customer_longitude === null || $destination_latitude === null || $destination_longitude === null) {
    echo "Error: Please provide pickup and destination locations.";
    exit;
}

// Prepare the SQL query to find nearby drivers
$sql = "SELECT
            id,
            name,
            latitude,
            longitude,
            (
                6371 * acos(
                    cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) +
                    sin(radians(?)) * sin(radians(latitude))
                )
            ) AS distance
        FROM users
        WHERE role = 'driver'
        AND available = TRUE
        HAVING distance < $radius
        ORDER BY distance ASC";

// Prepare the statement
$stmt = $conn->prepare($sql);

// Bind the parameters
$stmt->bind_param("ddd", $customer_latitude, $customer_longitude, $customer_latitude);

// Execute the query
$stmt->execute();

// Get the result
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Output the drivers
    echo "<h2>Nearby Drivers:</h2>";
    while($row = $result->fetch_assoc()) {
        echo "id: " . $row["id"]. " - Name: " . $row["name"]. " - Distance: " . $row["distance"]. "<br>";

        // TODO: Implement notification system (WebSockets, Push Notifications)
        // to alert the drivers about the new request.
    }

    // Store the request in the database (requests table)
    $insert_sql = "INSERT INTO requests (customer_id, pickup_latitude, pickup_longitude, destination_latitude, destination_longitude, status) VALUES (?, ?, ?, ?, ?, 'pending')";
    $insert_stmt = $conn->prepare($insert_sql);
    $insert_stmt->bind_param("ddddd", $customer_id, $customer_latitude, $customer_longitude, $destination_latitude, $destination_longitude);
    $insert_stmt->execute();
    $insert_stmt->close();

} else {
    echo "No drivers found nearby.";
}

// Close the statement
$stmt->close();

$conn->close();

?>