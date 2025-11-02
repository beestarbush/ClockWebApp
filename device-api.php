<?php
/**
 * ClockApp Device Management API
 * 
 * REST API endpoints for device management and monitoring.
 * This is separate from the main media sync server.
 */

// Configuration
define('DEVICES_BASE_DIR', __DIR__ . '/devices');

// Ensure devices directory exists
if (!file_exists(DEVICES_BASE_DIR)) {
    mkdir(DEVICES_BASE_DIR, 0755, true);
}

define('DEVICES_FILE', DEVICES_BASE_DIR . '/devices.json');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Include shared device functions
require_once __DIR__ . '/device-functions.php';

// CORS headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Device-ID');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Parse request
$method = $_SERVER['REQUEST_METHOD'];
$requestUri = $_SERVER['REQUEST_URI'];
$path = parse_url($requestUri, PHP_URL_PATH);

// Get query parameter 'path' if exists
$queryPath = $_GET['path'] ?? null;
if ($queryPath) {
    $path = $queryPath;
}

// Detect base directory from SCRIPT_NAME
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$baseDir = dirname($scriptName);
if ($baseDir === '/' || $baseDir === '\\') {
    $baseDir = '';
}

// Remove base directory from path
if ($baseDir && strpos($path, $baseDir) === 0) {
    $path = substr($path, strlen($baseDir));
}

// Handle device-api.php in path
$path = preg_replace('#(/)?device-api\.php(/)?#', '/', $path);

// Ensure path starts with /
if ($path === '' || $path[0] !== '/') {
    $path = '/' . $path;
}

// Remove trailing slashes except for root
if ($path !== '/' && substr($path, -1) === '/') {
    $path = rtrim($path, '/');
}

// Router
if ($path === '/api/devices/register' && $method === 'POST') {
    registerDevice();
} elseif ($path === '/api/devices' && $method === 'GET') {
    listDevices();
} elseif (preg_match('#^/api/devices/(.+)$#', $path, $matches) && $method === 'GET') {
    getDevice($matches[1]);
} elseif (preg_match('#^/api/devices/update/(.+)$#', $path, $matches) && $method === 'PUT') {
    updateDevice($matches[1]);
} elseif (preg_match('#^/api/devices/(.+)$#', $path, $matches) && $method === 'DELETE') {
    deleteDevice($matches[1]);
} else {
    http_response_code(404);
    jsonResponse([
        'status' => 'error',
        'message' => 'Not found'
    ]);
}

// ============================================================================
// API Functions
// ============================================================================

/**
 * Register a new device (called during initial ClockApp setup)
 */
function registerDevice() {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $deviceId = $input['device_id'] ?? '';
    $name = $input['name'] ?? '';
    $softwareVersion = $input['software_version'] ?? '';
    $cpuTemperature = $input['cpu_temperature'] ?? 0.0;
    $uptimeSeconds = $input['uptime_seconds'] ?? 0;
    
    if (empty($deviceId)) {
        http_response_code(400);
        jsonResponse([
            'status' => 'error',
            'message' => 'Device ID is required'
        ]);
        return;
    }
    
    $devices = loadDevices();
    
    // Check if device already exists
    foreach ($devices as $device) {
        if ($device['device_id'] === $deviceId) {
            jsonResponse([
                'status' => 'success',
                'message' => 'Device already registered',
                'device' => $device
            ]);
            return;
        }
    }
    
    // Add new device
    $newDevice = [
        'device_id' => $deviceId,
        'name' => $name ?: $deviceId,
        'software_version' => $softwareVersion,
        'cpu_temperature' => $cpuTemperature,
        'uptime_seconds' => $uptimeSeconds,
        'registered_at' => date('c'),
        'last_seen' => date('c')
    ];
    
    $devices[] = $newDevice;
    saveDevices($devices);
    logMessage("Device registered: $deviceId");
    
    jsonResponse([
        'status' => 'success',
        'message' => 'Device registered successfully',
        'device' => $newDevice
    ]);
}

/**
 * List all devices
 */
function listDevices() {
    $devices = loadDevices();
    jsonResponse([
        'status' => 'success',
        'devices' => $devices
    ]);
}

/**
 * Get a specific device
 */
function getDevice($deviceId) {
    $devices = loadDevices();
    
    foreach ($devices as $device) {
        if ($device['device_id'] === $deviceId) {
            jsonResponse([
                'status' => 'success',
                'device' => $device
            ]);
            return;
        }
    }
    
    http_response_code(404);
    jsonResponse([
        'status' => 'error',
        'message' => 'Device not found'
    ]);
}

/**
 * Update device status
 */
function updateDevice($deviceId) {
    $input = json_decode(file_get_contents('php://input'), true);
    $devices = loadDevices();
    $found = false;
    
    foreach ($devices as &$device) {
        if ($device['device_id'] === $deviceId) {
            // Update fields if provided
            if (isset($input['name'])) {
                $device['name'] = $input['name'];
            }
            if (isset($input['software_version'])) {
                $device['software_version'] = $input['software_version'];
            }
            if (isset($input['cpu_temperature'])) {
                $device['cpu_temperature'] = $input['cpu_temperature'];
            }
            if (isset($input['uptime_seconds'])) {
                $device['uptime_seconds'] = $input['uptime_seconds'];
            }
            
            $device['last_seen'] = date('c');
            $found = true;
            break;
        }
    }
    
    if ($found) {
        saveDevices($devices);
        logMessage("Device updated: $deviceId");
        jsonResponse([
            'status' => 'success',
            'message' => 'Device updated successfully'
        ]);
    } else {
        http_response_code(404);
        jsonResponse([
            'status' => 'error',
            'message' => 'Device not found'
        ]);
    }
}

/**
 * Delete device
 */
function deleteDevice($deviceId) {
    $devices = loadDevices();
    $newDevices = [];
    $found = false;
    
    foreach ($devices as $device) {
        if ($device['device_id'] !== $deviceId) {
            $newDevices[] = $device;
        } else {
            $found = true;
        }
    }
    
    if ($found) {
        saveDevices($newDevices);
		deleteDeviceData($deviceId);
        logMessage("Device deleted: $deviceId");
        jsonResponse([
            'status' => 'success',
            'message' => 'Device deleted successfully'
        ]);
    } else {
        http_response_code(404);
        jsonResponse([
            'status' => 'error',
            'message' => 'Device not found'
        ]);
    }
}

// ============================================================================
// Helper Functions
// ============================================================================

/**
 * Send JSON response
 */
function jsonResponse($data) {
    header('Content-Type: application/json');
    echo json_encode($data);
}

/**
 * Log message with timestamp
 */
function logMessage($message) {
    $timestamp = date('Y-m-d H:i:s');
    error_log("[$timestamp] $message");
}
?>

