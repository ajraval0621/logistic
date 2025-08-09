<?php
// filepath: c:\Users\oquia\OneDrive\Desktop\xampp\htdocs\logistic_2\customer_dashboard.php
require_once 'vendor/autoload.php';
?>

<?php

session_start();
require_once 'config.php';

// Role verification
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    if (isset($_POST['request_ride'])) {
        try {
            // Validate inputs
            $pickup_lat = filter_input(INPUT_POST, 'pickup_latitude', FILTER_VALIDATE_FLOAT);
            $pickup_lng = filter_input(INPUT_POST, 'pickup_longitude', FILTER_VALIDATE_FLOAT);
            $dest_lat = filter_input(INPUT_POST, 'destination_latitude', FILTER_VALIDATE_FLOAT);
            $dest_lng = filter_input(INPUT_POST, 'destination_longitude', FILTER_VALIDATE_FLOAT);
            
            if (!$pickup_lat || !$pickup_lng || !$dest_lat || !$dest_lng) {
                throw new Exception("Invalid coordinates provided");
            }

            $pickup_location = htmlspecialchars(trim($_POST['pickup_location'] ?? ''), ENT_QUOTES, 'UTF-8');
            $destination_location = htmlspecialchars(trim($_POST['destination_location'] ?? ''), ENT_QUOTES, 'UTF-8');

            if (empty($pickup_location) || empty($destination_location)) {
                throw new Exception("Location information cannot be empty");
            }

            $conn->begin_transaction();

            // Create reservation
            $stmt = $conn->prepare("INSERT INTO reservations (
                customer_id,
                pickup_latitude,
                pickup_longitude,
                destination_latitude,
                destination_longitude,
                start_location,
                end_location,
                status,
                created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())");

            $stmt->bind_param("iddddss", 
                $_SESSION['user_id'],
                $pickup_lat,
                $pickup_lng,
                $dest_lat,
                $dest_lng,
                $pickup_location,
                $destination_location
            );

            if (!$stmt->execute()) {
                throw new Exception($stmt->error);
            }

            $reservation_id = $conn->insert_id;
            $stmt->close();

            // Find nearby drivers
            $radius = 5; // 5km radius
            $stmt = $conn->prepare("SELECT 
                d.id,
                d.current_latitude,
                d.current_longitude,
                CONCAT(u.name, ' ', u.surname) as driver_name,
                d.rating,
                v.plate_number,
                v.model,
                (
                    6371 * acos(
                        cos(radians(?)) * 
                        cos(radians(d.current_latitude)) * 
                        cos(radians(d.current_longitude) - radians(?)) +
                        sin(radians(?)) * 
                        sin(radians(d.current_latitude))
                    )
                ) AS distance
            FROM drivers d
            JOIN users u ON d.user_id = u.id
            LEFT JOIN vehicles v ON d.vehicle_id = v.id
            WHERE d.is_available = TRUE
            AND d.online_status = 'Online'
            HAVING distance <= ?
            ORDER BY distance ASC");

            $stmt->bind_param("dddd", 
                $pickup_lat, 
                $pickup_lng, 
                $pickup_lat, 
                $radius
            );

            if (!$stmt->execute()) {
                throw new Exception($stmt->error);
            }

            $nearby_drivers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            $conn->commit();
            
            echo json_encode([
                'success' => true,
                'reservation_id' => $reservation_id,
                'nearby_drivers' => $nearby_drivers
            ]);
            exit;

        } catch (Exception $e) {
            $conn->rollback();
            error_log("Reservation error: " . $e->getMessage());
            echo json_encode([
                'success' => false, 
                'error' => $e->getMessage()
            ]);
            exit;
        }
    }
}

// Get customer information
$stmt = $conn->prepare("SELECT 
    u.id,
    u.name,
    u.surname,
    u.phone,
    u.balance,
    COUNT(r.id) as total_trips,
    SUM(CASE WHEN r.status = 'completed' THEN 1 ELSE 0 END) as completed_trips
FROM users u
LEFT JOIN reservations r ON u.id = r.customer_id
WHERE u.id = ? AND u.role = 'customer'
GROUP BY u.id, u.name, u.surname, u.phone");

$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get unread messages count
$unread_messages = 0; // Default value
try {
    $stmt = $conn->prepare("SELECT 
        COUNT(*) as unread_count 
        FROM messages 
        WHERE recipient_id = ? 
        AND is_read = 0");

    if ($stmt) {
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $message_data = $result->fetch_assoc();
        $unread_messages = $message_data['unread_count'];
        $stmt->close();
    }
} catch (Exception $e) {
    // Log error but continue execution
    error_log("Error checking messages: " . $e->getMessage());
}

// Get active reservation
$stmt = $conn->prepare("SELECT 
    r.*,
    CONCAT(u.name, ' ', u.surname) as driver_name,
    v.plate_number,
    v.model,
    d.current_latitude as driver_lat,
    d.current_longitude as driver_lng,
    d.rating as driver_rating
FROM reservations r
LEFT JOIN drivers d ON r.driver_id = d.id
LEFT JOIN users u ON d.user_id = u.id
LEFT JOIN vehicles v ON d.vehicle_id = v.id
WHERE r.customer_id = ? 
AND r.status IN ('pending', 'accepted', 'in_progress')
ORDER BY r.created_at DESC
LIMIT 1");

$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$active_reservation = $stmt->get_result()->fetch_assoc();
$stmt->close();

$conn->close();

// Include the HTML template

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard | Fleet Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #ff9000;
            --secondary: #ff7b00;
            --dark: #1a1a1a;
            --darker: #0f0f0f;
            --light: #ffffff;
            --gray: #999999;
            --gray-dark: #333333;
            --surface: #232323;
            --surface-light: #2a2a2a;
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.3);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            background: var(--darker);
            color: var(--light);
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 260px;
            background: #1e1e1e;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            padding: 1rem 0;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0 1.5rem;
            margin-bottom: 2rem;
        }

        .brand i {
            font-size: 24px;
            color: #ff8c00;
        }

        .brand h1 {
            color: #ff8c00;
            font-size: 1.25rem;
            margin: 0;
        }

        .sidebar nav {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            padding: 0 1rem;
        }

        .sidebar nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            color: #fff;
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
            color: #fff;
        }

        .sidebar nav a i {
            width: 20px;
            text-align: center;
        }

        .notification-badge {
            background: #ff3b30;
            color: #fff;
            padding: 2px 6px;
            border-radius: 12px;
            font-size: 0.75rem;
            margin-left: auto;
        }

        .sidebar-footer {
            padding: 1rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .logout-btn {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            color: #ff3b30;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background: rgba(255, 59, 48, 0.1);
        }

        .main-content {
            flex: 1;
            padding: 2rem;
        }

        .header {
            background: var(--surface);
            padding: 1rem 2rem;
            border-bottom: 1px solid var(--gray-dark);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .balance-container {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .balance {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--primary);
            background: var(--surface);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            box-shadow: var(--shadow-sm);
        }

        .load-btn {
            background: var(--primary);
            color: var(--bg-dark);
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }

        .load-btn:hover {
            background: var(--primary-light);
            transform: translateY(-2px);
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 1000;
        }

        .modal-content {
            background: var(--surface);
            margin: 10% auto;
            padding: 2rem;
            width: 90%;
            max-width: 500px;
            border-radius: 12px;
            position: relative;
            box-shadow: var(--shadow-lg);
        }

        .close-btn {
            position: absolute;
            right: 1rem;
            top: 1rem;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-muted);
        }

        .load-options {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin: 1.5rem 0;
        }

        .load-option {
            background: var(--bg-light);
            border: 2px solid var(--primary);
            color: var(--text-light);
            padding: 1rem;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.1rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .load-option:hover {
            background: var(--primary);
            color: var(--bg-dark);
        }

        .custom-load {
            margin-top: 1.5rem;
            display: grid;
            gap: 0.5rem;
        }

        .custom-load input {
            background: var(--bg-light);
            border: 1px solid var(--surface-light);
            color: var(--text-light);
            padding: 0.75rem;
            border-radius: 8px;
            font-size: 1rem;
        }

        .custom-load button {
            background: var(--primary);
            color: var(--bg-dark);
            border: none;
            padding: 0.75rem;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .custom-load button:hover {
            background: var(--primary-light);
        }

        .payment-methods {
            margin-top: 1.5rem;
            display: grid;
            gap: 0.5rem;
        }

        .payment-methods label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
        }

        .payment-methods input[type="radio"] {
            appearance: none;
            width: 1.2rem;
            height: 1.2rem;
            border: 2px solid var(--primary);
            border-radius: 50%;
            outline: none;
            cursor: pointer;
            transition: border-color 0.3s ease;
        }

        .payment-methods input[type="radio"]:checked {
            background-color: var(--primary);
            border: 2px solid var(--primary);
        }

        .payment-methods input[type="radio"]:focus {
            box-shadow: 0 0 0 2px rgba(255, 144, 0, 0.3);
        }

        .vehicle-types-section {
            margin: 2rem 0;
        }

        .vehicle-types-section h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            color: var(--primary);
        }

        .vehicle-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
        }

        .vehicle-card {
            background: var(--surface);
            padding: 1.5rem;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            border: 2px solid transparent;
            transform-origin: center;
        }

        .vehicle-card:hover {
            transform: translateY(-5px) scale(1.02);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
            border-color: var(--primary);
            background: var(--surface-light);
        }

        .vehicle-card i {
            font-size: 2rem;
            color: var(--primary);
            margin-bottom: 0.5rem;
            transition: transform 0.3s ease;
        }

        .vehicle-card:hover i {
            transform: scale(1.1) translateY(-2px);
            filter: drop-shadow(0 0 8px rgba(255, 144, 0, 0.4));
        }

        .vehicle-card .price {
            font-size: 1rem;
            font-weight: 500;
            color: var(--primary);
            position: absolute;
            bottom: 1rem;
            right: 1rem;
            transition: transform 0.3s ease;
        }

        .vehicle-card:hover .price {
            transform: scale(1.1);
            font-weight: 600;
        }

        .vehicle-card::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(
                45deg,
                transparent 0%,
                rgba(255, 144, 0, 0.1) 100%
            );
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .vehicle-card:hover::after {
            opacity: 1;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .vehicle-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 1rem;
            }

            .vehicle-card {
                padding: 1.25rem;
            }

            .modal-content {
                padding: 1.5rem;
            }

            .load-option {
                flex: 1 1 45%;
            }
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
                <a href="customer_dashboard.php" class="active">
                    <i class="fas fa-home"></i>
                    Dashboard
                </a>
                <a href="active_bookings.php">
                    <i class="fas fa-clock"></i>
                    Active Bookings
                </a>
                <a href="customer_trip_history.php">
                    <i class="fas fa-history"></i>
                    Trip History
                </a>
                <a href="favorite_routes.php">
                    <i class="fas fa-star"></i>
                    Favorite Routes
                </a>
                <a href="payment_methods.php">
                    <i class="fas fa-credit-card"></i>
                    Payment Methods
                </a>
                <a href="customer_profile.php">
                    <i class="fas fa-user"></i>
                    My Profile
                </a>
                <a href="customer_settings.php">
                    <i class="fas fa-cog"></i>
                    Settings
                </a>
                <a href="messages.php">
                    <i class="fas fa-envelope"></i>
                    Messages
                    <?php if ($unread_messages > 0): ?>
                        <span class="notification-badge"><?= $unread_messages ?></span>
                    <?php endif; ?>
                </a>
                <a href="emergency_contacts.php">
                    <i class="fas fa-phone-alt"></i>
                    Emergency Contacts
                </a>
            </nav>
            <div class="sidebar-footer">
                <a href="customer_help_center.php">
                    <i class="fas fa-question-circle"></i>
                    Help Center
                </a>
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </div>
        </aside>

        <main class="main-content">
            <header class="header">
                <h1>Welcome, <?= htmlspecialchars($customer['name']) ?></h1>
                <div class="user-info">
                    <div class="balance-container">
                        <span class="balance">₱<?= number_format($customer['balance'], 2) ?></span>
                        <button class="load-btn" onclick="openLoadModal()">
                            <i class="fas fa-wallet"></i> Buy Load
                        </button>
                    </div>
                </div>
            </header>

            <!-- Add Vehicle Types Section -->
            <div class="vehicle-types-section">
                <h3>Available Logistics Services</h3>
                <div class="vehicle-grid">
                    <div class="vehicle-card" onclick="selectLogisticsType('restaurant')">
                        <i class="fas fa-utensils"></i>
                        <h4>Restaurant Delivery</h4>
                        <p>Fast and secure delivery for restaurant orders</p>
                        <span class="price">Base: ₱80.00</span>
                    </div>
                    <div class="vehicle-card" onclick="selectLogisticsType('hotel')">
                        <i class="fas fa-hotel"></i>
                        <h4>Hotel Delivery</h4>
                        <p>Reliable logistics for hotel supplies and guest needs</p>
                        <span class="price">Base: ₱120.00</span>
                    </div>
                    <div class="vehicle-card" onclick="selectLogisticsType('cargo')">
                        <i class="fas fa-truck"></i>
                        <h4>General Cargo</h4>
                        <p>Heavy delivery service for bulk items</p>
                        <span class="price">Base: ₱200.00</span>
                    </div>
                </div>
            </div>

            <!-- Add Load Modal -->
            <div id="loadModal" class="modal">
                <div class="modal-content">
                    <span class="close-btn" onclick="closeLoadModal()">&times;</span>
                    <h2>Purchase Load</h2>
                    <div class="load-options">
                        <button class="load-option" onclick="selectLoad(100)">₱100</button>
                        <button class="load-option" onclick="selectLoad(200)">₱200</button>
                        <button class="load-option" onclick="selectLoad(500)">₱500</button>
                        <button class="load-option" onclick="selectLoad(1000)">₱1,000</button>
                    </div>
                    <div class="custom-load">
                        <label for="customAmount">Custom Amount:</label>
                        <input type="number" id="customAmount" min="50" step="50" placeholder="Enter amount">
                    </div>

                    <!-- Payment Method Selection -->
                    <div class="payment-methods">
                        <label>
                            <input type="radio" name="payment_method" value="credit_card" checked>
                            Credit Card
                        </label>
                        <label>
                            <input type="radio" name="payment_method" value="paypal">
                            PayPal
                        </label>
                        <label>
                            <input type="radio" name="payment_method" value="gcash">
                            GCash
                        </label>
                    </div>

                    <button onclick="purchaseLoad()">Purchase</button>
                </div>
            </div>
        </main>
    </div>

    <script>
        function selectVehicleType(type) {
            // Store selected vehicle type
            localStorage.setItem('selectedVehicleType', type);
            
            // Highlight selected card
            document.querySelectorAll('.vehicle-card').forEach(card => {
                card.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
            
            // Redirect to booking page with selected type
            window.location.href = `book_ride.php?vehicle=${type}`;
        }

        function selectLogisticsType(type) {
            // Store selected logistics type
            localStorage.setItem('selectedLogisticsType', type);

            // Highlight selected card
            document.querySelectorAll('.vehicle-card').forEach(card => {
                card.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');

            // Redirect to booking page with selected logistics type
            window.location.href = `book_logistics.php?type=${type}`;
        }

        function openLoadModal() {
            document.getElementById('loadModal').style.display = 'block';
        }

        function closeLoadModal() {
            document.getElementById('loadModal').style.display = 'none';
        }

        function selectLoad(amount) {
            document.getElementById('customAmount').value = amount;
        }

        function purchaseLoad() {
            const amount = document.getElementById('customAmount').value;
            const paymentMethod = document.querySelector('input[name="payment_method"]:checked').value;

            if (!amount || amount < 50) {
                alert('Please enter a valid amount (minimum ₱50).');
                return;
            }

            if (paymentMethod !== 'credit_card') {
                alert('Only credit card payments are supported at this time.');
                return;
            }

            if (confirm(`Purchase ₱${amount} worth of load using ${paymentMethod}?`)) {
                // Send AJAX request to process load purchase
                fetch('purchase_load.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        amount: amount,
                        payment_method: paymentMethod
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Load purchase successful!');
                        location.reload(); // Refresh to update balance
                    } else {
                        alert('Failed to purchase load: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('Error processing request');
                });
            }
            closeLoadModal();
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target == document.getElementById('loadModal')) {
                closeLoadModal();
            }
        }
    </script>
</body>
</html>

<?php
// filepath: buy_load.php
require_once 'config.php'; // Your database connection

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $amount = $_POST['amount']; // Amount in cents (e.g., $10.00 = 1000)
  $amount = $amount * 100;
  $user_id = $_SESSION['user_id']; // Assuming you have user authentication

  try {
    // If the charge was successful:
    // 1. Update your database (mark transaction as successful, add load to user's account)
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    $stmt = $conn->prepare("INSERT INTO transactions (user_id, transaction_id, amount, status, payment_method) VALUES (?, ?, ?, ?, ?)");
    $transaction_id = uniqid('txn_'); // Generate a unique transaction ID
    $status = 'success';
    $payment_method = 'credit_card'; // Assuming credit card for now
    $stmt->bind_param("isdss", $user_id, $transaction_id, $amount, $status, $payment_method);
    $stmt->execute();
    $stmt->close();

    // Assuming you have a 'users' table with a 'load_balance' column
    $stmt2 = $conn->prepare("UPDATE users SET load_balance = load_balance + ? WHERE id = ?");
    $load_amount = $amount / 100;
    $stmt2->bind_param("di", $load_amount, $user_id);
    $stmt2->execute();
    $stmt2->close();

    $conn->close();

    // 2. Redirect the user to a success page
    header('Location: buy_load_success.php');
    exit();

  } catch (Exception $e) {
    // Handle any errors
    echo 'Error: ' . $e->getMessage();
  }
}
?>