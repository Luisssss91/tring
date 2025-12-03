// Global variables
let currentTab = 'dashboard';
let userRole = '';
let userName = '';

// Initialize dashboard when page loads
document.addEventListener('DOMContentLoaded', function() {
    console.log('Dashboard initialized');
    
    // Update current time
    updateCurrentTime();
    setInterval(updateCurrentTime, 1000);
    
    // Load initial data
    loadInitialData();
    
    // Set up modal close handlers
    setupModalHandlers();
    
    // Set up form submissions
    setupFormSubmissions();
    
    // Setup auto-refresh
    setupAutoRefresh();
    
    // Load hotel settings
    loadHotelSettings();
    
    // Check system status
    checkSystemStatus();
});

// ============ DASHBOARD FUNCTIONS ============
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

async function loadDashboardStats() {
    try {
        const response = await fetch('php/get_dashboard_stats.php');
        const result = await response.json();
        
        if (result.success) {
            const stats = result.stats;
            
            // Update stat cards
            updateElement('totalRooms', stats.total_rooms);
            updateElement('availableRooms', stats.available_rooms);
            updateElement('occupiedRooms', stats.occupied_rooms);
            updateElement('reservedRooms', stats.reserved_rooms);
            updateElement('occupancyRate', `${stats.occupancy_rate}%`);
            updateElement('todayRevenue', `$${parseFloat(stats.today_revenue || 0).toFixed(2)}`);
            updateElement('todayReservations', stats.today_reservations);
            updateElement('todayCheckins', stats.today_checkins);
            updateElement('todayCheckouts', stats.today_checkouts);
            updateElement('lowStockItems', stats.low_stock_items);
            
            // Update room type chart
            if (result.room_types && result.room_types.length > 0) {
                updateRoomTypeChart(result.room_types);
            }
            
            // Update recent reservations
            if (result.recent_reservations) {
                updateRecentReservations(result.recent_reservations);
            }
        }
    } catch (error) {
        console.error('Error loading dashboard stats:', error);
        showNotification('Error loading dashboard statistics', 'error');
    }
}

function updateElement(id, value) {
    const element = document.getElementById(id);
    if (element) {
        element.textContent = value;
    }
}

function updateRoomTypeChart(roomTypes) {
    const chartContainer = document.getElementById('roomTypeChart');
    if (!chartContainer) return;
    
    let chartHTML = '<div class="chart-bars">';
    roomTypes.forEach(type => {
        const percentage = type.percentage || ((type.count / roomTypes.reduce((sum, t) => sum + t.count, 0)) * 100).toFixed(1);
        chartHTML += `
            <div class="chart-bar-container">
                <div class="chart-bar-label">${escapeHtml(type.type)}</div>
                <div class="chart-bar">
                    <div class="chart-bar-fill" style="width: ${percentage}%; background: ${getChartColor(type.type)};">
                        <span class="chart-bar-value">${type.count} rooms (${percentage}%)</span>
                    </div>
                </div>
            </div>
        `;
    });
    chartHTML += '</div>';
    
    chartContainer.innerHTML = chartHTML;
}

function getChartColor(roomType) {
    const colors = {
        'Standard': 'var(--primary)',
        'Deluxe': 'var(--success)',
        'Suite': 'var(--warning)',
        'Executive': 'var(--accent)',
        'Luxury': 'var(--error)',
        'Family': 'var(--info)'
    };
    return colors[roomType] || 'var(--secondary)';
}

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
                    <div class="activity-icon" style="background: var(--${activity.color || 'primary'});">
                        <i class="fas fa-${activity.icon || 'info-circle'}"></i>
                    </div>
                    <div class="activity-content">
                        <p>${escapeHtml(activity.description)}</p>
                        <small class="text-muted">${activity.time_ago}</small>
                    </div>
                `;
                activityList.appendChild(activityItem);
            });
        }
    } catch (error) {
        console.error('Error loading activity log:', error);
    }
}

// ============ ROOM MANAGEMENT FUNCTIONS ============
async function loadRooms() {
    try {
        const response = await fetch('php/fetch_rooms.php');
        const rooms = await response.json();
        
        const tbody = document.getElementById('roomsTableBody');
        if (!tbody) return;
        
        tbody.innerHTML = '';
        
        if (rooms.error) {
            tbody.innerHTML = `<tr><td colspan="6" class="text-center text-error">${rooms.error}</td></tr>`;
            return;
        }
        
        rooms.forEach(room => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${escapeHtml(room.room_number)}</td>
                <td>${escapeHtml(room.type)}</td>
                <td>$${parseFloat(room.amount || 0).toFixed(2)}</td>
                <td><span class="status-badge status-${room.status.toLowerCase()}">${room.status}</span></td>
                <td>${formatDate(room.created_at)}</td>
                ${isAdmin() ? `
                <td>
                    <div class="action-buttons">
                        <button class="btn btn-warning btn-sm" onclick="openEditRoomModal('${room.room_id}')">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-danger btn-sm" onclick="deleteRoom('${room.room_id}')">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
                ` : ''}
            `;
            tbody.appendChild(row);
        });
    } catch (error) {
        console.error('Error loading rooms:', error);
        showNotification('Error loading rooms: ' + error.message, 'error');
    }
}

async function submitAddRoom() {
    const form = document.getElementById('addRoomForm');
    const formData = new FormData(form);
    
    try {
        const submitButton = document.querySelector('#addRoomModal .btn-primary');
        const originalText = submitButton.innerHTML;
        submitButton.innerHTML = '<span class="loading-spinner"></span> Adding...';
        submitButton.disabled = true;
        
        const response = await fetch('php/add_room.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Room added successfully!', 'success');
            closeModal('addRoomModal');
            form.reset();
            loadRooms();
            loadDashboardStats();
        } else {
            showNotification('Error: ' + result.message, 'error');
        }
        
        submitButton.innerHTML = originalText;
        submitButton.disabled = false;
    } catch (error) {
        console.error('Add room error:', error);
        showNotification('Error adding room: ' + error.message, 'error');
        const submitButton = document.querySelector('#addRoomModal .btn-primary');
        submitButton.innerHTML = 'Add Room';
        submitButton.disabled = false;
    }
}

async function submitEditRoom() {
    const form = document.getElementById('editRoomForm');
    const formData = new FormData(form);
    
    try {
        const submitButton = document.querySelector('#editRoomModal .btn-primary');
        const originalText = submitButton.innerHTML;
        submitButton.innerHTML = '<span class="loading-spinner"></span> Updating...';
        submitButton.disabled = true;
        
        const response = await fetch('php/update_room.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Room updated successfully!', 'success');
            closeModal('editRoomModal');
            loadRooms();
            loadDashboardStats();
        } else {
            showNotification('Error: ' + result.message, 'error');
        }
        
        submitButton.innerHTML = originalText;
        submitButton.disabled = false;
    } catch (error) {
        console.error('Edit room error:', error);
        showNotification('Error updating room: ' + error.message, 'error');
        const submitButton = document.querySelector('#editRoomModal .btn-primary');
        submitButton.innerHTML = 'Update Room';
        submitButton.disabled = false;
    }
}

async function deleteRoom(roomId) {
    if (!confirm('Are you sure you want to delete this room?')) return;
    
    try {
        const formData = new FormData();
        formData.append('room_id', roomId);
        
        const response = await fetch('php/delete_room.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Room deleted successfully!', 'success');
            loadRooms();
            loadDashboardStats();
        } else {
            showNotification('Error: ' + result.message, 'error');
        }
    } catch (error) {
        console.error('Error deleting room:', error);
        showNotification('Error deleting room', 'error');
    }
}

// ============ RESERVATION FUNCTIONS ============
async function loadReservations() {
    try {
        const response = await fetch('php/fetch_reservations.php');
        const reservations = await response.json();
        
        const tbody = document.getElementById('reservationsTableBody');
        if (!tbody) return;
        
        tbody.innerHTML = '';
        
        if (reservations.error) {
            tbody.innerHTML = `<tr><td colspan="7" class="text-center text-error">${reservations.error}</td></tr>`;
            return;
        }
        
        reservations.forEach(reservation => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${reservation.reservation_id}</td>
                <td>${escapeHtml(reservation.guest_name)}</td>
                <td>${escapeHtml(reservation.room_number)}</td>
                <td>${formatDate(reservation.check_in)}</td>
                <td>${formatDate(reservation.check_out)}</td>
                <td><span class="status-badge status-${reservation.status.toLowerCase()}">${reservation.status}</span></td>
                <td>
                    <div class="action-buttons">
                        <button class="btn btn-warning btn-sm" onclick="cancelReservation(${reservation.reservation_id})">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                        <button class="btn btn-info btn-sm" onclick="viewReservationDetails(${reservation.reservation_id})">
                            <i class="fas fa-eye"></i> View
                        </button>
                    </div>
                </td>
            `;
            tbody.appendChild(row);
        });
    } catch (error) {
        console.error('Error loading reservations:', error);
        showNotification('Error loading reservations: ' + error.message, 'error');
    }
}

async function loadAvailableRoomsForReservation() {
    try {
        const response = await fetch('php/fetch_rooms.php');
        const rooms = await response.json();
        
        const select = document.getElementById('availableRoomsSelect');
        if (select) {
            select.innerHTML = '<option value="">Select a room...</option>';
            
            if (rooms.error) {
                const option = document.createElement('option');
                option.value = '';
                option.textContent = 'Error loading rooms';
                option.disabled = true;
                select.appendChild(option);
                return;
            }
            
            rooms.forEach(room => {
                if (room.status === 'Available') {
                    const option = document.createElement('option');
                    option.value = room.room_number;
                    option.textContent = `${room.room_number} - ${room.type} ($${parseFloat(room.amount || 0).toFixed(2)}/night)`;
                    select.appendChild(option);
                }
            });
            
            if (select.options.length === 1) {
                const option = document.createElement('option');
                option.value = '';
                option.textContent = 'No available rooms';
                option.disabled = true;
                select.appendChild(option);
            }
        }
    } catch (error) {
        console.error('Error loading available rooms:', error);
        showNotification('Error loading available rooms: ' + error.message, 'error');
    }
}

async function submitQuickReservation() {
    const form = document.getElementById('quickReservationForm');
    const formData = new FormData(form);
    
    try {
        const submitButton = document.querySelector('#quickReservationModal .btn-primary');
        const originalText = submitButton.innerHTML;
        submitButton.innerHTML = '<span class="loading-spinner"></span> Creating...';
        submitButton.disabled = true;
        
        const response = await fetch('php/reserve_room.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Reservation created successfully!', 'success');
            closeModal('quickReservationModal');
            form.reset();
            loadReservations();
            loadRooms();
            loadDashboardStats();
        } else {
            showNotification('Error: ' + result.message, 'error');
        }
        
        submitButton.innerHTML = originalText;
        submitButton.disabled = false;
    } catch (error) {
        console.error('Reservation error:', error);
        showNotification('Error creating reservation: ' + error.message, 'error');
        const submitButton = document.querySelector('#quickReservationModal .btn-primary');
        submitButton.innerHTML = 'Create Reservation';
        submitButton.disabled = false;
    }
}

async function cancelReservation(reservationId) {
    if (!confirm('Are you sure you want to cancel this reservation?')) return;
    
    try {
        const formData = new FormData();
        formData.append('reservation_id', reservationId);
        
        const response = await fetch('php/cancel_reservation.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Reservation cancelled successfully!', 'success');
            loadReservations();
            loadRooms();
            loadDashboardStats();
        } else {
            showNotification('Error: ' + result.message, 'error');
        }
    } catch (error) {
        console.error('Error cancelling reservation:', error);
        showNotification('Error cancelling reservation', 'error');
    }
}

function viewReservationDetails(reservationId) {
    showNotification(`Viewing reservation ${reservationId} details`, 'info');
    // Implement detailed view modal
}

// ============ INVENTORY FUNCTIONS ============
async function loadInventory() {
    try {
        const response = await fetch('php/fetch_inventory.php');
        const inventory = await response.json();
        
        const tbody = document.getElementById('inventoryTableBody');
        if (!tbody) return;
        
        tbody.innerHTML = '';
        
        if (inventory.error) {
            tbody.innerHTML = `<tr><td colspan="6" class="text-center text-error">${inventory.error}</td></tr>`;
            return;
        }
        
        inventory.forEach(item => {
            let stockClass = 'stock-good';
            if (item.stock < 5) stockClass = 'stock-low';
            else if (item.stock < 10) stockClass = 'stock-medium';
            
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${escapeHtml(item.item_name)}</td>
                <td>${escapeHtml(item.category)}</td>
                <td class="${stockClass}">${item.stock}</td>
                <td><span class="status-badge ${stockClass}">${getStockStatus(item.stock)}</span></td>
                <td>${formatDate(item.created_at)}</td>
                <td>
                    <div class="action-buttons">
                        <button class="btn btn-warning btn-sm" onclick="openEditInventoryModal('${item.item_id}')">
                            <i class="fas fa-edit"></i>
                        </button>
                        ${isAdmin() ? `
                        <button class="btn btn-danger btn-sm" onclick="deleteInventoryItem('${item.item_id}')">
                            <i class="fas fa-trash"></i>
                        </button>
                        ` : ''}
                    </div>
                </td>
            `;
            tbody.appendChild(row);
        });
    } catch (error) {
        console.error('Error loading inventory:', error);
        showNotification('Error loading inventory: ' + error.message, 'error');
    }
}

function getStockStatus(stock) {
    if (stock < 5) return 'Low Stock';
    if (stock < 10) return 'Medium Stock';
    return 'Good Stock';
}

async function submitAddItem() {
    const form = document.getElementById('addItemForm');
    const formData = new FormData(form);
    
    try {
        const submitButton = document.querySelector('#addItemModal .btn-primary');
        const originalText = submitButton.innerHTML;
        submitButton.innerHTML = '<span class="loading-spinner"></span> Adding...';
        submitButton.disabled = true;
        
        const response = await fetch('php/add_inventory.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Item added successfully!', 'success');
            closeModal('addItemModal');
            form.reset();
            loadInventory();
        } else {
            showNotification('Error: ' + result.message, 'error');
        }
        
        submitButton.innerHTML = originalText;
        submitButton.disabled = false;
    } catch (error) {
        console.error('Add item error:', error);
        showNotification('Error adding item: ' + error.message, 'error');
        const submitButton = document.querySelector('#addItemModal .btn-primary');
        submitButton.innerHTML = 'Add Item';
        submitButton.disabled = false;
    }
}

async function submitEditInventory() {
    const form = document.getElementById('editInventoryForm');
    const formData = new FormData(form);
    
    try {
        const submitButton = document.querySelector('#editInventoryModal .btn-primary');
        const originalText = submitButton.innerHTML;
        submitButton.innerHTML = '<span class="loading-spinner"></span> Updating...';
        submitButton.disabled = true;
        
        const response = await fetch('php/update_inventory.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Item updated successfully!', 'success');
            closeModal('editInventoryModal');
            loadInventory();
        } else {
            showNotification('Error: ' + result.message, 'error');
        }
        
        submitButton.innerHTML = originalText;
        submitButton.disabled = false;
    } catch (error) {
        console.error('Edit inventory error:', error);
        showNotification('Error updating item: ' + error.message, 'error');
        const submitButton = document.querySelector('#editInventoryModal .btn-primary');
        submitButton.innerHTML = 'Update Item';
        submitButton.disabled = false;
    }
}

async function deleteInventoryItem(itemId) {
    if (!confirm('Are you sure you want to delete this item?')) return;
    
    try {
        const formData = new FormData();
        formData.append('item_id', itemId);
        
        const response = await fetch('php/delete_inventory.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Item deleted successfully!', 'success');
            loadInventory();
        } else {
            showNotification('Error: ' + result.message, 'error');
        }
    } catch (error) {
        console.error('Error deleting item:', error);
        showNotification('Error deleting item', 'error');
    }
}

// ============ ANALYTICS & REPORT FUNCTIONS ============
async function generateRevenueReport() {
    const startDate = document.getElementById('reportStartDate')?.value || getFirstDayOfMonth();
    const endDate = document.getElementById('reportEndDate')?.value || getToday();
    
    try {
        showNotification('Generating revenue report...', 'info');
        
        const response = await fetch('php/generate_revenue_report.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ start_date: startDate, end_date: endDate })
        });
        
        const result = await response.json();
        
        if (result.success) {
            displayReport('Revenue Report', result.report);
            showNotification('Revenue report generated successfully!', 'success');
        } else {
            showNotification('Error: ' + result.message, 'error');
        }
    } catch (error) {
        console.error('Error generating revenue report:', error);
        showNotification('Error generating revenue report', 'error');
    }
}

async function generateOccupancyReport() {
    const startDate = document.getElementById('reportStartDate')?.value || getFirstDayOfMonth();
    const endDate = document.getElementById('reportEndDate')?.value || getToday();
    
    try {
        showNotification('Generating occupancy report...', 'info');
        
        const response = await fetch('php/generate_occupancy_report.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ start_date: startDate, end_date: endDate })
        });
        
        const result = await response.json();
        
        if (result.success) {
            displayReport('Occupancy Report', result.report);
            showNotification('Occupancy report generated successfully!', 'success');
        } else {
            showNotification('Error: ' + result.message, 'error');
        }
    } catch (error) {
        console.error('Error generating occupancy report:', error);
        showNotification('Error generating occupancy report', 'error');
    }
}

async function generateGuestReport() {
    const startDate = document.getElementById('reportStartDate')?.value || getFirstDayOfMonth();
    const endDate = document.getElementById('reportEndDate')?.value || getToday();
    
    try {
        showNotification('Generating guest report...', 'info');
        
        const response = await fetch('php/generate_guest_report.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ start_date: startDate, end_date: endDate })
        });
        
        const result = await response.json();
        
        if (result.success) {
            displayReport('Guest Report', result.report);
            showNotification('Guest report generated successfully!', 'success');
        } else {
            showNotification('Error: ' + result.message, 'error');
        }
    } catch (error) {
        console.error('Error generating guest report:', error);
        showNotification('Error generating guest report', 'error');
    }
}

function displayReport(title, report) {
    const reportResults = document.getElementById('reportResults');
    if (!reportResults) return;
    
    let html = `
        <div class="card">
            <div class="card-header">
                <h4>${title}</h4>
                <small>${report.period?.start_date} to ${report.period?.end_date}</small>
            </div>
            <div class="card-body">
    `;
    
    if (report.summary) {
        html += `<div class="report-summary-grid">`;
        Object.entries(report.summary).forEach(([key, value]) => {
            if (typeof value === 'number') {
                html += `
                    <div class="report-summary-card">
                        <div class="value">${formatNumber(value, key.includes('revenue') || key.includes('price') || key.includes('amount'))}</div>
                        <div class="label">${formatLabel(key)}</div>
                    </div>
                `;
            }
        });
        html += `</div>`;
    }
    
    // Add specific report content based on report type
    if (report.monthly_data) {
        html += `<h5 class="mt-3">Monthly Breakdown</h5><table class="report-table">`;
        // Add table headers and rows
        html += `</table>`;
    }
    
    html += `
            </div>
            <div class="card-footer">
                <button class="btn btn-primary" onclick="exportReport('${title}', '${JSON.stringify(report).replace(/'/g, "\\'")}')">
                    <i class="fas fa-download"></i> Export Report
                </button>
                <button class="btn btn-secondary" onclick="printReport('${title}', '${JSON.stringify(report).replace(/'/g, "\\'")}')">
                    <i class="fas fa-print"></i> Print
                </button>
            </div>
        </div>
    `;
    
    reportResults.innerHTML = html;
}

function formatNumber(value, isCurrency = false) {
    if (isCurrency) {
        return '$' + parseFloat(value).toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
    }
    return parseFloat(value).toLocaleString();
}

function formatLabel(key) {
    return key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
}

// ============ SETTINGS FUNCTIONS ============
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

async function saveHotelSettings() {
    const form = document.getElementById('hotelSettingsForm');
    const formData = new FormData(form);
    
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

function saveSystemConfig() {
    const autoRefresh = document.getElementById('autoRefreshInterval')?.value || '0';
    const notifications = document.getElementById('enableNotifications')?.checked || false;
    
    localStorage.setItem('autoRefreshInterval', autoRefresh);
    localStorage.setItem('enableNotifications', notifications);
    
    showNotification('System configuration saved!', 'success');
}

// ============ MODAL FUNCTIONS ============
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
    
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeAllModals();
        }
    });
}

function setupFormSubmissions() {
    const forms = ['hotelSettingsForm', 'quickReservationForm', 'addRoomForm', 'addItemForm', 'editRoomForm', 'editInventoryForm'];
    forms.forEach(formId => {
        const form = document.getElementById(formId);
        if (form) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                const submitFunction = window[`submit${formId.charAt(0).toUpperCase() + formId.slice(1).replace('Form', '')}`];
                if (submitFunction && typeof submitFunction === 'function') {
                    submitFunction();
                }
            });
        }
    });
}

function openQuickReservationModal() {
    const modal = document.getElementById('quickReservationModal');
    modal.style.display = 'block';
    loadAvailableRoomsForReservation();
    
    // Set default dates
    const now = new Date();
    const checkIn = new Date(now.getTime() + 60 * 60 * 1000);
    const checkOut = new Date(now.getTime() + 25 * 60 * 60 * 1000);
    
    const checkInInput = modal.querySelector('input[name="check_in"]');
    const checkOutInput = modal.querySelector('input[name="check_out"]');
    
    if (checkInInput) checkInInput.value = checkIn.toISOString().slice(0, 16);
    if (checkOutInput) checkOutInput.value = checkOut.toISOString().slice(0, 16);
}

function openAddRoomModal() {
    const modal = document.getElementById('addRoomModal');
    modal.style.display = 'block';
    const form = document.getElementById('addRoomForm');
    if (form) form.reset();
}

function openAddItemModal() {
    const modal = document.getElementById('addItemModal');
    modal.style.display = 'block';
    const form = document.getElementById('addItemForm');
    if (form) form.reset();
}

async function openEditRoomModal(roomId) {
    try {
        const response = await fetch(`php/fetch_rooms.php?room_id=${roomId}`);
        const room = await response.json();
        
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
    } catch (error) {
        console.error('Error fetching room data:', error);
        showNotification('Error loading room data', 'error');
    }
}

async function openEditInventoryModal(itemId) {
    try {
        const response = await fetch(`php/fetch_inventory.php?item_id=${itemId}`);
        const item = await response.json();
        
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
    } catch (error) {
        console.error('Error fetching item data:', error);
        showNotification('Error loading item data', 'error');
    }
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

// ============ TAB MANAGEMENT ============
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
    const clickedItem = event?.target?.closest('.nav-item');
    if (clickedItem) {
        clickedItem.classList.add('active');
    }
    
    // Load tab-specific data
    setTimeout(() => {
        loadTabData(tabName);
    }, 100);
}

function loadTabData(tabName) {
    switch(tabName) {
        case 'dashboard':
            loadDashboardStats();
            loadActivityLog();
            break;
        case 'rooms':
            loadRooms();
            break;
        case 'reservations':
            loadReservations();
            loadAvailableRoomsForReservation();
            break;
        case 'inventory':
            loadInventory();
            break;
        case 'reports':
            // Load default report data
            break;
        case 'settings':
            loadHotelSettings();
            break;
    }
}

async function loadInitialData() {
    try {
        // Load user info
        userRole = document.body.getAttribute('data-user-role') || 'staff';
        userName = document.body.getAttribute('data-user-name') || 'User';
        
        // Load current tab data
        loadTabData(currentTab);
    } catch (error) {
        console.error('Error loading initial data:', error);
    }
}

// ============ UTILITY FUNCTIONS ============
function setupAutoRefresh() {
    const intervalSelect = document.getElementById('autoRefreshInterval');
    if (intervalSelect) {
        const savedInterval = localStorage.getItem('autoRefreshInterval') || '30000';
        intervalSelect.value = savedInterval;
        
        if (savedInterval !== '0') {
            setInterval(() => {
                if (currentTab === 'dashboard') {
                    loadDashboardStats();
                }
            }, parseInt(savedInterval));
        }
        
        intervalSelect.addEventListener('change', function() {
            localStorage.setItem('autoRefreshInterval', this.value);
        });
    }
}

function checkSystemStatus() {
    // Simulate system status check
    setTimeout(() => {
        updateSystemStatus('online', 'Database');
        updateSystemStatus('online', 'API');
        updateSystemStatus('online', 'Security');
        updateSystemStatus('online', 'Auto Refresh');
    }, 1000);
}

function updateSystemStatus(status, system) {
    const statusMap = {
        'Database': { element: 'dbStatus', icon: 'dbStatusIcon' },
        'API': { element: 'apiStatus', icon: 'apiStatusIcon' },
        'Security': { element: 'securityStatus', icon: 'securityStatusIcon' },
        'Auto Refresh': { element: 'autoRefreshStatus', icon: 'autoRefreshStatusIcon' }
    };
    
    const config = statusMap[system];
    if (!config) return;
    
    const statusElement = document.getElementById(config.element);
    const iconElement = document.getElementById(config.icon);
    
    if (statusElement && iconElement) {
        if (status === 'online') {
            statusElement.textContent = 'Online';
            statusElement.className = 'status-badge status-available';
            iconElement.className = 'fas fa-check-circle status-icon online';
        } else {
            statusElement.textContent = 'Offline';
            statusElement.className = 'status-badge status-occupied';
            iconElement.className = 'fas fa-times-circle status-icon offline';
        }
    }
}

function showNotification(message, type = 'info', duration = 5000) {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.innerHTML = `
        <div class="notification-icon">
            <i class="fas fa-${getNotificationIcon(type)}"></i>
        </div>
        <div>${escapeHtml(message)}</div>
        <button onclick="this.parentElement.remove()" style="background: none; border: none; color: inherit; cursor: pointer; margin-left: 10px;">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    document.body.appendChild(notification);
    
    // Animate in
    setTimeout(() => notification.classList.add('show'), 100);
    
    // Auto remove after duration
    if (duration > 0) {
        setTimeout(() => {
            if (notification.parentElement) {
                notification.classList.remove('show');
                setTimeout(() => notification.remove(), 300);
            }
        }, duration);
    }
}

function getNotificationIcon(type) {
    switch(type) {
        case 'success': return 'check-circle';
        case 'error': return 'exclamation-circle';
        case 'warning': return 'exclamation-triangle';
        default: return 'info-circle';
    }
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatDate(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}

function formatDateTime(dateTimeString) {
    if (!dateTimeString) return 'N/A';
    const date = new Date(dateTimeString);
    return date.toLocaleString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function isAdmin() {
    return userRole === 'admin';
}

function searchTable(tableId, searchTerm) {
    const tbody = document.getElementById(tableId + 'Body');
    if (!tbody) return;
    
    const rows = tbody.getElementsByTagName('tr');
    const searchLower = searchTerm.toLowerCase();
    
    for (let row of rows) {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchLower) ? '' : 'none';
    }
}

function filterRooms() {
    const statusFilter = document.getElementById('filterStatus').value;
    const tbody = document.getElementById('roomsTableBody');
    if (!tbody) return;
    
    const rows = tbody.getElementsByTagName('tr');
    
    for (let row of rows) {
        if (row.style.display === 'none') continue;
        
        const statusCell = row.cells[3];
        if (statusCell) {
            const status = statusCell.textContent.trim();
            const matchesFilter = !statusFilter || status === statusFilter;
            row.style.display = matchesFilter ? '' : 'none';
        }
    }
}

function filterInventory() {
    const categoryFilter = document.getElementById('filterCategory').value;
    const tbody = document.getElementById('inventoryTableBody');
    if (!tbody) return;
    
    const rows = tbody.getElementsByTagName('tr');
    
    for (let row of rows) {
        if (row.style.display === 'none') continue;
        
        const categoryCell = row.cells[1];
        if (categoryCell) {
            const category = categoryCell.textContent.trim();
            const matchesFilter = !categoryFilter || category === categoryFilter;
            row.style.display = matchesFilter ? '' : 'none';
        }
    }
}

function handleGlobalSearch(searchTerm) {
    if (searchTerm.length < 2) {
        // Reset all tables when search is cleared
        document.querySelectorAll('tbody').forEach(tbody => {
            const rows = tbody.getElementsByTagName('tr');
            for (let row of rows) {
                row.style.display = '';
            }
        });
        return;
    }
    
    const searchLower = searchTerm.toLowerCase();
    
    // Search across all visible tables
    document.querySelectorAll('tbody').forEach(tbody => {
        const rows = tbody.getElementsByTagName('tr');
        for (let row of rows) {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(searchLower) ? '' : 'none';
        }
    });
}

// Helper date functions
function getFirstDayOfMonth() {
    const date = new Date();
    return new Date(date.getFullYear(), date.getMonth(), 1).toISOString().split('T')[0];
}

function getToday() {
    return new Date().toISOString().split('T')[0];
}

// Initialize global search with debounce
const globalSearch = document.getElementById('globalSearch');
if (globalSearch) {
    globalSearch.addEventListener('input', debounce(function(e) {
        handleGlobalSearch(e.target.value);
    }, 300));
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl+K to focus search
    if (e.ctrlKey && e.key === 'k') {
        e.preventDefault();
        const searchBar = document.getElementById('globalSearch');
        if (searchBar) searchBar.focus();
    }
});