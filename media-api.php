<?php
/**
 * Media Management API
 */

// Configuration
define('DEVICES_BASE_DIR', __DIR__ . '/devices');
define('MAX_FILE_SIZE', 20 * 1024 * 1024); // 20MB
define('ALLOWED_EXTENSIONS', ['gif', 'png', 'jpg', 'jpeg']);
define('ALLOWED_MIME_TYPES', ['image/gif', 'image/png', 'image/jpeg']);

if (!file_exists(DEVICES_BASE_DIR)) {
    mkdir(DEVICES_BASE_DIR, 0755, true);
}

define('DEVICES_FILE', DEVICES_BASE_DIR . '/devices.json');

require_once __DIR__ . '/device-functions.php';

// Helper functions
function getDeviceDir($deviceId) {
    return getDeviceDirPath($deviceId);
}

function getDeviceMediaDir($deviceId) {
    $dir = getDeviceDir($deviceId) . '/media';
    if (!file_exists($dir)) {
        mkdir($dir, 0755, true);
    }
    return $dir;
}

function getDeviceMetadataFile($deviceId) {
    return getDeviceMediaDir($deviceId) . '/media.json';
}

function loadMediaIdList($deviceId) {
    $file = getDeviceMetadataFile($deviceId);
    if (file_exists($file)) {
        $data = json_decode(file_get_contents($file), true);
        return $data['media'] ?? [];
    }
    return [];
}

function saveMediaIdList($deviceId, $mediaIds) {
    $file = getDeviceMetadataFile($deviceId);
    $fp = fopen($file, 'c');
    if ($fp === false) {
        throw new Exception("Failed to open metadata file");
    }
    
    if (flock($fp, LOCK_EX)) {
        ftruncate($fp, 0);
        fwrite($fp, json_encode([
            'device_id' => $deviceId,
            'media' => array_values($mediaIds)
        ], JSON_PRETTY_PRINT));
        fflush($fp);
        flock($fp, LOCK_UN);
    } else {
        fclose($fp);
        throw new Exception("Failed to acquire lock on metadata file");
    }
    fclose($fp);
}

function addMediaIdToList($deviceId, $mediaId) {
    $mediaIds = loadMediaIdList($deviceId);
    if (!in_array($mediaId, $mediaIds)) {
        $mediaIds[] = $mediaId;
        saveMediaIdList($deviceId, $mediaIds);
    }
}

function removeMediaIdFromList($deviceId, $mediaId) {
    $mediaIds = array_filter(loadMediaIdList($deviceId), fn($id) => $id !== $mediaId);
    saveMediaIdList($deviceId, $mediaIds);
}

function findMediaFile($deviceId, $mediaId) {
    $mediaDir = getDeviceMediaDir($deviceId);
    foreach (scandir($mediaDir) as $file) {
        if (pathinfo($file, PATHINFO_EXTENSION) === 'json') continue;
        
        $jsonFile = $mediaDir . '/' . $file . '.json';
        if (file_exists($jsonFile)) {
            $metadata = json_decode(file_get_contents($jsonFile), true);
            if (isset($metadata['id']) && $metadata['id'] === $mediaId) {
                return $file;
            }
        }
    }
    return null;
}

function getMimeType($filename) {
    $mimeTypes = [
        'gif' => 'image/gif',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg'
    ];
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return $mimeTypes[$ext] ?? 'application/octet-stream';
}

function generateUuid() {
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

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

function jsonResponse($data) {
    header('Content-Type: application/json');
    echo json_encode($data);
}

// CORS headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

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
$path = preg_replace('#(/)?media-api\.php(/)?#', '/', $path);
$path = '/' . trim($path, '/');

$method = $_SERVER['REQUEST_METHOD'];

// Router
if (preg_match('#^/api/media/([^/]+)/list$#', $path, $m) && $method === 'GET') {
    listMedia($m[1]);
} elseif (preg_match('#^/api/media/([^/]+)/download/(.+)$#', $path, $m) && $method === 'GET') {
    downloadMedia($m[1], $m[2]);
} elseif (preg_match('#^/api/media/([^/]+)/upload$#', $path, $m) && $method === 'POST') {
    uploadMedia($m[1]);
} elseif (preg_match('#^/api/media/([^/]+)/delete/(.+)$#', $path, $m) && $method === 'DELETE') {
    deleteMedia($m[1], $m[2]);
} elseif (preg_match('#^/api/media/([^/]+)/(.+)$#', $path, $m) && $method === 'GET') {
    getMediaInfo($m[1], $m[2]);
} else {
    http_response_code(404);
    jsonResponse(['status' => 'error', 'message' => 'Not found']);
}

// ============================================================================
// API Functions
// ============================================================================

function listMedia($targetDeviceId) {
    logMessage("Media list requested for device: $targetDeviceId");
    
    try {
        jsonResponse([
            'status' => 'success',
            'device_id' => $targetDeviceId,
            'media' => loadMediaIdList($targetDeviceId)
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        jsonResponse(['status' => 'error', 'message' => 'Failed to list media: ' . $e->getMessage()]);
    }
}

function getMediaInfo($targetDeviceId, $mediaId) {
    logMessage("Media info requested for: $mediaId from device: $targetDeviceId");
    
    try {
        $filename = findMediaFile($targetDeviceId, $mediaId);
        if (!$filename) {
            http_response_code(404);
            jsonResponse(['status' => 'error', 'message' => 'Media not found']);
            return;
        }
        
        $mediaDir = getDeviceMediaDir($targetDeviceId);
        $metadata = json_decode(file_get_contents($mediaDir . '/' . $filename . '.json'), true);
        $metadata['filename'] = $filename;
        $metadata['size'] = filesize($mediaDir . '/' . $filename);
        $metadata['mime_type'] = getMimeType($filename);
        
        jsonResponse(['status' => 'success', 'media' => $metadata]);
    } catch (Exception $e) {
        http_response_code(500);
        jsonResponse(['status' => 'error', 'message' => 'Failed to get media info: ' . $e->getMessage()]);
    }
}

function downloadMedia($targetDeviceId, $mediaId) {
    logMessage("Download requested for: $mediaId from device: $targetDeviceId");
    
    try {
        $filename = findMediaFile($targetDeviceId, $mediaId);
        if (!$filename) {
            http_response_code(404);
            jsonResponse(['status' => 'error', 'message' => 'Media not found']);
            return;
        }
        
        $filePath = getDeviceMediaDir($targetDeviceId) . '/' . $filename;
        
        if (!file_exists($filePath)) {
            http_response_code(404);
            jsonResponse(['status' => 'error', 'message' => 'File not found']);
            return;
        }
        
        header('Content-Type: ' . getMimeType($filename));
        header('Content-Length: ' . filesize($filePath));
        header('Content-Disposition: inline; filename="' . basename($filename) . '"');
        readfile($filePath);
    } catch (Exception $e) {
        http_response_code(500);
        jsonResponse(['status' => 'error', 'message' => 'Failed to download media: ' . $e->getMessage()]);
    }
}

function uploadMedia($targetDeviceId) {
    if (!isset($_FILES['file'])) {
        http_response_code(400);
        jsonResponse(['status' => 'error', 'message' => 'No file uploaded']);
        return;
    }
    
    $file = $_FILES['file'];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        http_response_code(400);
        jsonResponse(['status' => 'error', 'message' => 'Upload error: ' . getUploadErrorMessage($file['error'])]);
        return;
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        http_response_code(400);
        jsonResponse(['status' => 'error', 'message' => 'File too large. Maximum size: ' . (MAX_FILE_SIZE / 1024 / 1024) . 'MB']);
        return;
    }
    
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS)) {
        http_response_code(400);
        jsonResponse(['status' => 'error', 'message' => 'Invalid file type. Allowed: ' . implode(', ', ALLOWED_EXTENSIONS)]);
        return;
    }
    
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, ALLOWED_MIME_TYPES)) {
        http_response_code(400);
        jsonResponse(['status' => 'error', 'message' => 'Invalid file type detected']);
        return;
    }
    
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($file['name']));
    $destinationPath = getDeviceMediaDir($targetDeviceId) . '/' . $filename;
    
    if (!move_uploaded_file($file['tmp_name'], $destinationPath)) {
        http_response_code(500);
        jsonResponse(['status' => 'error', 'message' => 'Failed to save file']);
        return;
    }
    
    logMessage("Upload received: $filename for device: $targetDeviceId");
    
    $mediaId = generateUuid();
    file_put_contents($destinationPath . '.json', json_encode([
        'id' => $mediaId,
        'filename' => $filename,
        'size' => $file['size'],
        'uploaded_at' => date('c'),
        'original_name' => $file['name'],
        'mime_type' => $mimeType
    ], JSON_PRETTY_PRINT));
    
    addMediaIdToList($targetDeviceId, $mediaId);
    
    jsonResponse([
        'status' => 'success',
        'message' => 'Media uploaded successfully',
        'device_id' => $targetDeviceId,
        'media' => ['id' => $mediaId, 'filename' => $filename, 'size' => $file['size']]
    ]);
}

function deleteMedia($targetDeviceId, $mediaId) {
    logMessage("Delete requested for: $mediaId from device: $targetDeviceId");
    
    try {
        $filename = findMediaFile($targetDeviceId, $mediaId);
        if (!$filename) {
            http_response_code(404);
            jsonResponse(['status' => 'error', 'message' => 'Media not found']);
            return;
        }
        
        $mediaDir = getDeviceMediaDir($targetDeviceId);
        $filePath = $mediaDir . '/' . $filename;
        $jsonFile = $filePath . '.json';
        
        if (file_exists($filePath)) unlink($filePath);
        if (file_exists($jsonFile)) unlink($jsonFile);
        
        removeMediaIdFromList($targetDeviceId, $mediaId);
        
        jsonResponse(['status' => 'success', 'message' => 'Media deleted successfully', 'device_id' => $targetDeviceId]);
    } catch (Exception $e) {
        http_response_code(500);
        jsonResponse(['status' => 'error', 'message' => 'Failed to delete media: ' . $e->getMessage()]);
    }
}
?>

