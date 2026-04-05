<?php
require_once 'db.php';
require_admin();

// Get dashboard statistics
$total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$total_auctions = $conn->query("SELECT COUNT(*) as count FROM auctions")->fetch_assoc()['count'];
$pending_auctions = $conn->query("SELECT COUNT(*) as count FROM auctions WHERE status = 'pending'")->fetch_assoc()['count'];
$approved_auctions = $conn->query("SELECT COUNT(*) as count FROM auctions WHERE status = 'approved'")->fetch_assoc()['count'];
$sold_auctions = $conn->query("SELECT COUNT(*) as count FROM auctions WHERE status = 'sold'")->fetch_assoc()['count'];
$total_bids = $conn->query("SELECT COUNT(*) as count FROM bids")->fetch_assoc()['count'];

// Get recent pending auctions
$recent_pending = $conn->query("
    SELECT a.*, u.name as creator_name 
    FROM auctions a 
    LEFT JOIN users u ON a.created_by = u.id 
    WHERE a.status = 'pending' 
    ORDER BY a.created_at DESC 
    LIMIT 5
");

// Get recent users
$recent_users = $conn->query("
    SELECT * FROM users 
    ORDER BY created_at DESC 
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Auction System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .admin-dashboard {
            padding: 20px;
        }
        .admin-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: center;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-number {
            font-size: 2.5em;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 10px;
        }
        .stat-label {
            color: #666;
            font-size: 1.1em;
        }
        .admin-nav {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        .admin-nav a {
            background: #667eea;
            color: white;
            padding: 12px 20px;
            border-radius: 5px;
            text-decoration: none;
            transition: background 0.3s ease;
        }
        .admin-nav a:hover {
            background: #5a6fd8;
        }
        .recent-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .recent-section h3 {
            color: #333;
            margin-bottom: 20px;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        .recent-item {
            padding: 15px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .recent-item:last-child {
            border-bottom: none;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.8em;
            font-weight: bold;
        }
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        .status-approved {
            background: #d4edda;
            color: #155724;
        }
        .status-rejected {
            background: #f8d7da;
            color: #721c24;
        }
        .action-buttons {
            display: flex;
            gap: 10px;
        }
        .btn-small {
            padding: 5px 10px;
            font-size: 0.8em;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-approve {
            background: #28a745;
            color: white;
        }
        .btn-reject {
            background: #dc3545;
            color: white;
        }
        .btn-view {
            background: #17a2b8;
            color: white;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="admin-dashboard">
            <div class="admin-header">
                <h1><i class="fas fa-crown"></i> Admin Dashboard</h1>
                <p>Manage your auction system with full control</p>
            </div>

            <div class="admin-nav">
                <a href="admin_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="admin_users.php"><i class="fas fa-users"></i> User Management</a>
                <a href="admin_auctions.php"><i class="fas fa-gavel"></i> Auction Management</a>
                <a href="admin_sold_auctions.php"><i class="fas fa-trophy"></i> Sold Auctions</a>
                <a href="index.php"><i class="fas fa-home"></i> Back to Site</a>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_users; ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_auctions; ?></div>
                    <div class="stat-label">Total Auctions</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $pending_auctions; ?></div>
                    <div class="stat-label">Pending Auctions</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $approved_auctions; ?></div>
                    <div class="stat-label">Approved Auctions</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $sold_auctions; ?></div>
                    <div class="stat-label">Sold Auctions</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_bids; ?></div>
                    <div class="stat-label">Total Bids</div>
                </div>
            </div>

            <div class="recent-section">
                <h3><i class="fas fa-clock"></i> Recent Pending Auctions</h3>
                <?php if ($recent_pending && $recent_pending->num_rows > 0): ?>
                    <?php while ($auction = $recent_pending->fetch_assoc()): ?>
                        <div class="recent-item">
                            <div>
                                <strong><?php echo htmlspecialchars($auction['title']); ?></strong><br>
                                <small>By: <?php echo htmlspecialchars($auction['creator_name']); ?> | 
                                Created: <?php echo date('M j, Y', strtotime($auction['created_at'])); ?></small>
                            </div>
                            <div class="action-buttons">
                                <span class="status-badge status-pending">Pending</span>
                                <a href="admin_approve_auction.php?id=<?php echo $auction['id']; ?>&action=approve" 
                                   class="btn-small btn-approve" 
                                   onclick="return confirm('Approve this auction?')">Approve</a>
                                <a href="admin_approve_auction.php?id=<?php echo $auction['id']; ?>&action=reject" 
                                   class="btn-small btn-reject" 
                                   onclick="return confirm('Reject this auction?')">Reject</a>
                                <a href="auction_details.php?id=<?php echo $auction['id']; ?>" 
                                   class="btn-small btn-view">View</a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p>No pending auctions found.</p>
                <?php endif; ?>
            </div>

            <div class="recent-section">
                <h3><i class="fas fa-user-plus"></i> Recent Users</h3>
                <?php if ($recent_users && $recent_users->num_rows > 0): ?>
                    <?php while ($user = $recent_users->fetch_assoc()): ?>
                        <div class="recent-item">
                            <div>
                                <strong><?php echo htmlspecialchars($user['name']); ?></strong><br>
                                <small><?php echo htmlspecialchars($user['email']); ?> | 
                                Joined: <?php echo date('M j, Y', strtotime($user['created_at'])); ?></small>
                            </div>
                            <div>
                                <span class="status-badge <?php echo $user['role'] == 'admin' ? 'status-approved' : 'status-pending'; ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p>No recent users found.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
