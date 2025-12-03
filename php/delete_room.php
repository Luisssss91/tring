<?php
// Start session at the beginning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db_connect.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Check if user is admin
    if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
        exit;
    }

    try {
        $roomId = $_POST['room_id'] ?? 0;

        // Validate input
        if (empty($roomId) || !is_numeric($roomId)) {
            echo json_encode(['success' => false, 'message' => 'Invalid room ID']);
            exit;
        }

        // Check if room has active reservations
        $stmt = $pdo->prepare("
            SELECT r.reservation_id 
            FROM reservations r 
            JOIN rooms rm ON r.room_number = rm.room_number 
            WHERE rm.room_id = ? AND r.status NOT IN ('Cancelled', 'Completed')
        ");
        $stmt->execute([$roomId]);
        
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Cannot delete room with active reservations']);
            exit;
        }

        // Delete room
        $stmt = $pdo->prepare("DELETE FROM rooms WHERE room_id = ?");
        $stmt->execute([$roomId]);

        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Room deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Room not found']);
        }
    } catch (PDOException $e) {
        error_log("Delete room error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>