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

    if (isset($_GET['item_id'])) {
        // Fetch single item
        $stmt = $pdo->prepare("SELECT * FROM inventory WHERE item_id = ?");
        $stmt->execute([$_GET['item_id']]);
        $item = $stmt->fetch();
        
        if ($item) {
            // Format data
            $item['formatted_unit_price'] = '$' . number_format($item['unit_price'], 2);
            $item['formatted_created_at'] = date('M d, Y h:i A', strtotime($item['created_at']));
            $item['stock_status'] = getStockStatus($item['stock']);
            echo json_encode($item);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Item not found']);
        }
    } else {
        // Fetch all inventory items
        $stmt = $pdo->query("
            SELECT * FROM inventory 
            ORDER BY 
                CASE 
                    WHEN stock < 5 THEN 1
                    WHEN stock < 10 THEN 2
                    ELSE 3
                END,
                item_name
        ");
        $inventory = $stmt->fetchAll();
        
        // Format data and add stock status
        foreach ($inventory as &$item) {
            $item['formatted_unit_price'] = '$' . number_format($item['unit_price'], 2);
            $item['formatted_created_at'] = date('M d, Y h:i A', strtotime($item['created_at']));
            $item['stock_status'] = getStockStatus($item['stock']);
            $item['stock_class'] = getStockClass($item['stock']);
            $item['total_value'] = number_format($item['stock'] * $item['unit_price'], 2);
        }
        
        echo json_encode($inventory);
    }
} catch (PDOException $e) {
    error_log("Fetch inventory error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Failed to fetch inventory data']);
}

// Helper functions
function getStockStatus($stock) {
    if ($stock < 5) return 'Low Stock';
    if ($stock < 10) return 'Medium Stock';
    return 'Good Stock';
}

function getStockClass($stock) {
    if ($stock < 5) return 'stock-low';
    if ($stock < 10) return 'stock-medium';
    return 'stock-good';
}
?>