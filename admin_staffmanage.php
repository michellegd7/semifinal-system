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

include 'database.php'; // Ensure this sets up $conn

// Handle update
if (isset($_POST['update'])) {
    $id = $_POST['staff_id'];
    $name = $_POST['full_name'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $contact = $_POST['contact_number'];
    $role = $_POST['role'];

    $stmt = $conn->prepare("UPDATE staff SET full_name=?, username=?, email=?, contact_number=?, role=? WHERE staff_id=?");
    $stmt->bind_param("sssssi", $name, $username, $email, $contact, $role, $id);
    $stmt->execute();
    header('Location: admin_staffmanage.php');
    exit();
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM staff WHERE staff_id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header('Location: admin_staffmanage.php');
    exit();
}

// Fetch staff list
$result = $conn->query("SELECT * FROM staff");

// Fetch distinct roles for dropdown
$roles_result = $conn->query("SELECT DISTINCT role FROM staff");
$roles = [];
while ($r = $roles_result->fetch_assoc()) {
    $roles[] = $r['role'];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Staff</title>
    <link rel="stylesheet" href="admin_staffmanage.css" />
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
                <li class="nav-item active">Staff</li>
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
            <h1 class="page-title">Staff Management</h1>
        </div>

        <div class="table-container">
            <div class="table-header">
                <h3 class="card-title">All Staff Members</h3>
                <div>
                    <a href="admin_add_staff.php" class="btn btn-primary">+ Add Staff</a>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Staff ID</th>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Contact Number</th>
                        <th>Role</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()) { ?>
                            <form method="POST" action="admin_staffmanage.php">
                                <tr>
                                    <td>
                                        #<?= str_pad($row['staff_id'], 3, '0', STR_PAD_LEFT) ?>
                                        <input type="hidden" name="staff_id" value="<?= htmlspecialchars($row['staff_id']) ?>">
                                    </td>
                                    <td><input type="text" name="full_name" value="<?= htmlspecialchars($row['full_name']) ?>" required></td>
                                    <td><input type="text" name="username" value="<?= htmlspecialchars($row['username']) ?>" required></td>
                                    <td><input type="email" name="email" value="<?= htmlspecialchars($row['email']) ?>" required></td>
                                    <td><input type="text" name="contact_number" value="<?= htmlspecialchars($row['contact_number']) ?>"></td>
                                    <td>
                                        <select name="role" required>
                                            <option value="tailor" <?= $row['role'] == 'tailor' ? 'selected' : '' ?>>Tailor</option>
                                            <option value="master cutter" <?= $row['role'] == 'master cutter' ? 'selected' : '' ?>>Master Cutter</option>
                                        </select>
                                    </td>
                                    <td>
                                        <div class="actions-cell">
                                            <button type="submit" name="update" class="btn btn-success">Update</button>
                                            <a href="admin_staffmanage.php?delete=<?= $row['staff_id'] ?>"
                                                class="btn btn-danger"
                                                onclick="return confirm('Are you sure you want to delete this staff member?')">Delete</a>
                                        </div>
                                    </td>
                                </tr>
                            </form>
                        <?php } ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: #718096; font-style: italic; padding: 2rem;">No staff members found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>

</html>