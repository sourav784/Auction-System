<?php
// Simple upload test script
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<h2>Upload Test Results</h2>";
    echo "<pre>";
    echo "POST data: " . print_r($_POST, true);
    echo "\nFILES data: " . print_r($_FILES, true);
    echo "</pre>";
    
    // Check PHP upload settings
    echo "<h2>PHP Upload Settings</h2>";
    echo "<pre>";
    echo "upload_max_filesize: " . ini_get('upload_max_filesize') . "\n";
    echo "post_max_size: " . ini_get('post_max_size') . "\n";
    echo "max_execution_time: " . ini_get('max_execution_time') . "\n";
    echo "memory_limit: " . ini_get('memory_limit') . "\n";
    echo "</pre>";
    
    // Test directory permissions
    echo "<h2>Directory Permissions</h2>";
    echo "<pre>";
    echo "uploads directory exists: " . (is_dir('uploads') ? 'YES' : 'NO') . "\n";
    echo "uploads is writable: " . (is_writable('uploads') ? 'YES' : 'NO') . "\n";
    echo "uploads permissions: " . substr(sprintf('%o', fileperms('uploads')), -4) . "\n";
    echo "</pre>";
    
    // Try to create a test file
    $test_file = 'uploads/test_' . time() . '.txt';
    if (file_put_contents($test_file, 'test content')) {
        echo "<p style='color: green;'>✓ Test file created successfully: $test_file</p>";
        unlink($test_file);
    } else {
        echo "<p style='color: red;'>✗ Failed to create test file</p>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Upload Test</title>
</head>
<body>
    <h1>Image Upload Test</h1>
    
    <form method="POST" enctype="multipart/form-data">
        <p>
            <label for="image">Choose an image:</label><br>
            <input type="file" name="image" id="image" accept="image/*" required>
        </p>
        <p>
            <input type="text" name="test_field" placeholder="Test field">
        </p>
        <p>
            <button type="submit">Test Upload</button>
        </p>
    </form>
</body>
</html>
