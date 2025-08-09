<?php


session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['driver', 'user'])) {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "logistic_db");
$user_id = $_SESSION['user_id'];
$message = '';

// Find the corresponding driver_id for this user using user_id column in drivers table
$driver_id = null;
$stmt = $conn->prepare("SELECT id FROM drivers WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($driver_id);
$stmt->fetch();
$stmt->close();

if (!$driver_id) {
    $message = "You are not registered as a driver. Please contact admin.";
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = $_POST['date'] ?? '';
    $destination = trim($_POST['destination'] ?? '');
    $purpose = trim($_POST['purpose'] ?? '');

    if ($date && $destination && $purpose) {
        // vehicle_id is set to NULL, to be assigned by admin later
        $stmt = $conn->prepare("INSERT INTO reservations (vehicle_id, driver_id, start_time, destination, status, purpose) VALUES (NULL, ?, ?, ?, 'Requested', ?)");
        $stmt->bind_param("isss", $driver_id, $date, $destination, $purpose);
        if ($stmt->execute()) {
            $message = "Trip request submitted! Await admin approval and vehicle assignment.";
        } else {
            $message = "Failed to submit request. Please try again.";
        }
        $stmt->close();
    } else {
        $message = "Please fill in all fields.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Request Vehicle | Fleet & Transportation Operations</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body { background: #181818; color: #fff; font-family: 'Segoe UI', Arial, sans-serif; margin: 0; padding: 0; }
        .container { max-width: 400px; margin: 50px auto; background: #232323; border-radius: 14px; box-shadow: 0 2px 12px #000a; padding: 32px 22px; border-top: 6px solid #ff9000; }
        h2 { color: #ff9000; margin-bottom: 18px; letter-spacing: 1px; }
        form { display: flex; flex-direction: column; gap: 14px; }
        input, textarea {
            padding: 10px;
            border-radius: 4px;
            border: 1px solid #444;
            background: #181818;
            color: #fff;
            font-size: 1em;
        }
        input:focus, textarea:focus { border-color: #ff9000; outline: none; }
        button {
            background: #ff9000;
            color: #181818;
            border: none;
            border-radius: 4px;
            padding: 10px;
            font-weight: 700;
            font-size: 1em;
            cursor: pointer;
            transition: background 0.2s;
        }
        button:hover { background: #ffb84d; color: #181818; }
        .message {
            margin-bottom: 14px;
            text-align: center;
            color: #ffb84d;
            font-weight: 600;
        }
        .back-link {
            display: inline-block;
            margin-top: 18px;
            color: #ff9000;
            text-decoration: none;
            font-weight: 600;
        }
        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Request a Vehicle</h2>
        <?php if ($message): ?>
            <div class="message"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        <?php if ($driver_id): ?>
        <form method="POST" autocomplete="off">
            <input type="datetime-local" name="date" required>
            <input type="text" name="destination" placeholder="Destination" required>
            <textarea name="purpose" placeholder="Purpose of trip" required></textarea>
            <button type="submit">Submit Request</button>
        </form>
        <?php endif; ?>
        <a href="driver_dashboard.php" class="back-link">&larr; Back to My Trips</a>
    </div>
</body>
</html>