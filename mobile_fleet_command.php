<?php
// filepath: c:\Users\oquia\OneDrive\Desktop\xampp\htdocs\logistic_2\mobile_fleet_command.php
session_start();
require_once 'config.php';

// Role verification
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Define Google Maps API Key
if (!defined('GOOGLE_MAPS_API_KEY')) {
    define('GOOGLE_MAPS_API_KEY', 'AIzaSyC42isFU5ShUbSe23IQL9dZ3lWaVTBT8vo');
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mobile Fleet Command | Fleet Management</title>
    <style>
        #map {
            height: 600px;
            width: 100%;
        }

        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #181818; /* Black background */
            color: #fff; /* White text */
        }

        .container {
            width: 80%;
            margin: 20px auto;
            background-color: #232323; /* Darker background for container */
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.3); /* Darker shadow */
        }

        h1 {
            text-align: center;
            color: #ff9000; /* Orange header */
        }

        a {
            color: #ff9000; /* Orange link color */
            text-decoration: none;
        }

        a:hover {
            text-decoration: underline;
        }

        .back-button {
            display: block;
            margin-bottom: 20px;
        }

        .driver-count {
            text-align: center;
            font-size: 1.1em;
            color: #aaa;
            margin-bottom: 10px;
        }

        .track-button {
            background-color: #ff9000;
            color: #181818;
            border: none;
            padding: 5px 10px;
            cursor: pointer;
            border-radius: 5px;
            font-weight: bold;
        }

        .driver-list {
            list-style: none;
            padding: 0;
            margin-bottom: 20px;
        }

        .driver-list li {
            margin-bottom: 5px;
        }

        #search-container {
            margin-bottom: 10px;
            display: flex;
        }

        #search-input {
            padding: 5px;
            border-radius: 5px;
            border: 1px solid #555;
            background-color: #333;
            color: #fff;
            flex-grow: 1;
        }

        #search-button {
            background-color: #ff9000;
            color: #181818;
            border: none;
            padding: 5px 10px;
            cursor: pointer;
            border-radius: 5px;
            font-weight: bold;
            margin-left: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="superadmin_dashboard.php" class="back-button">&laquo; Back to Dashboard</a>
        <h1>Mobile Fleet Command</h1>
        <div class="driver-count">Tracking <b><?= count($drivers) ?></b> drivers</div>

        <div id="search-container">
            <input type="text" id="search-input" placeholder="Search driver...">
            <button id="search-button" onclick="searchDriver()">Search</button>
        </div>

        <div id="map"></div>
    </div>

    <script>
        let map;
        let drivers = <?= json_encode($drivers) ?>; // Pass drivers to JavaScript
        let markers = [];
        let activeMarker = null; // Store the currently active marker

        function initMap() {
            map = new google.maps.Map(document.getElementById("map"), {
                center: { lat: 0, lng: 0 },
                zoom: 7,
                mapId: 'MY_MAP_ID'
            });

            // Add markers for all drivers (initially)
            drivers.forEach(driver => {
                addMarker(driver.current_latitude, driver.current_longitude, driver.name + ' ' + driver.surname);
            });
        }

        function addMarker(latitude, longitude, title) {
            const marker = new google.maps.Marker({
                position: { lat: parseFloat(latitude), lng: parseFloat(longitude) },
                map: map,
                title: title,
                icon: "http://maps.google.com/mapfiles/ms/icons/red-dot.png"
            });
            markers.push(marker);
        }

        function trackDriver(latitude, longitude) {
            map.setCenter({ lat: parseFloat(latitude), lng: parseFloat(longitude) });
            map.setZoom(15); // Optional: Zoom in for a closer view
        }

        function searchDriver() {
            let searchTerm = document.getElementById('search-input').value.toLowerCase();
            if (searchTerm) {
                let foundDriver = drivers.find(driver =>
                    (driver.name + ' ' + driver.surname).toLowerCase().includes(searchTerm)
                );
                if (foundDriver) {
                    trackDriver(foundDriver.current_latitude, foundDriver.current_longitude);
                } else {
                    alert("Driver not found.");
                }
            }
        }
    </script>
    <script src="https://maps.googleapis.com/maps/api/js?key=<?= GOOGLE_MAPS_API_KEY ?>&callback=initMap" async defer></script>
</body>
</html>