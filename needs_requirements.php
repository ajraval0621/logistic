<?php

session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "logistic_db");
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'] ?? 'User';

// Fetch user's pending requests
$requests = $conn->query("
    SELECT r.*, d.name as driver_name, v.plate_number, v.model 
    FROM reservations r 
    LEFT JOIN drivers d ON r.driver_id = d.id
    LEFT JOIN vehicles v ON r.vehicle_id = v.id
    WHERE r.requested_by_user = $user_id 
    ORDER BY r.start_time DESC
");
?>
<!DOCTYPE html>
<html>
<head>
    <title>User Dashboard | Fleet & Transportation Operations</title>
    <style>
        body {
            background: #181818;
            color: #fff;
            font-family: 'Segoe UI', Arial, sans-serif;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 900px;
            margin: 60px auto;
            padding: 32px 28px;
        }
        .header {
            background: #232323;
            border-radius: 12px;
            box-shadow: 0 2px 12px #000a;
            padding: 24px;
            margin-bottom: 24px;
            border-top: 6px solid #ff9000;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .welcome {
            color: #ff9000;
            margin: 0;
            font-size: 1.5em;
        }
        .actions {
            display: flex;
            gap: 12px;
        }
        .btn {
            background: #ff9000;
            color: #181818;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: 600;
            transition: background 0.2s;
        }
        .btn:hover {
            background: #ffb84d;
        }
        .logout {
            background: #ff4d00;
        }
        .logout:hover {
            background: #ff6b33;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: #232323;
            margin-top: 24px;
            border-radius: 8px;
            overflow: hidden;
        }
        th, td {
            padding: 12px 16px;
            text-align: left;
            border: 1px solid #333;
        }
        th {
            background: #181818;
            color: #ff9000;
            font-weight: 600;
        }
        tr:nth-child(even) {
            background: #1a1a1a;
        }
        .status {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.9em;
        }
        .status-requested { background: #ff9000; color: #181818; }
        .status-assigned { background: #2ecc40; color: #181818; }
        .status-completed { background: #0074d9; color: #fff; }
        .status-cancelled { background: #ff4136; color: #fff; }
        .no-requests {
            text-align: center;
            padding: 32px;
            background: #232323;
            border-radius: 8px;
            color: #888;
            font-size: 1.1em;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2 class="welcome">Welcome, <?= htmlspecialchars($username) ?>!</h2>
            <div class="actions">
                <a href="request_trip.php" class="btn">Request Vehicle</a>
                <a href="logout.php" class="btn logout">Logout</a>
            </div>
        </div>

        <h3>Your Vehicle Requests</h3>
        <?php if ($requests->num_rows > 0): ?>
            <table>
                <tr>
                    <th>Date/Time</th>
                    <th>Destination</th>
                    <th>Purpose</th>
                    <th>Driver</th>
                    <th>Vehicle</th>
                    <th>Status</th>
                </tr>
                <?php while($row = $requests->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['start_time']) ?></td>
                        <td><?= htmlspecialchars($row['destination']) ?></td>
                        <td><?= htmlspecialchars($row['purpose']) ?></td>
                        <td><?= htmlspecialchars($row['driver_name'] ?? 'Not Assigned') ?></td>
                        <td>
                            <?php if ($row['vehicle_id']): ?>
                                <?= htmlspecialchars($row['plate_number'] . ' (' . $row['model'] . ')') ?>
                            <?php else: ?>
                                Not Assigned
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="status status-<?= strtolower($row['status']) ?>">
                                <?= htmlspecialchars($row['status']) ?>
                            </span>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </table>
        <?php else: ?>
            <div class="no-requests">
                You haven't made any vehicle requests yet.<br>
                <a href="request_trip.php" class="btn" style="margin-top: 16px;">Request a Vehicle Now</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>