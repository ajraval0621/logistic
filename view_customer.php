<?php

session_start();

// Database connection
$conn = new mysqli('localhost', 'root', '', 'logistic_db');
if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: login.php");
    exit;
}

// Get customer ID and validate
$customer_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$customer_id) {
    header("Location: manage_users.php?error=invalid_id");
    exit;
}

try {
    // Fetch customer details
    $query = "
        SELECT 
            u.*,
            (SELECT COUNT(*) FROM reservations r WHERE r.customer_id = u.id) as total_bookings,
            (SELECT COUNT(*) FROM reservations r WHERE r.customer_id = u.id AND r.status = 'completed') as completed_trips
        FROM users u
        WHERE u.id = ? AND u.role = 'customer'
    ";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $customer = $result->fetch_assoc();

    if (!$customer) {
        throw new Exception("Customer not found");
    }

    // Fetch recent bookings
    $bookings_query = "
        SELECT 
            r.*,
            d.license_number,
            CONCAT(u.name, ' ', u.surname) as driver_name,
            v.model,
            v.plate_number
        FROM reservations r
        LEFT JOIN drivers d ON r.driver_id = d.id
        LEFT JOIN users u ON d.user_id = u.id
        LEFT JOIN vehicles v ON r.vehicle_id = v.id
        WHERE r.customer_id = ?
        ORDER BY r.created_at DESC
        LIMIT 5
    ";

    $stmt = $conn->prepare($bookings_query);
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $bookings = $stmt->get_result();

} catch (Exception $e) {
    error_log("Error in view_customer.php: " . $e->getMessage());
    header("Location: manage_users.php?error=query_failed");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>View Customer | Fleet Management</title>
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

        .customer-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #333;
        }

        .customer-avatar {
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

        .customer-info h1 {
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

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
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

        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.9em;
        }

        .status-completed { background: #28a745; }
        .status-pending { background: #ffc107; }
        .status-active { background: #17a2b8; }
    </style>
    <script>
        function goBack() {
            if (document.referrer) {
                // Go back to previous page if there is one
                window.location.href = document.referrer;
            } else {
                // Fallback to manage_users.php if no referrer exists
                window.location.href = 'manage_users.php';
            }
        }
    </script>
</head>
<body>
    <div class="container">
        <a href="javascript:void(0)" onclick="goBack()" class="back-link">
            <i class="fas fa-arrow-left"></i> Back
        </a>

        <div class="customer-header">
            <div class="customer-avatar">
                <i class="fas fa-user"></i>
            </div>
            <div class="customer-info">
                <h1><?= htmlspecialchars($customer['name']) ?></h1>
                <p><i class="fas fa-phone"></i> <?= htmlspecialchars($customer['phone']) ?></p>
                <p><i class="fas fa-envelope"></i> <?= htmlspecialchars($customer['email']) ?></p>
                <p><i class="fas fa-calendar"></i> Member since: <?= date('F Y', strtotime($customer['created_at'])) ?></p>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Bookings</h3>
                <p><?= number_format($customer['total_bookings']) ?></p>
            </div>
            <div class="stat-card">
                <h3>Completed Trips</h3>
                <p><?= number_format($customer['completed_trips']) ?></p>
            </div>
            <div class="stat-card">
                <h3>Success Rate</h3>
                <p><?= $customer['total_bookings'] ? 
                    round(($customer['completed_trips'] / $customer['total_bookings']) * 100) : 0 ?>%</p>
            </div>
        </div>

        <h2 style="color: #ff8c00; margin-top: 30px;">Recent Bookings</h2>
        <?php if ($bookings->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Driver</th>
                        <th>Vehicle</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($booking = $bookings->fetch_assoc()): ?>
                        <tr>
                            <td><?= date('M d, Y', strtotime($booking['created_at'])) ?></td>
                            <td><?= htmlspecialchars($booking['driver_name'] ?? 'Not Assigned') ?></td>
                            <td><?= htmlspecialchars($booking['model'] . ' (' . $booking['plate_number'] . ')') ?></td>
                            <td>
                                <span class="status-badge status-<?= strtolower($booking['status']) ?>">
                                    <?= ucfirst(htmlspecialchars($booking['status'])) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="text-align: center; color: #666;">No bookings found for this customer</p>
        <?php endif; ?>
    </div>
</body>
</html>
<?php $conn->close(); ?>