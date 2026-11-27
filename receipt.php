<?php
require_once '../config/database.php';
session_start();

// Both admin and logged-in user can view receipts. If neither is logged in, block
if (!((isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true) || (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true))) {
    header('Location: ../index.php');
    exit();
}

$payment_id = isset($_GET['payment_id']) ? (int)$_GET['payment_id'] : 0;
if ($payment_id <= 0) {
    http_response_code(400);
    echo 'Invalid receipt.';
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Fetch payment + booking + user + package for receipt
try {
    $q = $db->prepare("SELECT pay.*, b.booking_date, b.total_passengers, b.total_amount, b.status as booking_status,
                              u.full_name, u.email, u.username,
                              p.package_name, p.destination, p.duration
                        FROM payments pay
                        JOIN bookings b ON b.id = pay.booking_id
                        JOIN users u ON u.id = pay.user_id
                        JOIN packages p ON p.id = b.package_id
                        WHERE pay.id = ?");
    $q->execute([$payment_id]);
    $row = $q->fetch(PDO::FETCH_ASSOC);
    if (!$row) { throw new Exception('Payment not found'); }

    // If admin is NOT logged in, enforce user ownership check
    $isAdmin = (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
    if (!$isAdmin && isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true) {
        if ($row['user_id'] != $_SESSION['user_id']) { throw new Exception('Unauthorized'); }
    }
} catch (Exception $e) {
    http_response_code(403);
    echo 'Receipt not accessible. ' . htmlspecialchars($e->getMessage());
    exit;
}

$paidOn = date('M d, Y H:i', strtotime($row['created_at']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Payment Receipt #<?php echo (int)$payment_id; ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    @media print {
      .no-print { display: none; }
      .card { box-shadow: none !important; border: 1px solid #ccc; }
    }
  </style>
</head>
<body>
  <div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h3 class="mb-0">Payment Receipt</h3>
      <button class="btn btn-primary no-print" onclick="window.print()"><i class="bi bi-printer"></i> Print / Download</button>
    </div>

    <div class="card">
      <div class="card-body">
        <div class="row">
          <div class="col-md-6">
            <h5>Tourism Management</h5>
            <div class="text-muted">Receipt ID: #<?php echo (int)$payment_id; ?></div>
            <div class="text-muted">Paid On: <?php echo htmlspecialchars($paidOn); ?></div>
          </div>
          <div class="col-md-6 text-md-end">
            <div><strong>Customer:</strong> <?php echo htmlspecialchars($row['full_name']); ?></div>
            <div class="text-muted">Username: <?php echo htmlspecialchars($row['username']); ?></div>
            <div class="text-muted">Email: <?php echo htmlspecialchars($row['email']); ?></div>
          </div>
        </div>

        <hr>

        <div class="row mb-3">
          <div class="col-md-6">
            <h6>Booking</h6>
            <div>Booking #: <?php echo (int)$row['booking_id']; ?></div>
            <div>Package: <?php echo htmlspecialchars($row['package_name']); ?></div>
            <div>Destination: <?php echo htmlspecialchars($row['destination']); ?></div>
            <div>Duration: <?php echo htmlspecialchars($row['duration']); ?></div>
            <div>Booking Date: <?php echo htmlspecialchars(date('M d, Y', strtotime($row['booking_date']))); ?></div>
          </div>
          <div class="col-md-6">
            <h6>Payment</h6>
            <div>Provider: <?php echo htmlspecialchars(ucfirst($row['provider'])); ?></div>
            <div>Order ID: <?php echo htmlspecialchars($row['order_id']); ?></div>
            <div>Payment ID: <?php echo htmlspecialchars($row['payment_id']); ?></div>
            <div>Status: <?php echo htmlspecialchars(ucfirst($row['status'])); ?></div>
          </div>
        </div>

        <table class="table table-bordered">
          <thead>
            <tr>
              <th>Description</th>
              <th class="text-end">Amount (<?php echo htmlspecialchars($row['currency']); ?>)</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td><?php echo htmlspecialchars($row['package_name']); ?> — <?php echo (int)$row['total_passengers']; ?> passenger(s)</td>
              <td class="text-end">₹<?php echo number_format($row['amount'], 2); ?></td>
            </tr>
          </tbody>
          <tfoot>
            <tr>
              <th class="text-end">Total</th>
              <th class="text-end">₹<?php echo number_format($row['amount'], 2); ?></th>
            </tr>
          </tfoot>
        </table>

        <div class="text-muted">This is a system-generated receipt for your records.</div>
      </div>
    </div>

    <div class="mt-3 no-print">
      <a href="dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
    </div>
  </div>
</body>
</html>
