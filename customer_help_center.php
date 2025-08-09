<?php
// filepath: c:\Users\oquia\OneDrive\Desktop\xampp\htdocs\logistic_2\customer_help_center.php

session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit;
}

$faqs = [
    [
        'question' => 'How do I book a ride?',
        'answer' => 'To book a ride, enter your pickup location and destination on the dashboard, then select a vehicle type and confirm your booking.'
    ],
    [
        'question' => 'How do I reset my password?',
        'answer' => 'To reset your password, go to the login page and click on "Forgot Password". Follow the instructions sent to your email.'
    ],
    [
        'question' => 'How can I contact support?',
        'answer' => 'You can contact support via email at support@fleetmanagement.com or call us at (123) 456-7890.'
    ],
    [
        'question' => 'What should I do if I encounter a technical issue?',
        'answer' => 'If you encounter a technical issue, please reach out to our support team with details of the problem.'
    ],
];
$contact_email = 'support@fleetmanagement.com';
$contact_phone = '(123) 456-7890';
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
    </style>
</head>
<body>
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