<?php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard | Fleet Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://maps.googleapis.com/maps/api/js?key=<?= GOOGLE_MAPS_API_KEY ?>&libraries=places"></script>
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        /* Navigation Styles */
.sidebar nav {
    display: flex;
    flex-direction: column;
    padding: 1rem;
    gap: 0.5rem;
}

.sidebar nav a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    color: #ffffff;
    text-decoration: none;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.sidebar nav a:hover {
    background: rgba(255, 140, 0, 0.1);
    color: #ff8c00;
}

.sidebar nav a.active {
    background: #ff8c00;
    color: #ffffff;
}

.sidebar nav a i {
    width: 20px;
    text-align: center;
}

.notification-badge {
    background: #ff3b30;
    color: white;
    border-radius: 50%;
    padding: 2px 6px;
    font-size: 0.75rem;
    margin-left: auto;
}

.sidebar-footer {
    margin-top: auto;
    padding: 1rem;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.logout-btn {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    color: #ff3b30;
    text-decoration: none;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.logout-btn:hover {
    background: rgba(255, 59, 48, 0.1);
}
    </style>
</head>
<body>
    <div class="dashboard-container">
        <aside class="sidebar">
            <div class="brand">
                <i class="fas fa-taxi"></i>
                <h1>Fleet Management</h1>
            </div>
            <nav>
                <a href="customer_dashboard.php" class="<?= $current_page === 'dashboard' ? 'active' : '' ?>">
                    <i class="fas fa-home"></i>
                    Dashboard
                </a>
                <a href="trip_history.php" class="<?= $current_page === 'trips' ? 'active' : '' ?>">
                    <i class="fas fa-history"></i>
                    Trip History
                </a>
                <a href="customer_profile.php" class="<?= $current_page === 'profile' ? 'active' : '' ?>">
                    <i class="fas fa-user"></i>
                    Profile
                </a>
                <a href="customer_bookings.php" class="<?= $current_page === 'bookings' ? 'active' : '' ?>">
                    <i class="fas fa-calendar-alt"></i>
                    My Bookings
                </a>
                <a href="favorite_locations.php" class="<?= $current_page === 'favorites' ? 'active' : '' ?>">
                    <i class="fas fa-heart"></i>
                    Saved Locations
                </a>
                <a href="notifications.php" class="<?= $current_page === 'notifications' ? 'active' : '' ?>">
                    <i class="fas fa-bell"></i>
                    Notifications
                    <?php if ($unread_notifications > 0): ?>
                        <span class="notification-badge"><?= $unread_notifications ?></span>
                    <?php endif; ?>
                </a>
                <a href="payment_methods.php" class="<?= $current_page === 'payments' ? 'active' : '' ?>">
                    <i class="fas fa-credit-card"></i>
                    Payment Methods
                </a>
                <a href="customer_settings.php" class="<?= $current_page === 'settings' ? 'active' : '' ?>">
                    <i class="fas fa-cog"></i>
                    Settings
                </a>
                <a href="help_support.php" class="<?= $current_page === 'support' ? 'active' : '' ?>">
                    <i class="fas fa-question-circle"></i>
                    Help & Support
                </a>
            </nav>
            <div class="sidebar-footer">
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </div>
        </aside>

        <main class="main-content">
            <header class="top-bar">
                <div class="user-welcome">
                    <h2>Welcome, <?= htmlspecialchars($customer['name']) ?></h2>
                    <span class="trip-count"><?= (int)$customer['completed_trips'] ?> trips completed</span>
                </div>
                <div class="user-actions">
                    <span class="user-phone">
                        <i class="fas fa-phone"></i>
                        <?= htmlspecialchars($customer['phone']) ?>
                    </span>
                    <a href="logout.php" class="btn btn-logout">
                        <i class="fas fa-sign-out-alt"></i>
                        Logout
                    </a>
                </div>
            </header>

            <div class="ride-request-section">
                <div class="controls-container">
                    <h3><i class="fas fa-map-marker-alt"></i> Request a Ride</h3>
                    <div class="location-inputs">
                        <div class="input-group">
                            <i class="fas fa-dot-circle text-success"></i>
                            <input type="text" id="pickup" class="location-input" placeholder="Enter pickup location">
                        </div>
                        <div class="input-group">
                            <i class="fas fa-map-pin text-danger"></i>
                            <input type="text" id="destination" class="location-input" placeholder="Enter destination">
                        </div>
                    </div>
                    <button id="requestRide" class="btn btn-primary btn-block">
                        <i class="fas fa-taxi"></i> Request Ride
                    </button>
                </div>

                <div class="map-container">
                    <div id="map"></div>
                </div>
            </div>

            <?php if ($active_reservation): ?>
            <div class="active-ride-container">
                <h3>Current Ride</h3>
                <div class="ride-details">
                    <div class="status-section">
                        <div class="status-badge status-<?= $active_reservation['status'] ?>">
                            <?= ucfirst($active_reservation['status']) ?>
                        </div>
                        <div class="ride-progress">
                            <div class="progress-bar" style="width: <?= 
                                $active_reservation['status'] === 'pending' ? '25%' : 
                                ($active_reservation['status'] === 'accepted' ? '50%' : 
                                ($active_reservation['status'] === 'in_progress' ? '75%' : '100%')) 
                            ?>"></div>
                        </div>
                    </div>

                    <?php if ($active_reservation['driver_name']): ?>
                    <div class="driver-details">
                        <div class="driver-info">
                            <div class="driver-avatar">
                                <i class="fas fa-user"></i>
                            </div>
                            <div>
                                <h4><?= htmlspecialchars($active_reservation['driver_name']) ?></h4>
                                <div class="rating">
                                    <?php for($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star <?= $i <= $active_reservation['driver_rating'] ? 'rated' : '' ?>"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                        </div>
                        <div class="vehicle-info">
                            <i class="fas fa-car"></i>
                            <span><?= htmlspecialchars($active_reservation['model']) ?></span>
                            <span class="plate-number"><?= htmlspecialchars($active_reservation['plate_number']) ?></span>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="finding-driver">
                        <div class="loader"></div>
                        <p>Finding the best driver for you...</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>
    <script>
        function requestRide() {
    const pickupInput = document.getElementById('pickup');
    const destinationInput = document.getElementById('destination');
    
    pickup_location = pickupInput.value.trim();
    destination_location = destinationInput.value.trim();

    // Clear previous errors
    pickupInput.classList.remove('error');
    destinationInput.classList.remove('error');
    
    let hasError = false;

    if (!pickup_location) {
        pickupInput.classList.add('error');
        showError('Please enter pickup location');
        hasError = true;
    }

    if (!destination_location) {
        destinationInput.classList.add('error');
        showError('Please enter destination location');
        hasError = true;
    }

    if (hasError) return;

    // Show loading state
    const requestButton = document.getElementById('requestRide');
    requestButton.disabled = true;
    requestButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';

    const geocoder = new google.maps.Geocoder();
    
    // Geocode pickup location
    geocoder.geocode({ address: pickup_location }, (pickup_results, pickup_status) => {
        if (pickup_status !== 'OK') {
            showError('Invalid pickup location');
            resetButton();
            return;
        }

        // Geocode destination location
        geocoder.geocode({ address: destination_location }, (dest_results, dest_status) => {
            if (dest_status !== 'OK') {
                showError('Invalid destination location');
                resetButton();
                return;
            }

            const pickup_coords = pickup_results[0].geometry.location;
            const dest_coords = dest_results[0].geometry.location;

            // Show route on map
            showRoute(pickup_coords, dest_coords);

            // Send request to server
            sendRideRequest(pickup_coords, dest_coords);
        });
    });
}

function showError(message) {
    // Create error message element if it doesn't exist
    let errorDiv = document.getElementById('error-message');
    if (!errorDiv) {
        errorDiv = document.createElement('div');
        errorDiv.id = 'error-message';
        errorDiv.className = 'error-message';
        document.querySelector('.controls-container').appendChild(errorDiv);
    }
    errorDiv.textContent = message;
    errorDiv.style.display = 'block';

    // Hide error after 3 seconds
    setTimeout(() => {
        errorDiv.style.display = 'none';
    }, 3000);
}

function resetButton() {
    const requestButton = document.getElementById('requestRide');
    requestButton.disabled = false;
    requestButton.innerHTML = '<i class="fas fa-taxi"></i> Request Ride';
}

function showRoute(pickup_coords, dest_coords) {
    directionsService.route({
        origin: pickup_coords,
        destination: dest_coords,
        travelMode: 'DRIVING'
    }, (response, status) => {
        if (status === 'OK') {
            directionsRenderer.setDirections(response);
            setPickupMarker(pickup_coords);
            setDestinationMarker(dest_coords);
            
            // Fit map to show entire route
            const bounds = new google.maps.LatLngBounds();
            bounds.extend(pickup_coords);
            bounds.extend(dest_coords);
            map.fitBounds(bounds);
        }
    });
}

function sendRideRequest(pickup_coords, dest_coords) {
    fetch('customer_dashboard.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            'request_ride': '1',
            'pickup_latitude': pickup_coords.lat(),
            'pickup_longitude': pickup_coords.lng(),
            'destination_latitude': dest_coords.lat(),
            'destination_longitude': dest_coords.lng(),
            'pickup_location': pickup_location,
            'destination_location': destination_location
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            showError(data.error || 'Failed to request ride');
            resetButton();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showError('Network error. Please try again.');
        resetButton();
    });
}
    </script>

    <script src="assets/js/customer_dashboard.js"></script>
</body>
</html>
