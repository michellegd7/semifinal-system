<?php
session_name('customer');

include 'database.php';
session_start();
if (!isset($_SESSION['username'])) {
  header("Location: login.php");
  exit();
}

$user = $_SESSION['username'];

// Fetch customer profile
$profileQuery = "SELECT * FROM customer WHERE username = ?";
$profileStmt = mysqli_prepare($conn, $profileQuery);
mysqli_stmt_bind_param($profileStmt, "s", $user);
mysqli_stmt_execute($profileStmt);
$profileResult = mysqli_stmt_get_result($profileStmt);
$profile = mysqli_fetch_assoc($profileResult);

if (!$profile) {
  echo "Profile not found!";
  exit();
}

$customer_id = $profile['customer_id'];

// Fetch complete order information with proper JOINs
$orderQuery = "SELECT 
    o.order_id,
    o.order_date,
    o.due_date,
    o.status as order_status,
    p.payment_method,
    p.payment_status,
    p.downpayment,
    p.total_amount,
    p.payment_date,
    oi.order_item_id,
    oi.item_type,
    oi.measurement,
    oi.quantity,
    oi.price as item_price,
    oi.status as item_status
FROM orders o 
LEFT JOIN payment p ON o.order_id = p.order_id 
LEFT JOIN order_item oi ON o.order_id = oi.order_id
WHERE o.customer_id = ? 
ORDER BY o.order_date DESC, o.order_id DESC";

$orderStmt = mysqli_prepare($conn, $orderQuery);
mysqli_stmt_bind_param($orderStmt, "i", $customer_id);
mysqli_stmt_execute($orderStmt);
$orderResult = mysqli_stmt_get_result($orderStmt);

// Group orders with their items and calculate totals
$ordersData = [];
while ($row = mysqli_fetch_assoc($orderResult)) {
  $order_id = $row['order_id'];

  if (!isset($ordersData[$order_id])) {
    $ordersData[$order_id] = [
      'order_id' => $row['order_id'],
      'order_date' => $row['order_date'],
      'due_date' => $row['due_date'],
      'order_status' => $row['order_status'],
      'payment_method' => $row['payment_method'],
      'payment_status' => $row['payment_status'],
      'downpayment' => floatval($row['downpayment'] ?? 0),
      'total_amount' => floatval($row['total_amount'] ?? 0),
      'payment_date' => $row['payment_date'],
      'items' => [],
      'calculated_total' => 0
    ];
  }

  if ($row['order_item_id']) {
    $item_subtotal = floatval($row['item_price']) * intval($row['quantity']);
    $ordersData[$order_id]['calculated_total'] += $item_subtotal;

    $ordersData[$order_id]['items'][] = [
      'order_item_id' => $row['order_item_id'],
      'item_type' => $row['item_type'],
      'measurement' => $row['measurement'],
      'quantity' => $row['quantity'],
      'item_price' => floatval($row['item_price']),
      'item_status' => $row['item_status'],
      'item_subtotal' => $item_subtotal
    ];
  }
}

// Use payment table total if available, otherwise use calculated total
foreach ($ordersData as $order_id => &$order) {
  if ($order['total_amount'] == 0 && $order['calculated_total'] > 0) {
    $order['total_amount'] = $order['calculated_total'];
  }

  // Calculate balance
  $order['balance'] = max(0, $order['total_amount'] - $order['downpayment']);
}

// Separate active and completed orders
$activeOrders = [];
$completedOrders = [];

foreach ($ordersData as $order) {
  $status = strtolower($order['order_status']);
  if (in_array($status, ['completed', 'pickup'])) {
    $completedOrders[] = $order;
  } else {
    $activeOrders[] = $order;
  }
}

// Define order tracking stages - UPDATED with order_placed
$trackingStages = [
  'order_placed' => 'Order Placed',
  'order_confirmation' => 'Order Confirmation',
  'payment_confirmation' => 'Payment Confirmation',
  'measurement' => 'Measurement',
  'material_prep' => 'Material Preparation',
  'cutting' => 'Cutting',
  'sewing' => 'Sewing',
  'finishing' => 'Finishing',
  'quality_checking' => 'Quality Checking',
  'final_pressing' => 'Final Pressing / Packaging',
  'ready_for_pickup' => 'Ready for Pickup',
  'final_payment' => 'Final Payment',
  'pick_up' => 'Pickup by the Customer',
  'completed' => 'Order Completed'
];

// Function to get current stage index - UPDATED
function getCurrentStageIndex($status)
{
  $statusMap = [
    'pending' => 0,
    'order_placed' => 0,
    'order placed' => 0,
    'order_confirmation' => 1,
    'order confirmation' => 1,
    'payment_confirmation' => 2,
    'payment confirmation' => 2,
    'measurement' => 3,
    'material_prep' => 4,
    'material preparation' => 4,
    'cutting' => 5,
    'sewing' => 6,
    'finishing' => 7,
    'quality_checking' => 8,
    'quality checking' => 8,
    'final_pressing' => 9,
    'final pressing / packaging' => 9,
    'ready_for_pickup' => 10,
    'ready for pickup' => 10,
    'ready' => 10,
    'final_payment' => 11,
    'final payment' => 11,
    'pick_up' => 12,
    'pickup by the customer' => 12,
    'completed' => 12
  ];

  $status = strtolower(str_replace(['  ', '_'], [' ', ' '], $status));
  return isset($statusMap[$status]) ? $statusMap[$status] : 0;
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Customer Profile</title>
  <link rel="stylesheet" href="profile.css" />
</head>

<body>
  <div class="profile-container">
    <div class="back-btn-container">
      <a href="customer-dashboard.php" class="dashboard-btn">
        <span>←</span>
        <span>Back to Menu</span>
      </a>
    </div>

    <?php if (isset($_GET['order']) && $_GET['order'] === 'success'): ?>
      <div class="success-message">
        <span>Order placed successfully! Your order is now being processed.</span>
      </div>
    <?php endif; ?>

    <h2>Welcome, <?= htmlspecialchars($user) ?>!</h2>

    <div class="section profile-info">
      <h3>Your Profile</h3>
      <p><strong>Customer ID:</strong> #<?= str_pad($profile['customer_id'], 3, '0', STR_PAD_LEFT) ?></p>
      <p><strong>Full Name:</strong> <?= htmlspecialchars($profile['first_name'] . ' ' . $profile['last_name']) ?></p>
      <p><strong>Contact:</strong> <?= htmlspecialchars($profile['contact_number']) ?></p>
      <p><strong>Address:</strong> <?= htmlspecialchars($profile['address']) ?></p>
    </div>

    <!-- Order Tracking Section -->
    <?php if (!empty($activeOrders)): ?>
      <div class="section">
        <h3>Active Order Tracking</h3>

        <?php foreach ($activeOrders as $order):
          $currentStageIndex = getCurrentStageIndex($order['order_status']);
        ?>
          <div class="tracking-box">
            <div class="tracking-header">
              <h4>Order #<?= str_pad($order['order_id'], 4, '0', STR_PAD_LEFT) ?></h4>
              <div class="tracking-order-id">
                <?= count($order['items']) ?> Item<?= count($order['items']) != 1 ? 's' : '' ?>
              </div>
            </div>

            <?php if (!empty($order['items'])): ?>
              <div class="order-items-list">
                <h5>Order Items:</h5>
                <?php foreach ($order['items'] as $item): ?>
                  <div class="item-detail">
                    <div><strong><?= htmlspecialchars($item['item_type']) ?></strong></div>
                    <div>Size: <?= htmlspecialchars($item['measurement']) ?></div>
                    <div>Quantity: <?= htmlspecialchars($item['quantity']) ?></div>
                    <div>₱<?= number_format($item['item_subtotal'], 2) ?></div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <div class="tracking-timeline">
              <?php
              $stageIndex = 0;
              foreach ($trackingStages as $key => $stageName):
                $stepClass = 'pending';
                $icon = $stageIndex + 1;
                $statusText = 'Pending';

                if ($stageIndex < $currentStageIndex) {
                  $stepClass = 'completed';
                  $icon = '✓';
                  $statusText = 'Completed';
                } elseif ($stageIndex == $currentStageIndex) {
                  $stepClass = 'current';
                  $icon = $stageIndex + 1;
                  $statusText = 'In Progress';
                }
              ?>
                <div class="tracking-step <?= $stepClass ?>">
                  <div class="tracking-icon"><?= $icon ?></div>
                  <div class="tracking-content">
                    <h5><?= htmlspecialchars($stageName) ?></h5>
                    <div class="tracking-status"><?= $statusText ?></div>
                  </div>
                </div>
              <?php
                $stageIndex++;
              endforeach;
              ?>
            </div>

            <div class="tracking-summary">
              <div>
                <strong>Order Date</strong>
                <span><?= date('M j, Y', strtotime($order['order_date'])) ?></span>
              </div>

              <div>
                <strong>Payment Status</strong>
                <span class="payment-status-badge payment-<?= strtolower($order['payment_status'] ?? 'unpaid') ?>">
                  <?= htmlspecialchars($order['payment_status'] ?? 'Unpaid') ?>
                </span>
              </div>

              <div>
                <strong>Payment Method</strong>
                <span><?= htmlspecialchars(ucfirst($order['payment_method'] ?? 'Not specified')) ?></span>
              </div>

              <div>
                <strong>Total Amount</strong>
                <span>₱<?= number_format($order['total_amount'], 2) ?></span>
              </div>

              <?php if ($order['downpayment'] > 0): ?>
                <div>
                  <strong>Downpayment</strong>
                  <span style="color: #2e7d32;">₱<?= number_format($order['downpayment'], 2) ?></span>
                </div>
                <div>
                  <strong>Balance</strong>
                  <span style="color: <?= $order['balance'] > 0 ? '#c05621' : '#2e7d32' ?>;">
                    ₱<?= number_format($order['balance'], 2) ?>
                  </span>
                </div>
              <?php endif; ?>

              <?php if (isset($order['due_date']) && $order['due_date'] && $order['due_date'] != '0000-00-00'): ?>
                <div>
                  <strong>Due Date</strong>
                  <span><?= date('F j, Y', strtotime($order['due_date'])) ?></span>
                </div>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <!-- All Orders Section -->
    <div class="section">
      <h3>All Orders</h3>
      <?php if (!empty($ordersData)): ?>
        <?php foreach ($ordersData as $order): ?>
          <div class="order-card">
            <div class="order-header">
              <h4>Order #<?= str_pad($order['order_id'], 4, '0', STR_PAD_LEFT) ?></h4>
              <span class="payment-status-badge payment-<?= strtolower($order['payment_status'] ?? 'unpaid') ?>">
                <?= htmlspecialchars($order['payment_status'] ?? 'Unpaid') ?>
              </span>
            </div>

            <p><strong>Order Date:</strong> <?= date('F j, Y', strtotime($order['order_date'])) ?></p>
            <p><strong>Status:</strong> <span style="color: #e63946; font-weight: bold;"><?= htmlspecialchars(ucfirst($order['order_status'])) ?></span></p>

            <?php if (!empty($order['items'])): ?>
              <div class="order-items-list" style="margin-top: 15px;">
                <h5>Items in this order:</h5>
                <?php foreach ($order['items'] as $item): ?>
                  <div class="item-detail">
                    <div><strong><?= htmlspecialchars($item['item_type']) ?></strong></div>
                    <div>Size: <?= htmlspecialchars($item['measurement']) ?></div>
                    <div>Qty: <?= htmlspecialchars($item['quantity']) ?> × ₱<?= number_format($item['item_price'], 2) ?></div>
                    <div style="text-align: right;"><strong>₱<?= number_format($item['item_subtotal'], 2) ?></strong></div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <div class="payment-info-box">
              <div class="payment-row">
                <label>Payment Method:</label>
                <span class="value"><?= htmlspecialchars(ucfirst($order['payment_method'] ?? 'Not specified')) ?></span>
              </div>
              <div class="payment-row">
                <label>Payment Status:</label>
                <span class="value"><?= htmlspecialchars($order['payment_status'] ?? 'Unpaid') ?></span>
              </div>
              <div class="payment-row">
                <label>Total Amount:</label>
                <span class="value">₱<?= number_format($order['total_amount'], 2) ?></span>
              </div>
              <?php if ($order['downpayment'] > 0): ?>
                <div class="payment-row">
                  <label>Downpayment Paid:</label>
                  <span class="value" style="color: #2e7d32;">₱<?= number_format($order['downpayment'], 2) ?></span>
                </div>
                <div class="payment-row">
                  <label>Balance Due:</label>
                  <span class="value" style="color: <?= $order['balance'] > 0 ? '#c05621' : '#2e7d32' ?>; font-size: 18px;">
                    ₱<?= number_format($order['balance'], 2) ?>
                  </span>
                </div>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="no-orders">No orders found</div>
      <?php endif; ?>
    </div>
  </div>
</body>

</html>