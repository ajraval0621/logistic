<?php
session_start();
require_once 'config.php';
// Fetch driver earnings info as you do in dashboard
// $driver = ... (fetch as in dashboard)
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Earnings Summary</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #232323; color: #fff; font-family: 'Inter', Arial, sans-serif; }
        .container { max-width: 480px; margin: 40px auto; background: #181818; border-radius: 14px; box-shadow: 0 2px 16px #000a; padding: 32px 18px 24px 18px; }
        h2 { color: #ff9000; margin-bottom: 10px; }
        .button-link { background: #ff9000; color: #181818; border: none; border-radius: 6px; padding: 8px 18px; font-weight: 700; font-size: 1em; cursor: pointer; text-decoration: none; display: inline-block; margin-bottom: 18px; }
        .button-link:hover { background: #ffb84d; color: #181818; }
    </style>
</head>
<body>
<div class="container">
    <a href="driver_dashboard.php" class="button-link"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
    <h2><i class="fas fa-wallet"></i> Earnings Summary</h2>
    <div>
        <strong>Total Earnings:</strong> ₱<?= number_format($driver['total_earnings'] ?? 0, 2) ?><br>
        <strong>Completed Trips:</strong> <?= $driver['completed_trips'] ?? 0 ?><br>
        <strong>Total Trips:</strong> <?= $driver['total_trips'] ?? 0 ?>
    </div>
</div>
</body>
</html>