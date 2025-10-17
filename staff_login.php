<?php

session_start();
include 'database.php';

$error = '';
$success = '';
$show_register = isset($_GET['register']) ? true : false;

// Handle Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = 'Please fill in all fields';
    } else {
        $stmt = $conn->prepare("SELECT * FROM staff WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $staff = $result->fetch_assoc();

            if (password_verify($password, $staff['password'])) {
                $_SESSION['role'] = 'staff';
                $_SESSION['staff_id'] = $staff['staff_id'];
                $_SESSION['user'] = $staff['full_name'];
                $_SESSION['username'] = $staff['username'];
                $_SESSION['staff_role'] = $staff['role']; // tailor or master_cutter

                if ($staff['role'] === 'tailor') {
                    header('Location: staff_tailor_dashboard.php');
                    exit();
                } elseif ($staff['role'] === 'master cutter') {
                    header('Location: staff_mastercutter_dashboard.php');
                    exit();
                } else {
                    // Show error if role is unexpected
                    die('Error: Unknown staff role "' . htmlspecialchars($staff['role']) . '". Please contact admin.');
                }

                exit();
            } else {
                $error = 'Invalid username or password';
            }
        } else {
            $error = 'Invalid username or password';
        }
        $stmt->close();
    }
}

// Handle Registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'];
    $contact_number = trim($_POST['contact_number']);

    // Validation
    if (empty($full_name) || empty($username) || empty($password) || empty($role)) {
        $error = 'Please fill in all required fields';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } else {
        // Check if username already exists
        $stmt = $conn->prepare("SELECT staff_id FROM staff WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $error = 'Username already exists';
        } else {
            // Check if email already exists
            if (!empty($email)) {
                $stmt = $conn->prepare("SELECT staff_id FROM staff WHERE email = ?");
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows > 0) {
                    $error = 'Email already exists';
                }
            }

            if (empty($error)) {
                // Hash password and insert new staff
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $conn->prepare("INSERT INTO staff (full_name, username, email, password, role, contact_number) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssss", $full_name, $username, $email, $hashed_password, $role, $contact_number);

                if ($stmt->execute()) {
                    $success = 'Account created successfully! You can now login.';
                    $show_register = false;
                } else {
                    $error = 'Error creating account. Please try again.';
                }
            }
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Login - Pink Blush Tailoring</title>
    <link rel="stylesheet" href="staff_login.css" />
</head>

<body>
    <div class="login-container">
        <div class="login-header">
            <h1>Pink Blush Tailoring</h1>
            <p>Staff Portal</p>
        </div>

        <div class="login-body">
            <div class="tab-container">
                <div class="tab <?php echo !$show_register ? 'active' : ''; ?>" onclick="showTab('login')">Login</div>
                <div class="tab <?php echo $show_register ? 'active' : ''; ?>" onclick="showTab('register')">Register</div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <!-- Login Form -->
            <div class="form-content <?php echo !$show_register ? 'active' : ''; ?>" id="loginForm">
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="login_username">Username <span class="required">*</span></label>
                        <input type="text" id="login_username" name="username" required>
                    </div>

                    <div class="form-group">
                        <label for="login_password">Password <span class="required">*</span></label>
                        <input type="password" id="login_password" name="password" required>
                    </div>

                    <button type="submit" name="login" class="btn btn-primary">Login</button>

                    <div class="form-footer">
                        Don't have an account? <a href="#" onclick="showTab('register'); return false;">Register here</a>
                    </div>
                </form>
            </div>

            <!-- Register Form -->
            <div class="form-content <?php echo $show_register ? 'active' : ''; ?>" id="registerForm">
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="full_name">Full Name <span class="required">*</span></label>
                        <input type="text" id="full_name" name="full_name" required>
                    </div>

                    <div class="form-group">
                        <label for="reg_username">Username <span class="required">*</span></label>
                        <input type="text" id="reg_username" name="username" required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email">
                    </div>

                    <div class="form-group">
                        <label for="contact_number">Contact Number</label>
                        <input type="text" id="contact_number" name="contact_number" placeholder="09123456789">
                    </div>

                    <div class="form-group">
                        <label>Select Role <span class="required">*</span></label>
                        <div class="role-selection">
                            <div class="role-option">
                                <input type="radio" id="role_tailor" name="role" value="tailor" required checked>
                                <label for="role_tailor" class="role-label">
                                    <div class="role-name">Tailor</div>
                                </label>
                            </div>
                            <div class="role-option">
                                <input type="radio" id="role_cutter" name="role" value="master cutter" required>
                                <label for="role_cutter" class="role-label">
                                    <div class="role-name">Master Cutter</div>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="reg_password">Password <span class="required">*</span></label>
                        <input type="password" id="reg_password" name="password" required>
                        <div class="password-hint">Minimum 6 characters</div>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm Password <span class="required">*</span></label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>

                    <button type="submit" name="register" class="btn btn-primary">Create Account</button>

                    <div class="form-footer">
                        Already have an account? <a href="#" onclick="showTab('login'); return false;">Login here</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function showTab(tab) {
            const loginForm = document.getElementById('loginForm');
            const registerForm = document.getElementById('registerForm');
            const tabs = document.querySelectorAll('.tab');

            if (tab === 'login') {
                loginForm.classList.add('active');
                registerForm.classList.remove('active');
                tabs[0].classList.add('active');
                tabs[1].classList.remove('active');
            } else {
                registerForm.classList.add('active');
                loginForm.classList.remove('active');
                tabs[1].classList.add('active');
                tabs[0].classList.remove('active');
            }
        }
    </script>
</body>

</html>