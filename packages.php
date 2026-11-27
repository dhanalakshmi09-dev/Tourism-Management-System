<?php
require_once '../config/database.php';
session_start();

// Get database connection
$database = new Database();
$db = $database->getConnection();
// -- unified search/filter/sort logic below --

// Handle search query with related-term matching
$search   = isset($_GET['q']) ? trim($_GET['q']) : '';
// Disable search feature globally
$search = '';

// Helper to normalize numeric inputs like "10,000" -> 10000
function normalize_amount($val) {
    if (!isset($val)) return null;
    if ($val === '') return null;
    if (is_numeric($val)) return (float)$val;
    $clean = str_replace([',', ' '], '', (string)$val);
    return $clean !== '' && is_numeric($clean) ? (float)$clean : null;
}

$minPrice = normalize_amount($_GET['min_price'] ?? null);
$maxPrice = normalize_amount($_GET['max_price'] ?? null);
$amount   = normalize_amount($_GET['amount'] ?? null); // exact price filter
$sort     = isset($_GET['sort']) ? $_GET['sort'] : '';
if ($search !== '') {
    // Normalize search: remove extra spaces and punctuation like commas
    $normalized = trim(preg_replace('/\s+/', ' ', str_replace(['\'', '"'], '', $search)));
    $tokens = array_values(array_filter(preg_split('/[\s,]+/', $normalized), function($t){ return mb_strlen($t) >= 2; }));

    if (!empty($tokens)) {
        // Build dynamic WHERE: (package_name LIKE ? OR destination LIKE ?) for each token joined by OR
        $likes = [];
        $params = [];
        $scoreParts = [];
        foreach ($tokens as $t) {
            $likes[] = "(package_name LIKE ? OR destination LIKE ?)";
            $like = '%' . $t . '%';
            $params[] = $like; $params[] = $like;
            // relevance scoring: name match counts more than destination
            $scoreParts[] = "(CASE WHEN package_name LIKE ? THEN 2 ELSE 0 END + CASE WHEN destination LIKE ? THEN 1 ELSE 0 END)";
            $params[] = $like; $params[] = $like; // params for score
        }
        // Optional price filters
        $priceWhere = [];
        if ($minPrice !== null) { $priceWhere[] = 'price >= ?'; $params[] = $minPrice; }
        if ($maxPrice !== null) { $priceWhere[] = 'price <= ?'; $params[] = $maxPrice; }
        if ($amount !== null)  { $priceWhere[] = 'price = ?';   $params[] = $amount; }
        $where = implode(' OR ', $likes);
        $fullWhere = '(' . $where . ')';
        if (!empty($priceWhere)) { $fullWhere .= ' AND ' . implode(' AND ', $priceWhere); }

        // Sorting
        $orderBy = 'created_at DESC';
        if ($sort === 'price_asc') $orderBy = 'price ASC';
        else if ($sort === 'price_desc') $orderBy = 'price DESC';
        else if ($sort === 'latest') $orderBy = 'created_at DESC';
        // default relevance order when no explicit sort
        if ($sort === '' && !empty($scoreParts)) {
            $scoreSql = implode(' + ', $scoreParts);
            $orderBy = 'relevance DESC, created_at DESC';
            $query = "SELECT *, ($scoreSql) AS relevance FROM packages WHERE $fullWhere ORDER BY $orderBy";
        } else {
            $query = "SELECT * FROM packages WHERE $fullWhere ORDER BY $orderBy";
        }
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $packages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // If no results, try SOUNDEX fallback on first token (approximate match)
        if (empty($packages)) {
            $first = $tokens[0];
            $query = "SELECT * FROM packages 
                      WHERE SOUNDEX(package_name) = SOUNDEX(?) 
                         OR SOUNDEX(destination) = SOUNDEX(?)
                      ORDER BY created_at DESC";
            $stmt = $db->prepare($query);
            $stmt->execute([$first, $first]);
            $packages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } else {
        // fallback to simple LIKE on whole query
        $like = '%' . $search . '%';
        $params = [$like, $like, $like, $like]; // for WHERE and score
        $priceWhere = [];
        if ($minPrice !== null) { $priceWhere[] = 'price >= ?'; $params[] = $minPrice; }
        if ($maxPrice !== null) { $priceWhere[] = 'price <= ?'; $params[] = $maxPrice; }
        if ($amount !== null)  { $priceWhere[] = 'price = ?';   $params[] = $amount; }
        $orderBy = 'created_at DESC';
        if ($sort === 'price_asc') $orderBy = 'price ASC';
        else if ($sort === 'price_desc') $orderBy = 'price DESC';
        else if ($sort === 'latest') $orderBy = 'created_at DESC';
        $where = '(package_name LIKE ? OR destination LIKE ?)';
        if (!empty($priceWhere)) { $where .= ' AND ' . implode(' AND ', $priceWhere); }
        if ($sort === '') {
            $query = "SELECT *, ((CASE WHEN package_name LIKE ? THEN 2 ELSE 0 END + CASE WHEN destination LIKE ? THEN 1 ELSE 0 END)) AS relevance FROM packages WHERE $where ORDER BY relevance DESC, created_at DESC";
        } else {
            $query = "SELECT * FROM packages WHERE $where ORDER BY $orderBy";
        }
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $packages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} else {
    // No search – still allow price filters and sorting
    $where = [];
    $params = [];
    if ($minPrice !== null) { $where[] = 'price >= ?'; $params[] = $minPrice; }
    if ($maxPrice !== null) { $where[] = 'price <= ?'; $params[] = $maxPrice; }
    if ($amount !== null)  { $where[] = 'price = ?';   $params[] = $amount; }
    $whereSql = !empty($where) ? ('WHERE ' . implode(' AND ', $where)) : '';
    $orderBy = 'created_at DESC';
    if ($sort === 'price_asc') $orderBy = 'price ASC';
    else if ($sort === 'price_desc') $orderBy = 'price DESC';
    else if ($sort === 'latest') $orderBy = 'created_at DESC';
    $query = "SELECT * FROM packages $whereSql ORDER BY $orderBy";
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $packages = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Ensure specific popular places appear in Browse as virtual packages (no DB entry)
// These are display-only and will use place quick booking or best-match booking
try {
    $mustHave = [
        [
            'id' => 'v_ag_taj',
            'package_name' => 'Taj Mahal Experience',
            'destination' => 'Agra',
            'duration' => '3 DAYS',
            'price' => 5000,
            'description' => 'Explore the Taj Mahal and Agra Fort with guided tours.',
            'created_at' => date('Y-m-d H:i:s'),
            'is_virtual' => true
        ],
        [
            'id' => 'v_var',
            'package_name' => 'Varanasi Ghats Spiritual Tour',
            'destination' => 'Varanasi',
            'duration' => '4 DAYS',
            'price' => 8000,
            'description' => 'Experience Ganga Aarti, temple visits, and ghats of Varanasi.',
            'created_at' => date('Y-m-d H:i:s'),
            'is_virtual' => true
        ],
        [
            'id' => 'v_hampi',
            'package_name' => 'Hampi Ruins Heritage Trail',
            'destination' => 'Hampi',
            'duration' => '3 DAYS',
            'price' => 7000,
            'description' => 'Discover the UNESCO World Heritage ruins of Hampi.',
            'created_at' => date('Y-m-d H:i:s'),
            'is_virtual' => true
        ],
        [
            'id' => 'v_ladakh',
            'package_name' => 'Leh–Ladakh Adventure',
            'destination' => 'Ladakh',
            'duration' => '6 DAYS',
            'price' => 20000,
            'description' => 'Breathtaking landscapes, monasteries, and high passes in Ladakh.',
            'created_at' => date('Y-m-d H:i:s'),
            'is_virtual' => true
        ],
        [
            'id' => 'v_andaman',
            'package_name' => 'Andaman Islands Getaway',
            'destination' => 'Andaman',
            'duration' => '5 DAYS',
            'price' => 18000,
            'description' => 'Pristine beaches, water sports, and island hopping in Andaman.',
            'created_at' => date('Y-m-d H:i:s'),
            'is_virtual' => true
        ],
    ];
    // Helper: check if destination already present in DB packages
    $existingText = strtolower(implode(' | ', array_map(function($p){
        return ($p['destination'] ?? '') . ' ' . ($p['package_name'] ?? '');
    }, $packages)));
    foreach ($mustHave as $v) {
        $needle = strtolower($v['destination']);
        if ($needle && strpos($existingText, $needle) === false) {
            // Respect any active price filters
            $priceOk = true;
            if ($minPrice !== null && $v['price'] < $minPrice) $priceOk = false;
            if ($maxPrice !== null && $v['price'] > $maxPrice) $priceOk = false;
            if ($amount   !== null && (float)$v['price'] !== (float)$amount) $priceOk = false;
            if ($priceOk) {
                $packages[] = $v; // append virtual
            }
        }
    }
} catch (Exception $ignored) { /* noop */ }

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true;

// Build recommended packages list (simple heuristic)
$recommendedPackages = [];
try {
    if ($isLoggedIn && isset($_SESSION['user_id'])) {
        // Try to recommend by last booked destination
        $rq = $db->prepare("SELECT p.destination
                            FROM bookings b
                            JOIN packages p ON p.id = b.package_id
                            WHERE b.user_id = ?
                            ORDER BY b.created_at DESC
                            LIMIT 1");
        $rq->execute([$_SESSION['user_id']]);
        $last = $rq->fetch(PDO::FETCH_ASSOC);
        if ($last && !empty($last['destination'])) {
            $rs = $db->prepare("SELECT * FROM packages WHERE destination = ? ORDER BY created_at DESC LIMIT 3");
            $rs->execute([$last['destination']]);
            $recommendedPackages = $rs->fetchAll(PDO::FETCH_ASSOC);
        }
    }
    // Fallback: latest 3 packages
    if (!$recommendedPackages) {
        $rs = $db->prepare("SELECT * FROM packages ORDER BY created_at DESC LIMIT 3");
        $rs->execute();
        $recommendedPackages = $rs->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    // Graceful fallback if bookings table doesn't exist
    try {
        $rs = $db->prepare("SELECT * FROM packages ORDER BY created_at DESC LIMIT 3");
        $rs->execute();
        $recommendedPackages = $rs->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $ignored) {
        $recommendedPackages = [];
    }
}

// Merge packages for JS use (exclude virtuals to avoid booking non-DB items)
$packagesForJs = [];
$byId = [];
foreach ($packages as $p) {
    if (empty($p['is_virtual'])) {
        $byId[$p['id']] = $p;
    }
}
foreach ($recommendedPackages as $rp) {
    $byId[$rp['id']] = $rp;
}
$packagesForJs = array_values($byId);

// Static Top Tourist Places using local uploads (adjust paths if app root differs)
$topTouristPlaces = [
    ['name' => 'Taj Mahal, Agra',     'image' => '/tourism/uploads/packages/tajmahal.jpg'],
    ['name' => 'Jaipur, Rajasthan',   'image' => '/tourism/uploads/packages/jaipur.jpg'],
    ['name' => 'Varanasi Ghats',      'image' => '/tourism/uploads/packages/varanasi.jpg'],
    ['name' => 'Backwaters, Kerala',  'image' => '/tourism/uploads/packages/kerala backwater.jpg'],
    ['name' => 'Goa Beaches',         'image' => '/tourism/uploads/packages/goq.jpg'],
    ['name' => 'Mysore Palace',       'image' => '/tourism/uploads/packages/mysore.jpg'],
    ['name' => 'Hampi Ruins',         'image' => '/tourism/uploads/packages/hampiruins.jpg'],
    ['name' => 'Leh-Ladakh',          'image' => '/tourism/uploads/packages/ladakh.jpg'],
    ['name' => 'Andaman Islands',     'image' => '/tourism/uploads/packages/andaman.jpg']
    // Optionally add 'Rishikesh' when its image is uploaded
];

// Map popular place keywords to local uploaded images for recommended fallback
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tourism Packages - Tourism Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .package-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            height: 100%;
        }
        .package-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .package-image {
            height: 200px;
            object-fit: cover;
        }
        .price-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .hero-section {
            background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('https://images.unsplash.com/photo-1488646953014-85cb44e25828?ixlib=rb-4.0.3&auto=format&fit=crop&w=1950&q=80');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 100px 0;
        }
        .thumb-row {
            display: flex;
            gap: 6px;
            margin-top: 8px;
        }
        .thumb-img {
            width: 64px;
            height: 48px;
            object-fit: cover;
            border-radius: 4px;
            border: 1px solid rgba(0,0,0,0.08);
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
                <a class="nav-link" href="../index.php">
                    <i class="fas fa-home"></i> Home
                </a>
                <?php if ($isLoggedIn): ?>
                    <a class="nav-link" href="dashboard.php">
                        <i class="fas fa-user"></i> Dashboard
                    </a>
                    <span class="navbar-text me-3">
                        Welcome, <?php echo htmlspecialchars($_SESSION['user_full_name']); ?>!
                    </span>
                    <a class="nav-link" href="logout.php">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                <?php else: ?>
                    <a class="nav-link" href="login.php">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </a>
                    <a class="nav-link" href="register.php">
                        <i class="fas fa-user-plus"></i> Register
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section text-center">
        <div class="container">
            <h1 class="display-4 mb-4">Explore Amazing Destinations</h1>
            <p class="lead">Discover our carefully curated tourism packages for unforgettable experiences</p>
        </div>
    </section>

    <!-- Recommended Section -->
    <?php if (!empty($recommendedPackages)): ?>
    <section class="py-5 bg-light">
        <div class="container">
            <div class="d-flex justify-content-between align-items-end mb-3">
                <div>
                    <h2 class="h3 mb-1">Recommended for you</h2>
                    <p class="text-muted mb-0">Based on your interests and latest packages</p>
                </div>
                <a href="#browse" class="btn btn-sm btn-outline-primary"><i class="fas fa-compass"></i> Explore all</a>
            </div>
            <div class="row">
                <?php foreach ($recommendedPackages as $rec): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card package-card border-0 shadow h-100">
                            <?php 
                                $recQuery = urlencode(trim(($rec['destination'] ?? '') . ' ' . ($rec['package_name'] ?? 'travel')));
                                $recText  = strtolower(trim(($rec['destination'] ?? '') . ' ' . ($rec['package_name'] ?? '')));
                                $recLocal = null;
                                foreach ($placeImageMap as $k => $v) {
                                    if ($recText !== '' && strpos($recText, strtolower($k)) !== false) { $recLocal = $v; break; }
                                }
                            ?>
                            <?php if (!empty($rec['image_url'])): ?>
                                <img src="<?php echo htmlspecialchars($rec['image_url']); ?>"
                                     class="card-img-top package-image"
                                     alt="<?php echo htmlspecialchars($rec['package_name']); ?>"
                                     onerror="this.onerror=null;this.src='<?php echo $recLocal ? $recLocal : "https://source.unsplash.com/600x400/?$recQuery&sig=10"; ?>';">
                            <?php elseif (!empty($recLocal)): ?>
                                <img src="<?php echo htmlspecialchars($recLocal); ?>"
                                     class="card-img-top package-image"
                                     alt="<?php echo htmlspecialchars($rec['package_name']); ?>"
                                     onerror="this.onerror=null;this.src='https://source.unsplash.com/600x400/?<?php echo $recQuery; ?>&sig=11';">
                            <?php else: ?>
                                <img src="https://source.unsplash.com/600x400/?<?php echo $recQuery; ?>&sig=12"
                                     class="card-img-top package-image"
                                     alt="<?php echo htmlspecialchars($rec['package_name']); ?>">
                            <?php endif; ?>
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h5 class="card-title mb-0"><?php echo htmlspecialchars($rec['package_name']); ?></h5>
                                    <span class="badge price-badge text-white">₹<?php echo number_format($rec['price'], 0); ?></span>
                                </div>
                                <div class="mb-3">
                                    <small class="text-muted">
                                        <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($rec['destination']); ?>
                                    </small>
                                    <br>
                                    <small class="text-muted">
                                        <i class="fas fa-clock"></i> <?php echo htmlspecialchars($rec['duration']); ?>
                                    </small>
                                </div>
                                <p class="card-text text-muted">
                                    <?php 
                                    $desc = htmlspecialchars($rec['description']);
                                    echo strlen($desc) > 100 ? substr($desc, 0, 100) . '...' : $desc;
                                    ?>
                                </p>
                                <div class="mt-auto d-grid">
                                    <button class="btn btn-outline-primary" onclick="bookPackage(<?php echo (int)$rec['id']; ?>)">
                                        <i class="fas fa-calendar-check"></i> Book Now
                                    </button>
                                </div>
                            </div>
                            <div class="card-footer bg-transparent">
                                <small class="text-muted">
                                    <i class="fas fa-calendar"></i> Added on <?php echo date('M d, Y', strtotime($rec['created_at'])); ?>
                                </small>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Exact Amount Filter (Shown below recommended packages) -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body py-3">
                    <form method="GET" action="packages.php#browse" class="row g-2 align-items-center">
                        <div class="col-auto">
                            <label class="col-form-label col-form-label-sm fw-semibold"><i class="fas fa-rupee-sign"></i> Show packages with amount</label>
                        </div>
                        <div class="col-auto">
                            <input type="number" step="0.01" class="form-control form-control-sm" name="amount" placeholder="e.g., 3000" value="<?php echo $amount!==null?htmlspecialchars($amount):''; ?>">
                        </div>
                        <div class="col-auto">
                            <button class="btn btn-sm btn-primary" type="submit"><i class="fas fa-filter"></i> Filter</button>
                            <a class="btn btn-sm btn-outline-secondary" href="packages.php#browse">Clear</a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Top Tourist Places -->
            <div class="d-flex justify-content-between align-items-end mt-4 mb-2">
                <h3 class="h5 mb-0">Top tourist places</h3>
                <span class="text-muted small">Handpicked highlights</span>
            </div>
            <div class="row">
                <?php foreach ($topTouristPlaces as $place): ?>
                    <?php $primaryName = trim(explode(',', $place['name'])[0]); $placeQuery = urlencode($primaryName); ?>
                    <div class="col-6 col-md-4 col-lg-3 mb-3">
                        <div class="card package-card border-0 shadow h-100">
                            <img src="<?php echo htmlspecialchars($place['image']); ?>"
                                 class="card-img-top package-image"
                                 alt="<?php echo htmlspecialchars($place['name']); ?>"
                                 onerror="this.onerror=null;this.src='https://source.unsplash.com/600x400/?<?php echo $placeQuery; ?>&sig=30';">
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h6 class="card-title mb-0"><?php echo htmlspecialchars($place['name']); ?></h6>
                                </div>
                                <p class="card-text text-muted small">Discover curated experiences in <?php echo htmlspecialchars($place['name']); ?>. Choose your budget and see matching packages.</p>
                                <div class="mt-auto d-grid">
                                    <div class="d-grid gap-2">
                                        <a class="btn btn-outline-primary" href="packages.php#browse">
                                            <i class="fas fa-eye"></i> View packages
                                        </a>
                                        <button type="button" class="btn btn-primary" onclick="openPlaceBooking('<?php echo htmlspecialchars(addslashes($primaryName)); ?>')">
                                            <i class="fas fa-calendar-check"></i> Book Now
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Packages Section -->
    <section class="py-5">
        <div class="container">
            <div class="mb-4" id="browse">
                <div class="row align-items-end g-2">
                    <div class="col-md-8">
                        <h2 class="display-6 mb-1">Browse Packages</h2>
                        <p class="text-muted mb-0">Explore our latest packages</p>
                    </div>
                    <div class="col-md-4">
                        <form method="GET" action="packages.php#browse">
                            <div class="row g-2">
                                <div class="col-6">
                                    <input type="number" step="0.01" class="form-control form-control-sm" name="min_price" placeholder="Min price" value="<?php echo $minPrice!==null?htmlspecialchars($minPrice):''; ?>">
                                </div>
                                <div class="col-6">
                                    <input type="number" step="0.01" class="form-control form-control-sm" name="max_price" placeholder="Max price" value="<?php echo $maxPrice!==null?htmlspecialchars($maxPrice):''; ?>">
                                </div>
                                <div class="col-12 d-flex gap-2">
                                    <button class="btn btn-sm btn-primary" type="submit"><i class="fas fa-filter"></i> Apply</button>
                                    <a class="btn btn-sm btn-outline-secondary" href="packages.php#browse">Clear</a>
                                </div>
                                <div class="col-12">
                                    <div class="d-flex flex-wrap gap-2 mt-1">
                                        <a class="btn btn-xs btn-outline-primary" href="packages.php?min_price=1000&max_price=3000#browse">₹1,000–₹3,000</a>
                                        <a class="btn btn-xs btn-outline-primary" href="packages.php?min_price=3000&max_price=10000#browse">₹3,000–₹10,000</a>
                                        <a class="btn btn-xs btn-outline-primary" href="packages.php?min_price=10000&max_price=20000#browse">₹10,000–₹20,000</a>
                                        <a class="btn btn-xs btn-outline-primary" href="packages.php?min_price=10000&max_price=40000#browse">₹10,000–₹40,000</a>
                                        <a class="btn btn-xs btn-outline-primary" href="packages.php?max_price=3000#browse">Under ₹3,000</a>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <?php if (empty($packages)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-box fa-4x text-muted mb-4"></i>
                    <h3 class="text-muted">No packages available at the moment</h3>
                    <p class="text-muted">Please check back later for exciting travel packages!</p>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($packages as $package): ?>
                        <div class="col-lg-4 col-md-6 mb-4">
                            <div class="card package-card border-0 shadow">
                                <?php 
                                    $pkgQuery = urlencode(trim(($package['destination'] ?? '') . ' ' . ($package['package_name'] ?? 'travel')));
                                    $pkgText  = strtolower(trim(($package['destination'] ?? '') . ' ' . ($package['package_name'] ?? '')));
                                    $pkgLocal = null;
                                    foreach ($placeImageMap as $k => $v) {
                                        if ($pkgText !== '' && strpos($pkgText, strtolower($k)) !== false) { $pkgLocal = $v; break; }
                                    }
                                ?>
                                <?php if (!empty($package['image_url'])): ?>
                                    <img src="<?php echo htmlspecialchars($package['image_url']); ?>" 
                                         class="card-img-top package-image" 
                                         alt="<?php echo htmlspecialchars($package['package_name']); ?>"
                                         onerror="this.onerror=null;this.src='<?php echo $pkgLocal ? $pkgLocal : "https://source.unsplash.com/600x400/?$pkgQuery&sig=20"; ?>';">
                                <?php elseif (!empty($pkgLocal)): ?>
                                    <img src="<?php echo htmlspecialchars($pkgLocal); ?>" 
                                         class="card-img-top package-image" 
                                         alt="<?php echo htmlspecialchars($package['package_name']); ?>"
                                         onerror="this.onerror=null;this.src='https://source.unsplash.com/600x400/?<?php echo $pkgQuery; ?>&sig=21';">
                                <?php else: ?>
                                    <img src="https://source.unsplash.com/600x400/?<?php echo $pkgQuery; ?>&sig=22" 
                                         class="card-img-top package-image" 
                                         alt="<?php echo htmlspecialchars($package['package_name']); ?>">
                                <?php endif; ?>
                                
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h5 class="card-title mb-0"><?php echo htmlspecialchars($package['package_name']); ?></h5>
                                        <span class="badge price-badge text-white">₹<?php echo number_format($package['price'], 0); ?></span>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <small class="text-muted">
                                            <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($package['destination']); ?>
                                        </small>
                                        <br>
                                        <small class="text-muted">
                                            <i class="fas fa-clock"></i> <?php echo htmlspecialchars($package['duration']); ?>
                                        </small>
                                        <?php 
                                            $destQuery = urlencode($package['destination']);
                                            // Prefer local place image for all thumbnails when available
                                            $thumbLocal = isset($pkgLocal) && !empty($pkgLocal) ? str_replace(' ', '%20', $pkgLocal) : null;
                                            if ($thumbLocal) {
                                                $thumbFirst = $thumbLocal;
                                                $thumbU1 = $thumbLocal;
                                                $thumbU2 = $thumbLocal;
                                            } else {
                                                // Use Unsplash variants when no local image mapping
                                                $thumbFirst = "https://source.unsplash.com/64x48/?$destQuery&sig=1";
                                                $thumbU1 = "https://source.unsplash.com/64x48/?$destQuery,landmark&sig=2";
                                                $thumbU2 = "https://source.unsplash.com/64x48/?$destQuery,scenery&sig=3";
                                            }
                                        ?>
                                        <div class="thumb-row">
                                            <img class="thumb-img" src="<?php echo $thumbFirst; ?>" alt="<?php echo htmlspecialchars($package['destination']); ?> image 1"
                                                 onerror="this.onerror=null;this.src='https://source.unsplash.com/64x48/?<?php echo $destQuery; ?>&sig=101';">
                                            <img class="thumb-img" src="<?php echo $thumbU1; ?>" alt="<?php echo htmlspecialchars($package['destination']); ?> image 2"
                                                 onerror="this.onerror=null;this.src='https://source.unsplash.com/64x48/?<?php echo $destQuery; ?>&sig=102';">
                                            <img class="thumb-img" src="<?php echo $thumbU2; ?>" alt="<?php echo htmlspecialchars($package['destination']); ?> image 3"
                                                 onerror="this.onerror=null;this.src='https://source.unsplash.com/64x48/?<?php echo $destQuery; ?>&sig=103';">
                                        </div>
                                    </div>
                                    
                                    <p class="card-text text-muted">
                                        <?php 
                                        $description = htmlspecialchars($package['description']);
                                        echo strlen($description) > 100 ? substr($description, 0, 100) . '...' : $description;
                                        ?>
                                    </p>
                                    
                                    <div class="d-grid gap-2">
                                        <?php if (!empty($package['is_virtual'])): ?>
                                            <a class="btn btn-outline-primary" href="packages.php#browse">
                                                <i class="fas fa-eye"></i> View packages
                                            </a>
                                            <button class="btn btn-primary" onclick="openPlaceBooking('<?php echo htmlspecialchars(addslashes($package['destination'] ?: $package['package_name'])); ?>')">
                                                <i class="fas fa-calendar-check"></i> Book Now
                                            </button>
                                        <?php else: ?>
                                            <a class="btn btn-outline-primary" href="package_details.php?id=<?php echo (int)$package['id']; ?>">
                                                <i class="fas fa-eye"></i> View Details
                                            </a>
                                            <button class="btn btn-primary" onclick="bookPackage(<?php echo (int)$package['id']; ?>)">
                                                <i class="fas fa-calendar-check"></i> Book Now
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="card-footer bg-transparent">
                                    <small class="text-muted">
                                        <i class="fas fa-calendar"></i> Added on <?php echo date('M d, Y', strtotime($package['created_at'])); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container text-center">
            <p>&copy; 2024 Tourism Management System. All rights reserved.</p>
        </div>
    </footer>

    <!-- Booking Modal -->
    <div class="modal fade" id="bookingModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Book Package</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="bookingForm" method="POST" action="process_booking.php">
                    <div class="modal-body">
                        <div id="packageDetails" class="mb-4">
                            <!-- Package details will be populated by JavaScript -->
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="malePassengers" class="form-label">Male Passengers</label>
                                <input type="number" class="form-control passenger-count" id="malePassengers" name="male_passengers" min="0" value="0" onchange="calculateTotal()">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="femalePassengers" class="form-label">Female Passengers</label>
                                <input type="number" class="form-control passenger-count" id="femalePassengers" name="female_passengers" min="0" value="0" onchange="calculateTotal()">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="childrenPassengers" class="form-label">Children (Under 12)</label>
                                <input type="number" class="form-control passenger-count" id="childrenPassengers" name="children_passengers" min="0" value="0" onchange="calculateTotal()">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="bookingDate" class="form-label">Preferred Booking Date</label>
                                <input type="date" class="form-control" id="bookingDate" name="booking_date" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Total Passengers</label>
                                <input type="text" class="form-control" id="totalPassengers" readonly>
                                <input type="hidden" id="totalPassengersHidden" name="total_passengers">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="specialRequests" class="form-label">Special Requests (Optional)</label>
                            <textarea class="form-control" id="specialRequests" name="special_requests" rows="3" placeholder="Any special requirements or requests..."></textarea>
                        </div>
                        
                        <div class="alert alert-info">
                            <h6><i class="fas fa-calculator"></i> Booking Summary</h6>
                            <div id="bookingSummary">
                                <!-- Summary will be populated by JavaScript -->
                            </div>
                        </div>
                        
                        <input type="hidden" id="packageId" name="package_id">
                        <input type="hidden" id="totalAmount" name="total_amount">
                        <!-- Virtual place support -->
                        <input type="hidden" id="virtualPlaceName" name="virtual_place_name">
                        <input type="hidden" id="virtualDestination" name="virtual_destination">
                        <input type="hidden" id="virtualDuration" name="virtual_duration">
                        <input type="hidden" id="virtualPrice" name="virtual_price">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="submitBooking">
                            <i class="fas fa-paper-plane"></i> Submit Booking Request
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Place Quick Book Modal (for Top Tourist Places) -->
    <div class="modal fade" id="placeBookingModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Quick Book: <span id="placeTitle"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="placeBookingForm" method="GET" action="packages.php">
                    <div class="modal-body">
                        <div class="mb-2 text-muted small">
                            Enter an amount to view packages in <span id="placeTitleInline" class="fw-semibold"></span> that exactly match your budget.
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Amount (Exact)</label>
                            <div class="input-group">
                                <span class="input-group-text">₹</span>
                                <input type="number" step="0.01" min="0" class="form-control" id="placeAmount" name="amount" placeholder="e.g., 3000" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes (Optional)</label>
                            <textarea class="form-control" id="placeNotes" rows="2" placeholder="Any preferences (hotel type, activities...)"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Show Matching Packages</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Package data for JavaScript (union of listed and recommended)
        const packages = <?php echo json_encode($packagesForJs); ?>;

        let currentPackage = null;
        let placeModal = null;

        function bookPackage(packageId) {
            <?php if (!$isLoggedIn): ?>
                alert('Please login first to book a package.');
                window.location.href = 'login.php';
                return;
            <?php endif; ?>

            // Find the package
            currentPackage = packages.find(p => p.id == packageId);
            if (!currentPackage) {
                alert('Package not found!');
                return;
            }

            // Populate package details
            document.getElementById('packageDetails').innerHTML = `
                <div class="card">
                    <div class="card-body">
                        <h6 class="card-title">${currentPackage.package_name}</h6>
                        <p class="card-text">
                            <i class="fas fa-map-marker-alt text-primary"></i> ${currentPackage.destination}<br>
                            <i class="fas fa-clock text-primary"></i> ${currentPackage.duration}<br>
                            <i class="fas fa-rupee-sign text-success"></i> ₹${parseFloat(currentPackage.price).toLocaleString()} per person
                        </p>
                    </div>
                </div>
            `;

            // Set package ID
            document.getElementById('packageId').value = packageId;

            // Set minimum date to today
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('bookingDate').min = today;

            // Reset form
            document.getElementById('bookingForm').reset();
            document.getElementById('packageId').value = packageId;
            // Clear virtual fields when opening a real package
            document.getElementById('virtualPlaceName').value = '';
            document.getElementById('virtualDestination').value = '';
            document.getElementById('virtualDuration').value = '';
            document.getElementById('virtualPrice').value = '';
            calculateTotal();
            // Ensure submit button enabled for real package
            const submitBtn = document.getElementById('submitBooking');
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Booking Request';

            // Show modal
            var bookingModal = new bootstrap.Modal(document.getElementById('bookingModal'));
            bookingModal.show();
        }

        function calculateTotal() {
            if (!currentPackage) return;

            const male = parseInt(document.getElementById('malePassengers').value) || 0;
            const female = parseInt(document.getElementById('femalePassengers').value) || 0;
            const children = parseInt(document.getElementById('childrenPassengers').value) || 0;
            
            const totalPassengers = male + female + children;
            const pricePerPerson = parseFloat(currentPackage.price);
            const totalAmount = totalPassengers * pricePerPerson;

            // Update display
            document.getElementById('totalPassengers').value = totalPassengers;
            document.getElementById('totalPassengersHidden').value = totalPassengers;
            document.getElementById('totalAmount').value = totalAmount;

            // Update summary
            document.getElementById('bookingSummary').innerHTML = `
                <div class="row">
                    <div class="col-6">Male Passengers:</div>
                    <div class="col-6">${male}</div>
                    <div class="col-6">Female Passengers:</div>
                    <div class="col-6">${female}</div>
                    <div class="col-6">Children (Under 12):</div>
                    <div class="col-6">${children}</div>
                    <div class="col-6"><strong>Total Passengers:</strong></div>
                    <div class="col-6"><strong>${totalPassengers}</strong></div>
                    <div class="col-6">Price per Person:</div>
                    <div class="col-6">₹${pricePerPerson.toLocaleString()}</div>
                    <div class="col-6"><strong>Total Amount:</strong></div>
                    <div class="col-6"><strong>₹${totalAmount.toLocaleString()}</strong></div>
                </div>
            `;

            // Enable/disable submit button (also require a valid package id)
            const submitBtn = document.getElementById('submitBooking');
            const hasPackageId = !!document.getElementById('packageId').value;
            const hasVirtual = !!document.getElementById('virtualPlaceName').value;
            const disable = totalPassengers === 0 || (!hasPackageId && !hasVirtual);
            submitBtn.disabled = disable;
            if (disable && !hasPackageId && !hasVirtual) {
                submitBtn.innerHTML = '<i class="fas fa-external-link-alt"></i> Select a package to continue';
            } else {
                submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Booking Request';
            }
        }

        // Form validation
        document.getElementById('bookingForm').addEventListener('submit', function(e) {
            const totalPassengers = parseInt(document.getElementById('totalPassengersHidden').value) || 0;
            if (totalPassengers === 0) {
                e.preventDefault();
                alert('Please select at least one passenger.');
                return false;
            }
            // Prevent submitting virtual packages
            const pkgIdVal = document.getElementById('packageId').value;
            const hasVirtual = !!document.getElementById('virtualPlaceName').value;
            if (!pkgIdVal && !hasVirtual) {
                e.preventDefault();
                // Redirect to browse without showing an alert
                const bookingModalEl = document.getElementById('bookingModal');
                const bm = bootstrap.Modal.getInstance(bookingModalEl) || new bootstrap.Modal(bookingModalEl);
                bm.hide();
                window.location.hash = '#browse';
                return false;
            }
        });

        // Find best matching real package for a place name
        function findBestPackage(placeName) {
            const base = (placeName || '').toLowerCase();
            const tokens = Array.from(new Set(base.split(/[^a-z]+/).filter(Boolean)));
            const synonymMap = {
                'jaipur': ['rajasthan'],
                'agra': ['taj', 'taj mahal'],
                'taj': ['agra', 'taj mahal'],
                'varanasi': ['banaras', 'kashi'],
                'backwaters': ['kerala', 'alleppey', 'alappuzha'],
                'goa': ['beach', 'beaches'],
                'mysore': ['karnataka'],
                'hampi': ['karnataka', 'ruins'],
                'ladakh': ['leh', 'jammu', 'kashmir'],
                'andaman': ['island', 'islands']
            };
            const keywords = new Set(tokens);
            tokens.forEach(t => (synonymMap[t] || []).forEach(s => keywords.add(s)));

            const matches = packages.filter(p => {
                const dest = (p.destination || '').toLowerCase();
                const name = (p.package_name || '').toLowerCase();
                for (const k of keywords) {
                    if (dest.includes(k) || name.includes(k)) return true;
                }
                return false;
            });
            if (!matches.length) return null;
            return matches.slice().sort((a,b) => {
                const pa = parseFloat(a.price)||0, pb = parseFloat(b.price)||0;
                if (pa!==pb) return pa-pb;
                const ca = new Date(a.created_at||0).getTime();
                const cb = new Date(b.created_at||0).getTime();
                return cb - ca;
            })[0];
        }

        // Populate and open booking modal for a virtual place (no DB package)
        function showVirtualBooking(placeName) {
            const key = (placeName || '').toLowerCase();
            const map = [
                { keys: ['andaman'], name: 'Andaman Islands Getaway', dest: 'Andaman', duration: '5 DAYS', price: 18000 },
                { keys: ['taj mahal','agra','taj'], name: 'Taj Mahal Experience', dest: 'Agra', duration: '3 DAYS', price: 5000 },
                { keys: ['hampi ruins','hampi'], name: 'Hampi Ruins Heritage Trail', dest: 'Hampi', duration: '3 DAYS', price: 7000 },
                { keys: ['ladakh','leh'], name: 'Leh–Ladakh Adventure', dest: 'Ladakh', duration: '6 DAYS', price: 20000 },
            ];
            const m = map.find(m => m.keys.some(k => key.includes(k)));
            const vp = m || { name: placeName + ' Experience', dest: placeName, duration: '3 DAYS', price: 5000 };

            currentPackage = {
                id: null, // virtual, no DB id
                package_name: vp.name,
                destination: vp.dest,
                duration: vp.duration,
                price: vp.price
            };

            // Populate details block (same as bookPackage)
            document.getElementById('packageDetails').innerHTML = `
                <div class="card">
                    <div class="card-body">
                        <h6 class="card-title">${currentPackage.package_name}</h6>
                        <p class="card-text">
                            <i class="fas fa-map-marker-alt text-primary"></i> ${currentPackage.destination}<br>
                            <i class="fas fa-clock text-primary"></i> ${currentPackage.duration}<br>
                            <i class="fas fa-rupee-sign text-success"></i> ₹${parseFloat(currentPackage.price).toLocaleString()} per person
                        </p>
                        <div class="text-muted small">This is a general place booking. Please choose an actual package from Browse to submit.</div>
                    </div>
                </div>
            `;

            // Reset form first and set today min date (do this BEFORE setting hidden fields)
            document.getElementById('bookingForm').reset();
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('bookingDate').min = today;

            // Try to map to a real package so submit works
            const mapped = findBestPackage(placeName);
            const pkgIdField = document.getElementById('packageId');
            if (mapped) {
                pkgIdField.value = mapped.id; // real package ID
            } else {
                pkgIdField.value = '';
            }
            // Populate virtual fields so backend can create a package on the fly
            document.getElementById('virtualPlaceName').value = vp.name;
            document.getElementById('virtualDestination').value = vp.dest;
            document.getElementById('virtualDuration').value = vp.duration;
            document.getElementById('virtualPrice').value = vp.price;
            calculateTotal();

            var bookingModal = new bootstrap.Modal(document.getElementById('bookingModal'));
            bookingModal.show();
        }

        // Open Top Tourist Place using full booking modal (like package cards)
        function openPlaceBooking(placeName) {
            // Build keyword list from place name and synonyms
            const base = (placeName || '').toLowerCase();
            const tokens = Array.from(new Set(base.split(/[^a-z]+/).filter(Boolean)));
            const synonymMap = {
                'jaipur': ['rajasthan'],
                'agra': ['taj', 'taj mahal'],
                'taj': ['agra', 'taj mahal'],
                'varanasi': ['banaras', 'kashi'],
                'backwaters': ['kerala', 'alleppey', 'alappuzha'],
                'goa': ['beach', 'beaches'],
                'mysore': ['karnataka'],
                'hampi': ['karnataka'],
                'ladakh': ['leh', 'jammu', 'kashmir']
            };
            const keywords = new Set(tokens);
            tokens.forEach(t => (synonymMap[t] || []).forEach(s => keywords.add(s)));

            // Try to find matching packages by any keyword in destination or package name
            const matches = packages.filter(p => {
                const dest = (p.destination || '').toLowerCase();
                const name = (p.package_name || '').toLowerCase();
                for (const k of keywords) {
                    if (dest.includes(k) || name.includes(k)) return true;
                }
                return false;
            });

            if (matches && matches.length) {
                // Choose a "best" match: lowest price, then latest created
                const best = matches
                    .slice()
                    .sort((a, b) => {
                        const priceA = parseFloat(a.price) || 0;
                        const priceB = parseFloat(b.price) || 0;
                        if (priceA !== priceB) return priceA - priceB;
                        const ca = new Date(a.created_at || 0).getTime();
                        const cb = new Date(b.created_at || 0).getTime();
                        return cb - ca; // latest first
                    })[0];
                bookPackage(best.id);
                return;
            }

            // For specific places, show full booking modal as virtual
            const forceVirtual = ['andaman','taj','taj mahal','agra','hampi','hampi ruins','ladakh','leh'];
            if (forceVirtual.some(k => base.includes(k))) {
                showVirtualBooking(placeName);
                return;
            }

            // Otherwise: quick amount modal fallback
            document.getElementById('placeTitle').textContent = placeName;
            document.getElementById('placeTitleInline').textContent = placeName;
            document.getElementById('placeAmount').value = '';
            if (!placeModal) {
                placeModal = new bootstrap.Modal(document.getElementById('placeBookingModal'));
            }
            placeModal.show();
        }

        // Intercept submit to ensure we navigate to results with #browse anchor
        document.getElementById('placeBookingForm').addEventListener('submit', function(e) {
            // Navigate to results with amount filter and #browse anchor
            e.preventDefault();
            const amount = encodeURIComponent(document.getElementById('placeAmount').value || '');
            window.location.href = `packages.php?amount=${amount}#browse`;
        });
    </script>
</body>
</html>
