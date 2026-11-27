<?php
require_once '../config/session.php';
require_once '../config/database.php';

// Check if admin is logged in
requireAdminLogin();

// Get database connection
$database = new Database();
$db = $database->getConnection();

$message = '';
$messageType = '';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $booking_id = $_POST['booking_id'];
    $new_status = $_POST['status'];
    
    $query = "UPDATE bookings SET status = ? WHERE id = ?";
    $stmt = $db->prepare($query);
    
    if ($stmt->execute([$new_status, $booking_id])) {
        $message = "Booking status updated successfully!";
        $messageType = "success";

        // Create notifications table if not exists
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
        } catch (Exception $e) { /* ignore creation errors */ }

        // Fetch user and package info for notification
        try {
            $infoQ = $db->prepare("SELECT b.user_id, p.package_name FROM bookings b JOIN packages p ON p.id = b.package_id WHERE b.id = ?");
            $infoQ->execute([$booking_id]);
            $info = $infoQ->fetch(PDO::FETCH_ASSOC);
            if ($info) {
                $title = 'Booking ' . ucfirst($new_status);
                $msg = 'Your booking #' . (int)$booking_id . ' for package "' . $info['package_name'] . '" has been ' . $new_status . '.';
                $ins = $db->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, 'booking')");
                $ins->execute([$info['user_id'], $title, $msg]);
            }
        } catch (Exception $e) { /* ignore notification errors */ }
    } else {
        $message = "Failed to update booking status.";
        $messageType = "danger";
    }
}

// Get all bookings with user and package details
$query = "SELECT b.*, u.full_name, u.email, u.phone, p.package_name, p.destination, p.duration, p.price 
          FROM bookings b 
          JOIN users u ON b.user_id = u.id 
          JOIN packages p ON b.package_id = p.id 
          ORDER BY b.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get booking statistics
$stats_query = "SELECT 
    COUNT(*) as total_bookings,
    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_bookings,
    COUNT(CASE WHEN status = 'confirmed' THEN 1 END) as confirmed_bookings,
    COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_bookings,
    SUM(CASE WHEN status = 'confirmed' THEN total_amount ELSE 0 END) as total_revenue
    FROM bookings";
$stmt = $db->prepare($stats_query);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings - Tourism Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 15px 20px;
            border-radius: 10px;
            margin: 5px 10px;
            transition: all 0.3s ease;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            transform: translateX(5px);
        }
        .main-content {
            background-color: #f8f9fa;
            min-height: 100vh;
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            transition: transform 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .navbar-custom {
            background: white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .status-badge {
            font-size: 0.8em;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center text-white mb-4">
                        <h4><i class="fas fa-plane"></i> Tourism Admin</h4>
                        <small>Welcome, <?php echo $_SESSION['admin_username']; ?></small>
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="manage_packages.php">
                                <i class="fas fa-box"></i> Manage Packages
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="manage_bookings.php">
                                <i class="fas fa-calendar-check"></i> Manage Bookings
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <!-- Top Navigation -->
                <nav class="navbar navbar-expand-lg navbar-custom mb-4">
                    <div class="container-fluid">
                        <h1 class="h2 mb-0">Manage Bookings</h1>
                        <div class="navbar-nav ms-auto">
                            <span class="navbar-text">
                                <i class="fas fa-calendar-check"></i> Booking Management
                            </span>
                        </div>
                    </div>
                </nav>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card border-0">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col">
                                        <div class="text-xs font-weight-bold text-uppercase mb-1">Total Bookings</div>
                                        <div class="h5 mb-0 font-weight-bold"><?php echo $stats['total_bookings']; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-calendar-check fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card border-0" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col">
                                        <div class="text-xs font-weight-bold text-uppercase mb-1">Pending</div>
                                        <div class="h5 mb-0 font-weight-bold"><?php echo $stats['pending_bookings']; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-clock fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card border-0" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col">
                                        <div class="text-xs font-weight-bold text-uppercase mb-1">Confirmed</div>
                                        <div class="h5 mb-0 font-weight-bold"><?php echo $stats['confirmed_bookings']; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-check-circle fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card border-0" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col">
                                        <div class="text-xs font-weight-bold text-uppercase mb-1">Total Revenue</div>
                                        <div class="h5 mb-0 font-weight-bold">₹<?php echo number_format($stats['total_revenue'], 0); ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-rupee-sign fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bookings Table -->
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">All Booking Requests</h6>
                    </div>
                    <div class="card-body">
                        <?php if (empty($bookings)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No booking requests found.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Booking ID</th>
                                            <th>Customer</th>
                                            <th>Package</th>
                                            <th>Passengers</th>
                                            <th>Booking Date</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($bookings as $booking): ?>
                                            <?php
                                            // Find latest successful (captured) payment id for this booking
                                            $latestPaymentId = null;
                                            try {
                                                $pstmt = $db->prepare("SELECT id FROM payments WHERE booking_id = ? AND status = 'captured' ORDER BY created_at DESC LIMIT 1");
                                                $pstmt->execute([$booking['id']]);
                                                $prow = $pstmt->fetch(PDO::FETCH_ASSOC);
                                                if ($prow) { $latestPaymentId = $prow['id']; }
                                            } catch (Exception $e) { /* payments table might not exist yet */ }
                                            ?>
                                            <tr>
                                                <td>#<?php echo $booking['id']; ?></td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($booking['full_name']); ?></strong><br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($booking['email']); ?></small>
                                                    <?php if ($booking['phone']): ?>
                                                        <br><small class="text-muted"><?php echo htmlspecialchars($booking['phone']); ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($booking['package_name']); ?></strong><br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($booking['destination']); ?></small><br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($booking['duration']); ?></small>
                                                </td>
                                                <td>
                                                    <small>
                                                        Male: <?php echo $booking['male_passengers']; ?><br>
                                                        Female: <?php echo $booking['female_passengers']; ?><br>
                                                        Children: <?php echo $booking['children_passengers']; ?><br>
                                                        <strong>Total: <?php echo $booking['total_passengers']; ?></strong>
                                                    </small>
                                                </td>
                                                <td><?php echo date('M d, Y', strtotime($booking['booking_date'])); ?></td>
                                                <td>₹<?php echo number_format($booking['total_amount'], 2); ?></td>
                                                <td>
                                                    <?php
                                                    $statusClass = '';
                                                    switch ($booking['status']) {
                                                        case 'pending':
                                                            $statusClass = 'bg-warning';
                                                            break;
                                                        case 'confirmed':
                                                            $statusClass = 'bg-success';
                                                            break;
                                                        case 'cancelled':
                                                            $statusClass = 'bg-danger';
                                                            break;
                                                    }
                                                    ?>
                                                    <span class="badge <?php echo $statusClass; ?> status-badge">
                                                        <?php echo ucfirst($booking['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-primary" onclick="viewBooking(<?php echo htmlspecialchars(json_encode($booking)); ?>)">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <?php if ($booking['status'] === 'pending'): ?>
                                                        <form method="POST" style="display: inline;">
                                                            <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                            <input type="hidden" name="status" value="confirmed">
                                                            <button type="submit" name="update_status" class="btn btn-sm btn-success" onclick="return confirm('Confirm this booking?')">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                        </form>
                                                        <form method="POST" style="display: inline;">
                                                            <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                            <input type="hidden" name="status" value="cancelled">
                                                            <button type="submit" name="update_status" class="btn btn-sm btn-danger" onclick="return confirm('Cancel this booking?')">
                                                                <i class="fas fa-times"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <a href="../user/pay.php?booking_id=<?php echo $booking['id']; ?>&as=admin" class="btn btn-sm btn-outline-dark" title="Collect Payment">
                                                        <i class="fas fa-credit-card"></i>
                                                    </a>
                                                    <?php if ($latestPaymentId): ?>
                                                        <a href="../user/receipt.php?payment_id=<?php echo $latestPaymentId; ?>" class="btn btn-sm btn-outline-secondary" title="Download Receipt" target="_blank">
                                                            <i class="fas fa-file-invoice"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Booking Details Modal -->
    <div class="modal fade" id="bookingModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Booking Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="bookingDetails">
                    <!-- Booking details will be populated by JavaScript -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function viewBooking(booking) {
            const modalBody = document.getElementById('bookingDetails');
            modalBody.innerHTML = `
                <div class="row">
                    <div class="col-md-6">
                        <h6>Customer Information</h6>
                        <p><strong>Name:</strong> ${booking.full_name}</p>
                        <p><strong>Email:</strong> ${booking.email}</p>
                        <p><strong>Phone:</strong> ${booking.phone || 'Not provided'}</p>
                    </div>
                    <div class="col-md-6">
                        <h6>Package Information</h6>
                        <p><strong>Package:</strong> ${booking.package_name}</p>
                        <p><strong>Destination:</strong> ${booking.destination}</p>
                        <p><strong>Duration:</strong> ${booking.duration}</p>
                        <p><strong>Price per Person:</strong> ₹${parseFloat(booking.price).toLocaleString()}</p>
                    </div>
                </div>
                <hr>
                <div class="row">
                    <div class="col-md-6">
                        <h6>Passenger Details</h6>
                        <p><strong>Male Passengers:</strong> ${booking.male_passengers}</p>
                        <p><strong>Female Passengers:</strong> ${booking.female_passengers}</p>
                        <p><strong>Children (Under 12):</strong> ${booking.children_passengers}</p>
                        <p><strong>Total Passengers:</strong> ${booking.total_passengers}</p>
                    </div>
                    <div class="col-md-6">
                        <h6>Booking Information</h6>
                        <p><strong>Booking Date:</strong> ${new Date(booking.booking_date).toLocaleDateString()}</p>
                        <p><strong>Total Amount:</strong> ₹${parseFloat(booking.total_amount).toLocaleString()}</p>
                        <p><strong>Status:</strong> <span class="badge bg-${booking.status === 'pending' ? 'warning' : booking.status === 'confirmed' ? 'success' : 'danger'}">${booking.status.charAt(0).toUpperCase() + booking.status.slice(1)}</span></p>
                        <p><strong>Requested On:</strong> ${new Date(booking.created_at).toLocaleString()}</p>
                    </div>
                </div>
                ${booking.special_requests ? `
                <hr>
                <h6>Special Requests</h6>
                <p>${booking.special_requests}</p>
                ` : ''}
            `;
            
            const modal = new bootstrap.Modal(document.getElementById('bookingModal'));
            modal.show();
        }
    </script>
</body>
</html>
