<?php
require_once 'db_connect.php';
header('Content-Type: application/json');

try {
    // Create settings table if it doesn't exist
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS hotel_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            setting_key VARCHAR(100) UNIQUE NOT NULL,
            setting_value TEXT,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
    
    // Get all settings
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM hotel_settings");
    $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Default values
    $defaults = [
        'hotel_name' => 'Zander Beach Resort Premium',
        'contact_email' => 'info@zanderbeachresort.com',
        'phone' => '+1 (555) 123-4567'
    ];
    
    // Merge with defaults
    foreach ($defaults as $key => $value) {
        if (!isset($settings[$key])) {
            $settings[$key] = $value;
        }
    }
    
    echo json_encode([
        'success' => true,
        'settings' => $settings
    ]);
    
} catch (PDOException $e) {
    error_log("Get hotel settings error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load settings',
        'settings' => [
            'hotel_name' => 'Zander Beach Resort Premium',
            'contact_email' => 'info@zanderbeachresort.com',
            'phone' => '+1 (555) 123-4567'
        ]
    ]);
}
?>