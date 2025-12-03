<?php
// Start session at the beginning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db_connect.php';
header('Content-Type: application/json');

// Check if user is admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

try {
    $startDate = $_POST['start_date'] ?? date('Y-m-01');
    $endDate = $_POST['end_date'] ?? date('Y-m-d');
    
    // Daily occupancy rates
    $stmt = $pdo->prepare("
        SELECT 
            calendar_date,
            COALESCE(occupied_rooms, 0) as occupied_rooms,
            COALESCE(reserved_rooms, 0) as reserved_rooms,
            total_rooms,
            ROUND(COALESCE(occupied_rooms, 0) * 100.0 / total_rooms, 1) as occupancy_rate
        FROM (
            SELECT DATE(?) + INTERVAL (a.a + (10 * b.a) + (100 * c.a)) DAY as calendar_date
            FROM (SELECT 0 as a UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) as a
            CROSS JOIN (SELECT 0 as a UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) as b
            CROSS JOIN (SELECT 0 as a UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) as c
        ) calendar
        LEFT JOIN (
            SELECT 
                DATE(check_in) as check_date,
                COUNT(DISTINCT room_number) as occupied_rooms
            FROM reservations
            WHERE status NOT IN ('Cancelled')
            AND check_in <= ?
            AND check_out > ?
            GROUP BY DATE(check_in)
        ) occupied ON calendar.calendar_date = occupied.check_date
        LEFT JOIN (
            SELECT 
                DATE(created_at) as reserve_date,
                COUNT(DISTINCT room_number) as reserved_rooms
            FROM reservations
            WHERE status = 'Reserved'
            AND created_at BETWEEN ? AND ?
            GROUP BY DATE(created_at)
        ) reserved ON calendar.calendar_date = reserved.reserve_date
        CROSS JOIN (SELECT COUNT(*) as total_rooms FROM rooms) as room_count
        WHERE calendar.calendar_date BETWEEN ? AND ?
        ORDER BY calendar.calendar_date
    ");
    
    $stmt->execute([$startDate, $endDate, $startDate, $startDate, $endDate, $startDate, $endDate]);
    $dailyOccupancy = $stmt->fetchAll();
    
    // Room type occupancy
    $stmt = $pdo->prepare("
        SELECT 
            r.type,
            COUNT(*) as total_rooms,
            SUM(CASE WHEN r.status = 'Occupied' THEN 1 ELSE 0 END) as occupied_count,
            SUM(CASE WHEN r.status = 'Reserved' THEN 1 ELSE 0 END) as reserved_count,
            SUM(CASE WHEN r.status = 'Available' THEN 1 ELSE 0 END) as available_count,
            ROUND(SUM(CASE WHEN r.status IN ('Occupied', 'Reserved') THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 1) as occupancy_rate
        FROM rooms r
        GROUP BY r.type
        ORDER BY occupancy_rate DESC
    ");
    
    $stmt->execute();
    $roomTypeOccupancy = $stmt->fetchAll();
    
    // Monthly occupancy trend
    $stmt = $pdo->prepare("
        SELECT 
            DATE_FORMAT(calendar.calendar_date, '%Y-%m') as month,
            AVG(daily.occupancy_rate) as avg_occupancy_rate,
            MAX(daily.occupancy_rate) as max_occupancy_rate,
            MIN(daily.occupancy_rate) as min_occupancy_rate
        FROM (
            SELECT DATE(?) + INTERVAL (a.a + (10 * b.a)) DAY as calendar_date
            FROM (SELECT 0 as a UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) as a
            CROSS JOIN (SELECT 0 as a UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) as b
        ) calendar
        LEFT JOIN (
            SELECT 
                calendar_date,
                ROUND(COALESCE(occupied_rooms, 0) * 100.0 / total_rooms, 1) as occupancy_rate
            FROM (
                SELECT DATE(?) + INTERVAL (a.a + (10 * b.a) + (100 * c.a)) DAY as calendar_date
                FROM (SELECT 0 as a UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) as a
                CROSS JOIN (SELECT 0 as a UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) as b
                CROSS JOIN (SELECT 0 as a UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) as c
            ) cal
            LEFT JOIN (
                SELECT 
                    DATE(check_in) as check_date,
                    COUNT(DISTINCT room_number) as occupied_rooms
                FROM reservations
                WHERE status NOT IN ('Cancelled')
                AND check_in <= ?
                AND check_out > ?
                GROUP BY DATE(check_in)
            ) occ ON cal.calendar_date = occ.check_date
            CROSS JOIN (SELECT COUNT(*) as total_rooms FROM rooms) as room_count
            WHERE cal.calendar_date BETWEEN ? AND ?
        ) daily ON calendar.calendar_date = daily.calendar_date
        WHERE calendar.calendar_date BETWEEN ? AND ?
        GROUP BY DATE_FORMAT(calendar.calendar_date, '%Y-%m')
        ORDER BY month
    ");
    
    $stmt->execute([$startDate, $startDate, $endDate, $startDate, $startDate, $endDate, $startDate, $endDate]);
    $monthlyTrend = $stmt->fetchAll();
    
    // Peak occupancy days
    $stmt = $pdo->prepare("
        SELECT 
            calendar_date as date,
            COALESCE(occupied_rooms, 0) as occupied_rooms,
            total_rooms,
            ROUND(COALESCE(occupied_rooms, 0) * 100.0 / total_rooms, 1) as occupancy_rate,
            DAYNAME(calendar_date) as day_of_week
        FROM (
            SELECT DATE(?) + INTERVAL (a.a + (10 * b.a) + (100 * c.a)) DAY as calendar_date
            FROM (SELECT 0 as a UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) as a
            CROSS JOIN (SELECT 0 as a UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) as b
            CROSS JOIN (SELECT 0 as a UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) as c
        ) calendar
        LEFT JOIN (
            SELECT 
                DATE(check_in) as check_date,
                COUNT(DISTINCT room_number) as occupied_rooms
            FROM reservations
            WHERE status NOT IN ('Cancelled')
            AND check_in <= ?
            AND check_out > ?
            GROUP BY DATE(check_in)
        ) occupied ON calendar.calendar_date = occupied.check_date
        CROSS JOIN (SELECT COUNT(*) as total_rooms FROM rooms) as room_count
        WHERE calendar.calendar_date BETWEEN ? AND ?
        ORDER BY occupancy_rate DESC
        LIMIT 10
    ");
    
    $stmt->execute([$startDate, $endDate, $startDate, $startDate, $endDate]);
    $peakDays = $stmt->fetchAll();
    
    // Summary statistics
    $totalDays = count($dailyOccupancy);
    $avgOccupancy = $totalDays > 0 ? array_sum(array_column($dailyOccupancy, 'occupancy_rate')) / $totalDays : 0;
    $maxOccupancy = $totalDays > 0 ? max(array_column($dailyOccupancy, 'occupancy_rate')) : 0;
    
    echo json_encode([
        'success' => true,
        'report' => [
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'total_days' => $totalDays
            ],
            'summary' => [
                'avg_occupancy_rate' => round($avgOccupancy, 1),
                'max_occupancy_rate' => round($maxOccupancy, 1),
                'total_rooms' => $dailyOccupancy[0]['total_rooms'] ?? 0
            ],
            'daily_occupancy' => $dailyOccupancy,
            'room_type_occupancy' => $roomTypeOccupancy,
            'monthly_trend' => $monthlyTrend,
            'peak_occupancy_days' => $peakDays,
            'generated_at' => date('Y-m-d H:i:s'),
            'generated_by' => $_SESSION['username']
        ]
    ]);
    
} catch (PDOException $e) {
    error_log("Occupancy report error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to generate occupancy report'
    ]);
}
?>