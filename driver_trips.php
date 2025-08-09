<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'driver') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "logistic_db");
$driver_id = $_SESSION['user_id'];

// Fetch trips assigned to the driver
$trips = $conn->query("SELECT r.id, r.start_location, r.end_location, r.start_time, r.end_time, r.distance, r.notes, r.status, v.plate_number FROM reservations r JOIN vehicles v ON r.vehicle_id = v.id WHERE r.driver_id = $driver_id ORDER BY r.start_time ASC");

?>
<!DOCTYPE html>
<html>
<head>
    <title>My Trips | Fleet & Transportation Operations</title>
    <style>
        body { background: #181818; color: #fff; font-family: 'Segoe UI', Arial, sans-serif; margin: 0; padding: 0; }
        .container { max-width: 900px; margin: 60px auto; background: #232323; border-radius: 12px; box-shadow: 0 2px 12px #000a; padding: 32px 28px; border-top: 6px solid #ff9000; }
        h2 { color: #ff9000; margin-bottom: 18px; letter-spacing: 1px; }
        table { width: 100%; border-collapse: collapse; background: #232323; margin-bottom: 28px; }
        th, td { border: 1px solid #333; padding: 10px 12px; text-align: left; }
        th { background: #181818; color: #ff9000; }
        tr:nth-child(even) { background: #1a1a1a; }
        tr:hover { background: #292929; }
        .back-link { display: inline-block; margin-bottom: 18px; color: #ff9000; text-decoration: none; font-weight: 600; }
        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <a class="back-link" href="superadmin_dashboard.php">&larr; Back to Home</a>
        <h2>My Trips</h2>
        <table>
            <tr>
                <th>Start Location</th>
                <th>Destination</th>
                <th>Start Time</th>
                <th>End Time</th>
                <th>Distance</th>
                <th>Notes</th>
                <th>Status</th>
                <th>Vehicle</th>
            </tr>
            <?php while($trip = $trips->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($trip['start_location']) ?></td>
                <td><?= htmlspecialchars($trip['end_location']) ?></td>
                <td><?= htmlspecialchars($trip['start_time']) ?></td>
                <td><?= htmlspecialchars($trip['end_time']) ?></td>
                <td><?= htmlspecialchars($trip['distance']) ?></td>
                <td><?= htmlspecialchars($trip['notes']) ?></td>
                <td><?= htmlspecialchars($trip['status']) ?></td>
                <td><?= htmlspecialchars($trip['plate_number']) ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</body>
</html>