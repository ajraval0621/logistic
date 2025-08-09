<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Get emergency contacts
$stmt = $conn->prepare("
    SELECT * FROM emergency_contacts 
    WHERE user_id = ? 
    ORDER BY is_primary DESC, created_at DESC
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$contacts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Emergency Contacts | Fleet Management</title>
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

        .container {
            max-width: 800px;
            margin: 0 auto;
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
            transition: all 0.3s ease;
        }

        .back-button:hover {
            background: var(--primary);
            color: var(--bg-dark);
            transform: translateX(-4px);
        }

        .add-contact {
            background: var(--primary);
            color: var(--bg-dark);
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .add-contact:hover {
            background: var(--primary-light);
            transform: translateY(-2px);
        }

        .contact-card {
            background: var(--surface);
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 1rem;
            border: 1px solid rgba(255, 144, 0, 0.1);
            transition: all 0.3s ease;
        }

        .contact-card:hover {
            transform: translateY(-4px);
            border-color: var(--primary);
            box-shadow: 0 8px 24px rgba(255, 144, 0, 0.15);
        }

        .contact-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .contact-name {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--primary);
        }

        .primary-badge {
            background: rgba(255, 144, 0, 0.1);
            color: var(--primary);
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.875rem;
        }

        .contact-details {
            display: grid;
            gap: 0.5rem;
            margin: 1rem 0;
        }

        .contact-details p {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin: 0;
        }

        .contact-details i {
            color: var(--primary);
            width: 20px;
        }

        .contact-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }

        .edit-btn, .delete-btn {
            padding: 0.5rem 1rem;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .edit-btn {
            background: transparent;
            color: var(--primary);
            border: 1px solid var(--primary);
        }

        .edit-btn:hover {
            background: var(--primary);
            color: var(--bg-dark);
        }

        .delete-btn {
            background: transparent;
            color: #ff3b30;
            border: 1px solid #ff3b30;
        }

        .delete-btn:hover {
            background: #ff3b30;
            color: var(--text-light);
        }
    </style>
</head>
<body>
    <div class="container">
        <header class="header">
            <a href="customer_dashboard.php" class="back-button">
                <i class="fas fa-arrow-left"></i>
                Back to Dashboard
            </a>
            <h1>Emergency Contacts</h1>
            <button class="add-contact" onclick="openAddModal()">
                <i class="fas fa-plus"></i> Add Contact
            </button>
        </header>

        <?php if (empty($contacts)): ?>
            <div class="empty-state">
                <i class="fas fa-user-friends"></i>
                <p>No emergency contacts added yet</p>
            </div>
        <?php else: ?>
            <?php foreach ($contacts as $contact): ?>
                <div class="contact-card">
                    <div class="contact-header">
                        <span class="contact-name">
                            <?= htmlspecialchars($contact['name']) ?>
                            <?php if ($contact['is_primary']): ?>
                                <span class="primary-badge">Primary</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="contact-details">
                        <p>
                            <i class="fas fa-phone"></i>
                            <?= htmlspecialchars($contact['phone']) ?>
                        </p>
                        <p>
                            <i class="fas fa-user-circle"></i>
                            <?= htmlspecialchars($contact['relationship']) ?>
                        </p>
                    </div>
                    <div class="contact-actions">
                        <button class="edit-btn" onclick="editContact(<?= $contact['id'] ?>)">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <?php if (!$contact['is_primary']): ?>
                            <button class="delete-btn" onclick="deleteContact(<?= $contact['id'] ?>)">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <script>
        function openAddModal() {
            // Implement add contact modal
        }

        function editContact(id) {
            // Implement edit functionality
        }

        function deleteContact(id) {
            if (confirm('Are you sure you want to delete this contact?')) {
                fetch(`delete_emergency_contact.php?id=${id}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('Failed to delete contact');
                        }
                    });
            }
        }
    </script>
</body>
</html>