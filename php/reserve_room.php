<?php
// Start session at the beginning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db_connect.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        // Check if user is logged in
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Please login to make a reservation']);
            exit;
        }

        $guestName = trim($_POST['guest_name'] ?? '');
        $roomNumber = trim($_POST['room_number'] ?? '');
        $checkIn = $_POST['check_in'] ?? '';
        $checkOut = $_POST['check_out'] ?? '';
        $specialRequests = $_POST['special_requests'] ?? '';
        
        // Validate input
        if (empty($guestName) || empty($roomNumber) || empty($checkIn) || empty($checkOut)) {
            echo json_encode(['success' => false, 'message' => 'All fields are required']);
            exit;
        }
        
        // Validate dates
        $checkInDate = DateTime::createFromFormat('Y-m-d\TH:i', $checkIn);
        $checkOutDate = DateTime::createFromFormat('Y-m-d\TH:i', $checkOut);
        
        if (!$checkInDate || !$checkOutDate) {
            echo json_encode(['success' => false, 'message' => 'Invalid date format']);
            exit;
        }
        
        if ($checkOutDate <= $checkInDate) {
            echo json_encode(['success' => false, 'message' => 'Check-out date must be after check-in date']);
            exit;
        }
        
        // Check if room exists and is available
        $stmt = $pdo->prepare("SELECT room_id, status FROM rooms WHERE room_number = ?");
        $stmt->execute([$roomNumber]);
        $room = $stmt->fetch();
        
        if (!$room) {
            echo json_encode(['success' => false, 'message' => 'Room not found']);
            exit;
        }
        
        if ($room['status'] != 'Available') {
            echo json_encode(['success' => false, 'message' => 'Room is not available']);
            exit;
        }
        
        // Check for overlapping reservations
        $stmt = $pdo->prepare("
            SELECT reservation_id 
            FROM reservations 
            WHERE room_number = ? 
            AND status NOT IN ('Cancelled', 'Completed')
            AND (
                (check_in <= ? AND check_out >= ?) OR
                (check_in <= ? AND check_out >= ?) OR
                (check_in >= ? AND check_out <= ?)
            )
        ");
        $stmt->execute([
            $roomNumber, 
            $checkIn, $checkIn,
            $checkOut, $checkOut,
            $checkIn, $checkOut
        ]);
        
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Room is already reserved for selected dates']);
            exit;
        }
        
        // Create reservation
        $stmt = $pdo->prepare("
            INSERT INTO reservations (guest_name, room_number, datetime, check_in, check_out, special_requests, status) 
            VALUES (?, ?, NOW(), ?, ?, ?, 'Reserved')
        ");
        $stmt->execute([$guestName, $roomNumber, $checkIn, $checkOut, $specialRequests]);
        $reservationId = $pdo->lastInsertId();
        
        // Update room status
        $stmt = $pdo->prepare("UPDATE rooms SET status = 'Reserved' WHERE room_number = ?");
        $stmt->execute([$roomNumber]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Reservation created successfully',
            'reservation_id' => $reservationId
        ]);
        
    } catch (PDOException $e) {
        error_log("Reservation error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>