<?php
require_once 'config.php';
session_start();

// Only allow super admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Driver & Trip Performance | Fleet Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            background: #181c24;
            color: #fff;
            font-family: 'Inter', sans-serif;
            margin: 0;
        }
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        .sidebar {
            width: 260px;
            background: #23283b;
            padding: 2rem 1rem 1rem 1rem;
            display: flex;
            flex-direction: column;
            box-shadow: 2px 0 8px rgba(0,0,0,0.08);
        }
        .sidebar-header {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.2rem;
            color: #ff9000;
            margin-bottom: 2rem;
            font-weight: 700;
        }
        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            color: #fff;
            text-decoration: none;
            border-radius: 8px;
            margin-bottom: 6px;
            font-weight: 500;
            transition: background 0.2s, color 0.2s;
        }
        .sidebar-nav a.active, .sidebar-nav a:hover {
            background: #ff9000;
            color: #23283b;
        }
        .sidebar-nav a.logout {
            color: #ff3b30;
            margin-top: 2rem;
        }
        .main-content {
            flex: 1;
            padding: 2.5rem 3rem;
            background: #181c24;
        }
        h1 {
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: #ff9000;
            letter-spacing: 1px;
        }
        .performance-section {
            background: #23283b;
            border-radius: 16px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.12);
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .performance-section h2 {
            color: #ff9000;
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 1.2rem;
            letter-spacing: 0.5px;
        }
        .table-responsive {
            overflow-x: auto;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            background: transparent;
        }
        .data-table th, .data-table td {
            padding: 12px 10px;
            text-align: left;
        }
        .data-table th {
            background: #20253a;
            color: #ff9000;
            font-size: 1rem;
            font-weight: 600;
            border-bottom: 2px solid #ff9000;
        }
        .data-table td {
            background: #23283b;
            color: #fff;
            font-size: 0.98rem;
            border-bottom: 1px solid #23283b;
        }
        .data-table tr:last-child td {
            border-bottom: none;
        }
        .status-badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 0.95rem;
            font-weight: 600;
            display: inline-block;
        }
        .status-badge.completed {
            background: #2ecc71;
            color: #fff;
        }
        .status-badge.active {
            background: #ff9000;
            color: #23283b;
        }
        .status-badge.cancelled {
            background: #ff3b30;
            color: #fff;
        }
        @media (max-width: 900px) {
            .main-content { padding: 1rem; }
            .performance-section { padding: 1rem; }
        }
        @media (max-width: 600px) {
            .sidebar { width: 100px; padding: 1rem 0.5rem; }
            .sidebar-header { font-size: 1rem; }
            .main-content { padding: 0.5rem; }
            .performance-section { padding: 0.5rem; }
            .data-table th, .data-table td { padding: 8px 4px; font-size: 0.9rem; }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="sidebar">
            <div class="sidebar-header">
                <i class="fas fa-shield-alt"></i>
                <span>Super Admin</span>
            </div>
            <nav class="sidebar-nav">
                <a href="superadmin_dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
                <a href="manage_users.php"><i class="fas fa-users"></i> Users</a>
                <a href="manage_customer.php"><i class="fas fa-user-friends"></i> Customers</a>
                <a href="manage_drivers.php"><i class="fas fa-id-card"></i> Drivers</a>
                <a href="manage_vehicles.php"><i class="fas fa-car"></i> Vehicles</a>
                <a href="view_assignments.php"><i class="fas fa-tasks"></i> Assignments</a>
                <a href="maintenance_logs.php"><i class="fas fa-tools"></i> Maintenance</a>
                <a href="audit_logs.php"><i class="fas fa-history"></i> Audit Logs</a>
                <a href="fleet_overview.php"><i class="fas fa-warehouse"></i> Fleet Overview</a>
                <a href="driver_trip_performance.php" class="active"><i class="fas fa-chart-line"></i> Performance</a>
                <a href="mobile_fleet_command.php"><i class="fas fa-mobile-alt"></i> Mobile Fleet Command</a>
                <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </nav>
        </div>
        <main class="main-content">
            <h1>Driver & Trip Performance Monitoring</h1>
            <section class="performance-section">
                <h2>Driver Performance</h2>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Driver</th>
                                <th>Completed Trips</th>
                                <th>Avg. Rating</th>
                                <th>Total Earnings</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $perf = $conn->query("
                                SELECT 
                                    CONCAT(u.name, ' ', u.surname) AS driver_name,
                                    COUNT(r.id) AS completed_trips,
                                    COALESCE(AVG(d.rating), 0) AS avg_rating,
                                    COALESCE(SUM(r.fare), 0) AS total_earnings
                                FROM drivers d
                                JOIN users u ON d.user_id = u.id
                                LEFT JOIN reservations r ON d.id = r.driver_id AND r.status = 'completed'
                                GROUP BY d.id
                                ORDER BY completed_trips DESC
                            ");
                            while ($row = $perf->fetch_assoc()):
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($row['driver_name']) ?></td>
                                <td><?= $row['completed_trips'] ?></td>
                                <td><?= number_format($row['avg_rating'], 2) ?></td>
                                <td>₱<?= number_format($row['total_earnings'], 2) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </section>
            <section class="performance-section">
                <h2>Trip Performance</h2>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Trip ID</th>
                                <th>Driver</th>
                                <th>Departure</th>
                                <th>Arrival</th>
                                <th>Duration (min)</th>
                                <th>Status</th>
                                <th>Fare</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $trips = $conn->query("
                                SELECT 
                                    r.id,
                                    CONCAT(u.name, ' ', u.surname) AS driver_name,
                                    r.departure_time,
                                    r.completed_at,
                                    TIMESTAMPDIFF(MINUTE, r.departure_time, r.completed_at) AS duration,
                                    r.status,
                                    r.fare
                                FROM reservations r
                                LEFT JOIN drivers d ON r.driver_id = d.id
                                LEFT JOIN users u ON d.user_id = u.id
                                WHERE r.status IN ('completed', 'active')
                                ORDER BY r.departure_time DESC
                                LIMIT 20
                            ");
                            while ($row = $trips->fetch_assoc()):
                            ?>
                            <tr>
                                <td>#<?= htmlspecialchars($row['id']) ?></td>
                                <td><?= htmlspecialchars($row['driver_name']) ?></td>
                                <td><?= $row['departure_time'] ? date('M d, Y H:i', strtotime($row['departure_time'])) : 'N/A' ?></td>
                                <td><?= $row['completed_at'] ? date('M d, Y H:i', strtotime($row['completed_at'])) : 'N/A' ?></td>
                                <td><?= $row['duration'] !== null ? $row['duration'] : '-' ?></td>
                                <td>
                                    <span class="status-badge <?= strtolower($row['status']) ?>">
                                        <?= ucfirst($row['status']) ?>
                                    </span>
                                </td>
                                <td>₱<?= number_format($row['fare'], 2) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </section>
            <section class="performance-section">
                <h2>Transport Cost & Optimization</h2>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Total Trip Cost</th>
                                <th>Total Maintenance Cost</th>
                                <th>Combined Transport Cost</th>
                                <th>Average Cost per Trip</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Calculate total trip cost (sum of fares for completed trips)
                            $tripCostResult = $conn->query("SELECT COALESCE(SUM(fare),0) AS total_fare, COUNT(id) AS total_trips FROM reservations WHERE status='completed'");
                            $tripCost = $tripCostResult->fetch_assoc();

                            // Calculate total maintenance cost
                            $maintResult = $conn->query("SELECT COALESCE(SUM(cost),0) AS total_maintenance FROM maintenance_logs");
                            $maintCost = $maintResult->fetch_assoc();

                            $combinedCost = $tripCost['total_fare'] + $maintCost['total_maintenance'];
                            $avgCost = $tripCost['total_trips'] > 0 ? $combinedCost / $tripCost['total_trips'] : 0;
                            ?>
                            <tr>
                                <td>₱<?= number_format($tripCost['total_fare'], 2) ?></td>
                                <td>₱<?= number_format($maintCost['total_maintenance'], 2) ?></td>
                                <td>₱<?= number_format($combinedCost, 2) ?></td>
                                <td>₱<?= number_format($avgCost, 2) ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
</body>
</html>
<?php $conn->close(); ?>