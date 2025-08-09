<?php

session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "logistic_db");

// Handle adding new maintenance log
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_maintenance'])) {
    $vehicle_id = intval($_POST['vehicle_id']);
    $maintenance_date = $_POST['maintenance_date'];
    $description = $_POST['description'];
    $cost = floatval($_POST['cost']);
    $next_maintenance = $_POST['next_maintenance'];
    $created_by = $_SESSION['user_id'];

    $stmt = $conn->prepare("INSERT INTO maintenance_logs (vehicle_id, maintenance_date, description, cost, next_maintenance, created_by) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issdsi", $vehicle_id, $maintenance_date, $description, $cost, $next_maintenance, $created_by);
    
    if ($stmt->execute()) {
        // Update vehicle's last_maintenance date
        $update_vehicle = $conn->prepare("UPDATE vehicles SET last_maintenance = ? WHERE id = ?");
        $update_vehicle->bind_param("si", $maintenance_date, $vehicle_id);
        $update_vehicle->execute();
        $message = "Maintenance log added successfully!";
    } else {
        $message = "Error adding maintenance log.";
    }
}

// Fetch maintenance logs with vehicle information
$logs = $conn->query("
    SELECT 
        m.*,
        v.plate_number,
        v.model,
        CONCAT(u.name, ' ', u.surname) as recorded_by
    FROM maintenance_logs m
    LEFT JOIN vehicles v ON m.vehicle_id = v.id
    LEFT JOIN users u ON m.created_by = u.id
    ORDER BY m.maintenance_date DESC
");

// Fetch available vehicles for the form
$vehicles = $conn->query("SELECT id, plate_number, model FROM vehicles ORDER BY plate_number");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Maintenance Logs | Fleet Management</title>
    <style>
        body {
            background: #181818;
            color: #fff;
            font-family: 'Segoe UI', Arial, sans-serif;
            margin: 0;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .back-link {
            color: #ff9000;
            text-decoration: none;
            display: inline-block;
            margin-bottom: 20px;
        }
        
        h2 {
            color: #ff9000;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        
        .add-maintenance-form {
            background: #232323;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            color: #999;
        }
        
        input[type="text"],
        input[type="date"],
        input[type="number"],
        select,
        textarea {
            width: 100%;
            padding: 8px;
            border-radius: 4px;
            background: #181818;
            border: 1px solid #333;
            color: #fff;
        }
        
        .maintenance-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .maintenance-card {
            background: #232323;
            border-radius: 8px;
            padding: 20px;
            border: 1px solid #333;
        }
        
        .vehicle-info {
            border-bottom: 1px solid #333;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }
        
        .cost {
            color: #ff9000;
            font-size: 1.2em;
            font-weight: bold;
        }
        
        .dates {
            color: #999;
            font-size: 0.9em;
            margin-top: 10px;
        }
        
        .btn {
            background: #ff9000;
            color: #181818;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
        }
        
        .btn:hover {
            background: #ffaa33;
        }
        
        .message {
            background: rgba(255, 144, 0, 0.1);
            border: 1px solid #ff9000;
            color: #ff9000;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="superadmin_dashboard.php" class="back-link">← Back to Dashboard</a>
        <h2>Maintenance Logs</h2>

        <?php if ($message): ?>
            <div class="message"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <div class="add-maintenance-form">
            <h3>Add New Maintenance Record</h3>
            <form method="POST">
                <div class="form-group">
                    <label>Vehicle</label>
                    <select name="vehicle_id" required>
                        <option value="">Select Vehicle</option>
                        <?php while ($vehicle = $vehicles->fetch_assoc()): ?>
                            <option value="<?= $vehicle['id'] ?>">
                                <?= htmlspecialchars($vehicle['plate_number'] . ' - ' . $vehicle['model']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Maintenance Date</label>
                    <input type="date" name="maintenance_date" required>
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="3" required></textarea>
                </div>
                
                <div class="form-group">
                    <label>Cost (PHP)</label>
                    <input type="number" name="cost" step="0.01" required>
                </div>
                
                <div class="form-group">
                    <label>Next Maintenance Date</label>
                    <input type="date" name="next_maintenance" required>
                </div>
                
                <button type="submit" name="add_maintenance" class="btn">Add Maintenance Record</button>
            </form>
        </div>

        <div class="maintenance-grid">
            <?php while ($log = $logs->fetch_assoc()): ?>
                <div class="maintenance-card">
                    <div class="vehicle-info">
                        <h3><?= htmlspecialchars($log['plate_number'] . ' - ' . $log['model']) ?></h3>
                    </div>
                    <p><?= htmlspecialchars($log['description']) ?></p>
                    <div class="cost">
                        PHP <?= number_format($log['cost'], 2) ?>
                    </div>
                    <div class="dates">
                        <div>Maintenance Date: <?= htmlspecialchars($log['maintenance_date']) ?></div>
                        <div>Next Maintenance: <?= htmlspecialchars($log['next_maintenance']) ?></div>
                        <div>Recorded by: <?= htmlspecialchars($log['recorded_by']) ?></div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>