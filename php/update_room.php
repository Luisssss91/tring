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
        $roomNumber = trim($_POST['room_number'] ?? '');
        $roomType = trim($_POST['room_type'] ?? '');
        $roomPrice = $_POST['room_price'] ?? 0;
        $roomStatus = $_POST['room_status'] ?? 'Available';

        // Validate input
        if (empty($roomId) || !is_numeric($roomId) || 
            empty($roomNumber) || empty($roomType) || 
            !is_numeric($roomPrice) || $roomPrice <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid input data']);
            exit;
        }

        // Check if room exists
        $stmt = $pdo->prepare("SELECT room_id FROM rooms WHERE room_id = ?");
        $stmt->execute([$roomId]);
        
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Room not found']);
            exit;
        }

        // Check for duplicate room number (excluding current room)
        $stmt = $pdo->prepare("SELECT room_id FROM rooms WHERE room_number = ? AND room_id != ?");
        $stmt->execute([$roomNumber, $roomId]);
        
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Room number already exists']);
            exit;
        }

        // Update room
        $stmt = $pdo->prepare("UPDATE rooms SET room_number = ?, type = ?, amount = ?, status = ? WHERE room_id = ?");
        $stmt->execute([$roomNumber, $roomType, $roomPrice, $roomStatus, $roomId]);

        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Room updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'No changes made or room not found']);
        }
    } catch (PDOException $e) {
        error_log("Update room error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>