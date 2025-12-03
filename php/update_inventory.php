<?php
require_once 'db_connect.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        // Check if user is admin
        if ($_SESSION['role'] != 'admin') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
            exit;
        }

        $itemId = $_POST['item_id'];
        $itemName = trim($_POST['item_name']);
        $itemCategory = $_POST['item_category'];
        $itemStock = $_POST['item_stock'];

        // Validate input
        if (empty($itemName) || empty($itemCategory) || !is_numeric($itemStock)) {
            echo json_encode(['success' => false, 'message' => 'Invalid input data']);
            exit;
        }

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