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
        $roomNumber = trim($_POST['room_number'] ?? '');
        $roomType = trim($_POST['room_type'] ?? '');
        $roomPrice = $_POST['room_price'] ?? 0;
        $roomStatus = $_POST['room_status'] ?? 'Available';
        $roomDescription = $_POST['room_description'] ?? '';
        
        // Validate input
        if (empty($roomNumber) || empty($roomType) || !is_numeric($roomPrice) || $roomPrice <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid input data']);
            exit;
        }

        // Check for duplicate room number
        $stmt = $pdo->prepare("SELECT room_id FROM rooms WHERE room_number = ?");
        $stmt->execute([$roomNumber]);
        
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Room number already exists']);
            exit;
        }

        // Insert new room
        $stmt = $pdo->prepare("INSERT INTO rooms (room_number, type, amount, status, description) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$roomNumber, $roomType, $roomPrice, $roomStatus, $roomDescription]);

        echo json_encode([
            'success' => true, 
            'message' => 'Room added successfully',
            'room_id' => $pdo->lastInsertId()
        ]);
    } catch (PDOException $e) {
        error_log("Add room error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>