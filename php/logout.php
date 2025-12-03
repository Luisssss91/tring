<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Clear all session variables
$_SESSION = array();

// Delete the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Redirect to login page with absolute path
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
$host = $_SERVER['HTTP_HOST'];
$base_url = $protocol . '://' . $host;

// Remove any query parameters from the current URL
$current_path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$current_dir = dirname($current_path);

// Construct the redirect URL
$redirect_url = $base_url . dirname($current_dir) . '/index.php';

// Clear any output buffers
while (ob_get_level()) {
    ob_end_clean();
}

// Redirect
header("Location: " . $redirect_url);
exit;
?>