<?php

session_start();
require_once 'config.php';

// Check if user is logged in and is super_admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: login.php");
    exit;
}

// Get customer ID
$customer_id = $_GET['id'] ?? null;
if (!$customer_id) {
    header("Location: manage_customer.php");
    exit;
}

// Fetch customer data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ? AND role = 'customer'");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$result = $stmt->get_result();
$customer = $result->fetch_assoc();

if (!$customer) {
    echo "<div style='color:red;'>Customer not found.</div>";
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $surname = trim($_POST['surname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    // Basic validation
    if (empty($name) || empty($surname) || empty($email) || empty($phone)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        // Check for duplicate email or phone (excluding current customer)
        $check = $conn->prepare("SELECT id FROM users WHERE (email = ? OR phone = ?) AND id != ?");
        $check->bind_param("ssi", $email, $phone, $customer_id);
        $check->execute();
        $check_result = $check->get_result();
        if ($check_result->num_rows > 0) {
            $error = "Email or phone number already exists.";
        } else {
            // Update customer
            $update = $conn->prepare("UPDATE users SET name = ?, surname = ?, email = ?, phone = ? WHERE id = ?");
            $update->bind_param("ssssi", $name, $surname, $email, $phone, $customer_id);
            if ($update->execute()) {
                $success = "Customer updated successfully!";
                // Refresh customer data
                $customer['name'] = $name;
                $customer['surname'] = $surname;
                $customer['email'] = $email;
                $customer['phone'] = $phone;
            } else {
                $error = "Failed to update customer.";
            }
            $update->close();
        }
        $check->close();
    }
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Edit Customer | Hotel & Restaurant Logistic</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #232526 0%, #414345 100%);
            color: #222;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
        }
        .container {
            max-width: 480px;
            margin: 60px auto;
            background: #fff;
            padding: 38px 36px 32px 36px;
            border-radius: 18px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.18);
            position: relative;
            animation: fadeIn 0.7s;
        }
        h2 {
            color: #ff9000;
            margin-bottom: 28px;
            text-align: center;
            font-size: 2em;
            letter-spacing: 1px;
        }
        .form-group {
            margin-bottom: 22px;
        }
        label {
            display: block;
            margin-bottom: 7px;
            color: #555;
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        input[type="text"], input[type="email"] {
            width: 100%;
            padding: 13px 14px;
            border: 1.5px solid #e0e0e0;
            border-radius: 7px;
            background: #f7f7f7;
            color: #222;
            font-size: 1em;
            transition: border 0.3s;
        }
        input[type="text"]:focus, input[type="email"]:focus {
            border-color: #ff9000;
            outline: none;
            background: #fffbe7;
        }
        button {
            background: linear-gradient(90deg, #ff9000 0%, #ffb347 100%);
            color: #fff;
            border: none;
            padding: 14px 0;
            border-radius: 7px;
            font-size: 1.1em;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            margin-top: 10px;
            box-shadow: 0 2px 8px rgba(255,144,0,0.08);
            transition: background 0.3s, box-shadow 0.3s;
        }
        button:hover {
            background: linear-gradient(90deg, #ffb347 0%, #ff9000 100%);
            box-shadow: 0 4px 16px rgba(255,144,0,0.15);
        }
        .back-link {
            color: #ff9000;
            text-decoration: none;
            display: inline-block;
            margin-bottom: 22px;
            font-weight: 600;
            letter-spacing: 0.5px;
            transition: color 0.2s;
        }
        .back-link:hover {
            color: #ffb347;
        }
        .error {
            background: #ffeaea;
            color: #d32f2f;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 18px;
            border: 1px solid #f8bbbc;
            text-align: center;
        }
        .success {
            background: #eaffea;
            color: #388e3c;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 18px;
            border: 1px solid #b7e1cd;
            text-align: center;
        }
        .icon-title {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-bottom: 8px;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-30px);}
            to { opacity: 1; transform: translateY(0);}
        }
        @media (max-width: 600px) {
            .container {
                padding: 22px 8px 18px 8px;
                margin: 24px 8px;
            }
            h2 {
                font-size: 1.3em;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="manage_customer.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Customers</a>
        <div class="icon-title">
            <i class="fas fa-user-edit" style="color:#ff9000;font-size:1.5em;"></i>
            <h2>Edit Customer</h2>
        </div>
        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <form method="POST" autocomplete="off">
            <div class="form-group">
                <label for="name">First Name</label>
                <input type="text" name="name" id="name" value="<?= htmlspecialchars($customer['name']) ?>" required>
            </div>
            <div class="form-group">
                <label for="surname">Last Name</label>
                <input type="text" name="surname" id="surname" value="<?= htmlspecialchars($customer['surname']) ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" name="email" id="email" value="<?= htmlspecialchars($customer['email']) ?>" required>
            </div>
            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="text" name="phone" id="phone" value="<?= htmlspecialchars($customer['phone']) ?>" required>
            </div>
            <button type="submit"><i class="fas fa-save"></i> Save Changes</button>
        </form>
    </div>
</body>
</html>