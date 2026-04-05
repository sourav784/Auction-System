<?php
// Database configuration
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'auction_system';

// Create connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Start session
session_start();

// Helper functions
function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function is_admin() {
    if (!is_logged_in()) {
        return false;
    }
    
    global $conn;
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        return $user['role'] === 'admin';
    }
    
    return false;
}

function require_admin() {
    if (!is_admin()) {
        redirect('index.php');
    }
}

function require_login() {
    if (!is_logged_in()) {
        redirect('login.php');
    }
}

function redirect($url) {
    header("Location: $url");
    exit();
}
?>
