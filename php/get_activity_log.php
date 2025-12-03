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

    $activities = [];
    
    // Get recent reservations
    $stmt = $pdo->query("
        SELECT 
            'reservation' as type,
            CONCAT('New reservation by ', guest_name, ' for room ', room_number) as description,
            created_at as timestamp
        FROM reservations 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        ORDER BY created_at DESC
        LIMIT 10
    ");
    $reservationActivities = $stmt->fetchAll();
    
    // Get room status changes
    $stmt = $pdo->query("
        SELECT 
            'room_status' as type,
            CONCAT('Room ', room_number, ' status changed to ', status) as description,
            created_at as timestamp
        FROM rooms 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        ORDER BY created_at DESC
        LIMIT 10
    ");
    $roomActivities = $stmt->fetchAll();
    
    // Get inventory updates
    $stmt = $pdo->query("
        SELECT 
            'inventory' as type,
            CONCAT('Inventory updated: ', item_name) as description,
            created_at as timestamp
        FROM inventory 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        ORDER BY created_at DESC
        LIMIT 10
    ");
    $inventoryActivities = $stmt->fetchAll();
    
    // Merge all activities
    $activities = array_merge($reservationActivities, $roomActivities, $inventoryActivities);
    
    // Sort by timestamp
    usort($activities, function($a, $b) {
        return strtotime($b['timestamp']) - strtotime($a['timestamp']);
    });
    
    // Limit to 10 most recent
    $activities = array_slice($activities, 0, 10);
    
    // Format timestamps
    foreach ($activities as &$activity) {
        $timestamp = strtotime($activity['timestamp']);
        $now = time();
        $diff = $now - $timestamp;
        
        if ($diff < 60) {
            $activity['time_ago'] = 'Just now';
        } elseif ($diff < 3600) {
            $activity['time_ago'] = floor($diff / 60) . ' minutes ago';
        } elseif ($diff < 86400) {
            $activity['time_ago'] = floor($diff / 3600) . ' hours ago';
        } else {
            $activity['time_ago'] = floor($diff / 86400) . ' days ago';
        }
        
        // Set icon based on type
        switch ($activity['type']) {
            case 'reservation':
                $activity['icon'] = 'calendar-check';
                $activity['color'] = 'primary';
                break;
            case 'room_status':
                $activity['icon'] = 'bed';
                $activity['color'] = 'success';
                break;
            case 'inventory':
                $activity['icon'] = 'boxes';
                $activity['color'] = 'warning';
                break;
            default:
                $activity['icon'] = 'info-circle';
                $activity['color'] = 'secondary';
        }
    }
    
    echo json_encode([
        'success' => true,
        'activities' => $activities
    ]);
    
} catch (PDOException $e) {
    error_log("Get activity log error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load activity log',
        'activities' => []
    ]);
}
?>