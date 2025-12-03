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
        $itemId = $_POST['item_id'] ?? 0;
        $itemName = trim($_POST['item_name'] ?? '');
        $itemCategory = $_POST['item_category'] ?? '';
        $itemStock = $_POST['item_stock'] ?? 0;

        // Validate input
        if (empty($itemId) || !is_numeric($itemId) || 
            empty($itemName) || empty($itemCategory) || 
            !is_numeric($itemStock) || $itemStock < 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid input data']);
            exit;
        }

        // Validate category
        $validCategories = ['Drinks', 'Snacks', 'Other'];
        if (!in_array($itemCategory, $validCategories)) {
            echo json_encode(['success' => false, 'message' => 'Invalid category']);
            exit;
        }

        // Check if item exists
        $stmt = $pdo->prepare("SELECT item_id FROM inventory WHERE item_id = ?");
        $stmt->execute([$itemId]);
        
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Item not found']);
            exit;
        }

        // Update item
        $stmt = $pdo->prepare("UPDATE inventory SET item_name = ?, category = ?, stock = ? WHERE item_id = ?");
        $stmt->execute([$itemName, $itemCategory, $itemStock, $itemId]);

        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Item updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'No changes made or item not found']);
        }
    } catch (PDOException $e) {
        error_log("Update inventory error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>