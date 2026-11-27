<?php
require_once '../config/session.php';
require_once '../config/database.php';
requireAdminLogin();

$database = new Database();
$db = $database->getConnection();

// Ensure payments table exists
try {
    $db->exec("CREATE TABLE IF NOT EXISTS payments (
      id INT AUTO_INCREMENT PRIMARY KEY,
      booking_id INT NOT NULL,
      user_id INT NOT NULL,
      provider ENUM('razorpay','paypal') NOT NULL,
      order_id VARCHAR(100) NULL,
      payment_id VARCHAR(100) NULL,
      signature VARCHAR(255) NULL,
      amount DECIMAL(10,2) NOT NULL,
      currency VARCHAR(10) NOT NULL DEFAULT 'INR',
      status ENUM('created','authorized','captured','failed','refunded') NOT NULL DEFAULT 'created',
      receipt_url VARCHAR(500) NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
      FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");
} catch (Exception $e) { /* ignore */ }

// Fetch payments with booking, user, package
$rows = [];
try {
    $stmt = $db->prepare("SELECT pay.*, b.booking_date, b.total_passengers, p.package_name, u.full_name, u.email
                           FROM payments pay
                           JOIN bookings b ON b.id = pay.booking_id
                           JOIN packages p ON p.id = b.package_id
                           JOIN users u ON u.id = pay.user_id
                           ORDER BY pay.created_at DESC");
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $rows = []; }

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Payment History - Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
  <div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h4 class="mb-0"><i class="fas fa-receipt"></i> Payment History</h4>
      <a href="dashboard.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left"></i> Back</a>
    </div>

    <?php if (empty($rows)): ?>
      <div class="text-center text-muted py-5">
        <i class="fas fa-file-invoice-dollar fa-2x mb-2"></i>
        <div>No payments recorded yet.</div>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-bordered align-middle">
          <thead class="table-light">
            <tr>
              <th>#</th>
              <th>Customer</th>
              <th>Package</th>
              <th>Booking # / Date</th>
              <th>Provider</th>
              <th>Status</th>
              <th>Amount</th>
              <th>Paid On</th>
              <th>Receipt</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
            <tr>
              <td>#<?php echo (int)$r['id']; ?></td>
              <td>
                <strong><?php echo htmlspecialchars($r['full_name']); ?></strong><br>
                <small class="text-muted"><?php echo htmlspecialchars($r['email']); ?></small>
              </td>
              <td><?php echo htmlspecialchars($r['package_name']); ?></td>
              <td>
                <div>#<?php echo (int)$r['booking_id']; ?></div>
                <small class="text-muted"><?php echo date('M d, Y', strtotime($r['booking_date'])); ?></small>
              </td>
              <td><?php echo htmlspecialchars(ucfirst($r['provider'])); ?></td>
              <td>
                <span class="badge <?php echo $r['status']==='captured'?'bg-success':($r['status']==='failed'?'bg-danger':'bg-secondary'); ?>"><?php echo ucfirst($r['status']); ?></span>
              </td>
              <td>₹<?php echo number_format($r['amount'], 2); ?> <?php echo htmlspecialchars($r['currency']); ?></td>
              <td><?php echo date('M d, Y H:i', strtotime($r['created_at'])); ?></td>
              <td>
                <?php if ($r['status'] === 'captured'): ?>
                  <a class="btn btn-sm btn-outline-secondary" href="../user/receipt.php?payment_id=<?php echo (int)$r['id']; ?>" target="_blank"><i class="fas fa-file-invoice"></i> Receipt</a>
                <?php else: ?>
                  <span class="text-muted small">—</span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
