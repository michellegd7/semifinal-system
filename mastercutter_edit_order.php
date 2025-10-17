<?php
session_start();
include 'database.php';

// Check if user is logged in and is a master cutter
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff' || $_SESSION['staff_role'] !== 'master cutter') {
    header('Location: staff_login.php');
    exit();
}

$staff_id = $_SESSION['staff_id'];
$staff_name = $_SESSION['user'];
$success = '';
$error = '';

// Get order_item_id from URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: staff_mastercutter_dashboard.php');
    exit();
}

$order_item_id = intval($_GET['id']);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order'])) {
    $measurement = trim($_POST['measurement']);
    $quantity = intval($_POST['quantity']);
    $price = floatval($_POST['price']);
    $status = $_POST['status'];

    // Update order_item
    $stmt = $conn->prepare("UPDATE order_item SET measurement = ?, quantity = ?, price = ?, status = ? WHERE order_item_id = ?");
    $stmt->bind_param("sidsi", $measurement, $quantity, $price, $status, $order_item_id);

    if ($stmt->execute()) {
        $success = "Order updated successfully!";

        // Also update the main order status if it's a major milestone
        $major_statuses = ['Cutting', 'Material Preparation', 'Measurement'];
        if (in_array($status, $major_statuses)) {
            $get_order_id = $conn->prepare("SELECT order_id FROM order_item WHERE order_item_id = ?");
            $get_order_id->bind_param("i", $order_item_id);
            $get_order_id->execute();
            $result = $get_order_id->get_result();
            $order_data = $result->fetch_assoc();

            if ($order_data) {
                $update_order = $conn->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
                $update_order->bind_param("si", $status, $order_data['order_id']);
                $update_order->execute();
                $update_order->close();
            }
            $get_order_id->close();
        }
    } else {
        $error = "Error updating order: " . $conn->error;
    }
    $stmt->close();
}

// Fetch order details
$query = "
SELECT 
    oi.order_item_id,
    oi.order_id,
    oi.item_type,
    oi.measurement,
    oi.quantity,
    oi.price,
    oi.status as item_status,
    o.order_date,
    o.status as order_status,
    c.customer_id,
    c.first_name,
    c.last_name,
    c.contact_number
FROM order_item oi
LEFT JOIN orders o ON oi.order_id = o.order_id
LEFT JOIN customer c ON o.customer_id = c.customer_id
WHERE oi.order_item_id = ?
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $order_item_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: staff_mastercutter_dashboard.php');
    exit();
}

$order = $result->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Order #<?php echo str_pad($order['order_id'], 4, '0', STR_PAD_LEFT); ?> - Pink Blush Tailoring</title>
    <link rel="stylesheet" href="mastercutter_edit_order.css" />

</head>

<body>
    <div class="header">
        <div class="header-left">
            <h1>Pink Blush Master Cutter Edit</h1>
        </div>
        <a href="staff_mastercutter_dashboard.php" class="back-btn">← Back to Dashboard</a>
    </div>

    <div class="container">
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <div class="card-title">
                    Edit Custom Measurement Order
                </div>
            </div>
            <div class="card-body">
                <!-- Order Information Section -->
                <div class="info-section">
                    <h3 style="margin-bottom: 15px; color: #2d3748; font-size: 16px;">Order Information</h3>
                    <div class="info-row">
                        <div class="info-item">
                            <span class="info-label">Order ID</span>
                            <span class="info-value">#<?php echo str_pad($order['order_id'], 4, '0', STR_PAD_LEFT); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Order Date</span>
                            <span class="info-value"><?php echo date('F d, Y', strtotime($order['order_date'])); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Item Type</span>
                            <span class="info-value"><?php echo htmlspecialchars($order['item_type']); ?></span>
                        </div>
                    </div>
                    <div class="info-row">
                        <div class="info-item">
                            <span class="info-label">Customer Name</span>
                            <span class="info-value"><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Contact Number</span>
                            <span class="info-value"><?php echo htmlspecialchars($order['contact_number'] ?? 'N/A'); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Edit Form -->
                <form method="POST">
                    <div class="form-group">
                        <label class="form-label required">Custom Measurements</label>
                        <textarea name="measurement" class="form-textarea" required><?php echo htmlspecialchars($order['measurement']); ?></textarea>
                        <div class="helper-text">Enter all custom measurements. Each measurement should be on a new line or separated clearly.</div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label required">Quantity</label>
                            <input type="number" name="quantity" class="form-input" value="<?php echo $order['quantity']; ?>" min="1" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label required">Price (₱)</label>
                            <input type="number" name="price" class="form-input" value="<?php echo $order['price']; ?>" min="0" step="0.01" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label required">Order Status</label>
                        <select name="status" class="form-select" required>
                            <option value="Order Confirmation" <?php echo $order['item_status'] == 'Order Confirmation' ? 'selected' : ''; ?>>Order Confirmation</option>
                            <option value="Payment Confirmation" <?php echo $order['item_status'] == 'Payment Confirmation' ? 'selected' : ''; ?>>Payment Confirmation</option>
                            <option value="Measurement" <?php echo $order['item_status'] == 'Measurement' ? 'selected' : ''; ?>>Measurement</option>
                            <option value="Material Preparation" <?php echo $order['item_status'] == 'Material Preparation' ? 'selected' : ''; ?>>Material Preparation</option>
                            <option value="Cutting" <?php echo $order['item_status'] == 'Cutting' ? 'selected' : ''; ?>>Cutting</option>
                            <option value="Sewing" <?php echo $order['item_status'] == 'Sewing' ? 'selected' : ''; ?>>Sewing</option>
                            <option value="Finishing" <?php echo $order['item_status'] == 'Finishing' ? 'selected' : ''; ?>>Finishing</option>
                            <option value="Quality Checking" <?php echo $order['item_status'] == 'Quality Checking' ? 'selected' : ''; ?>>Quality Checking</option>
                            <option value="Final Pressing / Packaging" <?php echo $order['item_status'] == 'Final Pressing / Packaging' ? 'selected' : ''; ?>>Final Pressing / Packaging</option>
                            <option value="Ready for Pickup" <?php echo $order['item_status'] == 'Ready for Pickup' ? 'selected' : ''; ?>>Ready for Pickup</option>
                            <option value="Processing" <?php echo $order['item_status'] == 'Processing' ? 'selected' : ''; ?>>Processing</option>
                            <option value="Completed" <?php echo $order['item_status'] == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                        </select>
                    </div>

                    <div class="btn-group">
                        <button type="submit" name="update_order" class="btn btn-primary">💾 Save Changes</button>
                        <a href="staff_mastercutter_dashboard.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>

</html>