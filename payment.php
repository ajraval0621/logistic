<?php
// filepath: c:\Users\oquia\OneDrive\Desktop\xampp\htdocs\LOGISTIC_2\payment.php

session_start();

// Check if the user is logged in and is a customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    // If not logged in or not a customer, redirect to login page
    header("Location: login.php");
    exit;
}

// Database connection details
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "logistic_db";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get trip ID from the query string
$trip_id = $_GET['id'] ?? null;

// Validate trip ID
if ($trip_id === null || !is_numeric($trip_id)) {
    echo "Invalid trip ID.";
    exit;
}

$trip_id = intval($trip_id); // Ensure trip_id is an integer

// Get customer ID from session
$customer_id = $_SESSION['user_id'];

// Fetch trip details from the database, including the fare
$sql = "SELECT r.id, r.fare, r.status
        FROM reservations r
        WHERE r.id = ? AND r.customer_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $trip_id, $customer_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "Trip not found or you are not authorized to view this trip.";
    exit;
}

$trip = $result->fetch_assoc();

// Check if the trip is already paid
if ($trip['status'] === 'completed') {
    echo "This trip has already been paid.";
    exit;
}

// Handle payment form submission (This is a simplified example)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // In a real application, you would integrate with a payment gateway like Stripe or PayPal here.
    // For this example, we'll just simulate a successful payment.

    // Simulate successful payment
    $payment_successful = true;

    if ($payment_successful) {
        // Update the trip status to "completed"
        $update_sql = "UPDATE reservations SET status = 'completed' WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("i", $trip_id);

        if ($update_stmt->execute()) {
            echo "Payment successful! Thank you.";
        } else {
            echo "Payment successful, but there was an error updating the trip status: " . $update_stmt->error;
        }

        $update_stmt->close();
    } else {
        echo "Payment failed. Please try again.";
    }
}

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Payment | Fleet & Transportation Operations</title>
    <style>
        body {
            background: #f0f0f0;
            color: #333;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 900px;
            margin: 40px auto;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.1);
            padding: 32px;
        }

        h2 {
            color: #3498db;
            margin-bottom: 24px;
            letter-spacing: 1px;
        }

        .payment-info {
            margin-bottom: 20px;
        }

        .payment-form {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
        }

        input[type="text"],
        input[type="number"] {
            width: 100%;
            padding: 12px;
            margin-bottom: 16px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }

        button {
            background-color: #4CAF50;
            color: white;
            padding: 14px 20px;
            margin: 8px 0;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        button:hover {
            opacity: 0.8;
        }

        .back-link {
            display: block;
            margin-top: 20px;
            color: #3498db;
            text-decoration: none;
            font-weight: 600;
        }

        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Payment</h2>

        <div class="payment-info">
            <p><strong>Trip ID:</strong> <?php echo htmlspecialchars($trip['id']); ?></p>
            <p><strong>Fare:</strong> $<?php echo htmlspecialchars($trip['fare']); ?></p>
        </div>

        <?php if ($trip['status'] !== 'completed'): ?>
            <form class="payment-form" method="POST">
                <!-- In a real application, you would have fields for credit card details, etc. -->
                <button type="submit">Pay Now</button>
            </form>
        <?php endif; ?>

        <a class="back-link" href="customer_dashboard.php">Back to Dashboard</a>
    </div>
</body>
</html>