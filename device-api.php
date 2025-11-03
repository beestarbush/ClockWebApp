<?php
/**
 * ClockApp Device Management API
 * REST API endpoints for device management and monitoring.
 */

// Configuration
define('DEVICES_BASE_DIR', __DIR__ . '/devices');

if (!file_exists(DEVICES_BASE_DIR)) {
    mkdir(DEVICES_BASE_DIR, 0755, true);
}

define('DEVICES_FILE', DEVICES_BASE_DIR . '/devices.json');

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/device-functions.php';

// CORS headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Device-ID');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Parse request path
$path = $_GET['path'] ?? parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$baseDir = dirname($scriptName);
if ($baseDir !== '/' && $baseDir !== '\\') {
    $path = preg_replace('#^' . preg_quote($baseDir, '#') . '#', '', $path);
}
$path = preg_replace('#(/)?device-api\.php(/)?#', '/', $path);
$path = '/' . trim($path, '/');

$method = $_SERVER['REQUEST_METHOD'];

// Route requests
if ($path === '/api/devices/register' && $method === 'POST') {
    registerDevice();
} elseif ($path === '/api/devices' && $method === 'GET') {
    jsonResponse(['status' => 'success', 'devices' => loadDevices()]);
} elseif (preg_match('#^/api/devices/update/(.+)$#', $path, $m) && $method === 'PUT') {
    updateDevice($m[1]);
} elseif (preg_match('#^/api/devices/(.+)$#', $path, $m) && $method === 'DELETE') {
    deleteDevice($m[1]);
} elseif (preg_match('#^/api/devices/(.+)$#', $path, $m) && $method === 'GET') {
    getDevice($m[1]);
} else {
    http_response_code(404);
    jsonResponse(['status' => 'error', 'message' => 'Not found']);
}

// ============================================================================
// API Functions
// ============================================================================

function registerDevice() {
    $input = json_decode(file_get_contents('php://input'), true);
    $deviceId = $input['device_id'] ?? '';
    
    if (empty($deviceId)) {
        http_response_code(400);
        jsonResponse(['status' => 'error', 'message' => 'Device ID is required']);
        return;
    }
    
    $devices = loadDevices();
    
    // Check if device exists
    foreach ($devices as $device) {
        if ($device['device_id'] === $deviceId) {
            jsonResponse(['status' => 'success', 'message' => 'Device already registered', 'device' => $device]);
            return;
        }
    }
    
    // Register new device
    $newDevice = [
        'device_id' => $deviceId,
        'name' => $input['name'] ?? $deviceId,
        'software_version' => $input['software_version'] ?? '',
        'cpu_temperature' => $input['cpu_temperature'] ?? 0.0,
        'uptime_seconds' => $input['uptime_seconds'] ?? 0,
        'registered_at' => date('c'),
        'last_seen' => date('c')
    ];
    
    $devices[] = $newDevice;
    saveDevices($devices);
    logMessage("Device registered: $deviceId");
    
    jsonResponse(['status' => 'success', 'message' => 'Device registered successfully', 'device' => $newDevice]);
}

function getDevice($deviceId) {
    foreach (loadDevices() as $device) {
        if ($device['device_id'] === $deviceId) {
            jsonResponse(['status' => 'success', 'device' => $device]);
            return;
        }
    }
    
    http_response_code(404);
    jsonResponse(['status' => 'error', 'message' => 'Device not found']);
}

function updateDevice($deviceId) {
    $input = json_decode(file_get_contents('php://input'), true);
    $devices = loadDevices();
    $found = false;
    
    foreach ($devices as &$device) {
        if ($device['device_id'] === $deviceId) {
            // Update provided fields
            foreach (['name', 'software_version', 'cpu_temperature', 'uptime_seconds'] as $field) {
                if (isset($input[$field])) {
                    $device[$field] = $input[$field];
                }
            }
            $device['last_seen'] = date('c');
            $found = true;
            break;
        }
    }
    
    if ($found) {
        saveDevices($devices);
        logMessage("Device updated: $deviceId");
        jsonResponse(['status' => 'success', 'message' => 'Device updated successfully']);
    } else {
        http_response_code(404);
        jsonResponse(['status' => 'error', 'message' => 'Device not found']);
    }
}

function deleteDevice($deviceId) {
    $devices = loadDevices();
    $newDevices = array_filter($devices, fn($d) => $d['device_id'] !== $deviceId);
    
    if (count($newDevices) < count($devices)) {
        saveDevices($newDevices);
        deleteDeviceData($deviceId);
        logMessage("Device deleted: $deviceId");
        jsonResponse(['status' => 'success', 'message' => 'Device deleted successfully']);
    } else {
        http_response_code(404);
        jsonResponse(['status' => 'error', 'message' => 'Device not found']);
    }
}

// ============================================================================
// Helper Functions
// ============================================================================

function jsonResponse($data) {
    header('Content-Type: application/json');
    echo json_encode($data);
}

function logMessage($message) {
    error_log('[' . date('Y-m-d H:i:s') . '] ' . $message);
}
?>

