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

// Fetch all orders with customer info, order items, and payment details
// Orders are sorted by most recent first (order_date DESC)
$query = "SELECT 
    o.order_id,
    o.customer_id,
    o.order_date,
    o.due_date,
    o.status,
    o.school_id,
    c.first_name,
    c.last_name,
    c.contact_number,
    GROUP_CONCAT(DISTINCT oi.item_type SEPARATOR ', ') as order_items,
    SUM(oi.quantity) as total_quantity,
    GROUP_CONCAT(DISTINCT oi.measurement SEPARATOR ', ') as sizes,
    p.payment_status,
    p.total_amount,
    p.downpayment,
    p.balance
FROM orders o 
LEFT JOIN customer c ON o.customer_id = c.customer_id 
LEFT JOIN order_item oi ON o.order_id = oi.order_id
LEFT JOIN payment p ON o.order_id = p.order_id
GROUP BY o.order_id
ORDER BY o.order_date DESC, o.order_id DESC";

$result = mysqli_query($conn, $query);
$orders = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Orders</title>
    <link rel="stylesheet" href="admin_orders.css" />
</head>

<body>
    <!-- Top Navigation -->
    <nav class="top-nav">
        <div class="nav-container">
            <div class="logo">
                <span>Pinkblush.</span>
            </div>
            <ul class="nav-menu">
                <li class="nav-item"><a href="admin_dashboard.php">Dashboard</a></li>
                <li class="nav-item active"><a href="admin_orders.php">Orders</a></li>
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

    <!-- Main Content -->
    <div class="main-content">
        <div class="page-header">
            <h1 class="page-title">Customer Orders</h1>
        </div>

        <?php if (!empty($orders)): ?>
            <div class="table-container">
                <div class="table-header">
                    <h3 class="table-title">Orders List</h3>
                    <p class="table-subtitle">Click edit to update order details</p>
                </div>

                <table class="orders-table">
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
                        <?php foreach ($orders as $order):
                            // Calculate days until due date
                            $dueDate = $order['due_date'];
                            $dueDateClass = '';
                            $dueDateText = 'Not set';

                            if ($dueDate && $dueDate != '0000-00-00') {
                                $today = new DateTime();
                                $due = new DateTime($dueDate);
                                $diff = $today->diff($due);
                                $daysUntil = (int)$diff->format('%R%a');

                                if ($daysUntil < 0) {
                                    $dueDateClass = 'urgent';
                                    $dueDateText = 'Overdue';
                                } elseif ($daysUntil <= 3) {
                                    $dueDateClass = 'soon';
                                    $dueDateText = date('M j, Y', strtotime($dueDate));
                                } else {
                                    $dueDateText = date('M j, Y', strtotime($dueDate));
                                }
                            }
                        ?>
                            <tr>
                                <td><strong>#<?= str_pad($order['order_id'], 4, '0', STR_PAD_LEFT) ?></strong></td>

                                <td>
                                    <span class="customer-name"><?= htmlspecialchars($order['first_name'] . ' ' . $order['last_name']) ?></span>
                                    <span class="customer-contact"><?= htmlspecialchars($order['contact_number'] ?? '') ?></span>
                                </td>

                                <td>
                                    <span class="order-items"><?= htmlspecialchars($order['order_items'] ?? '—') ?></span>
                                </td>

                                <td><?= htmlspecialchars($order['total_quantity'] ?? 0) ?></td>

                                <td><?= htmlspecialchars($order['sizes'] ?? '—') ?></td>

                                <td><?= date('M j, Y', strtotime($order['order_date'])) ?></td>

                                <td>
                                    <span class="status-badge status-<?= strtolower(str_replace(' ', '_', $order['status'])) ?>">
                                        <?= htmlspecialchars($order['status']) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="status-badge payment-<?= strtolower($order['payment_status'] ?? 'unpaid') ?>">
                                        <?= htmlspecialchars($order['payment_status'] ?? 'Unpaid') ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="amount">₱<?= number_format($order['total_amount'] ?? 0, 2) ?></span>
                                </td>

                                <td>
                                    <span class="due-date <?= $dueDateClass ?>">
                                        <?= $dueDateText ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="action-buttons">
                                        <a href="admin_edit_order.php?id=<?= $order['order_id'] ?>" class="btn btn-primary">Edit</a>
                                        <form action="admin_delete_order.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this order?');">
                                            <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
                                            <button type="submit" class="btn btn-danger">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="table-container">
                <div class="empty-state">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
                    </svg>
                    <h3>No orders found</h3>
                    <p>There are no orders in the system yet.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>