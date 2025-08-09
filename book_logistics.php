<?php
// filepath: c:\Users\oquia\OneDrive\Desktop\xampp\htdocs\logistic_2\book_logistics.php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit;
}

$type = $_GET['type'] ?? '';
$valid_types = ['restaurant', 'hotel', 'cargo'];
if (!in_array($type, $valid_types)) {
    die('Invalid logistics type selected.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pickup_location = trim($_POST['pickup_location'] ?? '');
    $destination_location = trim($_POST['destination_location'] ?? '');
    $details = trim($_POST['details'] ?? '');

    if (empty($pickup_location) || empty($destination_location)) {
        $error = "Pickup and destination locations are required.";
    } else {
        $stmt = $conn->prepare("INSERT INTO reservations (
            customer_id,
            delivery_type,
            start_location,
            end_location,
            details,
            status,
            created_at
        ) VALUES (?, ?, ?, ?, ?, 'pending', NOW())");
        $stmt->bind_param("issss", $_SESSION['user_id'], $type, $pickup_location, $destination_location, $details);
        if ($stmt->execute()) {
            $reservation_id = $conn->insert_id;
            $stmt->close();
            header("Location: customer_dashboard.php?booking=success");
            exit;
        } else {
            $error = "Failed to book logistics: " . $stmt->error;
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Book Logistics | Fleet Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: #181818;
            color: #fff;
            font-family: 'Inter', Arial, sans-serif;
            margin: 0;
        }
        .container {
            max-width: 420px;
            margin: 48px auto;
            background: #232323;
            border-radius: 16px;
            box-shadow: 0 4px 24px #000a;
            padding: 32px 28px 28px 28px;
            position: relative;
        }
        h2 {
            color: #ff9000;
            margin-bottom: 18px;
            text-align: center;
            font-size: 1.4em;
            font-weight: 700;
        }
        label {
            color: #ff9000;
            font-weight: 600;
            display: block;
            margin-top: 18px;
            margin-bottom: 6px;
            font-size: 1em;
        }
        input, textarea {
            width: 100%;
            padding: 12px 14px;
            border-radius: 8px;
            border: 1px solid #444;
            background: #181818;
            color: #fff;
            margin-bottom: 10px;
            font-size: 1em;
            box-sizing: border-box;
            transition: border 0.2s;
        }
        input:focus, textarea:focus {
            border: 1.5px solid #ff9000;
            outline: none;
        }
        button {
            background: linear-gradient(90deg, #ff9000 70%, #ffb84d 100%);
            color: #181818;
            border: none;
            border-radius: 8px;
            padding: 14px 0;
            font-weight: 700;
            font-size: 1.08em;
            cursor: pointer;
            width: 100%;
            margin-top: 18px;
            box-shadow: 0 2px 8px #0003;
            transition: background 0.2s;
            display: block;
        }
        button:hover {
            background: linear-gradient(90deg, #ffb84d 70%, #ff9000 100%);
        }
        .alert-error {
            background: #ff3b30;
            color: #fff;
            border-radius: 8px;
            padding: 10px 14px;
            margin-bottom: 18px;
            text-align: center;
            font-size: 1em;
        }
        .type-icon {
            font-size: 2.5em;
            margin-bottom: 10px;
            text-align: center;
            color: #ff9000;
        }
        .back-link {
            color: #ff9000;
            text-decoration: none;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 18px;
            font-size: 1em;
            transition: color 0.2s;
        }
        .back-link:hover {
            color: #ffb84d;
        }
        @media (max-width: 500px) {
            .container {
                max-width: 98vw;
                padding: 18px 8vw 18px 8vw;
            }
            h2 { font-size: 1.1em; }
            .type-icon { font-size: 2em; }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="customer_dashboard.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        <div class="type-icon">
            <?php if ($type === 'restaurant'): ?>
                <i class="fas fa-utensils"></i>
            <?php elseif ($type === 'hotel'): ?>
                <i class="fas fa-hotel"></i>
            <?php else: ?>
                <i class="fas fa-truck"></i>
            <?php endif; ?>
        </div>
        <h2>
            <?php
                if ($type === 'restaurant') echo "Book Restaurant Delivery";
                elseif ($type === 'hotel') echo "Book Hotel Delivery";
                else echo "Book General Cargo";
            ?>
        </h2>
        <?php if (!empty($error)): ?>
            <div class="alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="post" autocomplete="off">
            <label for="pickup_location">Pickup Location</label>
            <input type="text" id="pickup_location" name="pickup_location" required placeholder="Enter pickup address">

            <label for="destination_location">Destination Location</label>
            <input type="text" id="destination_location" name="destination_location" required placeholder="Enter destination address">

            <label for="details">Delivery Details (optional)</label>
            <textarea id="details" name="details" rows="3" placeholder="Describe items, instructions, etc."></textarea>

            <button type="submit"><i class="fas fa-paper-plane"></i> Book Now</button>
        </form>
    </div>
</body>
</html>