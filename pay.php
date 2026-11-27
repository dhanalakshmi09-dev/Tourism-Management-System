<?php
require_once '../config/database.php';
session_start();

// Require user login
if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    header('Location: login.php');
    exit();
}

$booking_id = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;
$as = isset($_GET['as']) ? $_GET['as'] : '';

$database = new Database();
$db = $database->getConnection();

// Load payment config
$paymentCfg = require __DIR__ . '/../config/payment.php';
$rzpKeyId = $paymentCfg['razorpay']['key_id'] ?? '';
$rzpKeySecret = $paymentCfg['razorpay']['key_secret'] ?? '';
$paypalClientId = $paymentCfg['paypal']['client_id'] ?? '';
$paypalMode = $paymentCfg['paypal']['mode'] ?? 'sandbox';

if ($booking_id <= 0) {
    http_response_code(400);
    echo 'Invalid booking id';
    exit;
}

// Fetch booking ensuring it belongs to the user unless as=admin
try {
    if ($as === 'admin' && isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
        $q = $db->prepare("SELECT b.*, u.full_name, u.email, u.id AS user_id, p.package_name FROM bookings b JOIN users u ON u.id=b.user_id JOIN packages p ON p.id=b.package_id WHERE b.id = ?");
        $q->execute([$booking_id]);
    } else {
        $q = $db->prepare("SELECT b.*, u.full_name, u.email, u.id AS user_id, p.package_name FROM bookings b JOIN users u ON u.id=b.user_id JOIN packages p ON p.id=b.package_id WHERE b.id = ? AND b.user_id = ?");
        $q->execute([$booking_id, $_SESSION['user_id']]);
    }
    $booking = $q->fetch(PDO::FETCH_ASSOC);
    if (!$booking) { throw new Exception('Booking not found'); }
} catch (Exception $e) {
    http_response_code(404);
    echo 'Booking not found or access denied';
    exit;
}

// Prevent payment for non-confirmed bookings
$canPay = ($booking['status'] === 'confirmed');

$amount = (float)$booking['total_amount'];
// Razorpay requires amount in paise and minimum 100 paise (INR 1.00)
$amountPaise = max(100, (int)round($amount * 100));
$displayAmount = number_format($amountPaise / 100, 2);
$currency = 'INR';

// Ensure payments table exists (scaffold)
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

// Optionally create a Razorpay order server-side when keys are present
$razorpayOrderId = '';
if (!empty($rzpKeyId) && !empty($rzpKeySecret)) {
    try {
        $orderPayload = [
            'amount' => $amountPaise, // paise
            'currency' => $currency,
            'receipt' => 'booking-' . $booking_id,
            'payment_capture' => 1,
            'notes' => [ 'package' => $booking['package_name'], 'user' => $booking['full_name'] ]
        ];
        $ch = curl_init('https://api.razorpay.com/v1/orders');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [ 'Content-Type: application/json' ],
            CURLOPT_POSTFIELDS => json_encode($orderPayload),
            CURLOPT_USERPWD => $rzpKeyId . ':' . $rzpKeySecret,
            CURLOPT_TIMEOUT => 20,
        ]);
        $resp = curl_exec($ch);
        if ($resp === false) {
            // You can log curl_error($ch) to a file for debugging in development
        } else {
            $data = json_decode($resp, true);
            if (is_array($data) && isset($data['id'])) { $razorpayOrderId = $data['id']; }
        }
        curl_close($ch);
    } catch (Exception $e) { /* ignore in UI; use logs in dev */ }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pay for Booking #<?php echo (int)$booking_id; ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand" href="../index.php"><i class="fas fa-plane"></i> Tourism Management</a>
  </div>
</nav>
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-6">
      <div class="card shadow-sm">
        <div class="card-body">
          <h5 class="card-title">Pay for Booking #<?php echo (int)$booking_id; ?></h5>
          <p class="text-muted mb-1"><strong>Package:</strong> <?php echo htmlspecialchars($booking['package_name']); ?></p>
          <p class="text-muted"><strong>Amount:</strong> ₹<?php echo $displayAmount; ?> (<?php echo $currency; ?>)</p>

          <?php if (!$canPay): ?>
            <div class="alert alert-warning">
              This booking is not confirmed yet. Real payment is disabled. For testing, use <strong>Simulate Success</strong> below.
            </div>
          <?php endif; ?>

          <?php if (empty($rzpKeyId)): ?>
            <div class="alert alert-secondary">
              Razorpay key is not configured. You can use <strong>Simulate Success</strong> for testing, or configure keys in <code>config/payment.php</code>.
            </div>
          <?php elseif (!empty($rzpKeyId) && empty($razorpayOrderId) && (isset($_GET['debug']) && $_GET['debug']=='1')): ?>
            <div class="alert alert-info">
              Proceeding without a server order. If you face failures, ensure PHP cURL is enabled and keys are valid to create Razorpay Orders.
            </div>
          <?php endif; ?>

          <div class="d-grid gap-3">
            <!-- Razorpay Button (requires server-side order integration for production) -->
            <a class="btn btn-outline-dark <?php echo (!$canPay || empty($rzpKeyId)) ? 'disabled' : ''; ?>" href="#" onclick="return startRazorpay();">
              <i class="fas fa-credit-card"></i> Pay with Razorpay (UPI/GPay supported)
            </a>

            <!-- PayPal Smart Buttons -->
            <div id="paypal-button-container"></div>

            <!-- Simulated payment for development (always enabled to allow testing) -->
            <a class="btn btn-success" href="payment_success.php?booking_id=<?php echo (int)$booking_id; ?>&provider=razorpay&amount=<?php echo $amount; ?>&sim=1">
              <i class="fas fa-vial"></i> Simulate Success (Dev)
            </a>
            <a class="btn btn-outline-danger" href="payment_failed.php?booking_id=<?php echo (int)$booking_id; ?>&provider=razorpay&sim=1">
              <i class="fas fa-times"></i> Simulate Failure (Dev)
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php if (!empty($rzpKeyId)): ?>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
function startRazorpay(){
  // In production, create an order on the server and use its order_id.
  var options = {
      key: '<?php echo addslashes($rzpKeyId); ?>',
      amount: <?php echo (int)$amountPaise; ?>, // in paise
      currency: '<?php echo $currency; ?>',
      name: 'Tourism Management',
      description: 'Booking #<?php echo (int)$booking_id; ?>',
      order_id: '<?php echo addslashes($razorpayOrderId); ?>',
      prefill: {
        name: '<?php echo addslashes($booking['full_name']); ?>',
        email: '<?php echo addslashes($booking['email']); ?>'
      },
      handler: function (response){
          // Redirect to success with details (for scaffold)
          window.location.href = 'payment_success.php?booking_id=<?php echo (int)$booking_id; ?>&provider=razorpay&amount=<?php echo $amount; ?>' +
            '&payment_id=' + encodeURIComponent(response.razorpay_payment_id || '') +
            '&order_id=' + encodeURIComponent(response.razorpay_order_id || '') +
            '&signature=' + encodeURIComponent(response.razorpay_signature || '');
      },
      modal: {
        ondismiss: function(){
          // optional: do nothing on dismiss
        }
      },
      theme: { color: '#3399cc' }
  };
  var rzp = new Razorpay(options);
  rzp.on('payment.failed', function (response){
    window.location.href = 'payment_failed.php?booking_id=<?php echo (int)$booking_id; ?>&provider=razorpay';
  });
  rzp.open();
  return false;
}
</script>
<?php endif; ?>

<?php if (!empty($paypalClientId)): ?>
<script src="https://www.paypal.com/sdk/js?client-id=<?php echo urlencode($paypalClientId); ?>&currency=INR&intent=capture&enable-funding=paypal"></script>
<script>
paypal.Buttons({
    createOrder: function(data, actions) {
        return actions.order.create({
            purchase_units: [{ amount: { value: '<?php echo $displayAmount; ?>', currency_code: 'INR' } }]
        });
    },
    onApprove: function(data, actions) {
        return actions.order.capture().then(function(details) {
            const paymentId = details.id;
            window.location.href = 'payment_success.php?booking_id=<?php echo (int)$booking_id; ?>&provider=paypal&amount=<?php echo $amount; ?>' +
                '&payment_id=' + encodeURIComponent(paymentId) + '&order_id=' + encodeURIComponent(data.orderID);
        });
    },
    onError: function(err) {
        window.location.href = 'payment_failed.php?booking_id=<?php echo (int)$booking_id; ?>&provider=paypal';
    }
}).render('#paypal-button-container');
</script>
<?php endif; ?>
</body>
</html>
