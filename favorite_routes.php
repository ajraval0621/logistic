<?php

session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Get favorite routes
$stmt = $conn->prepare("
    SELECT * FROM favorite_routes 
    WHERE user_id = ? 
    ORDER BY created_at DESC
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$favorites = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Favorite Routes | Fleet Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #ff9000;
            --primary-light: #ffb347;
            --bg-dark: #121212;
            --surface: #1e1e1e;
            --text-light: #ffffff;
            --text-muted: #999999;
        }

        body {
            background: var(--bg-dark);
            color: var(--text-light);
            font-family: 'Inter', sans-serif;
            margin: 0;
            min-height: 100vh;
        }

        .favorites-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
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
            transition: all 0.3s ease;
        }

        .back-button:hover {
            background: var(--primary);
            color: var(--bg-dark);
            transform: translateX(-4px);
        }

        .route-card {
            background: var(--surface);
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 1rem;
            border: 1px solid rgba(255, 144, 0, 0.1);
            transition: all 0.3s ease;
        }

        .route-card:hover {
            transform: translateY(-4px);
            border-color: var(--primary);
            box-shadow: 0 8px 24px rgba(255, 144, 0, 0.15);
        }

        .route-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .route-actions {
            display: flex;
            gap: 1rem;
        }

        .book-btn, .remove-btn {
            padding: 0.5rem 1rem;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .book-btn {
            background: var(--primary);
            color: var(--bg-dark);
        }

        .book-btn:hover {
            background: var(--primary-light);
            transform: translateY(-2px);
        }

        .remove-btn {
            background: rgba(255, 59, 48, 0.1);
            color: #ff3b30;
            border: 1px solid #ff3b30;
        }

        .remove-btn:hover {
            background: #ff3b30;
            color: var(--text-light);
        }

        .route-details {
            display: grid;
            gap: 1rem;
        }

        .route-details p {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin: 0;
        }

        .route-details i {
            color: var(--primary);
            width: 20px;
            text-align: center;
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            background: var(--surface);
            border-radius: 12px;
        }

        .empty-state i {
            font-size: 3rem;
            color: var(--primary);
            margin-bottom: 1rem;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <div class="favorites-container">
        <header class="header">
            <a href="customer_dashboard.php" class="back-button">
                <i class="fas fa-arrow-left"></i>
                Back to Dashboard
            </a>
            <h1>Favorite Routes</h1>
        </header>

        <?php if (empty($favorites)): ?>
            <div class="empty-state">
                <i class="fas fa-heart"></i>
                <p>No favorite routes saved yet</p>
            </div>
        <?php else: ?>
            <?php foreach ($favorites as $route): ?>
                <div class="route-card">
                    <div class="route-header">
                        <h3>Route <?= $route['id'] ?></h3>
                        <div class="route-actions">
                            <button class="book-btn" onclick="bookRoute('<?= htmlspecialchars($route['pickup_location']) ?>', '<?= htmlspecialchars($route['destination_location']) ?>')">
                                <i class="fas fa-car"></i> Book Now
                            </button>
                            <button class="remove-btn" onclick="removeRoute(<?= $route['id'] ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                    <div class="route-details">
                        <p><i class="fas fa-map-marker-alt"></i> From: <?= htmlspecialchars($route['pickup_location']) ?></p>
                        <p><i class="fas fa-location-arrow"></i> To: <?= htmlspecialchars($route['destination_location']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <script>
        function bookRoute(pickup, destination) {
            window.location.href = `book_ride.php?pickup=${encodeURIComponent(pickup)}&destination=${encodeURIComponent(destination)}`;
        }

        function removeRoute(routeId) {
            if (confirm('Are you sure you want to remove this route?')) {
                fetch(`remove_favorite_route.php?id=${routeId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('Failed to remove route');
                        }
                    });
            }
        }
    </script>
</body>
</html>