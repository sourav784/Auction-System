<?php
require_once 'db.php';

// Check if user is logged in
if (!is_logged_in()) {
    redirect('login.php');
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = clean_input($_POST['title']);
    $description = clean_input($_POST['description']);
    $starting_price = floatval($_POST['starting_price']);
    $end_time = $_POST['end_time'];
    $image_path = null;
    
    // Handle image upload with better error handling
    if (isset($_FILES['image']) && is_uploaded_file($_FILES['image']['tmp_name'])) {
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        // Get file info
        $file_name = $_FILES['image']['name'];
        $file_tmp = $_FILES['image']['tmp_name'];
        $file_size = $_FILES['image']['size'];
        $file_type = $_FILES['image']['type'];
        $file_error = $_FILES['image']['error'];
        
        echo "<div style='background: #f0f0f0; padding: 10px; margin: 10px; border: 1px solid #ccc;'>";
        echo "<strong>Debug Info:</strong><br>";
        echo "File Name: $file_name<br>";
        echo "File Type: $file_type<br>";
        echo "File Size: $file_size bytes<br>";
        echo "File Error: $file_error<br>";
        echo "Tmp Name: $file_tmp<br>";
        echo "</div>";
        
        // Validate file
        if ($file_error !== UPLOAD_ERR_OK) {
            $error_messages = [
                UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize directive in php.ini',
                UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE directive in HTML form',
                UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
                UPLOAD_ERR_NO_FILE => 'No file was uploaded',
                UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder',
                UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
                UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload'
            ];
            
            $errors[] = "Upload error: " . ($error_messages[$file_error] ?? 'Unknown error');
        }
        
        if (!in_array($file_type, $allowed_types)) {
            $errors[] = "Only JPG, PNG, GIF, and WebP images are allowed. Your file type: $file_type";
        }
        
        if ($file_size > $max_size) {
            $errors[] = "Image size must be less than 5MB. Your file size: " . round($file_size / 1024 / 1024, 2) . "MB";
        }
        
        if (empty($errors)) {
            // Ensure uploads directory exists
            if (!is_dir('uploads')) {
                if (!mkdir('uploads', 0755, true)) {
                    $errors[] = "Failed to create uploads directory.";
                }
            }
            
            // Check if uploads directory is writable
            if (!is_writable('uploads')) {
                $errors[] = "Uploads directory is not writable. Please check permissions.";
            }
            
            if (empty($errors)) {
                // Generate unique filename
                $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $filename = 'auction_' . time() . '_' . uniqid() . '.' . $file_extension;
                $upload_path = 'uploads/' . $filename;
                
                echo "<div style='background: #e8f5e8; padding: 10px; margin: 10px; border: 1px solid #ccc;'>";
                echo "<strong>Upload Attempt:</strong><br>";
                echo "Target Path: $upload_path<br>";
                echo "Source: $file_tmp<br>";
                echo "</div>";
                
                // Move uploaded file
                if (move_uploaded_file($file_tmp, $upload_path)) {
                    $image_path = $filename;
                    echo "<div style='background: #d4edda; padding: 10px; margin: 10px; border: 1px solid #c3e6cb; color: #155724;'>";
                    echo "<strong>✓ File uploaded successfully!</strong><br>";
                    echo "Saved as: $filename<br>";
                    echo "Full path: $upload_path<br>";
                    echo "</div>";
                } else {
                    $errors[] = "Failed to move uploaded file. Check directory permissions.";
                }
            }
        }
    }
    
    // Validation
    if (empty($title) || empty($description) || empty($starting_price) || empty($end_time)) {
        $errors[] = "All fields are required.";
    }
    
    if (strlen($title) < 3) {
        $errors[] = "Title must be at least 3 characters long.";
    }
    
    if (strlen($description) < 10) {
        $errors[] = "Description must be at least 10 characters long.";
    }
    
    if ($starting_price <= 0) {
        $errors[] = "Starting price must be positive.";
    }
    
    // Check if end time is in the future
    if (strtotime($end_time) <= time()) {
        $errors[] = "End time must be in the future.";
    }
    
    // If no errors, create auction
    if (empty($errors)) {
        $user_id = $_SESSION['user_id'];
        
        $stmt = $conn->prepare("INSERT INTO auctions (title, description, starting_price, end_time, image, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdssi", $title, $description, $starting_price, $end_time, $image_path, $user_id);
        
        if ($stmt->execute()) {
            $success = "Auction created successfully!";
            // Clear form
            $title = $description = $starting_price = $end_time = '';
        } else {
            $errors[] = "Failed to create auction. Please try again. Error: " . $stmt->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Auction - AuctionHub (Debug Version)</title>
    <link rel="stylesheet" href="assets/css/style.css">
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
                    <span class="welcome-text">Welcome, <strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong></span>
                    <a href="logout.php" class="btn btn-secondary">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </nav>
            </div>
        </header>
        
        <main>
            <div class="form-container modern-form">
                <div class="form-header">
                    <h2>Create New Auction (Debug Version)</h2>
                    <p>List your item and start the bidding!</p>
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
                        <p><a href="index.php">View your auction</a></p>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" enctype="multipart/form-data" class="auction-form">
                    <div class="form-group">
                        <label for="title">Auction Title:</label>
                        <input type="text" id="title" name="title" required 
                               value="<?php echo htmlspecialchars($title ?? ''); ?>"
                               placeholder="Enter a descriptive title for your item">
                    </div>
                    
                    <div class="form-group">
                        <label for="starting_price">Starting Price ($):</label>
                        <input type="number" id="starting_price" name="starting_price" 
                               step="0.01" min="0.01" required 
                               value="<?php echo htmlspecialchars($starting_price ?? ''); ?>"
                               placeholder="0.00">
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description:</label>
                        <textarea id="description" name="description" rows="6" required 
                                  placeholder="Describe your item in detail - condition, features, dimensions, etc."><?php echo htmlspecialchars($description ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="image">Item Image (Optional):</label>
                        <input type="file" id="image" name="image" accept="image/*">
                        <small>Max size: 5MB. Allowed: JPG, PNG, GIF, WebP</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="end_time">Auction End Time:</label>
                        <input type="datetime-local" id="end_time" name="end_time" required 
                               value="<?php echo htmlspecialchars($end_time ?? ''); ?>">
                        <small>Choose a date and time at least 1 hour from now</small>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary btn-large">
                            <i class="fas fa-rocket"></i> Create Auction
                        </button>
                        <a href="index.php" class="btn btn-outline btn-large">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </main>
    </div>
    
    <script>
        // Set minimum datetime to 1 hour from now
        document.addEventListener('DOMContentLoaded', function() {
            const end_timeInput = document.getElementById('end_time');
            const now = new Date();
            now.setHours(now.getHours() + 1);
            const minDateTime = now.toISOString().slice(0, 16);
            end_timeInput.min = minDateTime;
            
            // Set default value to 24 hours from now
            const defaultDateTime = new Date();
            defaultDateTime.setHours(defaultDateTime.getHours() + 24);
            end_timeInput.value = defaultDateTime.toISOString().slice(0, 16);
        });
    </script>
</body>
</html>
