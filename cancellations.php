<?php
require_once '../config/session.php';
require_once '../config/database.php';
requireAdminLogin();

$database = new Database();
$db = $database->getConnection();

// Fetch cancelled bookings with user + package details
$rows = [];
try {
    $stmt = $db->prepare("SELECT b.*, u.full_name, u.email, u.phone, p.package_name, p.destination, p.duration
                           FROM bookings b
                           JOIN users u ON u.id = b.user_id
                           JOIN packages p ON p.id = b.package_id
                           WHERE b.status = 'cancelled'
                           ORDER BY b.updated_at DESC, b.created_at DESC");
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $rows = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cancelled Bookings - Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
  <div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h4 class="mb-0"><i class="fas fa-ban"></i> Cancelled Bookings</h4>
      <a href="dashboard.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left"></i> Back</a>
    </div>

    <?php if (empty($rows)): ?>
      <div class="text-center text-muted py-5">
        <i class="fas fa-clipboard-list fa-2x mb-2"></i>
        <div>No cancelled bookings found.</div>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-bordered align-middle">
          <thead class="table-light">
            <tr>
              <th>#</th>
              <th>Customer</th>
              <th>Package</th>
              <th>Booking Date</th>
              <th>Passengers</th>
              <th>Amount</th>
              <th>Cancelled On</th>
              <th>Reason</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
            <tr>
              <td>#<?php echo (int)$r['id']; ?></td>
              <td>
                <strong><?php echo htmlspecialchars($r['full_name']); ?></strong><br>
                <small class="text-muted"><?php echo htmlspecialchars($r['email']); ?><?php if ($r['phone']) echo ' • '.htmlspecialchars($r['phone']); ?></small>
              </td>
              <td>
                <div><strong><?php echo htmlspecialchars($r['package_name']); ?></strong></div>
                <small class="text-muted"><?php echo htmlspecialchars($r['destination']); ?> • <?php echo htmlspecialchars($r['duration']); ?></small>
              </td>
              <td><?php echo date('M d, Y', strtotime($r['booking_date'])); ?></td>
              <td><?php echo (int)$r['total_passengers']; ?></td>
              <td>₹<?php echo number_format($r['total_amount'], 2); ?></td>
              <td>
                <?php
                  // Prefer updated_at if exists, else created_at
                  $cancelTs = !empty($r['updated_at']) ? $r['updated_at'] : $r['created_at'];
                  echo date('M d, Y H:i', strtotime($cancelTs));
                ?>
              </td>
              <td>
                <?php echo $r['special_requests'] ? nl2br(htmlspecialchars($r['special_requests'])) : '—'; ?>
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
