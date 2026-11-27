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
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_id = isset($_POST['booking_id']) ? (int)$_POST['booking_id'] : 0;

    if ($booking_id <= 0) {
        $error = 'Invalid booking.';
    } else {
        try {
            // Fetch booking and ensure it belongs to the current user
            $q = $db->prepare("SELECT b.*, p.package_name FROM bookings b JOIN packages p ON p.id = b.package_id WHERE b.id = ? AND b.user_id = ?");
            $q->execute([$booking_id, $user_id]);
            $booking = $q->fetch(PDO::FETCH_ASSOC);

            if (!$booking) {
                $error = 'Booking not found.';
            } else {
                // Check booking date > today
                $today = new DateTime('today');
                $bdate = new DateTime($booking['booking_date']);
                if ($bdate <= $today) {
                    $error = 'Cannot cancel: booking date is today or in the past.';
                } else {
                    // Disallow cancel if payment captured
                    $ps = $db->prepare("SELECT 1 FROM payments WHERE booking_id = ? AND status = 'captured' LIMIT 1");
                    $ps->execute([$booking_id]);
                    $hasPaid = (bool)$ps->fetchColumn();
                    if ($hasPaid) {
                        $error = 'Cannot cancel: payment has already been captured.';
                    } elseif (!in_array($booking['status'], ['pending','confirmed'])) {
                        $error = 'Only pending or confirmed bookings can be cancelled.';
                    } else {
                        // Cancel booking
                        $u = $db->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND user_id = ?");
                        if (!$error && $u->execute([$booking_id, $user_id])) {
                            $success = 'Your booking #' . (int)$booking_id . ' was cancelled.';

                            // Ensure notifications table exists and insert a notification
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
                                $title = 'Booking Cancelled';
                                $msg = 'You cancelled booking #' . (int)$booking_id . ' for package \"' . $booking['package_name'] . '\".';
                                $ins = $db->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, 'booking')");
                                $ins->execute([$user_id, $title, $msg]);
                            } catch (Exception $e) { /* ignore notification errors */ }
                        } elseif (!$error) {
                            $error = 'Failed to cancel the booking. Please try again.';
                        }
                    }
                }
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cancel Booking - Tourism Management</title>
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
        <?php if ($success): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
        <?php elseif ($error): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?></div>
        <?php else: ?>
            <div class="alert alert-warning"><i class="fas fa-question-circle"></i> No cancellation request received.</div>
        <?php endif; ?>

        <div class="d-grid gap-2 mt-4">
            <a class="btn btn-primary" href="dashboard.php"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
            <a class="btn btn-outline-secondary" href="packages.php"><i class="fas fa-search"></i> Browse Packages</a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
