<?php
session_name('admin');

session_start();


include 'database.php';
// Check if user is logged in
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: admin_login.php');
    exit();
}

// Get logged-in user's full name
$admin_name = $_SESSION['user'] ?? 'Admin';
$admin_initial = strtoupper(substr($admin_name, 0, 1));


// Fetch all orders with customer info
$query = "SELECT o.*, c.first_name, c.last_name
          FROM orders o 
          LEFT JOIN customer c ON o.customer_id = c.customer_id 
          ORDER BY o.order_date DESC";


$result = mysqli_query($conn, $query);
$orders = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Handle edit/update operations
if ($_POST['action'] ?? '' === 'update_customer') {
    $stmt = $conn->prepare("UPDATE customer SET first_name = ?, last_name = ?, username = ?, contact_number = ?, address = ? WHERE customer_id = ?");
    $stmt->bind_param(
        "sssssssi",
        $_POST['first_name'],
        $_POST['last_name'],
        $_POST['username'],
        $_POST['contact_number'],
        $_POST['address'],
        $_POST['customer_id']
    );

    if ($stmt->execute()) {
        $success_message = "Customer updated successfully!";
    } else {
        $error_message = "Error updating customer: " . $stmt->error;
    }
    $stmt->close();
}

// Get all customers
$customers = [];
$result = $conn->query("SELECT * FROM customer ORDER BY customer_id DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $customers[] = $row;
    }
}


$result = $conn->query("SELECT COUNT(*) as total FROM customer");
if ($result) {
    $total_customers = $result->fetch_assoc()['total'];
}

$result = $conn->query("SELECT COUNT(*) as active FROM customer WHERE username IS NOT NULL AND username != ''");
if ($result) {
    $active_customers = $result->fetch_assoc()['active'];
}

?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Management - Tailor Shop</title>
    <link rel="stylesheet" href="admin_customer.css" />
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
                <li class="nav-item active"><a href="admin_customer.php">Customers</a></li>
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
            <h1 class="page-title">Customer Management</h1>
        </div>

        <?php if (isset($success_message)): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-error"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <!-- Customer Table -->
        <div class="table-container">
            <div class="table-header">
                <h3 class="card-title">All Customers</h3>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer Name</th>
                        <th>Username</th>
                        <th>Contact</th>
                        <th>Address</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customers as $customer): ?>
                        <tr>
                            <td>#<?php echo str_pad($customer['customer_id'], 3, '0', STR_PAD_LEFT); ?></td>
                            <td class="customer-info">
                                <?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?>
                            </td>
                            <td><?php echo htmlspecialchars($customer['username'] ?? 'Not set'); ?></td>
                            <td><?php echo htmlspecialchars($customer['contact_number']); ?></td>
                            <td><?php echo htmlspecialchars($customer['address']); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a href="admin_customer_edit.php?id=<?php echo $customer['customer_id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Edit Customer Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2>Edit Customer</h2>
            <form method="POST">
                <input type="hidden" name="action" value="update_customer">
                <input type="hidden" name="customer_id" id="edit_customer_id">

                <div class="form-group">
                    <label>First Name:</label>
                    <input type="text" name="first_name" id="edit_first_name" required>
                </div>

                <div class="form-group">
                    <label>Last Name:</label>
                    <input type="text" name="last_name" id="edit_last_name" required>
                </div>

                <div class="form-group">
                    <label>Username:</label>
                    <input type="text" name="username" id="edit_username">
                </div>

                <div class="form-group">
                    <label>Contact Number:</label>
                    <input type="text" name="contact_number" id="edit_contact_number" required>
                </div>

                <div class="form-group">
                    <label>Address:</label>
                    <input type="text" name="address" id="edit_address" required>
                </div>

                <div class="action-buttons">
                    <button type="button" class="btn" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Customer</button>
                </div>
            </form>
        </div>
    </div>



    <script>
        // Edit Customer Modal
        function editCustomer(customer) {
            document.getElementById('edit_customer_id').value = customer.customer_id;
            document.getElementById('edit_first_name').value = customer.first_name;
            document.getElementById('edit_last_name').value = customer.last_name;
            document.getElementById('edit_username').value = customer.username || '';
            document.getElementById('edit_contact_number').value = customer.contact_number;
            document.getElementById('edit_address').value = customer.address;

            document.getElementById('editModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const editModal = document.getElementById('editModal');

            if (event.target == editModal) {
                editModal.style.display = 'none';
            }
        }

        // Navigation functionality
        document.querySelectorAll('.nav-item').forEach(item => {
            item.addEventListener('click', function() {
                document.querySelectorAll('.nav-item').forEach(nav => nav.classList.remove('active'));
                this.classList.add('active');
            });
        });
    </script>
</body>

</html>