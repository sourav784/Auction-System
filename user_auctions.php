<?php
require_once 'db.php';

// Check if user is logged in
if (!is_logged_in()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Get user's auctions with bid counts and current prices
$user_auctions = $conn->query("
    SELECT a.*, 
           COALESCE(MAX(b.bid_amount), a.starting_price) as current_price,
           COUNT(b.id) as bid_count
    FROM auctions a 
    LEFT JOIN bids b ON a.id = b.auction_id 
    WHERE a.created_by = $user_id 
    GROUP BY a.id 
    ORDER BY a.created_at DESC
");

// Get statistics
$total_auctions = $conn->query("SELECT COUNT(*) as count FROM auctions WHERE created_by = $user_id")->fetch_assoc()['count'];
$pending_auctions = $conn->query("SELECT COUNT(*) as count FROM auctions WHERE created_by = $user_id AND status = 'pending'")->fetch_assoc()['count'];
$approved_auctions = $conn->query("SELECT COUNT(*) as count FROM auctions WHERE created_by = $user_id AND status = 'approved'")->fetch_assoc()['count'];
$rejected_auctions = $conn->query("SELECT COUNT(*) as count FROM auctions WHERE created_by = $user_id AND status = 'rejected'")->fetch_assoc()['count'];
$total_bids_received = $conn->query("
    SELECT COUNT(*) as count 
    FROM bids b 
    JOIN auctions a ON b.auction_id = a.id 
    WHERE a.created_by = $user_id
")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Auctions - AuctionHub</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .user-auctions-page {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
        }
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 80px 0 60px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="20" cy="20" r="2" fill="white" opacity="0.1"/><circle cx="80" cy="80" r="2" fill="white" opacity="0.1"/><circle cx="50" cy="10" r="1" fill="white" opacity="0.1"/><circle cx="10" cy="50" r="1" fill="white" opacity="0.1"/><circle cx="90" cy="30" r="1" fill="white" opacity="0.1"/></svg>') repeat;
            background-size: 100px 100px;
        }
        .page-header .container {
            position: relative;
            z-index: 1;
        }
        .page-header h1 {
            font-size: 48px;
            font-weight: 800;
            margin-bottom: 15px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .page-header p {
            font-size: 20px;
            opacity: 0.95;
            max-width: 600px;
            margin: 0 auto;
        }
        .stats-container {
            max-width: 1200px;
            margin: -50px auto 50px;
            padding: 0 20px;
            position: relative;
            z-index: 10;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 25px;
        }
        .stat-card {
            background: white;
            padding: 35px 25px;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.08);
            text-align: center;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--color) 0%, var(--color-light) 100%);
        }
        .stat-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 25px 50px rgba(0,0,0,0.15);
        }
        .stat-card:nth-child(1) { --color: #667eea; --color-light: #8b9aff; }
        .stat-card:nth-child(2) { --color: #ffc107; --color-light: #ffd54f; }
        .stat-card:nth-child(3) { --color: #28a745; --color-light: #48c774; }
        .stat-card:nth-child(4) { --color: #dc3545; --color-light: #ff6b6b; }
        .stat-card:nth-child(5) { --color: #17a2b8; --color-light: #4dd0d1; }
        .stat-number {
            font-size: 3.2em;
            font-weight: 800;
            margin-bottom: 15px;
            background: linear-gradient(135deg, var(--color) 0%, var(--color-light) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .stat-label {
            color: #4a5568;
            font-size: 15px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .content-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px 60px;
        }
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            flex-wrap: wrap;
            gap: 20px;
        }
        .section-title {
            font-size: 32px;
            font-weight: 800;
            color: #2d3748;
            position: relative;
            padding-bottom: 15px;
        }
        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 4px;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            border-radius: 2px;
        }
        .filter-tabs {
            display: flex;
            gap: 8px;
            background: white;
            padding: 8px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
        }
        .filter-tab {
            padding: 12px 24px;
            border: none;
            background: transparent;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            color: #64748b;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            position: relative;
            overflow: hidden;
        }
        .filter-tab::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            transition: left 0.3s ease;
            z-index: -1;
        }
        .filter-tab.active {
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            color: white;
            transform: scale(1.05);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }
        .filter-tab:hover {
            background: #f8fafc;
            transform: translateY(-2px);
        }
        .filter-tab.active:hover {
            background: linear-gradient(90deg, #5a6fd8 0%, #6b4c9a 100%);
        }
        .auctions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 30px;
        }
        .auction-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }
        .auction-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        .auction-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.12);
        }
        .auction-card:hover::before {
            opacity: 1;
        }
        .auction-image {
            position: relative;
            height: 220px;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            overflow: hidden;
        }
        .auction-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }
        .auction-card:hover .auction-image img {
            transform: scale(1.05);
        }
        .auction-image .placeholder {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: #94a3b8;
        }
        .status-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 8px 16px;
            border-radius: 25px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            backdrop-filter: blur(10px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .status-pending {
            background: rgba(255, 193, 7, 0.9);
            color: #856404;
        }
        .status-approved {
            background: rgba(40, 167, 69, 0.9);
            color: #155724;
        }
        .status-rejected {
            background: rgba(220, 53, 69, 0.9);
            color: #721c24;
        }
        .auction-content {
            padding: 30px;
        }
        .auction-title {
            font-size: 22px;
            font-weight: 700;
            color: #1a202c;
            margin-bottom: 12px;
            line-height: 1.3;
        }
        .auction-description {
            color: #64748b;
            margin-bottom: 25px;
            line-height: 1.6;
            font-size: 15px;
        }
        .auction-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f1f5f9;
        }
        .auction-price {
            font-size: 28px;
            font-weight: 800;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .auction-bids {
            color: #64748b;
            font-size: 14px;
            font-weight: 600;
            padding: 8px 16px;
            background: #f8fafc;
            border-radius: 20px;
        }
        .auction-info {
            margin-bottom: 25px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            font-size: 14px;
            color: #64748b;
        }
        .info-label {
            font-weight: 600;
            color: #475569;
        }
        .auction-actions {
            display: flex;
            gap: 12px;
        }
        .btn {
            flex: 1;
            padding: 14px 24px;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            text-decoration: none;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-size: 14px;
            position: relative;
            overflow: hidden;
        }
        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: rgba(255,255,255,0.2);
            transition: left 0.3s ease;
        }
        .btn:hover::before {
            left: 100%;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }
        .btn-outline {
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
        }
        .btn-outline:hover {
            background: #667eea;
            color: white;
            transform: translateY(-2px);
        }
        .empty-state {
            text-align: center;
            padding: 100px 20px;
            color: #64748b;
        }
        .empty-state i {
            font-size: 80px;
            margin-bottom: 30px;
            color: #cbd5e0;
            opacity: 0.6;
        }
        .empty-state h3 {
            font-size: 28px;
            color: #2d3748;
            margin-bottom: 15px;
            font-weight: 700;
        }
        .empty-state p {
            margin-bottom: 40px;
            font-size: 16px;
            line-height: 1.6;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }
        .count-badge {
            background: rgba(255,255,255,0.3);
            color: white;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            margin-left: 8px;
            font-weight: 600;
        }
        /* Navbar Styles */
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }
        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 70px;
        }
        .nav-left, .nav-right {
            display: flex;
            align-items: center;
        }
        .nav-center {
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
        }
        .nav-back-btn, .nav-home-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            font-size: 15px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            color: #4a5568;
        }
        .nav-back-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }
        .nav-back-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }
        .nav-home-btn {
            background: #f8fafc;
            border: 2px solid #e2e8f0;
        }
        .nav-home-btn:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
            transform: translateY(-2px);
        }
        .nav-title {
            font-size: 18px;
            font-weight: 700;
            color: #2d3748;
            margin: 0;
        }
        @media (max-width: 768px) {
            .page-header h1 {
                font-size: 32px;
            }
            .page-header p {
                font-size: 16px;
            }
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
                gap: 15px;
            }
            .stat-card {
                padding: 25px 15px;
            }
            .stat-number {
                font-size: 2.2em;
            }
            .auctions-grid {
                grid-template-columns: 1fr;
            }
            .section-header {
                flex-direction: column;
                gap: 25px;
                align-items: stretch;
            }
            .filter-tabs {
                justify-content: center;
                flex-wrap: wrap;
            }
            .filter-tab {
                padding: 10px 18px;
                font-size: 14px;
            }
            .auction-card {
                margin: 0 auto;
                max-width: 400px;
            }
            .nav-container {
                padding: 0 15px;
                height: 60px;
            }
            .nav-back-btn, .nav-home-btn {
                padding: 10px 15px;
                font-size: 14px;
            }
            .nav-back-btn span, .nav-home-btn span {
                display: none;
            }
            .nav-title {
                font-size: 16px;
            }
        }
    </style>
</head>
<body class="user-auctions-page">
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-left">
                <a href="javascript:history.back()" class="nav-back-btn">
                    <i class="fas fa-arrow-left"></i>
                    <span>Back</span>
                </a>
            </div>
            <div class="nav-center">
                <h3 class="nav-title">My Auctions</h3>
            </div>
            <div class="nav-right">
                <a href="index.php" class="nav-home-btn">
                    <i class="fas fa-home"></i>
                    <span>Home</span>
                </a>
            </div>
        </div>
    </nav>

    <div class="page-header">
        <div class="container1">
            <h1><i class="fas fa-gavel"></i> My Auctions</h1>
            <p>Manage and track all your auction listings</p>
        </div>
    </div>

    <div class="stats-container">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number total"><?php echo $total_auctions; ?></div>
                <div class="stat-label">Total Auctions</div>
            </div>
            <div class="stat-card">
                <div class="stat-number pending"><?php echo $pending_auctions; ?></div>
                <div class="stat-label">Pending Approval</div>
            </div>
            <div class="stat-card">
                <div class="stat-number approved"><?php echo $approved_auctions; ?></div>
                <div class="stat-label">Approved</div>
            </div>
            <div class="stat-card">
                <div class="stat-number rejected"><?php echo $rejected_auctions; ?></div>
                <div class="stat-label">Rejected</div>
            </div>
            <div class="stat-card">
                <div class="stat-number bids"><?php echo $total_bids_received; ?></div>
                <div class="stat-label">Total Bids Received</div>
            </div>
        </div>
    </div>

    <div class="content-container">
        <div class="section-header">
            <h2 class="section-title">Your Auction Listings</h2>
            <div class="filter-tabs">
                <a href="?status=all" class="filter-tab <?php echo (!isset($_GET['status']) || $_GET['status'] == 'all') ? 'active' : ''; ?>">
                    All <span class="count-badge"><?php echo $total_auctions; ?></span>
                </a>
                <a href="?status=pending" class="filter-tab <?php echo (isset($_GET['status']) && $_GET['status'] == 'pending') ? 'active' : ''; ?>">
                    Pending <span class="count-badge"><?php echo $pending_auctions; ?></span>
                </a>
                <a href="?status=approved" class="filter-tab <?php echo (isset($_GET['status']) && $_GET['status'] == 'approved') ? 'active' : ''; ?>">
                    Approved <span class="count-badge"><?php echo $approved_auctions; ?></span>
                </a>
                <a href="?status=rejected" class="filter-tab <?php echo (isset($_GET['status']) && $_GET['status'] == 'rejected') ? 'active' : ''; ?>">
                    Rejected <span class="count-badge"><?php echo $rejected_auctions; ?></span>
                </a>
            </div>
        </div>

        <?php
        // Filter auctions based on status
        $filtered_auctions = [];
        $status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
        
        if ($user_auctions && $user_auctions->num_rows > 0) {
            while ($auction = $user_auctions->fetch_assoc()) {
                if ($status_filter == 'all' || $auction['status'] == $status_filter) {
                    $filtered_auctions[] = $auction;
                }
            }
        }
        ?>

        <?php if (!empty($filtered_auctions)): ?>
            <div class="auctions-grid">
                <?php foreach ($filtered_auctions as $auction): ?>
                    <div class="auction-card">
                        <div class="auction-image">
                            <?php if ($auction['image']): ?>
                                <img src="uploads/<?php echo htmlspecialchars($auction['image']); ?>" alt="<?php echo htmlspecialchars($auction['title']); ?>">
                            <?php else: ?>
                                <div class="placeholder">
                                    <i class="fas fa-image" style="font-size: 48px;"></i>
                                </div>
                            <?php endif; ?>
                            
                            <div class="status-badge status-<?php echo $auction['status']; ?>">
                                <i class="fas fa-<?php echo $auction['status'] == 'pending' ? 'clock' : ($auction['status'] == 'approved' ? 'check' : 'times'); ?>"></i>
                                <?php echo ucfirst($auction['status']); ?>
                            </div>
                        </div>
                        
                        <div class="auction-content">
                            <h3 class="auction-title"><?php echo htmlspecialchars($auction['title']); ?></h3>
                            <p class="auction-description">
                                <?php echo htmlspecialchars(substr($auction['description'], 0, 120)) . '...'; ?>
                            </p>
                            
                            <div class="auction-meta">
                                <div class="auction-price">$<?php echo number_format($auction['current_price'], 2); ?></div>
                                <div class="auction-bids"><?php echo $auction['bid_count']; ?> bids</div>
                            </div>
                            
                            <div class="auction-info">
                                <div class="info-row">
                                    <span class="info-label">Starting Price:</span>
                                    <span>$<?php echo number_format($auction['starting_price'], 2); ?></span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Created:</span>
                                    <span><?php echo date('M j, Y', strtotime($auction['created_at'])); ?></span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Ends:</span>
                                    <span><?php echo date('M j, Y', strtotime($auction['end_time'])); ?></span>
                                </div>
                            </div>
                            
                            <div class="auction-actions">
                                <a href="auction_details.php?id=<?php echo $auction['id']; ?>" class="btn btn-primary">
                                    <i class="fas fa-eye"></i> View Details
                                </a>
                                <?php if ($auction['status'] == 'approved'): ?>
                                    <a href="index.php" class="btn btn-outline">
                                        <i class="fas fa-external-link-alt"></i> View Live
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h3>No <?php echo $status_filter == 'all' ? '' : ucfirst($status_filter) . ' '; ?>Auctions Found</h3>
                <p>
                    <?php 
                    if ($status_filter == 'pending') {
                        echo "You don't have any auctions waiting for approval.";
                    } elseif ($status_filter == 'approved') {
                        echo "Your approved auctions will appear here.";
                    } elseif ($status_filter == 'rejected') {
                        echo "You don't have any rejected auctions.";
                    } else {
                        echo "Start by creating your first auction!";
                    }
                    ?>
                </p>
                <?php if ($status_filter == 'all'): ?>
                    <a href="add_auction.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Create Your First Auction
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Add smooth scrolling and interactive elements
        document.addEventListener('DOMContentLoaded', function() {
            // Animate stat cards on scroll
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.animation = 'fadeInUp 0.6s ease forwards';
                    }
                });
            });
            
            document.querySelectorAll('.stat-card').forEach(card => {
                observer.observe(card);
            });
        });

        // Add fadeInUp animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes fadeInUp {
                from {
                    opacity: 0;
                    transform: translateY(30px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>
