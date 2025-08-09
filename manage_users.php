<?php

session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "logistic_db");

// Handle delete user (except self)
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    if ($id != $_SESSION['user_id']) {
        $conn->query("DELETE FROM users WHERE id=$id");
    }
    header("Location: users.php");
    exit;
}

// Update the search query to include all user types except super_admin
if (isset($_GET['search'])) {
    $search = $conn->real_escape_string($_GET['search']);
    $users = $conn->query("
        SELECT 
            u.id, 
            u.username, 
            u.name, 
            u.phone, 
            u.role,
            d.license_number,
            d.id as driver_id 
        FROM users u
        LEFT JOIN drivers d ON u.id = d.user_id
        WHERE u.role != 'super_admin'
        AND (u.name LIKE '%$search%' 
             OR u.username LIKE '%$search%'
             OR d.license_number LIKE '%$search%')
        ORDER BY u.role, u.name ASC
    ");
} else {
    // First update your users query to include all necessary fields
    $query = "
        SELECT 
            u.id,
            u.username,
            u.name,
            u.phone,
            u.email,
            u.role,
            d.id as driver_id,
            d.license_number
        FROM users u
        LEFT JOIN drivers d ON u.id = d.user_id
        WHERE u.role != 'super_admin'
        ORDER BY u.role, u.name ASC
    ";

    $users = $conn->query($query);
}

// Add function to log user actions
function logUserAction($conn, $user_id, $action, $details = '') {
    $ip = $_SERVER['REMOTE_ADDR'];
    $stmt = $conn->prepare("INSERT INTO user_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $user_id, $action, $details, $ip);
    $stmt->execute();
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Driver Management | Fleet & Transportation Operations</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* General Styles */
        body {
            background: #121212; /* Dark background */
            color: #e0e0e0; /* Light text for contrast */
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 900px;
            margin: 40px auto;
            background: #1e1e1e; /* Slightly lighter than body background */
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3); /* Stronger shadow for depth */
            padding: 30px;
        }

        h1 {
            color: #ff9800; /* Orange header */
            margin-bottom: 20px;
            text-align: center;
            font-weight: 600;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5); /* Text shadow for emphasis */
        }

        /* Back Link */
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #bdbdbd; /* Light gray for back link */
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }

        .back-link:hover {
            color: #ff9800; /* Orange on hover */
        }

        /* Search Container */
        .search-container {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
        }

        .search-container input {
            flex: 1;
            padding: 10px;
            border: 1px solid #ff8c00;
            border-radius: 4px;
            background: #1a1a1a;
            color: #ffffff;
        }

        .search-container button {
            padding: 10px 20px;
            background: #ff8c00;
            border: none;
            border-radius: 4px;
            color: white;
            cursor: pointer;
        }

        .search-container button:hover {
            background: #ffa500;
        }

        /* Table Styles */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: #1a1a1a;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #333;
        }

        th {
            background: #ff8c00;
            color: white;
        }

        tr:hover {
            background: #222;
        }

        .actions {
            display: flex;
            gap: 5px;
        }

        .actions a {
            padding: 5px 10px;
            border-radius: 4px;
            color: white;
            text-decoration: none;
            font-size: 0.9em;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .view-btn {
            background: #2196F3;
        }

        .edit-btn {
            background: #ff8c00;
        }

        .delete-btn {
            background: #dc3545;
        }

        .view-btn:hover { background: #1976D2; }
        .edit-btn:hover { background: #ffa500; }
        .delete-btn:hover { background: #c82333; }

        .user-type {
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 0.8em;
            text-transform: capitalize;
        }

        .type-driver { background: #28a745; }
        .type-customer { background: #17a2b8; }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.7);
        }

        .modal-content {
            background: #1e1e1e;
            margin: 10% auto;
            padding: 20px;
            border: 1px solid #333;
            width: 90%;
            max-width: 500px;
            border-radius: 8px;
            position: relative;
        }

        .modal-close {
            color: #ff8c00;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .modal-close:hover {
            color: #ffa500;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #ff8c00;
        }

        .form-group input {
            width: 100%;
            padding: 8px;
            border: 1px solid #333;
            border-radius: 4px;
            background: #252525;
            color: white;
            box-sizing: border-box;
        }

        .submit-btn {
            width: 100%;
            padding: 10px;
            background: #ff8c00;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }

        .submit-btn:hover {
            background: #ffa500;
        }

        /* Add new styles for logs and profile */
        .user-card {
            background: #1e1e1e;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid #333;
        }

        .user-info {
            display: flex;
            gap: 20px;
            margin-bottom: 15px;
        }

        .avatar {
            width: 100px;
            height: 100px;
            background: #ff8c00;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            color: white;
        }

        .user-details {
            flex: 1;
        }

        .activity-log {
            background: #252525;
            padding: 15px;
            border-radius: 6px;
            margin-top: 15px;
        }

        .log-entry {
            padding: 8px;
            border-bottom: 1px solid #333;
        }

        .log-entry:last-child {
            border-bottom: none;
        }

        .timestamp {
            color: #666;
            font-size: 0.9em;
        }

        .tab-container {
            margin-bottom: 20px;
        }

        .tab-button {
            background: none;
            border: none;
            color: #fff;
            padding: 10px 20px;
            cursor: pointer;
            border-bottom: 2px solid transparent;
        }

        .tab-button.active {
            color: #ff8c00;
            border-bottom-color: #ff8c00;
        }
    </style>
</head>
<body>
    <div class="container">
        <a class="back-link" href="superadmin_dashboard.php">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        <h1>User Management</h1>

        <div class="tab-container">
            <button class="tab-button active" onclick="switchView('list')">User List</button>
            <button class="tab-button" onclick="switchView('logs')">Activity Logs</button>
        </div>

        <!-- User List View -->
        <div id="listView">
            <div class="search-container">
                <input type="text" 
                       id="searchInput" 
                       placeholder="Search by name, username or license number..."
                       value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                <button onclick="searchDrivers()">
                    <i class="fas fa-search"></i> Search
                </button>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Phone</th>
                        <th>License/ID</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = $users->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($user['name'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($user['username']) ?></td>
                            <td>
                                <span class="user-type type-<?= strtolower($user['role']) ?>">
                                    <?= htmlspecialchars($user['role']) ?>
                            </span>
                            </td>
                            <td><?= htmlspecialchars($user['phone'] ?? 'N/A') ?></td>
                            <td>
                                <?= $user['role'] === 'driver' ? 
                                    htmlspecialchars($user['license_number'] ?? 'N/A') : 
                                    'N/A' ?>
                            </td>
                            <td class="actions">
                                <?php if ($user['role'] === 'driver'): ?>
                                    <a href="view_driver.php?id=<?= $user['driver_id'] ?>" class="view-btn">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                <?php else: ?>
                                    <a href="view_customer.php?id=<?= $user['id'] ?>" class="view-btn">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                <?php endif; ?>
                                
                                <a href="#" onclick="openEditModal(<?= htmlspecialchars(json_encode($user)) ?>)" class="edit-btn">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                
                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                    <a href="manage_users.php?delete=<?= $user['id'] ?>" 
                                       onclick="return confirm('Are you sure you want to delete this user?')"
                                       class="delete-btn">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Logs View -->
        <div id="logsView" style="display: none;">
            <?php
            $logs_query = "
                SELECT 
                    ul.*,
                    u.username,
                    u.name
                FROM user_logs ul
                JOIN users u ON ul.user_id = u.id
                ORDER BY ul.created_at DESC
                LIMIT 100
            ";
            $logs = $conn->query($logs_query);
            ?>
            
            <div class="activity-log">
                <?php while ($log = $logs->fetch_assoc()): ?>
                    <div class="log-entry">
                        <span class="timestamp">
                            <?= date('M d, Y H:i', strtotime($log['created_at'])) ?>
                        </span>
                        <strong><?= htmlspecialchars($log['name']) ?></strong>
                        <?= htmlspecialchars($log['action']) ?>
                        <?php if ($log['details']): ?>
                            <div class="details"><?= htmlspecialchars($log['details']) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div class="modal" id="editModal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeEditModal()">&times;</span>
            <h2>Edit User</h2>
            <form id="editForm" method="POST" action="update_user.php">
                <input type="hidden" name="user_id" id="editUserId">
                <input type="hidden" name="role" id="editRole">
                <div class="form-group">
                    <label for="editName">Name</label>
                    <input type="text" id="editName" name="name" required>
                </div>
                <div class="form-group">
                    <label for="editUsername">Username</label>
                    <input type="text" id="editUsername" name="username" required>
                </div>
                <div class="form-group">
                    <label for="editPhone">Phone</label>
                    <input type="text" id="editPhone" name="phone" required>
                </div>
                <div class="form-group" id="licenseGroup" style="display: none;">
                    <label for="editLicense">License Number</label>
                    <input type="text" id="editLicense" name="license_number">
                </div>
                <button type="submit" class="submit-btn">Save Changes</button>
            </form>
        </div>
    </div>

    <!-- Add this JavaScript -->
    <script>
        function searchDrivers() {
            const search = document.getElementById('searchInput').value;
            window.location.href = `manage_users.php?search=${encodeURIComponent(search)}`;
        }

        // Add enter key support for search
        document.getElementById('searchInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                searchDrivers();
            }
        });

        const modal = document.getElementById('editModal');
        const closeBtn = document.querySelector('.modal-close');
        const licenseGroup = document.getElementById('licenseGroup');

        function openEditModal(user) {
            document.getElementById('editUserId').value = user.id;
            document.getElementById('editName').value = user.name;
            document.getElementById('editUsername').value = user.username;
            document.getElementById('editPhone').value = user.phone;
            document.getElementById('editRole').value = user.role;
            
            // Show/hide license field based on role
            if (user.role === 'driver') {
                licenseGroup.style.display = 'block';
                document.getElementById('editLicense').value = user.license_number || '';
            } else {
                licenseGroup.style.display = 'none';
            }
            
            modal.style.display = 'block';
        }

        closeBtn.onclick = function() {
            modal.style.display = 'none';
        }

        window.onclick = function(event) {
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }

        function switchView(view) {
            const listView = document.getElementById('listView');
            const logsView = document.getElementById('logsView');
            const buttons = document.querySelectorAll('.tab-button');
            
            buttons.forEach(btn => btn.classList.remove('active'));
            
            if (view === 'logs') {
                listView.style.display = 'none';
                logsView.style.display = 'block';
                buttons[1].classList.add('active');
            } else {
                listView.style.display = 'block';
                logsView.style.display = 'none';
                buttons[0].classList.add('active');
            }
        }
    </script>
</body>
</html>