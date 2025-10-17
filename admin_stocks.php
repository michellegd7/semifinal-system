<?php
session_name('admin');

session_start();
include 'database.php';

// Check if user is logged in as admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: admin_login.php');
    exit();
}

// Get logged-in user's full name
$admin_name = $_SESSION['user'] ?? 'Admin';
$admin_initial = strtoupper(substr($admin_name, 0, 1));

$success = '';
$error = '';

// Handle stock update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {
    $uniform_id = $_POST['uniform_id'];
    $stock_xs = intval($_POST['stock_xs']);
    $stock_s = intval($_POST['stock_s']);
    $stock_m = intval($_POST['stock_m']);
    $stock_l = intval($_POST['stock_l']);
    $stock_xl = intval($_POST['stock_xl']);

    $stmt = $conn->prepare("UPDATE uniform_options SET stock_xs = ?, stock_s = ?, stock_m = ?, stock_l = ?, stock_xl = ? WHERE id = ?");
    $stmt->bind_param("iiiiii", $stock_xs, $stock_s, $stock_m, $stock_l, $stock_xl, $uniform_id);

    if ($stmt->execute()) {
        $success = "Stock updated successfully!";
    } else {
        $error = "Error updating stock.";
    }
    $stmt->close();
}

// Get all uniforms with stock info
$uniforms_query = "SELECT * FROM uniform_options ORDER BY school_id, uniform_type, uniform_name";
$uniforms = $conn->query($uniforms_query);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Management</title>
    <link rel="stylesheet" href="admin_stocks.css" />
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
                <li class="nav-item"><a href="admin_products.php">Products</a></li>
                <li class="nav-item"><a href="tracking.php">Tracking</a></li>
                <li class="nav-item active">Stocks</li>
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
            <h1 class="page-title">Stock Management</h1>
        </div>

        <!-- Alert Messages -->
        <?php if ($success): ?>
            <div class="alert alert-success">
                <span><?php echo htmlspecialchars($success); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <span>✕</span>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <!-- Stock Table -->
        <div class="table-container">
            <div class="table-header">
                <h3 class="card-title">Uniform Inventory</h3>
            </div>

            <?php if ($uniforms->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>School</th>
                            <th>Type</th>
                            <th>Product Name</th>
                            <th>XS</th>
                            <th>S</th>
                            <th>M</th>
                            <th>L</th>
                            <th>XL</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($uniform = $uniforms->fetch_assoc()):
                            $sizes = explode(',', str_replace(' ', '', $uniform['available_sizes']));
                            $total_stock = $uniform['stock_xs'] + $uniform['stock_s'] + $uniform['stock_m'] + $uniform['stock_l'] + $uniform['stock_xl'];
                            $has_low_stock = ($uniform['stock_xs'] < 5 && in_array('XS', $sizes)) ||
                                ($uniform['stock_s'] < 5 && in_array('S', $sizes)) ||
                                ($uniform['stock_m'] < 5 && in_array('M', $sizes)) ||
                                ($uniform['stock_l'] < 5 && in_array('L', $sizes)) ||
                                ($uniform['stock_xl'] < 5 && in_array('XL', $sizes));

                            $status_class = $total_stock == 0 ? 'status-out' : ($has_low_stock ? 'status-low' : 'status-good');
                            $status_text = $total_stock == 0 ? 'Out of Stock' : ($has_low_stock ? 'Low Stock' : 'In Stock');
                        ?>
                            <tr>
                                <td>#<?php echo str_pad($uniform['id'], 3, '0', STR_PAD_LEFT); ?></td>
                                <td><span class="school-badge"><?php echo htmlspecialchars($uniform['school_id']); ?></span></td>
                                <td><span class="type-badge"><?php echo htmlspecialchars($uniform['uniform_type']); ?></span></td>
                                <td class="product-name"><?php echo htmlspecialchars($uniform['uniform_name']); ?></td>

                                <form method="POST" style="display: contents;">
                                    <input type="hidden" name="uniform_id" value="<?php echo $uniform['id']; ?>">

                                    <td>
                                        <?php if (in_array('XS', $sizes)): ?>
                                            <input type="number" name="stock_xs"
                                                class="stock-input <?php echo $uniform['stock_xs'] < 5 ? 'low' : ''; ?>"
                                                value="<?php echo $uniform['stock_xs']; ?>" min="0">
                                        <?php else: ?>
                                            <input type="hidden" name="stock_xs" value="0">
                                            <span style="color: #cbd5e0;">-</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php if (in_array('S', $sizes)): ?>
                                            <input type="number" name="stock_s"
                                                class="stock-input <?php echo $uniform['stock_s'] < 5 ? 'low' : ''; ?>"
                                                value="<?php echo $uniform['stock_s']; ?>" min="0">
                                        <?php else: ?>
                                            <input type="hidden" name="stock_s" value="0">
                                            <span style="color: #cbd5e0;">-</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php if (in_array('M', $sizes)): ?>
                                            <input type="number" name="stock_m"
                                                class="stock-input <?php echo $uniform['stock_m'] < 5 ? 'low' : ''; ?>"
                                                value="<?php echo $uniform['stock_m']; ?>" min="0">
                                        <?php else: ?>
                                            <input type="hidden" name="stock_m" value="0">
                                            <span style="color: #cbd5e0;">-</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php if (in_array('L', $sizes)): ?>
                                            <input type="number" name="stock_l"
                                                class="stock-input <?php echo $uniform['stock_l'] < 5 ? 'low' : ''; ?>"
                                                value="<?php echo $uniform['stock_l']; ?>" min="0">
                                        <?php else: ?>
                                            <input type="hidden" name="stock_l" value="0">
                                            <span style="color: #cbd5e0;">-</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php if (in_array('XL', $sizes)): ?>
                                            <input type="number" name="stock_xl"
                                                class="stock-input <?php echo $uniform['stock_xl'] < 5 ? 'low' : ''; ?>"
                                                value="<?php echo $uniform['stock_xl']; ?>" min="0">
                                        <?php else: ?>
                                            <input type="hidden" name="stock_xl" value="0">
                                            <span style="color: #cbd5e0;">-</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <span class="status-badge <?php echo $status_class; ?>">
                                            <?php echo $status_text; ?>
                                        </span>
                                    </td>

                                    <td>
                                        <button type="submit" name="update_stock" class="btn btn-success">
                                            Update
                                        </button>
                                    </td>
                                </form>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <p>No uniform items found in inventory</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>