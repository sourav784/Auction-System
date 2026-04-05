<?php
require_once 'db.php';

// Check if user is logged in
if (!is_logged_in()) {
    redirect('login.php');
}

$errors = [];
$success = '';

// Get user's own auctions (pending and approved)
$user_id = $_SESSION['user_id'];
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

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = clean_input($_POST['title']);
    $description = clean_input($_POST['description']);
    $starting_price = floatval($_POST['starting_price']);
    $end_time = $_POST['end_time'];
    $image_path = null;
    
    // Handle image upload
    if (isset($_FILES['image']) && is_uploaded_file($_FILES['image']['tmp_name'])) {
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        // Ensure uploads directory exists and is writable
        if (!is_dir('uploads')) {
            mkdir('uploads', 0755, true);
        }
        
        if (!is_writable('uploads')) {
            $errors[] = "Uploads directory is not writable. Please check permissions.";
        } else {
            // Get file info
            $file_name = $_FILES['image']['name'];
            $file_tmp = $_FILES['image']['tmp_name'];
            $file_size = $_FILES['image']['size'];
            $file_type = $_FILES['image']['type'];
            $file_error = $_FILES['image']['error'];
            
            // Validate file
            if ($file_error !== UPLOAD_ERR_OK) {
                $error_messages = [
                    UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize directive',
                    UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE directive',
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
                // Generate unique filename
                $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $filename = 'auction_' . time() . '_' . uniqid() . '.' . $file_extension;
                $upload_path = 'uploads/' . $filename;
                
                // Move uploaded file
                if (move_uploaded_file($file_tmp, $upload_path)) {
                    $image_path = $filename;
                } else {
                    $errors[] = "Failed to upload image. Please try again.";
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
        
        $stmt = $conn->prepare("INSERT INTO auctions (title, description, starting_price, end_time, image, created_by, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
        $stmt->bind_param("ssdssi", $title, $description, $starting_price, $end_time, $image_path, $user_id);
        
        if ($stmt->execute()) {
            $success = "Auction created successfully! It will be visible after admin approval.";
            // Clear form
            $title = $description = $starting_price = $end_time = '';
        } else {
            $errors[] = "Failed to create auction. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Auction - AuctionHub</title>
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
                    <h2>Create New Auction</h2>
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
                    <div class="form-row">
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
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description:</label>
                        <textarea id="description" name="description" rows="6" required 
                                  placeholder="Describe your item in detail - condition, features, dimensions, etc."><?php echo htmlspecialchars($description ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="image">Item Image (Optional):</label>
                        <div class="file-upload-wrapper">
                            <input type="file" id="image" name="image" accept="image/*" class="file-input">
                            <label for="image" class="file-label">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <span class="file-text">Choose Image or Drag & Drop</span>
                                <span class="file-subtext">JPG, PNG, GIF, WebP (Max 5MB)</span>
                            </label>
                            <div id="image-preview" class="image-preview"></div>
                        </div>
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
        
        <!-- User's Auctions Section -->
        <section class="user-auctions-section" style="margin: 40px 0; padding: 0 20px;">
            <div class="section-header" style="text-align: center; margin-bottom: 30px;">
                <h2 style="font-size: 28px; color: #333; margin-bottom: 10px;">Your Auctions</h2>
                <p style="color: #666;">Manage your auction listings - pending approval and active auctions</p>
            </div>
            
            <?php if ($user_auctions && $user_auctions->num_rows > 0): ?>
                <div class="auctions-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; max-width: 1200px; margin: 0 auto;">
                    <?php while ($auction = $user_auctions->fetch_assoc()): ?>
                        <div class="auction-card modern-card" style="background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.1); transition: transform 0.3s ease;">
                            <div class="card-image" style="position: relative; height: 200px; background: #f8f9fa;">
                                <?php if ($auction['image']): ?>
                                    <img src="uploads/<?php echo htmlspecialchars($auction['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($auction['title']); ?>"
                                         style="width: 100%; height: 100%; object-fit: cover;">
                                <?php else: ?>
                                    <div style="display: flex; align-items: center; justify-content: center; height: 100%; color: #666;">
                                        <i class="fas fa-image" style="font-size: 48px;"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Status Badge -->
                                <div style="position: absolute; top: 10px; right: 10px;">
                                    <?php if ($auction['status'] == 'pending'): ?>
                                        <span style="background: #fff3cd; color: #856404; padding: 5px 10px; border-radius: 15px; font-size: 12px; font-weight: bold;">
                                            <i class="fas fa-clock"></i> Pending Approval
                                        </span>
                                    <?php elseif ($auction['status'] == 'approved'): ?>
                                        <span style="background: #d4edda; color: #155724; padding: 5px 10px; border-radius: 15px; font-size: 12px; font-weight: bold;">
                                            <i class="fas fa-check"></i> Approved
                                        </span>
                                    <?php elseif ($auction['status'] == 'rejected'): ?>
                                        <span style="background: #f8d7da; color: #721c24; padding: 5px 10px; border-radius: 15px; font-size: 12px; font-weight: bold;">
                                            <i class="fas fa-times"></i> Rejected
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="card-content" style="padding: 20px;">
                                <h3 style="margin: 0 0 10px 0; color: #333; font-size: 18px;"><?php echo htmlspecialchars($auction['title']); ?></h3>
                                <p style="color: #666; margin: 0 0 15px 0; font-size: 14px; line-height: 1.4;">
                                    <?php echo htmlspecialchars(substr($auction['description'], 0, 80)) . '...'; ?>
                                </p>
                                
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                                    <div>
                                        <div style="font-size: 20px; font-weight: bold; color: #667eea;">
                                            $<?php echo number_format($auction['current_price'], 2); ?>
                                        </div>
                                        <div style="font-size: 12px; color: #666;">
                                            <?php echo $auction['bid_count']; ?> bids
                                        </div>
                                    </div>
                                    <div style="text-align: right;">
                                        <div style="font-size: 12px; color: #666;">
                                            <i class="fas fa-clock"></i> 
                                            <?php 
                                            $time_left = strtotime($auction['end_time']) - time();
                                            if ($time_left > 0) {
                                                echo endsIn($time_left);
                                            } else {
                                                echo "Ended";
                                            }
                                            ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <div style="display: flex; gap: 10px;">
                                    <a href="auction_details.php?id=<?php echo $auction['id']; ?>" 
                                       class="btn btn-primary" 
                                       style="flex: 1; text-align: center; padding: 10px; text-decoration: none; border-radius: 8px;">
                                        <i class="fas fa-eye"></i> View Details
                                    </a>
                                    <?php if ($auction['status'] == 'pending'): ?>
                                        <div style="padding: 10px; background: #fff3cd; color: #856404; border-radius: 8px; font-size: 12px; text-align: center;">
                                            <i class="fas fa-hourglass-half"></i> Awaiting Admin
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 60px 20px; color: #666;">
                    <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 20px; color: #ddd;"></i>
                    <h3 style="color: #333; margin-bottom: 10px;">No Auctions Yet</h3>
                    <p>Create your first auction above to get started!</p>
                </div>
            <?php endif; ?>
        </section>
    </div>
    
    <script>
        // Helper function for time display
        function endsIn(seconds) {
            if (seconds < 60) return seconds + " sec";
            if (seconds < 3600) return Math.floor(seconds / 60) + " min";
            if (seconds < 86400) return Math.floor(seconds / 3600) + " hours";
            return Math.floor(seconds / 86400) + " days";
        }
        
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
            
            // Image preview functionality
            const fileInput = document.getElementById('image');
            const imagePreview = document.getElementById('image-preview');
            const fileLabel = document.querySelector('.file-label');
            
            fileInput.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        imagePreview.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
                        fileLabel.querySelector('.file-text').textContent = file.name;
                    };
                    reader.readAsDataURL(file);
                }
            });
            
            // Drag and drop functionality
            const dropZone = document.querySelector('.file-upload-wrapper');
            
            dropZone.addEventListener('dragover', function(e) {
                e.preventDefault();
                dropZone.classList.add('drag-over');
            });
            
            dropZone.addEventListener('dragleave', function(e) {
                e.preventDefault();
                dropZone.classList.remove('drag-over');
            });
            
            dropZone.addEventListener('drop', function(e) {
                e.preventDefault();
                dropZone.classList.remove('drag-over');
                
                const files = e.dataTransfer.files;
                if (files.length > 0) {
                    fileInput.files = files;
                    const event = new Event('change', { bubbles: true });
                    fileInput.dispatchEvent(event);
                }
            });
        });
    </script>
</body>
</html>
