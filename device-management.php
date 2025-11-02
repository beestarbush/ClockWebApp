<?php
/**
 * Clock Device Management Admin Page
 * 
 * Web interface for managing authorized devices with real-time status.
 * Uses REST API from device-api.php for all operations.
 */
?>
<!DOCTYPE html>
<html>
<head>
    <title>Clock - Device Management</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script>
        // API configuration
        const API_BASE = '<?php echo dirname($_SERVER["SCRIPT_NAME"]); ?>';
        let USE_CLEAN_URLS = true;
        
        function apiUrl(endpoint) {
            if (USE_CLEAN_URLS) {
                return API_BASE + endpoint;
            } else {
                // Route to appropriate API file
                if (endpoint.startsWith('/api/devices')) {
                    return API_BASE + '/device-api.php?path=' + endpoint;
                } else if (endpoint.startsWith('/api/media')) {
                    return API_BASE + '/media-api.php?path=' + endpoint;
                }
                return API_BASE + endpoint;
            }
        }
        
        // Test API connection and adjust USE_CLEAN_URLS if needed
        async function testApiConnection() {
            try {
                const testUrl = API_BASE + '/api/devices';
                const response = await fetch(testUrl);
                if (!response.ok) {
                    // Try fallback with query params
                    console.log('Clean URLs failed, trying query param format');
                    const fallbackUrl = API_BASE + '/device-api.php?path=/api/devices';
                    const fallbackResponse = await fetch(fallbackUrl);
                    if (fallbackResponse.ok) {
                        USE_CLEAN_URLS = false;
                        console.log('Using query parameter format for API calls');
                    }
                }
            } catch (err) {
                console.error('API connection test failed:', err);
            }
        }
    </script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #000000ff 0%, #000000ff 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 28px;
        }
        .subtitle {
            color: #666;
            margin-bottom: 30px;
            font-size: 14px;
        }
        .nav-links {
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 2px solid #eee;
        }
        .nav-links a {
            color: #667eea;
            text-decoration: none;
            margin-right: 20px;
            font-weight: 600;
        }
        .nav-links a:hover {
            text-decoration: underline;
        }
        .add-device-form {
            background: #f8f9ff;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        .form-row {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
        }
        input[type="text"] {
            flex: 1;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
        }
        input[type="text"]:focus {
            outline: none;
            border-color: #667eea;
        }
        button {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        button:hover {
            transform: translateY(-2px);
        }
        button.secondary {
            background: #667eea;
        }
        button.danger {
            background: #ff4757;
        }
        button.small {
            padding: 8px 15px;
            font-size: 12px;
        }
        .device-list {
            margin-top: 20px;
        }
        .device-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border: 1px solid #eee;
            border-radius: 10px;
            margin-bottom: 10px;
            transition: all 0.2s;
        }
        .device-item:hover {
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .device-info {
            flex: 1;
        }
        .device-id {
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
            font-family: 'Courier New', monospace;
        }
        .device-name {
            color: #666;
            font-size: 14px;
            margin-bottom: 3px;
        }
        .device-meta {
            color: #999;
            font-size: 12px;
        }
        .device-actions {
            display: flex;
            gap: 10px;
        }
        .message {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
        }
        .message.success {
            background: #d4edda;
            color: #155724;
        }
        .message.error {
            background: #f8d7da;
            color: #721c24;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            margin-left: 10px;
        }
        .status-online {
            background: #d4edda;
            color: #155724;
        }
        .status-offline {
            background: #f8d7da;
            color: #721c24;
        }
        .auth-status {
            background: #fff3cd;
            border: 1px solid #ffc107;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .auth-status strong {
            color: #856404;
        }
        .device-detail {
            display: none;
            margin-top: 20px;
        }
        .device-detail.active {
            display: block;
        }
        .back-button {
            background: #6c757d;
            padding: 10px 20px;
            font-size: 14px;
            margin-bottom: 20px;
            width: auto;
            display: inline-block;
        }
        .device-header {
            background: #f8f9ff;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .device-header h2 {
            color: #333;
            margin-bottom: 10px;
        }
        .device-properties {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        .property {
            background: white;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #eee;
        }
        .property-label {
            color: #999;
            font-size: 12px;
            margin-bottom: 5px;
        }
        .property-value {
            color: #333;
            font-weight: 600;
            font-size: 14px;
        }
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
        }
        .tab {
            background: none;
            border: none;
            padding: 10px 20px;
            cursor: pointer;
            color: #666;
            font-size: 14px;
            font-weight: 600;
            border-radius: 8px 8px 0 0;
            width: auto;
        }
        .tab:hover {
            background: #f8f9ff;
            transform: none;
        }
        .tab.active {
            background: #667eea;
            color: white;
        }
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
        }
        .upload-area {
            border: 3px dashed #ddd;
            border-radius: 15px;
            padding: 40px 20px;
            text-align: center;
            margin-bottom: 20px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .upload-area:hover {
            border-color: #667eea;
            background: #f8f9ff;
        }
        .upload-area.dragging {
            border-color: #667eea;
            background: #f0f2ff;
        }
        .upload-icon {
            font-size: 48px;
            margin-bottom: 10px;
        }
        input[type="file"] {
            display: none;
        }
        .media-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        .media-card {
            background: white;
            border: 1px solid #eee;
            border-radius: 10px;
            overflow: hidden;
            transition: all 0.2s;
            cursor: pointer;
        }
        .media-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        .media-card img {
            width: 100%;
            height: 150px;
            object-fit: cover;
        }
        .media-card-info {
            padding: 10px;
        }
        .media-card-name {
            font-size: 12px;
            color: #333;
            font-weight: 600;
            margin-bottom: 5px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .media-card-size {
            font-size: 11px;
            color: #999;
        }
        .media-card-actions {
            padding: 10px;
            border-top: 1px solid #eee;
            display: flex;
            gap: 5px;
        }
        .media-card-actions button {
            flex: 1;
            padding: 6px 10px;
            font-size: 11px;
            width: auto;
        }
        .choose-files-btn {
            margin-bottom: 20px;
        }
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #999;
        }
        .device-list-view {
            display: block;
        }
        .device-list-view.hidden {
            display: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Clock Device Management</h1>
        <p class="subtitle">Manage clock devices and their media</p>
        
        <div id="message" class="message"></div>
        
        <!-- Device List View -->
        <div id="deviceListView" class="device-list-view">
            <div class="add-device-form">
                <h3 style="margin-bottom: 15px; color: #333;">➕ Add New Device</h3>
                <div class="form-row">
                    <input type="text" id="newDeviceId" placeholder="Device ID (e.g., clock-002)">
                    <input type="text" id="newDeviceName" placeholder="Device Name (e.g., Bedroom Clock)">
                    <button onclick="addDevice()">Add Device</button>
                </div>
            </div>
            
            <div class="device-list">
                <h2 style="margin-bottom: 15px; color: #333; font-size: 20px;">
                    📱 Devices <span id="deviceCount"></span>
                </h2>
                <div id="deviceList"></div>
            </div>
        </div>
        
        <!-- Device Detail View -->
        <div id="deviceDetailView" class="device-detail">
            <button class="back-button" onclick="showDeviceList()">← Back to Devices</button>
            
            <div class="device-header">
                <h2 id="deviceDetailName"></h2>
                <div class="device-properties">
                    <div class="property">
                        <div class="property-label">Device ID</div>
                        <div class="property-value" id="deviceDetailId"></div>
                    </div>
                    <div class="property">
                        <div class="property-label">Status</div>
                        <div class="property-value" id="deviceDetailStatus"></div>
                    </div>
                    <div class="property">
                        <div class="property-label">Software Version</div>
                        <div class="property-value" id="deviceDetailVersion"></div>
                    </div>
                    <div class="property">
                        <div class="property-label">CPU Temperature</div>
                        <div class="property-value" id="deviceDetailTemp"></div>
                    </div>
                    <div class="property">
                        <div class="property-label">Uptime</div>
                        <div class="property-value" id="deviceDetailUptime"></div>
                    </div>
                    <div class="property">
                        <div class="property-label">Last Seen</div>
                        <div class="property-value" id="deviceDetailLastSeen"></div>
                    </div>
                    <div class="property">
                        <div class="property-label">Added</div>
                        <div class="property-value" id="deviceDetailAdded"></div>
                    </div>
                </div>
            </div>
            
            <div class="tabs">
                <button class="tab active" onclick="switchTab('media')">📸 Media</button>
                <button class="tab" onclick="switchTab('settings')">⚙️ Settings</button>
            </div>
            
            <!-- Media Tab -->
            <div id="mediaTab" class="tab-content active">
                <div class="upload-area" id="uploadArea">
                    <div class="upload-icon">📸</div>
                    <p style="color: #666; margin-bottom: 10px;">Click or drag images here</p>
                    <p style="color: #999; font-size: 12px;">Supports GIF, PNG, JPG (max 20MB)</p>
                    <input type="file" id="fileInput" accept=".gif,.png,.jpg,.jpeg" multiple>
                </div>
                
                <button class="choose-files-btn" onclick="document.getElementById('fileInput').click()">
                    Choose Files
                </button>
                
                <h3 style="margin-bottom: 15px; color: #333; font-size: 18px;">
                    Media Files <span id="mediaCount"></span>
                </h3>
                <div id="mediaGrid" class="media-grid"></div>
            </div>
            
            <!-- Settings Tab -->
            <div id="settingsTab" class="tab-content">
                <div style="background: #f8f9ff; padding: 20px; border-radius: 10px;">
                    <h3 style="margin-bottom: 15px; color: #333;">Device Settings</h3>
                    <div class="form-row">
                        <input type="text" id="editDeviceName" placeholder="Device Name">
                        <button onclick="updateDeviceName()">Update Name</button>
                    </div>
                </div>
                
                <div style="margin-top: 20px; background: #fff3cd; padding: 20px; border-radius: 10px; border: 1px solid #ffc107;">
                    <h3 style="margin-bottom: 15px; color: #856404;">⚠️ Danger Zone</h3>
                    <button class="danger" onclick="deleteCurrentDevice()">Delete Device</button>
                    <p style="color: #856404; font-size: 12px; margin-top: 10px;">
                        This will permanently delete the device and all its media files.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script>
        let currentDevice = null;
        let currentTab = 'media';

        // Test API connection and load devices
        (async () => {
            await testApiConnection();
            loadDevices();
        })();
        
        // Refresh device list every 10 seconds
        setInterval(() => {
            if (!currentDevice) {
                loadDevices();
            }
        }, 10000);

        function loadDevices() {
            fetch(apiUrl('/api/devices'))
                .then(res => {
                    if (!res.ok) {
                        throw new Error(`HTTP ${res.status}: ${res.statusText}`);
                    }
                    return res.json();
                })
                .then(data => {
                    console.log('Devices API response:', data); // Debug log
                    
                    if (!data || data.status === 'error') {
                        throw new Error(data?.message || 'Failed to load devices');
                    }
                    
                    const deviceList = document.getElementById('deviceList');
                    const deviceCount = document.getElementById('deviceCount');
                    
                    if (!data.devices || data.devices.length === 0) {
                        deviceList.innerHTML = '<p style="color: #999; text-align: center; padding: 20px;">No devices registered yet</p>';
                        deviceCount.textContent = '(0)';
                        return;
                    }
                    
                    deviceCount.textContent = `(${data.devices.length})`;
                    
                    deviceList.innerHTML = data.devices.map(device => {
                        const lastSeen = new Date(device.last_seen);
                        const now = new Date();
                        const minutesAgo = Math.floor((now - lastSeen) / 60000);
                        const isOnline = minutesAgo < 10;
                        const softwareVersion = device.software_version || 'N/A';
                        const cpuTemp = device.cpu_temperature ? device.cpu_temperature.toFixed(1) + '°C' : 'N/A';
                        
                        return `
                            <div class="device-item" onclick="showDeviceDetail('${escapeHtml(device.device_id)}')">
                                <div class="device-info">
                                    <div class="device-id">
                                        ${escapeHtml(device.device_id)}
                                        <span class="status-badge ${isOnline ? 'status-online' : 'status-offline'}">
                                            ${isOnline ? 'Online' : 'Offline'}
                                        </span>
                                    </div>
                                    <div class="device-name">${escapeHtml(device.name)}</div>
                                    <div class="device-meta">
                                        ${softwareVersion} • ${cpuTemp} • 
                                        Last seen: ${formatRelativeTime(device.last_seen)}
                                    </div>
                                </div>
                                <div class="device-actions" onclick="event.stopPropagation()">
                                    <button class="secondary small" onclick="showDeviceDetail('${escapeHtml(device.device_id)}')">
                                        👁️ View
                                    </button>
                                </div>
                            </div>
                        `;
                    }).join('');
                })
                .catch(err => {
                    console.error('Error loading devices:', err); // Debug log
                    showMessage('Error loading devices: ' + err.message, 'error');
                });
        }

        function showDeviceDetail(deviceId) {
            fetch(apiUrl('/api/devices'))
                .then(res => {
                    if (!res.ok) {
                        throw new Error(`HTTP ${res.status}: ${res.statusText}`);
                    }
                    return res.json();
                })
                .then(data => {
                    if (!data || data.status === 'error') {
                        throw new Error(data?.message || 'Failed to load device');
                    }
                    
                    const device = data.devices?.find(d => d.device_id === deviceId);
                    if (!device) {
                        showMessage('Device not found', 'error');
                        return;
                    }
                    
                    currentDevice = device;
                    
                    // Update device header
                    document.getElementById('deviceDetailName').textContent = device.name;
                    document.getElementById('deviceDetailId').textContent = device.device_id;
                    document.getElementById('editDeviceName').value = device.name;
                    
                    // Software version
                    document.getElementById('deviceDetailVersion').textContent = device.software_version || 'N/A';
                    
                    // CPU Temperature
                    const tempValue = device.cpu_temperature;
                    if (tempValue && tempValue > 0) {
                        const tempStr = tempValue.toFixed(1) + '°C';
                        const tempColor = tempValue > 80 ? '#ff4757' : (tempValue > 60 ? '#ffa502' : '#2ed573');
                        document.getElementById('deviceDetailTemp').innerHTML = 
                            `<span style="color: ${tempColor}; font-weight: 700;">${tempStr}</span>`;
                    } else {
                        document.getElementById('deviceDetailTemp').textContent = 'N/A';
                    }
                    
                    // Uptime
                    const uptimeSeconds = device.uptime_seconds || 0;
                    document.getElementById('deviceDetailUptime').textContent = formatUptime(uptimeSeconds);
                    
                    const lastSeen = new Date(device.last_seen);
                    const now = new Date();
                    const minutesAgo = Math.floor((now - lastSeen) / 60000);
                    const isOnline = minutesAgo < 10;
                    
                    document.getElementById('deviceDetailStatus').innerHTML = 
                        `<span class="status-badge ${isOnline ? 'status-online' : 'status-offline'}">
                            ${isOnline ? '🟢 Online' : '🔴 Offline'}
                        </span>`;
                    document.getElementById('deviceDetailLastSeen').textContent = formatRelativeTime(device.last_seen);
                    document.getElementById('deviceDetailAdded').textContent = formatDate(device.registered_at || device.added_at);
                    
                    // Switch views
                    document.getElementById('deviceListView').classList.add('hidden');
                    document.getElementById('deviceDetailView').classList.add('active');
                    
                    // Load media for this device
                    loadDeviceMedia();
                    
                    // Setup drag and drop
                    setupDragAndDrop();
                })
                .catch(err => {
                    showMessage('Error loading device details: ' + err.message, 'error');
                });
        }

        function formatUptime(seconds) {
            if (!seconds || seconds <= 0) return 'N/A';
            
            const days = Math.floor(seconds / 86400);
            const hours = Math.floor((seconds % 86400) / 3600);
            const minutes = Math.floor((seconds % 3600) / 60);
            
            if (days > 0) {
                return `${days}d ${hours}h ${minutes}m`;
            } else if (hours > 0) {
                return `${hours}h ${minutes}m`;
            } else {
                return `${minutes}m`;
            }
        }

        function showDeviceList() {
            currentDevice = null;
            document.getElementById('deviceListView').classList.remove('hidden');
            document.getElementById('deviceDetailView').classList.remove('active');
            loadDevices();
        }

        function switchTab(tabName) {
            currentTab = tabName;
            
            // Update tab buttons
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            event.target.classList.add('active');
            
            // Update tab content
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            document.getElementById(tabName + 'Tab').classList.add('active');
        }

        function setupDragAndDrop() {
            const uploadArea = document.getElementById('uploadArea');
            const fileInput = document.getElementById('fileInput');
            
            uploadArea.onclick = () => fileInput.click();
            
            uploadArea.addEventListener('dragover', (e) => {
                e.preventDefault();
                uploadArea.classList.add('dragging');
            });
            
            uploadArea.addEventListener('dragleave', () => {
                uploadArea.classList.remove('dragging');
            });
            
            uploadArea.addEventListener('drop', (e) => {
                e.preventDefault();
                uploadArea.classList.remove('dragging');
                handleFiles(e.dataTransfer.files);
            });

            fileInput.addEventListener('change', (e) => {
                handleFiles(e.target.files);
            });
        }

        function handleFiles(files) {
            if (!currentDevice) {
                showMessage('No device selected', 'error');
                return;
            }
            Array.from(files).forEach(uploadFile);
        }

        function uploadFile(file) {
            const formData = new FormData();
            formData.append('file', file);

            fetch(apiUrl(`/api/media/${currentDevice.device_id}/upload`), {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    showMessage('Upload successful!', 'success');
                    loadDeviceMedia();
                } else {
                    showMessage('Upload failed: ' + data.message, 'error');
                }
            })
            .catch(err => {
                showMessage('Upload error: ' + err.message, 'error');
            });
        }

        function loadDeviceMedia() {
            if (!currentDevice) return;
            
            fetch(apiUrl(`/api/media/${currentDevice.device_id}/list`))
                .then(res => {
                    if (!res.ok) {
                        throw new Error(`HTTP ${res.status}: ${res.statusText}`);
                    }
                    return res.json();
                })
                .then(data => {
                    if (!data || data.status === 'error') {
                        throw new Error(data?.message || 'Failed to load media');
                    }
                    
                    const mediaGrid = document.getElementById('mediaGrid');
                    const mediaCount = document.getElementById('mediaCount');
                    
                    if (!data.media || data.media.length === 0) {
                        mediaGrid.innerHTML = '<div class="empty-state">No media files yet. Upload some images above!</div>';
                        mediaCount.textContent = '(0)';
                        return;
                    }
                    
                    mediaCount.textContent = `(${data.media.length})`;
                    
                    // Fetch metadata for each media ID
                    const mediaPromises = data.media.map(mediaId => 
                        fetch(apiUrl(`/api/media/${currentDevice.device_id}/${mediaId}`))
                            .then(res => res.json())
                            .then(result => result.status === 'success' ? result.media : null)
                            .catch(() => null)
                    );
                    
                    Promise.all(mediaPromises).then(mediaList => {
                        // Filter out failed fetches
                        const validMedia = mediaList.filter(m => m !== null);
                        
                        if (validMedia.length === 0) {
                            mediaGrid.innerHTML = '<div class="empty-state">No media files found</div>';
                            return;
                        }
                        
                        mediaGrid.innerHTML = validMedia.map(media => `
                            <div class="media-card">
                                <img src="${apiUrl(`/api/media/${currentDevice.device_id}/download/${media.id}`)}" 
                                     alt="${escapeHtml(media.filename)}"
                                     onclick="viewMedia('${media.id}')">
                                <div class="media-card-info">
                                    <div class="media-card-name" title="${escapeHtml(media.filename)}">
                                        ${escapeHtml(media.filename)}
                                    </div>
                                    <div class="media-card-size">${formatBytes(media.size)}</div>
                                </div>
                                <div class="media-card-actions">
                                    <button class="secondary small" onclick="downloadMedia('${media.id}', '${escapeHtml(media.filename)}')">
                                        ⬇️
                                    </button>
                                    <button class="danger small" onclick="deleteMedia('${media.id}', '${escapeHtml(media.filename)}')">
                                        🗑️
                                    </button>
                                </div>
                            </div>
                        `).join('');
                    });
                })
                .catch(err => {
                    showMessage('Error loading media: ' + err.message, 'error');
                });
        }

        function viewMedia(mediaId) {
            const url = apiUrl(`/api/media/${currentDevice.device_id}/download/${mediaId}`);
            window.open(url, '_blank');
        }

        function downloadMedia(mediaId, filename) {
            const url = apiUrl(`/api/media/${currentDevice.device_id}/download/${mediaId}`);
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
        }

        function deleteMedia(mediaId, filename) {
            if (!confirm(`Delete ${filename}?`)) return;
            
            fetch(apiUrl(`/api/media/${currentDevice.device_id}/delete/${mediaId}`), { method: 'DELETE' })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        showMessage('Media deleted successfully', 'success');
                        loadDeviceMedia();
                    } else {
                        showMessage('Delete failed: ' + data.message, 'error');
                    }
                })
                .catch(err => {
                    showMessage('Error: ' + err.message, 'error');
                });
        }

        function addDevice() {
            const deviceId = document.getElementById('newDeviceId').value.trim();
            const deviceName = document.getElementById('newDeviceName').value.trim();
            
            if (!deviceId) {
                showMessage('Device ID is required', 'error');
                return;
            }
            
            fetch(apiUrl('/api/devices/register'), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ device_id: deviceId, name: deviceName })
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    showMessage('Device added successfully!', 'success');
                    document.getElementById('newDeviceId').value = '';
                    document.getElementById('newDeviceName').value = '';
                    loadDevices();
                } else {
                    showMessage('Failed: ' + data.message, 'error');
                }
            })
            .catch(err => {
                showMessage('Error: ' + err.message, 'error');
            });
        }

        function updateDeviceName() {
            if (!currentDevice) return;
            
            const newName = document.getElementById('editDeviceName').value.trim();
            if (!newName || newName === currentDevice.name) return;
            
            fetch(apiUrl('/api/devices/update/' + encodeURIComponent(currentDevice.device_id)), {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ name: newName })
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    showMessage('Device name updated successfully!', 'success');
                    currentDevice.name = newName;
                    document.getElementById('deviceDetailName').textContent = newName;
                } else {
                    showMessage('Failed: ' + data.message, 'error');
                }
            })
            .catch(err => {
                showMessage('Error: ' + err.message, 'error');
            });
        }

        function deleteCurrentDevice() {
            if (!currentDevice) return;
            
            if (!confirm(`Delete device ${currentDevice.device_id} and all its media? This cannot be undone.`)) return;
            
            fetch(apiUrl('/api/devices/' + encodeURIComponent(currentDevice.device_id)), {
                method: 'DELETE'
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    showMessage('Device deleted successfully!', 'success');
                    showDeviceList();
                } else {
                    showMessage('Failed: ' + data.message, 'error');
                }
            })
            .catch(err => {
                showMessage('Error: ' + err.message, 'error');
            });
        }

        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString() + ' ' + date.toLocaleTimeString();
        }

        function formatRelativeTime(dateString) {
            const date = new Date(dateString);
            const now = new Date();
            const seconds = Math.floor((now - date) / 1000);
            
            if (seconds < 60) return 'Just now';
            if (seconds < 3600) return Math.floor(seconds / 60) + ' minutes ago';
            if (seconds < 86400) return Math.floor(seconds / 3600) + ' hours ago';
            return Math.floor(seconds / 86400) + ' days ago';
        }

        function formatBytes(bytes) {
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
            return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function showMessage(text, type) {
            const messageDiv = document.getElementById('message');
            messageDiv.textContent = text;
            messageDiv.className = 'message ' + type;
            setTimeout(() => {
                messageDiv.className = 'message';
            }, 3000);
        }
    </script>
</body>
</html>

