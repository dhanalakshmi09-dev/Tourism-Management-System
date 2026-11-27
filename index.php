<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tourism Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .hero-section {
            background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('https://images.unsplash.com/photo-1469474968028-56623f02e42e?ixlib=rb-4.0.3&auto=format&fit=crop&w=1950&q=80');
            background-size: cover;
            background-position: center;
            height: 100vh;
            display: flex;
            align-items: center;
            color: white;
        }
        .option-card {
            transition: transform 0.3s ease;
            cursor: pointer;
        }
        .option-card:hover {
            transform: translateY(-10px);
        }
        .navbar-brand {
            font-weight: bold;
            font-size: 1.5rem;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-plane"></i> Tourism Management
            </a>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container text-center">
            <h1 class="display-4 mb-4">Welcome to Tourism Management System</h1>
            <p class="lead mb-5">Discover amazing destinations and manage your travel packages</p>
            
            <div class="row justify-content-center">
                <div class="col-md-4 mb-4">
                    <div class="card option-card h-100 bg-primary text-white" onclick="window.location.href='admin/login.php'">
                        <div class="card-body text-center p-5">
                            <i class="fas fa-user-shield fa-4x mb-3"></i>
                            <h3 class="card-title">Admin Panel</h3>
                            <p class="card-text">Manage tourism packages, bookings, and system settings</p>
                            <div class="btn btn-light btn-lg mt-3">
                                <i class="fas fa-sign-in-alt"></i> Admin Login
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4 mb-4">
                    <div class="card option-card h-100 bg-success text-white" onclick="window.location.href='user/packages.php'">
                        <div class="card-body text-center p-5">
                            <i class="fas fa-users fa-4x mb-3"></i>
                            <h3 class="card-title">User Portal</h3>
                            <p class="card-text">Browse and book amazing tourism packages</p>
                            <div class="btn btn-light btn-lg mt-3">
                                <i class="fas fa-search"></i> Browse Packages
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row text-center">
                <div class="col-lg-4 mb-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-4">
                            <i class="fas fa-map-marked-alt fa-3x text-primary mb-3"></i>
                            <h5 class="card-title">Amazing Destinations</h5>
                            <p class="card-text">Explore beautiful destinations across India with our carefully curated packages.</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 mb-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-4">
                            <i class="fas fa-dollar-sign fa-3x text-success mb-3"></i>
                            <h5 class="card-title">Best Prices</h5>
                            <p class="card-text">Get the best deals on tourism packages with transparent pricing and no hidden costs.</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 mb-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-4">
                            <i class="fas fa-headset fa-3x text-info mb-3"></i>
                            <h5 class="card-title">24/7 Support</h5>
                            <p class="card-text">Round the clock customer support to help you plan your perfect vacation.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container text-center">
            <p>&copy; 2024 Tourism Management System. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
