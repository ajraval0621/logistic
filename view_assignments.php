<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "logistic_db");

// Handle filters
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$date_filter = isset($_GET['date']) ? $_GET['date'] : 'all';

// Build query with filters
$query = "
    SELECT 
        a.*, 
        CONCAT(u.name, ' ', u.surname) as driver_name,
        v.plate_number,
        v.model as vehicle_model,
        v.type as vehicle_type,
        creator.username as created_by
    FROM assignments a
    LEFT JOIN drivers d ON a.driver_id = d.id
    LEFT JOIN users u ON d.user_id = u.id
    LEFT JOIN vehicles v ON a.vehicle_id = v.id
    LEFT JOIN users creator ON a.created_by = creator.id
    WHERE 1=1
";

if ($status_filter !== 'all') {
    $query .= " AND a.status = '" . $conn->real_escape_string($status_filter) . "'";
}

if ($date_filter !== 'all') {
    switch ($date_filter) {
        case 'today':
            $query .= " AND DATE(a.departure_time) = CURDATE()";
            break;
        case 'week':
            $query .= " AND a.departure_time >= DATE_SUB(NOW(), INTERVAL 1 WEEK)";
            break;
        case 'month':
            $query .= " AND a.departure_time >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
            break;
    }
}

$query .= " ORDER BY a.created_at DESC";
$assignments = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Assignments | Fleet Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #ff9000;
            --bg-dark: #181818;
            --bg-card: #232323;
            --border-color: #333;
            --text-primary: #fff;
            --text-secondary: #999;
        }

        body {
            background: var(--bg-dark);
            color: var(--text-primary);
            font-family: 'Segoe UI', Arial, sans-serif;
            margin: 0;
            padding: 20px;
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--border-color);
        }

        .back-link {
            color: var(--primary-color);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: transform 0.3s ease;
        }

        .back-link:hover {
            transform: translateX(-5px);
        }

        .filters {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            background: var(--bg-card);
            padding: 15px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
        }

        select {
            padding: 8px 12px;
            border-radius: 4px;
            background: var(--bg-dark);
            color: var(--text-primary);
            border: 1px solid var(--border-color);
            cursor: pointer;
        }

        .assignment-card {
            background: var(--bg-card);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid var(--border-color);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .assignment-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }

        .assignment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border-color);
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.9em;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .status-pending { 
            background: #ffd700; 
            color: #000; 
        }
        .status-ongoing { 
            background: #4CAF50; 
            color: #fff; 
        }
        .status-completed { 
            background: #2196F3; 
            color: #fff; 
        }
        .status-cancelled { 
            background: #f44336; 
            color: #fff; 
        }

        .assignment-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .detail-group {
            background: rgba(255,255,255,0.05);
            padding: 15px;
            border-radius: 8px;
        }

        .detail-label {
            color: var(--text-secondary);
            font-size: 0.9em;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .detail-value {
            color: var(--text-primary);
            font-weight: 500;
            font-size: 1.1em;
        }

        .actions {
            margin-top: 15px;
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 8px 16px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: var(--primary-color);
            color: var(--bg-dark);
        }

        .btn-secondary {
            background: var(--border-color);
            color: var(--text-primary);
        }

        .btn:hover {
            transform: translateY(-2px);
            opacity: 0.9;
        }

        @media (max-width: 768px) {
            .filters {
                flex-direction: column;
            }
            .assignment-details {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <a href="superadmin_dashboard.php" class="back-link">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
            <h1><i class="fas fa-clipboard-list"></i> Assignment List</h1>
        </div>

        <div class="filters">
            <select onchange="window.location.href='?status='+this.value+'&date=<?= $date_filter ?>'">
                <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>All Status</option>
                <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="ongoing" <?= $status_filter === 'ongoing' ? 'selected' : '' ?>>Ongoing</option>
                <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>Completed</option>
                <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
            </select>

            <select onchange="window.location.href='?status=<?= $status_filter ?>&date='+this.value">
                <option value="all" <?= $date_filter === 'all' ? 'selected' : '' ?>>All Time</option>
                <option value="today" <?= $date_filter === 'today' ? 'selected' : '' ?>>Today</option>
                <option value="week" <?= $date_filter === 'week' ? 'selected' : '' ?>>This Week</option>
                <option value="month" <?= $date_filter === 'month' ? 'selected' : '' ?>>This Month</option>
            </select>
        </div>

        <?php while ($assignment = $assignments->fetch_assoc()): ?>
            <div class="assignment-card">
                <div class="assignment-header">
                    <h3>
                        <i class="fas fa-truck"></i>
                        Assignment #<?= htmlspecialchars($assignment['id']) ?>
                    </h3>
                    <span class="status-badge status-<?= strtolower($assignment['status']) ?>">
                        <i class="fas fa-circle"></i>
                        <?= htmlspecialchars(ucfirst($assignment['status'])) ?>
                    </span>
                </div>
                <div class="assignment-details">
                    <div class="detail-group">
                        <div class="detail-label">
                            <i class="fas fa-user"></i> Driver
                        </div>
                        <div class="detail-value">
                            <?= htmlspecialchars($assignment['driver_name']) ?>
                        </div>
                    </div>
                    <div class="detail-group">
                        <div class="detail-label">
                            <i class="fas fa-truck-moving"></i> Vehicle
                        </div>
                        <div class="detail-value">
                            <?= htmlspecialchars($assignment['plate_number']) ?>
                            <div style="font-size: 0.8em; color: var(--text-secondary);">
                                <?= htmlspecialchars($assignment['vehicle_model']) ?> - 
                                <?= htmlspecialchars($assignment['vehicle_type']) ?>
                            </div>
                        </div>
                    </div>
                    <div class="detail-group">
                        <div class="detail-label">
                            <i class="fas fa-calendar-alt"></i> Schedule
                        </div>
                        <div class="detail-value">
                            <div>Departure: <?= date('M d, Y h:i A', strtotime($assignment['departure_time'])) ?></div>
                            <?php if ($assignment['return_time']): ?>
                                <div>Return: <?= date('M d, Y h:i A', strtotime($assignment['return_time'])) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="detail-group">
                        <div class="detail-label">
                            <i class="fas fa-info-circle"></i> Additional Info
                        </div>
                        <div class="detail-value">
                            <div>Created by: <?= htmlspecialchars($assignment['created_by']) ?></div>
                            <div>Created: <?= date('M d, Y', strtotime($assignment['created_at'])) ?></div>
                        </div>
                    </div>
                </div>
                <div class="actions">
                    <button class="btn btn-primary">
                        <i class="fas fa-edit"></i> Edit
                    </button>
                    <button class="btn btn-secondary">
                        <i class="fas fa-eye"></i> View Details
                    </button>
                </div>
            </div>
        <?php endwhile; ?>
    </div>

    <script>
        // Add any JavaScript functionality here
    </script>
</body>
</html>
<?php $conn->close(); ?>