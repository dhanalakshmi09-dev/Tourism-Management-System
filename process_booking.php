<?php
require_once '../config/database.php';
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $package_id = $_POST['package_id'];
    // Virtual place fields (when booking was initiated from a place without a DB package)
    $virtual_place_name = trim($_POST['virtual_place_name'] ?? '');
    $virtual_destination = trim($_POST['virtual_destination'] ?? '');
    $virtual_duration = trim($_POST['virtual_duration'] ?? '');
    $virtual_price = isset($_POST['virtual_price']) ? (float)$_POST['virtual_price'] : null;
    $male_passengers = (int)$_POST['male_passengers'];
    $female_passengers = (int)$_POST['female_passengers'];
    $children_passengers = (int)$_POST['children_passengers'];
    $total_passengers = (int)$_POST['total_passengers'];
    $total_amount = (float)$_POST['total_amount'];
    $booking_date = $_POST['booking_date'];
    $special_requests = trim($_POST['special_requests']);

    // Validate input
    if ((empty($package_id) && ($virtual_place_name === '' || $virtual_destination === '' || $virtual_duration === '' || $virtual_price === null))
        || empty($booking_date) || $total_passengers <= 0) {
        $error = 'Please fill in all required fields and select at least one passenger.';
    } else {
        $database = new Database();
        $db = $database->getConnection();

        try {
            // If no package_id but virtual fields are present, create a package on-the-fly
            if (empty($package_id)) {
                $insPkg = $db->prepare("INSERT INTO packages (package_name, destination, duration, price, description, image_url, created_at) VALUES (?, ?, ?, ?, ?, NULL, NOW())");
                $desc = 'Auto-created from quick booking for ' . $virtual_destination;
                if ($special_requests) { $desc .= '. Notes: ' . $special_requests; }
                $insPkg->execute([
                    $virtual_place_name !== '' ? $virtual_place_name : ($virtual_destination . ' Experience'),
                    $virtual_destination,
                    $virtual_duration,
                    $virtual_price,
                    $desc
                ]);
                $package_id = $db->lastInsertId();
            }

            // Verify package exists and get price
            $query = "SELECT * FROM packages WHERE id = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$package_id]);
            $package = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$package) {
                $error = 'Invalid package selected.';
            } else {
                // Verify total amount calculation (fallback to package price)
                $calculated_amount = $total_passengers * (float)$package['price'];
                if (abs($calculated_amount - $total_amount) > 0.01) {
                    $error = 'Price calculation error. Please try again.';
                } else {
                    // Insert booking
                    $query = "INSERT INTO bookings (user_id, package_id, male_passengers, female_passengers, children_passengers, total_passengers, total_amount, booking_date, special_requests) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                    $stmt = $db->prepare($query);
                    
                    if ($stmt->execute([$user_id, $package_id, $male_passengers, $female_passengers, $children_passengers, $total_passengers, $total_amount, $booking_date, $special_requests])) {
                        $booking_id = $db->lastInsertId();
                        $success = "Booking request submitted successfully! Your booking ID is #$booking_id. Our admin will review and confirm your booking soon.";

                        // Create notifications table if not exists and insert a notification for this booking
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
                            $title = 'Booking Submitted';
                            $msg = 'Your booking #' . (int)$booking_id . ' has been submitted and is pending confirmation.';
                            $ins = $db->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, 'booking')");
                            $ins->execute([$user_id, $title, $msg]);
                        } catch (Exception $e) { /* ignore notification errors */ }
                    } else {
                        $error = 'Failed to submit booking request. Please try again.';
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
    <title>Booking Status - Tourism Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .status-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            background-color: #f8f9fa;
        }
        .status-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
                <i class="fas fa-plane"></i> Tourism Management
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="packages.php">
                    <i class="fas fa-arrow-left"></i> Back to Packages
                </a>
            </div>
        </div>
    </nav>

    <div class="status-container">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="status-card p-5 text-center">
                        <?php if ($success): ?>
                            <div class="text-success mb-4">
                                <i class="fas fa-check-circle fa-4x"></i>
                            </div>
                            <h2 class="text-success mb-3">Booking Submitted!</h2>
                            <div class="alert alert-success">
                                <?php echo $success; ?>
                            </div>
                            <p class="text-muted mb-4">
                                You will receive a confirmation email once the admin reviews your booking request.
                            </p>
                        <?php elseif ($error): ?>
                            <div class="text-danger mb-4">
                                <i class="fas fa-exclamation-triangle fa-4x"></i>
                            </div>
                            <h2 class="text-danger mb-3">Booking Failed</h2>
                            <div class="alert alert-danger">
                                <?php echo $error; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-warning mb-4">
                                <i class="fas fa-question-circle fa-4x"></i>
                            </div>
                            <h2 class="text-warning mb-3">Invalid Request</h2>
                            <p class="text-muted">No booking data received.</p>
                        <?php endif; ?>

                        <div class="d-grid gap-2">
                            <a href="packages.php" class="btn btn-primary">
                                <i class="fas fa-search"></i> Browse More Packages
                            </a>
                            <a href="../index.php" class="btn btn-outline-secondary">
                                <i class="fas fa-home"></i> Back to Home
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
