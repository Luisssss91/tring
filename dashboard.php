<?php
// Start session at the very top
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

require_once 'php/db_connect.php';

// Verify database connection
if (!isset($pdo)) {
    die("Database connection failed. Please check your configuration.");
}

$username = $_SESSION['username'];
$role = $_SESSION['role'];
$user_initials = strtoupper(substr($username, 0, 2));

// Get dashboard stats with error handling
try {
    // Total rooms
    $stmt = $pdo->query("SELECT COUNT(*) as total_rooms FROM rooms");
    $total_rooms = $stmt->fetch()['total_rooms'];
    
    // Available rooms
    $stmt = $pdo->query("SELECT COUNT(*) as available_rooms FROM rooms WHERE status = 'Available'");
    $available_rooms = $stmt->fetch()['available_rooms'];
    
    // Occupied rooms
    $stmt = $pdo->query("SELECT COUNT(*) as occupied_rooms FROM rooms WHERE status = 'Occupied'");
    $occupied_rooms = $stmt->fetch()['occupied_rooms'];
    
    // Reserved rooms
    $stmt = $pdo->query("SELECT COUNT(*) as reserved_rooms FROM rooms WHERE status = 'Reserved'");
    $reserved_rooms = $stmt->fetch()['reserved_rooms'];
    
    // Occupancy rate
    $occupancy_rate = $total_rooms > 0 ? round((($occupied_rooms + $reserved_rooms) / $total_rooms) * 100) : 0;
    
    // Today's revenue
    $stmt = $pdo->query("
        SELECT SUM(r.amount) as today_revenue 
        FROM rooms r 
        WHERE r.status IN ('Occupied', 'Reserved')
    ");
    $today_revenue = $stmt->fetch()['today_revenue'] ?? 0;
    
    // Today's reservations
    $stmt = $pdo->query("
        SELECT COUNT(*) as today_reservations 
        FROM reservations 
        WHERE DATE(created_at) = CURDATE()
        AND status NOT IN ('Cancelled')
    ");
    $today_reservations = $stmt->fetch()['today_reservations'];
    
    // Low stock items
    $stmt = $pdo->query("SELECT COUNT(*) as low_stock_items FROM inventory WHERE stock < 5");
    $low_stock_items = $stmt->fetch()['low_stock_items'];
    
} catch (PDOException $e) {
    error_log("Dashboard stats error: " . $e->getMessage());
    $total_rooms = $available_rooms = $occupied_rooms = $reserved_rooms = 0;
    $occupancy_rate = $today_revenue = $today_reservations = $low_stock_items = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Zander Beach Resort</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="dashboard-container">
        <!-- Premium Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="brand">
                    <div class="brand-icon">
                        <i class="fas fa-hotel"></i>
                    </div>
                    <div class="brand-text">
                        <h2>Zander Beach Resort</h2>
                        <span>MANAGEMENT</span>
                    </div>
                </div>
            </div>

            <nav class="sidebar-nav">
                <a href="#" class="nav-item active" onclick="switchTab('dashboard')">
                    <i class="fas fa-chart-pie"></i>
                    <span>Dashboard</span>
                </a>
                <a href="#" class="nav-item" onclick="switchTab('rooms')">
                    <i class="fas fa-bed"></i>
                    <span>Room Management</span>
                </a>
                <a href="#" class="nav-item" onclick="switchTab('reservations')">
                    <i class="fas fa-calendar-check"></i>
                    <span>Reservations</span>
                </a>
                <a href="#" class="nav-item" onclick="switchTab('inventory')">
                    <i class="fas fa-boxes"></i>
                    <span>Inventory</span>
                </a>
                <?php if ($_SESSION['role'] == 'admin'): ?>
                <a href="#" class="nav-item" onclick="switchTab('reports')">
                    <i class="fas fa-chart-bar"></i>
                    <span>Analytics</span>
                </a>
                <a href="#" class="nav-item" onclick="switchTab('settings')">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>
                <?php endif; ?>
            </nav>

            <div class="sidebar-footer">
                <div class="user-card">
                    <div class="user-avatar">
                        <?php echo $user_initials; ?>
                    </div>
                    <div class="user-info">
                        <h4><?php echo htmlspecialchars($username); ?></h4>
                        <p><?php echo ucfirst($role); ?> Account</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Bar -->
            <div class="top-bar">
                <div class="search-bar">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" id="globalSearch" placeholder="Search across the system...">
                </div>
                
                <div class="top-bar-actions">
                    <div class="current-time" id="currentTime"></div>
                    <button class="notification-btn" onclick="showNotifications()">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge" id="notificationCount">0</span>
                    </button>
                    <a href="php/logout.php" class="btn btn-secondary">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>

            <!-- Content Area -->
            <div class="content-area">
                <!-- Dashboard Tab -->
                <div id="dashboardTab" class="tab-content active">
                    <div class="dashboard-main">
                        <!-- Welcome Banner -->
                        <div class="welcome-section">
                            <div class="welcome-card">
                                <div class="welcome-content">
                                    <h2>Welcome back, <?php echo htmlspecialchars($username); ?>! 👋</h2>
                                    <p>Here's what's happening with your hotel today.</p>
                                </div>
                                <div class="welcome-actions">
                                    <button class="btn btn-primary" onclick="openQuickReservationModal()">
                                        <i class="fas fa-plus"></i> New Reservation
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Stats Grid -->
                        <div class="stats-grid-compact">
                            <div class="stat-card-compact">
                                <div class="stat-icon-compact primary">
                                    <i class="fas fa-bed"></i>
                                </div>
                                <div class="stat-content-compact">
                                    <div class="stat-value" id="totalRooms"><?php echo $total_rooms; ?></div>
                                    <div class="stat-label">Total Rooms</div>
                                </div>
                            </div>
                            <div class="stat-card-compact">
                                <div class="stat-icon-compact success">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                                <div class="stat-content-compact">
                                    <div class="stat-value" id="availableRooms"><?php echo $available_rooms; ?></div>
                                    <div class="stat-label">Available</div>
                                </div>
                            </div>
                            <div class="stat-card-compact">
                                <div class="stat-icon-compact warning">
                                    <i class="fas fa-chart-line"></i>
                                </div>
                                <div class="stat-content-compact">
                                    <div class="stat-value" id="occupancyRate"><?php echo $occupancy_rate; ?>%</div>
                                    <div class="stat-label">Occupancy</div>
                                </div>
                            </div>
                            <div class="stat-card-compact">
                                <div class="stat-icon-compact error">
                                    <i class="fas fa-dollar-sign"></i>
                                </div>
                                <div class="stat-content-compact">
                                    <div class="stat-value" id="todayRevenue">$<?php echo number_format($today_revenue, 2); ?></div>
                                    <div class="stat-label">Today's Revenue</div>
                                </div>
                            </div>
                            <div class="stat-card-compact">
                                <div class="stat-icon-compact info">
                                    <i class="fas fa-calendar-check"></i>
                                </div>
                                <div class="stat-content-compact">
                                    <div class="stat-value" id="todayReservations"><?php echo $today_reservations; ?></div>
                                    <div class="stat-label">Today's Bookings</div>
                                </div>
                            </div>
                            <div class="stat-card-compact">
                                <div class="stat-icon-compact secondary">
                                    <i class="fas fa-exclamation-triangle"></i>
                                </div>
                                <div class="stat-content-compact">
                                    <div class="stat-value" id="lowStockItems"><?php echo $low_stock_items; ?></div>
                                    <div class="stat-label">Low Stock Items</div>
                                </div>
                            </div>
                        </div>

                        <!-- Main Content Grid -->
                        <div class="main-grid">
                            <!-- Quick Actions -->
                            <div class="card">
                                <div class="card-header">
                                    <h3>Quick Actions</h3>
                                </div>
                                <div class="card-body">
                                    <div class="quick-actions-grid">
                                        <button class="quick-action-btn" onclick="openQuickReservationModal()">
                                            <div class="action-icon">
                                                <i class="fas fa-plus-circle"></i>
                                            </div>
                                            <span>New Reservation</span>
                                        </button>
                                        <button class="quick-action-btn" onclick="switchTab('rooms')">
                                            <div class="action-icon">
                                                <i class="fas fa-bed"></i>
                                            </div>
                                            <span>Manage Rooms</span>
                                        </button>
                                        <button class="quick-action-btn" onclick="switchTab('inventory')">
                                            <div class="action-icon">
                                                <i class="fas fa-boxes"></i>
                                            </div>
                                            <span>Check Inventory</span>
                                        </button>
                                        <button class="quick-action-btn" onclick="switchTab('reservations')">
                                            <div class="action-icon">
                                                <i class="fas fa-list-check"></i>
                                            </div>
                                            <span>View Reservations</span>
                                        </button>
                                        <?php if ($_SESSION['role'] == 'admin'): ?>
                                        <button class="quick-action-btn" onclick="switchTab('reports')">
                                            <div class="action-icon">
                                                <i class="fas fa-chart-bar"></i>
                                            </div>
                                            <span>View Reports</span>
                                        </button>
                                        <button class="quick-action-btn" onclick="openAddRoomModal()">
                                            <div class="action-icon">
                                                <i class="fas fa-plus-square"></i>
                                            </div>
                                            <span>Add Room</span>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- System Status -->
                            <div class="card">
                                <div class="card-header">
                                    <h3>System Status</h3>
                                    <button class="btn btn-sm btn-secondary" onclick="refreshSystemStatus()">
                                        <i class="fas fa-sync-alt"></i> Refresh
                                    </button>
                                </div>
                                <div class="card-body">
                                    <div class="status-list">
                                        <div class="status-item">
                                            <div class="status-info">
                                                <i class="fas fa-database status-icon" id="dbStatusIcon"></i>
                                                <span>Database</span>
                                            </div>
                                            <span class="status-badge" id="dbStatus">Checking...</span>
                                        </div>
                                        <div class="status-item">
                                            <div class="status-info">
                                                <i class="fas fa-server status-icon" id="apiStatusIcon"></i>
                                                <span>API Services</span>
                                            </div>
                                            <span class="status-badge" id="apiStatus">Checking...</span>
                                        </div>
                                        <div class="status-item">
                                            <div class="status-info">
                                                <i class="fas fa-shield-alt status-icon" id="securityStatusIcon"></i>
                                                <span>Security</span>
                                            </div>
                                            <span class="status-badge" id="securityStatus">Checking...</span>
                                        </div>
                                        <div class="status-item">
                                            <div class="status-info">
                                                <i class="fas fa-sync status-icon" id="autoRefreshStatusIcon"></i>
                                                <span>Auto Refresh</span>
                                            </div>
                                            <span class="status-badge" id="autoRefreshStatus">Checking...</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Room Type Distribution -->
                        <div class="card">
                            <div class="card-header">
                                <h3>Room Type Distribution</h3>
                            </div>
                            <div class="card-body">
                                <div id="roomTypeChart" class="chart-container">
                                    <!-- Chart will be loaded dynamically -->
                                    <div class="text-center text-muted">
                                        <i class="fas fa-chart-pie fa-2x mb-2"></i>
                                        <p>Loading room type data...</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Recent Activity -->
                        <div class="card">
                            <div class="card-header">
                                <h3>Recent Activity</h3>
                                <button class="btn btn-sm btn-secondary" onclick="loadActivityLog()">
                                    <i class="fas fa-sync-alt"></i> Refresh
                                </button>
                            </div>
                            <div class="card-body">
                                <div class="activity-list" id="recentActivity">
                                    <div class="activity-item">
                                        <div class="activity-icon" style="background: var(--primary);">
                                            <i class="fas fa-user-check"></i>
                                        </div>
                                        <div class="activity-content">
                                            <p><strong>You</strong> logged in to the system</p>
                                            <small class="text-muted">Just now</small>
                                        </div>
                                    </div>
                                    <!-- Recent activities will be loaded by JavaScript -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Rooms Management Tab -->
                <div id="roomsTab" class="tab-content">
                    <div class="tab-main">
                        <div class="card">
                            <div class="card-header">
                                <h3>Room Management</h3>
                                <div class="table-actions">
                                    <div class="search-bar">
                                        <i class="fas fa-search search-icon"></i>
                                        <input type="text" id="searchRoom" placeholder="Search rooms..." onkeyup="searchTable('roomsTable', this.value)">
                                    </div>
                                    <select id="filterStatus" class="form-control" onchange="filterRooms()">
                                        <option value="">All Status</option>
                                        <option value="Available">Available</option>
                                        <option value="Occupied">Occupied</option>
                                        <option value="Reserved">Reserved</option>
                                    </select>
                                    <?php if ($_SESSION['role'] == 'admin'): ?>
                                    <button class="btn btn-primary" onclick="openAddRoomModal()">
                                        <i class="fas fa-plus"></i> Add Room
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="table-container">
                                    <table class="table" id="roomsTable">
                                        <thead>
                                            <tr>
                                                <th>Room Number</th>
                                                <th>Type</th>
                                                <th>Price/Night</th>
                                                <th>Status</th>
                                                <th>Last Updated</th>
                                                <?php if ($_SESSION['role'] == 'admin'): ?>
                                                <th>Actions</th>
                                                <?php endif; ?>
                                            </tr>
                                        </thead>
                                        <tbody id="roomsTableBody">
                                            <!-- Rooms data will be loaded by JavaScript -->
                                            <tr>
                                                <td colspan="<?php echo ($_SESSION['role'] == 'admin') ? '6' : '5'; ?>" class="text-center">
                                                    <div class="loading-spinner"></div>
                                                    <p class="text-muted mt-2">Loading rooms...</p>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Reservations Tab -->
                <div id="reservationsTab" class="tab-content">
                    <div class="tab-main">
                        <div class="card">
                            <div class="card-header">
                                <h3>Reservation Management</h3>
                                <div class="table-actions">
                                    <div class="search-bar">
                                        <i class="fas fa-search search-icon"></i>
                                        <input type="text" id="searchReservation" placeholder="Search reservations..." onkeyup="searchTable('reservationsTable', this.value)">
                                    </div>
                                    <button class="btn btn-primary" onclick="openQuickReservationModal()">
                                        <i class="fas fa-plus"></i> New Reservation
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="table-container">
                                    <table class="table" id="reservationsTable">
                                        <thead>
                                            <tr>
                                                <th>Reservation ID</th>
                                                <th>Guest Name</th>
                                                <th>Room</th>
                                                <th>Check-in</th>
                                                <th>Check-out</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="reservationsTableBody">
                                            <!-- Reservations data will be loaded by JavaScript -->
                                            <tr>
                                                <td colspan="7" class="text-center">
                                                    <div class="loading-spinner"></div>
                                                    <p class="text-muted mt-2">Loading reservations...</p>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Inventory Tab -->
                <div id="inventoryTab" class="tab-content">
                    <div class="tab-main">
                        <div class="card">
                            <div class="card-header">
                                <h3>Inventory Management</h3>
                                <div class="table-actions">
                                    <div class="search-bar">
                                        <i class="fas fa-search search-icon"></i>
                                        <input type="text" id="searchInventory" placeholder="Search inventory..." onkeyup="searchTable('inventoryTable', this.value)">
                                    </div>
                                    <select id="filterCategory" class="form-control" onchange="filterInventory()">
                                        <option value="">All Categories</option>
                                        <option value="Drinks">Drinks</option>
                                        <option value="Snacks">Snacks</option>
                                        <option value="Other">Other</option>
                                    </select>
                                    <button class="btn btn-primary" onclick="openAddItemModal()">
                                        <i class="fas fa-plus"></i> Add Item
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="table-container">
                                    <table class="table" id="inventoryTable">
                                        <thead>
                                            <tr>
                                                <th>Item Name</th>
                                                <th>Category</th>
                                                <th>Current Stock</th>
                                                <th>Status</th>
                                                <th>Last Updated</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="inventoryTableBody">
                                            <!-- Inventory data will be loaded by JavaScript -->
                                            <tr>
                                                <td colspan="6" class="text-center">
                                                    <div class="loading-spinner"></div>
                                                    <p class="text-muted mt-2">Loading inventory...</p>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Additional tabs for admin -->
                <?php if ($_SESSION['role'] == 'admin'): ?>
                <div id="reportsTab" class="tab-content">
                    <div class="tab-main">
                        <div class="card">
                            <div class="card-header">
                                <h3>Analytics & Reports</h3>
                                <div class="table-actions">
                                    <div class="report-filters">
                                        <div class="form-group">
                                            <label class="form-label">Start Date</label>
                                            <input type="date" id="reportStartDate" class="form-control" value="<?php echo date('Y-m-01'); ?>">
                                        </div>
                                        <div class="form-group">
                                            <label class="form-label">End Date</label>
                                            <input type="date" id="reportEndDate" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="reports-grid">
                                    <div class="report-card">
                                        <h4>Revenue Report</h4>
                                        <p>View detailed revenue analytics and trends</p>
                                        <button class="btn btn-primary" onclick="generateRevenueReport()">Generate Report</button>
                                    </div>
                                    <div class="report-card">
                                        <h4>Occupancy Analysis</h4>
                                        <p>Analyze room occupancy patterns</p>
                                        <button class="btn btn-primary" onclick="generateOccupancyReport()">View Analysis</button>
                                    </div>
                                    <div class="report-card">
                                        <h4>Guest Statistics</h4>
                                        <p>Guest demographics and preferences</p>
                                        <button class="btn btn-primary" onclick="generateGuestReport()">View Stats</button>
                                    </div>
                                </div>
                                
                                <div id="reportResults" class="mt-3">
                                    <!-- Report results will be displayed here -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="settingsTab" class="tab-content">
                    <div class="tab-main">
                        <div class="card">
                            <div class="card-header">
                                <h3>System Settings</h3>
                            </div>
                            <div class="card-body">
                                <div class="settings-section">
                                    <h4>Hotel Information</h4>
                                    <form id="hotelSettingsForm">
                                        <div class="form-group">
                                            <label class="form-label">Hotel Name</label>
                                            <input type="text" class="form-control" name="hotel_name" id="hotelName" value="Zander Beach Resort Premium" required>
                                        </div>
                                        <div class="form-group">
                                            <label class="form-label">Contact Email</label>
                                            <input type="email" class="form-control" name="contact_email" id="contactEmail" value="info@zanderbeachresort.com" required>
                                        </div>
                                        <div class="form-group">
                                            <label class="form-label">Phone Number</label>
                                            <input type="tel" class="form-control" name="phone" id="phoneNumber" value="+1 (555) 123-4567">
                                        </div>
                                        <button type="submit" class="btn btn-primary">Save Changes</button>
                                    </form>
                                </div>
                                
                                <div class="settings-section mt-4">
                                    <h4>System Configuration</h4>
                                    <div class="form-group">
                                        <label class="form-label">Auto-refresh Interval</label>
                                        <select class="form-control" id="autoRefreshInterval">
                                            <option value="30000">30 seconds</option>
                                            <option value="60000">1 minute</option>
                                            <option value="300000">5 minutes</option>
                                            <option value="0" selected>Disabled</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-check-label">
                                            <input type="checkbox" class="form-check-input" id="enableNotifications" checked>
                                            Enable desktop notifications
                                        </label>
                                    </div>
                                    <button class="btn btn-secondary" onclick="saveSystemConfig()">Save Configuration</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Quick Reservation Modal -->
    <div id="quickReservationModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Quick Reservation</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <form id="quickReservationForm">
                    <div class="form-group">
                        <label class="form-label">Guest Name</label>
                        <input type="text" class="form-control" name="guest_name" required placeholder="Enter guest full name">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Room</label>
                        <select class="form-control" name="room_number" required id="availableRoomsSelect">
                            <option value="">Loading available rooms...</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Check-in Date & Time</label>
                        <input type="datetime-local" class="form-control" name="check_in" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Check-out Date & Time</label>
                        <input type="datetime-local" class="form-control" name="check_out" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Special Requests</label>
                        <textarea class="form-control" name="special_requests" rows="3" placeholder="Any special requests..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeModal('quickReservationModal')">Cancel</button>
                <button class="btn btn-primary" onclick="submitQuickReservation()">Create Reservation</button>
            </div>
        </div>
    </div>

    <!-- Add Room Modal -->
    <div id="addRoomModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add New Room</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <form id="addRoomForm">
                    <div class="form-group">
                        <label class="form-label">Room Number</label>
                        <input type="text" class="form-control" name="room_number" required placeholder="e.g., 101, 202">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Room Type</label>
                        <select class="form-control" name="room_type" required>
                            <option value="Standard">Standard</option>
                            <option value="Deluxe">Deluxe</option>
                            <option value="Suite">Suite</option>
                            <option value="Executive">Executive</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Price per Night (₱)</label>
                        <input type="number" class="form-control" name="room_price" step="0.01" min="0" required placeholder="0.00">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select class="form-control" name="room_status" required>
                            <option value="Available">Available</option>
                            <option value="Occupied">Occupied</option>
                            <option value="Reserved">Reserved</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="room_description" rows="3" placeholder="Room features and amenities..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeModal('addRoomModal')">Cancel</button>
                <button class="btn btn-primary" onclick="submitAddRoom()">Add Room</button>
            </div>
        </div>
    </div>

    <!-- Add Inventory Item Modal -->
    <div id="addItemModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add Inventory Item</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <form id="addItemForm">
                    <div class="form-group">
                        <label class="form-label">Item Name</label>
                        <input type="text" class="form-control" name="item_name" required placeholder="e.g., Coca-Cola, Potato Chips">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Category</label>
                        <select class="form-control" name="item_category" required>
                            <option value="Drinks">Drinks</option>
                            <option value="Snacks">Snacks</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Initial Stock</label>
                        <input type="number" class="form-control" name="item_stock" required min="0" placeholder="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Unit Price (₱)</label>
                        <input type="number" class="form-control" name="unit_price" step="0.01" min="0" placeholder="0.00">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="item_description" rows="2" placeholder="Item description..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeModal('addItemModal')">Cancel</button>
                <button class="btn btn-primary" onclick="submitAddItem()">Add Item</button>
            </div>
        </div>
    </div>

    <!-- Edit Room Modal -->
    <div id="editRoomModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Room</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <form id="editRoomForm">
                    <input type="hidden" name="room_id" id="editRoomId">
                    <div class="form-group">
                        <label class="form-label">Room Number</label>
                        <input type="text" class="form-control" name="room_number" id="editRoomNumber" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Room Type</label>
                        <select class="form-control" name="room_type" id="editRoomType" required>
                            <option value="Standard">Standard</option>
                            <option value="Deluxe">Deluxe</option>
                            <option value="Suite">Suite</option>
                            <option value="Executive">Executive</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Price per Night (₱)</label>
                        <input type="number" class="form-control" name="room_price" id="editRoomPrice" step="0.01" min="0" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select class="form-control" name="room_status" id="editRoomStatus" required>
                            <option value="Available">Available</option>
                            <option value="Occupied">Occupied</option>
                            <option value="Reserved">Reserved</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeModal('editRoomModal')">Cancel</button>
                                <button class="btn btn-primary" onclick="submitEditRoom()">Update Room</button>
            </div>
        </div>
    </div>

    <!-- Edit Inventory Modal -->
    <div id="editInventoryModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Inventory Item</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <form id="editInventoryForm">
                    <input type="hidden" name="item_id" id="editItemId">
                    <div class="form-group">
                        <label class="form-label">Item Name</label>
                        <input type="text" class="form-control" name="item_name" id="editItemName" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Category</label>
                        <select class="form-control" name="item_category" id="editItemCategory" required>
                            <option value="Drinks">Drinks</option>
                            <option value="Snacks">Snacks</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Current Stock</label>
                        <input type="number" class="form-control" name="item_stock" id="editItemStock" required min="0">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeModal('editInventoryModal')">Cancel</button>
                <button class="btn btn-primary" onclick="submitEditInventory()">Update Item</button>
            </div>
        </div>
    </div>

    <!-- Notifications Modal -->
    <div id="notificationsModal" class="modal">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h3>Notifications</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <div id="notificationsList">
                    <div class="text-center text-muted">
                        <i class="fas fa-bell-slash fa-2x mb-2"></i>
                        <p>No notifications</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeModal('notificationsModal')">Close</button>
                <button class="btn btn-primary" onclick="markAllNotificationsAsRead()">Mark All as Read</button>
            </div>
        </div>
    </div>

    <!-- Report Viewer Modal -->
    <div id="reportViewerModal" class="modal">
        <div class="modal-content" style="max-width: 90%; max-height: 90vh;">
            <div class="modal-header">
                <h3 id="reportTitle">Report</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <div id="reportContent">
                    <!-- Report content will be loaded here -->
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeModal('reportViewerModal')">Close</button>
                <button class="btn btn-primary" onclick="exportReport()">
                    <i class="fas fa-download"></i> Export Report
                </button>
                <button class="btn btn-success" onclick="printReport()">
                    <i class="fas fa-print"></i> Print
                </button>
            </div>
        </div>
    </div>

    <script src="js/main.js"></script>
    <script>
        // Global variables
        const userRole = '<?php echo $_SESSION["role"]; ?>';
        const userName = '<?php echo htmlspecialchars($username); ?>';
        let currentTab = 'dashboard';
        let refreshInterval = null;

        // Initialize dashboard when page loads
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Dashboard initialized for user:', userName);
            
            // Update current time
            updateCurrentTime();
            setInterval(updateCurrentTime, 1000);
            
            // Load initial data
            loadInitialData();
            
            // Set up modal close handlers
            setupModalHandlers();
            
            // Set up form submissions
            setupFormSubmissions();
            
            // Show welcome notification
            setTimeout(() => {
                showNotification(`Welcome back, ${userName}!`, 'success');
            }, 1000);
            
            // Check system status
            checkSystemStatus();
            
            // Load hotel settings
            loadHotelSettings();
            
            // Setup auto-refresh
            setupAutoRefresh();
            
            // Setup notification badge
            updateNotificationBadge();
        });

        function updateCurrentTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', { 
                hour: '2-digit', 
                minute: '2-digit',
                second: '2-digit'
            });
            const dateString = now.toLocaleDateString('en-US', { 
                weekday: 'short', 
                month: 'short', 
                day: 'numeric' 
            });
            const timeElement = document.getElementById('currentTime');
            
            if (timeElement) {
                timeElement.textContent = `${dateString} ${timeString}`;
            }
        }

        function setupModalHandlers() {
            const closeButtons = document.querySelectorAll('.modal-close');
            closeButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const modal = this.closest('.modal');
                    closeModal(modal.id);
                });
            });
            
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                modal.addEventListener('click', function(e) {
                    if (e.target === this) {
                        closeModal(this.id);
                    }
                });
            });
            
            // Close modal with Escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeAllModals();
                }
            });
        }

        function setupFormSubmissions() {
            // Hotel settings form
            const hotelSettingsForm = document.getElementById('hotelSettingsForm');
            if (hotelSettingsForm) {
                hotelSettingsForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    saveHotelSettings();
                });
            }
            
            // Quick reservation form
            const quickReservationForm = document.getElementById('quickReservationForm');
            if (quickReservationForm) {
                quickReservationForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    submitQuickReservation();
                });
            }
            
            // Add room form
            const addRoomForm = document.getElementById('addRoomForm');
            if (addRoomForm) {
                addRoomForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    submitAddRoom();
                });
            }
            
            // Add item form
            const addItemForm = document.getElementById('addItemForm');
            if (addItemForm) {
                addItemForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    submitAddItem();
                });
            }
            
            // Edit room form
            const editRoomForm = document.getElementById('editRoomForm');
            if (editRoomForm) {
                editRoomForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    submitEditRoom();
                });
            }
            
            // Edit inventory form
            const editInventoryForm = document.getElementById('editInventoryForm');
            if (editInventoryForm) {
                editInventoryForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    submitEditInventory();
                });
            }
        }

        function openQuickReservationModal() {
            const modal = document.getElementById('quickReservationModal');
            modal.style.display = 'block';
            loadAvailableRoomsForReservation();
            
            const now = new Date();
            const checkIn = new Date(now.getTime() + 60 * 60 * 1000);
            const checkOut = new Date(now.getTime() + 25 * 60 * 60 * 1000);
            
            document.querySelector('input[name="check_in"]').value = checkIn.toISOString().slice(0, 16);
            document.querySelector('input[name="check_out"]').value = checkOut.toISOString().slice(0, 16);
        }

        function openAddRoomModal() {
            const modal = document.getElementById('addRoomModal');
            modal.style.display = 'block';
            document.getElementById('addRoomForm').reset();
        }

        function openAddItemModal() {
            const modal = document.getElementById('addItemModal');
            modal.style.display = 'block';
            document.getElementById('addItemForm').reset();
        }

        function openEditRoomModal(roomId) {
            fetch(`php/fetch_rooms.php?room_id=${roomId}`)
                .then(response => response.json())
                .then(room => {
                    if (room.error) {
                        showNotification('Error loading room data: ' + room.error, 'error');
                        return;
                    }
                    
                    document.getElementById('editRoomId').value = room.room_id;
                    document.getElementById('editRoomNumber').value = room.room_number;
                    document.getElementById('editRoomType').value = room.type;
                    document.getElementById('editRoomPrice').value = room.amount;
                    document.getElementById('editRoomStatus').value = room.status;
                    
                    const modal = document.getElementById('editRoomModal');
                    modal.style.display = 'block';
                })
                .catch(error => {
                    console.error('Error fetching room data:', error);
                    showNotification('Error loading room data', 'error');
                });
        }

        function openEditInventoryModal(itemId) {
            fetch(`php/fetch_inventory.php?item_id=${itemId}`)
                .then(response => response.json())
                .then(item => {
                    if (item.error) {
                        showNotification('Error loading item data: ' + item.error, 'error');
                        return;
                    }
                    
                    document.getElementById('editItemId').value = item.item_id;
                    document.getElementById('editItemName').value = item.item_name;
                    document.getElementById('editItemCategory').value = item.category;
                    document.getElementById('editItemStock').value = item.stock;
                    
                    const modal = document.getElementById('editInventoryModal');
                    modal.style.display = 'block';
                })
                .catch(error => {
                    console.error('Error fetching item data:', error);
                    showNotification('Error loading item data', 'error');
                });
        }

        function showNotifications() {
            const modal = document.getElementById('notificationsModal');
            modal.style.display = 'block';
            loadNotifications();
        }

        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'none';
            }
        }

        function closeAllModals() {
            document.querySelectorAll('.modal').forEach(modal => {
                modal.style.display = 'none';
            });
        }

        // Enhanced switchTab function
        function switchTab(tabName) {
            currentTab = tabName;
            
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Remove active class from all nav items
            document.querySelectorAll('.nav-item').forEach(item => {
                item.classList.remove('active');
            });
            
            // Show selected tab
            const tabElement = document.getElementById(tabName + 'Tab');
            if (tabElement) {
                tabElement.classList.add('active');
            }
            
            // Activate clicked nav item
            const navItem = document.querySelector(`.nav-item[onclick*="${tabName}"]`);
            if (navItem) {
                navItem.classList.add('active');
            }
            
            // Load tab-specific data
            setTimeout(() => {
                loadTabData(tabName);
            }, 100);
        }

        // Function to load initial data
        async function loadInitialData() {
            try {
                // Load current tab data
                if (currentTab === 'dashboard') {
                    await loadDashboardStats();
                    await loadActivityLog();
                    await loadRoomTypeChart();
                } else if (currentTab === 'rooms') {
                    await loadRooms();
                } else if (currentTab === 'reservations') {
                    await loadReservations();
                    await loadAvailableRoomsForReservation();
                } else if (currentTab === 'inventory') {
                    await loadInventory();
                }
            } catch (error) {
                console.error('Error loading initial data:', error);
            }
        }

        // Load dashboard stats
        async function loadDashboardStats() {
            try {
                const response = await fetch('php/get_dashboard_stats.php');
                const result = await response.json();
                
                if (result.success) {
                    const stats = result.stats;
                    
                    // Update stat cards
                    document.getElementById('totalRooms').textContent = stats.total_rooms;
                    document.getElementById('availableRooms').textContent = stats.available_rooms;
                    document.getElementById('occupancyRate').textContent = `${stats.occupancy_rate}%`;
                    document.getElementById('todayRevenue').textContent = `$${parseFloat(stats.today_revenue || 0).toFixed(2)}`;
                    document.getElementById('todayReservations').textContent = stats.today_reservations;
                    document.getElementById('lowStockItems').textContent = stats.low_stock_items;
                }
            } catch (error) {
                console.error('Error loading dashboard stats:', error);
                showNotification('Error loading dashboard statistics', 'error');
            }
        }

        // Load activity log
        async function loadActivityLog() {
            try {
                const response = await fetch('php/get_activity_log.php');
                const result = await response.json();
                
                const activityList = document.getElementById('recentActivity');
                if (!activityList) return;
                
                if (result.success && result.activities.length > 0) {
                    activityList.innerHTML = '';
                    
                    result.activities.forEach(activity => {
                        const activityItem = document.createElement('div');
                        activityItem.className = 'activity-item';
                        activityItem.innerHTML = `
                            <div class="activity-icon" style="background: var(--${activity.color});">
                                <i class="fas fa-${activity.icon}"></i>
                            </div>
                            <div class="activity-content">
                                <p>${escapeHtml(activity.description)}</p>
                                <small class="text-muted">${activity.time_ago}</small>
                            </div>
                        `;
                        activityList.appendChild(activityItem);
                    });
                } else {
                    activityList.innerHTML = `
                        <div class="text-center text-muted">
                            <i class="fas fa-info-circle fa-2x mb-2"></i>
                            <p>No recent activity found</p>
                        </div>
                    `;
                }
            } catch (error) {
                console.error('Error loading activity log:', error);
                const activityList = document.getElementById('recentActivity');
                if (activityList) {
                    activityList.innerHTML = `
                        <div class="text-center text-error">
                            <i class="fas fa-exclamation-circle fa-2x mb-2"></i>
                            <p>Failed to load activity log</p>
                        </div>
                    `;
                }
            }
        }

        // Load room type chart
        async function loadRoomTypeChart() {
            try {
                const response = await fetch('php/get_dashboard_stats.php');
                const result = await response.json();
                
                const chartContainer = document.getElementById('roomTypeChart');
                if (!chartContainer) return;
                
                if (result.success && result.room_types && result.room_types.length > 0) {
                    chartContainer.innerHTML = `
                        <div class="chart-bars">
                            ${result.room_types.map(type => `
                                <div class="chart-bar-container">
                                    <div class="chart-bar-label">${escapeHtml(type.type)}</div>
                                    <div class="chart-bar">
                                        <div class="chart-bar-fill" style="width: ${type.percentage}%; background: ${getChartColor(type.type)};">
                                            <span class="chart-bar-value">${type.count} rooms (${type.percentage}%)</span>
                                        </div>
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    `;
                }
            } catch (error) {
                console.error('Error loading room type chart:', error);
            }
        }

        function getChartColor(roomType) {
            const colors = {
                'Standard': 'var(--primary)',
                'Deluxe': 'var(--success)',
                'Suite': 'var(--warning)',
                'Executive': 'var(--accent)'
            };
            return colors[roomType] || 'var(--secondary)';
        }

        // Check system status
        async function checkSystemStatus() {
            try {
                // Check database
                const dbResponse = await fetch('php/get_dashboard_stats.php');
                if (dbResponse.ok) {
                    document.getElementById('dbStatus').textContent = 'Online';
                    document.getElementById('dbStatus').className = 'status-badge status-available';
                    document.getElementById('dbStatusIcon').className = 'fas fa-database status-icon online';
                } else {
                    document.getElementById('dbStatus').textContent = 'Offline';
                    document.getElementById('dbStatus').className = 'status-badge status-occupied';
                    document.getElementById('dbStatusIcon').className = 'fas fa-database status-icon offline';
                }
                
                // Check API
                const apiResponse = await fetch('php/fetch_rooms.php');
                if (apiResponse.ok) {
                    document.getElementById('apiStatus').textContent = 'Stable';
                    document.getElementById('apiStatus').className = 'status-badge status-available';
                    document.getElementById('apiStatusIcon').className = 'fas fa-server status-icon online';
                } else {
                    document.getElementById('apiStatus').textContent = 'Unstable';
                    document.getElementById('apiStatus').className = 'status-badge status-reserved';
                    document.getElementById('apiStatusIcon').className = 'fas fa-server status-icon warning';
                }
                
                // Security status (simulated)
                document.getElementById('securityStatus').textContent = 'Active';
                document.getElementById('securityStatus').className = 'status-badge status-available';
                document.getElementById('securityStatusIcon').className = 'fas fa-shield-alt status-icon online';
                
                // Auto-refresh status
                document.getElementById('autoRefreshStatus').textContent = 'Enabled';
                document.getElementById('autoRefreshStatus').className = 'status-badge status-available';
                document.getElementById('autoRefreshStatusIcon').className = 'fas fa-sync status-icon online';
                
            } catch (error) {
                console.error('Error checking system status:', error);
                document.getElementById('dbStatus').textContent = 'Error';
                document.getElementById('dbStatus').className = 'status-badge status-occupied';
                document.getElementById('dbStatusIcon').className = 'fas fa-database status-icon offline';
            }
        }

        function refreshSystemStatus() {
            document.getElementById('dbStatus').textContent = 'Checking...';
            document.getElementById('apiStatus').textContent = 'Checking...';
            document.getElementById('securityStatus').textContent = 'Checking...';
            document.getElementById('autoRefreshStatus').textContent = 'Checking...';
            
            setTimeout(() => {
                checkSystemStatus();
                showNotification('System status refreshed', 'success');
            }, 500);
        }

        // Load hotel settings
        async function loadHotelSettings() {
            try {
                const response = await fetch('php/get_hotel_settings.php');
                const result = await response.json();
                
                if (result.success && result.settings) {
                    const settings = result.settings;
                    
                    if (document.getElementById('hotelName')) {
                        document.getElementById('hotelName').value = settings.hotel_name || 'Zander Beach Resort Premium';
                    }
                    if (document.getElementById('contactEmail')) {
                        document.getElementById('contactEmail').value = settings.contact_email || 'info@zanderbeachresort.com';
                    }
                    if (document.getElementById('phoneNumber')) {
                        document.getElementById('phoneNumber').value = settings.phone || '+1 (555) 123-4567';
                    }
                }
            } catch (error) {
                console.error('Error loading hotel settings:', error);
            }
        }

        // Save hotel settings
        async function saveHotelSettings() {
            const formData = new FormData(document.getElementById('hotelSettingsForm'));
            
            try {
                const submitButton = document.querySelector('#hotelSettingsForm button[type="submit"]');
                const originalText = submitButton.innerHTML;
                submitButton.innerHTML = '<span class="loading-spinner"></span> Saving...';
                submitButton.disabled = true;
                
                const response = await fetch('php/update_hotel_settings.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showNotification('Hotel settings saved successfully!', 'success');
                } else {
                    showNotification('Error saving settings: ' + result.message, 'error');
                }
                
                submitButton.innerHTML = originalText;
                submitButton.disabled = false;
            } catch (error) {
                console.error('Error saving settings:', error);
                showNotification('Error saving hotel settings', 'error');
                const submitButton = document.querySelector('#hotelSettingsForm button[type="submit"]');
                submitButton.innerHTML = 'Save Changes';
                submitButton.disabled = false;
            }
        }

        // Report generation functions
        async function generateRevenueReport() {
            const startDate = document.getElementById('reportStartDate').value;
            const endDate = document.getElementById('reportEndDate').value;
            
            if (!startDate || !endDate) {
                showNotification('Please select both start and end dates', 'error');
                return;
            }
            
            if (new Date(startDate) > new Date(endDate)) {
                showNotification('Start date cannot be after end date', 'error');
                return;
            }
            
            try {
                const formData = new FormData();
                formData.append('start_date', startDate);
                formData.append('end_date', endDate);
                
                showNotification('Generating revenue report...', 'info');
                
                const response = await fetch('php/generate_revenue_report.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showNotification('Revenue report generated successfully!', 'success');
                    displayReport('revenue', result.report);
                } else {
                    showNotification('Error generating report: ' + result.message, 'error');
                }
            } catch (error) {
                console.error('Error generating revenue report:', error);
                showNotification('Error generating revenue report', 'error');
            }
        }

        async function generateOccupancyReport() {
            const startDate = document.getElementById('reportStartDate').value;
            const endDate = document.getElementById('reportEndDate').value;
            
            if (!startDate || !endDate) {
                showNotification('Please select both start and end dates', 'error');
                return;
            }
            
            try {
                const formData = new FormData();
                formData.append('start_date', startDate);
                formData.append('end_date', endDate);
                
                showNotification('Generating occupancy report...', 'info');
                
                const response = await fetch('php/generate_occupancy_report.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showNotification('Occupancy report generated successfully!', 'success');
                    displayReport('occupancy', result.report);
                } else {
                    showNotification('Error generating report: ' + result.message, 'error');
                }
            } catch (error) {
                console.error('Error generating occupancy report:', error);
                showNotification('Error generating occupancy report', 'error');
            }
        }

        async function generateGuestReport() {
            const startDate = document.getElementById('reportStartDate').value;
            const endDate = document.getElementById('reportEndDate').value;
            
            if (!startDate || !endDate) {
                showNotification('Please select both start and end dates', 'error');
                return;
            }
            
            try {
                const formData = new FormData();
                formData.append('start_date', startDate);
                formData.append('end_date', endDate);
                
                showNotification('Generating guest report...', 'info');
                
                const response = await fetch('php/generate_guest_report.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showNotification('Guest report generated successfully!', 'success');
                    displayReport('guest', result.report);
                } else {
                    showNotification('Error generating report: ' + result.message, 'error');
                }
            } catch (error) {
                console.error('Error generating guest report:', error);
                showNotification('Error generating guest report', 'error');
            }
        }

        function displayReport(type, report) {
            const modal = document.getElementById('reportViewerModal');
            const reportTitle = document.getElementById('reportTitle');
            const reportContent = document.getElementById('reportContent');
            
            let title = '';
            let content = '';
            
            switch(type) {
                case 'revenue':
                    title = `Revenue Report (${report.period.start_date} to ${report.period.end_date})`;
                    content = generateRevenueReportHTML(report);
                    break;
                case 'occupancy':
                    title = `Occupancy Report (${report.period.start_date} to ${report.period.end_date})`;
                    content = generateOccupancyReportHTML(report);
                    break;
                case 'guest':
                    title = `Guest Report (${report.period.start_date} to ${report.period.end_date})`;
                    content = generateGuestReportHTML(report);
                    break;
            }
            
            reportTitle.textContent = title;
            reportContent.innerHTML = content;
            
            modal.style.display = 'block';
        }

        function generateRevenueReportHTML(report) {
            return `
                <div class="report-summary-grid">
                    <div class="report-summary-card">
                        <div class="value">$${parseFloat(report.summary.total_revenue || 0).toFixed(2)}</div>
                        <div class="label">Total Revenue</div>
                    </div>
                    <div class="report-summary-card">
                        <div class="value">${report.summary.total_reservations}</div>
                        <div class="label">Total Reservations</div>
                    </div>
                    <div class="report-summary-card">
                        <div class="value">${report.summary.total_nights}</div>
                        <div class="label">Total Nights</div>
                    </div>
                    <div class="report-summary-card">
                        <div class="value">$${parseFloat(report.summary.avg_daily_rate || 0).toFixed(2)}</div>
                        <div class="label">Avg Daily Rate</div>
                    </div>
                </div>
                
                <h4>Monthly Revenue</h4>
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Month</th>
                            <th>Reservations</th>
                            <th>Total Nights</th>
                            <th>Revenue</th>
                            <th>Avg Room Rate</th>
                            <th>Avg Stay Length</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${report.monthly_data.map(item => `
                            <tr>
                                <td>${item.month}</td>
                                <td class="number">${item.total_reservations}</td>
                                <td class="number">${item.total_nights}</td>
                                <td class="number">$${parseFloat(item.total_revenue || 0).toFixed(2)}</td>
                                <td class="number">$${parseFloat(item.avg_room_rate || 0).toFixed(2)}</td>
                                <td class="number">${item.avg_stay_length} days</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
                
                <h4 class="mt-3">Room Type Revenue</h4>
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Room Type</th>
                            <th>Bookings</th>
                            <th>Total Nights</th>
                            <th>Revenue</th>
                            <th>Percentage</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${report.room_type_revenue.map(item => `
                            <tr>
                                <td>${item.room_type}</td>
                                <td class="number">${item.reservation_count}</td>
                                <td class="number">${item.total_nights}</td>
                                <td class="number">$${parseFloat(item.total_revenue || 0).toFixed(2)}</td>
                                <td class="number">${item.revenue_percentage}%</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            `;
        }

        function generateOccupancyReportHTML(report) {
            return `
                <div class="report-summary-grid">
                    <div class="report-summary-card">
                        <div class="value">${report.summary.avg_occupancy_rate}%</div>
                        <div class="label">Average Occupancy</div>
                    </div>
                    <div class="report-summary-card">
                        <div class="value">${report.summary.max_occupancy_rate}%</div>
                        <div class="label">Maximum Occupancy</div>
                    </div>
                    <div class="report-summary-card">
                        <div class="value">${report.summary.total_rooms}</div>
                        <div class="label">Total Rooms</div>
                    </div>
                </div>
                
                <h4>Room Type Occupancy</h4>
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Room Type</th>
                            <th>Total Rooms</th>
                            <th>Occupied</th>
                            <th>Reserved</th>
                            <th>Available</th>
                            <th>Occupancy Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${report.room_type_occupancy.map(item => `
                            <tr>
                                <td>${item.type}</td>
                                <td class="number">${item.total_rooms}</td>
                                <td class="number">${item.occupied_count}</td>
                                <td class="number">${item.reserved_count}</td>
                                <td class="number">${item.available_count}</td>
                                <td class="number ${item.occupancy_rate > 80 ? 'positive' : item.occupancy_rate > 50 ? 'warning' : 'negative'}">${item.occupancy_rate}%</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            `;
        }

        function generateGuestReportHTML(report) {
            return `
                <div class="report-summary-grid">
                    <div class="report-summary-card">
                        <div class="value">${report.summary.total_guests}</div>
                        <div class="label">Total Guests</div>
                    </div>
                    <div class="report-summary-card">
                        <div class="value">${report.summary.total_reservations}</div>
                        <div class="label">Total Reservations</div>
                    </div>
                    <div class="report-summary-card">
                        <div class="value">${report.summary.avg_reservations_per_guest}</div>
                        <div class="label">Avg Bookings/Guest</div>
                    </div>
                    <div class="report-summary-card">
                        <div class="value">${report.summary.avg_nights_per_guest}</div>
                        <div class="label">Avg Nights/Guest</div>
                    </div>
                </div>
                
                <h4>Top Guests</h4>
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Guest Name</th>
                            <th>Reservations</th>
                            <th>Total Nights</th>
                            <th>First Visit</th>
                            <th>Last Visit</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${report.top_guests.map(item => `
                            <tr>
                                <td>${item.guest_name}</td>
                                <td class="number">${item.reservation_count}</td>
                                <td class="number">${item.total_nights}</td>
                                <td>${formatDate(item.first_visit)}</td>
                                <td>${formatDate(item.last_visit)}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            `;
        }

        function exportReport() {
            const reportContent = document.getElementById('reportContent').innerHTML;
            const reportTitle = document.getElementById('reportTitle').textContent;
            
            // Create a temporary element to hold the report
            const tempElement = document.createElement('div');
            tempElement.innerHTML = `
                <html>
                <head>
                    <title>${reportTitle}</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; }
                        h1, h2, h3, h4 { color: #333; }
                        table { border-collapse: collapse; width: 100%; margin-bottom: 20px; }
                        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                        th { background-color: #f2f2f2; }
                        .report-summary-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 20px; }
                        .report-summary-card { border: 1px solid #ddd; padding: 15px; text-align: center; }
                        .value { font-size: 24px; font-weight: bold; color: #2563eb; }
                        .label { font-size: 14px; color: #666; }
                        .number { text-align: right; }
                        .positive { color: green; }
                        .negative { color: red; }
                        .warning { color: orange; }
                    </style>
                </head>
                <body>
                    <h1>${reportTitle}</h1>
                    ${reportContent}
                    <p style="margin-top: 30px; color: #666; font-size: 12px;">
                        Generated on: ${new Date().toLocaleString()}<br>
                        Generated by: ${userName}
                    </p>
                </body>
                </html>
            `;
            
            // Create a blob and download
            const blob = new Blob([tempElement.innerHTML], { type: 'text/html' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `${reportTitle.replace(/[^a-z0-9]/gi, '_').toLowerCase()}.html`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
            
            showNotification('Report exported successfully!', 'success');
        }

        function printReport() {
            const reportContent = document.getElementById('reportContent').innerHTML;
            const reportTitle = document.getElementById('reportTitle').textContent;
            
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <html>
                <head>
                    <title>${reportTitle}</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; }
                        h1, h2, h3, h4 { color: #333; }
                        table { border-collapse: collapse; width: 100%; margin-bottom: 20px; }
                        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                        th { background-color: #f2f2f2; }
                        .report-summary-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 20px; }
                        .report-summary-card { border: 1px solid #ddd; padding: 15px; text-align: center; }
                        .value { font-size: 24px; font-weight: bold; color: #2563eb; }
                        .label { font-size: 14px; color: #666; }
                        .number { text-align: right; }
                        @media print {
                            .no-print { display: none; }
                        }
                    </style>
                </head>
                <body>
                    <h1>${reportTitle}</h1>
                    ${reportContent}
                    <p style="margin-top: 30px; color: #666; font-size: 12px;">
                        Generated on: ${new Date().toLocaleString()}<br>
                        Generated by: ${userName}
                    </p>
                </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.focus();
            setTimeout(() => {
                printWindow.print();
                printWindow.close();
            }, 250);
        }

        // Setup auto-refresh
        function setupAutoRefresh() {
            const intervalSelect = document.getElementById('autoRefreshInterval');
            if (intervalSelect) {
                // Load saved interval
                const savedInterval = localStorage.getItem('autoRefreshInterval') || '0';
                intervalSelect.value = savedInterval;
                
                // Start interval if not disabled
                if (savedInterval !== '0') {
                    startAutoRefresh(parseInt(savedInterval));
                }
                
                // Add change listener
                intervalSelect.addEventListener('change', function() {
                    const interval = parseInt(this.value);
                    localStorage.setItem('autoRefreshInterval', interval);
                    
                    // Stop existing interval
                    if (refreshInterval) {
                        clearInterval(refreshInterval);
                        refreshInterval = null;
                    }
                    
                    // Start new interval if not disabled
                    if (interval > 0) {
                        startAutoRefresh(interval);
                        showNotification(`Auto-refresh set to ${interval/1000} seconds`, 'success');
                    } else {
                        showNotification('Auto-refresh disabled', 'info');
                    }
                });
            }
        }

        function startAutoRefresh(interval) {
            refreshInterval = setInterval(() => {
                if (currentTab === 'dashboard') {
                    loadDashboardStats();
                    loadActivityLog();
                }
            }, interval);
        }

        // Load notifications
        async function loadNotifications() {
            try {
                const response = await fetch('php/get_activity_log.php');
                const result = await response.json();
                
                const notificationsList = document.getElementById('notificationsList');
                if (!notificationsList) return;
                
                if (result.success && result.activities.length > 0) {
                    notificationsList.innerHTML = '';
                    
                    result.activities.slice(0, 10).forEach(activity => {
                        const notificationItem = document.createElement('div');
                        notificationItem.className = 'activity-item';
                        notificationItem.innerHTML = `
                            <div class="activity-icon" style="background: var(--${activity.color});">
                                <i class="fas fa-${activity.icon}"></i>
                            </div>
                            <div class="activity-content">
                                <p>${escapeHtml(activity.description)}</p>
                                <small class="text-muted">${activity.time_ago}</small>
                            </div>
                        `;
                        notificationsList.appendChild(notificationItem);
                    });
                } else {
                    notificationsList.innerHTML = `
                        <div class="text-center text-muted">
                            <i class="fas fa-bell-slash fa-2x mb-2"></i>
                            <p>No notifications</p>
                        </div>
                    `;
                }
            } catch (error) {
                console.error('Error loading notifications:', error);
                const notificationsList = document.getElementById('notificationsList');
                notificationsList.innerHTML = `
                    <div class="text-center text-error">
                        <i class="fas fa-exclamation-circle fa-2x mb-2"></i>
                        <p>Failed to load notifications</p>
                    </div>
                `;
            }
        }

        function markAllNotificationsAsRead() {
            showNotification('All notifications marked as read', 'success');
            updateNotificationBadge(0);
            closeModal('notificationsModal');
        }

        function updateNotificationBadge(count) {
            const badge = document.getElementById('notificationCount');
            if (badge) {
                if (count !== undefined) {
                    badge.textContent = count;
                    badge.style.display = count > 0 ? 'flex' : 'none';
                } else {
                    // Simulate notification count based on recent activities
                    const randomCount = Math.floor(Math.random() * 5);
                    badge.textContent = randomCount;
                    badge.style.display = randomCount > 0 ? 'flex' : 'none';
                }
            }
        }

        function saveSystemConfig() {
            const autoRefresh = document.getElementById('autoRefreshInterval').value;
            const notifications = document.getElementById('enableNotifications').checked;
            
            localStorage.setItem('autoRefreshInterval', autoRefresh);
            localStorage.setItem('enableNotifications', notifications);
            
            // Update auto-refresh
            if (refreshInterval) {
                clearInterval(refreshInterval);
                refreshInterval = null;
            }
            
            if (autoRefresh !== '0') {
                startAutoRefresh(parseInt(autoRefresh));
            }
            
            showNotification('System configuration saved!', 'success');
        }

        // Utility functions
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function formatDate(dateString) {
            if (!dateString) return 'N/A';
            const date = new Date(dateString);
            return date.toLocaleDateString();
        }

        function formatDateTime(dateTimeString) {
            if (!dateTimeString) return 'N/A';
            const date = new Date(dateTimeString);
            return date.toLocaleString();
        }
    </script>
</body>
</html>