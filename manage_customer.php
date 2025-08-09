<?php
session_start();
require_once 'config.php';

// Check if user is logged in and is super_admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: login.php");
    exit;
}

// Fetch customers with their booking stats
$query = "
    SELECT 
        u.*,
        COUNT(r.id) as total_bookings,
        SUM(CASE WHEN r.status = 'completed' THEN 1 ELSE 0 END) as completed_trips
    FROM users u
    LEFT JOIN reservations r ON u.id = r.customer_id
    WHERE u.role = 'customer' 
    AND u.status = 'active'  /* Only show active customers */
    GROUP BY u.id
    ORDER BY u.created_at DESC";  // Order by creation date descending

$customers = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Manage Customers | Fleet Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: #121212;
            color: #ffffff;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: #1e1e1e;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 20px rgba(0,0,0,0.3);
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .back-link {
            color: #ff8c00;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .back-link:hover {
            color: #ffa500;
        }

        h1 {
            color: #ff8c00;
            margin: 0;
        }

        .search-bar {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
        }

        .search-bar input {
            flex: 1;
            padding: 10px;
            border: 1px solid #333;
            border-radius: 4px;
            background: #2a2a2a;
            color: #fff;
        }

        .search-bar button {
            padding: 10px 20px;
            background: #ff8c00;
            border: none;
            border-radius: 4px;
            color: white;
            cursor: pointer;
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
            background: #2a2a2a;
            color: #ff8c00;
        }

        tr:hover {
            background: #2a2a2a;
        }

        .actions {
            display: flex;
            gap: 8px;
        }

        .actions a {
            padding: 6px 12px;
            border-radius: 4px;
            color: white;
            text-decoration: none;
            font-size: 0.9em;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .view-btn { background: #2196F3; }
        .edit-btn { background: #ff8c00; }
        .delete-btn { background: #dc3545; }
        .archive-btn { 
            background: #6c757d; 
            transition: all 0.3s ease;
        }

        .view-btn:hover { background: #1976D2; }
        .edit-btn:hover { background: #ffa500; }
        .delete-btn:hover { background: #c82333; }
        .archive-btn:hover { background: #5a6268; }

        .stats {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.9em;
            background: #2a2a2a;
            color: #ff8c00;
        }

        th:first-child,
        td:first-child {
            width: 50px;
            text-align: center;
            color: #ff8c00;
            font-weight: bold;
        }

        .phone-number {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 4px 12px;
            background: rgba(255, 140, 0, 0.1);
            border-radius: 4px;
            color: #ff8c00;
            font-family: 'Consolas', monospace;
            font-size: 0.95em;
            letter-spacing: 0.5px;
        }

        .phone-number i {
            font-size: 0.9em;
            width: 16px;
            text-align: center;
        }

        .phone-number.no-phone {
            color: #666;
            background: rgba(102, 102, 102, 0.1);
        }

        td .phone-number {
            padding: 4px 8px;
            background: rgba(255, 140, 0, 0.1);
            border-radius: 4px;
            display: inline-flex;
        }

        .no-phone {
            color: #dc3545;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <a href="superadmin_dashboard.php" class="back-link">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
            <h1>Manage Customers</h1>
        </div>

        <div class="search-bar">
            <input type="text" id="searchInput" placeholder="Search by name, email, or phone...">
            <button onclick="searchCustomers()">
                <i class="fas fa-search"></i> Search
            </button>
        </div>

        <!-- Modify the table header -->
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Joined</th>
                    <th>Total Bookings</th>
                    <th>Completed Trips</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $rowNumber = 1;
                while ($customer = $customers->fetch_assoc()): 
                ?>
                    <tr data-id="<?= $customer['id'] ?>">
                        <td><?= $rowNumber++ ?></td>
                        <td><?= htmlspecialchars($customer['name'] . ' ' . $customer['surname']) ?></td>
                        <td><?= htmlspecialchars($customer['email']) ?></td>
                        <td>
                            <span class="phone-number">
                                <i class="fas fa-phone"></i>
                                <?= htmlspecialchars($customer['phone'] ?? '---') ?>
                            </span>
                        </td>
                        <td><?= date('M d, Y', strtotime($customer['created_at'])) ?></td>
                        <td><span class="stats"><?= $customer['total_bookings'] ?></span></td>
                        <td><span class="stats"><?= $customer['completed_trips'] ?></span></td>
                        <td class="actions">
                            <a href="view_customer.php?id=<?= $customer['id'] ?>" class="view-btn">
                                <i class="fas fa-eye"></i> View
                            </a>
                            <a href="edit_customer.php?id=<?= $customer['id'] ?>" class="edit-btn">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <a href="#" onclick="archiveCustomer(<?= $customer['id'] ?>)" class="archive-btn">
                                <i class="fas fa-archive"></i> Archive
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <script>
        function searchCustomers() {
            const searchText = document.getElementById('searchInput').value.toLowerCase();
            const rows = document.querySelectorAll('tbody tr');

            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchText) ? '' : 'none';
            });
        }

        function deleteCustomer(id) {
            if (confirm('Are you sure you want to delete this customer? This action cannot be undone.')) {
                window.location.href = `delete_customer.php?id=${id}`;
            }
        }

        function archiveCustomer(id) {
            if (confirm('Are you sure you want to archive this customer? They will be removed from this list.')) {
                fetch(`archive_customer.php?id=${id}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Remove the row from the table
                            document.querySelector(`tr[data-id="${id}"]`).remove();
                        } else {
                            alert('Failed to archive customer');
                        }
                    });
            }
        }

        // Search on enter key
        document.getElementById('searchInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                searchCustomers();
            }
        });
    </script>
</body>
</html>