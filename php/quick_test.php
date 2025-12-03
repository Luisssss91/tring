<?php
// Quick test endpoint to simulate functionality
session_start();
header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

switch($action) {
    case 'dashboard_stats':
        echo json_encode([
            'success' => true,
            'stats' => [
                'total_rooms' => 50,
                'available_rooms' => 25,
                'occupied_rooms' => 15,
                'reserved_rooms' => 10,
                'occupancy_rate' => 50,
                'today_revenue' => 12500.50,
                'today_reservations' => 8,
                'today_checkins' => 5,
                'today_checkouts' => 3,
                'low_stock_items' => 2
            ],
            'room_types' => [
                ['type' => 'Standard', 'count' => 20, 'percentage' => 40],
                ['type' => 'Deluxe', 'count' => 15, 'percentage' => 30],
                ['type' => 'Suite', 'count' => 10, 'percentage' => 20],
                ['type' => 'Executive', 'count' => 5, 'percentage' => 10]
            ]
        ]);
        break;
        
    case 'rooms':
        echo json_encode([
            ['room_id' => 1, 'room_number' => '101', 'type' => 'Standard', 'amount' => 89.99, 'status' => 'Available', 'created_at' => '2024-01-01'],
            ['room_id' => 2, 'room_number' => '102', 'type' => 'Standard', 'amount' => 89.99, 'status' => 'Occupied', 'created_at' => '2024-01-01'],
            ['room_id' => 3, 'room_number' => '201', 'type' => 'Deluxe', 'amount' => 129.99, 'status' => 'Available', 'created_at' => '2024-01-01'],
            ['room_id' => 4, 'room_number' => '202', 'type' => 'Deluxe', 'amount' => 129.99, 'status' => 'Reserved', 'created_at' => '2024-01-01'],
            ['room_id' => 5, 'room_number' => '301', 'type' => 'Suite', 'amount' => 199.99, 'status' => 'Available', 'created_at' => '2024-01-01']
        ]);
        break;
        
    case 'reservations':
        echo json_encode([
            ['reservation_id' => 1, 'guest_name' => 'John Smith', 'room_number' => '102', 'check_in' => '2024-01-15', 'check_out' => '2024-01-18', 'status' => 'Active'],
            ['reservation_id' => 2, 'guest_name' => 'Jane Doe', 'room_number' => '202', 'check_in' => '2024-01-16', 'check_out' => '2024-01-20', 'status' => 'Reserved'],
            ['reservation_id' => 3, 'guest_name' => 'Bob Johnson', 'room_number' => '301', 'check_in' => '2024-01-17', 'check_out' => '2024-01-19', 'status' => 'Active']
        ]);
        break;
        
    case 'inventory':
        echo json_encode([
            ['item_id' => 1, 'item_name' => 'Coca-Cola', 'category' => 'Drinks', 'stock' => 15, 'created_at' => '2024-01-01'],
            ['item_id' => 2, 'item_name' => 'Potato Chips', 'category' => 'Snacks', 'stock' => 8, 'created_at' => '2024-01-01'],
            ['item_id' => 3, 'item_name' => 'Bottled Water', 'category' => 'Drinks', 'stock' => 25, 'created_at' => '2024-01-01'],
            ['item_id' => 4, 'item_name' => 'Coffee Pods', 'category' => 'Other', 'stock' => 50, 'created_at' => '2024-01-01']
        ]);
        break;
        
    case 'activity':
        echo json_encode([
            'success' => true,
            'activities' => [
                ['description' => 'Room 102 checked in by John Smith', 'time_ago' => '2 hours ago', 'icon' => 'bed', 'color' => 'primary'],
                ['description' => 'New reservation created for Room 202', 'time_ago' => '4 hours ago', 'icon' => 'calendar-check', 'color' => 'success'],
                ['description' => 'Inventory restocked for Coca-Cola', 'time_ago' => '6 hours ago', 'icon' => 'boxes', 'color' => 'warning'],
                ['description' => 'Room 301 status changed to Available', 'time_ago' => '1 day ago', 'icon' => 'bed', 'color' => 'info']
            ]
        ]);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
?>