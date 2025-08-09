<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit;
}

$vehicle_type = $_GET['vehicle'] ?? '';

// Get customer info
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$stmt = $conn->prepare("SELECT balance, name FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book a Ride | Fleet Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://maps.googleapis.com/maps/api/js?key=<?= GOOGLE_MAPS_API_KEY ?>&libraries=places"></script>
    <style>
        :root {
            --primary: #ff9000;
            --primary-light: #ffb347;
            --primary-dark: #ff7600;
            --bg-dark: #121212;
            --bg-light: #1e1e1e;
            --surface: #242424;
            --text-light: #ffffff;
            --text-muted: #999999;
            --shadow-sm: 0 2px 8px rgba(0,0,0,0.2);
            --shadow-md: 0 4px 12px rgba(0,0,0,0.3);
        }

        body {
            background: var(--bg-dark);
            color: var(--text-light);
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 20px;
            min-height: 100vh;
        }

        .booking-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .map-container {
            height: 400px;
            background: var(--surface);
            border-radius: 12px;
            margin-bottom: 20px;
            position: relative;
            overflow: hidden;
        }

        #map {
            height: 100%;
            width: 100%;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--primary);
            font-weight: 500;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            background: var(--surface);
            border: 2px solid var(--bg-light);
            border-radius: 8px;
            color: var(--text-light);
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .form-group input:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(255, 144, 0, 0.2);
        }

        .fare-estimate {
            background: var(--surface);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .fare-estimate span {
            font-size: 18px;
            color: var(--primary);
            font-weight: 500;
        }

        button[type="submit"] {
            background: var(--primary);
            color: var(--bg-dark);
            border: none;
            padding: 16px 32px;
            border-radius: 8px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: all 0.3s ease;
        }

        button[type="submit"]:hover {
            background: var(--primary-light);
            transform: translateY(-2px);
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--text-light);
            text-decoration: none;
            margin-bottom: 20px;
            transition: color 0.3s ease;
        }

        .back-btn:hover {
            color: var(--primary);
        }
    </style>
</head>
<body>
    <div class="booking-container">
        <a href="customer_dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        <h2>Book a <?= ucfirst(str_replace('-', ' ', $vehicle_type)) ?></h2>
        <div class="map-container">
            <div id="map"></div>
        </div>
        <form id="bookingForm" onsubmit="return submitBooking(event)">
            <input type="hidden" name="vehicle_type" value="<?= htmlspecialchars($vehicle_type) ?>">
            <div class="form-group">
                <label><i class="fas fa-map-marker-alt"></i> Pickup Location</label>
                <input type="text" id="pickupLocation" required placeholder="Enter pickup location">
            </div>
            <div class="form-group">
                <label><i class="fas fa-location-arrow"></i> Destination</label>
                <input type="text" id="destination" required placeholder="Enter destination">
            </div>
            <div class="fare-estimate">
                <span>Estimated Fare: ₱<span id="fareAmount">0.00</span></span>
                <span>Available Balance: ₱<?= number_format($customer['balance'], 2) ?></span>
            </div>
            <button type="submit">Book Now</button>
        </form>
    </div>

    <script>
        let map, pickupAutocomplete, destinationAutocomplete;
        let pickupMarker, destinationMarker;
        let directionsService, directionsRenderer;

        function initMap() {
            // Initialize map
            map = new google.maps.Map(document.getElementById('map'), {
                center: { lat: 14.5995, lng: 120.9842 }, // Manila coordinates
                zoom: 13,
                styles: [
                    { elementType: "geometry", stylers: [{ color: "#242f3e" }] },
                    { elementType: "labels.text.stroke", stylers: [{ color: "#242f3e" }] },
                    { elementType: "labels.text.fill", stylers: [{ color: "#746855" }] },
                ]
            });

            // Initialize directions service
            directionsService = new google.maps.DirectionsService();
            directionsRenderer = new google.maps.DirectionsRenderer({
                map: map,
                suppressMarkers: true
            });

            // Initialize autocomplete
            setupAutocomplete();
        }

        function setupAutocomplete() {
            pickupAutocomplete = new google.maps.places.Autocomplete(
                document.getElementById('pickupLocation'),
                { types: ['geocode'] }
            );

            destinationAutocomplete = new google.maps.places.Autocomplete(
                document.getElementById('destination'),
                { types: ['geocode'] }
            );

            pickupAutocomplete.addListener('place_changed', updateRoute);
            destinationAutocomplete.addListener('place_changed', updateRoute);
        }

        function updateRoute() {
            const pickup = pickupAutocomplete.getPlace();
            const destination = destinationAutocomplete.getPlace();

            if (!pickup || !pickup.geometry || !destination || !destination.geometry) {
                return;
            }

            // Update markers
            if (pickupMarker) pickupMarker.setMap(null);
            if (destinationMarker) destinationMarker.setMap(null);

            pickupMarker = new google.maps.Marker({
                map: map,
                position: pickup.geometry.location,
                icon: {
                    url: 'https://maps.google.com/mapfiles/ms/icons/green-dot.png'
                }
            });

            destinationMarker = new google.maps.Marker({
                map: map,
                position: destination.geometry.location,
                icon: {
                    url: 'https://maps.google.com/mapfiles/ms/icons/red-dot.png'
                }
            });

            // Calculate route
            directionsService.route(
                {
                    origin: pickup.geometry.location,
                    destination: destination.geometry.location,
                    travelMode: google.maps.TravelMode.DRIVING
                },
                (response, status) => {
                    if (status === 'OK') {
                        directionsRenderer.setDirections(response);
                        calculateFare(response.routes[0].legs[0].distance.value);
                    }
                }
            );
        }

        function calculateFare(distanceInMeters) {
            const baseRates = {
                'taxi': 40,
                'grab-taxi': 50,
                'sedan': 80,
                'suv': 100,
                'van': 150,
                'motorcycle': 35,
                'tricycle': 30,
                'bus': 500,
                'cargo': 200
            };

            const distanceInKm = distanceInMeters / 1000;
            const baseRate = baseRates['<?= $vehicle_type ?>'] || 40;
            const perKmRate = 13.50;
            const fare = baseRate + (distanceInKm * perKmRate);

            document.getElementById('fareAmount').textContent = fare.toFixed(2);
        }

        function submitBooking(event) {
            event.preventDefault();
            
            const pickup = pickupAutocomplete.getPlace();
            const destination = destinationAutocomplete.getPlace();
            const fare = parseFloat(document.getElementById('fareAmount').textContent);
            const balance = <?= $customer['balance'] ?>;

            if (!pickup || !destination) {
                alert('Please select valid locations');
                return false;
            }

            if (fare > balance) {
                alert('Insufficient balance. Please load your account.');
                return false;
            }

            // Submit booking data
            const formData = {
                pickup_lat: pickup.geometry.location.lat(),
                pickup_lng: pickup.geometry.location.lng(),
                pickup_address: pickup.formatted_address,
                destination_lat: destination.geometry.location.lat(),
                destination_lng: destination.geometry.location.lng(),
                destination_address: destination.formatted_address,
                vehicle_type: '<?= $vehicle_type ?>',
                estimated_fare: fare
            };

            fetch('process_booking.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(formData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.href = 'booking_confirmation.php?id=' + data.booking_id;
                } else {
                    alert('Booking failed: ' + data.message);
                }
            })
            .catch(error => {
                alert('Error processing booking');
                console.error('Error:', error);
            });

            return false;
        }

        // Initialize map when page loads
        window.onload = initMap;
    </script>
</body>
</html>