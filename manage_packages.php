<?php
require_once '../config/session.php';
require_once '../config/database.php';

// Check if admin is logged in
requireAdminLogin();

// Get database connection
$database = new Database();
$db = $database->getConnection();

$message = '';
$message_type = '';

// Configure uploads directory for package images
$uploadBaseRelative = 'uploads/packages/'; // relative directory under app root for filesystem
$appRootFs = realpath(__DIR__ . '/..');
$uploadBaseDir = $appRootFs . DIRECTORY_SEPARATOR . $uploadBaseRelative; // filesystem path
// Compute app root web path (e.g., /tourism) and web URL base for uploads
$currentScript = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '';
$appRootWeb = rtrim(str_replace('\\', '/', dirname(dirname($currentScript))), '/');
if ($appRootWeb === '') { $appRootWeb = '/'; }
$uploadBaseWeb = rtrim($appRootWeb, '/') . '/' . trim($uploadBaseRelative, '/') . '/';
if ($uploadBaseDir === false) {
    // fallback if realpath fails (e.g., path doesn't exist yet)
    $uploadBaseDir = __DIR__ . '/../' . $uploadBaseRelative;
}
// Ensure directory exists
if (!is_dir($uploadBaseDir)) {
    @mkdir($uploadBaseDir, 0777, true);
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                // Determine image URL: prefer uploaded file if provided; else use typed URL
                $finalImageUrl = isset($_POST['image_url']) ? trim($_POST['image_url']) : '';

                if (!empty($_FILES['image_file']['name']) && isset($_FILES['image_file']['error']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
                    $allowedMime = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $detectedMime = finfo_file($finfo, $_FILES['image_file']['tmp_name']);
                    finfo_close($finfo);
                    if (isset($allowedMime[$detectedMime])) {
                        // Enforce size limit ~5MB
                        if ($_FILES['image_file']['size'] <= 5 * 1024 * 1024) {
                            $ext = $allowedMime[$detectedMime];
                            $safeName = preg_replace('/[^a-zA-Z0-9_-]+/', '-', strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_FILENAME)));
                            $filename = $safeName . '-' . time() . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
                            $destPath = rtrim($uploadBaseDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;
                            if (move_uploaded_file($_FILES['image_file']['tmp_name'], $destPath)) {
                                $finalImageUrl = $uploadBaseWeb . $filename; // store as web path absolute to app root
                            } else {
                                $message = 'Failed to save uploaded image.';
                                $message_type = 'danger';
                            }
                        } else {
                            $message = 'Image too large. Max 5MB allowed.';
                            $message_type = 'danger';
                        }
                    } else {
                        $message = 'Invalid image type. Allowed: JPG, PNG, GIF, WEBP.';
                        $message_type = 'danger';
                    }
                }

                $query = "INSERT INTO packages (package_name, destination, duration, price, description, image_url) VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $db->prepare($query);
                $result = $stmt->execute([
                    $_POST['package_name'],
                    $_POST['destination'],
                    $_POST['duration'],
                    $_POST['price'],
                    $_POST['description'],
                    $finalImageUrl
                ]);
                if ($result) {
                    $message = 'Package added successfully!';
                    $message_type = 'success';
                } else {
                    $message = 'Error adding package!';
                    $message_type = 'danger';
                }
                break;
                
            case 'update':
                // Determine current image URL from hidden field and override if new file uploaded
                $currentImageUrl = isset($_POST['current_image_url']) ? trim($_POST['current_image_url']) : '';
                $finalImageUrl = isset($_POST['image_url']) ? trim($_POST['image_url']) : $currentImageUrl;

                if (!empty($_FILES['image_file']['name']) && isset($_FILES['image_file']['error']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
                    $allowedMime = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $detectedMime = finfo_file($finfo, $_FILES['image_file']['tmp_name']);
                    finfo_close($finfo);
                    if (isset($allowedMime[$detectedMime])) {
                        if ($_FILES['image_file']['size'] <= 5 * 1024 * 1024) {
                            $ext = $allowedMime[$detectedMime];
                            $safeName = preg_replace('/[^a-zA-Z0-9_-]+/', '-', strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_FILENAME)));
                            $filename = $safeName . '-' . time() . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
                            $destPath = rtrim($uploadBaseDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;
                            if (move_uploaded_file($_FILES['image_file']['tmp_name'], $destPath)) {
                                $finalImageUrl = $uploadBaseWeb . $filename;
                            } else {
                                $message = 'Failed to save uploaded image.';
                                $message_type = 'danger';
                            }
                        } else {
                            $message = 'Image too large. Max 5MB allowed.';
                            $message_type = 'danger';
                        }
                    } else {
                        $message = 'Invalid image type. Allowed: JPG, PNG, GIF, WEBP.';
                        $message_type = 'danger';
                    }
                }

                $query = "UPDATE packages SET package_name=?, destination=?, duration=?, price=?, description=?, image_url=? WHERE id=?";
                $stmt = $db->prepare($query);
                $result = $stmt->execute([
                    $_POST['package_name'],
                    $_POST['destination'],
                    $_POST['duration'],
                    $_POST['price'],
                    $_POST['description'],
                    $finalImageUrl,
                    $_POST['id']
                ]);
                if ($result) {
                    $message = 'Package updated successfully!';
                    $message_type = 'success';
                } else {
                    $message = 'Error updating package!';
                    $message_type = 'danger';
                }
                break;
        }
    }
}

// Handle delete action
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $query = "DELETE FROM packages WHERE id = ?";
    $stmt = $db->prepare($query);
    $result = $stmt->execute([$_GET['id']]);
    if ($result) {
        $message = 'Package deleted successfully!';
        $message_type = 'success';
    } else {
        $message = 'Error deleting package!';
        $message_type = 'danger';
    }
}

// Get package for editing
$edit_package = null;
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $query = "SELECT * FROM packages WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$_GET['id']]);
    $edit_package = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get all packages
$query = "SELECT * FROM packages ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$packages = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Packages - Tourism Management</title>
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
        .navbar-custom {
            background: white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .package-image {
            width: 80px;
            height: 60px;
            object-fit: cover;
            border-radius: 5px;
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
                            <a class="nav-link active" href="manage_packages.php">
                                <i class="fas fa-box"></i> Manage Packages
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
                        <h1 class="h2 mb-0">Manage Packages</h1>
                        <div class="navbar-nav ms-auto">
                            <span class="navbar-text">
                                <i class="fas fa-box"></i> Package Management
                            </span>
                        </div>
                    </div>
                </nav>

                <!-- Messages -->
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Add/Edit Package Form -->
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">
                            <?php echo $edit_package ? 'Edit Package' : 'Add New Package'; ?>
                        </h6>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="<?php echo $edit_package ? 'update' : 'add'; ?>">
                            <?php if ($edit_package): ?>
                                <input type="hidden" name="id" value="<?php echo $edit_package['id']; ?>">
                                <input type="hidden" name="current_image_url" value="<?php echo htmlspecialchars($edit_package['image_url']); ?>">
                            <?php endif; ?>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="package_name" class="form-label">Package Name</label>
                                    <input type="text" class="form-control" id="package_name" name="package_name" 
                                           value="<?php echo $edit_package ? htmlspecialchars($edit_package['package_name']) : ''; ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="destination" class="form-label">Destination</label>
                                    <input type="text" class="form-control" id="destination" name="destination" 
                                           value="<?php echo $edit_package ? htmlspecialchars($edit_package['destination']) : ''; ?>" required>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="duration" class="form-label">Duration</label>
                                    <input type="text" class="form-control" id="duration" name="duration" 
                                           value="<?php echo $edit_package ? htmlspecialchars($edit_package['duration']) : ''; ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="price" class="form-label">Price (₹)</label>
                                    <input type="number" step="0.01" class="form-control" id="price" name="price" 
                                           value="<?php echo $edit_package ? $edit_package['price'] : ''; ?>" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="3"><?php echo $edit_package ? htmlspecialchars($edit_package['description']) : ''; ?></textarea>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="image_url" class="form-label">Image URL (optional)</label>
                                    <input type="url" class="form-control" id="image_url" name="image_url" 
                                           value="<?php echo $edit_package ? htmlspecialchars($edit_package['image_url']) : ''; ?>" placeholder="https://example.com/image.jpg">
                                    <div class="form-text">If you upload a photo below, it will override this URL.</div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="image_file" class="form-label">Upload Image (JPG, PNG, GIF, WEBP, max 5MB)</label>
                                    <input type="file" class="form-control" id="image_file" name="image_file" accept="image/*">
                                    <?php if ($edit_package && !empty($edit_package['image_url'])): ?>
                                        <div class="mt-2 d-flex align-items-center gap-2">
                                            <img src="<?php echo htmlspecialchars($edit_package['image_url']); ?>" alt="Current Image" class="package-image">
                                            <span class="text-muted small">Current image preview</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> <?php echo $edit_package ? 'Update Package' : 'Add Package'; ?>
                                </button>
                                <?php if ($edit_package): ?>
                                    <a href="manage_packages.php" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> Cancel
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Packages List -->
                <div class="card shadow">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">All Packages</h6>
                    </div>
                    <div class="card-body">
                        <?php if (empty($packages)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-box fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No packages found. Add your first package using the form above.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>ID</th>
                                            <th>Image</th>
                                            <th>Package Name</th>
                                            <th>Destination</th>
                                            <th>Duration</th>
                                            <th>Price</th>
                                            <th>Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($packages as $package): ?>
                                            <tr>
                                                <td><?php echo $package['id']; ?></td>
                                                <td>
                                                    <?php if ($package['image_url']): ?>
                                                        <img src="<?php echo htmlspecialchars($package['image_url']); ?>" 
                                                             alt="Package Image" class="package-image">
                                                    <?php else: ?>
                                                        <div class="package-image bg-light d-flex align-items-center justify-content-center">
                                                            <i class="fas fa-image text-muted"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($package['package_name']); ?></td>
                                                <td><?php echo htmlspecialchars($package['destination']); ?></td>
                                                <td><?php echo htmlspecialchars($package['duration']); ?></td>
                                                <td>₹<?php echo number_format($package['price'], 2); ?></td>
                                                <td><?php echo date('M d, Y', strtotime($package['created_at'])); ?></td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <a href="?action=edit&id=<?php echo $package['id']; ?>" 
                                                           class="btn btn-sm btn-outline-primary" title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="?action=delete&id=<?php echo $package['id']; ?>" 
                                                           class="btn btn-sm btn-outline-danger" 
                                                           onclick="return confirm('Are you sure you want to delete this package?')" title="Delete">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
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
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
