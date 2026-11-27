<?php
require_once '../config/database.php';
session_start();

$database = new Database();
$db = $database->getConnection();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$package = null;
if ($id > 0) {
    $stmt = $db->prepare("SELECT * FROM packages WHERE id = ?");
    $stmt->execute([$id]);
    $package = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (!$package) {
    http_response_code(404);
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Package Not Found</title>';
    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">';
    echo '</head><body class="bg-light"><div class="container py-5 text-center">';
    echo '<h1 class="display-6">Package not found</h1><p class="text-muted">The package you are looking for does not exist.</p>';
    echo '<a class="btn btn-primary" href="packages.php">Back to Packages</a>';
    echo '</div></body></html>';
    exit;
}

// Local image map (same keys as on packages page)
$placeImageMap = [
    'taj'       => '/tourism/uploads/packages/tajmahal.jpg',
    'agra'      => '/tourism/uploads/packages/tajmahal.jpg',
    'jaipur'    => '/tourism/uploads/packages/jaipur.jpg',
    'rajasthan' => '/tourism/uploads/packages/jaipur.jpg',
    'varanasi'  => '/tourism/uploads/packages/varanasi.jpg',
    'kerala'    => '/tourism/uploads/packages/kerala backwater.jpg',
    'backwater' => '/tourism/uploads/packages/kerala backwater.jpg',
    'goa'       => '/tourism/uploads/packages/goq.jpg',
    'mysore'    => '/tourism/uploads/packages/mysore.jpg',
    'hampi'     => '/tourism/uploads/packages/hampiruins.jpg',
    'ladakh'    => '/tourism/uploads/packages/ladakh.jpg',
    'andaman'   => '/tourism/uploads/packages/andaman.jpg'
];

// Build related packages based on destination tokens
$related = [];
try {
    $tokens = [];
    $base = trim(($package['destination'] ?? '') . ' ' . ($package['package_name'] ?? ''));
    $norm = trim(preg_replace('/\s+/', ' ', str_replace(['\'','\"'], '', $base)));
    if ($norm !== '') {
        $tokens = array_values(array_filter(preg_split('/[\s,]+/', $norm), function($t){ return mb_strlen($t) >= 3; }));
    }
    if (!empty($tokens)) {
        $likes = [];
        $params = [];
        foreach ($tokens as $t) {
            $likes[] = '(package_name LIKE ? OR destination LIKE ?)';
            $like = '%' . $t . '%';
            $params[] = $like; $params[] = $like;
        }
        $where = implode(' OR ', $likes);
        // Exclude current package
        $query = "SELECT * FROM packages WHERE ($where) AND id <> ? ORDER BY created_at DESC LIMIT 6";
        $params[] = $id;
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $related = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    // If still empty, pull latest 6 as fallback
    if (empty($related)) {
        $stmt = $db->prepare('SELECT * FROM packages WHERE id <> ? ORDER BY created_at DESC LIMIT 6');
        $stmt->execute([$id]);
        $related = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) { /* ignore */ }

$isLoggedIn = isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($package['package_name']); ?> - Details</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .hero-img { height: 360px; object-fit: cover; border-radius: 12px; }
        .price-badge { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .package-image { height: 180px; object-fit: cover; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="../index.php"><i class="fas fa-plane"></i> Tourism Management</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="packages.php"><i class="fas fa-search"></i> Browse Packages</a>
                <?php if ($isLoggedIn): ?>
                    <a class="nav-link" href="dashboard.php"><i class="fas fa-user"></i> Dashboard</a>
                    <a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                <?php else: ?>
                    <a class="nav-link" href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <div class="mb-3">
            <a href="javascript:history.back()" class="text-decoration-none"><i class="fas fa-arrow-left"></i> Back</a>
        </div>

        <?php 
            $text = strtolower(trim(($package['destination'] ?? '') . ' ' . ($package['package_name'] ?? '')));
            $localImg = null; foreach ($placeImageMap as $k=>$v){ if ($text!=='' && strpos($text, $k)!==false){ $localImg=$v; break; }}
            $q = urlencode(trim(($package['destination'] ?? '') . ' ' . ($package['package_name'] ?? 'travel')));
            $imgSrc = !empty($package['image_url']) ? $package['image_url'] : ($localImg ?: 'https://source.unsplash.com/1200x600/?'.$q.'&sig=50');
        ?>
        <img src="<?php echo htmlspecialchars($imgSrc); ?>" class="w-100 hero-img mb-4"
             alt="<?php echo htmlspecialchars($package['package_name']); ?>"
             onerror="this.onerror=null;this.src='<?php echo $localImg ? $localImg : 'https://source.unsplash.com/1200x600/?'.$q.'&sig=51'; ?>';">

        <div class="row g-4">
            <div class="col-lg-8">
                <h1 class="h3 mb-1"><?php echo htmlspecialchars($package['package_name']); ?></h1>
                <div class="text-muted mb-3">
                    <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($package['destination']); ?>
                    &nbsp; • &nbsp;
                    <i class="fas fa-clock"></i> <?php echo htmlspecialchars($package['duration']); ?>
                </div>
                <div class="mb-3">
                    <span class="badge price-badge text-white">₹<?php echo number_format($package['price'], 0); ?> per person</span>
                </div>
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">About this package</h5>
                        <p class="card-text mb-0"><?php echo nl2br(htmlspecialchars($package['description'])); ?></p>
                    </div>
                </div>
                <div class="mt-3 d-flex gap-2">
                    <button class="btn btn-primary" onclick="bookPackage(<?php echo (int)$package['id']; ?>)"><i class="fas fa-calendar-check"></i> Book Now</button>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Quick info</h5>
                        <ul class="list-unstyled mb-0">
                            <li class="mb-2"><i class="fas fa-map text-primary"></i> Destination: <strong><?php echo htmlspecialchars($package['destination']); ?></strong></li>
                            <li class="mb-2"><i class="fas fa-clock text-primary"></i> Duration: <strong><?php echo htmlspecialchars($package['duration']); ?></strong></li>
                            <li class="mb-2"><i class="fas fa-rupee-sign text-success"></i> Price: <strong>₹<?php echo number_format($package['price'], 0); ?></strong></li>
                            <li class="mb-2"><i class="fas fa-calendar text-secondary"></i> Added: <strong><?php echo date('M d, Y', strtotime($package['created_at'])); ?></strong></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-5">
            <h4 class="mb-3">Related packages</h4>
            <?php if (empty($related)): ?>
                <p class="text-muted">No related packages found.</p>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($related as $r): ?>
                        <?php 
                            $t = strtolower(trim(($r['destination'] ?? '') . ' ' . ($r['package_name'] ?? '')));
                            $local = null; foreach ($placeImageMap as $k=>$v){ if ($t!=='' && strpos($t,$k)!==false){ $local=$v; break; }}
                            $qq = urlencode(trim(($r['destination'] ?? '') . ' ' . ($r['package_name'] ?? 'travel')));
                            $src = !empty($r['image_url']) ? $r['image_url'] : ($local ?: 'https://source.unsplash.com/600x400/?'.$qq.'&sig=60');
                        ?>
                        <div class="col-md-4 col-lg-3 mb-4">
                            <div class="card h-100">
                                <img src="<?php echo htmlspecialchars($src); ?>" class="card-img-top package-image"
                                     alt="<?php echo htmlspecialchars($r['package_name']); ?>"
                                     onerror="this.onerror=null;this.src='<?php echo $local ? $local : 'https://source.unsplash.com/600x400/?'.$qq.'&sig=61'; ?>';">
                                <div class="card-body d-flex flex-column">
                                    <div class="fw-semibold mb-1"><?php echo htmlspecialchars($r['package_name']); ?></div>
                                    <div class="text-muted small mb-2"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($r['destination']); ?></div>
                                    <div class="text-muted small mb-2"><i class="fas fa-clock"></i> <?php echo htmlspecialchars($r['duration']); ?></div>
                                    <div class="mt-auto d-grid gap-1">
                                        <a class="btn btn-sm btn-outline-primary" href="package_details.php?id=<?php echo (int)$r['id']; ?>"><i class="fas fa-eye"></i> View</a>
                                        <button class="btn btn-sm btn-primary" onclick="bookPackage(<?php echo (int)$r['id']; ?>)"><i class="fas fa-calendar-check"></i> Book</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Booking Modal (reused from packages page, simplified) -->
    <div class="modal fade" id="bookingModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Book Package</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="bookingForm" method="POST" action="process_booking.php">
                    <div class="modal-body">
                        <p id="pkgName" class="fw-semibold mb-2"></p>
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="form-label">Passengers</label>
                                <input type="number" class="form-control" id="passengers" name="total_passengers" value="1" min="1">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Date</label>
                                <input type="date" class="form-control" id="bookingDate" name="booking_date" required>
                            </div>
                        </div>
                        <input type="hidden" id="packageId" name="package_id" value="<?php echo (int)$package['id']; ?>">
                        <input type="hidden" id="totalAmount" name="total_amount" value="0">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Submit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const currentPackage = <?php echo json_encode($package); ?>;
        function bookPackage(pid){
            <?php if (!$isLoggedIn): ?>
                alert('Please login first to book a package.');
                window.location.href = 'login.php';
                return;
            <?php endif; ?>
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('bookingDate').min = today;
            document.getElementById('packageId').value = pid;
            document.getElementById('pkgName').textContent = currentPackage.package_name;
            const modal = new bootstrap.Modal(document.getElementById('bookingModal'));
            modal.show();
        }
        document.getElementById('bookingForm').addEventListener('submit', function(e){
            const p = parseInt(document.getElementById('passengers').value)||0;
            if (p <= 0) { e.preventDefault(); alert('Please select at least one passenger.'); }
            const total = p * parseFloat(currentPackage.price);
            document.getElementById('totalAmount').value = isNaN(total)?0:total;
        });
    </script>
</body>
</html>
