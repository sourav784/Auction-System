<?php
require_once 'db.php';

/**
 * Check and process ended auctions to determine winners
 */
function processEndedAuctions() {
    global $conn;
    
    // Get approved auctions that have ended but haven't been processed
    $sql = "SELECT a.*, u.name as creator_name 
            FROM auctions a 
            LEFT JOIN users u ON a.created_by = u.id 
            WHERE a.status = 'approved' 
            AND a.end_time <= NOW() 
            AND a.winner_id IS NULL";
    
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        while ($auction = $result->fetch_assoc()) {
            determineAuctionWinner($auction);
        }
    }
}

/**
 * Determine the winner for a specific auction
 */
function determineAuctionWinner($auction) {
    global $conn;
    
    $auction_id = $auction['id'];
    
    // Get the highest bid for this auction
    $bid_sql = "SELECT b.*, u.name as bidder_name, u.email as bidder_email 
                FROM bids b 
                LEFT JOIN users u ON b.user_id = u.id 
                WHERE b.auction_id = ? 
                ORDER BY b.bid_amount DESC, b.bid_time ASC 
                LIMIT 1";
    
    $stmt = $conn->prepare($bid_sql);
    $stmt->bind_param("i", $auction_id);
    $stmt->execute();
    $bid_result = $stmt->get_result();
    
    if ($bid_result && $bid_result->num_rows > 0) {
        // We have a winner
        $winning_bid = $bid_result->fetch_assoc();
        
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Update auction with winner information
            $update_sql = "UPDATE auctions 
                          SET status = 'sold', 
                              winner_id = ?, 
                              final_price = ? 
                          WHERE id = ?";
            
            $stmt = $conn->prepare($update_sql);
            $stmt->bind_param("idi", $winning_bid['user_id'], $winning_bid['bid_amount'], $auction_id);
            $stmt->execute();
            
            // Create winner record
            $winner_sql = "INSERT INTO auction_winners 
                          (auction_id, winner_id, winning_bid_id, final_price, auction_ended_time) 
                          VALUES (?, ?, ?, ?, ?)";
            
            $stmt = $conn->prepare($winner_sql);
            $stmt->bind_param("iidds", $auction_id, $winning_bid['user_id'], $winning_bid['id'], 
                              $winning_bid['bid_amount'], $auction['end_time']);
            $stmt->execute();
            
            $conn->commit();
            
            // Log the successful sale
            error_log("Auction #{$auction_id} sold to user {$winning_bid['user_id']} for {$winning_bid['bid_amount']}");
            
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Failed to process auction winner for auction #{$auction_id}: " . $e->getMessage());
        }
        
    } else {
        // No bids received - mark as ended without winner
        $update_sql = "UPDATE auctions SET status = 'ended' WHERE id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("i", $auction_id);
        $stmt->execute();
        
        error_log("Auction #{$auction_id} ended with no bids");
    }
}

/**
 * Get auction winner information
 */
function getAuctionWinner($auction_id) {
    global $conn;
    
    $sql = "SELECT aw.*, u.name as winner_name, u.email as winner_email, b.bid_time as winning_time
            FROM auction_winners aw
            LEFT JOIN users u ON aw.winner_id = u.id
            LEFT JOIN bids b ON aw.winning_bid_id = b.id
            WHERE aw.auction_id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $auction_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->num_rows > 0 ? $result->fetch_assoc() : null;
}

/**
 * Check if auction can be processed for winner determination
 */
function canProcessAuction($auction) {
    return $auction['status'] === 'approved' && 
           strtotime($auction['end_time']) <= time() && 
           $auction['winner_id'] === null;
}

/**
 * Get all sold auctions for admin management
 */
function getSoldAuctions($limit = 50, $offset = 0) {
    global $conn;
    
    $sql = "SELECT a.*, u.name as creator_name, w.name as winner_name, aw.payment_status, aw.admin_notes
            FROM auctions a
            LEFT JOIN users u ON a.created_by = u.id
            LEFT JOIN users w ON a.winner_id = w.id
            LEFT JOIN auction_winners aw ON a.id = aw.auction_id
            WHERE a.status = 'sold'
            ORDER BY a.end_time DESC
            LIMIT ? OFFSET ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $limit, $offset);
    $stmt->execute();
    
    return $stmt->get_result();
}

// Automatically process ended auctions when this file is included
processEndedAuctions();
?>
