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
    $startDate = $_POST['start_date'] ?? date('Y-m-01', strtotime('-6 months'));
    $endDate = $_POST['end_date'] ?? date('Y-m-d');
    
    // Guest demographics
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(DISTINCT guest_name) as total_guests,
            COUNT(DISTINCT reservation_id) as total_reservations,
            ROUND(COUNT(DISTINCT reservation_id) * 1.0 / COUNT(DISTINCT guest_name), 1) as avg_reservations_per_guest,
            SUM(DATEDIFF(check_out, check_in)) as total_nights,
            ROUND(SUM(DATEDIFF(check_out, check_in)) * 1.0 / COUNT(DISTINCT guest_name), 1) as avg_nights_per_guest
        FROM reservations
        WHERE status NOT IN ('Cancelled')
        AND check_in BETWEEN ? AND ?
    ");
    
    $stmt->execute([$startDate, $endDate]);
    $guestSummary = $stmt->fetch();
    
    // Top guests by reservations
    $stmt = $pdo->prepare("
        SELECT 
            guest_name,
            COUNT(*) as reservation_count,
            SUM(DATEDIFF(check_out, check_in)) as total_nights,
            MIN(check_in) as first_visit,
            MAX(check_in) as last_visit,
            GROUP_CONCAT(DISTINCT room_number ORDER BY room_number) as rooms_stayed_in
        FROM reservations
        WHERE status NOT IN ('Cancelled')
        AND check_in BETWEEN ? AND ?
        GROUP BY guest_name
        ORDER BY reservation_count DESC, total_nights DESC
        LIMIT 20
    ");
    
    $stmt->execute([$startDate, $endDate]);
    $topGuests = $stmt->fetchAll();
    
    // Guest frequency analysis
    $stmt = $pdo->prepare("
        SELECT 
            reservation_frequency,
            COUNT(*) as guest_count,
            ROUND(COUNT(*) * 100.0 / (SELECT COUNT(DISTINCT guest_name) FROM reservations WHERE status NOT IN ('Cancelled') AND check_in BETWEEN ? AND ?), 1) as percentage
        FROM (
            SELECT 
                guest_name,
                COUNT(*) as reservation_frequency
            FROM reservations
            WHERE status NOT IN ('Cancelled')
            AND check_in BETWEEN ? AND ?
            GROUP BY guest_name
        ) guest_stats
        GROUP BY reservation_frequency
        ORDER BY reservation_frequency
    ");
    
    $stmt->execute([$startDate, $endDate, $startDate, $endDate]);
    $guestFrequency = $stmt->fetchAll();
    
    // Room type preferences
    $stmt = $pdo->prepare("
        SELECT 
            r.type as room_type,
            COUNT(DISTINCT res.guest_name) as unique_guests,
            COUNT(res.reservation_id) as total_bookings,
            ROUND(AVG(DATEDIFF(res.check_out, res.check_in)), 1) as avg_stay_length,
            SUM(r.amount * DATEDIFF(res.check_out, res.check_in)) as total_revenue
        FROM reservations res
        JOIN rooms r ON res.room_number = r.room_number
        WHERE res.status NOT IN ('Cancelled')
        AND res.check_in BETWEEN ? AND ?
        GROUP BY r.type
        ORDER BY total_bookings DESC
    ");
    
    $stmt->execute([$startDate, $endDate]);
    $roomPreferences = $stmt->fetchAll();
    
    // Monthly guest trends
    $stmt = $pdo->prepare("
        SELECT 
            DATE_FORMAT(check_in, '%Y-%m') as month,
            COUNT(DISTINCT guest_name) as unique_guests,
            COUNT(*) as total_reservations,
            ROUND(AVG(DATEDIFF(check_out, check_in)), 1) as avg_stay_length
        FROM reservations
        WHERE status NOT IN ('Cancelled')
        AND check_in BETWEEN DATE_SUB(?, INTERVAL 12 MONTH) AND ?
        GROUP BY DATE_FORMAT(check_in, '%Y-%m')
        ORDER BY month
    ");
    
    $stmt->execute([$endDate, $endDate]);
    $monthlyTrends = $stmt->fetchAll();
    
    // Repeat guest analysis
    $stmt = $pdo->prepare("
        SELECT 
            CASE 
                WHEN visit_count = 1 THEN 'First-time Guests'
                WHEN visit_count BETWEEN 2 AND 3 THEN 'Repeat Guests (2-3 visits)'
                WHEN visit_count BETWEEN 4 AND 6 THEN 'Frequent Guests (4-6 visits)'
                ELSE 'VIP Guests (7+ visits)'
            END as guest_category,
            COUNT(*) as guest_count,
            SUM(visit_count) as total_visits,
            ROUND(AVG(avg_stay_length), 1) as avg_stay_length,
            ROUND(SUM(total_revenue), 2) as total_revenue,
            ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM (
                SELECT guest_name, COUNT(*) as visit_count
                FROM reservations
                WHERE status NOT IN ('Cancelled')
                AND check_in BETWEEN ? AND ?
                GROUP BY guest_name
            ) temp), 1) as percentage
        FROM (
            SELECT 
                guest_name,
                COUNT(*) as visit_count,
                AVG(DATEDIFF(check_out, check_in)) as avg_stay_length,
                SUM(
                    (SELECT amount FROM rooms WHERE room_number = res.room_number) * 
                    DATEDIFF(res.check_out, res.check_in)
                ) as total_revenue
            FROM reservations res
            WHERE status NOT IN ('Cancelled')
            AND check_in BETWEEN ? AND ?
            GROUP BY guest_name
        ) guest_stats
        GROUP BY guest_category
        ORDER BY 
            CASE guest_category
                WHEN 'VIP Guests (7+ visits)' THEN 1
                WHEN 'Frequent Guests (4-6 visits)' THEN 2
                WHEN 'Repeat Guests (2-3 visits)' THEN 3
                WHEN 'First-time Guests' THEN 4
            END
    ");
    
    $stmt->execute([$startDate, $endDate, $startDate, $endDate]);
    $repeatGuestAnalysis = $stmt->fetchAll();
    
    // Booking lead time analysis
    $stmt = $pdo->prepare("
        SELECT 
            CASE 
                WHEN DATEDIFF(check_in, created_at) < 1 THEN 'Same day'
                WHEN DATEDIFF(check_in, created_at) BETWEEN 1 AND 7 THEN '1-7 days'
                WHEN DATEDIFF(check_in, created_at) BETWEEN 8 AND 30 THEN '8-30 days'
                WHEN DATEDIFF(check_in, created_at) BETWEEN 31 AND 90 THEN '31-90 days'
                ELSE '90+ days'
            END as lead_time_category,
            COUNT(*) as booking_count,
            ROUND(AVG(DATEDIFF(check_in, created_at)), 1) as avg_lead_time,
            ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM reservations WHERE status NOT IN ('Cancelled') AND check_in BETWEEN ? AND ?), 1) as percentage
        FROM reservations
        WHERE status NOT IN ('Cancelled')
        AND check_in BETWEEN ? AND ?
        GROUP BY lead_time_category
        ORDER BY 
            CASE lead_time_category
                WHEN 'Same day' THEN 1
                WHEN '1-7 days' THEN 2
                WHEN '8-30 days' THEN 3
                WHEN '31-90 days' THEN 4
                WHEN '90+ days' THEN 5
            END
    ");
    
    $stmt->execute([$startDate, $endDate, $startDate, $endDate]);
    $leadTimeAnalysis = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'report' => [
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate
            ],
            'summary' => $guestSummary,
            'top_guests' => $topGuests,
            'guest_frequency' => $guestFrequency,
            'room_preferences' => $roomPreferences,
            'monthly_trends' => $monthlyTrends,
            'repeat_guest_analysis' => $repeatGuestAnalysis,
            'lead_time_analysis' => $leadTimeAnalysis,
            'generated_at' => date('Y-m-d H:i:s'),
            'generated_by' => $_SESSION['username']
        ]
    ]);
    
} catch (PDOException $e) {
    error_log("Guest report error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to generate guest report'
    ]);
}
?>