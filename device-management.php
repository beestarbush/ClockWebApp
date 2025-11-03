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
        const API_BASE = '<?php echo dirname($_SERVER["SCRIPT_NAME"]); ?>';
        let USE_CLEAN_URLS = true;
        
        const apiUrl = (endpoint) => USE_CLEAN_URLS ? API_BASE + endpoint : 
            API_BASE + (endpoint.startsWith('/api/devices') ? '/device-api.php' : '/media-api.php') + '?path=' + endpoint;
        
        async function testApiConnection() {
            try {
                const res = await fetch(API_BASE + '/api/devices');
                if (!res.ok) {
                    const fallback = await fetch(API_BASE + '/device-api.php?path=/api/devices');
                    if (fallback.ok) USE_CLEAN_URLS = false;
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

        (async () => {
            await testApiConnection();
            loadDevices();
        })();
        
        setInterval(() => !currentDevice && loadDevices(), 10000);

        // Unified API handler
        async function apiCall(endpoint, options = {}) {
            try {
                const res = await fetch(apiUrl(endpoint), options);
                if (!res.ok) throw new Error(`HTTP ${res.status}: ${res.statusText}`);
                const data = await res.json();
                if (data.status === 'error') throw new Error(data.message || 'API error');
                return data;
            } catch (err) {
                showMessage('Error: ' + err.message, 'error');
                throw err;
            }
        }

        async function loadDevices() {
            try {
                const data = await apiCall('/api/devices');
                const deviceList = document.getElementById('deviceList');
                const deviceCount = document.getElementById('deviceCount');
                
                if (!data.devices?.length) {
                    deviceList.innerHTML = '<p style="color: #999; text-align: center; padding: 20px;">No devices registered yet</p>';
                    deviceCount.textContent = '(0)';
                    return;
                }
                
                deviceCount.textContent = `(${data.devices.length})`;
                deviceList.innerHTML = data.devices.map(device => {
                    const minutesAgo = Math.floor((Date.now() - new Date(device.last_seen)) / 60000);
                    const isOnline = minutesAgo < 10;
                    const cpuTemp = device.cpu_temperature ? device.cpu_temperature.toFixed(1) + '°C' : 'N/A';
                    
                    return `
                        <div class="device-item" onclick="showDeviceDetail('${escapeHtml(device.device_id)}')">
                            <div class="device-info">
                                <div class="device-id">
                                    ${escapeHtml(device.device_id)}
                                    <span class="status-badge status-${isOnline ? 'online' : 'offline'}">
                                        ${isOnline ? 'Online' : 'Offline'}
                                    </span>
                                </div>
                                <div class="device-name">${escapeHtml(device.name)}</div>
                                <div class="device-meta">
                                    ${device.software_version || 'N/A'} • ${cpuTemp} • 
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
            } catch (err) {
                console.error('Error loading devices:', err);
            }
        }

        async function showDeviceDetail(deviceId) {
            try {
                const data = await apiCall('/api/devices');
                const device = data.devices?.find(d => d.device_id === deviceId);
                if (!device) throw new Error('Device not found');
                
                currentDevice = device;
                
                // Update device header
                document.getElementById('deviceDetailName').textContent = device.name;
                document.getElementById('deviceDetailId').textContent = device.device_id;
                document.getElementById('editDeviceName').value = device.name;
                document.getElementById('deviceDetailVersion').textContent = device.software_version || 'N/A';
                
                // CPU Temperature
                const temp = device.cpu_temperature;
                document.getElementById('deviceDetailTemp').innerHTML = temp > 0
                    ? `<span style="color: ${temp > 80 ? '#ff4757' : temp > 60 ? '#ffa502' : '#2ed573'}; font-weight: 700;">${temp.toFixed(1)}°C</span>`
                    : 'N/A';
                
                document.getElementById('deviceDetailUptime').textContent = formatUptime(device.uptime_seconds || 0);
                
                const minutesAgo = Math.floor((Date.now() - new Date(device.last_seen)) / 60000);
                const isOnline = minutesAgo < 10;
                
                document.getElementById('deviceDetailStatus').innerHTML = 
                    `<span class="status-badge status-${isOnline ? 'online' : 'offline'}">
                        ${isOnline ? '🟢 Online' : '🔴 Offline'}
                    </span>`;
                document.getElementById('deviceDetailLastSeen').textContent = formatRelativeTime(device.last_seen);
                document.getElementById('deviceDetailAdded').textContent = formatDate(device.registered_at || device.added_at);
                
                // Switch views
                document.getElementById('deviceListView').classList.add('hidden');
                document.getElementById('deviceDetailView').classList.add('active');
                
                loadDeviceMedia();
                setupDragAndDrop();
            } catch (err) {
                console.error('Error loading device details:', err);
            }
        }

        function formatUptime(seconds) {
            if (!seconds) return 'N/A';
            const d = Math.floor(seconds / 86400);
            const h = Math.floor((seconds % 86400) / 3600);
            const m = Math.floor((seconds % 3600) / 60);
            return d > 0 ? `${d}d ${h}h ${m}m` : h > 0 ? `${h}h ${m}m` : `${m}m`;
        }

        function showDeviceList() {
            currentDevice = null;
            document.getElementById('deviceListView').classList.remove('hidden');
            document.getElementById('deviceDetailView').classList.remove('active');
            loadDevices();
        }

        function switchTab(tabName) {
            currentTab = tabName;
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            event.target.classList.add('active');
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            document.getElementById(tabName + 'Tab').classList.add('active');
        }

        function setupDragAndDrop() {
            const uploadArea = document.getElementById('uploadArea');
            const fileInput = document.getElementById('fileInput');
            
            uploadArea.onclick = () => fileInput.click();
            uploadArea.ondragover = (e) => { e.preventDefault(); uploadArea.classList.add('dragging'); };
            uploadArea.ondragleave = () => uploadArea.classList.remove('dragging');
            uploadArea.ondrop = (e) => {
                e.preventDefault();
                uploadArea.classList.remove('dragging');
                handleFiles(e.dataTransfer.files);
            };
            fileInput.onchange = (e) => handleFiles(e.target.files);
        }

        function handleFiles(files) {
            if (!currentDevice) return showMessage('No device selected', 'error');
            Array.from(files).forEach(uploadFile);
        }

        async function uploadFile(file) {
            const formData = new FormData();
            formData.append('file', file);

            try {
                const data = await apiCall(`/api/media/${currentDevice.device_id}/upload`, {
                    method: 'POST',
                    body: formData
                });
                showMessage('Upload successful!', 'success');
                loadDeviceMedia();
            } catch (err) {
                // Error already shown by apiCall
            }
        }

        async function loadDeviceMedia() {
            if (!currentDevice) return;
            
            try {
                const data = await apiCall(`/api/media/${currentDevice.device_id}/list`);
                const mediaGrid = document.getElementById('mediaGrid');
                const mediaCount = document.getElementById('mediaCount');
                
                if (!data.media?.length) {
                    mediaGrid.innerHTML = '<div class="empty-state">No media files yet. Upload some images above!</div>';
                    mediaCount.textContent = '(0)';
                    return;
                }
                
                mediaCount.textContent = `(${data.media.length})`;
                
                // Fetch metadata for each media
                const mediaList = await Promise.all(
                    data.media.map(id => 
                        apiCall(`/api/media/${currentDevice.device_id}/${id}`)
                            .then(r => r.media)
                            .catch(() => null)
                    )
                );
                
                const validMedia = mediaList.filter(m => m);
                if (!validMedia.length) {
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
                            <button class="secondary small" onclick="downloadMedia('${media.id}', '${escapeHtml(media.filename)}')">⬇️</button>
                            <button class="danger small" onclick="deleteMedia('${media.id}', '${escapeHtml(media.filename)}')">🗑️</button>
                        </div>
                    </div>
                `).join('');
            } catch (err) {
                console.error('Error loading media:', err);
            }
        }

        function viewMedia(mediaId) {
            window.open(apiUrl(`/api/media/${currentDevice.device_id}/download/${mediaId}`), '_blank');
        }

        function downloadMedia(mediaId, filename) {
            const a = document.createElement('a');
            a.href = apiUrl(`/api/media/${currentDevice.device_id}/download/${mediaId}`);
            a.download = filename;
            a.click();
        }

        async function deleteMedia(mediaId, filename) {
            if (!confirm(`Delete ${filename}?`)) return;
            
            try {
                await apiCall(`/api/media/${currentDevice.device_id}/delete/${mediaId}`, { method: 'DELETE' });
                showMessage('Media deleted successfully', 'success');
                loadDeviceMedia();
            } catch (err) {
                // Error already shown
            }
        }

        async function addDevice() {
            const deviceId = document.getElementById('newDeviceId').value.trim();
            const deviceName = document.getElementById('newDeviceName').value.trim();
            
            if (!deviceId) return showMessage('Device ID is required', 'error');
            
            try {
                await apiCall('/api/devices/register', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ device_id: deviceId, name: deviceName })
                });
                showMessage('Device added successfully!', 'success');
                document.getElementById('newDeviceId').value = '';
                document.getElementById('newDeviceName').value = '';
                loadDevices();
            } catch (err) {
                // Error already shown
            }
        }

        async function updateDeviceName() {
            if (!currentDevice) return;
            
            const newName = document.getElementById('editDeviceName').value.trim();
            if (!newName || newName === currentDevice.name) return;
            
            try {
                await apiCall(`/api/devices/update/${encodeURIComponent(currentDevice.device_id)}`, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ name: newName })
                });
                showMessage('Device name updated successfully!', 'success');
                currentDevice.name = newName;
                document.getElementById('deviceDetailName').textContent = newName;
            } catch (err) {
                // Error already shown
            }
        }

        async function deleteCurrentDevice() {
            if (!currentDevice || !confirm(`Delete device ${currentDevice.device_id} and all its media? This cannot be undone.`)) return;
            
            try {
                await apiCall(`/api/devices/${encodeURIComponent(currentDevice.device_id)}`, { method: 'DELETE' });
                showMessage('Device deleted successfully!', 'success');
                showDeviceList();
            } catch (err) {
                // Error already shown
            }
        }

        const formatDate = (dateString) => {
            const date = new Date(dateString);
            return date.toLocaleDateString() + ' ' + date.toLocaleTimeString();
        };

        const formatRelativeTime = (dateString) => {
            const seconds = Math.floor((Date.now() - new Date(dateString)) / 1000);
            if (seconds < 60) return 'Just now';
            if (seconds < 3600) return Math.floor(seconds / 60) + ' minutes ago';
            if (seconds < 86400) return Math.floor(seconds / 3600) + ' hours ago';
            return Math.floor(seconds / 86400) + ' days ago';
        };

        const formatBytes = (bytes) => {
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
            return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
        };

        const escapeHtml = (text) => {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        };

        function showMessage(text, type) {
            const msg = document.getElementById('message');
            msg.textContent = text;
            msg.className = 'message ' + type;
            setTimeout(() => msg.className = 'message', 3000);
        }
    </script>
</body>
</html>

