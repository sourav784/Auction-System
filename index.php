<?php
require_once 'db.php';

// Get all active auctions
$sql = "SELECT a.*, u.name as creator_name, 
        COALESCE(MAX(b.bid_amount), a.starting_price) as current_price,
        COUNT(b.id) as bid_count
        FROM auctions a 
        LEFT JOIN users u ON a.created_by = u.id 
        LEFT JOIN bids b ON a.id = b.auction_id 
        WHERE a.end_time > NOW() AND a.status = 'approved'
        GROUP BY a.id 
        ORDER BY a.created_at DESC";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BidMaster Pro - Premium Auction Platform | Win Extraordinary Items</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <header class="modern-header">
            <div class="header-content">
                <div class="logo">
                    <div class="logo-icon">
                        <svg width="40" height="40" viewBox="0 0 40 40" fill="none">
                            <defs>
                                <linearGradient id="logoGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" style="stop-color:#FF6B6B;stop-opacity:1" />
                                    <stop offset="100%" style="stop-color:#4ECDC4;stop-opacity:1" />
                                </linearGradient>
                            </defs>
                            <path d="M20 5L8 12V28L20 35L32 28V12L20 5Z" fill="url(#logoGradient)" stroke="white" stroke-width="2"/>
                            <path d="M15 18L18 21L25 14" stroke="white" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                    <h1>BidMaster Pro</h1>
                </div>
                <nav class="main-nav">
                    <?php if (is_logged_in()): ?>
                        <div class="user-menu">
                            <span class="welcome-text">Welcome, <strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong></span>
                            <?php if (is_admin()): ?>
                                <a href="admin_dashboard.php" class="btn btn-warning">
                                    <i class="fas fa-crown"></i> Admin Panel
                                </a>
                            <?php endif; ?>
                            <a href="user_auctions.php" class="btn btn-info">
                                <i class="fas fa-list"></i> My Auctions
                            </a>
                            <a href="add_auction.php" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Add Auction
                            </a>
                            <a href="logout.php" class="btn btn-secondary">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="auth-buttons">
                            <a href="login.php" class="btn btn-outline">
                                <i class="fas fa-sign-in-alt"></i> Login
                            </a>
                            <a href="register.php" class="btn btn-primary">
                                <i class="fas fa-user-plus"></i> Register
                            </a>
                        </div>
                    <?php endif; ?>
                </nav>
            </div>
        </header>
        
        <main>
            <!-- Hero Section -->
            <section class="hero-section">
                <div class="hero-content">
                    <div class="hero-text">
                        <h1 class="hero-title">Master the Art of Winning</h1>
                        <p class="hero-subtitle">Experience premium auctions where extraordinary items meet passionate collectors. Bid smart, win big.</p>
                        <div class="hero-stats">
                            <div class="stat-item">
                                <span class="stat-number"><?php echo $result ? $result->num_rows : 0; ?></span>
                                <span class="stat-label">Active Auctions</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-number">24/7</span>
                                <span class="stat-label">Live Bidding</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-number">Premium</span>
                                <span class="stat-label">Quality Items</span>
                            </div>
                        </div>
                        <?php if (!is_logged_in()): ?>
                            <div class="hero-actions">
                                <a href="register.php" class="btn btn-large btn-primary">
                                    <i class="fas fa-rocket"></i> Start Bidding
                                </a>
                                <a href="#auctions" class="btn btn-large btn-outline">
                                    <i class="fas fa-eye"></i> Browse Auctions
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="hero-visual">
                        <div class="floating-card">
                            <svg width="80" height="80" viewBox="0 0 80 80" fill="none">
                                <circle cx="40" cy="40" r="35" fill="url(#logoGradient)" opacity="0.2"/>
                                <path d="M25 30L35 40L55 20" stroke="url(#logoGradient)" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                                <circle cx="40" cy="40" r="38" stroke="url(#logoGradient)" stroke-width="2" fill="none" stroke-dasharray="5 5" opacity="0.5"/>
                            </svg>
                        </div>
                    </div>
                </div>
            </section>
            
            <!-- Features Section -->
            <section class="features-section">
                <div class="features-grid">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h3>Secure Bidding</h3>
                        <p>Safe and secure payment processing with buyer protection</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <h3>Real-time Updates</h3>
                        <p>Live countdown timers and instant bid notifications</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <h3>Trusted Community</h3>
                        <p>Join thousands of satisfied buyers and sellers</p>
                    </div>
                </div>
            </section>
            
            <!-- Auctions Section -->
            <section id="auctions" class="auctions-section">
                <div class="section-header">
                    <h2 class="section-title">Trending Auctions</h2>
                    <p class="section-subtitle">Don't miss out on these hot deals!</p>
                </div>
            
            <section class="auctions-grid">
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($auction = $result->fetch_assoc()): ?>
                        <div class="auction-card modern-card">
                            <div class="card-image">
                                <?php if ($auction['image']): ?>
                                    <img src="uploads/<?php echo htmlspecialchars($auction['image']); ?>" alt="<?php echo htmlspecialchars($auction['title']); ?>">
                                <?php else: ?>
                                    <div class="placeholder-image">
                                        <i class="fas fa-image"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="card-overlay">
                                    <div class="overlay-content">
                                        <span class="bid-count">
                                            <i class="fas fa-gavel"></i> <?php echo $auction['bid_count']; ?> bids
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="card-content">
                                <h3 class="card-title"><?php echo htmlspecialchars($auction['title']); ?></h3>
                                <p class="card-description"><?php echo htmlspecialchars(substr($auction['description'], 0, 80)) . '...'; ?></p>
                                
                                <div class="card-price">
                                    <span class="current-price">$<?php echo number_format($auction['current_price'], 2); ?></span>
                                    <span class="price-label">Current Bid</span>
                                </div>
                                
                                <div class="card-meta">
                                    <div class="creator-info">
                                        <i class="fas fa-user"></i>
                                        <span><?php echo htmlspecialchars($auction['creator_name']); ?></span>
                                    </div>
                                    
                                    <div class="countdown-timer" data-end-time="<?php echo $auction['end_time']; ?>">
                                        <i class="fas fa-clock"></i>
                                        <span class="timer-text">Loading...</span>
                                    </div>
                                </div>
                                
                                <div class="card-actions">
                                    <a href="auction_details.php?id=<?php echo $auction['id']; ?>" class="btn btn-primary btn-block">
                                        <i class="fas fa-eye"></i> View Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-auctions modern-empty">
                        <div class="empty-icon">
                            <i class="fas fa-inbox"></i>
                        </div>
                        <h3>No Active Auctions</h3>
                        <p>Be the first to start an auction and get amazing deals!</p>
                        <?php if (is_logged_in()): ?>
                            <a href="add_auction.php" class="btn btn-primary btn-large">
                                <i class="fas fa-plus"></i> Create First Auction
                            </a>
                        <?php else: ?>
                            <a href="register.php" class="btn btn-primary btn-large">
                                <i class="fas fa-user-plus"></i> Join Now
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </section>
        </main>
        
        <!-- Footer -->
        <footer class="modern-footer">
            <div class="footer-content">
                <div class="footer-section">
                    <div class="footer-logo">
                        <div class="footer-logo-icon">
                            <svg width="30" height="30" viewBox="0 0 40 40" fill="none">
                                <path d="M20 5L8 12V28L20 35L32 28V12L20 5Z" fill="url(#logoGradient)" stroke="white" stroke-width="2"/>
                                <path d="M15 18L18 21L25 14" stroke="white" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <h3>BidMaster Pro</h3>
                    </div>
                    <p>The ultimate premium auction platform for collectors and enthusiasts worldwide.</p>
                </div>
                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="#auctions">Browse Auctions</a></li>
                        <li><a href="add_auction.php">Create Auction</a></li>
                        <li><a href="register.php">Register</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Support</h4>
                    <ul>
                        <li><a href="#">Help Center</a></li>
                        <li><a href="#">Terms of Service</a></li>
                        <li><a href="#">Privacy Policy</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 BidMaster Pro. All rights reserved. Elevating the auction experience.</p>
            </div>
        </footer>
    </div>
    
    <script src="assets/js/countdown.js"></script>
</body>
</html>
