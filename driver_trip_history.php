<?php
// filepath: c:\Users\oquia\OneDrive\Desktop\xampp\htdocs\logistic_2\driver_trip_history.php

session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'driver') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user_id'];

// Fetch trip history for the driver
$stmt = $conn->prepare("SELECT r.id, r.start_location, r.end_location, r.created_at, r.status, r.fare, u.name AS customer_name, u.surname AS customer_surname
                        FROM reservations r
                        JOIN users u ON r.customer_id = u.id
                        WHERE r.driver_id = ?
                        ORDER BY r.created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$trips = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trip History | Fleet Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #181818 60%, #232323 100%); color: #fff; font-family: 'Inter', 'Segoe UI', Arial, sans-serif; margin: 0; padding: 0; }
        .history-container { max-width: 600px; margin: 40px auto; background: #232323; border-radius: 14px; box-shadow: 0 2px 16px #000a; padding: 32px 18px 24px 18px; }
        h1 { color: #ff9000; text-align: center; margin-bottom: 24px; font-size: 1.6em; letter-spacing: 1px; }
        table { width: 100%; border-collapse: collapse; background: #232323; }
        th, td { border: 1px solid #333; padding: 10px 12px; text-align: left; }
        th { background: #181818; color: #ff9000; }
        tr:nth-child(even) { background: #1a1a1a; }
        tr:hover { background: #292929; }
        .button-link { background: #ff9000; color: #181818; border: none; border-radius: 6px; padding: 8px 18px; font-weight: 700; font-size: 1em; cursor: pointer; transition: background 0.2s; letter-spacing: 1px; margin-bottom: 18px; text-decoration: none; display: inline-block; }
        .button-link:hover { background: #ffb84d; color: #181818; }
    </style>
</head>
<body>
    <div class="history-container">
        <a href="driver_dashboard.php" class="button-link" style="margin-bottom:18px;display:inline-block;"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        <h1><i class="fas fa-history"></i> Trip History</h1>
        <table>
            <tr>
                <th>Date</th>
                <th>From</th>
                <th>To</th>
                <th>Type</th>
                <th>Status</th>
            </tr>
            <?php if (empty($trips)): ?>
                <tr><td colspan="5" style="color:#ff9000;text-align:center;">No trips found.</td></tr>
            <?php else: ?>
                <?php foreach ($trips as $trip): ?>
                <tr>
                    <td><?= htmlspecialchars($trip['departure_time']) ?></td>
                    <td><?= htmlspecialchars($trip['start_location']) ?></td>
                    <td><?= htmlspecialchars($trip['end_location']) ?></td>
                    <td><?= htmlspecialchars(ucfirst($trip['delivery_type'])) ?></td>
                    <td><?= htmlspecialchars(ucfirst($trip['status'])) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </table>
    </div>
</body>
</html>