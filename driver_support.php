<?php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Support</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #232323; color: #fff; font-family: 'Inter', Arial, sans-serif; }
        .container { max-width: 480px; margin: 40px auto; background: #181818; border-radius: 14px; box-shadow: 0 2px 16px #000a; padding: 32px 18px 24px 18px; text-align: center; }
        h2 { color: #ff9000; margin-bottom: 10px; }
        .support-desc { color: #aaa; margin-bottom: 18px; font-size: 1.05em; }
        button { background: #ff9000; color: #181818; border: none; border-radius: 6px; padding: 10px 22px; font-weight: 700; font-size: 1em; cursor: pointer; margin: 8px 4px; }
        button:hover { background: #ffb84d; color: #181818; }
        .button-link { background: #ff9000; color: #181818; border: none; border-radius: 6px; padding: 8px 18px; font-weight: 700; font-size: 1em; cursor: pointer; text-decoration: none; display: inline-block; margin-bottom: 18px; }
        .button-link:hover { background: #ffb84d; color: #181818; }
    </style>
</head>
<body>
<div class="container">
    <a href="driver_dashboard.php" class="button-link"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
    <h2><i class="fas fa-headset"></i> Restaurant & Hotel Delivery Support</h2>
    <div class="support-desc">
        For any issues or questions regarding your restaurant or hotel deliveries, please contact our dedicated support team below.
    </div>
    <button onclick="window.location.href='tel:+639123456789'"><i class="fas fa-phone"></i> Call Delivery Support</button>
    <button onclick="window.location.href='mailto:support@yourcompany.com'"><i class="fas fa-envelope"></i> Email Delivery Support</button>
</div>
</body>
</html>
