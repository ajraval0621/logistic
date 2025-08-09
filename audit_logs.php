<?php
include 'config.php';

session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "logistic_db");

// Handle filters
$action_filter = isset($_GET['action']) ? $_GET['action'] : 'all';
$date_filter = isset($_GET['date']) ? $_GET['date'] : 'all';
$user_filter = isset($_GET['user']) ? $_GET['user'] : 'all';

// Build query with filters
$query = "
    SELECT 
        l.*,
        CONCAT(u.name, ' ', u.surname) as user_name,
        u.username,
        u.role
    FROM audit_logs l
    LEFT JOIN users u ON l.user_id = u.id
    WHERE 1=1
";

if ($action_filter !== 'all') {
    $query .= " AND l.action = '" . $conn->real_escape_string($action_filter) . "'";
}

if ($user_filter !== 'all') {
    $query .= " AND l.user_id = '" . $conn->real_escape_string($user_filter) . "'";
}

if ($date_filter !== 'all') {
    switch ($date_filter) {
        case 'today':
            $query .= " AND DATE(l.created_at) = CURDATE()";
            break;
        case 'week':
            $query .= " AND l.created_at >= DATE_SUB(NOW(), INTERVAL 1 WEEK)";
            break;
        case 'month':
            $query .= " AND l.created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
            break;
    }
}

$query .= " ORDER BY l.created_at DESC";
$logs = $conn->query($query);

// Get unique actions for filter
$actions = $conn->query("SELECT DISTINCT action FROM audit_logs ORDER BY action");

// Get users for filter
$users = $conn->query("SELECT id, CONCAT(name, ' ', surname) as full_name FROM users ORDER BY name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit Logs | Fleet Management</title>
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

        .filters {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
            background: var(--bg-card);
            padding: 20px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
        }

        select {
            width: 100%;
            padding: 10px;
            border-radius: 4px;
            background: var(--bg-dark);
            color: var(--text-primary);
            border: 1px solid var(--border-color);
            cursor: pointer;
        }

        .log-card {
            background: var(--bg-card);
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 15px;
            border: 1px solid var(--border-color);
            transition: transform 0.3s ease;
        }

        .log-card:hover {
            transform: translateX(5px);
            border-left: 4px solid var(--primary-color);
        }

        .log-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border-color);
        }

        .log-time {
            color: var(--text-secondary);
            font-size: 0.9em;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }

        .user-avatar {
            background: var(--primary-color);
            color: var(--bg-dark);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        .user-details {
            font-size: 0.9em;
        }

        .action-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8em;
            font-weight: 600;
            background: rgba(255, 144, 0, 0.1);
            color: var(--primary-color);
            border: 1px solid var(--primary-color);
        }

        .log-details {
            background: rgba(255, 255, 255, 0.05);
            padding: 15px;
            border-radius: 4px;
            margin-top: 10px;
        }

        .ip-address {
            color: var(--text-secondary);
            font-size: 0.8em;
            margin-top: 10px;
        }

        @media (max-width: 768px) {
            .filters {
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
            <h1><i class="fas fa-history"></i> Audit Logs</h1>
        </div>

        <div class="filters">
            <select onchange="window.location.href='?action='+this.value+'&date=<?= $date_filter ?>&user=<?= $user_filter ?>'">
                <option value="all">All Actions</option>
                <?php while ($action = $actions->fetch_assoc()): ?>
                    <option value="<?= htmlspecialchars($action['action']) ?>" 
                            <?= $action_filter === $action['action'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($action['action']) ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <select onchange="window.location.href='?action=<?= $action_filter ?>&date='+this.value+'&user=<?= $user_filter ?>'">
                <option value="all" <?= $date_filter === 'all' ? 'selected' : '' ?>>All Time</option>
                <option value="today" <?= $date_filter === 'today' ? 'selected' : '' ?>>Today</option>
                <option value="week" <?= $date_filter === 'week' ? 'selected' : '' ?>>This Week</option>
                <option value="month" <?= $date_filter === 'month' ? 'selected' : '' ?>>This Month</option>
            </select>

            <select onchange="window.location.href='?action=<?= $action_filter ?>&date=<?= $date_filter ?>&user='+this.value">
                <option value="all">All Users</option>
                <?php while ($user = $users->fetch_assoc()): ?>
                    <option value="<?= $user['id'] ?>" 
                            <?= $user_filter === $user['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($user['full_name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <?php while ($log = $logs->fetch_assoc()): ?>
            <div class="log-card">
                <div class="log-header">
                    <span class="action-badge">
                        <i class="fas fa-dot-circle"></i>
                        <?= htmlspecialchars($log['action']) ?>
                    </span>
                    <span class="log-time">
                        <i class="far fa-clock"></i>
                        <?= date('M d, Y h:i:s A', strtotime($log['created_at'])) ?>
                    </span>
                </div>
                
                <div class="user-info">
                    <div class="user-avatar">
                        <?= strtoupper(substr($log['user_name'], 0, 1)) ?>
                    </div>
                    <div class="user-details">
                        <div><?= htmlspecialchars($log['user_name']) ?></div>
                        <div style="color: var(--text-secondary);">
                            <?= htmlspecialchars($log['username']) ?> (<?= htmlspecialchars($log['role']) ?>)
                        </div>
                    </div>
                </div>

                <?php if ($log['details']): ?>
                    <div class="log-details">
                        <?= htmlspecialchars($log['details']) ?>
                    </div>
                <?php endif; ?>

                <div class="ip-address">
                    <i class="fas fa-globe"></i>
                    IP Address: <?= htmlspecialchars($log['ip_address']) ?>
                </div>
            </div>
        <?php endwhile; ?>
    </div>

    <script>
        // Add any needed JavaScript functionality here
    </script>
</body>
</html>
<?php $conn->close(); ?>