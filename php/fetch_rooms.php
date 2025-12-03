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

    if (isset($_GET['room_id'])) {
        // Fetch single room
        $stmt = $pdo->prepare("SELECT * FROM rooms WHERE room_id = ?");
        $stmt->execute([$_GET['room_id']]);
        $room = $stmt->fetch();
        
        if ($room) {
            // Format data
            $room['formatted_amount'] = '$' . number_format($room['amount'], 2);
            $room['formatted_created_at'] = date('M d, Y h:i A', strtotime($room['created_at']));
            echo json_encode($room);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Room not found']);
        }
    } else {
        // Fetch all rooms
        $stmt = $pdo->query("
            SELECT r.*, 
                   COUNT(res.reservation_id) as active_reservations,
                   GROUP_CONCAT(DISTINCT res.status) as reservation_statuses
            FROM rooms r
            LEFT JOIN reservations res ON r.room_number = res.room_number 
                AND res.status NOT IN ('Cancelled', 'Completed')
            GROUP BY r.room_id
            ORDER BY 
                CASE 
                    WHEN r.status = 'Available' THEN 1
                    WHEN r.status = 'Reserved' THEN 2
                    WHEN r.status = 'Occupied' THEN 3
                    ELSE 4
                END,
                r.room_number
        ");
        $rooms = $stmt->fetchAll();
        
        // Format data
        foreach ($rooms as &$room) {
            $room['formatted_amount'] = '$' . number_format($room['amount'], 2);
            $room['formatted_created_at'] = date('M d, Y h:i A', strtotime($room['created_at']));
            $room['status_class'] = strtolower($room['status']);
            
            // Add occupancy info
            if ($room['status'] === 'Occupied') {
                $room['status_info'] = 'Currently occupied';
            } elseif ($room['status'] === 'Reserved') {
                $room['status_info'] = 'Reserved (' . $room['active_reservations'] . ' active reservation(s))';
            } else {
                $room['status_info'] = 'Ready for booking';
            }
        }
        
        echo json_encode($rooms);
    }
} catch (PDOException $e) {
    error_log("Fetch rooms error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Failed to fetch rooms data']);
}
?>