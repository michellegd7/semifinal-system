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

// Fetch uniform products
$products = [];
$sql = "SELECT * FROM uniform_options ORDER BY id DESC";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
} else {
    // If query fails or no results, keep $products as empty array
    if (!$result) {
        error_log("Database query error: " . $conn->error);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Uniform Products</title>
    <link rel="stylesheet" href="admin_products.css" />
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
                <li class="nav-item"><a href="admin_orders.php">Orders</a></li>
                <li class="nav-item"><a href="admin_staffmanage.php">Staff</a></li>
                <li class="nav-item"><a href="admin_customer.php">Customers</a></li>
                <li class="nav-item active">Products</li>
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
            <h1 class="page-title">Uniform Products</h1>
        </div>

        <!-- Alert Messages -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <span class="alert-icon">✓</span>
                <span><?php echo htmlspecialchars($_SESSION['success_message']); ?></span>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-error">
                <span class="alert-icon">✕</span>
                <span><?php echo htmlspecialchars($_SESSION['error_message']); ?></span>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <div class="table-container">
            <div class="table-header">
                <h3 class="card-title">All Uniforms</h3>
                <a href="admin_add_products.php" class="btn btn-primary">+ Add Product</a>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>School</th>
                        <th>Type</th>
                        <th>Name</th>
                        <th>Sizes</th>
                        <th>Customizable</th>
                        <th>Size Prices</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 2rem; color: #718096;">
                                No products found. Click "Add Product" to create one.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td>#<?= str_pad($product['id'], 3, '0', STR_PAD_LEFT) ?></td>
                                <td><?= htmlspecialchars($product['school_id']) ?></td>
                                <td><?= htmlspecialchars($product['uniform_type']) ?></td>
                                <td class="garment-type"><?= htmlspecialchars($product['uniform_name']) ?></td>
                                <td><?= htmlspecialchars($product['available_sizes']) ?></td>
                                <td>
                                    <span class="status <?= $product['customizable'] ? 'status-fitting' : 'status-cutting' ?>">
                                        <?= $product['customizable'] ? 'Yes' : 'No' ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="price-display">
                                        <div class="size-price-row">
                                            <span class="size-label">XS:</span>
                                            <span class="price-value">₱<?= number_format($product['price_xs'], 2) ?></span>
                                        </div>
                                        <div class="size-price-row">
                                            <span class="size-label">S:</span>
                                            <span class="price-value">₱<?= number_format($product['price_s'], 2) ?></span>
                                        </div>
                                        <div class="size-price-row">
                                            <span class="size-label">M:</span>
                                            <span class="price-value">₱<?= number_format($product['price_m'], 2) ?></span>
                                        </div>
                                        <div class="size-price-row">
                                            <span class="size-label">L:</span>
                                            <span class="price-value">₱<?= number_format($product['price_l'], 2) ?></span>
                                        </div>
                                        <div class="size-price-row">
                                            <span class="size-label">XL:</span>
                                            <span class="price-value">₱<?= number_format($product['price_xl'], 2) ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td style="vertical-align: middle;">
                                    <div class="action-buttons">
                                        <a href="admin_product_edit.php?id=<?= $product['id'] ?>" class="btn btn-sm btn-primary">Edit</a>
                                        <a href="admin_product_delete.php?id=<?= $product['id'] ?>" class="btn btn-sm btn-danger">Delete</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>

</html>