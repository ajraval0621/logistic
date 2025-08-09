<?php
session_start();
require_once 'config.php';

// Role verification
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'driver') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Update driver status to online upon login
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("UPDATE drivers SET online_status = 'online' WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->close();

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    // If Content-Type is application/json, decode raw input
    if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
        $input = json_decode(file_get_contents('php://input'), true);
        if (is_array($input)) {
            $_POST = $input;
        }
    }

    // Update driver status
    if (isset($_POST['update_status'])) {
        $online_status = $_POST['online_status'];
        $is_available = $_POST['is_available'];
        $auto_accept = $_POST['auto_accept'];

        $stmt = $conn->prepare("UPDATE drivers SET online_status = ?, is_available = ?, auto_accept = ? WHERE user_id = ?");
        $stmt->bind_param("ssii", $online_status, $is_available, $auto_accept, $_SESSION['user_id']);

        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => $stmt->error]);
        }
        exit;
    }

    // Update driver location
    if (isset($_POST['update_location'])) {
        $latitude = $_POST['latitude'];
        $longitude = $_POST['longitude'];

        $stmt = $conn->prepare("UPDATE drivers SET current_latitude = ?, current_longitude = ? WHERE user_id = ?");
        $stmt->bind_param("ddi", $latitude, $longitude, $_SESSION['user_id']);

        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => $stmt->error]);
        }
        exit;
    }

    // Accept ride request
    if (isset($_POST['accept_ride'])) {
        $reservation_id = $_POST['reservation_id'];
        // Get driver_id from drivers table using user_id
        $driver_id = null;
        $stmt = $conn->prepare("SELECT id FROM drivers WHERE user_id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $driver_id = $row['id'];
        }
        $stmt->close();

        if ($driver_id) {
            $stmt = $conn->prepare("UPDATE reservations SET driver_id = ?, status = 'accepted' WHERE id = ? AND status = 'pending'");
            $stmt->bind_param("ii", $driver_id, $reservation_id);

            if ($stmt->execute()) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => $stmt->error]);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Driver not found.']);
        }
        exit;
    }

    // Reject ride request
    if (isset($_POST['reject_ride'])) {
        $reservation_id = $_POST['reservation_id'];

        // You might want to add logic to notify other drivers
        echo json_encode(['success' => true]);
        exit;
    }

    // Send chat message
    if (isset($_POST['send_message'])) {
        $message = $_POST['message'];
        $reservation_id = $_POST['reservation_id'];

        $stmt = $conn->prepare("INSERT INTO messages (reservation_id, sender_id, receiver_id, message, timestamp) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("iiis", $reservation_id, $_SESSION['user_id'], $receiver_id, $message);

        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => $stmt->error]);
        }
        exit;
    }

    // Profile picture upload
    if (isset($_FILES['profile_picture'])) {
        $profile_picture = $_FILES['profile_picture'];

        // Validate and move the uploaded file
        if ($profile_picture['error'] === UPLOAD_ERR_OK) {
            $tmp_name = $profile_picture['tmp_name'];
            $name = basename($profile_picture['name']);
            $upload_dir = 'uploads/profile_pictures/';
            $filename = uniqid('', true) . '-' . $name;
            $upload_file = $upload_dir . $filename;

            // Create uploads directory if it doesn't exist
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            if (move_uploaded_file($tmp_name, $upload_file)) {
                // Update the driver's profile picture path in the database
                $stmt = $conn->prepare("UPDATE users SET profile_picture = ? WHERE id = ?");
                $stmt->bind_param("si", $filename, $_SESSION['user_id']);

                if ($stmt->execute()) {
                    echo json_encode(['success' => true, 'file_path' => $upload_file]);
                } else {
                    echo json_encode(['success' => false, 'message' => $stmt->error]);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to move uploaded file.']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'File upload error.']);
        }
        exit;
    }
}

// Get driver_id from drivers table using user_id
$driver_id = null;
$stmt = $conn->prepare("SELECT id FROM drivers WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $driver_id = $row['id'];
}
$stmt->close();

// Get driver information
$stmt = $conn->prepare("SELECT
    u.id,
    u.name,
    u.surname,
    u.phone,
    u.profile_picture,
    u.balance,
    d.online_status,
    d.is_available,
    d.auto_accept,
    d.current_latitude,
    d.current_longitude,
    COUNT(r.id) AS total_trips,
    SUM(CASE WHEN r.status = 'completed' THEN 1 ELSE 0 END) AS completed_trips,
    SUM(CASE WHEN r.status = 'completed' THEN r.fare ELSE 0 END) AS total_earnings
FROM users u
JOIN drivers d ON u.id = d.user_id
LEFT JOIN reservations r ON d.id = r.driver_id
WHERE u.id = ? AND u.role = 'driver'
GROUP BY u.id, u.name, u.surname, u.phone, u.profile_picture, u.balance, d.online_status, d.is_available, d.auto_accept, d.current_latitude, d.current_longitude");

$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$driver = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Count completed restaurant deliveries
$stmt = $conn->prepare("SELECT COUNT(*) FROM reservations WHERE driver_id = ? AND status = 'completed' AND delivery_type = 'restaurant'");
$stmt->bind_param("i", $driver_id);
$stmt->execute();
$stmt->bind_result($restaurant_deliveries);
$stmt->fetch();
$driver['restaurant_deliveries'] = $restaurant_deliveries;
$stmt->close();

// Count completed hotel deliveries
$stmt = $conn->prepare("SELECT COUNT(*) FROM reservations WHERE driver_id = ? AND status = 'completed' AND delivery_type = 'hotel'");
$stmt->bind_param("i", $driver_id);
$stmt->execute();
$stmt->bind_result($hotel_deliveries);
$stmt->fetch();
$driver['hotel_deliveries'] = $hotel_deliveries;
$stmt->close();

// Get active deliveries
// Corrected query: Assuming pickup_address and dropoff_address are in the reservations table
$stmt = $conn->prepare("SELECT id, pickup_address, dropoff_address, status FROM reservations WHERE driver_id = ? AND status IN ('accepted', 'in_transit')");
$stmt->bind_param("i", $driver_id);
$stmt->execute();
$active_deliveries = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();

$upload_message = '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Dashboard | Fleet Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #181818 60%, #232323 100%); color: #fff; font-family: 'Inter', 'Segoe UI', Arial, sans-serif; margin: 0; padding: 0; }
        .dashboard-container { display: flex; min-height: 100vh; }
        .sidebar {
            width: 220px;
            background: #181818;
            padding: 24px 0 0 0;
            box-shadow: 2px 0 16px #000a;
            min-height: 100vh;
        }
        .sidebar nav a {
            display: flex;
            align-items: center;
            padding: 14px 32px;
            color: #fff;
            text-decoration: none;
            font-weight: 600;
            font-size: 1.08em;
            transition: background 0.2s, color 0.2s;
        }
        .sidebar nav a.active, .sidebar nav a:hover {
            background: #232323;
            color: #ff9000;
        }
        .sidebar nav i {
            margin-right: 12px;
            font-size: 1.2em;
        }
        .main-content {
            flex: 1;
            padding: 32px 24px;
            background: transparent;
        }
        .welcome {
            font-size: 1.6em;
            color: #ff9000;
            font-weight: 700;
            margin-bottom: 18px;
        }
        .info {
            color: #ccc;
            font-size: 1.1em;
            margin-bottom: 32px;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <aside class="sidebar">
            <nav>
                <a href="driver_dashboard.php" class="active">
                    <i class="fas fa-home"></i>
                    Dashboard
                </a>
                <a href="driver_profile.php">
                    <i class="fas fa-user"></i>
                    My Profile
                </a>
                <a href="driver_message.php">
                    <i class="fas fa-envelope"></i>
                    Messages
                </a>
                <a href="driver_trip_history.php">
                    <i class="fas fa-history"></i>
                    Trip History
                </a>
                <a href="driver_mobile_fleet_command.php">
                    <i class="fas fa-mobile-alt"></i>
                    Mobile Fleet Command
                </a>
                <a href="driver_support.php">
                    <i class="fas fa-headset"></i>
                    Support
                </a>
            </nav>
            <!-- Footer with Help Center and Logout at the very bottom of the sidebar -->
            <div style="width:100%; text-align:center; padding:18px 0 12px 0; background:#181818; border-top:1px solid #232323; margin-top:100px;">
                <a href="help_center.php" style="color:#2196f3; text-decoration:underline; font-weight:600; font-size:1.08em; margin-right:24px;">
                    <i class="fas fa-question-circle"></i> Help Center
                </a>
                <a href="logout.php" style="color:#ff3b30; background:#fff0; border:none; border-radius:6px; padding:8px 18px; font-weight:700; font-size:1.08em; text-decoration:none; display:inline-block;">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </aside>
        <main class="main-content">
            <!-- Profile logo and name at the top -->
            <div style="display: flex; align-items: center; margin-bottom: 28px;">
                <form method="post" enctype="multipart/form-data" style="margin:0;display:flex;align-items:center;">
                    <label for="profile_picture_dashboard" style="cursor:pointer;display:block;width:58px;height:58px;border-radius:50%;overflow:hidden;border:2px solid #ff9000;margin-right:16px;background:#232323;">
                        <img src="uploads/profile_pictures/<?= htmlspecialchars($driver['profile_picture'] ?? 'default.png') ?>" alt="Profile" style="width:100%;height:100%;object-fit:cover;">
                        <input type="file" name="profile_picture" id="profile_picture_dashboard" accept="image/*" style="display:none;" onchange="this.form.submit()">
                    </label>
                </form>
                <div>
                    <div style="font-weight:700; font-size:1.15em; color:#fff;">
                        <?= htmlspecialchars($driver['name'] . (isset($driver['surname']) ? ' ' . $driver['surname'] : '') ) ?>
                    </div>
                    <div style="color:#ff9000; font-size:0.98em;">
                        <i class="fas fa-circle" style="font-size:0.7em;vertical-align:middle;<?= ($driver['online_status'] ?? '') === 'Online' ? 'color:#2ecc71;' : 'color:#aaa;' ?>"></i>
                        <?= htmlspecialchars($driver['online_status'] ?? 'Offline') ?>
                    </div>
                </div>
            </div>
            <!-- End profile logo and name -->

            <div class="welcome">
                <i class="fas fa-truck"></i> Welcome to Your Logistics Dashboard
            </div>
            <div class="info">
                Use the navigation menu to access your profile, deliveries, messages, support, and more.
            </div>

            <!-- Logistics-style summary section for Restaurant & Hotel Deliveries -->
            <section style="display: flex; flex-wrap: wrap; gap: 24px; margin-bottom: 32px;">
                <div style="flex:1; min-width:180px; background:#232323; border-radius:12px; padding:20px; box-shadow:0 2px 12px #0003;">
                    <div style="color:#ff9000; font-size:1.2em; font-weight:700; margin-bottom:8px;">
                        <i class="fas fa-utensils"></i> Restaurant Deliveries
                    </div>
                    <div style="font-size:1.3em; font-weight:700;">
                        <?= $driver['restaurant_deliveries'] ?? 0 ?>
                    </div>
                    <div style="color:#aaa; font-size:0.98em;">Completed Orders</div>
                </div>
                <div style="flex:1; min-width:180px; background:#232323; border-radius:12px; padding:20px; box-shadow:0 2px 12px #0003;">
                    <div style="color:#ff9000; font-size:1.2em; font-weight:700; margin-bottom:8px;">
                        <i class="fas fa-hotel"></i> Hotel Deliveries
                    </div>
                    <div style="font-size:1.3em; font-weight:700;">
                        <?= $driver['hotel_deliveries'] ?? 0 ?>
                    </div>
                    <div style="color:#aaa; font-size:0.98em;">Completed Orders</div>
                </div>
                <div style="flex:1; min-width:180px; background:#232323; border-radius:12px; padding:20px; box-shadow:0 2px 12px #0003;">
                    <div style="color:#ff9000; font-size:1.2em; font-weight:700; margin-bottom:8px;">
                        <i class="fas fa-wallet"></i> Total Earnings
                    </div>
                    <div style="font-size:1.3em; font-weight:700;">
                        ₱<?= number_format($driver['total_earnings'] ?? 0, 2) ?>
                    </div>
                    <div style="color:#aaa; font-size:0.98em;">Earnings</div>
                </div>
            </section>

            <!-- Quick Actions -->
            <section style="display: flex; gap: 18px; margin-bottom: 32px;">
                <a href="driver_delivery_history.php" style="flex:1; background:#ff9000; color:#181818; border-radius:10px; padding:18px 0; text-align:center; font-weight:700; font-size:1.1em; text-decoration:none; box-shadow:0 2px 12px #0003; transition:background 0.2s;">
                    <i class="fas fa-history"></i><br>Delivery History
                </a>
                <a href="driver_message.php" style="flex:1; background:#ff9000; color:#181818; border-radius:10px; padding:18px 0; text-align:center; font-weight:700; font-size:1.1em; text-decoration:none; box-shadow:0 2px 12px #0003; transition:background 0.2s;">
                    <i class="fas fa-envelope"></i><br>Messages
                </a>
                <a href="driver_active_deliveries.php" style="flex:1; background:#ff9000; color:#181818; border-radius:10px; padding:18px 0; text-align:center; font-weight:700; font-size:1.1em; text-decoration:none; box-shadow:0 2px 12px #0003; transition:background 0.2s;">
                    <i class="fas fa-truck"></i><br>Active Deliveries
                </a>
            </section>

            <!-- Active Deliveries Section -->
            <section style="background:#232323; border-radius:12px; padding:18px 20px; margin-bottom:24px; box-shadow:0 2px 12px #0002;">
                <div style="color:#ff9000; font-weight:600; font-size:1.1em; margin-bottom:6px;">
                    <i class="fas fa-truck"></i> Active Deliveries
                </div>
                <?php if (empty($active_deliveries)): ?>
                    <div style="color:#fff; font-size:1em;">
                        No active deliveries at the moment.
                    </div>
                <?php else: ?>
                    <ul style="list-style: none; padding: 0;">
                        <?php foreach ($active_deliveries as $delivery): ?>
                            <li style="color:#fff; font-size:1em; margin-bottom: 8px;">
                                Delivery #<?= htmlspecialchars($delivery['id']) ?>:
                                From <?= htmlspecialchars($delivery['pickup_address']) ?>
                                to <?= htmlspecialchars($delivery['dropoff_address']) ?>
                                (Status: <?= htmlspecialchars($delivery['status']) ?>)
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>

            <!-- Announcements or quick info section -->
            <section style="background:#232323; border-radius:12px; padding:18px 20px; margin-bottom:24px; box-shadow:0 2px 12px #0002;">
                <div style="color:#ff9000; font-weight:600; font-size:1.1em; margin-bottom:6px;">
                    <i class="fas fa-bullhorn"></i> Announcements
                </div>
                <div style="color:#fff; font-size:1em;">
                    Welcome! Please check your delivery assignments and messages regularly. Ensure timely and safe deliveries for our restaurant and hotel partners!
                </div>
            </section>
        </main>
    </div>
</body>
</html>

