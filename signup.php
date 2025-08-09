<?php
// filepath: c:\Users\oquia\OneDrive\Desktop\xampp\htdocs\logistic_2\signup.php
session_start();
$conn = new mysqli("localhost", "root", "", "logistic_db");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$error = '';
$success = '';

// Get the role from the GET request
$role = $_GET['role'] ?? 'customer';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;


require_once __DIR__ . '/vendor/phpmailer/phpmailer/src/Exception.php';
require_once __DIR__ . '/vendor/phpmailer/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/vendor/phpmailer/phpmailer/src/SMTP.php';


// Function to send verification email
function send_verification_email($email, $token) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'your_gmail@gmail.com';
        $mail->Password = 'your_app_password';
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom('your_gmail@gmail.com', 'Hotel and Restaurant: Logistic');
        $mail->addAddress($email);

        $mail->isHTML(false);
        $mail->Subject = 'Email Verification - Hotel and Restaurant: Logistic';
        $verification_link = "http://localhost/logistic_2/verify_email.php?token=" . urlencode($token);
        $mail->Body = "Thank you for registering. Please verify your email by clicking the link below:\n\n$verification_link";

        $mail->send();
        return true;
    } catch (Exception $e) {
        echo "<div class='error'>Mailer Error: {$mail->ErrorInfo}</div>";
        return false;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $surname = trim($_POST['surname'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $license_number = trim($_POST['license_number'] ?? ''); // Driver specific field

    // Validate inputs
    if (empty($name) || empty($surname) || empty($username) || empty($email) || empty($phone) || empty($password) || empty($confirm_password)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif ($role === 'driver' && empty($license_number)) {
        $error = "License number is required for driver accounts.";
    } else {
        // Check if username or email already exists
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ? OR phone = ?");
        $check_stmt->bind_param("sss", $username, $email, $phone);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $error = "Username, email, or phone number already exists.";
            $check_stmt->close();
        } else {
            $check_stmt->close();
            // Hash the password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Generate verification token
            $token = bin2hex(random_bytes(32));
            $is_verified = 0;

            // Add verification fields to users table: email_verified (TINYINT), verify_token (VARCHAR)
            $stmt = $conn->prepare("INSERT INTO users (name, surname, username, email, phone, password, role, email_verified, verify_token) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssssis", $name, $surname, $username, $email, $phone, $hashed_password, $role, $is_verified, $token);

            if ($stmt->execute()) {
                $user_id = $conn->insert_id; // Get the newly inserted user ID

                // If the user is a driver, create a driver account
                if ($role === 'driver') {
                    $driver_stmt = $conn->prepare("INSERT INTO drivers (user_id, license_number) VALUES (?, ?)");
                    $driver_stmt->bind_param("is", $user_id, $license_number);

                    if (!$driver_stmt->execute()) {
                        $error = "Driver registration failed: " . $driver_stmt->error;
                    }
                    $driver_stmt->close();
                }

                // Send verification email
                if (send_verification_email($email, $token)) {
                    $success = "Registration successful! Please check your email to verify your account.";
                } else {
                    $error = "Registration successful, but failed to send verification email.";
                }
            } else {
                $error = "Registration failed: " . $stmt->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Sign Up | Fleet Management</title>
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

        .signup-container {
            background: #232323;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 500px;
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

        .signup-form {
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
        input[type="email"],
        input[type="password"],
        input[type="tel"] {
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

        .success {
            background: rgba(46, 204, 113, 0.1);
            border: 1px solid #2ecc71;
            color: #2ecc71;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }

        .login-link {
            text-align: center;
            margin-top: 25px;
            color: #999;
            font-size: 0.9em;
        }

        .login-link a {
            color: #ff9000;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .login-link a:hover {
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
            .signup-container {
                margin: 20px;
                padding: 30px;
            }

            h2 {
                font-size: 1.8em;
            }

            input[type="text"],
            input[type="email"],
            input[type="password"],
            input[type="tel"] {
                padding: 12px 14px 12px 40px;
            }

            button {
                padding: 14px;
            }
        }
    </style>
</head>
<body>
    <div class="signup-container">
        <h2>Create Account</h2>
        
        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="POST" class="signup-form">
            <input type="hidden" name="role" value="<?= htmlspecialchars($role) ?>">
            <div class="input-group">
                <i class="fas fa-user"></i>
                <input type="text" name="name" placeholder="First Name" required>
            </div>

            <div class="input-group">
                <i class="fas fa-user"></i>
                <input type="text" name="surname" placeholder="Last Name" required>
            </div>
            
            <div class="input-group">
                <i class="fas fa-id-card"></i>
                <input type="text" name="username" placeholder="Username" required>
            </div>
            
            <div class="input-group">
                <i class="fas fa-envelope"></i>
                <input type="email" name="email" placeholder="Email" required>
            </div>
            
            <div class="input-group">
                <i class="fas fa-phone"></i>
                <input type="tel" name="phone" placeholder="Phone Number" required>
            </div>
            
            <div class="input-group">
                <i class="fas fa-lock"></i>
                <input type="password" name="password" placeholder="Password" required>
            </div>
            
            <div class="input-group">
                <i class="fas fa-lock"></i>
                <input type="password" name="confirm_password" placeholder="Confirm Password" required>
            </div>

            <?php if ($role === 'driver'): ?>
                <div class="input-group">
                    <i class="fas fa-id-card"></i>
                    <input type="text" name="license_number" placeholder="License Number" required>
                </div>
            <?php endif; ?>
            
            <button type="submit">
                <i class="fas fa-user-plus"></i> Sign Up
            </button>
        </form>
        
        <div class="login-link">
            Already have an account? <a href="login.php">Login</a>
        </div>
        <div class="login-link" style="margin-top:15px;">
            <a href="index.html" style="color:#ff9000;text-decoration:none;font-weight:600;">
                &larr; Back to Home
            </a>
        </div>
    </div>
</body>
</html>
<?php
if (isset($stmt) && $stmt !== null) {
    $stmt->close();
}
$conn->close();
?>