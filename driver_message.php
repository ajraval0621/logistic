<?php
session_start();
require_once 'config.php';

// Role verification
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'driver') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $recipient_id = $_POST['recipient_id'];
    $message_content = $_POST['message_content'];
    $delivery_type = $_POST['delivery_type'] ?? 'logistics';

    $stmt = $conn->prepare("INSERT INTO messages (sender_id, recipient_id, message, delivery_type, created_at) VALUES (?, ?, ?, ?, NOW())");
    $stmt->bind_param("iiss", $_SESSION['user_id'], $recipient_id, $message_content, $delivery_type);

    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => $stmt->error]);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_message'])) {
    $message_id = $_POST['message_id'];

    $stmt = $conn->prepare("DELETE FROM messages WHERE id = ? AND (sender_id = ? OR recipient_id = ?)");
    $stmt->bind_param("iii", $message_id, $_SESSION['user_id'], $_SESSION['user_id']);

    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => $stmt->error]);
    }
    exit;
}

// Get messages for the driver
$stmt = $conn->prepare("SELECT
    m.id,
    m.message,
    m.created_at,
    m.delivery_type,
    CASE
        WHEN m.sender_id = ? THEN 'You'
        ELSE (SELECT name FROM users WHERE id = m.sender_id)
    END AS sender_name
FROM messages m
WHERE m.sender_id = ? OR m.recipient_id = ?
ORDER BY m.created_at DESC");

$stmt->bind_param("iii", $_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id']);
$stmt->execute();
$messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages | Restaurant & Hotel Logistics</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #181818 60%, #232323 100%);
            color: #fff;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            margin: 0;
            padding: 0;
        }
        .messages-container {
            max-width: 480px;
            margin: 40px auto;
            background: #232323;
            border-radius: 14px;
            box-shadow: 0 2px 16px #000a;
            padding: 32px 18px 24px 18px;
            box-sizing: border-box;
            overflow: hidden;
        }
        h1 {
            color: #ff9000;
            text-align: center;
            margin-bottom: 24px;
            font-size: 1.6em;
            letter-spacing: 1px;
        }
        .message-list {
            margin-bottom: 32px;
        }
        .message {
            background: #232323;
            border-left: 5px solid #ff9000;
            border-radius: 10px;
            margin-bottom: 16px;
            padding: 16px 14px 10px 14px;
            box-shadow: 0 1px 8px #0003;
            position: relative;
            transition: box-shadow 0.2s;
            box-sizing: border-box;
            overflow-wrap: break-word;
            word-break: break-word;
        }
        .message:hover {
            box-shadow: 0 4px 18px #ff900033;
        }
        .message p {
            margin: 0 0 6px 0;
            font-size: 1.05em;
        }
        .message small {
            color: #aaa;
            font-size: 0.93em;
        }
        .message button {
            position: absolute;
            top: 12px;
            right: 14px;
            background: #ff3b30;
            color: #fff;
            border: none;
            border-radius: 6px;
            padding: 4px 12px;
            font-size: 0.95em;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }
        .message button:hover {
            background: #ff9000;
            color: #181818;
        }
        .send-message {
            background: #181818;
            border-radius: 10px;
            padding: 18px 14px 14px 14px;
            box-shadow: 0 1px 8px #0003;
            box-sizing: border-box;
        }
        .send-message h2 {
            color: #ff9000;
            margin-bottom: 12px;
            font-size: 1.15em;
        }
        .send-message input[type="text"],
        .send-message textarea,
        .send-message select {
            width: 100%;
            box-sizing: border-box;
            padding: 10px 12px;
            border-radius: 6px;
            border: 1px solid #444;
            background: #232323;
            color: #fff;
            font-size: 1em;
            margin-bottom: 10px;
            transition: border 0.2s;
            outline: none;
            resize: none;
            display: block;
        }
        .send-message input[type="text"]:focus,
        .send-message textarea:focus,
        .send-message select:focus {
            border-color: #ff9000;
        }
        .send-message button {
            background: #ff9000;
            color: #181818;
            border: none;
            border-radius: 6px;
            padding: 8px 18px;
            font-weight: 700;
            font-size: 1em;
            cursor: pointer;
            transition: background 0.2s;
            letter-spacing: 1px;
            width: 100%;
            box-sizing: border-box;
        }
        .send-message button:hover {
            background: #ffb84d;
            color: #181818;
        }
        .button-link {
            background: #ff9000;
            color: #181818;
            border: none;
            border-radius: 6px;
            padding: 8px 18px;
            font-weight: 700;
            font-size: 1em;
            cursor: pointer;
            transition: background 0.2s;
            letter-spacing: 1px;
            margin-bottom: 18px;
            text-decoration: none;
            display: inline-block;
        }
        .button-link:hover {
            background: #ffb84d;
            color: #181818;
        }
        @media (max-width: 600px) {
            .messages-container {
                padding: 12px 2px;
                margin: 10px;
            }
            h1 {
                font-size: 1.2em;
            }
            .send-message button, .button-link {
                font-size: 0.98em;
                padding: 8px 8px;
            }
        }
    </style>
</head>
<body>
    <div class="messages-container">
        <a href="driver_dashboard.php" class="button-link" style="margin-bottom:18px;display:inline-block;">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        <h1><i class="fas fa-envelope"></i> Delivery Coordination Chat</h1>
        <div style="color:#aaa; margin-bottom:18px; font-size:1.05em;">
            Use this chat to coordinate with <b>restaurants</b> and <b>hotels</b> regarding your delivery assignments.
        </div>
        <div class="message-list">
            <?php if (empty($messages)): ?>
                <p style="color:#ff9000;text-align:center;">No messages found.</p>
            <?php else: ?>
                <?php foreach ($messages as $message): ?>
                    <div class="message">
                        <?php if ($message['delivery_type'] === 'restaurant'): ?>
                            <i class="fas fa-utensils" style="color:#ff9000"></i>
                        <?php elseif ($message['delivery_type'] === 'hotel'): ?>
                            <i class="fas fa-hotel" style="color:#ff9000"></i>
                        <?php else: ?>
                            <i class="fas fa-truck" style="color:#ff9000"></i>
                        <?php endif; ?>
                        <strong><?= htmlspecialchars($message['sender_name']) ?>:</strong>
                        <?= htmlspecialchars($message['message']) ?>
                        <br>
                        <small><?= htmlspecialchars($message['created_at']) ?></small>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div class="send-message">
            <h2><i class="fas fa-paper-plane"></i> Send a New Message</h2>
            <input type="text" id="recipient_id" placeholder="Recipient ID" required>
            <select id="delivery_type" required>
                <option value="logistics">General/Logistics</option>
                <option value="restaurant">Restaurant</option>
                <option value="hotel">Hotel</option>
            </select>
            <textarea id="message_content" placeholder="Type your message here..." required rows="3"></textarea>
            <button id="send_message_btn"><i class="fas fa-paper-plane"></i> Send</button>
        </div>
    </div>

    <script>
        document.getElementById('send_message_btn').addEventListener('click', function() {
            var recipientId = document.getElementById('recipient_id').value;
            var messageContent = document.getElementById('message_content').value;
            var deliveryType = document.getElementById('delivery_type').value;

            var formData = new FormData();
            formData.append('send_message', true);
            formData.append('recipient_id', recipientId);
            formData.append('message_content', messageContent);
            formData.append('delivery_type', deliveryType);

            fetch('driver_message.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Message sent successfully!');
                    location.reload(); // Refresh to show the new message
                } else {
                    alert('Failed to send message: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error sending message:', error);
            });
        });
    </script>
</body>
</html>