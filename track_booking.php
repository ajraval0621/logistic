<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit;
}

$booking_id = $_GET['id'] ?? 0;
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Get booking details with driver info
$stmt = $conn->prepare("
    SELECT 
        b.*,
        d.name as driver_name,
        d.phone as driver_phone,
        v.model as vehicle_model,
        v.plate_number,
        dl.driver_lat,
        dl.driver_lng
    FROM bookings b
    LEFT JOIN drivers d ON b.driver_id = d.id
    LEFT JOIN vehicles v ON d.vehicle_id = v.id
    LEFT JOIN driver_locations dl ON b.id = dl.booking_id
    WHERE b.id = ? AND b.customer_id = ?
    ORDER BY dl.updated_at DESC
    LIMIT 1
");

$stmt->bind_param("ii", $booking_id, $_SESSION['user_id']);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Booking | Fleet Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://maps.googleapis.com/maps/api/js?key=<?= GOOGLE_MAPS_API_KEY ?>&libraries=places"></script>
    <style>
        :root {
            --primary: #ff9000;
            --surface: #242424;
            --bg-dark: #121212;
            --text-light: #ffffff;
        }

        .tracking-container {
            display: grid;
            grid-template-columns: 350px 1fr;
            height: 100vh;
            background: var(--bg-dark);
            color: var(--text-light);
        }

        .tracking-sidebar {
            background: var(--surface);
            padding: 1.5rem;
            overflow-y: auto;
        }

        .map-container {
            height: 100%;
            position: relative;
        }

        #map {
            height: 100%;
            width: 100%;
        }

        .tracking-header {
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-light);
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            background: rgba(255,255,255,0.1);
        }

        .booking-details {
            background: rgba(255,255,255,0.05);
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
        }

        .detail-item {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .detail-item:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }

        .detail-item i {
            color: var(--primary);
            width: 24px;
            text-align: center;
        }

        .detail-content small {
            display: block;
            color: rgba(255,255,255,0.6);
            margin-bottom: 0.25rem;
        }
    </style>
</head>
<body>
    <div class="tracking-container">
        <div class="tracking-sidebar">
            <div class="tracking-header">
                <a href="active_bookings.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i>
                    Back to Bookings
                </a>
            </div>

            <div class="booking-details">
                <h3>Trip Details</h3>
                <div class="detail-item">
                    <i class="fas fa-map-marker-alt"></i>
                    <div class="detail-content">
                        <small>Pickup Location</small>
                        <div><?= htmlspecialchars($booking['pickup_location']) ?></div>
                    </div>
                </div>
                <div class="detail-item">
                    <i class="fas fa-location-arrow"></i>
                    <div class="detail-content">
                        <small>Destination</small>
                        <div><?= htmlspecialchars($booking['destination_location']) ?></div>
                    </div>
                </div>
            </div>

            <div class="booking-details">
                <h3>Driver Details</h3>
                <div class="detail-item">
                    <i class="fas fa-user"></i>
                    <div class="detail-content">
                        <small>Driver Name</small>
                        <div><?= htmlspecialchars($booking['driver_name']) ?></div>
                    </div>
                </div>
                <div class="detail-item">
                    <i class="fas fa-car"></i>
                    <div class="detail-content">
                        <small>Vehicle</small>
                        <div><?= htmlspecialchars($booking['vehicle_model']) ?> (<?= htmlspecialchars($booking['plate_number']) ?>)</div>
                    </div>
                </div>
                <div class="detail-item">
                    <i class="fas fa-phone"></i>
                    <div class="detail-content">
                        <small>Contact Number</small>
                        <div><?= htmlspecialchars($booking['driver_phone']) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="map-container">
            <div id="map"></div>
        </div>
    </div>

    <script>
        let map, driverMarker, directionsService, directionsRenderer;
        const initialLocation = {
            lat: <?= $booking['driver_lat'] ?? 14.5995 ?>,
            lng: <?= $booking['driver_lng'] ?? 120.9842 ?>
        };

        function initMap() {
            // Initialize map
            map = new google.maps.Map(document.getElementById('map'), {
                center: initialLocation,
                zoom: 15,
                styles: [
                    { elementType: "geometry", stylers: [{ color: "#242f3e" }] },
                    { elementType: "labels.text.stroke", stylers: [{ color: "#242f3e" }] },
                    { elementType: "labels.text.fill", stylers: [{ color: "#746855" }] }
                ]
            });

            // Initialize directions service
            directionsService = new google.maps.DirectionsService();
            directionsRenderer = new google.maps.DirectionsRenderer({
                map: map,
                suppressMarkers: true
            });

            // Add driver marker
            driverMarker = new google.maps.Marker({
                position: initialLocation,
                map: map,
                icon: {
                    url: 'https://maps.google.com/mapfiles/ms/icons/yellow-dot.png'
                },
                title: 'Driver Location'
            });

            // Update driver location every 5 seconds
            setInterval(updateDriverLocation, 5000);
        }

        function updateDriverLocation() {
            fetch('get_driver_location.php?booking_id=<?= $booking_id ?>')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const newPos = new google.maps.LatLng(data.lat, data.lng);
                        driverMarker.setPosition(newPos);
                        map.panTo(newPos);
                    }
                })
                .catch(error => console.error('Error updating location:', error));
        }

        // Initialize map when page loads
        window.onload = initMap;
    </script>
</body>
</html>