<?php
// Configuration
define('DEVICES_BASE_DIR', __DIR__ . '/devices');

// Ensure base devices directory exists
if (!file_exists(DEVICES_BASE_DIR)) {
    mkdir(DEVICES_BASE_DIR, 0755, true);
}

define('DEVICES_FILE', DEVICES_BASE_DIR . '/devices.json');
define('MAX_FILE_SIZE', 20 * 1024 * 1024); // 20MB
define('ALLOWED_EXTENSIONS', ['gif', 'png', 'jpg', 'jpeg']);
define('ALLOWED_MIME_TYPES', ['image/gif', 'image/png', 'image/jpeg']);

// Include shared device functions
require_once __DIR__ . '/device-functions.php';

/**
 * Get device directory
 */
function getDeviceDir($deviceId) {
    $dir = DEVICES_BASE_DIR . '/' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $deviceId);
    if (!file_exists($dir)) {
        mkdir($dir, 0755, true);
    }
    return $dir;
}

/**
 * Get device-specific media directory
 */
function getDeviceMediaDir($deviceId) {
    $dir = getDeviceDir($deviceId) . '/media';
    if (!file_exists($dir)) {
        mkdir($dir, 0755, true);
    }
    return $dir;
}

/**
 * Get device properties file
 */
function getDevicePropertiesFile($deviceId) {
    return getDeviceDir($deviceId) . '/device.json';
}

/**
 * Get device-specific media metadata file
 */
function getDeviceMetadataFile($deviceId) {
    return getDeviceMediaDir($deviceId) . '/media.json';
}

/**
 * Load media ID list from media.json
 */
function loadMediaIdList($deviceId) {
    $metadataFile = getDeviceMetadataFile($deviceId);
    if (file_exists($metadataFile)) {
        $content = file_get_contents($metadataFile);
        $data = json_decode($content, true);
        return $data['media'] ?? [];
    }
    return [];
}

/**
 * Save media ID list to media.json
 */
function saveMediaIdList($deviceId, $mediaIds) {
    $metadataFile = getDeviceMetadataFile($deviceId);
    $data = [
        'device_id' => $deviceId,
        'media' => array_values($mediaIds) // Re-index array
    ];
    file_put_contents($metadataFile, json_encode($data, JSON_PRETTY_PRINT));
}

/**
 * Add media ID to the list
 */
function addMediaIdToList($deviceId, $mediaId) {
    $mediaIds = loadMediaIdList($deviceId);
    if (!in_array($mediaId, $mediaIds)) {
        $mediaIds[] = $mediaId;
        saveMediaIdList($deviceId, $mediaIds);
    }
}

/**
 * Remove media ID from the list
 */
function removeMediaIdFromList($deviceId, $mediaId) {
    $mediaIds = loadMediaIdList($deviceId);
    $mediaIds = array_filter($mediaIds, fn($id) => $id !== $mediaId);
    saveMediaIdList($deviceId, $mediaIds);
}

// CORS headers for API access
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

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

// Handle media-api.php in path
$path = preg_replace('#(/)?media-api\.php(/)?#', '/', $path);

// Ensure path starts with /
if ($path === '' || $path[0] !== '/') {
    $path = '/' . $path;
}

// Remove trailing slashes except for root
if ($path !== '/' && substr($path, -1) === '/') {
    $path = rtrim($path, '/');
}

// Router
if (preg_match('#^/api/media/([^/]+)/list$#', $path, $matches) && $method === 'GET') {
    listMedia($matches[1]);
} elseif (preg_match('#^/api/media/([^/]+)/download/(.+)$#', $path, $matches) && $method === 'GET') {
    downloadMedia($matches[1], $matches[2]);
} elseif (preg_match('#^/api/media/([^/]+)/upload$#', $path, $matches) && $method === 'POST') {
    uploadMedia($matches[1]);
} elseif (preg_match('#^/api/media/([^/]+)/delete/(.+)$#', $path, $matches) && $method === 'DELETE') {
    deleteMedia($matches[1], $matches[2]);
} elseif (preg_match('#^/api/media/([^/]+)/(.+)$#', $path, $matches) && $method === 'GET') {
    getMediaInfo($matches[1], $matches[2]);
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
 * List all available media files for a device
 * Returns only the list of media IDs from media.json
 */
function listMedia($targetDeviceId) {
    logMessage("Media list requested for device: $targetDeviceId");
    
    try {
        $mediaIds = loadMediaIdList($targetDeviceId);
        
        jsonResponse([
            'status' => 'success',
            'device_id' => $targetDeviceId,
            'media' => $mediaIds
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        jsonResponse([
            'status' => 'error',
            'message' => 'Failed to list media: ' . $e->getMessage()
        ]);
    }
}

/**
 * Get metadata for specific media file
 */
function getMediaInfo($targetDeviceId, $mediaId) {
    logMessage("Media info requested for: $mediaId from device: $targetDeviceId");
    
    try {
        $mediaDir = getDeviceMediaDir($targetDeviceId);
        $files = scandir($mediaDir);
        
        // Find the media file by ID
        foreach ($files as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) === 'json') continue;
            
            $jsonFile = $mediaDir . '/' . $file . '.json';
            if (file_exists($jsonFile)) {
                $metadata = json_decode(file_get_contents($jsonFile), true);
                if (isset($metadata['id']) && $metadata['id'] === $mediaId) {
                    // Add filename from actual file
                    $metadata['filename'] = $file;
                    $metadata['size'] = filesize($mediaDir . '/' . $file);
                    $metadata['mime_type'] = getMimeType($file);
                    
                    jsonResponse([
                        'status' => 'success',
                        'media' => $metadata
                    ]);
                    return;
                }
            }
        }
        
        http_response_code(404);
        jsonResponse([
            'status' => 'error',
            'message' => 'Media not found'
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        jsonResponse([
            'status' => 'error',
            'message' => 'Failed to get media info: ' . $e->getMessage()
        ]);
    }
}

/**
 * Download specific media file for a device
 */
function downloadMedia($targetDeviceId, $mediaId) {
    logMessage("Download requested for: $mediaId from device: $targetDeviceId");
    
    try {
        $mediaDir = getDeviceMediaDir($targetDeviceId);
        $files = scandir($mediaDir);
        $filename = null;
        
        // Find the media file by ID from .json metadata
        foreach ($files as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) === 'json') continue;
            
            $jsonFile = $mediaDir . '/' . $file . '.json';
            if (file_exists($jsonFile)) {
                $metadata = json_decode(file_get_contents($jsonFile), true);
                if (isset($metadata['id']) && $metadata['id'] === $mediaId) {
                    $filename = $file;
                    break;
                }
            }
        }
        
        if (!$filename) {
            http_response_code(404);
            jsonResponse([
                'status' => 'error',
                'message' => 'Media not found'
            ]);
            return;
        }
        
        $filePath = $mediaDir . '/' . $filename;
        
        if (!file_exists($filePath)) {
            http_response_code(404);
            jsonResponse([
                'status' => 'error',
                'message' => 'File not found'
            ]);
            return;
        }
        
        // Send file
        header('Content-Type: ' . getMimeType($filename));
        header('Content-Length: ' . filesize($filePath));
        header('Content-Disposition: inline; filename="' . basename($filename) . '"');
        readfile($filePath);
        
    } catch (Exception $e) {
        http_response_code(500);
        jsonResponse([
            'status' => 'error',
            'message' => 'Failed to download media: ' . $e->getMessage()
        ]);
    }
}

/**
 * Upload new media file for a device
 */
function uploadMedia($targetDeviceId) {
    if (!isset($_FILES['file'])) {
        http_response_code(400);
        jsonResponse([
            'status' => 'error',
            'message' => 'No file uploaded'
        ]);
        return;
    }
    
    $file = $_FILES['file'];
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        http_response_code(400);
        jsonResponse([
            'status' => 'error',
            'message' => 'Upload error: ' . getUploadErrorMessage($file['error'])
        ]);
        return;
    }
    
    // Validate file size
    if ($file['size'] > MAX_FILE_SIZE) {
        http_response_code(400);
        jsonResponse([
            'status' => 'error',
            'message' => 'File too large. Maximum size: ' . (MAX_FILE_SIZE / 1024 / 1024) . 'MB'
        ]);
        return;
    }
    
    // Validate file extension
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS)) {
        http_response_code(400);
        jsonResponse([
            'status' => 'error',
            'message' => 'Invalid file type. Allowed: ' . implode(', ', ALLOWED_EXTENSIONS)
        ]);
        return;
    }
    
    // Validate MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, ALLOWED_MIME_TYPES)) {
        http_response_code(400);
        jsonResponse([
            'status' => 'error',
            'message' => 'Invalid file type detected'
        ]);
        return;
    }
    
    // Generate safe filename
    $filename = basename($file['name']);
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
    $mediaDir = getDeviceMediaDir($targetDeviceId);
    $destinationPath = $mediaDir . '/' . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $destinationPath)) {
        http_response_code(500);
        jsonResponse([
            'status' => 'error',
            'message' => 'Failed to save file'
        ]);
        return;
    }
    
    logMessage("Upload received: $filename for device: $targetDeviceId");
    
    // Save metadata in separate JSON file
    $mediaId = generateUuid();
    $metadataFile = $destinationPath . '.json';
    $metadata = [
        'id' => $mediaId,
        'filename' => $filename,
        'size' => $file['size'],
        'uploaded_at' => date('c'),
        'original_name' => $file['name'],
        'mime_type' => $mimeType
    ];
    file_put_contents($metadataFile, json_encode($metadata, JSON_PRETTY_PRINT));
    
    // Add to media ID list
    addMediaIdToList($targetDeviceId, $mediaId);
    
    jsonResponse([
        'status' => 'success',
        'message' => 'Media uploaded successfully',
        'device_id' => $targetDeviceId,
        'media' => [
            'id' => $mediaId,
            'filename' => $filename,
            'size' => $file['size']
        ]
    ]);
}

/**
 * Delete media file for a device
 */
function deleteMedia($targetDeviceId, $mediaId) {
    logMessage("Delete requested for: $mediaId from device: $targetDeviceId");
    
    try {
        $mediaDir = getDeviceMediaDir($targetDeviceId);
        $files = scandir($mediaDir);
        $filename = null;
        
        // Find the media file by ID from .json metadata
        foreach ($files as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) === 'json') continue;
            
            $jsonFile = $mediaDir . '/' . $file . '.json';
            if (file_exists($jsonFile)) {
                $metadata = json_decode(file_get_contents($jsonFile), true);
                if (isset($metadata['id']) && $metadata['id'] === $mediaId) {
                    $filename = $file;
                    break;
                }
            }
        }
        
        if (!$filename) {
            http_response_code(404);
            jsonResponse([
                'status' => 'error',
                'message' => 'Media not found'
            ]);
            return;
        }
        
        $filePath = $mediaDir . '/' . $filename;
        $jsonFile = $filePath . '.json';
        
        // Delete both the media file and its metadata
        if (file_exists($filePath)) {
            unlink($filePath);
        }
        if (file_exists($jsonFile)) {
            unlink($jsonFile);
        }
        
        // Remove from media ID list
        removeMediaIdFromList($targetDeviceId, $mediaId);
        
        jsonResponse([
            'status' => 'success',
            'message' => 'Media deleted successfully',
            'device_id' => $targetDeviceId
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        jsonResponse([
            'status' => 'error',
            'message' => 'Failed to delete media: ' . $e->getMessage()
        ]);
    }
}

// ============================================================================
// Helper Functions
// ============================================================================

/**
 * Get MIME type for file
 */
function getMimeType($filename) {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $mimeTypes = [
        'gif' => 'image/gif',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg'
    ];
    return $mimeTypes[$ext] ?? 'application/octet-stream';
}

/**
 * Generate UUID v4
 */
function generateUuid() {
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

/**
 * Get upload error message
 */
function getUploadErrorMessage($code) {
    $errors = [
        UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
        UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
        UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
        UPLOAD_ERR_NO_FILE => 'No file was uploaded',
        UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
        UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
        UPLOAD_ERR_EXTENSION => 'Upload stopped by extension'
    ];
    return $errors[$code] ?? 'Unknown upload error';
}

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

