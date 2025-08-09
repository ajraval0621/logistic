<?php
session_start();
require_once 'config.php'; // Add database configuration

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: login.php");
    exit;
}

// Get driver ID and validate
$driver_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$driver_id) {
    header("Location: manage_drivers.php?error=invalid_id");
    exit;
}

try {
    // Fetch driver details
    $query = "
        SELECT 
            d.id,
            d.license_number,
            d.user_id,
            u.name,
            u.surname,
            u.username,
            u.email,
            u.phone,
            u.created_at as joined_date,
            (SELECT COUNT(*) FROM reservations r WHERE r.driver_id = d.id) as total_trips
        FROM drivers d
        JOIN users u ON d.user_id = u.id
        WHERE d.id = ?
    ";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $driver_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $driver = $result->fetch_assoc();

    if (!$driver) {
        throw new Exception("Driver not found");
    }

    // Fetch recent trips
    $trips_query = "
        SELECT 
            r.id,
            r.created_at,
            r.status,
            r.start_location,
            v.plate_number,
            v.model
        FROM reservations r
        LEFT JOIN vehicles v ON r.vehicle_id = v.id
        WHERE r.driver_id = ?
        ORDER BY r.created_at DESC
        LIMIT 5
    ";

    $stmt = $conn->prepare($trips_query);
    $stmt->bind_param("i", $driver_id);
    $stmt->execute();
    $trips = $stmt->get_result();

} catch (Exception $e) {
    error_log("Error in view_driver.php: " . $e->getMessage());
    header("Location: manage_drivers.php?error=query_failed");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>View Driver | Fleet Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: #121212;
            color: #e0e0e0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: #1e1e1e;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 0 20px rgba(0,0,0,0.3);
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            color: #ff8c00;
            text-decoration: none;
            margin-bottom: 20px;
            gap: 5px;
        }

        .back-link:hover {
            color: #ffa500;
        }

        .driver-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #333;
        }

        .driver-avatar {
            width: 100px;
            height: 100px;
            background: #ff8c00;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            color: white;
        }

        .driver-info h1 {
            color: #ff8c00;
            margin: 0 0 10px 0;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #252525;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
        }

        .stat-card h3 {
            color: #ff8c00;
            margin: 0 0 10px 0;
        }

        .stat-card p {
            font-size: 24px;
            margin: 0;
        }

        .section {
            margin-bottom: 30px;
        }

        .section h2 {
            color: #ff8c00;
            margin-bottom: 15px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #333;
        }

        th {
            background: #252525;
            color: #ff8c00;
        }

        tr:hover {
            background: #252525;
        }

        .rating {
            color: #ff8c00;
        }

        /* Add these new styles */
        .error-message {
            background-color: #ff4444;
            color: white;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
        }

        .no-trips {
            text-align: center;
            padding: 20px;
            color: #666;
        }

        /* Update table styles */
        table tbody tr:nth-child(odd) {
            background: #1a1a1a;
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.9em;
            background: #333;
        }

        .status-active { background: #28a745; }
        .status-pending { background: #ffc107; }
        .status-completed { background: #17a2b8; }
    </style>
    <script>
        function goBack() {
            if (document.referrer) {
                // Go back to previous page if there is one
                window.location.href = document.referrer;
            } else {
                // Fallback to manage_drivers.php if no referrer
                window.location.href = 'manage_drivers.php';
            }
        }
    </script>
</head>
<body>
    <div class="container">
        <a href="javascript:void(0)" onclick="goBack()" class="back-link">
            <i class="fas fa-arrow-left"></i> Back
        </a>

        <?php if (isset($_GET['error'])): ?>
            <div class="error-message">
                <?= htmlspecialchars($_GET['error'] === 'query_failed' ? 'Error loading driver data' : 'Invalid request') ?>
            </div>
        <?php endif; ?>

        <div class="driver-header">
            <div class="driver-avatar">
                <i class="fas fa-user"></i>
            </div>
            <div class="driver-info">
                <h1><?= htmlspecialchars($driver['name'] . ' ' . $driver['surname']) ?></h1>
                <p><i class="fas fa-id-card"></i> License: <?= htmlspecialchars($driver['license_number']) ?></p>
                <p><i class="fas fa-phone"></i> <?= htmlspecialchars($driver['phone']) ?></p>
                <p><i class="fas fa-envelope"></i> <?= htmlspecialchars($driver['email']) ?></p>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Trips</h3>
                <p><?= number_format($driver['total_trips']) ?></p>
            </div>
            <div class="stat-card">
                <h3>License Number</h3>
                <p><?= htmlspecialchars($driver['license_number']) ?></p>
            </div>
            <div class="stat-card">
                <h3>Member Since</h3>
                <p><?= date('M Y', strtotime($driver['joined_date'])) ?></p>
            </div>
        </div>

        <div class="section">
            <h2>Recent Trips</h2>
            <?php if ($trips->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Vehicle</th>
                            <th>Status</th>
                            <th>Location</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($trip = $trips->fetch_assoc()): ?>
                            <tr>
                                <td><?= date('M d, Y', strtotime($trip['created_at'])) ?></td>
                                <td><?= htmlspecialchars($trip['model'] . ' (' . $trip['plate_number'] . ')') ?></td>
                                <td>
                                    <span class="status-badge status-<?= strtolower($trip['status']) ?>">
                                        <?= ucfirst(htmlspecialchars($trip['status'])) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($trip['start_location'] ?? 'N/A') ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-trips">No trips found for this driver</div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>