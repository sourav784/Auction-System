<?php
require_once 'db.php';
require_once 'auction_manager.php';

// Check if user is admin
if (!is_logged_in() || $_SESSION['user_role'] !== 'admin') {
    redirect('index.php');
}

$errors = [];
$success = '';

// Handle admin actions for sold auctions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    $auction_id = intval($_POST['auction_id']);
    
    if ($action == 'update_payment_status') {
        $payment_status = $_POST['payment_status'];
        $admin_notes = trim($_POST['admin_notes']);
        $admin_id = $_SESSION['user_id'];
        
        if (in_array($payment_status, ['pending', 'paid', 'refunded'])) {
            $stmt = $conn->prepare("UPDATE auction_winners SET payment_status = ?, admin_notes = ?, updated_at = CURRENT_TIMESTAMP WHERE auction_id = ?");
            $stmt->bind_param("ssi", $payment_status, $admin_notes, $auction_id);
            
            if ($stmt->execute()) {
                $success = "Payment status updated successfully!";
            } else {
                $errors[] = "Failed to update payment status.";
            }
        } else {
            $errors[] = "Invalid payment status.";
        }
    }
}

// Get sold auctions with pagination
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

// Get total sold auctions count
$count_result = $conn->query("SELECT COUNT(*) as total FROM auctions WHERE status = 'sold'");
$total_auctions = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_auctions / $limit);

// Get sold auctions
$sold_auctions = getSoldAuctions($limit, $offset);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sold Auctions - Admin Dashboard</title>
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
                    <i class="fas fa-gavel"></i>
                    <h1>AuctionHub</h1>
                </div>
                <nav class="main-nav">
                    <a href="admin_dashboard.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Admin Dashboard
                    </a>
                    <span class="welcome-text">Welcome, <strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong></span>
                    <a href="logout.php" class="btn btn-secondary">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </nav>
            </div>
        </header>
        
        <main>
            <div class="admin-section">
                <div class="section-header">
                    <h2><i class="fas fa-trophy"></i> Sold Auctions Management</h2>
                </div>
                
                <?php if (!empty($errors)): ?>
                    <div class="error-messages">
                        <?php foreach ($errors as $error): ?>
                            <p><?php echo $error; ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="success-message">
                        <p><?php echo $success; ?></p>
                    </div>
                <?php endif; ?>
                
                <div class="sold-auctions-container">
                    <?php if ($sold_auctions && $sold_auctions->num_rows > 0): ?>
                        <?php while ($auction = $sold_auctions->fetch_assoc()): ?>
                            <div class="auction-card sold-auction-card">
                                <div class="auction-header">
                                    <div class="auction-info">
                                        <h3><a href="auction_details.php?id=<?php echo $auction['id']; ?>"><?php echo htmlspecialchars($auction['title']); ?></a></h3>
                                        <span class="auction-id">Auction #<?php echo $auction['id']; ?></span>
                                    </div>
                                    <div class="auction-status">
                                        <span class="status-badge status-sold">Sold</span>
                                    </div>
                                </div>
                                
                                <div class="auction-details">
                                    <div class="detail-grid">
                                        <div class="detail-item">
                                            <strong>Seller:</strong> <?php echo htmlspecialchars($auction['creator_name']); ?>
                                        </div>
                                        <div class="detail-item">
                                            <strong>Winner:</strong> <?php echo htmlspecialchars($auction['winner_name']); ?>
                                        </div>
                                        <div class="detail-item">
                                            <strong>Final Price:</strong> $<?php echo number_format($auction['final_price'], 2); ?>
                                        </div>
                                        <div class="detail-item">
                                            <strong>Ended:</strong> <?php echo date('M j, Y H:i', strtotime($auction['end_time'])); ?>
                                        </div>
                                        <div class="detail-item">
                                            <strong>Payment Status:</strong> 
                                            <span class="payment-status payment-<?php echo $auction['payment_status']; ?>">
                                                <?php echo ucfirst($auction['payment_status']); ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <?php if ($auction['admin_notes']): ?>
                                        <div class="admin-notes">
                                            <strong>Admin Notes:</strong>
                                            <p><?php echo nl2br(htmlspecialchars($auction['admin_notes'])); ?></p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="auction-actions">
                                    <form method="POST" action="" class="payment-form">
                                        <input type="hidden" name="action" value="update_payment_status">
                                        <input type="hidden" name="auction_id" value="<?php echo $auction['id']; ?>">
                                        
                                        <div class="form-row">
                                            <div class="form-group">
                                                <label for="payment_status_<?php echo $auction['id']; ?>">Payment Status:</label>
                                                <select name="payment_status" id="payment_status_<?php echo $auction['id']; ?>" required>
                                                    <option value="pending" <?php echo $auction['payment_status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="paid" <?php echo $auction['payment_status'] === 'paid' ? 'selected' : ''; ?>>Paid</option>
                                                    <option value="refunded" <?php echo $auction['payment_status'] === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                                                </select>
                                            </div>
                                            <div class="form-group">
                                                <label for="admin_notes_<?php echo $auction['id']; ?>">Admin Notes:</label>
                                                <textarea name="admin_notes" id="admin_notes_<?php echo $auction['id']; ?>" rows="2" placeholder="Add notes about this transaction..."><?php echo htmlspecialchars($auction['admin_notes'] ?? ''); ?></textarea>
                                            </div>
                                        </div>
                                        
                                        <div class="form-actions">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-save"></i> Update Status
                                            </button>
                                            <a href="auction_details.php?id=<?php echo $auction['id']; ?>" class="btn btn-outline">
                                                <i class="fas fa-eye"></i> View Details
                                            </a>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="no-auctions">
                            <i class="fas fa-trophy"></i>
                            <h3>No sold auctions</h3>
                            <p>There are no sold auctions to manage at the moment.</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?>" class="btn btn-outline">
                                <i class="fas fa-chevron-left"></i> Previous
                            </a>
                        <?php endif; ?>
                        
                        <span class="page-info">Page <?php echo $page; ?> of <?php echo $total_pages; ?></span>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?php echo $page + 1; ?>" class="btn btn-outline">
                                Next <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <style>
        .sold-auctions-container {
            display: grid;
            gap: 1.5rem;
        }
        
        .sold-auction-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            border: 1px solid #e5e7eb;
            overflow: hidden;
        }
        
        .auction-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem;
            border-bottom: 1px solid #e5e7eb;
            background: #f9fafb;
        }
        
        .auction-info h3 {
            margin: 0 0 0.25rem 0;
            color: #1f2937;
            font-size: 1.125rem;
        }
        
        .auction-info h3 a {
            color: inherit;
            text-decoration: none;
            transition: color 0.2s;
        }
        
        .auction-info h3 a:hover {
            color: #667eea;
        }
        
        .auction-id {
            color: #6b7280;
            font-size: 0.875rem;
        }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-sold {
            background: #d1fae5;
            color: #065f46;
        }
        
        .payment-status {
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .payment-pending {
            background: #fef3c7;
            color: #92400e;
        }
        
        .payment-paid {
            background: #d1fae5;
            color: #065f46;
        }
        
        .payment-refunded {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .auction-details {
            padding: 1.5rem;
        }
        
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .detail-item {
            color: #4b5563;
            font-size: 0.875rem;
        }
        
        .detail-item strong {
            color: #1f2937;
            display: block;
            margin-bottom: 0.25rem;
        }
        
        .admin-notes {
            background: #eff6ff;
            padding: 1rem;
            border-radius: 8px;
            border-left: 4px solid #3b82f6;
            margin-bottom: 1rem;
        }
        
        .admin-notes strong {
            color: #1f2937;
            display: block;
            margin-bottom: 0.5rem;
        }
        
        .admin-notes p {
            margin: 0;
            color: #4b5563;
            line-height: 1.5;
        }
        
        .auction-actions {
            padding: 1.5rem;
            border-top: 1px solid #e5e7eb;
            background: #f9fafb;
        }
        
        .payment-form {
            background: white;
            padding: 1rem;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .form-group {
            margin-bottom: 0;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #374151;
        }
        
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 0.875rem;
        }
        
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
        }
        
        .no-auctions {
            text-align: center;
            padding: 4rem 2rem;
            color: #6b7280;
        }
        
        .no-auctions i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.3;
        }
        
        .no-auctions h3 {
            color: #4b5563;
            margin-bottom: 0.5rem;
        }
    </style>
</body>
</html>
