-- Drop existing database if exists (BE CAREFUL WITH THIS IN PRODUCTION)
DROP DATABASE IF EXISTS hotel_management;
CREATE DATABASE hotel_management;
USE hotel_management;

-- Users table
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'staff') DEFAULT 'staff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Rooms table
CREATE TABLE rooms (
    room_id INT AUTO_INCREMENT PRIMARY KEY,
    room_number VARCHAR(10) UNIQUE NOT NULL,
    type VARCHAR(50) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    status ENUM('Available', 'Reserved', 'Occupied') DEFAULT 'Available',
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Reservations table
CREATE TABLE reservations (
    reservation_id INT AUTO_INCREMENT PRIMARY KEY,
    guest_name VARCHAR(100) NOT NULL,
    room_number VARCHAR(10) NOT NULL,
    datetime DATETIME NOT NULL,
    check_in DATETIME,
    check_out DATETIME,
    special_requests TEXT,
    status VARCHAR(20) DEFAULT 'Reserved',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (room_number) REFERENCES rooms(room_number) ON DELETE CASCADE
);

-- Inventory table
CREATE TABLE inventory (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    item_name VARCHAR(100) NOT NULL,
    category ENUM('Drinks','Snacks','Other') NOT NULL,
    stock INT NOT NULL,
    unit_price DECIMAL(10,2) DEFAULT 0,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default admin user (password: "password")
INSERT INTO users (username, password, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('staff', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff');

-- Insert sample rooms
INSERT INTO rooms (room_number, type, amount, status, description) VALUES
('101', 'Standard', 89.99, 'Available', 'Comfortable standard room'),
('102', 'Standard', 89.99, 'Available', 'Comfortable standard room'),
('103', 'Standard', 89.99, 'Occupied', 'Comfortable standard room'),
('201', 'Deluxe', 129.99, 'Available', 'Spacious deluxe room'),
('202', 'Deluxe', 129.99, 'Reserved', 'Spacious deluxe room'),
('301', 'Suite', 199.99, 'Available', 'Luxurious suite');

-- Insert sample reservations
INSERT INTO reservations (guest_name, room_number, datetime, check_in, check_out, status) VALUES
('John Smith', '202', NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY, NOW() + INTERVAL 2 DAY, 'Active'),
('Maria Garcia', '103', NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 2 DAY, NOW() + INTERVAL 1 DAY, 'Active');

-- Insert sample inventory
INSERT INTO inventory (item_name, category, stock, unit_price, description) VALUES
('Coca-Cola', 'Drinks', 15, 2.50, '330ml can'),
('Potato Chips', 'Snacks', 20, 1.50, 'Salt and vinegar flavor'),
('Bottled Water', 'Drinks', 30, 1.00, '500ml spring water');

-- Create indexes
CREATE INDEX idx_rooms_status ON rooms(status);
CREATE INDEX idx_reservations_datetime ON reservations(datetime);
CREATE INDEX idx_inventory_category ON inventory(category);