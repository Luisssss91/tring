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
            echo json_encode(['success' => false, 'message' => 'Please login to cancel a reservation']);
            exit;
        }

        $reservationId = $_POST['reservation_id'] ?? 0;

        if (empty($reservationId) || !is_numeric($reservationId)) {
            echo json_encode(['success' => false, 'message' => 'Invalid reservation ID']);
            exit;
        }

        // Get reservation details
        $stmt = $pdo->prepare("
            SELECT r.*, rm.status as room_status 
            FROM reservations r 
            JOIN rooms rm ON r.room_number = rm.room_number 
            WHERE r.reservation_id = ?
        ");
        $stmt->execute([$reservationId]);
        $reservation = $stmt->fetch();
        
        if (!$reservation) {
            echo json_encode(['success' => false, 'message' => 'Reservation not found']);
            exit;
        }
        
        // Check if reservation is already cancelled
        if ($reservation['status'] == 'Cancelled') {
            echo json_encode(['success' => false, 'message' => 'Reservation is already cancelled']);
            exit;
        }

        // Update reservation status
        $stmt = $pdo->prepare("UPDATE reservations SET status = 'Cancelled' WHERE reservation_id = ?");
        $stmt->execute([$reservationId]);

        // Update room status to Available if no other active reservations
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as active_reservations 
            FROM reservations 
            WHERE room_number = ? 
            AND status NOT IN ('Cancelled', 'Completed')
            AND reservation_id != ?
        ");
        $stmt->execute([$reservation['room_number'], $reservationId]);
        $activeReservations = $stmt->fetch()['active_reservations'];
        
        if ($activeReservations == 0) {
            $stmt = $pdo->prepare("UPDATE rooms SET status = 'Available' WHERE room_number = ?");
            $stmt->execute([$reservation['room_number']]);
        }

        echo json_encode(['success' => true, 'message' => 'Reservation cancelled successfully']);
    } catch (PDOException $e) {
        error_log("Cancel reservation error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>