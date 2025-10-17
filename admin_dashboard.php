<?php
session_name('admin');

session_start();

// Check if user is logged in
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: admin_login.php');
    exit();
}

// Get logged-in user's full name
$admin_name = $_SESSION['user'] ?? 'Admin';
$admin_initial = strtoupper(substr($admin_name, 0, 1));

include 'database.php';

// ✅ FIXED: Get recent orders with customer info AND payment data
$recent_orders = [];
$query = "SELECT o.*, c.first_name, c.last_name, c.contact_number,
          p.payment_status, p.payment_method, p.total_amount as payment_total
          FROM orders o 
          LEFT JOIN customer c ON o.customer_id = c.customer_id 
          LEFT JOIN payment p ON o.order_id = p.order_id
          ORDER BY o.order_date DESC 
          LIMIT 6";
$result = $conn->query($query);
if ($result) {
    $recent_orders = $result->fetch_all(MYSQLI_ASSOC);
}

// Get order items for each order and calculate total amount
foreach ($recent_orders as &$order) {
    $order_id = $order['order_id'];

    // Get order items with measurement (size) information
    $items_query = "SELECT oi.*, u.uniform_name AS product_name
                FROM order_item oi
                LEFT JOIN uniform_options u ON oi.item_type = u.uniform_name
                WHERE oi.order_id = ?";

    $stmt = $conn->prepare($items_query);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $items_result = $stmt->get_result();
    $order['items'] = $items_result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // ✅ FIXED: Use payment table's total_amount if available, otherwise calculate
    if (!isset($order['payment_total']) || $order['payment_total'] == 0) {
        $total_amount = 0;
        foreach ($order['items'] as $item) {
            $total_amount += ($item['price'] ?? 0) * ($item['quantity'] ?? 0);
        }
        $order['total_amount'] = $total_amount;
    } else {
        $order['total_amount'] = $order['payment_total'];
    }

    // ✅ FIXED: Payment status now comes from payment table (via JOIN)
    if (!isset($order['payment_status']) || empty($order['payment_status'])) {
        $order['payment_status'] = 'Unpaid';
    }

    // Set default payment method if not set
    if (!isset($order['payment_method']) || empty($order['payment_method'])) {
        $order['payment_method'] = 'N/A';
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="admin_dashboard.css" />
</head>

<body>
    <nav class="top-nav">
        <div class="nav-container">
            <div class="logo">
                <span>Pinkblush.</span>
            </div>

            <ul class="nav-menu">
                <li class="nav-item active">Dashboard</li>
                <li class="nav-item"><a href="admin_orders.php">Orders</a></li>
                <li class="nav-item"><a href="admin_staffmanage.php">Staff</a></li>
                <li class="nav-item"><a href="admin_customer.php">Customers</a></li>
                <li class="nav-item"><a href="admin_products.php">Products</a></li>
                <li class="nav-item"><a href="tracking.php">Tracking</a></li>
                <li class="nav-item"><a href="admin_stocks.php">Stocks</a></li>
            </ul>

            <div class="user-info">
                <a href="admin_profile.php"><?php echo htmlspecialchars($admin_name); ?></a>
                <a href="admin_logout.php">Logout</a>
                <div class="avatar"><?php echo $admin_initial; ?></div>
            </div>
        </div>
    </nav>

    <div class="main-content">
        <div class="page-header">
            <h1 class="page-title">Pink Blush Admin Dashboard</h1>
        </div>

        <div class="table-container">
            <div class="table-header">
                <h3 class="card-title">Recent Orders</h3>
                <div>
                    <a href="admin_orders.php" class="btn">View All</a>
                    <a href="admin_create_order.php" class="btn btn-primary">+ New Order</a>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Order Items</th>
                        <th>Quantity</th>
                        <th>Size</th>
                        <th>Order Date</th>
                        <th>Status</th>
                        <th>Payment</th>
                        <th>Total Amount</th>
                        <th>Due Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($recent_orders)): ?>
                        <?php foreach ($recent_orders as $order): ?>
                            <tr>
                                <td>#<?php echo str_pad($order['order_id'], 4, '0', STR_PAD_LEFT); ?></td>

                                <td class="customer-info">
                                    <?php if ($order['first_name']): ?>
                                        <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?>
                                        <small><?php echo htmlspecialchars($order['contact_number'] ?? ''); ?></small>
                                    <?php else: ?>
                                        <span style="color: #a0aec0;">No customer</span>
                                    <?php endif; ?>
                                </td>

                                <td class="order-items">
                                    <?php if (!empty($order['items'])): ?>
                                        <?php foreach ($order['items'] as $item): ?>
                                            <span class="item-badge">
                                                <?php echo htmlspecialchars($item['product_name'] ?? 'Unknown'); ?>
                                            </span>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span class="items-summary">No items</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if (!empty($order['items'])): ?>
                                        <?php foreach ($order['items'] as $item): ?>
                                            <span style="font-weight: 500;"> <?php echo $item['quantity']; ?></span>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span style="color: #a0aec0;">-</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if (!empty($order['items'])): ?>
                                        <?php foreach ($order['items'] as $item): ?>
                                            <?php if (!empty($item['measurement'])): ?>
                                                <span class="size-badge"><?php echo htmlspecialchars($item['measurement']); ?></span>
                                            <?php else: ?>
                                                <span style="color: #a0aec0; font-size: 0.75rem;">N/A</span>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span style="color: #a0aec0; font-size: 0.75rem;">-</span>
                                    <?php endif; ?>
                                </td>

                                <td><?php echo date('M d, Y', strtotime($order['order_date'])); ?></td>

                                <td>
                                    <span class="status status-<?php echo strtolower($order['status']); ?>">
                                        <?php echo htmlspecialchars($order['status']); ?>
                                    </span>
                                </td>

                                <td>
                                    <?php
                                    // Combine payment status and method with ucfirst
                                    $payment_display = htmlspecialchars(ucfirst(strtolower($order['payment_status'])));
                                    if ($order['payment_method'] && $order['payment_method'] !== 'N/A') {
                                        $payment_display .= ' - ' . htmlspecialchars(ucfirst(strtolower($order['payment_method'])));
                                    }
                                    ?>
                                    <span class="status payment-<?php echo strtolower($order['payment_status']); ?>">
                                        <?php echo $payment_display; ?>
                                    </span>
                                </td>

                                <td class="payment-info">
                                    <span class="amount">₱<?php echo number_format($order['total_amount'], 2); ?></span>
                                </td>

                                <td class="<?php echo (isset($order['due_date']) && $order['due_date'] && $order['due_date'] != '0000-00-00' && strtotime($order['due_date']) > time()) ? 'due-date safe' : 'due-date'; ?>">
                                    <?php if (isset($order['due_date']) && $order['due_date'] && $order['due_date'] != '0000-00-00'): ?>
                                        <?php echo date('M d, Y', strtotime($order['due_date'])); ?>
                                    <?php else: ?>
                                        <span style="color: #a0aec0;">Not set</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <a href="admin_edit_order.php?id=<?php echo $order['order_id']; ?>" class="btn">Edit</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="11" style="text-align: center; color: #718096; font-style: italic; padding: 2rem;">No orders found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>

</html>