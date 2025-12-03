<?php
// Start session at the beginning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db_connect.php';
header('Content-Type: application/json');

try {
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized access']);
        exit;
    }

    // Get total rooms
    $stmt = $pdo->query("SELECT COUNT(*) as total_rooms FROM rooms");
    $total_rooms = $stmt->fetch()['total_rooms'];
    
    // Get available rooms
    $stmt = $pdo->query("SELECT COUNT(*) as available_rooms FROM rooms WHERE status = 'Available'");
    $available_rooms = $stmt->fetch()['available_rooms'];
    
    // Get occupied rooms
    $stmt = $pdo->query("SELECT COUNT(*) as occupied_rooms FROM rooms WHERE status = 'Occupied'");
    $occupied_rooms = $stmt->fetch()['occupied_rooms'];
    
    // Get reserved rooms
    $stmt = $pdo->query("SELECT COUNT(*) as reserved_rooms FROM rooms WHERE status = 'Reserved'");
    $reserved_rooms = $stmt->fetch()['reserved_rooms'];
    
    // Calculate occupancy rate
    $occupancy_rate = $total_rooms > 0 ? round((($occupied_rooms + $reserved_rooms) / $total_rooms) * 100) : 0;
    
    // Today's revenue (from occupied rooms)
    $stmt = $pdo->query("
        SELECT SUM(amount) as today_revenue 
        FROM rooms 
        WHERE status IN ('Occupied', 'Reserved')
    ");
    $today_revenue = $stmt->fetch()['today_revenue'] ?? 0;
    
    // This month's revenue
    $stmt = $pdo->query("
        SELECT SUM(r.amount * DATEDIFF(
            LEAST(res.check_out, LAST_DAY(CURDATE())), 
            GREATEST(res.check_in, DATE_FORMAT(CURDATE(), '%Y-%m-01'))
        )) as monthly_revenue
        FROM reservations res
        JOIN rooms r ON res.room_number = r.room_number
        WHERE res.status NOT IN ('Cancelled')
        AND MONTH(res.check_in) = MONTH(CURDATE())
        AND YEAR(res.check_in) = YEAR(CURDATE())
    ");
    $monthly_revenue = $stmt->fetch()['monthly_revenue'] ?? 0;
    
    // Today's reservations
    $stmt = $pdo->query("
        SELECT COUNT(*) as today_reservations 
        FROM reservations 
        WHERE DATE(created_at) = CURDATE()
        AND status NOT IN ('Cancelled')
    ");
    $today_reservations = $stmt->fetch()['today_reservations'];
    
    // Active reservations (check-in today)
    $stmt = $pdo->query("
        SELECT COUNT(*) as today_checkins 
        FROM reservations 
        WHERE DATE(check_in) = CURDATE()
        AND status NOT IN ('Cancelled', 'Completed')
    ");
    $today_checkins = $stmt->fetch()['today_checkins'];
    
    // Check-outs today
    $stmt = $pdo->query("
        SELECT COUNT(*) as today_checkouts 
        FROM reservations 
        WHERE DATE(check_out) = CURDATE()
        AND status NOT IN ('Cancelled', 'Completed')
    ");
    $today_checkouts = $stmt->fetch()['today_checkouts'];
    
    // Low stock items
    $stmt = $pdo->query("SELECT COUNT(*) as low_stock_items FROM inventory WHERE stock < 5");
    $low_stock_items = $stmt->fetch()['low_stock_items'];
    
    // Recent reservations (last 7 days)
    $stmt = $pdo->query("
        SELECT COUNT(*) as recent_reservations 
        FROM reservations 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        AND status NOT IN ('Cancelled')
    ");
    $recent_reservations = $stmt->fetch()['recent_reservations'];
    
    // Room type distribution
    $stmt = $pdo->query("
        SELECT type, COUNT(*) as count, 
               ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM rooms), 1) as percentage
        FROM rooms 
        GROUP BY type
        ORDER BY count DESC
    ");
    $room_types = $stmt->fetchAll();
    
    // Monthly revenue trend (last 6 months)
    $stmt = $pdo->query("
        SELECT 
            DATE_FORMAT(res.check_in, '%Y-%m') as month,
            SUM(r.amount * DATEDIFF(
                LEAST(res.check_out, LAST_DAY(res.check_in)), 
                res.check_in
            )) as revenue
        FROM reservations res
        JOIN rooms r ON res.room_number = r.room_number
        WHERE res.status NOT IN ('Cancelled')
        AND res.check_in >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(res.check_in, '%Y-%m')
        ORDER BY month DESC
        LIMIT 6
    ");
    $revenue_trend = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'stats' => [
            'total_rooms' => (int)$total_rooms,
            'available_rooms' => (int)$available_rooms,
            'occupied_rooms' => (int)$occupied_rooms,
            'reserved_rooms' => (int)$reserved_rooms,
            'occupancy_rate' => (int)$occupancy_rate,
            'today_revenue' => (float)$today_revenue,
            'monthly_revenue' => (float)$monthly_revenue,
            'today_reservations' => (int)$today_reservations,
            'today_checkins' => (int)$today_checkins,
            'today_checkouts' => (int)$today_checkouts,
            'low_stock_items' => (int)$low_stock_items,
            'recent_reservations' => (int)$recent_reservations
        ],
        'room_types' => $room_types,
        'revenue_trend' => $revenue_trend,
        'updated_at' => date('Y-m-d H:i:s')
    ]);
    
} catch (PDOException $e) {
    error_log("Dashboard stats error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load dashboard stats',
        'stats' => [
            'total_rooms' => 0,
            'available_rooms' => 0,
            'occupied_rooms' => 0,
            'reserved_rooms' => 0,
            'occupancy_rate' => 0,
            'today_revenue' => 0,
            'monthly_revenue' => 0,
            'today_reservations' => 0,
            'today_checkins' => 0,
            'today_checkouts' => 0,
            'low_stock_items' => 0,
            'recent_reservations' => 0
        ],
        'room_types' => [],
        'revenue_trend' => []
    ]);
}
?>