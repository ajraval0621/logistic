<?php
// filepath: c:\Users\oquia\OneDrive\Desktop\xampp\htdocs\LOGISTIC_2\trip_details.php

session_start();

// Check if the user is logged in and is a driver
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'driver') {
    // If not logged in or not a driver, redirect to login page
    header("Location: login.php");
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
    die("Connection failed: " . $conn->connect_error);
}

// Get trip ID from the query string
$trip_id = $_GET['id'] ?? null;

// Validate trip ID
if ($trip_id === null || !is_numeric($trip_id)) {
    echo "Invalid trip ID.";
    exit;
}

$trip_id = intval($trip_id); // Ensure trip_id is an integer

// Get driver ID from session
$driver_id = $_SESSION['user_id'];

// Fetch trip details from the database
$sql = "SELECT r.id, r.start_location, r.end_location, r.start_time, r.end_time, r.distance, r.notes, r.status, v.plate_number
        FROM reservations r
        JOIN vehicles v ON r.vehicle_id = v.id
        WHERE r.id = ? AND r.driver_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $trip_id, $driver_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "Trip not found or you are not authorized to view this trip.";
    exit;
}

$trip = $result->fetch_assoc();

// Handle form submission for updating trip status
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $new_status = $_POST['status'] ?? '';

    // Validate the new status
    if (in_array($new_status, ['pending', 'in progress', 'completed', 'cancelled'])) {
        // Update the trip status in the database
        $update_sql = "UPDATE reservations SET status = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("si", $new_status, $trip_id);

        if ($update_stmt->execute()) {
            // Status updated successfully, refresh the page to show the updated status
            header("Location: trip_details.php?id=" . $trip_id);
            exit;
        } else {
            echo "Error updating trip status: " . $update_stmt->error;
        }

        $update_stmt->close();
    } else {
        echo "Invalid trip status.";
    }
}

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Trip Details | Fleet & Transportation Operations</title>
    <style>
        body {
            background: #181818;
            color: #fff;
            font-family: 'Segoe UI', Arial, sans-serif;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 800px;
            margin: 40px auto;
            background: #232323;
            border-radius: 12px;
            box-shadow: 0 2px 12px #000a;
            padding: 32px;
        }

        h2 {
            color: #ff9000;
            margin-bottom: 24px;
            letter-spacing: 1px;
        }

        .trip-info {
            margin-bottom: 24px;
        }

        .trip-info p {
            margin-bottom: 8px;
            line-height: 1.6;
        }

        .trip-info strong {
            color: #ff9000;
            margin-right: 8px;
        }

        .status-form {
            margin-bottom: 24px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #ff9000;
        }

        select {
            padding: 12px;
            border-radius: 6px;
            border: 1px solid #333;
            background: #181818;
            color: #fff;
            font-size: 16px;
            width: 200px;
            margin-bottom: 16px;
        }

        button {
            background: #ff9000;
            color: #181818;
            border: none;
            padding: 12px 24px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s ease;
        }

        button:hover {
            background-color: #f57c00;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 18px;
            color: #ff9000;
            text-decoration: none;
            font-weight: 600;
        }

        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <a class="back-link" href="driver_trips.php">&larr; Back to My Trips</a>
        <h2>Trip Details</h2>

        <div class="trip-info">
            <p><strong>Start Location:</strong> <?= htmlspecialchars($trip['start_location']) ?></p>
            <p><strong>Destination:</strong> <?= htmlspecialchars($trip['end_location']) ?></p>
            <p><strong>Start Time:</strong> <?= htmlspecialchars($trip['start_time']) ?></p>
            <p><strong>End Time:</strong> <?= htmlspecialchars($trip['end_time']) ?></p>
            <p><strong>Distance:</strong> <?= htmlspecialchars($trip['distance']) ?> km</p>
            <p><strong>Notes:</strong> <?= nl2br(htmlspecialchars($trip['notes'])) ?></p>
            <p><strong>Vehicle:</strong> <?= htmlspecialchars($trip['plate_number']) ?></p>
        </div>

        <div class="status-form">
            <form method="POST">
                <label for="status">Update Status:</label>
                <select name="status" id="status">
                    <option value="pending" <?= ($trip['status'] === 'pending') ? 'selected' : '' ?>>Pending</option>
                    <option value="in progress" <?= ($trip['status'] === 'in progress') ? 'selected' : '' ?>>In Progress</option>
                    <option value="completed" <?= ($trip['status'] === 'completed') ? 'selected' : '' ?>>Completed</option>
                    <option value="cancelled" <?= ($trip['status'] === 'cancelled') ? 'selected' : '' ?>>Cancelled</option>
                </select>
                <button type="submit">Update</button>
            </form>
        </div>

        <p><strong>Current Status:</strong> <?= htmlspecialchars(ucfirst($trip['status'])) ?></p>
    </div>
</body>
</html>