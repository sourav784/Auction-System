<?php
require_once 'db.php';
require_once 'auction_manager.php';

$auction_id = $_GET['id'] ?? 0;
$errors = [];
$success = '';

if (!$auction_id) {
    redirect('index.php');
}

// Get auction details
$stmt = $conn->prepare("SELECT a.*, u.name as creator_name FROM auctions a LEFT JOIN users u ON a.created_by = u.id WHERE a.id = ?");
$stmt->bind_param("i", $auction_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    redirect('index.php');
}

$auction = $result->fetch_assoc();

// Get current highest bid
$stmt = $conn->prepare("SELECT MAX(bid_amount) as max_bid FROM bids WHERE auction_id = ?");
$stmt->bind_param("i", $auction_id);
$stmt->execute();
$bid_result = $stmt->get_result();
$bid_data = $bid_result->fetch_assoc();
$current_price = $bid_data['max_bid'] ?: $auction['starting_price'];

// Get bid history
$stmt = $conn->prepare("SELECT b.*, u.name as bidder_name FROM bids b LEFT JOIN users u ON b.user_id = u.id WHERE b.auction_id = ? ORDER BY b.bid_amount DESC LIMIT 10");
$stmt->bind_param("i", $auction_id);
$stmt->execute();
$bid_history = $stmt->get_result();

// Handle bid submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && is_logged_in()) {
    $bid_amount = floatval($_POST['bid_amount']);
    
    if ($bid_amount <= $current_price) {
        $errors[] = "Bid must be higher than current price of $" . number_format($current_price, 2);
    }
    
    if ($bid_amount <= 0) {
        $errors[] = "Bid amount must be positive.";
    }
    
    if (empty($errors)) {
        $user_id = $_SESSION['user_id'];
        
        // Update auction current price
        $stmt = $conn->prepare("UPDATE auctions SET current_price = ? WHERE id = ?");
        $stmt->bind_param("di", $bid_amount, $auction_id);
        $stmt->execute();
        
        // Insert bid
        $stmt = $conn->prepare("INSERT INTO bids (auction_id, user_id, bid_amount) VALUES (?, ?, ?)");
        $stmt->bind_param("iid", $auction_id, $user_id, $bid_amount);
        
        if ($stmt->execute()) {
            $success = "Bid placed successfully!";
            $current_price = $bid_amount;
            
            // Refresh bid history
            $stmt = $conn->prepare("SELECT b.*, u.name as bidder_name FROM bids b LEFT JOIN users u ON b.user_id = u.id WHERE b.auction_id = ? ORDER BY b.bid_amount DESC LIMIT 10");
            $stmt->bind_param("i", $auction_id);
            $stmt->execute();
            $bid_history = $stmt->get_result();
        } else {
            $errors[] = "Failed to place bid. Please try again.";
        }
    }
}

// Check if auction has ended
$has_ended = strtotime($auction['end_time']) < time();
$winner_info = null;

if ($auction['status'] === 'sold' || $auction['winner_id']) {
    $winner_info = getAuctionWinner($auction_id);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($auction['title']); ?> - AuctionHub</title>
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
                    <a href="index.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Auctions
                    </a>
                    <?php if (is_logged_in()): ?>
                        <span class="welcome-text">Welcome, <strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong></span>
                        <a href="logout.php" class="btn btn-secondary">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-primary">
                            <i class="fas fa-sign-in-alt"></i> Login
                        </a>
                    <?php endif; ?>
                </nav>
            </div>
        </header>
        
        <main>
            <div class="auction-detail modern-detail">
                <div class="auction-main">
                    <div class="auction-gallery">
                        <?php if ($auction['image']): ?>
                            <img src="uploads/<?php echo htmlspecialchars($auction['image']); ?>" 
                                 alt="<?php echo htmlspecialchars($auction['title']); ?>" 
                                 class="main-image">
                        <?php else: ?>
                            <div class="placeholder-image-large">
                                <i class="fas fa-image"></i>
                                <span>No Image Available</span>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="auction-content">
                        <h1 class="auction-title"><?php echo htmlspecialchars($auction['title']); ?></h1>
                        
                        <div class="auction-description">
                            <h3>Description</h3>
                            <p><?php echo nl2br(htmlspecialchars($auction['description'])); ?></p>
                        </div>
                        
                        <div class="auction-meta-info">
                            <div class="info-grid">
                                <div class="info-item">
                                    <div class="info-icon">
                                        <i class="fas fa-user"></i>
                                    </div>
                                    <div class="info-content">
                                        <span class="info-label">Posted by</span>
                                        <span class="info-value"><?php echo htmlspecialchars($auction['creator_name']); ?></span>
                                    </div>
                                </div>
                                
                                <div class="info-item">
                                    <div class="info-icon">
                                        <i class="fas fa-tag"></i>
                                    </div>
                                    <div class="info-content">
                                        <span class="info-label">Starting Price</span>
                                        <span class="info-value">$<?php echo number_format($auction['starting_price'], 2); ?></span>
                                    </div>
                                </div>
                                
                                <div class="info-item">
                                    <div class="info-icon">
                                        <i class="fas fa-calendar"></i>
                                    </div>
                                    <div class="info-content">
                                        <span class="info-label">End Time</span>
                                        <span class="info-value"><?php echo date('M j, Y H:i', strtotime($auction['end_time'])); ?></span>
                                    </div>
                                </div>
                                
                                <div class="info-item countdown" data-end-time="<?php echo $auction['end_time']; ?>">
                                    <div class="info-icon">
                                        <i class="fas fa-clock"></i>
                                    </div>
                                    <div class="info-content">
                                        <span class="info-label">Time Remaining</span>
                                        <span class="info-value timer">Loading...</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="auction-sidebar">
                    <div class="current-bid">
                        <h3>Current Bid</h3>
                        <div class="price-display">
                            $<?php echo number_format($current_price, 2); ?>
                        </div>
                        
                        <?php if ($auction['status'] === 'sold' && $winner_info): ?>
                            <div class="auction-sold">
                                <div class="sold-announcement">
                                    <i class="fas fa-trophy"></i>
                                    <h3>Auction Sold!</h3>
                                    <p>This auction has been won by <strong><?php echo htmlspecialchars($winner_info['winner_name']); ?></strong></p>
                                    <div class="winning-details">
                                        <div class="winning-price">
                                            <span>Winning Bid:</span>
                                            <strong>$<?php echo number_format($auction['final_price'], 2); ?></strong>
                                        </div>
                                        <div class="winning-time">
                                            <span>Auction Ended:</span>
                                            <strong><?php echo date('M j, Y H:i', strtotime($auction['end_time'])); ?></strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php elseif ($auction['status'] === 'ended'): ?>
                            <div class="auction-ended">
                                <p>This auction ended with no bids.</p>
                            </div>
                        <?php elseif ($has_ended): ?>
                            <div class="auction-ended">
                                <p>This auction has ended.</p>
                            </div>
                        <?php elseif (is_logged_in()): ?>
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
                            
                            <form method="POST" action="" class="bid-form">
                                <div class="form-group">
                                    <label for="bid_amount">Your Bid:</label>
                                    <input type="number" id="bid_amount" name="bid_amount" 
                                           step="0.01" min="<?php echo $current_price + 0.01; ?>" 
                                           value="<?php echo $current_price + 1; ?>" required>
                                </div>
                                <button type="submit" class="btn btn-primary">Place Bid</button>
                            </form>
                        <?php else: ?>
                            <div class="login-required">
                                <p>Please <a href="login.php">login</a> to place a bid.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="bid-history">
                        <h3>Recent Bids</h3>
                        <?php if ($bid_history && $bid_history->num_rows > 0): ?>
                            <div class="bid-list">
                                <?php while ($bid = $bid_history->fetch_assoc()): ?>
                                    <div class="bid-item">
                                        <span class="bidder"><?php echo htmlspecialchars($bid['bidder_name']); ?></span>
                                        <span class="amount">$<?php echo number_format($bid['bid_amount'], 2); ?></span>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <p>No bids yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script src="assets/js/countdown.js"></script>
</body>
</html>
