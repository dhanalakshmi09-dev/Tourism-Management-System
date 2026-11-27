<?php
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    header('Location: login.php');
    exit();
}

$booking_id = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;
$provider = isset($_GET['provider']) ? $_GET['provider'] : 'razorpay';

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Payment Failed</title>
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
  <div class="row justify-content-center">
    <div class="col-lg-6">
      <div class="alert alert-danger">
        <i class="fas fa-times-circle"></i> Your payment was not completed.
      </div>
      <p class="text-muted">Booking #<?php echo (int)$booking_id; ?> • Provider: <?php echo htmlspecialchars(ucfirst($provider)); ?></p>
      <div class="d-grid gap-2 mt-4">
        <a href="pay.php?booking_id=<?php echo (int)$booking_id; ?>" class="btn btn-primary"><i class="fas fa-redo"></i> Try Again</a>
        <a href="dashboard.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
