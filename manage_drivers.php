<?php
// filepath: c:\Users\oquia\OneDrive\Desktop\xampp\htdocs\logistic_2\manage_drivers.php

// filepath: c:\Users\oquia\OneDrive\Desktop\xampp\htdocs\LOGISTIC_2\manage_drivers.php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'super_admin'])) {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "logistic_db");

// Message function
function displayMessage($message, $type = 'message') {
    $class = htmlspecialchars($type === 'error' ? 'error-message' : 'message');
    return "<div class=\"$class\">" . htmlspecialchars($message) . "</div>";
}

// Replace the delete section with archive functionality
if (isset($_GET['archive']) && $_SESSION['role'] === 'super_admin') {
    $driver_id = intval($_GET['archive']);
    $stmt = $conn->prepare("UPDATE drivers SET status = 'archived' WHERE id = ?");
    $stmt->bind_param("i", $driver_id);
    if ($stmt->execute()) {
        header("Location: manage_drivers.php?msg=archived");
        exit;
    }
}

// Search functionality
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';

$query = "
    SELECT 
        d.id,
        d.license_number,
        d.last_login,
        u.name,
        u.phone,
        u.username
    FROM drivers d
    JOIN users u ON d.user_id = u.id
    WHERE d.status = 'active' " . 
    ($search ? "AND (u.name LIKE '%$search%' 
                OR d.license_number LIKE '%$search%' 
                OR u.phone LIKE '%$search%')" : "") . "
    ORDER BY u.name ASC";

$drivers = $conn->query($query);

if (!$drivers) {
    error_log("Drivers query failed: " . $conn->error);
    die("Error loading drivers data");
}

// Messages
$message = isset($_GET['msg']) ? [
    'archived' => 'Driver archived successfully!',
    'updated' => 'Requirement updated!',
    'requirement_deleted' => 'Requirement deleted!'
][$_GET['msg']] ?? null : null;

// Replace the existing driver query with this one
$query = "SELECT 
    d.id as driver_id,
    d.license_number,
    d.status as driver_status,
    u.id as user_id,
    u.name,
    u.surname,
    u.email,
    u.phone,
    COALESCE(d.rating, 0) as rating
FROM drivers d
JOIN users u ON d.user_id = u.id
WHERE u.role = 'driver'";

$result = $conn->query($query);

// Debug: Print driver data
if ($result) {
    error_log("Driver query successful. Number of rows: " . $result->num_rows);
    while ($row = $result->fetch_assoc()) {
        error_log("Driver data: " . print_r($row, true));
    }
    // Reset result pointer
    $result->data_seek(0);
} else {
    error_log("Driver query failed: " . $conn->error);
}

// Update driver
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['driver_id'])) {
    $driver_id = intval($_POST['driver_id']);
    $name = $conn->real_escape_string($_POST['name']);
    $license = $conn->real_escape_string($_POST['license_number']);
    $phone = $conn->real_escape_string($_POST['phone']);
    $username = $conn->real_escape_string($_POST['username']);
    $email = $conn->real_escape_string($_POST['email']);

    $update_query = "UPDATE drivers d
                    JOIN users u ON d.user_id = u.id
                    SET u.name = '$name',
                        d.license_number = '$license',
                        u.phone = '$phone',
                        u.username = '$username',
                        u.email = '$email'
                    WHERE d.id = $driver_id";

    if ($conn->query($update_query)) {
        header("Location: manage_drivers.php?msg=updated");
        exit;
    } else {
        $error = "Failed to update driver: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Drivers</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* General Styles */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #1a1a1a;
            color: #ffffff;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .container {
            width: 95%;
            max-width: 1200px;
            background-color: #2d2d2d;
            padding: 1.5rem;
            margin: 1.5rem auto;
            border-radius: 0.5rem;
            box-shadow: 0 0.25rem 0.5rem rgba(0, 0, 0, 0.3);
        }

        h2 {
            color: #ff8c00;
            text-align: center;
            margin-bottom: 1rem;
        }

        a {
            color: #ffffff;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        a:hover {
            color: #ffa500;
        }

        /* Table Styles */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 0.75rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.2);
        }

        th,
        td {
            padding: 0.8rem;
            text-align: left;
            border-bottom: 1px solid #ff8c00;
        }

        th {
            background-color: #ff8c00;
            color: #ffffff;
            font-weight: 600;
        }

        tbody tr:hover {
            background-color: #3d3d3d;
        }

        /* Actions Styles */
        .actions a,
        .actions button {
            padding: 0.4rem 0.8rem;
            border-radius: 0.2rem;
            color: white;
            transition: background-color 0.3s ease;
            border: none;
            cursor: pointer;
            text-decoration: none;
            font-size: 0.85rem;
        }

        .actions .edit {
            background-color: #ff8c00;
            margin-right: 0.5rem;
        }

        .actions .delete {
            background-color: #dc3545;
        }

        .actions .view {
            background-color: #2196F3;
            margin-right: 0.5rem;
            display: inline-block;
        }

        .actions .view:hover {
            background-color: #1976D2;
        }

        .actions .edit:hover {
            background-color: #ffa500;
        }

        .actions .delete:hover {
            background-color: #ff4444;
        }

        /* New Archive Button Styles */
        .actions .archive {
            background-color: #6c757d;
            margin-right: 0.5rem;
        }

        .actions .archive:hover {
            background-color: #5a6268;
        }

        /* Form Styles */
        select {
            padding: 0.4rem;
            border-radius: 0.2rem;
            border: 1px solid #3d3d3d;
            background-color: #2d2d2d;
            color: #ffffff;
            width: 100%;
            max-width: 100px;
            cursor: pointer;
            font-size: 0.85rem;
        }

        select:focus {
            border-color: #ff8c00;
            outline: 0;
            box-shadow: 0 0 0 0.2rem rgba(255, 140, 0, 0.25);
        }

        /* Message Styles */
        .message {
            background-color: rgba(255, 140, 0, 0.2);
            color: #ff8c00;
            border: 1px solid #ff8c00;
            padding: 0.75rem;
            margin-bottom: 1rem;
            border-radius: 0.25rem;
            text-align: center;
        }

        .error-message {
            background-color: rgba(220, 53, 69, 0.2);
            color: #ff4444;
            border: 1px solid #dc3545;
        }

        /* Back Link Styles - Updated */
        .back-link {
            display: inline-flex;
            align-items: center;
            margin-bottom: 0.75rem;
            font-size: 0.9rem;
            color: #ff8c00;
            gap: 0.5rem;
        }

        .back-link i {
            font-size: 0.8rem;
            transition: transform 0.3s ease;
        }

        .back-link:hover i {
            transform: translateX(-5px);
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            z-index: 1000;
        }

        .modal-content {
            background-color: #2d2d2d;
            margin: 15% auto;
            padding: 20px;
            border: 1px solid #3d3d3d;
            width: 80%;
            max-width: 500px;
            border-radius: 0.5rem;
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
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #ff8c00;
        }

        .form-group input {
            width: 100%;
            padding: 0.5rem;
            border-radius: 0.25rem;
            border: 1px solid #3d3d3d;
            background-color: #1a1a1a;
            color: #ffffff;
        }

        .form-group input:focus {
            border-color: #ff8c00;
            outline: none;
        }

        /* Search Bar Styles */
        .search-container {
            margin: 20px 0;
            display: flex;
            gap: 10px;
            width: 100%; /* Changed from max-width */
            margin-left: 0; /* Remove auto margins */
            margin-right: 0;
        }

        #searchInput {
            flex: 1;
            padding: 12px 16px;
            border: 2px solid #333;
            border-radius: 6px;
            background: #1a1a1a;
            color: #fff;
            font-size: 1.1em;
            transition: all 0.3s ease;
            width: calc(100% - 150px); /* Account for button width + gap */
        }

        #searchInput:focus {
            outline: none;
            border-color: #ff8c00;
            box-shadow: 0 0 0 2px rgba(255, 140, 0, 0.2);
        }

        /* Button Styles */
        button {
            padding: 0.5rem 1rem;
            border-radius: 0.25rem;
            border: none;
            cursor: pointer;
            font-size: 0.85rem;
            transition: background-color 0.3s ease;
        }

        button:hover {
            background-color: #ffa500;
        }

        .search-container button {
            width: 140px; /* Fixed width for button */
            padding: 12px 24px;
            background: #ff8c00;
            border: none;
            border-radius: 6px;
            color: white;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 1.1em;
            transition: all 0.3s ease;
            flex-shrink: 0; /* Prevent button from shrinking */
        }

        .search-container button:hover {
            background: #ffa500;
            transform: translateY(-1px);
        }

        .search-container button:active {
            transform: translateY(1px);
        }

        /* Add placeholder styling */
        .search-container input::placeholder {
            color: #666;
            opacity: 1;
        }

        /* Add focus styling for the whole container */
        .search-container:focus-within {
            transform: scale(1.01);
        }
    </style>
</head>

<body>
    <div class="container">
        <a href="superadmin_dashboard.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        <h2>Driver Management</h2>

        <!-- Add search bar -->
        <div class="search-container">
            <input type="text" id="searchInput" placeholder="Search by name, license number, or phone...">
            <button onclick="searchDrivers()">
                <i class="fas fa-search"></i> Search
            </button>
        </div>

        <?php if ($message): ?>
            <?= displayMessage($message) ?>
        <?php endif; ?>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>License</th>
                    <th>Phone</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Last Login</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <!-- Replace the existing table body section -->
            <tbody>
                <?php while ($d = $drivers->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($d['id'] ?? '') ?></td>
                        <td><?= htmlspecialchars($d['name'] ?? '') ?></td>
                        <td><?= htmlspecialchars($d['license_number'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($d['phone'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($d['username'] ?? '') ?></td>
                        <td><?= htmlspecialchars($d['email'] ?? '') ?></td>
                        <td><?= htmlspecialchars($d['last_login'] ?? 'Never') ?></td>
                        <td class="actions">
                            <a class="view" href="view_driver.php?id=<?= $d['id'] ?>">
                                <i class="fas fa-eye"></i> View
                            </a>
                            <?php if ($_SESSION['role'] === 'super_admin'): ?>
                                <a class="edit" href="#" onclick="openEditModal(<?= htmlspecialchars(json_encode($d)) ?>)">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <a class="archive" href="manage_drivers.php?archive=<?= $d['id'] ?>" 
                                   onclick="return confirm('Are you sure you want to archive this driver?')">
                                    <i class="fas fa-archive"></i> Archive
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <!-- Modal HTML -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="modal-close">&times;</span>
            <h3 style="color: #ff8c00; margin-bottom: 1rem;">Edit Driver</h3>
            <form id="editForm" method="POST">
                <input type="hidden" name="driver_id" id="editDriverId">
                <div class="form-group">
                    <label for="editName">Name</label>
                    <input type="text" id="editName" name="name" required>
                </div>
                <div class="form-group">
                    <label for="editLicense">License Number</label>
                    <input type="text" id="editLicense" name="license_number" required>
                </div>
                <div class="form-group">
                    <label for="editPhone">Phone</label>
                    <input type="text" id="editPhone" name="phone" required>
                </div>
                <div class="form-group">
                    <label for="editUsername">Username</label>
                    <input type="text" id="editUsername" name="username" required>
                </div>
                <div class="form-group">
                    <label for="editEmail">Email</label>
                    <input type="text" id="editEmail" name="email" required>
                </div>
                <button type="submit" class="actions edit" style="width: 100%;">
                    Save Changes
                </button>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById('editModal');
        const closeBtn = document.getElementsByClassName('modal-close')[0];

        function openEditModal(driver) {
            modal.style.display = 'block';
            document.getElementById('editDriverId').value = driver.id;
            document.getElementById('editName').value = driver.name || '';
            document.getElementById('editLicense').value = driver.license_number || '';
            document.getElementById('editPhone').value = driver.phone || '';
            document.getElementById('editUsername').value = driver.username || '';
            document.getElementById('editEmail').value = driver.email || '';
        }

        closeBtn.onclick = function() {
            modal.style.display = 'none';
        }

        window.onclick = function(event) {
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }

        // Search function
        function searchDrivers() {
            const searchText = document.getElementById('searchInput').value.toLowerCase();
            const tableRows = document.querySelectorAll('tbody tr');

            tableRows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchText) ? '' : 'none';
            });
        }

        // Add event listener for enter key
        document.getElementById('searchInput').addEventListener('keyup', function(event) {
            if (event.key === 'Enter') {
                searchDrivers();
            }
        });
    </script>
</body>

</html>
<?php $conn->close(); ?>