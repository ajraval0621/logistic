<?php
session_start();
$conn = new mysqli("localhost", "root", "", "logistic_db");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = "Please enter both username and password.";
    } else {
        $stmt = $conn->prepare("SELECT id, password, role, name, surname FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['surname'] = $user['surname'];

                // Log the login activity
                $ip_address = $_SERVER['REMOTE_ADDR'];
                $log_stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (?, 'Login', 'User logged in successfully', ?)");
                $log_stmt->bind_param("is", $user['id'], $ip_address);
                $log_stmt->execute();
                $log_stmt->close();

                // Update last_login in drivers table if the user is a driver
                if ($user['role'] === 'driver') {
                    $driver_id = $user['id']; // Assuming user id is the same as driver id
                    $now = date('Y-m-d H:i:s'); // Current timestamp

                    $update_query = "UPDATE drivers SET last_login = '$now' WHERE user_id = $driver_id";
                    if ($conn->query($update_query) === TRUE) {
                        echo "Last login updated successfully";
                    } else {
                        echo "Error updating last login: " . $conn->error;
                    }
                }

                // Redirect based on role
                switch ($user['role']) {
                    case 'super_admin':
                        header("Location: superadmin_dashboard.php");
                        break;
                    case 'admin':
                        header("Location: admin_dashboard.php");
                        break;
                    case 'driver':
                        header("Location: driver_dashboard.php");
                        break;
                    case 'customer':
                        header("Location: customer_dashboard.php");
                        break;
                    default:
                        header("Location: index.php");
                }
                exit;
            } else {
                $error = "Invalid username or password.";
            }
        } else {
            $error = "Invalid username or password.";
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login | Fleet Management</title>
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

        .login-container {
            background: #232323;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 400px;
            border-top: 6px solid #ff9000;
            animation: fadeIn 0.5s ease-out;
        }

        h2 {
            color: #ff9000;
            text-align: center;
            margin-bottom: 30px;
            font-size: 2em;
            letter-spacing: 1px;
        }

        .login-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .input-group {
            position: relative;
        }

        .input-group i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #666;
            transition: color 0.3s ease;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 14px 16px 14px 45px;
            border: 1px solid #333;
            border-radius: 8px;
            background: #181818;
            color: #fff;
            font-size: 1em;
            box-sizing: border-box;
            transition: all 0.3s ease;
        }

        .input-group:focus-within i {
            color: #ff9000;
        }

        input:focus {
            border-color: #ff9000;
            outline: none;
            box-shadow: 0 0 10px rgba(255, 144, 0, 0.2);
        }

        input::placeholder {
            color: #666;
        }

        button {
            background: #ff9000;
            color: #181818;
            border: none;
            padding: 16px;
            border-radius: 8px;
            font-size: 1.1em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        button:hover {
            background: #ffaa33;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 144, 0, 0.2);
        }

        button:active {
            transform: translateY(0);
        }

        .error {
            background: rgba(231, 76, 60, 0.1);
            border: 1px solid #e74c3c;
            color: #e74c3c;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            animation: shake 0.5s ease-in-out;
        }

        .signup-link {
            text-align: center;
            margin-top: 25px;
            color: #999;
            font-size: 0.9em;
        }

        .signup-link a {
            color: #ff9000;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .signup-link a:hover {
            color: #ffaa33;
            text-decoration: underline;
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

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }

        @media (max-width: 480px) {
            .login-container {
                margin: 20px;
                padding: 30px;
            }

            h2 {
                font-size: 1.8em;
            }

            input[type="text"],
            input[type="password"] {
                padding: 12px 14px 12px 40px;
            }

            button {
                padding: 14px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>Welcome Back</h2>
        
        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" class="login-form">
            <div class="input-group">
                <i class="fas fa-user"></i>
                <input type="text" name="username" placeholder="Username" required autofocus>
            </div>
            
            <div class="input-group">
                <i class="fas fa-lock"></i>
                <input type="password" name="password" placeholder="Password" required>
            </div>
            
            <button type="submit">
                <i class="fas fa-sign-in-alt"></i> Login
            </button>
        </form>
        
        <div class="signup-link">
            Don't have an account? <a href="choose_role.php">Sign up</a>
        </div>
        <div class="signup-link" style="margin-top:15px;">
            <a href="index.html" style="color:#ff9000;text-decoration:none;font-weight:600;">
                &larr; Back to Home
            </a>
        </div>
    </div>

    
</body>
</html>
<?php $conn->close(); ?>