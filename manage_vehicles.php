<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'super_admin'])) {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "logistic_db");

// Auto-update vehicle status based on assignments and maintenance logs
$conn->query("
    UPDATE vehicles v
    LEFT JOIN (
        SELECT vehicle_id, status FROM assignments WHERE status IN ('ongoing','active')
    ) a ON v.id = a.vehicle_id
    LEFT JOIN (
        SELECT vehicle_id, MAX(maintenance_date) AS last_maintenance FROM maintenance_logs GROUP BY vehicle_id
    ) m ON v.id = m.vehicle_id
    SET v.status = 
        CASE
            WHEN a.status IS NOT NULL THEN 'In Use'
            WHEN m.last_maintenance IS NOT NULL AND m.last_maintenance >= CURDATE() THEN 'Maintenance'
            ELSE 'Available'
        END
");

// Handle add vehicle
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_vehicle'])) {
    $plate = trim($_POST['plate_number']);
    $model = trim($_POST['model']);
    $status = trim($_POST['status']);
    if ($plate && $model && $status) {
        $check = $conn->prepare("SELECT id FROM vehicles WHERE plate_number=?");
        $check->bind_param("s", $plate);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            $message = "Vehicle with this plate number already exists.";
        } else {
            $stmt = $conn->prepare("INSERT INTO vehicles (plate_number, model, status) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $plate, $model, $status);
            $stmt->execute();
            $stmt->close();
            $message = "Vehicle added successfully!";
            header("Location: manage_vehicles.php?msg=added");
            exit;
        }
        $check->close();
    } else {
        $message = "All fields are required.";
    }
}

// Handle delete vehicle
if (isset($_GET['delete']) && $_SESSION['role'] === 'super_admin') {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM vehicles WHERE id=$id");
    header("Location: manage_vehicles.php?msg=deleted");
    exit;
}

// Handle edit vehicle
$edit_vehicle = null;
if (isset($_GET['edit']) && $_SESSION['role'] === 'super_admin') {
    $eid = intval($_GET['edit']);
    $result = $conn->query("SELECT * FROM vehicles WHERE id = $eid");
    if ($result && $result->num_rows > 0) {
        $edit_vehicle = $result->fetch_assoc();
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_vehicle']) && $_SESSION['role'] === 'super_admin') {
    $eid = intval($_POST['vehicle_id']);
    $plate = trim($_POST['plate_number']);
    $model = trim($_POST['model']);
    $status = trim($_POST['status']);
    $stmt = $conn->prepare("UPDATE vehicles SET plate_number=?, model=?, status=? WHERE id=?");
    $stmt->bind_param("sssi", $plate, $model, $status, $eid);
    $stmt->execute();
    $stmt->close();
    header("Location: manage_vehicles.php?msg=edited");
    exit;
}

// Handle search/filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_status = isset($_GET['filter_status']) ? trim($_GET['filter_status']) : '';
$where = [];
if ($search) $where[] = "(v.plate_number LIKE '%$search%' OR v.model LIKE '%$search%')";
if ($filter_status) $where[] = "v.status = '$filter_status'";
$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$vehicles = $conn->query("
    SELECT 
        v.id,
        v.plate_number,
        v.model,
        v.status,
        v.last_maintenance,
        (SELECT COUNT(*) FROM assignments WHERE vehicle_id = v.id AND status IN ('ongoing','active')) AS current_assignments,
        (SELECT MAX(maintenance_date) FROM maintenance_logs WHERE vehicle_id = v.id) AS last_maintenance_date
    FROM vehicles v
    $where_sql
    ORDER BY v.id DESC
");

// Handle view vehicle (details popup)
$view_vehicle = null;
if (isset($_GET['view'])) {
    $vid = intval($_GET['view']);
    $result = $conn->query("SELECT * FROM vehicles WHERE id = $vid");
    if ($result && $result->num_rows > 0) {
        $view_vehicle = $result->fetch_assoc();
    }
}

// Handle messages
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'added') $message = "Vehicle added successfully!";
    if ($_GET['msg'] === 'deleted') $message = "Vehicle deleted successfully!";
    if ($_GET['msg'] === 'edited') $message = "Vehicle updated successfully!";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Fleet & Vehicle Management | FVM</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: #181818;
            color: #fff;
            font-family: 'Segoe UI', Arial, sans-serif;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 900px;
            margin: 60px auto;
            background: #232323;
            border-radius: 12px;
            box-shadow: 0 2px 12px #000a;
            padding: 32px 28px;
            border-top: 6px solid #ff9000;
        }
        h2 {
            color: #ff9000;
            margin-bottom: 18px;
            letter-spacing: 1px;
        }
        .message {
            background: #2ecc40;
            color: #181818;
            padding: 10px 16px;
            border-radius: 6px;
            margin-bottom: 18px;
            font-weight: 600;
            text-align: center;
        }
        .error-message {
            background: #ff4d00;
            color: #fff;
            padding: 10px 16px;
            border-radius: 6px;
            margin-bottom: 18px;
            font-weight: 600;
            text-align: center;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: #232323;
            margin-bottom: 28px;
        }
        th, td {
            border: 1px solid #333;
            padding: 10px 12px;
            text-align: left;
        }
        th {
            background: #181818;
            color: #ff9000;
        }
        tr:nth-child(even) {
            background: #1a1a1a;
        }
        tr:hover {
            background: #292929;
        }
        .status-badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 0.95rem;
            font-weight: 600;
            display: inline-block;
        }
        .status-badge.Available { background: #2ecc71; color: #fff; }
        .status-badge.In\ Use { background: #ff9000; color: #232323; }
        .status-badge.Maintenance { background: #ff3b30; color: #fff; }
        .actions a {
            color: #ff4d00;
            text-decoration: none;
            font-weight: 600;
            margin-right: 10px;
        }
        .actions a:hover {
            text-decoration: underline;
        }
        form {
            margin-bottom: 30px;
            background: #181818;
            padding: 18px 20px;
            border-radius: 8px;
        }
        input, select {
            padding: 8px 10px;
            border-radius: 4px;
            border: 1px solid #444;
            background: #232323;
            color: #fff;
            margin-right: 10px;
            margin-bottom: 10px;
        }
        input:focus, select:focus {
            border-color: #ff9000;
            outline: none;
        }
        button {
            background: #ff9000;
            color: #181818;
            border: none;
            border-radius: 4px;
            padding: 8px 18px;
            font-weight: 700;
            font-size: 1em;
            cursor: pointer;
            transition: background 0.2s;
            letter-spacing: 1px;
        }
        button:hover {
            background: #ffb84d;
            color: #181818;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 18px;
            color: #ff9000;
            text-decoration: none;
            font-weight: 600;
        }
        .back-link:hover {
            text-decoration: underline;
        }
        /* Add modal styles for vehicle view */
        .modal-bg {
            position: fixed; top:0; left:0; width:100vw; height:100vh;
            background: rgba(0,0,0,0.7); display: flex; align-items: center; justify-content: center;
            z-index: 9999;
        }
        .modal-content {
            background: #232323; color: #fff; border-radius: 10px; padding: 32px 28px; min-width: 320px; max-width: 400px;
            box-shadow: 0 2px 16px #000a;
            position: relative;
        }
        .modal-content h3 { color: #ff9000; margin-bottom: 18px; }
        .modal-content .close-btn {
            position: absolute; top: 12px; right: 18px; background: none; border: none; color: #ff9000; font-size: 1.5em; cursor: pointer;
        }
        .modal-content table { width: 100%; border: none; }
        .modal-content td { padding: 8px 0; border: none; }
    </style>
</head>
<body>
    <div class="container">
        <a class="back-link" href="superadmin_dashboard.php">&larr; Back to Home</a>
        <h2><i class="fas fa-warehouse"></i> Fleet & Vehicle Management</h2>
        <?php if ($message): ?>
            <div class="<?= strpos($message, 'success') !== false ? 'message' : 'error-message' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- Search and Filter Form -->
        <form method="GET" style="margin-bottom:18px;display:flex;gap:10px;align-items:center;">
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search plate/model">
            <select name="filter_status">
                <option value="">All Status</option>
                <option value="Available" <?= $filter_status=='Available'?'selected':'' ?>>Available</option>
                <option value="In Use" <?= $filter_status=='In Use'?'selected':'' ?>>In Use</option>
                <option value="Maintenance" <?= $filter_status=='Maintenance'?'selected':'' ?>>Maintenance</option>
            </select>
            <button type="submit">Filter</button>
            <?php if ($search || $filter_status): ?>
                <a href="manage_vehicles.php" style="color:#ff9000;text-decoration:none;">Reset</a>
            <?php endif; ?>
        </form>

        <!-- Add/Edit Vehicle Form -->
        <?php if ($edit_vehicle): ?>
        <form method="POST" autocomplete="off" style="background:#292929;">
            <input type="hidden" name="vehicle_id" value="<?= $edit_vehicle['id'] ?>">
            <input type="text" name="plate_number" value="<?= htmlspecialchars($edit_vehicle['plate_number']) ?>" required>
            <input type="text" name="model" value="<?= htmlspecialchars($edit_vehicle['model']) ?>" required>
            <select name="status" required>
                <option value="Available" <?= $edit_vehicle['status']=='Available'?'selected':'' ?>>Available</option>
                <option value="In Use" <?= $edit_vehicle['status']=='In Use'?'selected':'' ?>>In Use</option>
                <option value="Maintenance" <?= $edit_vehicle['status']=='Maintenance'?'selected':'' ?>>Maintenance</option>
            </select>
            <button type="submit" name="edit_vehicle">Update Vehicle</button>
            <a href="manage_vehicles.php" style="color:#ff9000;text-decoration:none;margin-left:10px;">Cancel</a>
        </form>
        <?php else: ?>
        <form method="POST" autocomplete="off">
            <input type="text" name="plate_number" placeholder="Plate Number" required>
            <input type="text" name="model" placeholder="Model" required>
            <select name="status" required>
                <option value="Available">Available</option>
                <option value="In Use">In Use</option>
                <option value="Maintenance">Maintenance</option>
            </select>
            <button type="submit" name="add_vehicle">Add Vehicle</button>
        </form>
        <?php endif; ?>

        <table>
            <tr>
                <th>ID</th>
                <th>Plate Number</th>
                <th>Model</th>
                <th>Status</th>
                <th>Current Assignments</th>
                <th>Last Maintenance</th>
                <?php if ($_SESSION['role'] === 'super_admin'): ?>
                <th>Actions</th>
                <?php endif; ?>
            </tr>
            <?php while($v = $vehicles->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($v['id']) ?></td>
                <td><?= htmlspecialchars($v['plate_number']) ?></td>
                <td><?= htmlspecialchars($v['model']) ?></td>
                <td><span class="status-badge <?= str_replace(' ', '\\ ', $v['status']) ?>"><?= htmlspecialchars($v['status']) ?></span></td>
                <td><?= $v['current_assignments'] ?></td>
                <td><?= $v['last_maintenance_date'] ? htmlspecialchars($v['last_maintenance_date']) : 'N/A' ?></td>
                <?php if ($_SESSION['role'] === 'super_admin'): ?>
                <td class="actions">
                    <a href="manage_vehicles.php?view=<?= $v['id'] ?>">View</a>
                    <a href="manage_vehicles.php?edit=<?= $v['id'] ?>">Edit</a>
                    <a href="manage_vehicles.php?delete=<?= $v['id'] ?>" onclick="return confirm('Delete this vehicle?')">Delete</a>
                </td>
                <?php endif; ?>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <!-- Modal for vehicle view -->
    <?php if ($view_vehicle): ?>
    <div class="modal-bg" onclick="document.querySelector('.modal-bg').style.display='none'">
        <div class="modal-content" onclick="event.stopPropagation()">
            <button class="close-btn" onclick="document.querySelector('.modal-bg').style.display='none'">&times;</button>
            <h3>Vehicle Details</h3>
            <table>
                <tr><td><b>ID:</b></td><td><?= htmlspecialchars($view_vehicle['id']) ?></td></tr>
                <tr><td><b>Plate Number:</b></td><td><?= htmlspecialchars($view_vehicle['plate_number']) ?></td></tr>
                <tr><td><b>Model:</b></td><td><?= htmlspecialchars($view_vehicle['model']) ?></td></tr>
                <tr><td><b>Status:</b></td><td><?= htmlspecialchars($view_vehicle['status']) ?></td></tr>
                <tr><td><b>Last Maintenance:</b></td><td><?= htmlspecialchars($view_vehicle['last_maintenance']) ?></td></tr>
            </table>
        </div>
    </div>
    <script>
        // Optional: ESC key closes modal
        document.addEventListener('keydown', function(e) {
            if (e.key === "Escape") {
                var modal = document.querySelector('.modal-bg');
                if (modal) modal.style.display = 'none';
            }
        });
    </script>
    <?php endif; ?>
</body>
</html>
<?php $conn->close(); ?>