<?php
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    header('Location: login.php');
    exit();
}

$booking_id = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;
$provider = isset($_GET['provider']) ? $_GET['provider'] : 'razorpay';
$amount = isset($_GET['amount']) ? (float)$_GET['amount'] : 0.0;
$payment_id = isset($_GET['payment_id']) ? $_GET['payment_id'] : null;
$order_id = isset($_GET['order_id']) ? $_GET['order_id'] : null;
session_write_close();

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

// Basic validation: booking belongs to user
try {
    $q = $db->prepare("SELECT b.*, p.package_name FROM bookings b JOIN packages p ON p.id=b.package_id WHERE b.id = ? AND b.user_id = ?");
    $q->execute([$booking_id, $_SESSION['user_id']]);
    $booking = $q->fetch(PDO::FETCH_ASSOC);
    if (!$booking) { throw new Exception('Booking not found'); }
} catch (Exception $e) {
    http_response_code(404);
    echo 'Booking not found or access denied';
    exit;
}

// Insert payment as captured (scaffold; in production verify signature/webhooks)
$status = 'captured';
$currency = 'INR';
try {
    $ins = $db->prepare("INSERT INTO payments (booking_id, user_id, provider, order_id, payment_id, amount, currency, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $ins->execute([$booking_id, $_SESSION['user_id'], $provider, $order_id, $payment_id, $amount, $currency, $status]);
    $payment_row_id = $db->lastInsertId();

    // Update receipt URL to point to receipt page
    $receiptUrl = '/tourism/user/receipt.php?payment_id=' . $payment_row_id;
    $up = $db->prepare("UPDATE payments SET receipt_url = ? WHERE id = ?");
    $up->execute([$receiptUrl, $payment_row_id]);

    // Optional: set booking status to confirmed if it was pending
    if ($booking['status'] === 'pending') {
        $db->prepare("UPDATE bookings SET status = 'confirmed' WHERE id = ?")->execute([$booking_id]);
    }

    // Notification to user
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
        $title = 'Payment Successful';
        $msg = 'Your payment for booking #' . (int)$booking_id . ' (' . $booking['package_name'] . ') was successful.';
        $db->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, 'booking')")
           ->execute([$_SESSION['user_id'], $title, $msg]);
    } catch (Exception $e) { /* ignore */ }

    header('Location: receipt.php?payment_id=' . $payment_row_id);
    exit;
} catch (Exception $e) {
    header('Location: payment_failed.php?booking_id=' . (int)$booking_id . '&provider=' . urlencode($provider));
    exit;
}
