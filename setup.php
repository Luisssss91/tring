<?php
$host = 'localhost';
$username = 'root';
$password = '';
$dbname = 'hotel_management';

try {
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS $dbname");
    $pdo->exec("USE $dbname");
    
    // Create tables
    $sql = "
    CREATE TABLE IF NOT EXISTS users (
        user_id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'staff') DEFAULT 'staff',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );
    
    CREATE TABLE IF NOT EXISTS rooms (
        room_id INT AUTO_INCREMENT PRIMARY KEY,
        room_number VARCHAR(10) UNIQUE NOT NULL,
        type VARCHAR(50) NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        status ENUM('Available', 'Reserved', 'Occupied') DEFAULT 'Available',
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );
    
    CREATE TABLE IF NOT EXISTS reservations (
        reservation_id INT AUTO_INCREMENT PRIMARY KEY,
        guest_name VARCHAR(100) NOT NULL,
        room_number VARCHAR(10) NOT NULL,
        datetime DATETIME NOT NULL,
        check_in DATETIME,
        check_out DATETIME,
        special_requests TEXT,
        status VARCHAR(20) DEFAULT 'Reserved',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );
    
    CREATE TABLE IF NOT EXISTS inventory (
        item_id INT AUTO_INCREMENT PRIMARY KEY,
        item_name VARCHAR(100) NOT NULL,
        category ENUM('Drinks','Snacks','Other') NOT NULL,
        stock INT NOT NULL,
        unit_price DECIMAL(10,2) DEFAULT 0,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );
    
    INSERT INTO users (username, password, role) VALUES 
    ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
    ('staff', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff');
    
    INSERT INTO rooms (room_number, type, amount, status, description) VALUES
    ('101', 'Standard', 89.99, 'Available', 'Comfortable standard room'),
    ('102', 'Standard', 89.99, 'Occupied', 'Comfortable standard room'),
    ('103', 'Standard', 89.99, 'Available', 'Comfortable standard room'),
    ('201', 'Deluxe', 129.99, 'Available', 'Spacious deluxe room'),
    ('202', 'Deluxe', 129.99, 'Reserved', 'Spacious deluxe room'),
    ('203', 'Deluxe', 129.99, 'Available', 'Spacious deluxe room'),
    ('301', 'Suite', 199.99, 'Available', 'Luxurious suite'),
    ('302', 'Suite', 199.99, 'Occupied', 'Luxurious suite'),
    ('401', 'Executive', 249.99, 'Available', 'Executive suite');
    
    INSERT INTO reservations (guest_name, room_number, datetime, check_in, check_out, status) VALUES
    ('John Smith', '102', NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY, NOW() + INTERVAL 2 DAY, 'Active'),
    ('Jane Doe', '202', NOW(), NOW() + INTERVAL 1 DAY, NOW() + INTERVAL 3 DAY, 'Reserved'),
    ('Bob Johnson', '302', NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 2 DAY, NOW() + INTERVAL 1 DAY, 'Active');
    
    INSERT INTO inventory (item_name, category, stock, unit_price, description) VALUES
    ('Coca-Cola', 'Drinks', 15, 2.50, '330ml can'),
    ('Pepsi', 'Drinks', 12, 2.50, '330ml can'),
    ('Potato Chips', 'Snacks', 8, 1.50, 'Salt and vinegar'),
    ('Bottled Water', 'Drinks', 25, 1.00, '500ml spring water'),
    ('Coffee Pods', 'Other', 50, 0.50, 'Coffee pods for machine');
    ";
    
    $pdo->exec($sql);
    
    echo "<h2>Database Setup Complete!</h2>";
    echo "<p>Database '$dbname' created with sample data.</p>";
    echo "<p><a href='index.php'>Go to Login Page</a></p>";
    
} catch(PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>