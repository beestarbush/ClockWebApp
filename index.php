<?php
/**
 * ClockApp Server Router
 * 
 * This file serves as a fallback router when .htaccess is not available.
 * Routes requests to the appropriate backend file.
 */

// Get the request path
$path = $_GET['path'] ?? $_SERVER['REQUEST_URI'];
$path = parse_url($path, PHP_URL_PATH);

// Detect base directory
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$baseDir = dirname($scriptName);
if ($baseDir === '/' || $baseDir === '\\') {
    $baseDir = '';
}

// Remove base directory from path
if ($baseDir && strpos($path, $baseDir) === 0) {
    $path = substr($path, strlen($baseDir));
}

// Remove index.php from path
$path = preg_replace('#(/)?index\.php(/)?#', '/', $path);

// Ensure path starts with /
if ($path === '' || $path[0] !== '/') {
    $path = '/' . $path;
}

// Route to appropriate handler
if (strpos($path, '/api/media/') === 0) {
    // Media API routes
    $_GET['path'] = $path;
    require_once __DIR__ . '/media-api.php';
} elseif (strpos($path, '/api/devices/') === 0) {
    // Device API routes (registration + management)
    $_GET['path'] = $path;
    require_once __DIR__ . '/device-api.php';
} elseif ($path === '/api/test') {
    // Test connection endpoint
    http_response_code(200);
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'success',
        'message' => 'Connection successful',
        'timestamp' => time(),
        'version' => '1.0'
    ]);
    exit;
} elseif ($path === '/' || $path === '') {
    // Root - show device management interface
    require_once __DIR__ . '/device-management.php';
} else {
    // Not found
    http_response_code(404);
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'error',
        'message' => 'Not found'
    ]);
}
?>

