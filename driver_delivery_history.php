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

// Get driver_id from drivers table using user_id
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT id FROM drivers WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $driver_id = $row['id'];
} else {
    echo "Driver not found!";
    exit;
}
$stmt->close();

// Get delivery history for the driver
$stmt = $conn->prepare("SELECT id, pickup_address, dropoff_address, status, fare, delivery_type, pickup_datetime, dropoff_datetime FROM reservations WHERE driver_id = ? AND status = 'completed' ORDER BY dropoff_datetime DESC");
$stmt->bind_param("i", $driver_id);
$stmt->execute();
$delivery_history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery History | Fleet Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #181818 60%, #232323 100%); color: #fff; font-family: 'Inter', 'Segoe UI', Arial, sans-serif; margin: 0; padding: 0; }
        .container {
            max-width: 960px;
            margin: 40px auto;
            padding: 20px;
            background: #232323;
            border-radius: 12px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.2);
        }
        h1 {
            color: #ff9000;
            text-align: center;
            margin-bottom: 30px;
        }
        .delivery-list {
            list-style: none;
            padding: 0;
        }
        .delivery-item {
            background: #181818;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s;
        }
        .delivery-item:hover {
            transform: translateY(-3px);
        }
        .delivery-id {
            font-size: 1.2em;
            font-weight: 600;
            margin-bottom: 8px;
        }
        .delivery-details {
            font-size: 1em;
            color: #ccc;
            line-height: 1.6;
        }
        .no-deliveries {
            text-align: center;
            font-size: 1.1em;
            color: #aaa;
        }
        a {
            color: #ff9000;
            text-decoration: none;
            transition: color 0.3s;
        }
        a:hover {
            color: #ffaa33;
        }
        .back-link {
            display: block;
            margin-bottom: 20px; /* Add some space below the link */
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="driver_dashboard.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        <h1><i class="fas fa-history"></i> Delivery History</h1>

        <?php if (empty($delivery_history)): ?>
            <p class="no-deliveries">No delivery history found.</p>
        <?php else: ?>
            <ul class="delivery-list">
                <?php foreach ($delivery_history as $delivery): ?>
                    <li class="delivery-item">
                        <div class="delivery-id">Delivery #<?= htmlspecialchars($delivery['id']) ?></div>
                        <div class="delivery-details">
                            From: <?= htmlspecialchars($delivery['pickup_address']) ?><br>
                            To: <?= htmlspecialchars($delivery['dropoff_address']) ?><br>
                            Status: <?= htmlspecialchars($delivery['status']) ?><br>
                            Fare: ₱<?= number_format($delivery['fare'], 2) ?><br>
                            Type: <?= htmlspecialchars($delivery['delivery_type']) ?><br>
                            Pickup Time: <?= htmlspecialchars($delivery['pickup_datetime']) ?><br>
                            Dropoff Time: <?= htmlspecialchars($delivery['dropoff_datetime']) ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</body>
</html>