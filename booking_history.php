<?php
require_once '../config/database.php';
session_start();

// Require user login
if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    header('Location: login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Fetch all bookings for this user
$bookings = [];
try {
    $stmt = $db->prepare("SELECT b.*, p.package_name, p.destination, p.duration FROM bookings b JOIN packages p ON p.id = b.package_id WHERE b.user_id = ? ORDER BY b.created_at DESC");
    $stmt->execute([$user_id]);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $bookings = [];
}

function canCancel(array $b, PDO $db): bool {
    try {
        $today = new DateTime('today');
        $bdate = new DateTime($b['booking_date']);
        if ($bdate <= $today) return false; // past or today cannot cancel
        if (!in_array($b['status'], ['pending','confirmed'])) return false;
        $ps = $db->prepare("SELECT 1 FROM payments WHERE booking_id = ? AND status = 'captured' LIMIT 1");
        $ps->execute([$b['id']]);
        return !$ps->fetchColumn();
    } catch (Exception $e) {
        return false;
    }
}

function latestPayment(PDO $db, int $bookingId) {
    try {
        $ps = $db->prepare("SELECT id, status FROM payments WHERE booking_id = ? ORDER BY created_at DESC LIMIT 1");
        $ps->execute([$bookingId]);
        return $ps->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) { return null; }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Booking History - Tourism Management</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand" href="../index.php"><i class="fas fa-plane"></i> Tourism Management</a>
    <div class="navbar-nav ms-auto">
      <a class="nav-link" href="dashboard.php"><i class="fas fa-user"></i> Dashboard</a>
      <a class="nav-link" href="packages.php"><i class="fas fa-search"></i> Browse</a>
    </div>
  </div>
</nav>

<div class="container py-5">
  <?php if (!empty($_GET['success'])): ?>
    <div class="alert alert-success">
      <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_GET['success']); ?>
    </div>
  <?php elseif (!empty($_GET['error'])): ?>
    <div class="alert alert-danger">
      <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($_GET['error']); ?>
    </div>
  <?php endif; ?>
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="fas fa-list"></i> Booking History</h4>
    <a href="packages.php" class="btn btn-sm btn-outline-primary"><i class="fas fa-plus"></i> New Booking</a>
  </div>

  <?php if (empty($bookings)): ?>
    <div class="text-center text-muted py-5">
      <i class="fas fa-calendar-times fa-2x mb-3"></i>
      <p>No bookings found.</p>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead>
          <tr>
            <th>#</th>
            <th>Package</th>
            <th>Booking Date</th>
            <th>Passengers</th>
            <th>Amount</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($bookings as $b): $lp = latestPayment($db, (int)$b['id']); ?>
            <tr>
              <td>#<?php echo (int)$b['id']; ?></td>
              <td>
                <strong><?php echo htmlspecialchars($b['package_name']); ?></strong><br>
                <small class="text-muted"><?php echo htmlspecialchars($b['destination']); ?> • <?php echo htmlspecialchars($b['duration']); ?></small>
              </td>
              <td><?php echo date('M d, Y', strtotime($b['booking_date'])); ?></td>
              <td><?php echo (int)$b['total_passengers']; ?></td>
              <td>₹<?php echo number_format($b['total_amount'], 2); ?></td>
              <td>
                <span class="badge <?php echo $b['status']==='confirmed'?'bg-success':($b['status']==='pending'?'bg-warning':'bg-danger'); ?>"><?php echo ucfirst($b['status']); ?></span>
              </td>
              <td>
                <div class="d-flex flex-wrap gap-2">
                  <?php if ($b['status'] === 'confirmed' && (!$lp || $lp['status'] !== 'captured')): ?>
                    <a href="pay.php?booking_id=<?php echo (int)$b['id']; ?>" class="btn btn-sm btn-outline-dark"><i class="fas fa-credit-card"></i> Pay Now</a>
                  <?php endif; ?>

                  <?php if (canCancel($b, $db)): ?>
                    <form method="POST" action="cancel_booking.php?redirect=history" onsubmit="return confirm('Are you sure you want to cancel this booking?');" class="d-inline">
                      <input type="hidden" name="booking_id" value="<?php echo (int)$b['id']; ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-times"></i> Cancel</button>
                    </form>
                  <?php endif; ?>

                  <?php if ($lp && $lp['status'] === 'captured'): ?>
                    <a class="btn btn-sm btn-outline-secondary" href="receipt.php?payment_id=<?php echo (int)$lp['id']; ?>" target="_blank"><i class="fas fa-file-invoice"></i> View Receipt</a>
                  <?php endif; ?>
                </div>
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
