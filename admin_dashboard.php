<?php
// filepath: c:\Users\oquia\OneDrive\Desktop\xampp\htdocs\LOGISTIC_2\admin_dashboard.php

session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "logistic_db");

// Handle trip assignment
$assign_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_trip'])) {
    $trip_id = intval($_POST['trip_id']);
    $vehicle_id = intval($_POST['vehicle_id']);
    if ($trip_id && $vehicle_id) {
        $conn->query("UPDATE reservations SET vehicle_id=$vehicle_id, status='Assigned' WHERE id=$trip_id");
        $assign_msg = "Trip assigned successfully!";
        header("Location: admin_dashboard.php");
        exit;
    } else {
        $assign_msg = "Please select a vehicle.";
    }
}

// Fetch all pending trip requests
$requests = $conn->query(
    "SELECT r.id, r.start_time, r.destination, r.purpose, r.status,
            d.name AS driver_name, u.username AS requested_by
     FROM reservations r
     JOIN drivers d ON r.driver_id = d.id
     JOIN users u ON r.customer_id = u.id
     WHERE r.status = 'Requested'
     ORDER BY r.start_time DESC"
);
?>
<!DOCTYPE html>
<html>

<head>
    <title>Admin Dashboard | Fleet & Transportation Operations</title>
    <style>
        body {
            background: #f0f0f0;
            color: #333;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 1000px;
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

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }

        th {
            background-color: #f5f5f5;
            color: #333;
        }

        tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .message {
            color: #27ae60;
            font-weight: 500;
            margin-bottom: 15px;
            text-align: center;
        }

        .logout-link {
            display: block;
            margin-top: 20px;
            color: #e74c3c;
            text-decoration: none;
            font-weight: 600;
        }

        .logout-link:hover {
            text-decoration: underline;
        }

        .dashboard-links {
            display: flex;
            justify-content: space-around;
            margin-bottom: 30px;
        }

        .dashboard-links a {
            color: #3498db;
            text-decoration: none;
            font-weight: 500;
            padding: 10px 20px;
            border: 1px solid #3498db;
            border-radius: 5px;
            transition: all 0.3s ease;
        }

        .dashboard-links a:hover {
            background-color: #3498db;
            color: #fff;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="logout">
            <a href="logout.php" class="logout-link">Logout</a>
        </div>

        <h2>Admin Dashboard</h2>

        <div class="dashboard-links">
            <a href="manage_drivers.php">Manage Drivers</a>
            <a href="manage_vehicles.php">Manage Vehicles</a>
            <a href="trips.php">Manage Trips</a>
        </div>

        <h2>Pending Vehicle Requests</h2>
        <?php if ($assign_msg): ?>
            <div class="message"><?= htmlspecialchars($assign_msg) ?></div>
        <?php endif; ?>
        <table>
            <thead>
                <tr>
                    <th>Driver</th>
                    <th>Requested By</th>
                    <th>Date/Time</th>
                    <th>Destination</th>
                    <th>Purpose</th>
                    <th>Status</th>
                    <th>Assign Vehicle</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $requests->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['driver_name']) ?></td>
                        <td><?= htmlspecialchars($row['requested_by']) ?></td>
                        <td><?= htmlspecialchars($row['start_time']) ?></td>
                        <td><?= htmlspecialchars($row['destination']) ?></td>
                        <td><?= htmlspecialchars($row['purpose']) ?></td>
                        <td><?= htmlspecialchars($row['status']) ?></td>
                        <td>
                            <form method="POST" class="assign-form">
                                <input type="hidden" name="trip_id" value="<?= $row['id'] ?>">
                                <select name="vehicle_id" required>
                                    <option value="">Select Vehicle</option>
                                    <?php
                                    $vehicles = $conn->query("SELECT id, plate_number, model FROM vehicles ORDER BY plate_number ASC");
                                    while ($v = $vehicles->fetch_assoc()): ?>
                                        <option value="<?= $v['id'] ?>"><?= htmlspecialchars($v['plate_number']) ?>
                                            (<?= htmlspecialchars($v['model']) ?>)</option>
                                    <?php endwhile; ?>
                                </select>
                                <button type="submit" name="assign_trip">Assign</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</body>

</html>
<?php $conn->close(); ?>