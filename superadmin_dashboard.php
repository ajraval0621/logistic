<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';
session_start();

// Role verification
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: login.php");
    exit;
}

// Database connection with error handling
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // Set character set
    $conn->set_charset("utf8mb4");

} catch (Exception $e) {
    error_log("Database connection error: " . $e->getMessage());
    die("System Error: Unable to connect to database. Please try again later.");
}

// Add this at the beginning of your file after database connection
if ($conn->connect_errno) {
    error_log("Failed to connect to MySQL: " . $conn->connect_error);
    die('Database connection failed');
}

// Test query
$test = $conn->query("SELECT 1");
if (!$test) {
    error_log("Cannot execute queries: " . $conn->error);
    die('Database query failed');
}


// Add this temporary debug code
$tables = ['users', 'drivers', 'vehicles', 'reservations', 'payments'];
foreach ($tables as $table) {
    $count = $conn->query("SELECT COUNT(*) as count FROM $table")->fetch_assoc()['count'];
    error_log("Table {$table} has {$count} records");
}


// Check if tables exist and have data
$debug_queries = [
    "SHOW TABLES" => "Available tables",
    "SELECT COUNT(*) as count FROM users" => "Users count",
    "SELECT COUNT(*) as count FROM vehicles" => "Vehicles count",
    "SELECT COUNT(*) as count FROM reservations" => "Reservations count",
    "SELECT DISTINCT role FROM users" => "User roles",
    "SELECT DISTINCT status FROM reservations" => "Reservation statuses"
];




// Role verification with improved security
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: login.php");
    exit;
}

// Database connection with error handling
try {
    $conn = new mysqli("localhost", "root", "", "logistic_db");
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }


    $user_stmt = $conn->prepare("SELECT name, surname, username FROM users WHERE id = ?");
    $user_stmt->bind_param("i", $_SESSION['user_id']);
    $user_stmt->execute();
    $user_result = $user_stmt->get_result();
    $user_data = $user_result->fetch_assoc();
    $user_stmt->close();

    if (!$user_data) {
        throw new Exception("User data not found");
    }

    // Store user data in session
    $_SESSION['user_fullname'] = $user_data['name'] . ' ' . $user_data['surname'];
    $_SESSION['username'] = $user_data['username'];

} catch (Exception $e) {
    die("System Error: Please try again later.");
}
// After the stats try-catch block, add:
try {
    // Fetch pending assignments with detailed information
    $requests = $conn->query("
        SELECT 
            r.id,
            r.departure_time,
            r.status,
            r.created_at,
            CONCAT(u_driver.name, ' ', u_driver.surname) AS driver_name,
            v.plate_number,
            v.model AS vehicle_model,
            u_creator.username AS assigned_by,
            COALESCE(d.rating, 0) AS driver_rating
        FROM reservations r
        LEFT JOIN drivers d ON r.driver_id = d.id
        LEFT JOIN users u_driver ON d.user_id = u_driver.id
        LEFT JOIN vehicles v ON r.vehicle_id = v.id
        LEFT JOIN users u_creator ON r.created_by = u_creator.id
        WHERE r.status = 'pending'
        ORDER BY r.departure_time DESC
    ");

    if (!$requests) {
        throw new Exception("Failed to fetch pending assignments");
    }

} catch (Exception $e) {
    error_log("Error fetching assignments: " . $e->getMessage());
    $requests = null;
    $assign_msg = "<div class='message error'>Failed to load assignments</div>";
}

// Handle trip assignment with transaction
$assign_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_trip'])) {
    $trip_id = intval($_POST['trip_id']);
    $vehicle_id = intval($_POST['vehicle_id']);

    try {
        $conn->begin_transaction();

        // Check vehicle availability
        $check = $conn->prepare("SELECT status FROM vehicles WHERE id = ? FOR UPDATE");
        $check->bind_param("i", $vehicle_id);
        $check->execute();
        $result = $check->get_result()->fetch_assoc();
        $check->close();

        if (!$result || $result['status'] !== 'available') {
            throw new Exception("Vehicle is not available.");
        }

        // Assign vehicle to trip (update assignments table)
        $update_assignment = $conn->prepare("
            UPDATE assignments 
            SET vehicle_id = ?, status = 'ongoing', updated_at = NOW() 
            WHERE id = ? AND status = 'pending'
        ");
        $update_assignment->bind_param("ii", $vehicle_id, $trip_id);
        $update_assignment->execute();

        if ($update_assignment->affected_rows === 0) {
            throw new Exception("Assignment update failed.");
        }
        $update_assignment->close();

        // Update vehicle status
        $update_vehicle = $conn->prepare("
            UPDATE vehicles 
            SET status = 'in_use', last_updated = NOW() 
            WHERE id = ?
        ");
        $update_vehicle->bind_param("i", $vehicle_id);
        $update_vehicle->execute();
        $update_vehicle->close();

        // Log the action
        $details = json_encode([
            'trip_id' => $trip_id,
            'vehicle_id' => $vehicle_id,
            'action' => 'assign'
        ]);
        $log_stmt = $conn->prepare("
            INSERT INTO audit_logs (user_id, action, details, created_at) 
            VALUES (?, 'ASSIGNMENT', ?, NOW())
        ");
        $log_stmt->bind_param("is", $_SESSION['user_id'], $details);
        $log_stmt->execute();
        $log_stmt->close();

        $conn->commit();
        $assign_msg = "<div class='message success'>Assignment completed successfully!</div>";

    } catch (Exception $e) {
        $conn->rollback();
        $assign_msg = "<div class='message error'>Error: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}





// Add after session_start()
$debug = true; // Enable debugging

try {
    // First, verify database connection
    if ($conn->connect_errno) {
        throw new Exception("Failed to connect to MySQL: " . $conn->connect_error);
    }

    // Individual queries for better error tracking
    $stats = [];
    
    // Total Users Query - matching your actual users table
    $query = "SELECT COUNT(*) as count FROM users WHERE role != 'super_admin'";
    $result = $conn->query($query);
    $stats['total_users'] = $result->fetch_assoc()['count'] ?? 0;

    // Available Vehicles Query - matching your vehicles table
    $query = "SELECT COUNT(*) as count FROM vehicles WHERE status = 'available'";
    $result = $conn->query($query);
    $stats['available_vehicles'] = $result->fetch_assoc()['count'] ?? 0;

    // Active Drivers Query - matching your drivers table
    $query = "SELECT COUNT(*) as count FROM drivers d 
              JOIN users u ON d.user_id = u.id 
              WHERE u.role = 'driver'";
    $result = $conn->query($query);
    $stats['total_drivers'] = $result->fetch_assoc()['count'] ?? 0;

    // Active Trips Query
    $query = "SELECT COUNT(*) as count FROM reservations WHERE status = 'active'";
    $result = $conn->query($query);
    $stats['active_trips'] = $result->fetch_assoc()['count'];
    if ($debug) error_log("Active trips: " . $stats['active_trips']);

    // Pending Requests Query
    $query = "SELECT COUNT(*) as count FROM reservations WHERE status = 'pending'";
    $result = $conn->query($query);
    $stats['pending_requests'] = $result->fetch_assoc()['count'];
    if ($debug) error_log("Pending requests: " . $stats['pending_requests']);

    // Completed Trips Query
    $query = "SELECT COUNT(*) as count FROM reservations WHERE status = 'completed'";
    $result = $conn->query($query);
    $stats['completed_trips'] = $result->fetch_assoc()['count'];
    if ($debug) error_log("Completed trips: " . $stats['completed_trips']);

    // Total Revenue Query
    $query = "SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE status = 'completed'";
    $result = $conn->query($query);
    $stats['total_revenue'] = $result->fetch_assoc()['total'];
    if ($debug) error_log("Total revenue: " . $stats['total_revenue']);

    // Debug output
    if ($debug) {
        echo "<!--\nDEBUG Statistics:\n";
        print_r($stats);
        echo "\n-->";
    }

} catch (Exception $e) {
    error_log("Dashboard Error: " . $e->getMessage());
    $stats = array_fill_keys([
        'total_users',
        'available_vehicles',
        'total_drivers',
        'active_trips',
        'pending_requests',
        'completed_trips',
        'total_revenue'
    ], 0);
    echo "<div class='message error'>Error loading dashboard statistics: " . htmlspecialchars($e->getMessage()) . "</div>";
}

// Add after stats queries (before HTML output)
try {
    // Calculate Transport Cost and Optimization (TCAO)
    // Example: Sum all completed trip fares and show average cost per trip
    $tcao_query = $conn->query("
        SELECT 
            COALESCE(SUM(r.fare), 0) AS total_cost,
            COUNT(r.id) AS total_trips,
            COALESCE(AVG(r.fare), 0) AS avg_cost
        FROM reservations r
        WHERE r.status = 'completed'
    ");
    $tcao = $tcao_query->fetch_assoc();
    $stats['tcao_total_cost'] = $tcao['total_cost'];
    $stats['tcao_total_trips'] = $tcao['total_trips'];
    $stats['tcao_avg_cost'] = $tcao['avg_cost'];
} catch (Exception $e) {
    $stats['tcao_total_cost'] = 0;
    $stats['tcao_total_trips'] = 0;
    $stats['tcao_avg_cost'] = 0;
}

// Transport Cost & Optimization (TCO) calculation for dashboard
// Get total trip cost (completed fares)
$tcao_trip = $conn->query("SELECT COALESCE(SUM(fare),0) AS total_fare, COUNT(id) AS total_trips FROM reservations WHERE status='completed'");
$tcao_trip_data = $tcao_trip->fetch_assoc();

// Get total maintenance cost
$tcao_maint = $conn->query("SELECT COALESCE(SUM(cost),0) AS total_maintenance FROM maintenance_logs");
$tcao_maint_data = $tcao_maint->fetch_assoc();

$tcao_combined = $tcao_trip_data['total_fare'] + $tcao_maint_data['total_maintenance'];
$tcao_avg = $tcao_trip_data['total_trips'] > 0 ? $tcao_combined / $tcao_trip_data['total_trips'] : 0;
?>


<?php
if (isset($_GET['ajax_notif'])) {
    header('Content-Type: application/json');
    $notif_msgs = $conn->query("
        SELECT m.id, m.subject, m.message, m.created_at, m.is_read
        FROM messages m
        WHERE m.recipient_id = 1
        ORDER BY m.created_at DESC
        LIMIT 10
    ");
    $data = [];
    while ($msg = $notif_msgs->fetch_assoc()) {
        $data[] = [
            'id' => $msg['id'],
            'subject' => $msg['subject'],
            'message' => $msg['message'],
            'created_at' => date('M d, Y H:i', strtotime($msg['created_at'])),
            'is_read' => $msg['is_read']
        ];
    }
    echo json_encode($data);
    exit;
}

// AJAX endpoint to mark all as read
if (isset($_GET['mark_notif_read'])) {
    $conn->query("UPDATE messages SET is_read = 1 WHERE recipient_id = 1 AND is_read = 0");
    echo json_encode(['success' => true]);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Dashboard | Fleet Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/superadmin.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
    :root {
    --primary: #ff9000;
    --bg-dark: #181818;
    --bg-light: #232323;
    --text-light: #ffffff;
    --text-gray: #999999;
    --success: #4CAF50;
    --danger: #f44336;
    --warning: #ff9800;
}

/* Base Styles */
body {
    margin: 0;
    padding: 0;
    background: var(--bg-dark);
    color: var(--text-light);
    font-family: 'Segoe UI', Arial, sans-serif;
}

.dashboard-container {
    display: flex;
    min-height: 100vh;
}

/* Sidebar Styles */
.sidebar {
    width: 250px;
    background: var(--bg-light);
    padding: 20px 0;
    border-right: 1px solid rgba(255,255,255,0.1);
}

.sidebar-header {
    padding: 0 20px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    color: var(--primary);
    font-size: 1.2rem;
    font-weight: bold;
}

.sidebar-nav {
    display: flex;
    flex-direction: column;
}

.sidebar-nav a {
    padding: 12px 20px;
    color: var(--text-light);
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s ease;
}

.sidebar-nav a:hover,
.sidebar-nav a.active {
    background: rgba(255,144,0,0.1);
    color: var(--primary);
}

.sidebar-nav a i {
    width: 20px;
    text-align: center;
}

/* Main Content Styles */
.main-content {
    flex: 1;
    padding: 20px;
    overflow-y: auto;
}

.top-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.user-info {
    display: flex;
    align-items: center;
    gap: 10px;
}

/* Statistics Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: var(--bg-light);
    padding: 20px;
    border-radius: 10px;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    transition: transform 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-5px);
}

.stat-card i {
    font-size: 2rem;
    color: var(--primary);
    margin-bottom: 10px;
}

.stat-card h3 {
    margin: 0;
    font-size: 1rem;
    color: var(--text-gray);
}

.stat-card p {
    margin: 10px 0 0;
    font-size: 1.5rem;
    font-weight: bold;
    color: var(--text-light);
}

/* Table Styles */
.table-responsive {
    overflow-x: auto;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
    background: var(--bg-light);
    border-radius: 10px;
    overflow: hidden;
}

.data-table th,
.data-table td {
    padding: 12px 15px;
    text-align: left;
}

.data-table th {
    background: rgba(255,255,255,0.05);
    font-weight: 600;
    color: var(--primary);
}

.data-table tr:hover {
    background: rgba(255,255,255,0.02);
}

/* Status Badges */
.status-badge {
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 0.8rem;
    font-weight: 600;
}

.status-badge.pending {
    background: rgba(255,152,0,0.1);
    color: var(--warning);
}

.status-badge.ongoing {
    background: rgba(76,175,80,0.1);
    color: var(--success);
}

/* Forms and Buttons */
.btn {
    padding: 8px 16px;
    border-radius: 6px;
    border: none;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn-primary {
    background: var(--primary);
    color: var(--bg-dark);
}

.btn-secondary {
    background: rgba(255,255,255,0.1);
    color: var(--text-light);
}

.btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
}

/* Messages */
.message {
    padding: 12px 20px;
    border-radius: 6px;
    margin-bottom: 20px;
}

.message.success {
    background: rgba(76,175,80,0.1);
    border: 1px solid var(--success);
    color: var(--success);
}

.message.error {
    background: rgba(244,67,54,0.1);
    border: 1px solid var(--danger);
    color: var(--danger);
}

/* Responsive Design */
@media (max-width: 768px) {
    .dashboard-container {
        flex-direction: column;
    }

    .sidebar {
        width: 100%;
        padding: 10px 0;
    }

    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

 section
.table-responsive {
    margin: 20px 0;
    background: var(--bg-light);
    border-radius: 10px;
    padding: 20px;
    overflow-x: auto;
}

.action-buttons {
    display: flex;
    gap: 10px;
    align-items: center;
}

.assign-form {
    display: flex;
    gap: 10px;
    align-items: center;
}

.assign-form select {
    background: var(--bg-dark);
    color: var(--text-light);
    border: 1px solid rgba(255,255,255,0.1);
    padding: 8px;
    border-radius: 4px;
    min-width: 200px;
}

.rating {
    background: rgba(255,144,0,0.1);
    color: var(--primary);
    padding: 2px 6px;
    border-radius: 4px;
    font-size: 0.8rem;
    margin-left: 8px;
}

.no-data {
    text-align: center;
    padding: 40px;
    color: var(--text-gray);
}

.no-data i {
    font-size: 3rem;
    margin-bottom: 15px;
    color: var(--primary);
}

@media (max-width: 768px) {
    .action-buttons,
    .assign-form {
        flex-direction: column;
        align-items: stretch;
    }
    
    .assign-form select {
        min-width: unset;
        width: 100%;
    }
}
/* Dashboard Overview Styles */
.top-bar {
    background: var(--bg-light);
    padding: 1.5rem;
    border-radius: 10px;
    margin-bottom: 2rem;
}

.welcome-section h1 {
    margin: 0;
    color: var(--text-light);
    font-size: 1.75rem;
}

.datetime {
    color: var(--text-gray);
    margin-top: 0.25rem;
}

.user-info {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.user-details {
    text-align: right;
}

.user-name {
    font-weight: 600;
    color: var(--text-light);
}

.user-role {
    color: var(--primary);
    font-size: 0.875rem;
}

.user-avatar {
    width: 40px;
    height: 40px;
    background: var(--primary);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--bg-dark);
}

/* Quick Stats Styles */
.quick-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: var(--bg-light);
    border-radius: 10px;
    padding: 1.5rem;
    display: flex;
    align-items: center;
    gap: 1.5rem;
    transition: transform 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-5px);
}

.stat-card.primary { border-left: 4px solid var(--primary); }
.stat-card.success { border-left: 4px solid var(--success); }
.stat-card.warning { border-left: 4px solid var(--warning); }
.stat-card.info { border-left: 4px solid #0088cc; }

.stat-icon {
    font-size: 2rem;
    width: 60px;
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    background: rgba(255,255,255,0.05);
}

.stat-details h3 {
    margin: 0;
    font-size: 1rem;
    color: var(--text-gray);
}

.stat-number {
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--text-light);
    margin: 0.5rem 0;
}

.stat-label {
    font-size: 0.875rem;
    color: var(--text-gray);
}

/* Detailed Statistics Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
}

.stat-tile {
    background: var(--bg-light);
    border-radius: 10px;
    padding: 1.5rem;
    text-align: center;
    transition: transform 0.3s ease;
}

.stat-tile:hover {
    transform: translateY(-5px);
}

.stat-tile i {
    font-size: 2rem;
    color: var(--primary);
    margin-bottom: 1rem;
}

.stat-content h3 {
    margin: 0;
    color: var(--text-gray);
    font-size: 1rem;
}

.stat-content p {
    font-size: 1.75rem;
    font-weight: 600;
    color: var(--text-light);
    margin: 0.5rem 0;
}

.stat-content small {
    color: var(--text-gray);
    font-size: 0.875rem;
}
    
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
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
    <a href="driver_trip_performance.php"><i class="fas fa-chart-line"></i> Performance</a>
    <a href="mobile_fleet_command.php"><i class="fas fa-mobile-alt"></i> Mobile Fleet Command</a>
    <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
</nav>
        </div>

        <!-- Main Content -->
       
<!-- Main Content -->
<main class="main-content">
    <div class="top-bar">
        <div class="welcome-section">
            <h1>Dashboard Overview</h1>
            <p class="datetime"><?= date('l, F j, Y') ?></p>
        </div>
        <div class="user-info">
            <!-- Notification Icon for Contact Messages -->
            <?php
            // Count unread contact messages for admin (recipient_id = 1)
            $notif_sql = "SELECT COUNT(*) as unread_count FROM messages WHERE recipient_id = 1 AND is_read = 0";
            $notif_result = $conn->query($notif_sql);
            $unread_count = $notif_result ? $notif_result->fetch_assoc()['unread_count'] : 0;
            ?>
            <div class="notification-icon" style="position:relative; margin-right:20px;">
                <a href="#" id="notifBell" title="Contact Messages">
                    <i class="fas fa-bell" style="font-size:1.7em; color:#ff9000;"></i>
                    <?php if ($unread_count > 0): ?>
                        <span class="notif-badge" style="position:absolute;top:-8px;right:-8px;background:#ff9000;color:#fff;border-radius:50%;padding:2px 7px;font-size:0.9em;">
                            <?= $unread_count ?>
                        </span>
                    <?php endif; ?>
                </a>
                <!-- Dropdown for messages -->
                <div id="notifDropdown" style="display:none;position:absolute;right:0;top:35px;min-width:320px;z-index:999;background:#232323;border-radius:8px;box-shadow:0 4px 16px rgba(0,0,0,0.15);">
                    <div style="padding:12px 16px;border-bottom:1px solid #444;font-weight:bold;color:#ff9000;">Contact Messages</div>
                    <?php
                    $notif_msgs = $conn->query("
                        SELECT m.id, m.subject, m.message, m.created_at
                        FROM messages m
                        WHERE m.recipient_id = 1
                        ORDER BY m.created_at DESC
                        LIMIT 5
                    ");
                    if ($notif_msgs && $notif_msgs->num_rows > 0):
                        while ($msg = $notif_msgs->fetch_assoc()):
                    ?>
                        <div style="padding:10px 16px;border-bottom:1px solid #333;">
                            <div style="font-size:1em;font-weight:600;color:#fff;"><?= htmlspecialchars($msg['subject']) ?></div>
                            <div style="font-size:0.95em;color:#ccc;"><?= htmlspecialchars($msg['message']) ?></div>
                            <div style="font-size:0.85em;color:#ff9000;"><?= date('M d, Y H:i', strtotime($msg['created_at'])) ?></div>
                        </div>
                    <?php endwhile; else: ?>
                        <div style="padding:16px;color:#ccc;">No contact messages</div>
                    <?php endif; ?>
                    <div style="text-align:center;padding:10px;">
                        <a href="#messages-section" style="color:#ff9000;text-decoration:underline;">View all messages</a>
                    </div>
                </div>
            </div>
            <!-- End Notification Icon -->
            <div class="user-details">
                <span class="user-name"><?= htmlspecialchars($_SESSION['user_fullname']) ?></span>
                <span class="user-role">Super Administrator</span>
            </div>
            <div class="user-avatar">
                <i class="fas fa-user-shield"></i>
            </div>
        </div>
    </div>

    <!-- Quick Stats Summary -->
    <div class="quick-stats">
        <div class="stat-card primary">
            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-details">
                <h3>Active Users</h3>
                <p class="stat-number"><?= number_format($stats['total_users']) ?></p>
                <span class="stat-label">Total Registered</span>
            </div>
        </div>

        <div class="stat-card success">
            <div class="stat-icon">
                <i class="fas fa-taxi"></i>
            </div>
            <div class="stat-details">
                <h3>Fleet Status</h3>
                <p class="stat-number"><?= number_format($stats['available_vehicles']) ?></p>
                <span class="stat-label">Vehicles Available</span>
            </div>
        </div>

        <div class="stat-card warning">
            <div class="stat-icon">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-details">
                <h3>Pending Requests</h3>
                <p class="stat-number"><?= number_format($stats['pending_requests']) ?></p>
                <span class="stat-label">Awaiting Action</span>
            </div>
        </div>

        <div class="stat-card info">
            <div class="stat-icon">
                <i class="fas fa-calculator"></i>
            </div>
            <div class="stat-details">
                <h3>Transport Cost & Optimization</h3>
                <p class="stat-number">₱<?= number_format($tcao_combined, 2) ?></p>
                <span class="stat-label">
                    Trip Cost: ₱<?= number_format($tcao_trip_data['total_fare'], 2) ?><br>
                    Maintenance: ₱<?= number_format($tcao_maint_data['total_maintenance'], 2) ?><br>
                    Avg/Trip: ₱<?= number_format($tcao_avg, 2) ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Detailed Statistics Grid -->
    <div class="stats-grid">
        <div class="stat-tile">
            <i class="fas fa-user-tie"></i>
            <div class="stat-content">
                <h3>Drivers</h3>
                <p><?= number_format($stats['total_drivers']) ?></p>
                <small>Active Drivers</small>
            </div>
        </div>

        <div class="stat-tile">
            <i class="fas fa-route"></i>
            <div class="stat-content">
                <h3>Active Trips</h3>
                <p><?= number_format($stats['active_trips']) ?></p>
                <small>In Progress</small>
            </div>
        </div>

    
    </div>

  

            <!-- Pending Assignments Section -->
            <section class="assignments-section">
                <h2>Pending Assignments</h2>
                <?= $assign_msg ?>
                
            
<div class="table-responsive">
    <?php if ($requests && $requests->num_rows > 0): ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Driver</th>
                    <th>Departure</th>
                    <th>Vehicle</th>
                    <th>Status</th>
                    <th>Created By</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $requests->fetch_assoc()): ?>
                    <tr>
                        <td>#<?= htmlspecialchars($row['id'] ?? '') ?></td>
                        <td>
                            <?= htmlspecialchars($row['driver_name'] ?? '') ?>
                            <?php if (isset($row['driver_rating']) && $row['driver_rating']): ?>
                                <span class="rating">
                                    <?= number_format($row['driver_rating'], 1) ?> ⭐
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= $row['departure_time'] ? date('M d, Y H:i', strtotime($row['departure_time'])) : 'N/A' ?>
                        </td>
                        <td><?= htmlspecialchars($row['plate_number'] ?? 'Not Assigned') ?></td>
                        <td>
                            <span class="status-badge <?= strtolower($row['status'] ?? '') ?>">
                                <?= ucfirst($row['status'] ?? '') ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($row['assigned_by'] ?? '') ?></td>
                        <td>
                            <div class="action-buttons">
                                <form method="POST" class="assign-form">
                                    <input type="hidden" name="trip_id" value="<?= $row['id'] ?>">
                                    <select name="vehicle_id" required>
                                        <option value="">Select Vehicle</option>
                                        <?php
                                        $vehicles = $conn->query("
                                            SELECT id, plate_number, model, fuel_level 
                                            FROM vehicles 
                                            WHERE status = 'available' 
                                            ORDER BY plate_number ASC
                                        ");
                                        while ($v = $vehicles->fetch_assoc()): ?>
                                            <option value="<?= $v['id'] ?>">
                                                <?= htmlspecialchars($v['plate_number']) ?> 
                                                (<?= htmlspecialchars($v['model']) ?>) - 
                                                Fuel: <?= $v['fuel_level'] ?>%
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                    <button type="submit" name="assign_trip" class="btn btn-primary">
                                        <i class="fas fa-check"></i> Assign
                                    </button>
                                </form>
                                <a href="view_assignment.php?id=<?= $row['id'] ?>" class="btn btn-secondary">
                                    <i class="fas fa-eye"></i> View
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="no-data">
            <i class="fas fa-inbox"></i>
            <p>No pending assignments found</p>
        </div>
    <?php endif; ?>
</div>

            </section>

            <!-- Add after Quick Stats or Detailed Statistics Grid -->
            

    <script>
        // Add any JavaScript functionality here
        document.addEventListener('DOMContentLoaded', function() {
            const bell = document.getElementById('notifBell');
            const dropdown = document.getElementById('notifDropdown');
            const notifBadge = document.querySelector('.notif-badge');
            const notifList = document.getElementById('notifDropdown').querySelector('div:not([style])'); // The messages container

            // Load notifications via AJAX
            function loadNotifications() {
                fetch('superadmin_dashboard.php?ajax_notif=1')
                    .then(res => res.json())
                    .then(data => {
                        let unread = 0;
                        let html = '';
                        if (data.length === 0) {
                            html = '<div style="padding:16px;color:#ccc;">No contact messages</div>';
                        } else {
                            data.forEach(msg => {
                                if (msg.is_read == 0) unread++;
                                html += `
                                    <div style="padding:10px 16px;border-bottom:1px solid #333;${msg.is_read == 0 ? 'background:#2a2a2a;' : ''}">
                                        <div style="font-size:1em;font-weight:600;color:#fff;">${msg.subject}</div>
                                        <div style="font-size:0.95em;color:#ccc;">${msg.message}</div>
                                        <div style="font-size:0.85em;color:#ff9000;">${msg.created_at}</div>
                                    </div>
                                `;
                            });
                        }
                        notifList.innerHTML = html;
                        notifBadge.textContent = unread;
                        notifBadge.style.display = unread > 0 ? 'inline-block' : 'none';
                    });
            }

            // Show/hide dropdown and mark as read
            bell.addEventListener('click', function(e) {
                e.preventDefault();
                dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
                if (dropdown.style.display === 'block') {
                    // Mark all as read when dropdown is opened
                    fetch('superadmin_dashboard.php?mark_notif_read=1')
                        .then(() => loadNotifications());
                }
            });

            // Hide dropdown when clicking outside
            document.addEventListener('click', function(e) {
                if (!bell.contains(e.target) && !dropdown.contains(e.target)) {
                    dropdown.style.display = 'none';
                }
            });
            setInterval(loadNotifications, 30000); // Refresh every 30 seconds

            // Initial load
            loadNotifications();
        });

        // Function to open the Mobile Fleet Command page in a new tab/window
        function openMobileFleetCommand() {
            window.open('mobile_fleet_command.php', '_blank');
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>