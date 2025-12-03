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
    
    $stmt = $pdo->prepare("
        SELECT 
            DATE_FORMAT(res.check_in, '%Y-%m') as month,
            COUNT(DISTINCT res.reservation_id) as total_reservations,
            SUM(DATEDIFF(res.check_out, res.check_in)) as total_nights,
            SUM(r.amount * DATEDIFF(res.check_out, res.check_in)) as total_revenue,
            AVG(r.amount) as avg_room_rate,
            AVG(DATEDIFF(res.check_out, res.check_in)) as avg_stay_length
        FROM reservations res
        JOIN rooms r ON res.room_number = r.room_number
        WHERE res.status NOT IN ('Cancelled')
        AND res.check_in BETWEEN ? AND ?
        GROUP BY DATE_FORMAT(res.check_in, '%Y-%m')
        ORDER BY month DESC
    ");
    
    $stmt->execute([$startDate, $endDate]);
    $revenueData = $stmt->fetchAll();
    
    // Room type revenue breakdown
    $stmt = $pdo->prepare("
        SELECT 
            r.type,
            COUNT(DISTINCT res.reservation_id) as reservation_count,
            SUM(DATEDIFF(res.check_out, res.check_in)) as total_nights,
            SUM(r.amount * DATEDIFF(res.check_out, res.check_in)) as total_revenue,
            ROUND(SUM(r.amount * DATEDIFF(res.check_out, res.check_in)) * 100.0 / 
                (SELECT SUM(rm.amount * DATEDIFF(rs.check_out, rs.check_in))
                 FROM reservations rs
                 JOIN rooms rm ON rs.room_number = rm.room_number
                 WHERE rs.status NOT IN ('Cancelled')
                 AND rs.check_in BETWEEN ? AND ?), 1) as revenue_percentage
        FROM reservations res
        JOIN rooms r ON res.room_number = r.room_number
        WHERE res.status NOT IN ('Cancelled')
        AND res.check_in BETWEEN ? AND ?
        GROUP BY r.type
        ORDER BY total_revenue DESC
    ");
    
    $stmt->execute([$startDate, $endDate, $startDate, $endDate]);
    $roomTypeRevenue = $stmt->fetchAll();
    
    // Monthly trend
    $stmt = $pdo->prepare("
        SELECT 
            DATE_FORMAT(res.check_in, '%Y-%m') as month,
            SUM(r.amount * DATEDIFF(res.check_out, res.check_in)) as monthly_revenue
        FROM reservations res
        JOIN rooms r ON res.room_number = r.room_number
        WHERE res.status NOT IN ('Cancelled')
        AND res.check_in BETWEEN DATE_SUB(?, INTERVAL 12 MONTH) AND ?
        GROUP BY DATE_FORMAT(res.check_in, '%Y-%m')
        ORDER BY month
    ");
    
    $stmt->execute([$endDate, $endDate]);
    $monthlyTrend = $stmt->fetchAll();
    
    // Top performing rooms
    $stmt = $pdo->prepare("
        SELECT 
            r.room_number,
            r.type,
            COUNT(DISTINCT res.reservation_id) as reservation_count,
            SUM(DATEDIFF(res.check_out, res.check_in)) as occupied_nights,
            SUM(r.amount * DATEDIFF(res.check_out, res.check_in)) as room_revenue,
            ROUND(AVG(DATEDIFF(res.check_out, res.check_in)), 1) as avg_stay_length
        FROM reservations res
        JOIN rooms r ON res.room_number = r.room_number
        WHERE res.status NOT IN ('Cancelled')
        AND res.check_in BETWEEN ? AND ?
        GROUP BY r.room_number, r.type
        ORDER BY room_revenue DESC
        LIMIT 10
    ");
    
    $stmt->execute([$startDate, $endDate]);
    $topRooms = $stmt->fetchAll();
    
    // Summary statistics
    $totalRevenue = array_sum(array_column($revenueData, 'total_revenue'));
    $totalReservations = array_sum(array_column($revenueData, 'total_reservations'));
    $totalNights = array_sum(array_column($revenueData, 'total_nights'));
    $avgDailyRate = $totalNights > 0 ? $totalRevenue / $totalNights : 0;
    
    echo json_encode([
        'success' => true,
        'report' => [
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate
            ],
            'summary' => [
                'total_revenue' => $totalRevenue,
                'total_reservations' => $totalReservations,
                'total_nights' => $totalNights,
                'avg_daily_rate' => $avgDailyRate,
                'avg_stay_length' => $totalReservations > 0 ? $totalNights / $totalReservations : 0
            ],
            'monthly_data' => $revenueData,
            'room_type_revenue' => $roomTypeRevenue,
            'monthly_trend' => $monthlyTrend,
            'top_performing_rooms' => $topRooms,
            'generated_at' => date('Y-m-d H:i:s'),
            'generated_by' => $_SESSION['username']
        ]
    ]);
    
} catch (PDOException $e) {
    error_log("Revenue report error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to generate revenue report'
    ]);
}
?>