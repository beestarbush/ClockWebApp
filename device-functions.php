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

// Ensure DEVICES_FILE is defined (for backward compatibility)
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
 * Get device properties file path
 */
function getDevicePropertiesFilePath($deviceId) {
    return getDeviceDirPath($deviceId) . '/device.json';
}

/**
 * Load device properties from device.json
 */
function loadDeviceProperties($deviceId) {
    $file = getDevicePropertiesFilePath($deviceId);
    if (file_exists($file)) {
        $content = file_get_contents($file);
        return json_decode($content, true) ?? [];
    }
    return null;
}

/**
 * Save device properties to device.json
 */
function saveDeviceProperties($deviceId, $properties) {
    $file = getDevicePropertiesFilePath($deviceId);
    file_put_contents($file, json_encode($properties, JSON_PRETTY_PRINT));
}

/**
 * Load list of device IDs from devices.json
 */
function loadDeviceList() {
    if (file_exists(DEVICES_FILE)) {
        $content = file_get_contents(DEVICES_FILE);
        $data = json_decode($content, true);
        return $data['devices'] ?? [];
    }
    return [];
}

/**
 * Save list of device IDs to devices.json
 */
function saveDeviceList($deviceIds) {
    $data = [
        'devices' => $deviceIds,
        'updated_at' => date('c')
    ];
    file_put_contents(DEVICES_FILE, json_encode($data, JSON_PRETTY_PRINT));
}

/**
 * Load all devices with their properties
 */
function loadDevices() {
    $deviceIds = loadDeviceList();
    $devices = [];
    
    foreach ($deviceIds as $deviceId) {
        $properties = loadDeviceProperties($deviceId);
        if ($properties) {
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
    $deviceIds = loadDeviceList();
    return in_array($deviceId, $deviceIds);
}

/**
 * Add a new device to the authorized list
 */
function addDevice($deviceId, $name = '', $softwareVersion = '', $cpuTemperature = 0.0, $uptimeSeconds = 0) {
    $deviceIds = loadDeviceList();
    
    // Check if device already exists
    if (in_array($deviceId, $deviceIds)) {
        return false; // Already exists
    }
    
    // Add to device list
    $deviceIds[] = $deviceId;
    saveDeviceList($deviceIds);
    
    // Create device properties
    $properties = [
        'device_id' => $deviceId,
        'name' => $name ?: 'Device ' . $deviceId,
        'software_version' => $softwareVersion,
        'cpu_temperature' => $cpuTemperature,
        'uptime_seconds' => $uptimeSeconds,
        'registered_at' => date('c'),
        'last_seen' => date('c')
    ];
    saveDeviceProperties($deviceId, $properties);
    
    logMessage("New device added: $deviceId");
    return true;
}

/**
 * Update device last seen timestamp
 */
function updateDeviceLastSeen($deviceId) {
    $properties = loadDeviceProperties($deviceId);
    if ($properties) {
        $properties['last_seen'] = date('c');
        saveDeviceProperties($deviceId, $properties);
    }
}

/**
 * Update device name
 */
function updateDeviceName($deviceId, $name) {
    $properties = loadDeviceProperties($deviceId);
    if ($properties) {
        $properties['name'] = $name;
        saveDeviceProperties($deviceId, $properties);
        return true;
    }
    return false;
}

/**
 * Delete device
 */
function deleteDeviceData($deviceId) {
    // Remove from device list
    $deviceIds = loadDeviceList();
    $deviceIds = array_values(array_filter($deviceIds, function($id) use ($deviceId) {
        return $id !== $deviceId;
    }));
    saveDeviceList($deviceIds);

    $deviceDir = getDeviceDirPath($deviceId);
    if (file_exists($deviceDir)) {
        deleteDirectory($deviceDir);
    }
    
    return true;
}

/**
 * Log message with timestamp (fallback if not defined elsewhere)
 */
if (!function_exists('logMessage')) {
    function logMessage($message) {
        $timestamp = date('Y-m-d H:i:s');
        error_log("[$timestamp] $message");
    }
}
?>

