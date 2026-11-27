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
$success = '';
$error = '';

// Ensure feedback table exists
try {
    $db->exec("CREATE TABLE IF NOT EXISTS feedback (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
        comments TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");
} catch (Exception $e) { /* ignore */ }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
    $comments = trim($_POST['comments'] ?? '');
    if ($rating < 1 || $rating > 5) {
        $error = 'Please select a rating between 1 and 5.';
    } else {
        try {
            $stmt = $db->prepare("INSERT INTO feedback (user_id, rating, comments) VALUES (?, ?, ?)");
            $stmt->execute([$user_id, $rating, $comments]);
            $success = 'Thank you for your feedback!';
        } catch (PDOException $e) {
            $error = 'Failed to submit feedback. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Feedback - Tourism Management</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
  <style>
    .star { cursor: pointer; font-size: 1.5rem; color: #ddd; }
    .star.selected, .star.hover { color: #f5b301; }
  </style>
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
      <div class="card shadow-sm">
        <div class="card-body">
          <h5 class="card-title"><i class="fas fa-star"></i> Give Feedback</h5>

          <?php if ($success): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
          <?php elseif ($error): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?></div>
          <?php endif; ?>

          <form method="POST">
            <div class="mb-3">
              <label class="form-label">Rate your experience</label>
              <div id="stars" class="mb-1">
                <?php for ($i=1; $i<=5; $i++): ?>
                  <i class="fas fa-star star" data-value="<?php echo $i; ?>"></i>
                <?php endfor; ?>
              </div>
              <input type="hidden" name="rating" id="rating" value="0" />
            </div>
            <div class="mb-3">
              <label class="form-label">Comments (optional)</label>
              <textarea class="form-control" name="comments" rows="4" placeholder="Share any feedback or suggestions..."></textarea>
            </div>
            <div class="d-grid">
              <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Submit Feedback</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
  const stars = document.querySelectorAll('.star');
  const ratingInput = document.getElementById('rating');
  stars.forEach(star => {
    star.addEventListener('mouseenter', () => {
      const val = parseInt(star.dataset.value);
      stars.forEach(s => s.classList.toggle('hover', parseInt(s.dataset.value) <= val));
    });
    star.addEventListener('mouseleave', () => {
      stars.forEach(s => s.classList.remove('hover'));
    });
    star.addEventListener('click', () => {
      const val = parseInt(star.dataset.value);
      ratingInput.value = val;
      stars.forEach(s => s.classList.toggle('selected', parseInt(s.dataset.value) <= val));
    });
  });
</script>
</body>
</html>
