<?php
// filepath: c:\Users\oquia\OneDrive\Desktop\xampp\htdocs\LOGISTIC_2\trips.php

session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "logistic_db");

// Handle Assign Trip Form Submission
if (isset($_POST['assign_trip'])) {
    $vehicle_id = intval($_POST['vehicle_id'] ?? 0);
    $driver_id = intval($_POST['driver_id'] ?? 0);
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    $start_location = htmlspecialchars($_POST['start_location'] ?? '');
    $end_location = htmlspecialchars($_POST['end_location'] ?? '');
    $distance = floatval($_POST['distance'] ?? 0);
    $notes = htmlspecialchars($_POST['notes'] ?? '');
    $customer_id = intval($_POST['customer_id'] ?? 0); // Get customer ID

    if ($vehicle_id && $start_time && $end_time && $customer_id) { // Driver ID is no longer required here
        // If a driver is selected, assign them. Otherwise, leave it unassigned.
        $driver_id_param = ($driver_id > 0) ? '?' : 'NULL';
        $stmt = $conn->prepare("INSERT INTO reservations (vehicle_id, driver_id, start_time, end_time, start_location, end_location, distance, notes, customer_id) VALUES (?, $driver_id_param, ?, ?, ?, ?, ?, ?, ?)");

        if ($driver_id > 0) {
            $stmt->bind_param("iissssdsi", $vehicle_id, $driver_id, $start_time, $end_time, $start_location, $end_location, $distance, $notes, $customer_id);
        } else {
            $stmt->bind_param("issssdsi", $vehicle_id, $start_time, $end_time, $start_location, $end_location, $distance, $notes, $customer_id);
        }

        if ($stmt->execute()) {
            $assign_msg = "Trip assigned successfully!";
        } else {
            $assign_msg = "Failed to assign trip.";
        }
        $stmt->close();
    } else {
        $assign_msg = "Please fill all fields correctly.";
    }
}

// Fetch trip data
$trips = $conn->query(
    "SELECT r.id, v.plate_number, d.name AS driver_name, r.start_time, r.end_time, r.distance, r.start_location, r.end_location, r.notes, r.customer_id
     FROM reservations r
     JOIN vehicles v ON r.vehicle_id = v.id
     LEFT JOIN drivers d ON r.driver_id = d.id  -- Use LEFT JOIN in case driver is not assigned
     ORDER BY r.start_time DESC"
);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Trip Management | Fleet & Transportation Operations</title>
    <style>
        body { background: #181818; color: #fff; font-family: 'Segoe UI', Arial, sans-serif; margin: 0; padding: 0; }
        .container { max-width: 900px; margin: 60px auto; background: #232323; border-radius: 12px; box-shadow: 0 2px 12px #000a; padding: 32px 28px; border-top: 6px solid #ff9000; }
        h2 { color: #ff9000; margin-bottom: 18px; letter-spacing: 1px; }
        table { width: 100%; border-collapse: collapse; background: #232323; margin-bottom: 28px; }
        th, td { border: 1px solid #333; padding: 10px 12px; text-align: left; }
        th { background: #181818; color: #ff9000; }
        tr:nth-child(even) { background: #1a1a1a; }
        tr:hover { background: #292929; }
        .back-link { display: inline-block; margin-bottom: 18px; color: #ff9000; text-decoration: none; font-weight: 600; }
        .back-link:hover { text-decoration: underline; }
        .assign-trip-form {
            margin-bottom: 30px;
            padding: 20px;
            background: #f9f9f9;
            border-radius: 8px;
            border: 1px solid #eee;
        }

        .assign-trip-form h3 {
            color: #3498db;
            margin-bottom: 15px;
        }

        .assign-msg {
            color: #27ae60;
            font-weight: 500;
            margin-bottom: 15px;
            text-align: center;
        }
        .form-row {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }

        label {
            font-weight: 500;
            margin-right: 15px;
            width: 150px;
            text-align: right;
            color: #555;
        }

        select, input[type="datetime-local"], input[type="text"], input[type="number"], textarea {
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #ddd;
            flex-grow: 1;
            font-size: 16px;
            color: #444;
            margin-bottom: 10px;
            box-sizing: border-box; /* Add this to include padding and border in the element's total width and height */
        }

        button {
            background: #3498db;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: background 0.3s ease;
        }

        button:hover {
            background: #2980b9;
        }
    </style>
</head>
<body>
    <div class="container">
        <a class="back-link" href="index.php">&larr; Back to Home</a>
        <h2>Trip Management</h2>
        <?php if (!empty($assign_msg)): ?>
            <div class="assign-msg"><?= htmlspecialchars($assign_msg) ?></div>
        <?php endif; ?>
        <div class="assign-trip-form">
            <h3>Assign New Trip</h3>
            <form method="POST">
                <div class="form-row">
                    <label for="vehicle_id">Vehicle:</label>
                    <select name="vehicle_id" id="vehicle_id" required>
                        <option value="">-- Select Vehicle --</option>
                        <?php
                        $vehicles = $conn->query("SELECT id, plate_number FROM vehicles ORDER BY plate_number ASC");
                        while ($vehicle = $vehicles->fetch_assoc()): ?>
                            <option value="<?= $vehicle['id'] ?>"><?= htmlspecialchars($vehicle['plate_number']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                 <div class="form-row">
                    <label for="customer_id">Customer:</label>
                    <select name="customer_id" id="customer_id" required>
                        <option value="">-- Select Customer --</option>
                        <?php
                        $customers = $conn->query("SELECT id, username FROM users WHERE role = 'customer' ORDER BY username ASC");
                        while ($customer = $customers->fetch_assoc()): ?>
                            <option value="<?= $customer['id'] ?>"><?= htmlspecialchars($customer['username']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-row">
                    <label for="driver_id">Driver:</label>
                    <select name="driver_id" id="driver_id">
                        <option value="">-- Select Driver (Optional) --</option>
                        <?php
                        $drivers = $conn->query("SELECT id, name FROM drivers ORDER BY name ASC");
                        while ($driver = $drivers->fetch_assoc()): ?>
                            <option value="<?= $driver['id'] ?>"><?= htmlspecialchars($driver['name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-row">
                    <label for="start_time">Start Time:</label>
                    <input type="datetime-local" name="start_time" id="start_time" required>
                </div>
                <div class="form-row">
                    <label for="end_time">End Time:</label>
                    <input type="datetime-local" name="end_time" id="end_time" required>
                </div>
                 <div class="form-row">
                    <label for="start_location">Start Location:</label>
                    <input type="text" name="start_location" id="start_location">
                </div>
                <div class="form-row">
                    <label for="end_location">Destination:</label>
                    <input type="text" name="end_location" id="end_location">
                </div>
                <div class="form-row">
                    <label for="distance">Distance (km):</label>
                    <input type="number" name="distance" id="distance" step="0.01">
                </div>
                <div class="form-row">
                    <label for="notes">Notes:</label>
                    <textarea name="notes" id="notes"></textarea>
                </div>
                <button type="submit" name="assign_trip">Assign Trip</button>
            </form>
        </div>
        <table>
            <tr>
                <th>ID</th>
                <th>Vehicle</th>
                <th>Driver</th>
                <th>Start Time</th>
                <th>End Time</th>
                <th>Distance</th>
                <th>Start Location</th>
                <th>Destination</th>
                 <th>Notes</th>
                 <th>Customer ID</th>
            </tr>
            <?php while($trip = $trips->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($trip['id']) ?></td>
                <td><?= htmlspecialchars($trip['plate_number']) ?></td>
                <td><?= htmlspecialchars($trip['driver_name']) ?></td>
                <td><?= htmlspecialchars($trip['start_time']) ?></td>
                <td><?= htmlspecialchars($trip['end_time']) ?></td>
                <td><?= htmlspecialchars($trip['distance']) ?></td>
                 <td><?= htmlspecialchars($trip['start_location']) ?></td>
                <td><?= htmlspecialchars($trip['end_location']) ?></td>
                 <td><?= htmlspecialchars($trip['notes']) ?></td>
                 <td><?= htmlspecialchars($trip['customer_id']) ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</body>
</html>