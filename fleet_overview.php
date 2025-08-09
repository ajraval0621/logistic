<?php

session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "logistic_db");

// Fetch all vehicles with last maintenance and usage stats
$vehicles = $conn->query("
    SELECT 
        v.id,
        v.plate_number,
        v.model,
        v.status,
        v.last_maintenance,
        COALESCE(SUM(r.fare), 0) AS total_earnings,
        COUNT(r.id) AS total_trips,
        COALESCE(MAX(r.completed_at), NULL) AS last_trip
    FROM vehicles v
    LEFT JOIN reservations r ON v.id = r.vehicle_id
    GROUP BY v.id
    ORDER BY v.plate_number
");

// Fetch maintenance cost per vehicle
$costs = [];
$cost_query = $conn->query("
    SELECT vehicle_id, SUM(cost) AS total_cost
    FROM maintenance_logs
    GROUP BY vehicle_id
");
while ($row = $cost_query->fetch_assoc()) {
    $costs[$row['vehicle_id']] = $row['total_cost'];
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Fleet Overview | Fleet Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #181818; color: #fff; font-family: 'Segoe UI', Arial, sans-serif; margin: 0; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        h2 { color: #ff9000; border-bottom: 2px solid #333; padding-bottom: 10px; }
        .fleet-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .fleet-table th, .fleet-table td { padding: 12px 8px; border-bottom: 1px solid #333; }
        .fleet-table th { background: #232323; color: #ff9000; font-size: 1rem; }
        .fleet-table td { background: #232323; color: #fff; }
        .status-badge { padding: 4px 12px; border-radius: 12px; font-size: 0.95rem; font-weight: 600; display: inline-block; }
        .status-badge.available { background: #2ecc71; color: #fff; }
        .status-badge.in_use { background: #ff9000; color: #232323; }
        .status-badge.maintenance { background: #ff3b30; color: #fff; }
        .chart-container { margin: 40px 0; }
        .back-link { color: #ff9000; text-decoration: none; display: inline-block; margin-bottom: 20px; }
        @media (max-width: 900px) { .container { padding: 10px; } .fleet-table th, .fleet-table td { padding: 8px 4px; font-size: 0.9rem; } }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="container">
        <a href="superadmin_dashboard.php" class="back-link">← Back to Dashboard</a>
        <h2>Fleet Overview</h2>
        <div class="chart-container">
            <canvas id="usageChart" height="80"></canvas>
        </div>
        <table class="fleet-table">
            <thead>
                <tr>
                    <th>Plate Number</th>
                    <th>Model</th>
                    <th>Status</th>
                    <th>Last Maintenance</th>
                    <th>Total Trips</th>
                    <th>Total Earnings</th>
                    <th>Maintenance Cost</th>
                    <th>Last Trip</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $chartLabels = [];
                $chartTrips = [];
                $chartCosts = [];
                while ($v = $vehicles->fetch_assoc()):
                    $chartLabels[] = $v['plate_number'];
                    $chartTrips[] = $v['total_trips'];
                    $chartCosts[] = isset($costs[$v['id']]) ? $costs[$v['id']] : 0;
                ?>
                <tr>
                    <td><?= htmlspecialchars($v['plate_number']) ?></td>
                    <td><?= htmlspecialchars($v['model']) ?></td>
                    <td>
                        <span class="status-badge <?= strtolower($v['status']) ?>">
                            <?= ucfirst(str_replace('_', ' ', $v['status'])) ?>
                        </span>
                    </td>
                    <td><?= $v['last_maintenance'] ? htmlspecialchars($v['last_maintenance']) : 'N/A' ?></td>
                    <td><?= $v['total_trips'] ?></td>
                    <td>₱<?= number_format($v['total_earnings'], 2) ?></td>
                    <td>₱<?= number_format(isset($costs[$v['id']]) ? $costs[$v['id']] : 0, 2) ?></td>
                    <td><?= $v['last_trip'] ? htmlspecialchars($v['last_trip']) : 'N/A' ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <script>
        // Fleet Analytics Chart
        const ctx = document.getElementById('usageChart').getContext('2d');
        const usageChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($chartLabels) ?>,
                datasets: [
                    {
                        label: 'Total Trips',
                        data: <?= json_encode($chartTrips) ?>,
                        backgroundColor: '#ff9000'
                    },
                    {
                        label: 'Maintenance Cost',
                        data: <?= json_encode($chartCosts) ?>,
                        backgroundColor: '#232323'
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'top', labels: { color: '#fff' } },
                    title: { display: true, text: 'Fleet Usage & Maintenance Cost', color: '#ff9000', font: { size: 18 } }
                },
                scales: {
                    x: { ticks: { color: '#fff' }, grid: { color: '#333' } },
                    y: { ticks: { color: '#fff' }, grid: { color: '#333' } }
                }
            }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>