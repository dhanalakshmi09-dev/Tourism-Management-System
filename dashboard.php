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

// Fetch recent bookings for this user (if bookings table exists)
$bookings = [];
try {
    $query = "SELECT b.*, p.package_name, p.destination, p.duration
              FROM bookings b
              JOIN packages p ON p.id = b.package_id
              WHERE b.user_id = ?
              ORDER BY b.created_at DESC
              LIMIT 10";
    $stmt = $db->prepare($query);
    $stmt->execute([$user_id]);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // If table doesn't exist yet, just show dashboard without bookings
}

// Ensure notifications table exists and fetch latest notifications for this user
$notifications = [];
try {
    $db->exec("CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        type ENUM('booking','system') DEFAULT 'booking',
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
    $nq = $db->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
    $nq->execute([$user_id]);
    $notifications = $nq->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // ignore
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - Tourism Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="../index.php"><i class="fas fa-plane"></i> Tourism Management</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="packages.php"><i class="fas fa-search"></i> Browse Packages</a>
                <span class="navbar-text me-3">Welcome, <?php echo htmlspecialchars($_SESSION['user_full_name']); ?></span>
                <a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row mb-4">
            <div class="col">
                <h2 class="mb-1">Dashboard</h2>
                <p class="text-muted">Manage your bookings and explore new packages</p>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-user"></i> Your Profile</h5>
                        <p class="mb-1"><strong>Name:</strong> <?php echo htmlspecialchars($_SESSION['user_full_name']); ?></p>
                        <p class="mb-3"><strong>Username:</strong> <?php echo htmlspecialchars($_SESSION['user_username']); ?></p>
                        <div class="d-grid gap-2">
                            <a href="packages.php" class="btn btn-primary"><i class="fas fa-compass"></i> Explore Packages</a>
                            <a href="booking_history.php" class="btn btn-outline-primary"><i class="fas fa-list"></i> Booking History</a>
                            <a href="feedback.php" class="btn btn-outline-secondary"><i class="fas fa-star"></i> Give Feedback</a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="card-title mb-0"><i class="fas fa-calendar-check"></i> Recent Bookings</h5>
                            <a href="packages.php" class="btn btn-sm btn-outline-primary"><i class="fas fa-plus"></i> New Booking</a>
                        </div>
                        <?php if (empty($bookings)): ?>
                            <div class="text-center text-muted py-5">
                                <i class="fas fa-calendar-times fa-2x mb-3"></i>
                                <p>No bookings found. Start by browsing packages.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Package</th>
                                            <th>Date</th>
                                            <th>Passengers</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($bookings as $b): ?>
                                            <tr>
                                                <td>#<?php echo (int)$b['id']; ?></td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($b['package_name']); ?></strong><br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($b['destination']); ?> • <?php echo htmlspecialchars($b['duration']); ?></small>
                                                </td>
                                                <td><?php echo date('M d, Y', strtotime($b['booking_date'])); ?></td>
                                                <td><?php echo (int)$b['total_passengers']; ?></td>
                                                <td><span class="badge <?php echo $b['status']==='confirmed'?'bg-success':($b['status']==='pending'?'bg-warning':'bg-danger'); ?>"><?php echo ucfirst($b['status']); ?></span></td>
                                                <td>
                                                    <?php
                                                    // Determine payment state for this booking
                                                    $latestPayment = null;
                                                    try {
                                                        $ps = $db->prepare("SELECT id, status FROM payments WHERE booking_id = ? ORDER BY created_at DESC LIMIT 1");
                                                        $ps->execute([$b['id']]);
                                                        $latestPayment = $ps->fetch(PDO::FETCH_ASSOC);
                                                    } catch (Exception $e) { /* ignore */ }
                                                    ?>
                                                    <div class="d-flex flex-wrap gap-2">
                                                        <?php if ($b['status'] === 'pending'): ?>
                                                            <form method="POST" action="cancel_booking.php" onsubmit="return confirm('Are you sure you want to cancel this booking?');" class="d-inline">
                                                                <input type="hidden" name="booking_id" value="<?php echo (int)$b['id']; ?>">
                                                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-times"></i> Cancel</button>
                                                            </form>
                                                        <?php endif; ?>
                                                        <?php if ($b['status'] === 'confirmed' && (!$latestPayment || $latestPayment['status'] !== 'captured')): ?>
                                                            <a href="pay.php?booking_id=<?php echo (int)$b['id']; ?>" class="btn btn-sm btn-outline-dark"><i class="fas fa-credit-card"></i> Pay Now</a>
                                                        <?php endif; ?>
                                                        <?php if ($latestPayment && $latestPayment['status'] === 'captured'): ?>
                                                            <a class="btn btn-sm btn-outline-secondary" href="receipt.php?payment_id=<?php echo (int)$latestPayment['id']; ?>" target="_blank"><i class="fas fa-file-invoice"></i> View Receipt</a>
                                                        <?php endif; ?>
                                                        <?php if ((!$latestPayment || $latestPayment['status'] !== 'captured') && $b['status'] !== 'pending' && $b['status'] !== 'confirmed'): ?>
                                                            <span class="text-muted small">—</span>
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
                </div>
            </div>
        </div>

        <div class="row g-4 mt-1">
            <div class="col-md-12">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="card-title mb-0"><i class="fas fa-bell"></i> Notifications</h5>
                            <a href="#" class="btn btn-sm btn-outline-secondary disabled" tabindex="-1" aria-disabled="true">Latest</a>
                        </div>
                        <?php if (empty($notifications)): ?>
                            <div class="text-center text-muted py-4">
                                <i class="fas fa-bell-slash fa-2x mb-2"></i>
                                <p>No notifications yet.</p>
                            </div>
                        <?php else: ?>
                            <ul class="list-group list-group-flush">
                                <?php foreach ($notifications as $n): ?>
                                    <li class="list-group-item d-flex align-items-start">
                                        <div class="me-3">
                                            <i class="fas <?php echo $n['type']==='booking' ? 'fa-calendar-check text-primary' : 'fa-info-circle text-secondary'; ?>"></i>
                                        </div>
                                        <div class="flex-fill">
                                            <div class="fw-semibold"><?php echo htmlspecialchars($n['title']); ?></div>
                                            <div class="text-muted small"><?php echo nl2br(htmlspecialchars($n['message'])); ?></div>
                                        </div>
                                        <div class="text-nowrap text-muted small ms-3">
                                            <?php echo date('M d, Y H:i', strtotime($n['created_at'])); ?>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
