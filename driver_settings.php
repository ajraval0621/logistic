<?php
// filepath: c:\Users\oquia\OneDrive\Desktop\xampp\htdocs\logistic_2\driver_settings.php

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

// Fetch driver details for pre-filling the form
$driver_id = $_SESSION['user_id'];
$sql = "SELECT u.email, u.phone, d.license_number
        FROM drivers d
        JOIN users u ON d.user_id = u.id
        WHERE d.user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $driver_id);
$stmt->execute();
$result = $stmt->get_result();
$driver = $result->fetch_assoc();
$stmt->close();

// Update driver details on form submission
$success_message = $error_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];

    // Update users table for email and phone
    $sql = "UPDATE users SET email = ?, phone = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssi", $email, $phone, $driver_id);
    $stmt->execute();
    $stmt->close();

    // Update password if provided
    if (!empty($password)) {
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);
        $sql = "UPDATE users SET password = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $passwordHash, $driver_id);
        $stmt->execute();
        $stmt->close();
    }

    $success_message = "Settings updated successfully.";
    // Optionally update session variables here
    $driver['email'] = $email;
    $driver['phone'] = $phone;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Settings | Fleet Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
    body {
        background: linear-gradient(135deg, #181818 60%, #232323 100%);
        color: #fff;
        font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
        margin: 0;
        padding: 0;
    }
    .settings-container {
        max-width: 480px;
        margin: 40px auto;
        background: #232323;
        border-radius: 14px;
        box-shadow: 0 2px 16px #000a;
        padding: 32px 18px 24px 18px;
        box-sizing: border-box;
        overflow: hidden;
    }
    h1 {
        color: #ff9000;
        text-align: center;
        margin-bottom: 24px;
        font-size: 1.6em;
        letter-spacing: 1px;
    }
    .alert-success {
        background: #2ecc71;
        color: #fff;
        border-radius: 6px;
        padding: 10px 14px;
        margin-bottom: 18px;
        text-align: center;
    }
    .alert-error {
        background: #ff3b30;
        color: #fff;
        border-radius: 6px;
        padding: 10px 14px;
        margin-bottom: 18px;
        text-align: center;
    }
    form {
        width: 100%;
        box-sizing: border-box;
    }
    form label {
        color: #ff9000;
        font-weight: 600;
        display: block;
        margin-top: 12px;
    }
    form input, form select {
        width: 100%;
        box-sizing: border-box;
        padding: 10px 12px;
        border-radius: 6px;
        border: 1px solid #444;
        background: #232323;
        color: #fff;
        font-size: 1em;
        margin-bottom: 10px;
        transition: border 0.2s;
        outline: none;
        display: block;
    }
    form input:focus, form select:focus {
        border-color: #ff9000;
    }
    button {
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
        margin-top: 10px;
        width: 100%;
        box-sizing: border-box;
    }
    button:hover {
        background: #ffb84d;
        color: #181818;
    }
    .button-link {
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
    .button-link:hover {
        background: #ffb84d;
        color: #181818;
    }
    @media (max-width: 600px) {
        .settings-container {
            padding: 16px 4px 16px 4px;
            margin: 10px;
        }
        h1 {
            font-size: 1.2em;
        }
        button, .button-link {
            font-size: 0.98em;
            padding: 8px 8px;
        }
    }
    </style>
</head>
<body>
    <div class="settings-container">
        <a href="driver_dashboard.php" class="button-link" style="margin-bottom:18px;display:inline-block;"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        <h1><i class="fas fa-cog"></i> Settings</h1>
        <?php if ($success_message): ?>
            <div class="alert-success"><?= htmlspecialchars($success_message) ?></div>
        <?php elseif ($error_message): ?>
            <div class="alert-error"><?= htmlspecialchars($error_message) ?></div>
        <?php endif; ?>
        <form method="post" action="">
            <label for="email">Email</label>
            <input type="email" name="email" id="email" value="<?= htmlspecialchars($driver['email']) ?>" required>
            <label for="phone">Phone</label>
            <input type="text" name="phone" id="phone" value="<?= htmlspecialchars($driver['phone']) ?>" required>
            <label for="password">New Password</label>
            <input type="password" name="password" id="password" placeholder="Leave blank to keep current">
            <button type="submit"><i class="fas fa-save"></i> Save Changes</button>
        </form>
    </div>
</body>
</html>