<?php
require_once 'db.php';
require_admin();

$errors = [];
$success = '';

// Handle auction actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'approve_auction':
                $auction_id = $_POST['auction_id'];
                $stmt = $conn->prepare("UPDATE auctions SET status = 'approved' WHERE id = ?");
                $stmt->bind_param("i", $auction_id);
                
                if ($stmt->execute()) {
                    $success = "Auction approved successfully!";
                } else {
                    $errors[] = "Error approving auction.";
                }
                break;
                
            case 'reject_auction':
                $auction_id = $_POST['auction_id'];
                $stmt = $conn->prepare("UPDATE auctions SET status = 'rejected' WHERE id = ?");
                $stmt->bind_param("i", $auction_id);
                
                if ($stmt->execute()) {
                    $success = "Auction rejected successfully!";
                } else {
                    $errors[] = "Error rejecting auction.";
                }
                break;
                
            case 'delete_auction':
                $auction_id = $_POST['auction_id'];
                $stmt = $conn->prepare("DELETE FROM auctions WHERE id = ?");
                $stmt->bind_param("i", $auction_id);
                
                if ($stmt->execute()) {
                    $success = "Auction deleted successfully!";
                } else {
                    $errors[] = "Error deleting auction.";
                }
                break;
        }
    }
}

// Get filter status
$status_filter = isset($_GET['status']) ? clean_input($_GET['status']) : 'all';

// Build query based on filter
$query = "SELECT a.*, u.name as creator_name, 
          COALESCE(MAX(b.bid_amount), a.starting_price) as current_price,
          COUNT(b.id) as bid_count
          FROM auctions a 
          LEFT JOIN users u ON a.created_by = u.id 
          LEFT JOIN bids b ON a.id = b.auction_id";

if ($status_filter != 'all') {
    $query .= " WHERE a.status = '$status_filter'";
}

$query .= " GROUP BY a.id ORDER BY a.created_at DESC";

$auctions = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auction Management - Admin Dashboard</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .admin-container {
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
        .auctions-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .filter-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
        }
        .filter-tab {
            padding: 10px 20px;
            background: #f8f9fa;
            border: none;
            border-radius: 5px 5px 0 0;
            cursor: pointer;
            text-decoration: none;
            color: #666;
            transition: all 0.3s ease;
        }
        .filter-tab.active {
            background: #667eea;
            color: white;
        }
        .filter-tab:hover {
            background: #5a6fd8;
            color: white;
        }
        .auctions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        .auction-card {
            background: white;
            border: 1px solid #ddd;
            border-radius: 10px;
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .auction-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        .auction-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #666;
        }
        .auction-content {
            padding: 20px;
        }
        .auction-title {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 10px;
            color: #333;
        }
        .auction-description {
            color: #666;
            margin-bottom: 15px;
            font-size: 14px;
            line-height: 1.4;
        }
        .auction-meta {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            font-size: 14px;
        }
        .auction-price {
            font-weight: bold;
            color: #667eea;
        }
        .auction-bids {
            color: #666;
        }
        .auction-info {
            font-size: 12px;
            color: #666;
            margin-bottom: 15px;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: bold;
            display: inline-block;
            margin-bottom: 10px;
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
            flex-wrap: wrap;
        }
        .btn {
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-size: 12px;
            transition: background 0.3s ease;
            flex: 1;
            text-align: center;
            min-width: 80px;
        }
        .btn-success {
            background: #28a745;
            color: white;
        }
        .btn-success:hover {
            background: #218838;
        }
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        .btn-danger:hover {
            background: #c82333;
        }
        .btn-primary {
            background: #007bff;
            color: white;
        }
        .btn-primary:hover {
            background: #0056b3;
        }
        .btn-info {
            background: #17a2b8;
            color: white;
        }
        .btn-info:hover {
            background: #138496;
        }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .no-auctions {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        .no-auctions i {
            font-size: 48px;
            margin-bottom: 20px;
            color: #ddd;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="admin-container">
            <div class="admin-header">
                <h1><i class="fas fa-gavel"></i> Auction Management</h1>
                <p>Approve, reject, and manage all auction listings</p>
            </div>

            <div class="admin-nav">
                <a href="admin_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="admin_users.php"><i class="fas fa-users"></i> User Management</a>
                <a href="admin_auctions.php"><i class="fas fa-gavel"></i> Auction Management</a>
                <a href="index.php"><i class="fas fa-home"></i> Back to Site</a>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo $error; ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <p><?php echo $success; ?></p>
                </div>
            <?php endif; ?>

            <div class="auctions-section">
                <div class="filter-tabs">
                    <a href="?status=all" class="filter-tab <?php echo $status_filter == 'all' ? 'active' : ''; ?>">
                        <i class="fas fa-list"></i> All Auctions
                    </a>
                    <a href="?status=pending" class="filter-tab <?php echo $status_filter == 'pending' ? 'active' : ''; ?>">
                        <i class="fas fa-clock"></i> Pending (<?php echo $conn->query("SELECT COUNT(*) as count FROM auctions WHERE status = 'pending'")->fetch_assoc()['count']; ?>)
                    </a>
                    <a href="?status=approved" class="filter-tab <?php echo $status_filter == 'approved' ? 'active' : ''; ?>">
                        <i class="fas fa-check"></i> Approved (<?php echo $conn->query("SELECT COUNT(*) as count FROM auctions WHERE status = 'approved'")->fetch_assoc()['count']; ?>)
                    </a>
                    <a href="?status=rejected" class="filter-tab <?php echo $status_filter == 'rejected' ? 'active' : ''; ?>">
                        <i class="fas fa-times"></i> Rejected (<?php echo $conn->query("SELECT COUNT(*) as count FROM auctions WHERE status = 'rejected'")->fetch_assoc()['count']; ?>)
                    </a>
                </div>

                <?php if ($auctions && $auctions->num_rows > 0): ?>
                    <div class="auctions-grid">
                        <?php while ($auction = $auctions->fetch_assoc()): ?>
                            <div class="auction-card">
                                <div class="auction-image">
                                    <?php if ($auction['image']): ?>
                                        <img src="uploads/<?php echo htmlspecialchars($auction['image']); ?>" 
                                             alt="<?php echo htmlspecialchars($auction['title']); ?>"
                                             style="width: 100%; height: 100%; object-fit: cover;">
                                    <?php else: ?>
                                        <i class="fas fa-image" style="font-size: 48px;"></i>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="auction-content">
                                    <div class="status-badge status-<?php echo $auction['status']; ?>">
                                        <?php echo ucfirst($auction['status']); ?>
                                    </div>
                                    
                                    <h3 class="auction-title"><?php echo htmlspecialchars($auction['title']); ?></h3>
                                    <p class="auction-description">
                                        <?php echo htmlspecialchars(substr($auction['description'], 0, 100)) . '...'; ?>
                                    </p>
                                    
                                    <div class="auction-meta">
                                        <span class="auction-price">$<?php echo number_format($auction['current_price'], 2); ?></span>
                                        <span class="auction-bids"><?php echo $auction['bid_count']; ?> bids</span>
                                    </div>
                                    
                                    <div class="auction-info">
                                        <div><strong>Created by:</strong> <?php echo htmlspecialchars($auction['creator_name']); ?></div>
                                        <div><strong>Created:</strong> <?php echo date('M j, Y', strtotime($auction['created_at'])); ?></div>
                                        <div><strong>Ends:</strong> <?php echo date('M j, Y', strtotime($auction['end_time'])); ?></div>
                                    </div>
                                    
                                    <div class="action-buttons">
                                        <?php if ($auction['status'] == 'pending'): ?>
                                            <form method="POST" style="flex: 1;">
                                                <input type="hidden" name="action" value="approve_auction">
                                                <input type="hidden" name="auction_id" value="<?php echo $auction['id']; ?>">
                                                <button type="submit" class="btn btn-success" onclick="return confirm('Approve this auction?')">
                                                    <i class="fas fa-check"></i> Approve
                                                </button>
                                            </form>
                                            <form method="POST" style="flex: 1;">
                                                <input type="hidden" name="action" value="reject_auction">
                                                <input type="hidden" name="auction_id" value="<?php echo $auction['id']; ?>">
                                                <button type="submit" class="btn btn-danger" onclick="return confirm('Reject this auction?')">
                                                    <i class="fas fa-times"></i> Reject
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <a href="auction_details.php?id=<?php echo $auction['id']; ?>" class="btn btn-info">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        
                                        <form method="POST" style="flex: 1;">
                                            <input type="hidden" name="action" value="delete_auction">
                                            <input type="hidden" name="auction_id" value="<?php echo $auction['id']; ?>">
                                            <button type="submit" class="btn btn-danger" onclick="return confirm('Delete this auction permanently?')">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="no-auctions">
                        <i class="fas fa-inbox"></i>
                        <h3>No auctions found</h3>
                        <p>There are no auctions with the selected status.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
