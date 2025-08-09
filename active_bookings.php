<?php


session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Get active bookings
$stmt = $conn->prepare("
    SELECT 
        b.id,
        b.pickup_location,
        b.destination_location,
        b.created_at,
        b.booking_status,
        COALESCE(d.name, 'Unassigned') as driver_name,
        COALESCE(v.model, 'N/A') as vehicle_model,
        COALESCE(v.plate_number, 'N/A') as plate_number
    FROM bookings b
    LEFT JOIN drivers d ON b.driver_id = d.id
    LEFT JOIN vehicles v ON d.id = v.driver_id
    WHERE b.customer_id = ? 
    AND b.booking_status IN ('pending', 'accepted', 'in_progress')
    ORDER BY b.created_at DESC
");

$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$active_bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Active Bookings | Fleet Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #ff9000;
            --primary-light: #ffb347;
            --primary-dark: #ff7600;
            --bg-dark: #121212;
            --bg-darker: #0a0a0a;
            --surface: #1e1e1e;
            --surface-light: #2d2d2d;
            --text-light: #ffffff;
            --text-muted: #999999;
            --shadow-sm: 0 2px 8px rgba(0,0,0,0.3);
            --shadow-md: 0 4px 12px rgba(0,0,0,0.4);
        }

        body {
            background: var(--bg-darker);
            min-height: 100vh;
        }

        .main-content {
            padding: 2rem;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255, 144, 0, 0.2);
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: rgba(255, 144, 0, 0.1);
            color: var(--primary);
            border: 1px solid var(--primary);
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .back-button:hover {
            background: var(--primary);
            color: var(--bg-dark);
            transform: translateX(-4px);
        }

        .booking-card {
            background: linear-gradient(145deg, var(--surface) 0%, var(--bg-dark) 100%);
            border: 1px solid rgba(255, 144, 0, 0.1);
            padding: 2rem;
            border-radius: 16px;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-md);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .booking-card:hover {
            border-color: var(--primary);
            box-shadow: 0 8px 24px rgba(255, 144, 0, 0.15);
        }

        .booking-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .booking-status {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 2rem;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-pending { 
            background: rgba(255, 152, 0, 0.2); 
            color: var(--warning);
            border: 1px solid var(--warning);
        }

        .status-accepted { 
            background: rgba(255, 144, 0, 0.2); 
            color: var(--primary);
            border: 1px solid var(--primary);
        }

        .status-in_progress { 
            background: rgba(76, 175, 80, 0.2); 
            color: var(--success);
            border: 1px solid var(--success);
        }

        .booking-date {
            color: var(--text-muted);
            font-size: 0.9rem;
            font-weight: 500;
        }

        .booking-details {
            display: grid;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .booking-details p {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin: 0;
            padding: 0.75rem;
            background: rgba(255, 144, 0, 0.05);
            border: 1px solid rgba(255, 144, 0, 0.1);
            border-radius: 8px;
        }

        .booking-details i {
            color: var(--primary);
            font-size: 1.2rem;
            width: 24px;
            text-align: center;
        }

        .booking-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .track-btn, .cancel-btn {
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .track-btn {
            background: linear-gradient(145deg, var(--primary) 0%, var(--primary-dark) 100%);
            box-shadow: 0 4px 12px rgba(255, 144, 0, 0.2);
            color: var(--bg-dark);
            text-decoration: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .track-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(255, 144, 0, 0.3);
        }

        .cancel-btn {
            background: rgba(244, 67, 54, 0.1);
            color: var(--danger);
            border: 1px solid var(--danger);
        }

        .cancel-btn:hover {
            background: var(--danger);
            color: var(--text-light);
            transform: translateY(-2px);
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            background: var(--surface);
            border-radius: 16px;
            margin-top: 2rem;
        }

        .empty-state i {
            font-size: 3rem;
            color: var(--text-muted);
            margin-bottom: 1rem;
        }

        .empty-state p {
            color: var(--text-muted);
            font-size: 1.1rem;
        }

        /* Add this CSS inside your existing <style> tag */
        @media (max-width: 768px) {
            .booking-card {
                padding: 1.5rem;
            }

            .booking-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .booking-status {
                margin-bottom: 1rem;
            }

            .booking-details {
                grid-template-columns: 1fr;
            }

            .booking-details p {
                padding: 0.5rem;
            }

            .booking-actions {
                flex-direction: column;
                gap: 0.5rem;
            }

            .track-btn, .cancel-btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Include your sidebar navigation here -->
        
        <div class="main-content">
            <header class="header">
                <div class="header-left">
                    <a href="customer_dashboard.php" class="back-button">
                        <i class="fas fa-arrow-left"></i>
                        Back to Dashboard
                    </a>
                </div>
                <h1>Active Bookings</h1>
            </header>

            <div class="bookings-container">
                <?php if (empty($active_bookings)): ?>
                    <div class="empty-state">
                        <i class="fas fa-calendar-times"></i>
                        <p>No active bookings found</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($active_bookings as $booking): ?>
                        <div class="booking-card">
                            <div class="booking-header">
                                <span class="booking-status status-<?= $booking['booking_status'] ?>">
                                    <?= ucfirst($booking['booking_status']) ?>
                                </span>
                                <span class="booking-date">
                                    <?= date('M d, Y h:i A', strtotime($booking['created_at'])) ?>
                                </span>
                            </div>
                            <div class="booking-details">
                                <p><i class="fas fa-map-marker-alt"></i> From: <?= htmlspecialchars($booking['pickup_location']) ?></p>
                                <p><i class="fas fa-location-arrow"></i> To: <?= htmlspecialchars($booking['destination_location']) ?></p>
                                <p><i class="fas fa-user"></i> Driver: <?= htmlspecialchars($booking['driver_name']) ?></p>
                            </div>
                            <div class="booking-actions">
                                <a href="track_booking.php?id=<?= $booking['id'] ?>" class="track-btn">
                                    <i class="fas fa-map-marked-alt"></i> Track Driver
                                </a>
                                <button onclick="cancelBooking(<?= $booking['id'] ?>)" class="cancel-btn">
                                    <i class="fas fa-times"></i> Cancel
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function trackBooking(id) {
            window.location.href = `track_booking.php?id=${id}`;
        }

        function cancelBooking(id) {
            if (confirm('Are you sure you want to cancel this booking?')) {
                fetch(`cancel_booking.php?id=${id}`)
                    .then(response => response.json())
                    .then(data => {  // Fixed: Added missing parentheses
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('Failed to cancel booking: ' + data.message);
                        }
                    })
                    .catch(error => {  // Added error handling
                        console.error('Error:', error);
                        alert('Failed to process request');
                    });
            }
        }
    </script>
</body>
</html>