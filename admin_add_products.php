<?php
session_name('admin');
include 'database.php';

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $school_id = $_POST['school_id'];
    $uniform_type = $_POST['uniform_type'];
    $uniform_name = $_POST['uniform_name'];
    $available_sizes = $_POST['available_sizes'];
    $customizable = isset($_POST['customizable']) ? 1 : 0;
    $price_xs = $_POST['price_xs'];
    $price_s = $_POST['price_s'];
    $price_m = $_POST['price_m'];
    $price_l = $_POST['price_l'];
    $price_xl = $_POST['price_xl'];


    // Insert into database
    $sql = "INSERT INTO uniform_options (
    school_id, uniform_type, uniform_name, available_sizes, customizable,
    price_xs, price_s, price_m, price_l, price_xl)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        "isssiddddd",
        $school_id,
        $uniform_type,
        $uniform_name,
        $available_sizes,
        $customizable,
        $price_xs,
        $price_s,
        $price_m,
        $price_l,
        $price_xl
    );

    if ($stmt->execute()) {
        $success_message = "Product added successfully!";
        // Redirect after 2 seconds
        header("refresh:2;url=admin_products.php");
    } else {
        $error_message = "Error adding product: " . $conn->error;
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Add Product</title>
    <link rel="stylesheet" href="admin_add_products.css" />
</head>

<body>
    <nav class="top-nav">
        <div class="nav-container">
            <div class="logo">
                <span>🧵</span>
                <span>Master Tailor</span>
            </div>
            <ul class="nav-menu">
                <li class="nav-item"><a href="admin_dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a href="admin_orders.php">Orders</a></li>
                <li class="nav-item"><a href="admin_customer.php">Customers</a></li>
                <li class="nav-item active">Products</li>
                <li class="nav-item"><a href="track_order.php">Tracking</a></li>
            </ul>
            <div class="user-info">
                <span>Maria Santos</span>
                <div class="avatar">MS</div>
            </div>
        </div>
    </nav>

    <div class="main-content">
        <div class="page-header">
            <h1 class="page-title">Add New Product</h1>
        </div>

        <div class="form-container">
            <?php if ($success_message): ?>
                <div class="alert alert-success"><?= $success_message ?></div>
            <?php endif; ?>

            <?php if ($error_message): ?>
                <div class="alert alert-error"><?= $error_message ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label" for="school_id">School ID</label>
                    <input type="number" class="form-input" id="school_id" name="school_id" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="uniform_type">Uniform Type</label>
                    <input type="text" class="form-input" id="uniform_type" name="uniform_type" placeholder="e.g., School/PE Uniform" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="uniform_name">Uniform Name</label>
                    <input type="text" class="form-input" id="uniform_name" name="uniform_name" placeholder="e.g., SMC Men Uniform SET" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="available_sizes">Available Sizes</label>
                    <input type="text" class="form-input" id="available_sizes" name="available_sizes" placeholder="e.g., XS,S,M,L,XL" required>
                </div>

                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" class="form-checkbox" name="customizable" value="1">
                        <span class="form-label" style="margin: 0;">Customizable</span>
                    </label>
                </div>

                <div class="form-group">
                    <label class="form-label">Size Prices (₱)</label>
                    <div class="price-grid">
                        <div class="price-item">
                            <label class="price-label">XS</label>
                            <input type="number" class="form-input" name="price_xs" step="0.01" placeholder="0.00" required>
                        </div>
                        <div class="price-item">
                            <label class="price-label">S</label>
                            <input type="number" class="form-input" name="price_s" step="0.01" placeholder="0.00" required>
                        </div>
                        <div class="price-item">
                            <label class="price-label">M</label>
                            <input type="number" class="form-input" name="price_m" step="0.01" placeholder="0.00" required>
                        </div>
                        <div class="price-item">
                            <label class="price-label">L</label>
                            <input type="number" class="form-input" name="price_l" step="0.01" placeholder="0.00" required>
                        </div>
                        <div class="price-item">
                            <label class="price-label">XL</label>
                            <input type="number" class="form-input" name="price_xl" step="0.01" placeholder="0.00" required>
                        </div>
                    </div>
                </div>

                <div class="btn-group">
                    <button type="button" class="btn btn-secondary" onclick="window.location.href='admin_products.php'">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Product</button>
                </div>
            </form>
        </div>
    </div>
</body>

</html>