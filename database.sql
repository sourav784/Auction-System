-- Create database
CREATE DATABASE IF NOT EXISTS auction_system;
USE auction_system;

-- Create users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create auctions table
CREATE TABLE IF NOT EXISTS auctions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    starting_price DECIMAL(10,2) NOT NULL,
    current_price DECIMAL(10,2) DEFAULT 0.00,
    end_time DATETIME NOT NULL,
    image VARCHAR(255) DEFAULT NULL,
    status ENUM('pending', 'approved', 'rejected', 'sold', 'ended') DEFAULT 'pending',
    winner_id INT DEFAULT NULL,
    final_price DECIMAL(10,2) DEFAULT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (winner_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Create bids table
CREATE TABLE IF NOT EXISTS bids (
    id INT AUTO_INCREMENT PRIMARY KEY,
    auction_id INT NOT NULL,
    user_id INT NOT NULL,
    bid_amount DECIMAL(10,2) NOT NULL,
    bid_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (auction_id) REFERENCES auctions(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Create auction_winners table
CREATE TABLE IF NOT EXISTS auction_winners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    auction_id INT NOT NULL,
    winner_id INT NOT NULL,
    winning_bid_id INT NOT NULL,
    final_price DECIMAL(10,2) NOT NULL,
    auction_ended_time DATETIME NOT NULL,
    payment_status ENUM('pending', 'paid', 'refunded') DEFAULT 'pending',
    admin_notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (auction_id) REFERENCES auctions(id) ON DELETE CASCADE,
    FOREIGN KEY (winner_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (winning_bid_id) REFERENCES bids(id) ON DELETE CASCADE,
    UNIQUE KEY unique_auction_winner (auction_id)
);

-- Insert sample data (optional)
-- Insert sample users
INSERT INTO users (name, email, password, role) VALUES 
('Admin User', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('John Doe', 'john@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('Jane Smith', 'jane@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user');

-- Insert sample auctions
INSERT INTO auctions (title, description, starting_price, end_time, created_by, status) VALUES 
('Vintage Camera', 'A beautiful vintage camera from the 1960s in excellent condition.', 100.00, DATE_ADD(NOW(), INTERVAL 7 DAY), 1, 'approved'),
('Antique Watch', 'Rare antique pocket watch from the 1800s. Working condition.', 250.00, DATE_ADD(NOW(), INTERVAL 5 DAY), 1, 'approved'),
('Painting by Local Artist', 'Original oil painting by a talented local artist. 24x36 inches.', 150.00, DATE_ADD(NOW(), INTERVAL 10 DAY), 1, 'approved');

-- Insert sample bids
INSERT INTO bids (auction_id, user_id, bid_amount) VALUES 
(1, 2, 120.00),
(1, 3, 130.00),
(2, 2, 275.00),
(3, 3, 160.00);
