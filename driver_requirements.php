<?php

session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'driver') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "logistic_db");
$user_id = $_SESSION['user_id'];
$message = '';

// Fetch current info if exists
$user = $conn->query("SELECT * FROM users WHERE id=$user_id")->fetch_assoc();
$driver = $conn->query("SELECT * FROM drivers WHERE user_id=$user_id")->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $license_number = trim($_POST['license_number'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if ($license_number && $phone) {
        // Update users table
        $stmt = $conn->prepare("UPDATE users SET number=?, needs_requirements=0 WHERE id=?");
        $stmt->bind_param("si", $phone, $user_id);
        $stmt->execute();
        $stmt->close();

        // Update drivers table
        if ($driver) {
            $stmt2 = $conn->prepare("UPDATE drivers SET license_number=?, phone=? WHERE user_id=?");
            $stmt2->bind_param("ssi", $license_number, $phone, $user_id);
            $stmt2->execute();
            $stmt2->close();
        } else {
            // If not yet in drivers table, insert
            $stmt2 = $conn->prepare("INSERT INTO drivers (name, user_id, license_number, phone) VALUES (?, ?, ?, ?)");
            $stmt2->bind_param("siss", $user['username'], $user_id, $license_number, $phone);
            $stmt2->execute();
            $stmt2->close();
        }

        $message = "Requirements submitted successfully!";
        header("Location: home.php");
        exit;
    } else {
        $message = "Please fill in all required fields.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Requirements | Fleet Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #181818 60%, #232323 100%); color: #fff; font-family: 'Inter', 'Segoe UI', Arial, sans-serif; margin: 0; padding: 0; }
        .requirements-container { max-width: 480px; margin: 40px auto; background: #232323; border-radius: 14px; box-shadow: 0 2px 16px #000a; padding: 32px 18px 24px 18px; }
        h1 { color: #ff9000; text-align: center; margin-bottom: 24px; font-size: 1.6em; letter-spacing: 1px; }
        ul { list-style: none; padding: 0; }
        li { background: #181818; border-radius: 8px; margin-bottom: 12px; padding: 12px 14px; color: #fff; font-size: 1.05em; box-shadow: 0 1px 8px #0003; }
        li.complete { border-left: 5px solid #2ecc71; }
        li.incomplete { border-left: 5px solid #ff3b30; }
        .button-link { background: #ff9000; color: #181818; border: none; border-radius: 6px; padding: 8px 18px; font-weight: 700; font-size: 1em; cursor: pointer; transition: background 0.2s; letter-spacing: 1px; margin-bottom: 18px; text-decoration: none; display: inline-block; }
        .button-link:hover { background: #ffb84d; color: #181818; }
    </style>
</head>
<body>
    <div class="requirements-container">
        <a href="driver_dashboard.php" class="button-link" style="margin-bottom:18px;display:inline-block;"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        <h1><i class="fas fa-clipboard-check"></i> My Requirements</h1>
        <ul>
            <li class="complete"><i class="fas fa-check-circle"></i> Valid Driver's License</li>
            <li class="complete"><i class="fas fa-check-circle"></i> Vehicle Registration</li>
            <li class="incomplete"><i class="fas fa-times-circle"></i> Proof of Insurance</li>
            <li class="complete"><i class="fas fa-check-circle"></i> Background Check</li>
            <!-- Dynamically mark as complete/incomplete based on your data -->
        </ul>
    </div>
</body>
</html>