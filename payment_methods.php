<?php

session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Get payment methods
$stmt = $conn->prepare("
    SELECT * FROM payment_methods 
    WHERE user_id = ? 
    ORDER BY is_default DESC, created_at DESC
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$payment_methods = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Methods | Fleet Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #ff9000;
            --primary-light: #ffb347;
            --bg-dark: #121212;
            --surface: #1e1e1e;
            --text-light: #ffffff;
        }

        body {
            background: var(--bg-dark);
            color: var(--text-light);
            font-family: 'Inter', sans-serif;
            margin: 0;
            min-height: 100vh;
        }

        .payments-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 2rem;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .add-method-btn {
            background: var(--primary);
            color: var(--bg-dark);
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .payment-card {
            background: var(--surface);
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid rgba(255, 144, 0, 0.1);
            transition: all 0.3s ease;
        }

        .payment-card:hover {
            transform: translateY(-2px);
            border-color: var(--primary);
            box-shadow: 0 8px 24px rgba(255, 144, 0, 0.15);
        }

        .payment-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .payment-icon {
            font-size: 1.5rem;
            color: var(--primary);
            width: 40px;
            text-align: center;
        }

        .payment-details h3 {
            margin: 0 0 0.25rem 0;
        }

        .payment-details p {
            margin: 0;
            color: var(--text-muted);
        }

        .payment-actions {
            display: flex;
            gap: 1rem;
        }

        .edit-btn, .delete-btn {
            background: transparent;
            border: 1px solid var(--primary);
            color: var(--primary);
            padding: 0.5rem 1rem;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .edit-btn:hover {
            background: var(--primary);
            color: var(--bg-dark);
        }

        .delete-btn {
            border-color: #ff3b30;
            color: #ff3b30;
        }

        .delete-btn:hover {
            background: #ff3b30;
            color: var(--text-light);
        }

        .default-badge {
            background: rgba(255, 144, 0, 0.1);
            color: var(--primary);
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.875rem;
            margin-left: 1rem;
        }

        /* Modal CSS */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 1000;
        }

        .modal-content {
            background: var(--surface);
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
            margin: 50px auto;
            padding: 2rem;
            position: relative;
            border: 1px solid rgba(255, 144, 0, 0.1);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255, 144, 0, 0.1);
        }

        .modal-header h2 {
            margin: 0;
            color: var(--primary);
        }

        .close-modal {
            background: none;
            border: none;
            color: var(--text-light);
            font-size: 1.5rem;
            cursor: pointer;
            padding: 0;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-muted);
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 0.75rem;
            border-radius: 8px;
            border: 1px solid rgba(255, 144, 0, 0.2);
            background: var(--bg-dark);
            color: var(--text-light);
            font-size: 1rem;
        }

        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: var(--primary);
        }

        .submit-btn {
            width: 100%;
            padding: 1rem;
            background: var(--primary);
            color: var(--bg-dark);
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .submit-btn:hover {
            background: var(--primary-light);
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="payments-container">
        <header class="header">
            <a href="customer_dashboard.php" class="back-button">
                <i class="fas fa-arrow-left"></i>
                Back to Dashboard
            </a>
            <h1>Payment Methods</h1>
            <button class="add-method-btn" onclick="openAddPaymentModal()">
                <i class="fas fa-plus"></i> Add New
            </button>
        </header>

        <?php if (empty($payment_methods)): ?>
            <div class="empty-state">
                <i class="fas fa-credit-card"></i>
                <p>No payment methods added yet</p>
            </div>
        <?php else: ?>
            <?php foreach ($payment_methods as $method): ?>
                <div class="payment-card">
                    <div class="payment-info">
                        <div class="payment-icon">
                            <i class="fas fa-<?= $method['type'] === 'card' ? 'credit-card' : 'wallet' ?>"></i>
                        </div>
                        <div class="payment-details">
                            <h3>
                                <?= htmlspecialchars($method['name']) ?>
                                <?php if ($method['is_default']): ?>
                                    <span class="default-badge">Default</span>
                                <?php endif; ?>
                            </h3>
                            <p><?= $method['type'] === 'card' ? '****' . substr($method['details'], -4) : htmlspecialchars($method['details']) ?></p>
                        </div>
                    </div>
                    <div class="payment-actions">
                        <button class="edit-btn" onclick="editPaymentMethod(<?= $method['id'] ?>)">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <?php if (!$method['is_default']): ?>
                            <button class="delete-btn" onclick="deletePaymentMethod(<?= $method['id'] ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Add this before </body> -->
    <div id="addPaymentModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Add Payment Method</h2>
                <button class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            <form id="addPaymentForm" onsubmit="return submitPaymentMethod(event)">
                <div class="form-group">
                    <label for="type">Payment Type</label>
                    <select id="type" name="type" required>
                        <option value="card">Credit/Debit Card</option>
                        <option value="wallet">E-Wallet</option>
                        <option value="bank">Bank Account</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="name">Name on Payment Method</label>
                    <input type="text" id="name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="details" id="detailsLabel">Card Number</label>
                    <input type="text" id="details" name="details" required>
                </div>
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="is_default"> Set as default payment method
                    </label>
                </div>
                <button type="submit" class="submit-btn">Add Payment Method</button>
            </form>
        </div>
    </div>

    <script>
        function openAddPaymentModal() {
            document.getElementById('addPaymentModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('addPaymentModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target == document.getElementById('addPaymentModal')) {
                closeModal();
            }
        }

        // Update details label based on payment type
        document.getElementById('type').addEventListener('change', function(e) {
            const detailsLabel = document.getElementById('detailsLabel');
            switch(e.target.value) {
                case 'card':
                    detailsLabel.textContent = 'Card Number';
                    break;
                case 'wallet':
                    detailsLabel.textContent = 'E-Wallet Address';
                    break;
                case 'bank':
                    detailsLabel.textContent = 'Account Number';
                    break;
            }
        });

        function editPaymentMethod(id) {
            // Find the payment method from the PHP-rendered array
            const method = <?=
                json_encode(array_column($payment_methods, null, 'id'))
            ?>[id];

            if (!method) {
                alert('Payment method not found.');
                return;
            }

            openAddPaymentModal();
            document.getElementById('type').value = method.type;
            document.getElementById('name').value = method.name;
            document.getElementById('details').value = method.details;
            document.getElementById('detailsLabel').textContent =
                method.type === 'card' ? 'Card Number' :
                method.type === 'wallet' ? 'E-Wallet Address' :
                'Account Number';
            document.querySelector('#addPaymentForm [name="is_default"]').checked = !!method.is_default;

            // Store the method id for update
            document.getElementById('addPaymentForm').setAttribute('data-edit-id', id);
            document.querySelector('.modal-header h2').textContent = 'Edit Payment Method';
            document.querySelector('.submit-btn').textContent = 'Update Payment Method';
        }

        function submitPaymentMethod(event) {
            event.preventDefault();
            const form = event.target;
            const formData = new FormData(form);
            let url = 'add_payment_method.php';
            // If editing, send to update endpoint
            const editId = form.getAttribute('data-edit-id');
            if (editId) {
                formData.append('id', editId);
                url = 'add_payment_method.php'; // Use same PHP file, check for 'id' in backend
            }
            fetch(url, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Failed to save payment method: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to save payment method');
            });
            return false;
        }

        function deletePaymentMethod(id) {
            if (confirm('Are you sure you want to remove this payment method?')) {
                fetch('add_payment_method.php', {
                    method: 'POST',
                    body: new URLSearchParams({ delete_id: id })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Failed to delete payment method');
                    }
                });
            }
        }
    </script>
</body>
</html>