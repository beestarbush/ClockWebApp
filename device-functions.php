<?php
/**
 * Shared device management functions
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Configuration
define('DEVICES_BASE_DIR_PATH', __DIR__ . '/devices');
define('DEVICES_FILE_PATH', DEVICES_BASE_DIR_PATH . '/devices.json');

// Ensure devices directory exists
if (!file_exists(DEVICES_BASE_DIR_PATH)) {
    mkdir(DEVICES_BASE_DIR_PATH, 0755, true);
}

// Backward compatibility
if (!defined('DEVICES_FILE')) {
    define('DEVICES_FILE', DEVICES_FILE_PATH);
}

/**
 * Get device directory path
 */
function getDeviceDirPath($deviceId) {
    $sanitizedId = preg_replace('/[^a-zA-Z0-9_-]/', '_', $deviceId);
    $dir = DEVICES_BASE_DIR_PATH . '/' . $sanitizedId;
    if (!file_exists($dir)) {
        mkdir($dir, 0755, true);
    }
    return $dir;
}

/**
 * Load device properties from device.json
 */
function loadDeviceProperties($deviceId) {
    $file = getDeviceDirPath($deviceId) . '/device.json';
    if (file_exists($file)) {
        return json_decode(file_get_contents($file), true) ?? [];
    }
    return null;
}

/**
 * Save device properties to device.json
 */
function saveDeviceProperties($deviceId, $properties) {
    $file = getDeviceDirPath($deviceId) . '/device.json';
    file_put_contents($file, json_encode($properties, JSON_PRETTY_PRINT));
}

/**
 * Load list of device IDs from devices.json
 */
function loadDeviceList() {
    if (file_exists(DEVICES_FILE)) {
        $data = json_decode(file_get_contents(DEVICES_FILE), true);
        return $data['devices'] ?? [];
    }
    return [];
}

/**
 * Save list of device IDs to devices.json
 */
function saveDeviceList($deviceIds) {
    file_put_contents(DEVICES_FILE, json_encode([
        'devices' => $deviceIds,
        'updated_at' => date('c')
    ], JSON_PRETTY_PRINT));
}

/**
 * Load all devices with their properties
 */
function loadDevices() {
    $devices = [];
    foreach (loadDeviceList() as $deviceId) {
        if ($properties = loadDeviceProperties($deviceId)) {
            $devices[] = $properties;
        }
    }
    return $devices;
}

/**
 * Save devices (updates both devices.json and individual device.json files)
 */
function saveDevices($devices) {
    $deviceIds = [];
    foreach ($devices as $device) {
        if (isset($device['device_id'])) {
            $deviceIds[] = $device['device_id'];
            saveDeviceProperties($device['device_id'], $device);
        }
    }
    saveDeviceList($deviceIds);
}

/**
 * Check if device ID is authorized
 */
function isDeviceAuthorized($deviceId) {
    return in_array($deviceId, loadDeviceList());
}

/**
 * Delete device and all its data
 */
function deleteDeviceData($deviceId) {
    $deviceIds = array_values(array_filter(loadDeviceList(), fn($id) => $id !== $deviceId));
    saveDeviceList($deviceIds);
    
    $deviceDir = getDeviceDirPath($deviceId);
    if (file_exists($deviceDir)) {
        deleteDirectory($deviceDir);
    }
    return true;
}

/**
 * Recursively delete directory
 */
function deleteDirectory($dir) {
    if (!is_dir($dir)) return;
    
    $files = array_diff(scandir($dir), ['.', '..']);
    foreach ($files as $file) {
        $path = $dir . '/' . $file;
        is_dir($path) ? deleteDirectory($path) : unlink($path);
    }
    rmdir($dir);
}

/**
 * Log message with timestamp
 */
if (!function_exists('logMessage')) {
    function logMessage($message) {
        // Logging disabled for production - uncomment to enable debugging
        // $logFile = __DIR__ . '/debug.log';
        // $timestamp = date('Y-m-d H:i:s');
        // $logEntry = "[$timestamp] $message\n";
        // @file_put_contents($logFile, $logEntry, FILE_APPEND);
    }
}
?>

