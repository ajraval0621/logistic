<?php

session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "logistic_db");

// Handle add cost
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_cost'])) {
    $vehicle_id = intval($_POST['vehicle_id']);
    $date = $_POST['date'];
    $type = trim($_POST['type']);
    $amount = floatval($_POST['amount']);
    $desc = trim($_POST['description']);
    if ($vehicle_id && $date && $type && $amount) {
        $stmt = $conn->prepare("INSERT INTO costs (vehicle_id, date, type, amount, description) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issds", $vehicle_id, $date, $type, $amount, $desc);
        $stmt->execute();
        $stmt->close();
        header("Location: costs.php");
        exit;
    }
}

// Handle delete cost
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM costs WHERE id=$id");
    header("Location: costs.php");
    exit;
}

// Fetch vehicles for dropdown
$vehicles = $conn->query("SELECT id, plate_number, model FROM vehicles ORDER BY plate_number ASC");

// Fetch costs with vehicle info
$costs = $conn->query(
    "SELECT c.id, v.plate_number, v.model, c.date, c.type, c.amount, c.description
     FROM costs c
     JOIN vehicles v ON c.vehicle_id = v.id
     ORDER BY c.date DESC"
);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Transport Cost Analysis | Fleet & Transportation Operations</title>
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
        form { margin-bottom: 30px; background: #181818; padding: 18px 20px; border-radius: 8px; }
        input, select {
            padding: 8px 10px;
            border-radius: 4px;
            border: 1px solid #444;
            background: #232323;
            color: #fff;
            margin-right: 10px;
            margin-bottom: 10px;
        }
        input:focus, select:focus { border-color: #ff9000; outline: none; }
        button {
            background: #ff9000;
            color: #181818;
            border: none;
            border-radius: 4px;
            padding: 8px 18px;
            font-weight: 700;
            font-size: 1em;
            cursor: pointer;
            transition: background 0.2s;
            letter-spacing: 1px;
        }
        button:hover { background: #ffb84d; color: #181818; }
        .actions a { color: #ff4d00; text-decoration: none; font-weight: 600; margin-right: 10px; }
        .actions a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <a class="back-link" href="index.php">&larr; Back to Home</a>
        <h2>Transport Cost Analysis</h2>
        <form method="POST" autocomplete="off">
            <select name="vehicle_id" required>
                <option value="">Select Vehicle</option>
                <?php while($v = $vehicles->fetch_assoc()): ?>
                    <option value="<?= $v['id'] ?>">
                        <?= htmlspecialchars($v['plate_number']) ?> (<?= htmlspecialchars($v['model']) ?>)
                    </option>
                <?php endwhile; ?>
            </select>
            <input type="date" name="date" required>
            <input type="text" name="type" placeholder="Type (e.g. Fuel, Repair)" required>
            <input type="number" step="0.01" name="amount" placeholder="Amount" required>
            <input type="text" name="description" placeholder="Description">
            <button type="submit" name="add_cost">Add Cost</button>
        </form>
        <table>
            <tr>
                <th>ID</th>
                <th>Vehicle</th>
                <th>Date</th>
                <th>Type</th>
                <th>Amount</th>
                <th>Description</th>
                <th>Actions</th>
            </tr>
            <?php while($c = $costs->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($c['id']) ?></td>
                <td><?= htmlspecialchars($c['plate_number']) ?> (<?= htmlspecialchars($c['model']) ?>)</td>
                <td><?= htmlspecialchars($c['date']) ?></td>
                <td><?= htmlspecialchars($c['type']) ?></td>
                <td><?= htmlspecialchars(number_format($c['amount'], 2)) ?></td>
                <td><?= htmlspecialchars($c['description']) ?></td>
                <td class="actions">
                    <a href="costs.php?delete=<?= $c['id'] ?>" onclick="return confirm('Delete this cost entry?')">Delete</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
    </body>
</html>