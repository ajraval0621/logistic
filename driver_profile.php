<?php
// filepath: c:\Users\oquia\OneDrive\Desktop\xampp\htdocs\logistic_2\driver_profile.php

session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'driver') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch driver profile data
$stmt = $conn->prepare("SELECT u.profile_picture, u.name, u.surname, u.email, u.phone, u.address, d.license_number, v.plate_number, v.model 
    FROM users u 
    JOIN drivers d ON u.id = d.user_id 
    LEFT JOIN vehicles v ON d.vehicle_id = v.id 
    WHERE u.id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$driver = $result->fetch_assoc();
$stmt->close();

$upload_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
    $ext = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
    if (in_array($ext, $allowed)) {
        $filename = 'profile_' . $_SESSION['user_id'] . '_' . time() . '.' . $ext;
        $target = 'uploads/profile_pictures/' . $filename;
        if (!is_dir('uploads/profile_pictures')) {
            mkdir('uploads/profile_pictures', 0755, true);
        }
        if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $target)) {
            $stmt = $conn->prepare("UPDATE users SET profile_picture = ? WHERE id = ?");
            $stmt->bind_param("si", $filename, $_SESSION['user_id']);
            $stmt->execute();
            $stmt->close();
            // Redirect to dashboard to see the updated picture
            header("Location: driver_dashboard.php?pic_updated=1");
            exit;
        } else {
            $upload_message = "Failed to upload file.";
        }
    } else {
        $upload_message = "Invalid file type. Only JPG, PNG, GIF allowed.";
    }
}

// Fetch delivery history (completed deliveries)
$delivery_history = [];
$stmt = $conn->prepare("SELECT id, start_location, end_location, delivery_type, status, completed_at 
    FROM reservations 
    WHERE driver_id = ? AND status = 'completed' 
    ORDER BY completed_at DESC LIMIT 5");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$delivery_history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch active deliveries (not completed/cancelled)
$active_deliveries = [];
$stmt = $conn->prepare("SELECT id, start_location, end_location, delivery_type, status 
    FROM reservations 
    WHERE driver_id = ? AND status IN ('pending','accepted','in_progress') 
    ORDER BY id DESC LIMIT 5");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$active_deliveries = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Profile | Fleet Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #181818 60%, #232323 100%); color: #fff; font-family: 'Inter', 'Segoe UI', Arial, sans-serif; margin: 0; padding: 0; }
        .container { max-width: 480px; margin: 40px auto; background: #181818; border-radius: 14px; box-shadow: 0 2px 16px #000a; padding: 32px 18px 24px 18px; }
        h2 { color: #ff9000; margin-bottom: 10px; }
        .button-link { background: #ff9000; color: #181818; border: none; border-radius: 6px; padding: 8px 18px; font-weight: 700; font-size: 1em; cursor: pointer; text-decoration: none; display: inline-block; margin-bottom: 18px; }
        .button-link:hover { background: #ffb84d; color: #181818; }
        .profile-pic-container { text-align:center; margin-bottom:1rem; }
        .profile-pic { width:90px; height:90px; border-radius:50%; object-fit:cover; border:2px solid #ff9000; }
        .profile-info label { color: #ff9000; font-weight: 600; display: block; margin-top: 12px; }
        .profile-info span { color: #fff; font-weight: 400; }
        form input[type="file"] { margin-bottom: 1rem; }
        .alert-success { background: #2ecc71; color: #fff; border-radius: 6px; padding: 10px 14px; margin-bottom: 18px; text-align: center; }
        .alert-error { background: #ff3b30; color: #fff; border-radius: 6px; padding: 10px 14px; margin-bottom: 18px; text-align: center; }
        .section-title { color: #ff9000; font-size: 1.1em; font-weight: 700; margin: 24px 0 10px 0; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        th, td { padding: 6px 4px; text-align: left; }
        th { color: #ff9000; font-weight: 600; border-bottom: 1px solid #444; }
        td { color: #fff; font-size: 0.98em; }
        .delivery-type-restaurant { color: #ff9000; }
        .delivery-type-hotel { color: #00bfff; }
        .delivery-type-logistics { color: #2ecc71; }
        .status-completed { color: #2ecc71; }
        .status-in_progress { color: #ff9000; }
        .status-pending { color: #f1c40f; }
        .status-accepted { color: #3498db; }
    </style>
</head>
<body>
<div class="container">
    <a href="driver_dashboard.php" class="button-link"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
    <h2><i class="fas fa-id-card"></i> My Profile</h2>
    <?php if ($upload_message): ?>
        <div class="<?= strpos($upload_message, 'updated') !== false ? 'alert-success' : 'alert-error' ?>">
            <?= htmlspecialchars($upload_message) ?>
        </div>
    <?php endif; ?>
    <div class="profile-pic-container">
        <img src="uploads/profile_pictures/<?= htmlspecialchars($driver['profile_picture'] ?? 'default.png') ?>" alt="Profile Picture" class="profile-pic">
        <form method="post" enctype="multipart/form-data">
            <input type="file" name="profile_picture" accept="image/*">
            <button type="submit"><i class="fas fa-upload"></i> Upload Picture</button>
        </form>
    </div>
    <div class="profile-info">
        <label>Name:</label>
        <span><?= htmlspecialchars($driver['name']) ?></span>
        <label>Email:</label>
        <span><?= htmlspecialchars($driver['email']) ?></span>
        <label>Phone:</label>
        <span><?= htmlspecialchars($driver['phone']) ?></span>
        <label>License Number:</label>
        <span><?= htmlspecialchars($driver['license_number']) ?></span>
        <label>Vehicle:</label>
        <span>
            <?= htmlspecialchars($driver['plate_number'] ?? 'N/A') ?> 
            <?= isset($driver['model']) ? '('.htmlspecialchars($driver['model']).')' : '' ?>
        </span>
    </div>

    <div class="section-title"><i class="fas fa-history"></i> Recent Delivery History</div>
    <?php if (empty($delivery_history)): ?>
        <div style="color:#aaa;">No completed deliveries found.</div>
    <?php else: ?>
        <table>
            <tr>
                <th>ID</th>
                <th>From</th>
                <th>To</th>
                <th>Type</th>
                <th>Status</th>
            </tr>
            <?php foreach ($delivery_history as $d): ?>
            <tr>
                <td><?= htmlspecialchars($d['id']) ?></td>
                <td><?= htmlspecialchars($d['start_location']) ?></td>
                <td><?= htmlspecialchars($d['end_location']) ?></td>
                <td class="delivery-type-<?= htmlspecialchars($d['delivery_type']) ?>">
                    <?php if ($d['delivery_type'] === 'restaurant'): ?>
                        <i class="fas fa-utensils"></i> Restaurant
                    <?php elseif ($d['delivery_type'] === 'hotel'): ?>
                        <i class="fas fa-hotel"></i> Hotel
                    <?php else: ?>
                        <i class="fas fa-truck"></i> Logistics
                    <?php endif; ?>
                </td>
                <td class="status-<?= htmlspecialchars($d['status']) ?>">
                    <?= ucfirst($d['status']) ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
        <a href="driver_delivery_history.php" class="button-link"><i class="fas fa-history"></i> View All Delivery History</a>
    <?php endif; ?>

    <div class="section-title"><i class="fas fa-truck"></i> Active Deliveries</div>
    <?php if (empty($active_deliveries)): ?>
        <div style="color:#aaa;">No active deliveries at the moment.</div>
    <?php else: ?>
        <table>
            <tr>
                <th>ID</th>
                <th>From</th>
                <th>To</th>
                <th>Type</th>
                <th>Status</th>
            </tr>
            <?php foreach ($active_deliveries as $a): ?>
            <tr>
                <td><?= htmlspecialchars($a['id']) ?></td>
                <td><?= htmlspecialchars($a['start_location']) ?></td>
                <td><?= htmlspecialchars($a['end_location']) ?></td>
                <td class="delivery-type-<?= htmlspecialchars($a['delivery_type']) ?>">
                    <?php if ($a['delivery_type'] === 'restaurant'): ?>
                        <i class="fas fa-utensils"></i> Restaurant
                    <?php elseif ($a['delivery_type'] === 'hotel'): ?>
                        <i class="fas fa-hotel"></i> Hotel
                    <?php else: ?>
                        <i class="fas fa-truck"></i> Logistics
                    <?php endif; ?>
                </td>
                <td class="status-<?= htmlspecialchars($a['status']) ?>">
                    <?= ucfirst(str_replace('_', ' ', $a['status'])) ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
        <a href="driver_active_deliveries.php" class="button-link"><i class="fas fa-truck"></i> View All Active Deliveries</a>
    <?php endif; ?>

    <a href="driver_settings.php" class="button-link"><i class="fas fa-cog"></i> Edit Profile</a>
</div>
</body>
</html>