<?php
// Database connection
$conn = new mysqli("localhost", "root", "", "pink_blush_tailoring");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$tracking_data = [];
$error_message = "";
$success_message = "";
$search_performed = false;

// Check for newly placed orders without tracking and create initial tracking entries
$new_orders_sql = "SELECT DISTINCT oi.order_item_id, o.order_id, o.status
                   FROM order_item oi
                   JOIN orders o ON oi.order_id = o.order_id
                   WHERE NOT EXISTS (
                       SELECT 1 FROM tracking t WHERE t.order_item_id = oi.order_item_id
                   )";

$new_orders_result = $conn->query($new_orders_sql);

if ($new_orders_result && $new_orders_result->num_rows > 0) {
    while ($new_order = $new_orders_result->fetch_assoc()) {
        // Determine initial stage based on order status
        $initial_stage = "Order Placed";

        if (stripos($new_order['status'], 'payment') !== false) {
            $initial_stage = "Payment Confirmation";
        } elseif (stripos($new_order['status'], 'confirmation') !== false) {
            $initial_stage = "Order Confirmation";
        } elseif (stripos($new_order['status'], 'preparation') !== false) {
            $initial_stage = "Material Preparation";
        } elseif (stripos($new_order['status'], 'finishing') !== false) {
            $initial_stage = "Finishing";
        } elseif (stripos($new_order['status'], 'completed') !== false) {
            $initial_stage = "Completed";
        }

        // Insert initial tracking record
        $insert_sql = "INSERT INTO tracking (order_item_id, stage, update_date, staff_id) 
                       VALUES (?, ?, NOW(), NULL)";

        $stmt = $conn->prepare($insert_sql);
        $stmt->bind_param("is", $new_order['order_item_id'], $initial_stage);
        $stmt->execute();
        $stmt->close();
    }
}

// Handle tracking search for specific order
if (isset($_GET['order_id']) && !empty($_GET['order_id'])) {
    $search_performed = true;
    $order_id = $conn->real_escape_string($_GET['order_id']);

    $sql = "SELECT 
                t.tracking_id,
                t.stage,
                t.update_date,
                t.staff_id,
                o.order_id,
                o.order_date,
                o.status,
                o.due_date,
                CONCAT(c.first_name, ' ', c.last_name) as customer_name,
                c.contact_number,
                oi.order_item_id,
                oi.item_type,
                oi.quantity,
                oi.measurement,
                s.full_name as staff_name
            FROM tracking t
            JOIN order_item oi ON t.order_item_id = oi.order_item_id
            JOIN orders o ON oi.order_id = o.order_id
            JOIN customer c ON o.customer_id = c.customer_id
            LEFT JOIN staff s ON t.staff_id = s.staff_id
            WHERE o.order_id = '$order_id'
            ORDER BY t.update_date DESC";

    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $tracking_data[] = $row;
        }
    } else {
        $error_message = "No tracking found for Order ID: $order_id";
    }
}

// Handle staff assignment to order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_staff'])) {
    $order_id = $conn->real_escape_string($_POST['order_id']);
    $assigned_staff_id = intval($_POST['assigned_staff_id']);

    if ($assigned_staff_id > 0) {
        // Get all order items for this order
        $items_sql = "SELECT order_item_id FROM order_item WHERE order_id = '$order_id'";
        $items_result = $conn->query($items_sql);

        if ($items_result && $items_result->num_rows > 0) {
            $updated_count = 0;

            while ($item = $items_result->fetch_assoc()) {
                // Update the most recent tracking entry for each order item to assign staff
                $update_sql = "UPDATE tracking 
                              SET staff_id = ? 
                              WHERE order_item_id = ? 
                              AND tracking_id = (
                                  SELECT * FROM (
                                      SELECT tracking_id 
                                      FROM tracking 
                                      WHERE order_item_id = ? 
                                      ORDER BY update_date DESC 
                                      LIMIT 1
                                  ) as temp
                              )";

                $stmt = $conn->prepare($update_sql);
                $stmt->bind_param("iii", $assigned_staff_id, $item['order_item_id'], $item['order_item_id']);

                if ($stmt->execute()) {
                    $updated_count++;
                }
                $stmt->close();
            }

            $success_message = "Staff assigned successfully to $updated_count order item(s)!";

            // Redirect to refresh the page with the order ID
            header("Location: ?order_id=$order_id&success=assigned");
            exit();
        } else {
            $error_message = "Order not found or has no items.";
        }
    } else {
        $error_message = "Please select a staff member to assign.";
    }
}

// Handle manual tracking update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_tracking'])) {
    $order_id = $conn->real_escape_string($_POST['order_id']);
    $stage = $conn->real_escape_string($_POST['stage']);
    $staff_id = !empty($_POST['staff_id']) ? intval($_POST['staff_id']) : null;

    // Get all order items for this order
    $items_sql = "SELECT order_item_id FROM order_item WHERE order_id = '$order_id'";
    $items_result = $conn->query($items_sql);

    if ($items_result && $items_result->num_rows > 0) {
        while ($item = $items_result->fetch_assoc()) {
            if ($staff_id) {
                $insert_tracking = "INSERT INTO tracking (order_item_id, stage, update_date, staff_id) 
                                   VALUES (?, ?, NOW(), ?)";
                $stmt = $conn->prepare($insert_tracking);
                $stmt->bind_param("isi", $item['order_item_id'], $stage, $staff_id);
            } else {
                $insert_tracking = "INSERT INTO tracking (order_item_id, stage, update_date, staff_id) 
                                   VALUES (?, ?, NOW(), NULL)";
                $stmt = $conn->prepare($insert_tracking);
                $stmt->bind_param("is", $item['order_item_id'], $stage);
            }
            $stmt->execute();
            $stmt->close();
        }

        // Update order status if stage is completed
        if (stripos($stage, 'completed') !== false || stripos($stage, 'ready') !== false) {
            $update_order = "UPDATE orders SET status = 'Completed' WHERE order_id = '$order_id'";
            $conn->query($update_order);
        }

        $success_message = "Tracking updated successfully!";

        // Redirect to refresh the page with the order ID
        header("Location: ?order_id=$order_id&success=1");
        exit();
    } else {
        $error_message = "Order not found or has no items.";
    }
}

// Get all staff members for dropdown
$staff_sql = "SELECT staff_id, full_name FROM staff ORDER BY full_name ASC";
$staff_result = $conn->query($staff_sql);
$staff_list = [];
if ($staff_result && $staff_result->num_rows > 0) {
    while ($staff = $staff_result->fetch_assoc()) {
        $staff_list[] = $staff;
    }
}

// Show success message if redirected
if (isset($_GET['success'])) {
    if ($_GET['success'] == 'assigned') {
        $success_message = "Staff assigned successfully!";
    } elseif ($_GET['success'] == 1) {
        $success_message = "Tracking updated successfully!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Tracking - Pink Blush</title>
    <link rel="stylesheet" href="admin_dashboard.css" />
    <link rel="stylesheet" href="tracking.css" />
</head>

<body>
    <nav class="top-nav">
        <div class="nav-container">
            <div class="logo">
                <span>Pinkblush.</span>
            </div>

            <ul class="nav-menu">
                <li class="nav-item"><a href="admin_dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a href="admin_orders.php">Orders</a></li>
                <li class="nav-item"><a href="admin_staffmanage.php">Staff</a></li>
                <li class="nav-item"><a href="admin_customer.php">Customers</a></li>
                <li class="nav-item"><a href="admin_products.php">Products</a></li>
                <li class="nav-item active">Tracking</li>
                <li class="nav-item"><a href="admin_stocks.php">Stocks</a></li>
            </ul>

            <div class="user-info">
                <a href="admin_profile.php">Admin</a>
                <a href="admin_logout.php">Logout</a>
                <div class="avatar">A</div>
            </div>
        </div>
    </nav>

    <div class="main-content">
        <div class="page-header">
            <h1 class="page-title">Order Tracking</h1>
        </div>

        <div class="search-container">
            <form method="GET" class="search-form">
                <input type="text" name="order_id" class="search-input"
                    placeholder="Enter Order ID to view detailed tracking"
                    value="<?php echo isset($_GET['order_id']) ? htmlspecialchars($_GET['order_id']) : ''; ?>">
                <button type="submit" class="search-btn">Track Order</button>
                <?php if ($search_performed): ?>
                    <a href="?" class="clear-btn">Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <?php if ($success_message): ?>
            <div class="success-alert"><?php echo $success_message; ?></div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="alert"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <?php if (!empty($tracking_data)):
            $order = $tracking_data[0];
            // Check if any tracking entry has a staff assigned
            $has_staff_assigned = false;
            $assigned_staff_name = null;
            foreach ($tracking_data as $track) {
                if (!empty($track['staff_id'])) {
                    $has_staff_assigned = true;
                    $assigned_staff_name = $track['staff_name'];
                    break;
                }
            }
        ?>
            <div class="tracking-card">
                <div class="card-header">
                    <h2>Order #<?php echo str_pad($order['order_id'], 4, '0', STR_PAD_LEFT); ?></h2>
                    <div class="order-info">
                        <div class="info-item">
                            <div class="info-label">Customer</div>
                            <div class="info-value"><?php echo htmlspecialchars($order['customer_name']); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Contact</div>
                            <div class="info-value"><?php echo htmlspecialchars($order['contact_number']); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Order Date</div>
                            <div class="info-value"><?php echo date('M d, Y', strtotime($order['order_date'])); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Due Date</div>
                            <div class="info-value">
                                <?php
                                if ($order['due_date'] && $order['due_date'] != '0000-00-00') {
                                    echo date('M d, Y', strtotime($order['due_date']));
                                } else {
                                    echo 'Not set';
                                }
                                ?>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Status</div>
                            <div class="info-value">
                                <span class="status-badge">
                                    <?php echo htmlspecialchars($order['status']); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <!-- Staff Assignment Section -->
                    <div class="assign-staff-section">
                        <h4>Staff Assignment</h4>

                        <?php if ($has_staff_assigned): ?>
                            <div class="current-assignment">
                                <strong>Currently Assigned To: <?php echo htmlspecialchars($assigned_staff_name); ?></strong>
                            </div>
                        <?php else: ?>
                            <p>No staff assigned yet. Assign a staff member so they can track this order in their dashboard.</p>
                        <?php endif; ?>

                        <form method="POST">
                            <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">

                            <div class="form-group">
                                <label class="form-label"><?php echo $has_staff_assigned ? 'Reassign Staff' : 'Assign Staff'; ?></label>
                                <select name="assigned_staff_id" class="form-select" required>
                                    <option value="">Select Staff Member</option>
                                    <?php foreach ($staff_list as $staff): ?>
                                        <option value="<?php echo $staff['staff_id']; ?>">
                                            <?php echo htmlspecialchars($staff['full_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-actions">
                                <button type="submit" name="assign_staff" class="btn-warning">
                                    <?php echo $has_staff_assigned ? 'Reassign Staff' : 'Assign Staff'; ?>
                                </button>
                            </div>
                        </form>
                    </div>

                    <h3>Tracking Progress</h3>
                    <div class="timeline">
                        <?php foreach ($tracking_data as $track): ?>
                            <div class="timeline-item">
                                <div class="timeline-content">
                                    <div class="stage-name"><?php echo htmlspecialchars($track['stage']); ?></div>
                                    <div class="timeline-meta">
                                        <span class="meta-item">
                                            <?php echo date('M d, Y - h:i A', strtotime($track['update_date'])); ?>
                                        </span>
                                        <?php if ($track['staff_name']): ?>
                                            <span class="meta-item">
                                                <?php echo htmlspecialchars($track['staff_name']); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($track['item_type']): ?>
                                        <span class="item-badge">
                                            <?php echo htmlspecialchars($track['item_type']); ?>
                                            <?php if ($track['measurement']): ?>
                                                (<?php echo htmlspecialchars($track['measurement']); ?>)
                                            <?php endif; ?>
                                            × <?php echo $track['quantity']; ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!$search_performed): ?>
            <div class="tracking-card">
                <div class="empty-state">
                    <div class="empty-state-text">Enter an Order ID to view tracking details</div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>
<?php $conn->close(); ?>