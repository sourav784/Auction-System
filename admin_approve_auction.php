<?php
require_once 'db.php';
require_admin();

$auction_id = $_GET['id'];
$action = $_GET['action'];

if (!in_array($action, ['approve', 'reject'])) {
    redirect('admin_auctions.php');
}

$stmt = $conn->prepare("UPDATE auctions SET status = ? WHERE id = ?");
$stmt->bind_param("si", $action, $auction_id);

if ($stmt->execute()) {
    $_SESSION['success'] = "Auction " . $action . "d successfully!";
} else {
    $_SESSION['error'] = "Error updating auction status.";
}

redirect('admin_auctions.php');
?>
