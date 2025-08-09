<?php

session_start();

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    // Redirect based on role
    switch ($_SESSION['role']) {
        case 'customer':
            header('Location: customer_dashboard.php');
            break;
        case 'driver':
            header('Location: driver_dashboard.php');
            break;
    }
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Choose Role | Fleet Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: #181818;
            color: #fff;
            font-family: 'Segoe UI', Arial, sans-serif;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .container {
            background: #232323;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 800px;
            border-top: 6px solid #ff9000;
            animation: fadeIn 0.5s ease-out;
        }

        h2 {
            text-align: center;
            color: #ff9000;
            margin-bottom: 30px;
            font-size: 2em;
        }

        .roles-container {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 30px;
            margin-bottom: 30px;
        }

        .role-card {
            background: #181818;
            padding: 30px;
            border-radius: 12px;
            border: 2px solid #333;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
        }

        .role-card:hover {
            border-color: #ff9000;
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(255, 144, 0, 0.2);
        }

        .role-card.selected {
            border-color: #ff9000;
            background: rgba(255, 144, 0, 0.1);
        }

        .role-icon {
            font-size: 48px;
            margin-bottom: 20px;
            color: #ff9000;
        }

        .role-title {
            font-size: 1.4em;
            font-weight: 600;
            margin-bottom: 15px;
            color: #fff;
        }

        .role-description {
            font-size: 1em;
            color: #999;
            line-height: 1.6;
        }

        .continue-btn {
            background: #ff9000;
            color: #181818;
            border: none;
            padding: 16px 32px;
            border-radius: 8px;
            font-size: 1.2em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 2px;
            width: 100%;
            margin-top: 20px;
        }

        .continue-btn:hover:not(:disabled) {
            background: #ffaa33;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 144, 0, 0.2);
        }

        .continue-btn:disabled {
            background: #666;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .driver-fields {
            background: #232323;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
            border: 1px solid #333;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #ff9000;
            font-weight: 500;
        }

        .form-group input[type="text"],
        .form-group input[type="file"],
        .form-group select {
            width: 100%;
            padding: 12px;
            background: #181818;
            border: 1px solid #333;
            border-radius: 6px;
            color: #fff;
            font-size: 1em;
        }

        .form-group input[type="file"] {
            padding: 8px;
            cursor: pointer;
        }

        .form-group input[type="file"]::file-selector-button {
            background: #ff9000;
            color: #181818;
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin-right: 16px;
        }

        .form-group input[type="file"]::file-selector-button:hover {
            background: #ffaa33;
        }

        .form-group select {
            appearance: none;
            background-image: url('data:image/svg+xml;utf8,<svg fill="%23ffffff" height="24" viewBox="0 0 24 24" width="24" xmlns="http://www.w3.org/2000/svg"><path d="M7 10l5 5 5-5z"/></svg>');
            background-repeat: no-repeat;
            background-position: right 10px center;
        }

        .required-field::after {
            content: '*';
            color: #ff9000;
            margin-left: 4px;
        }

        .file-hint {
            font-size: 0.9em;
            color: #999;
            margin-top: 4px;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 768px) {
            .container {
                margin: 20px;
                padding: 25px;
            }

            .roles-container {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Choose Your Role</h2>
        <form action="signup.php" method="GET">
            <div class="roles-container">
                <div class="role-card" onclick="selectRole(this, 'customer')">
                    <div class="role-icon">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="role-title">Customer</div>
                    <div class="role-description">
                        Book transportation services, track deliveries, and manage your shipments
                    </div>
                    <input type="radio" name="role" value="customer" style="display: none;">
                </div>

                <div class="role-card" onclick="selectRole(this, 'driver')">
                    <div class="role-icon">
                        <i class="fas fa-truck"></i>
                    </div>
                    <div class="role-title">Driver</div>
                    <div class="role-description">
                        Manage deliveries, update delivery status, and track your assignments
                    </div>
                    <input type="radio" name="role" value="driver" style="display: none;">
                </div>
            </div>
            <button type="submit" class="continue-btn" id="continueBtn" disabled>Continue to Registration</button>
        </form>
    </div>

    <script>
        function selectRole(card, role) {
            // Remove selection from all cards
            document.querySelectorAll('.role-card').forEach(c => {
                c.classList.remove('selected');
                c.querySelector('input[type="radio"]').checked = false;
            });
            
            // Add selection to clicked card
            card.classList.add('selected');
            card.querySelector('input[type="radio"]').checked = true;
            
            // Enable continue button
            document.getElementById('continueBtn').disabled = false;

            // Store selected role in localStorage for signup page
            document.querySelector('form').action = 'signup.php?role=' + role;
        }
    </script>
</body>
</html>