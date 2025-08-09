<?php
// filepath: c:\Users\oquia\OneDrive\Desktop\xampp\htdocs\logistic_2\driver_help_center.php

session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'driver') {
    header("Location: login.php");
    exit;
}

$faqs = [
    [
        'question' => 'How do I accept a ride request?',
        'answer' => 'When a ride request appears on your dashboard, click the "Accept" button to accept the ride.'
    ],
    [
        'question' => 'How do I update my location?',
        'answer' => 'Your location is automatically updated using GPS. Ensure your GPS is enabled on your device.'
    ],
    [
        'question' => 'How do I contact support?',
        'answer' => 'You can contact driver support via email at driversupport@fleetmanagement.com or call us at (987) 654-3210.'
    ],
    [
        'question' => 'What should I do if I have a problem with a passenger?',
        'answer' => 'If you have a problem with a passenger, please contact our support team immediately.'
    ],
];
$contact_email = 'driversupport@fleetmanagement.com';
$contact_phone = '(987) 654-3210';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Help Center | Fleet Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #f4f4f4;
            color: #333;
            padding: 20px;
        }
        h1 {
            margin-bottom: 20px;
        }
        .faq {
            background: #fff;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        .faq h2 {
            font-size: 1.2rem;
            margin-bottom: 10px;
        }
        .faq p {
            margin: 0;
        }
        .contact-info {
            margin-top: 20px;
            background: #fff;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        .contact-info h2 {
            font-size: 1.2rem;
            margin-bottom: 10px;
        }
        .back-button {
            display: inline-block;
            padding: 10px 20px;
            background-color: #007bff;
            color: #fff;
            text-decoration: none;
            border-radius: 5px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <a href="driver_dashboard.php" class="back-button">Back to Dashboard</a>
    <h1>Help Center</h1>
    <?php foreach ($faqs as $faq): ?>
        <div class="faq">
            <h2><?= htmlspecialchars($faq['question']) ?></h2>
            <p><?= htmlspecialchars($faq['answer']) ?></p>
        </div>
    <?php endforeach; ?>

    <div class="contact-info">
        <h2>Contact Support</h2>
        <p>Email: <a href="mailto:<?= htmlspecialchars($contact_email) ?>"><?= htmlspecialchars($contact_email) ?></a></p>
        <p>Phone: <?= htmlspecialchars($contact_phone) ?></p>
    </div>
</body>
</html>