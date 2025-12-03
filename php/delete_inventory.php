<?php
require_once 'db_connect.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Check if user is admin
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if ($_SESSION['role'] != 'admin') {
        echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
        exit;
    }

    try {
        $itemId = $_POST['item_id'];

        $stmt = $pdo->prepare("DELETE FROM inventory WHERE item_id = ?");
        $stmt->execute([$itemId]);

        echo json_encode(['success' => true, 'message' => 'Item deleted successfully']);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}
?>