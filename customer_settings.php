<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Basic settings page - you can expand this with form handling for updates
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings | Fleet Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #ff9000;
            --secondary: #ff7b00;
            --dark: #1a1a1a;
            --darker: #0f0f0f;
            --light: #ffffff;
            --gray: #999999;
            --gray-dark: #333333;
            --surface: #232323;
            --surface-light: #2a2a2a;
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.3);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            background: var(--darker);
            color: var(--light);
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 260px;
            background: #1e1e1e;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            padding: 1rem 0;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0 1.5rem;
            margin-bottom: 2rem;
        }

        .brand i {
            font-size: 24px;
            color: #ff8c00;
        }

        .brand h1 {
            color: #ff8c00;
            font-size: 1.25rem;
            margin: 0;
        }

        .sidebar nav {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            padding: 0 1rem;
        }

        .sidebar nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            color: #fff;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .sidebar nav a:hover {
            background: rgba(255, 140, 0, 0.1);
            color: #ff8c00;
        }

        .sidebar nav a.active {
            background: #ff8c00;
            color: #fff;
        }

        .sidebar nav a i {
            width: 20px;
            text-align: center;
        }

        .notification-badge {
            background: #ff3b30;
            color: #fff;
            padding: 2px 6px;
            border-radius: 12px;
            font-size: 0.75rem;
            margin-left: auto;
        }

        .sidebar-footer {
            padding: 1rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .logout-btn {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            color: #ff3b30;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background: rgba(255, 59, 48, 0.1);
        }

        .main-content {
            flex: 1;
            padding: 2rem;
        }

        .header {
            background: var(--surface);
            padding: 1rem 2rem;
            border-bottom: 1px solid var(--gray-dark);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .settings-container {
            background: var(--surface);
            padding: 2rem;
            border-radius: 12px;
            box-shadow: var(--shadow);
        }

        .settings-container h2 {
            color: var(--primary);
            margin-bottom: 1.5rem;
        }

        .setting-item {
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--gray-dark);
        }

        .setting-item label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--light);
        }

        .setting-item input[type="text"],
        .setting-item input[type="email"],
        .setting-item input[type="password"] {
            width: 100%;
            padding: 0.75rem;
            border-radius: 8px;
            border: 1px solid var(--gray-dark);
            background: var(--dark);
            color: var(--light);
        }

        .setting-item button {
            background: var(--primary);
            color: var(--dark);
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .setting-item button:hover {
            background: var(--secondary);
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <aside class="sidebar">
            <div class="brand">
                <i class="fas fa-taxi"></i>
                <h1>Fleet Management</h1>
            </div>
            <nav>
                <a href="customer_dashboard.php">
                    <i class="fas fa-home"></i>
                    Dashboard
                </a>
                <a href="active_bookings.php">
                    <i class="fas fa-clock"></i>
                    Active Bookings
                </a>
                <a href="customer_trip_history.php">
                    <i class="fas fa-history"></i>
                    Trip History
                </a>
                <a href="favorite_routes.php">
                    <i class="fas fa-star"></i>
                    Favorite Routes
                </a>
                <a href="payment_methods.php">
                    <i class="fas fa-credit-card"></i>
                    Payment Methods
                </a>
                <a href="customer_profile.php">
                    <i class="fas fa-user"></i>
                    My Profile
                </a>
                <a href="account_settings.php"  class="active">
                    <i class="fas fa-cog"></i>
                    Settings
                </a>
                <a href="messages.php">
                    <i class="fas fa-envelope"></i>
                    Messages
                </a>
                 <a href="emergency_contacts.php">
                    <i class="fas fa-phone-alt"></i>
                    Emergency Contacts
                </a>
            </nav>
            <div class="sidebar-footer">
                <a href="help_center.php">
                    <i class="fas fa-question-circle"></i>
                    Help Center
                </a>
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </div>
        </aside>
        <main class="main-content">
            <header class="header">
                <h1>Settings</h1>
            </header>
            <div class="settings-container">
                <h2>Account Settings</h2>
                <div class="setting-item">
                    <label for="email">Email</label>
                    <input type="email" id="email" value="user@example.com">
                    <button>Update Email</button>
                </div>
                <div class="setting-item">
                    <label for="password">Password</label>
                    <input type="password" id="password" placeholder="Enter new password">
                    <button>Change Password</button>
                </div>
                </div>
        </main>
    </div>
</body>
</html>