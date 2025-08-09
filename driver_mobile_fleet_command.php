<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'driver') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "logistic_db");

// Fetch the driver's info
$driver_id = $_SESSION['user_id'];

// Get the driver's vehicle(s)
$vehicles = $conn->query("
    SELECT v.id, v.plate_number, v.model, v.status
    FROM vehicles v
    JOIN drivers d ON v.id = d.vehicle_id
    WHERE d.user_id = $driver_id
");

// Get active assignments for this driver
$active_assignments = $conn->query("
    SELECT 
        a.id,
        a.vehicle_id,
        a.status,
        a.departure_time,
        r.end_location,
        v.plate_number,
        v.model
    FROM assignments a
    JOIN vehicles v ON a.vehicle_id = v.id
    JOIN reservations r ON r.vehicle_id = a.vehicle_id AND r.driver_id = a.driver_id AND r.departure_time = a.departure_time
    WHERE a.driver_id = $driver_id AND a.status IN ('ongoing','active')
    ORDER BY a.departure_time DESC
");
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Mobile Fleet Command</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #181818 60%, #232323 100%);
            color: #fff;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 480px;
            margin: 0 auto;
            padding: 18px 8px;
        }
        h2 {
            color: #ff9000;
            margin-bottom: 18px;
            font-size: 1.5em;
            text-align: center;
            letter-spacing: 1px;
        }
        .fleet-list, .assignment-list {
            margin-bottom: 32px;
        }
        .fleet-item, .assignment-item {
            background: #232323;
            border-radius: 14px;
            margin-bottom: 14px;
            padding: 18px 18px 14px 18px;
            box-shadow: 0 2px 12px #0005;
            display: flex;
            flex-direction: column;
            gap: 7px;
            transition: box-shadow 0.2s;
        }
        .fleet-item:hover, .assignment-item:hover {
            box-shadow: 0 6px 24px #ff900055;
            transform: translateY(-2px) scale(1.02);
        }
        .fleet-item .plate, .assignment-item .plate {
            font-weight: 700;
            color: #ff9000;
            font-size: 1.1em;
        }
        .fleet-item .model, .assignment-item .model {
            font-size: 0.98em;
            color: #ccc;
        }
        .fleet-item .status-badge, .assignment-item .status-badge {
            padding: 4px 14px;
            border-radius: 12px;
            font-size: 0.98em;
            font-weight: 600;
            display: inline-block;
            margin-top: 2px;
            box-shadow: 0 1px 6px #0002;
        }
        .status-badge.Available { background: #2ecc71; color: #fff; }
        .status-badge.In\ Use { background: #ff9000; color: #232323; }
        .status-badge.Maintenance { background: #ff3b30; color: #fff; }
        .assignment-item .destination {
            color: #ff9000;
            font-size: 1.05em;
            font-weight: 500;
        }
        .assignment-item .departure {
            color: #ccc;
            font-size: 0.98em;
        }
        .section-title {
            color: #ff9000;
            font-size: 1.15em;
            margin-bottom: 10px;
            font-weight: 600;
            letter-spacing: 0.5px;
            border-bottom: 1px solid #333;
            padding-bottom: 4px;
            margin-bottom: 14px;
            font-size: 1.12em;
        }
        .empty-msg {
            color: #ff9000;
            text-align: center;
            padding: 16px 0;
            font-size: 1.05em;
            background: #232323;
            border-radius: 8px;
            font-weight: 600;
            margin: 10px 0;
        }
        a.button-link {
            background: #ff9000;
            color: #181818;
            border: none;
            border-radius: 6px;
            padding: 8px 18px;
            font-weight: 700;
            font-size: 1em;
            cursor: pointer;
            transition: background 0.2s;
            letter-spacing: 1px;
            margin-bottom: 18px;
            text-decoration: none;
            display: inline-block;
        }
        a.button-link:hover {
            background: #ffb84d;
            color: #181818;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="driver_dashboard.php" class="button-link"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        <h2><i class="fas fa-mobile-alt"></i> My Mobile Fleet Command</h2>
        <div class="fleet-list">
            <div class="section-title"><i class="fas fa-car"></i> My Vehicle(s)</div>
            <?php if ($vehicles->num_rows == 0): ?>
                <div class="empty-msg">No vehicle assigned.</div>
            <?php endif; ?>
            <?php while($v = $vehicles->fetch_assoc()): ?>
            <div class="fleet-item">
                <span class="plate"><?= htmlspecialchars($v['plate_number']) ?></span>
                <span class="model"><?= htmlspecialchars($v['model']) ?></span>
                <span class="status-badge <?= str_replace(' ', '\\ ', $v['status']) ?>"><?= htmlspecialchars($v['status']) ?></span>
            </div>
            <?php endwhile; ?>
        </div>
        <div class="assignment-list">
            <div class="section-title"><i class="fas fa-route"></i> My Active Dispatches</div>
            <?php if ($active_assignments->num_rows == 0): ?>
                <div class="empty-msg">No active dispatches.</div>
            <?php endif; ?>
            <?php while($a = $active_assignments->fetch_assoc()): ?>
            <div class="assignment-item">
                <span class="plate"><?= htmlspecialchars($a['plate_number']) ?> <span class="model">(<?= htmlspecialchars($a['model']) ?>)</span></span>
                <span class="destination"><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($a['end_location']) ?></span>
                <span class="departure"><i class="fas fa-clock"></i> <?= date('M d, H:i', strtotime($a['departure_time'])) ?></span>
                <span class="status-badge <?= str_replace(' ', '\\ ', $a['status']) ?>"><?= ucfirst($a['status']) ?></span>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</body>