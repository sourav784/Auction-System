# Online Auction System

A simple, beginner-friendly Full Stack Online Auction System built with Core PHP and MySQL. This project demonstrates fundamental web development concepts including user authentication, database operations, and real-time bidding functionality.

## 🚀 Features

### 🔐 Authentication
- User registration with email validation
- Secure login/logout using PHP sessions
- Password hashing with `password_hash()`

### 👤 User Features
- View all active auction items
- Detailed auction item pages
- Place bids (must be higher than current bid)
- Real-time countdown timers
- Bid history tracking

### 🛒 Auction Features
- Create new auction items
- Set starting prices and end times
- Automatic auction closure
- Current highest bid display
- Responsive grid layout

### 🗄️ Database Structure
- **users**: User accounts and authentication
- **auctions**: Auction items and details
- **bids**: Bid history and tracking

## 📋 Requirements

- PHP 7.0 or higher
- MySQL 5.6 or higher
- Web server (Apache/Nginx)
- Modern web browser

## 🛠️ Installation

### 1. Database Setup

1. Create a new database in MySQL:
   ```sql
   CREATE DATABASE auction_system;
   ```

2. Import the provided SQL file:
   ```bash
   mysql -u root -p auction_system < database.sql
   ```

### 2. Configuration

1. Update database credentials in `db.php`:
   ```php
   $host = 'localhost';
   $username = 'root';
   $password = ''; // Your MySQL password
   $database = 'auction_system';
   ```

### 3. Web Server Setup

#### Using XAMPP/WAMP/MAMP:

1. Place the project folder in your web server's root directory:
   - XAMPP: `C:/xampp/htdocs/`
   - WAMP: `C:/wamp/www/`
   - MAMP: `Applications/MAMP/htdocs/`

2. Start Apache and MySQL services

3. Access the application:
   ```
   http://localhost/Auction-System/
   ```

#### Using Local Server:

1. Navigate to the project directory:
   ```bash
   cd Auction-System
   ```

2. Start PHP's built-in server:
   ```bash
   php -S localhost:8000
   ```

3. Access the application:
   ```
   http://localhost:8000/
   ```

## 📁 Project Structure

```
Auction-System/
├── db.php                    # Database configuration and helper functions
├── index.php                 # Homepage with auction listings
├── login.php                 # User login page
├── register.php              # User registration page
├── logout.php                # Logout functionality
├── add_auction.php           # Create new auction
├── auction_details.php       # View auction details and place bids
├── database.sql              # Database schema and sample data
├── README.md                 # This file
└── assets/
    ├── css/
    │   └── style.css         # Styling for the application
    └── js/
        └── countdown.js      # JavaScript for countdown timers and interactions
```

## 🎯 How to Use

### For Users:

1. **Register Account**: Click "Register" and create a new account
2. **Login**: Use your credentials to access the system
3. **Browse Auctions**: View all active auctions on the homepage
4. **Place Bids**: Click on any auction to view details and place bids
5. **Create Auctions**: Click "Add Auction" to list your own items

### Sample Login Credentials:

The database includes sample users for testing:

- **Email**: admin@example.com, **Password**: password
- **Email**: john@example.com, **Password**: password  
- **Email**: jane@example.com, **Password**: password

## 🔧 Technical Details

### Security Features:
- Prepared statements to prevent SQL injection
- Input sanitization with `htmlspecialchars()`
- Password hashing with PHP's `password_hash()`
- Session-based authentication

### Key PHP Functions:
- `clean_input()`: Sanitizes user input
- `is_logged_in()`: Checks user authentication status
- `redirect()`: Handles page redirects

### Database Tables:

#### users
- `id` (Primary Key)
- `name` (User's full name)
- `email` (Unique email address)
- `password` (Hashed password)
- `created_at` (Registration timestamp)

#### auctions
- `id` (Primary Key)
- `title` (Auction title)
- `description` (Item description)
- `starting_price` (Initial bid price)
- `current_price` (Current highest bid)
- `end_time` (Auction end datetime)
- `created_by` (Foreign key to users table)
- `created_at` (Creation timestamp)

#### bids
- `id` (Primary Key)
- `auction_id` (Foreign key to auctions table)
- `user_id` (Foreign key to users table)
- `bid_amount` (Bid amount)
- `bid_time` (Bid timestamp)

## 🎨 UI Features

- **Responsive Design**: Works on desktop, tablet, and mobile
- **Modern CSS**: Clean, professional styling with gradients and shadows
- **Interactive Elements**: Hover effects, transitions, and animations
- **Real-time Updates**: Countdown timers and bid validation
- **Form Validation**: Client-side and server-side validation

## 🚀 Future Enhancements

Potential improvements for learning purposes:

- Image upload for auction items
- Email notifications for bids
- Admin dashboard for managing auctions
- Search and filter functionality
- User profiles and bidding history
- Payment integration
- Real-time updates with WebSockets
- API endpoints for mobile apps

## 🐛 Troubleshooting

### Common Issues:

1. **Database Connection Error**:
   - Check MySQL credentials in `db.php`
   - Ensure MySQL service is running
   - Verify database name exists

2. **Blank Pages**:
   - Enable PHP error reporting:
     ```php
     error_reporting(E_ALL);
     ini_set('display_errors', 1);
     ```
   - Check file permissions

3. **Session Issues**:
   - Ensure `session_start()` is called at the top of files
   - Check browser cookie settings

4. **CSS Not Loading**:
   - Verify file paths in `<link>` tags
   - Check web server configuration

## 📚 Learning Objectives

This project is perfect for beginners to learn:

- PHP fundamentals and best practices
- MySQL database operations
- Form handling and validation
- Session management
- Security principles
- Responsive web design
- JavaScript DOM manipulation
- File organization and structure

## 🤝 Contributing

Feel free to fork this project and make improvements. This is an educational project designed to help beginners understand full-stack web development concepts.

## 📄 License

This project is open source and available under the MIT License.

---

**Happy Coding! 🎉**

Built with ❤️ using Core PHP, MySQL, HTML, CSS, and JavaScript.
