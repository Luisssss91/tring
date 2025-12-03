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

    $query = "
        SELECT 
            r.reservation_id,
            r.guest_name,
            r.room_number,
            r.datetime,
            r.check_in,
            r.check_out,
            r.special_requests,
            r.status,
            r.created_at,
            rm.type as room_type,
            rm.amount as room_price
        FROM reservations r
        LEFT JOIN rooms rm ON r.room_number = rm.room_number
        ORDER BY r.created_at DESC
    ";
    
    $stmt = $pdo->query($query);
    $reservations = $stmt->fetchAll();
    
    // Format dates for better display
    foreach ($reservations as &$reservation) {
        $reservation['formatted_datetime'] = date('M d, Y h:i A', strtotime($reservation['datetime']));
        $reservation['formatted_check_in'] = date('M d, Y h:i A', strtotime($reservation['check_in']));
        $reservation['formatted_check_out'] = date('M d, Y h:i A', strtotime($reservation['check_out']));
        $reservation['formatted_created_at'] = date('M d, Y h:i A', strtotime($reservation['created_at']));
        $reservation['duration'] = ceil((strtotime($reservation['check_out']) - strtotime($reservation['check_in'])) / 86400) . ' days';
        $reservation['total_price'] = number_format($reservation['room_price'] * ceil((strtotime($reservation['check_out']) - strtotime($reservation['check_in'])) / 86400), 2);
    }
    
    echo json_encode($reservations);
    
} catch (PDOException $e) {
    error_log("Fetch reservations error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Failed to fetch reservations data']);
}
?>