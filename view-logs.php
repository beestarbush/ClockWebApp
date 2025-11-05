<?php
/**
 * Simple Log Viewer
 */

$logFile = __DIR__ . '/debug.log';
$lines = isset($_GET['lines']) ? (int)$_GET['lines'] : 100;

?>
<!DOCTYPE html>
<html>
<head>
    <title>Debug Logs</title>
    <style>
        body { font-family: monospace; background: #1e1e1e; color: #d4d4d4; padding: 20px; }
        h1 { color: #4ec9b0; }
        .controls { margin: 20px 0; }
        .controls a { 
            background: #007acc; 
            color: white; 
            padding: 10px 20px; 
            text-decoration: none; 
            border-radius: 5px; 
            margin-right: 10px;
            display: inline-block;
        }
        .controls a:hover { background: #005a9e; }
        pre { 
            background: #252526; 
            padding: 20px; 
            border-radius: 5px; 
            overflow-x: auto;
            white-space: pre-wrap;
            word-wrap: break-word;
        }
        .upload { color: #4ec9b0; }
        .delete { color: #f48771; }
        .error { color: #f14c4c; font-weight: bold; }
        .success { color: #89d185; }
    </style>
    <script>
        // Auto-refresh every 2 seconds
        setTimeout(() => location.reload(), 2000);
    </script>
</head>
<body>
    <h1>🔍 Debug Logs</h1>
    
    <div class="controls">
        <a href="?lines=50">Last 50 lines</a>
        <a href="?lines=100">Last 100 lines</a>
        <a href="?lines=500">Last 500 lines</a>
        <a href="?clear=1" onclick="return confirm('Clear all logs?')">Clear Logs</a>
    </div>

    <?php
    if (isset($_GET['clear'])) {
        file_put_contents($logFile, '');
        echo "<p style='color: #89d185;'>✓ Logs cleared!</p>";
        echo "<script>setTimeout(() => location.href='view-logs.php', 1000);</script>";
        exit;
    }

    if (!file_exists($logFile)) {
        echo "<p>No log file found yet. Logs will appear here after operations.</p>";
        exit;
    }

    $content = file($logFile);
    $recentLines = array_slice($content, -$lines);
    
    echo "<p><strong>Showing last " . count($recentLines) . " lines</strong> (Auto-refreshing...)</p>";
    echo "<pre>";
    
    foreach ($recentLines as $line) {
        $line = htmlspecialchars($line);
        
        // Colorize based on content
        if (stripos($line, 'upload') !== false) {
            $line = '<span class="upload">' . $line . '</span>';
        } elseif (stripos($line, 'delete') !== false) {
            $line = '<span class="delete">' . $line . '</span>';
        } elseif (stripos($line, 'error') !== false || stripos($line, 'failed') !== false) {
            $line = '<span class="error">' . $line . '</span>';
        } elseif (stripos($line, 'success') !== false || stripos($line, 'completed') !== false) {
            $line = '<span class="success">' . $line . '</span>';
        }
        
        echo $line;
    }
    
    echo "</pre>";
    ?>
</body>
</html>
