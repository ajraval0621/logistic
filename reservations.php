<?php


session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "logistic_db");

// Fetch reservations with vehicle, driver, and destination info
$reservations = $conn->query(
    "SELECT r.id, v.plate_number, v.model, d.name AS driver_name, r.destination, r.start_time, r.end_time, r.status
     FROM reservations r
     JOIN vehicles v ON r.vehicle_id = v.id
     JOIN drivers d ON r.driver_id = d.id
     ORDER BY r.start_time DESC"
);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Reservations | Fleet & Transportation Operations</title>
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
            background: #232323;
            border-radius: 12px;
            box-shadow: 0 2px 12px #000a;
            padding: 32px 28px;
            border-top: 6px solid #ff9000;
        }
        h2 {
            color: #ff9000;
            margin-bottom: 18px;
            letter-spacing: 1px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: #232323;
            margin-bottom: 28px;
        }
        th, td {
            border: 1px solid #333;
            padding: 10px 12px;
            text-align: left;
        }
        th {
            background: #181818;
            color: #ff9000;
        }
        tr:nth-child(even) {
            background: #1a1a1a;
        }
        tr:hover {
            background: #292929;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 18px;
            color: #ff9000;
            text-decoration: none;
            font-weight: 600;
        }
        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <a class="back-link" href="index.php">&larr; Back to Home</a>
        <h2>Reservations</h2>
        <table>
            <tr>
                <th>ID</th>
                <th>Vehicle</th>
                <th>Model</th>
                <th>Driver</th>
                <th>Destination</th>
                <th>Start Time</th>
                <th>End Time</th>
                <th>Status</th>
            </tr>
            <?php while($r = $reservations->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($r['id']) ?></td>
                <td><?= htmlspecialchars($r['plate_number']) ?></td>
                <td><?= htmlspecialchars($r['model']) ?></td>
                <td><?= htmlspecialchars($r['driver_name']) ?></td>
                <td><?= htmlspecialchars($r['destination']) ?></td>
                <td><?= htmlspecialchars($r['start_time']) ?></td>
                <td><?= htmlspecialchars($r['end_time']) ?></td>
                <td><?= htmlspecialchars($r['status']) ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</body>
</html>