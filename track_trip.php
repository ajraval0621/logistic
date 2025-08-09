<?php
// filepath: c:\Users\oquia\OneDrive\Desktop\xampp\htdocs\LOGISTIC_2\track_trip.php

session_start();

// Check if the user is logged in and is a customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    // If not logged in or not a customer, redirect to login page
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

// Get customer ID from session
$customer_id = $_SESSION['user_id'];

// Fetch trip details from the database, including driver's location
$sql = "SELECT r.id, r.start_location, r.end_location, r.start_time, r.end_time, r.distance, r.status, v.plate_number, d.name AS driver_name, d.latitude, d.longitude
        FROM reservations r
        JOIN vehicles v ON r.vehicle_id = v.id
        JOIN drivers d ON r.driver_id = d.id
        WHERE r.id = ? AND r.customer_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $trip_id, $customer_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "Trip not found or you are not authorized to view this trip.";
    exit;
}

$trip = $result->fetch_assoc();

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Track Trip | Fleet & Transportation Operations</title>
    <style>
        body {
            background: #f0f0f0;
            color: #333;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 900px;
            margin: 40px auto;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.1);
            padding: 32px;
        }

        h2 {
            color: #3498db;
            margin-bottom: 24px;
            letter-spacing: 1px;
        }

        #map {
            height: 400px;
            margin-bottom: 20px;
        }

        .trip-info {
            margin-bottom: 20px;
        }

        .back-link {
            display: block;
            margin-top: 20px;
            color: #3498db;
            text-decoration: none;
            font-weight: 600;
        }

        .back-link:hover {
            text-decoration: underline;
        }
    </style>
    <!-- Include Google Maps API -->
    <script src="https://maps.googleapis.com/maps/api/js?key=YOUR_GOOGLE_MAPS_API_KEY&callback=initMap" async defer></script>
    <script>
        let map;

        function initMap() {
            // Check if latitude and longitude are available
            if (<?php echo isset($trip['latitude']) && isset($trip['longitude']) ? 'true' : 'false'; ?>) {
                const driverLocation = {
                    lat: <?php echo $trip['latitude']; ?>,
                    lng: <?php echo $trip['longitude']; ?>
                };

                // Create the map
                map = new google.maps.Map(document.getElementById("map"), {
                    center: driverLocation,
                    zoom: 15,
                });

                // Add a marker for the driver's location
                new google.maps.Marker({
                    position: driverLocation,
                    map: map,
                    title: "Driver Location",
                });
            } else {
                document.getElementById("map").innerHTML = "<p>Driver location not available.</p>";
            }
        }
    </script>
</head>
<body>
    <div class="container">
        <h2>Track Your Trip</h2>

        <div class="trip-info">
            <p><strong>Start Location:</strong> <?php echo htmlspecialchars($trip['start_location']); ?></p>
            <p><strong>Destination:</strong> <?php echo htmlspecialchars($trip['end_location']); ?></p>
            <p><strong>Status:</strong> <?php echo htmlspecialchars($trip['status']); ?></p>
            <p><strong>Driver:</strong> <?php echo htmlspecialchars($trip['driver_name']); ?></p>
            <p><strong>Vehicle:</strong> <?php echo htmlspecialchars($trip['plate_number']); ?></p>
        </div>

        <div id="map"></div>

        <a class="back-link" href="customer_dashboard.php">Back to Dashboard</a>
    </div>
</body>
</html>