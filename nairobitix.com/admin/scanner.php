<?php
include_once '../includes/config.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login');
    exit;
}

include_once 'includes/header.php';

// Handle filter
$filter_hours = isset($_GET['hours']) ? (int)$_GET['hours'] : 24;
$time_limit = date('Y-m-d H:i:s', strtotime("-$filter_hours hours"));

// Fetch total scan count for the period
$stmt = $pdo->prepare("SELECT COUNT(*) FROM ticket_scans WHERE scanned_at >= ?");
$stmt->execute([$time_limit]);
$scan_count = $stmt->fetchColumn();

// Fetch recent scans (including who scanned it)
$stmt = $pdo->prepare("SELECT ts.*, t.name as attendee, t.ticket_id as t_id, e.title as event_title, 
                       COALESCE(s.name, 'Admin') as scanner_name
                       FROM ticket_scans ts 
                       JOIN tickets t ON ts.ticket_id = t.ticket_id 
                       JOIN events e ON t.event_id = e.id
                       LEFT JOIN scanners s ON ts.scanner_id = s.id
                       WHERE ts.scanned_at >= ? 
                       ORDER BY ts.scanned_at DESC LIMIT 50");
$stmt->execute([$time_limit]);
$recent_scans = $stmt->fetchAll();
?>

<div style="max-width: 700px; margin: 0 auto; text-align: center;">
    <div class="section-title">
        <h2 style="font-size: 1.8rem; font-weight: 800;">Ticket Entry Scanner</h2>
    </div>
    
    <div id="start-screen" class="card" style="padding: 3rem 1rem; margin-bottom: 2rem;">
        <i class="fa fa-camera fa-4x" style="color: var(--secondary-color); margin-bottom: 1.5rem;"></i>
        <h3 style="margin-bottom: 1.5rem;">Ready to scan tickets?</h3>
        
        <div id="secure-context-warning" style="display: none; background: #fff5f5; color: #c53030; padding: 1rem; border-radius: 10px; margin-bottom: 1.5rem; font-size: 0.9rem;">
            <i class="fa fa-shield-halved"></i> <strong>Insecure Context:</strong> Camera access requires <strong>HTTPS</strong> or <strong>localhost</strong>. 
            If you are accessing via IP (e.g. 192.168...), the camera will be blocked.
        </div>

        <p style="color: #666; margin-bottom: 2rem;">Please grant camera access when prompted.</p>
        
        <div style="display: flex; flex-direction: column; gap: 10px; align-items: center;">
            <button id="start-camera-btn" class="btn btn-primary" style="padding: 15px 40px; font-size: 1.1rem; border-radius: 50px; box-shadow: 0 4px 15px rgba(255, 215, 0, 0.3);">
                <i class="fa fa-play-circle"></i> Open Scanner
            </button>
            
            <div style="margin: 1rem 0; color: #999;">— OR —</div>
            
            <label for="qr-file-input" class="btn" style="background: #f3f4f6; color: #4b5563; padding: 10px 25px; border-radius: 50px; cursor: pointer;">
                <i class="fa fa-image"></i> Scan from Image/Photo
            </label>
            <input type="file" id="qr-file-input" accept="image/*" style="display: none;">
        </div>
    </div>

    <div id="scanner-container" style="display: none;">
        <div id="camera-selection-container" style="margin-bottom: 1rem; display: none;">
            <select id="camera-selection" class="form-control" style="border-radius: 10px; padding: 10px;"></select>
        </div>

        <div class="card" style="margin-bottom: 2rem; border: 5px solid var(--secondary-color); position: relative; overflow: hidden; border-radius: 20px;">
            <div id="reader" style="width: 100%;"></div>
            <div style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; border: 2px solid rgba(255,255,255,0.3); pointer-events: none; z-index: 10;"></div>
        </div>
        
        <button id="stop-camera-btn" class="btn btn-danger" style="margin-bottom: 2rem; background: #ff4d4d; border: none; border-radius: 50px; padding: 10px 25px;">
            <i class="fa fa-stop-circle"></i> Stop Scanner
        </button>
    </div>
    
    <div id="result" class="card" style="display: none; margin-bottom: 2rem; border-radius: 20px; overflow: hidden; animation: slideUp 0.3s ease-out;">
        <!-- Results will be injected here -->
    </div>

    <button id="restart-btn" class="btn btn-primary" style="display: none; margin: 0 auto 4rem; padding: 15px 40px; font-size: 1.1rem; border-radius: 50px;">
        <i class="fa fa-qrcode"></i> Scan Next Ticket
    </button>

    <!-- Scan History Section -->
    <div class="card" style="margin-top: 2rem; text-align: left; padding: 1.5rem; border-radius: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 10px;">
            <h3 style="margin: 0; font-size: 1.2rem; font-weight: 800;">
                <i class="fa fa-history" style="color: var(--secondary-color);"></i> All Scan Activity
                <span style="background: var(--secondary-color); color: #fff; padding: 2px 10px; border-radius: 20px; font-size: 0.8rem; margin-left: 5px;"><?php echo $scan_count; ?></span>
            </h3>
            
            <form method="GET" id="filterForm">
                <select name="hours" onchange="this.form.submit()" style="padding: 8px 12px; border-radius: 10px; border: 1px solid #ddd; font-size: 0.85rem; background: #fff;">
                    <option value="1" <?php echo $filter_hours == 1 ? 'selected' : ''; ?>>Past 1 Hour</option>
                    <option value="2" <?php echo $filter_hours == 2 ? 'selected' : ''; ?>>Past 2 Hours</option>
                    <option value="6" <?php echo $filter_hours == 6 ? 'selected' : ''; ?>>Past 6 Hours</option>
                    <option value="12" <?php echo $filter_hours == 12 ? 'selected' : ''; ?>>Past 12 Hours</option>
                    <option value="24" <?php echo $filter_hours == 24 ? 'selected' : ''; ?>>Past 24 Hours</option>
                    <option value="168" <?php echo $filter_hours == 168 ? 'selected' : ''; ?>>Past 7 Days</option>
                </select>
            </form>
        </div>

        <div style="max-height: 400px; overflow-y: auto;">
            <?php if ($recent_scans): ?>
                <div style="display: grid; gap: 10px;">
                    <?php foreach ($recent_scans as $scan): ?>
                        <div style="padding: 12px; background: #f8fafc; border-radius: 12px; border: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <div style="font-weight: 700; color: #1e293b; font-size: 0.9rem;">#<?php echo htmlspecialchars($scan['t_id']); ?> - <?php echo htmlspecialchars($scan['attendee']); ?></div>
                                <div style="font-size: 0.75rem; color: #64748b; margin-top: 2px;">
                                    <?php echo htmlspecialchars($scan['event_title']); ?> • <span style="color: var(--secondary-color); font-weight: 600;">By <?php echo htmlspecialchars($scan['scanner_name']); ?></span>
                                </div>
                            </div>
                            <div style="text-align: right; font-size: 0.75rem; color: #94a3b8;">
                                <div style="font-weight: 600; color: #475569;"><?php echo date('H:i:s', strtotime($scan['scanned_at'])); ?></div>
                                <div><?php echo date('M d', strtotime($scan['scanned_at'])); ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 2rem; color: #94a3b8;">
                    <i class="fa fa-info-circle fa-2x" style="opacity: 0.2; margin-bottom: 10px;"></i>
                    <p>No scans found for this period.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
    @keyframes slideUp {
        from { transform: translateY(20px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }
    .status-badge {
        display: inline-block;
        padding: 5px 15px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
    }
    .status-success { background: #dcfce7; color: #166534; }
    .status-error { background: #fee2e2; color: #991b1b; }
</style>

<!-- QR Scanner Library -->
<script src="https://unpkg.com/html5-qrcode"></script>

<script>
    const html5QrCode = new Html5Qrcode("reader");
    const resultDiv = document.getElementById('result');
    const restartBtn = document.getElementById('restart-btn');
    const startScreen = document.getElementById('start-screen');
    const scannerContainer = document.getElementById('scanner-container');
    const startBtn = document.getElementById('start-camera-btn');
    const stopBtn = document.getElementById('stop-camera-btn');
    const fileInput = document.getElementById('qr-file-input');
    const cameraSelect = document.getElementById('camera-selection');
    const cameraSelectContainer = document.getElementById('camera-selection-container');
    const secureWarning = document.getElementById('secure-context-warning');

    // Check for secure context
    if (!window.isSecureContext && location.hostname !== "localhost" && location.hostname !== "127.0.0.1") {
        secureWarning.style.display = 'block';
    }

    const config = { 
        fps: 20, 
        qrbox: { width: 250, height: 250 },
        aspectRatio: 1.0
    };

    const onScanSuccess = (decodedText, decodedResult) => {
        try {
            const audio = new Audio('../assets/success.mp3');
            audio.play();
        } catch(e) {}

        stopScanner().then(() => {
            validateTicket(decodedText);
        });
    };

    const startScanner = () => {
        startScreen.style.display = 'none';
        resultDiv.style.display = 'none';
        restartBtn.style.display = 'none';
        scannerContainer.style.display = 'block';

        // Try to get cameras first for better control
        Html5Qrcode.getCameras().then(cameras => {
            if (cameras && cameras.length > 0) {
                cameraSelectContainer.style.display = 'block';
                cameraSelect.innerHTML = cameras.map(cam => `<option value="${cam.id}">${cam.label}</option>`).join('');
                
                // Prefer back camera if available
                const backCamera = cameras.find(cam => cam.label.toLowerCase().includes('back') || cam.label.toLowerCase().includes('rear'));
                const cameraId = backCamera ? backCamera.id : cameras[0].id;
                cameraSelect.value = cameraId;

                return html5QrCode.start(cameraId, config, onScanSuccess);
            } else {
                // Fallback to default
                return html5QrCode.start({ facingMode: "environment" }, config, onScanSuccess);
            }
        }).catch(err => {
            console.error("Unable to start scanning.", err);
            
            // Final attempt with simplest config
            html5QrCode.start({ facingMode: "environment" }, config, onScanSuccess)
                .catch(finalErr => {
                    scannerContainer.style.display = 'none';
                    startScreen.style.display = 'block';
                    
                    let errorMsg = "Camera access denied.";
                    if (finalErr.includes("NotAllowedError") || finalErr.includes("Permission denied")) {
                        errorMsg = "Camera permission denied. Please allow camera access in your browser settings and refresh. \n\nTip: If you are not using HTTPS, many browsers block the camera.";
                    } else if (finalErr.includes("NotFoundError")) {
                        errorMsg = "No camera found on this device.";
                    }
                    alert(errorMsg);
                });
        });
    };

    const stopScanner = () => {
        if (html5QrCode.getState() === Html5QrcodeScannerState.SCANNING || 
            html5QrCode.getState() === Html5QrcodeScannerState.PAUSED) {
            return html5QrCode.stop().then(() => {
                scannerContainer.style.display = 'none';
            }).catch(err => {
                console.warn("Error stopping scanner", err);
                scannerContainer.style.display = 'none';
            });
        }
        scannerContainer.style.display = 'none';
        return Promise.resolve();
    };

    // Handle File Selection
    fileInput.addEventListener('change', e => {
        if (e.target.files.length === 0) return;
        
        const imageFile = e.target.files[0];
        startScreen.style.display = 'none';
        resultDiv.innerHTML = `<div style="padding: 2rem;"><i class="fa fa-spinner fa-spin fa-2x"></i><br><p>Processing image...</p></div>`;
        resultDiv.style.display = 'block';

        html5QrCode.scanFile(imageFile, true)
            .then(decodedText => {
                validateTicket(decodedText);
            })
            .catch(err => {
                console.error("Error scanning file", err);
                alert("Could not find a valid QR code in this image. Please try a clearer photo.");
                startScreen.style.display = 'block';
                resultDiv.style.display = 'none';
            });
    });

    // Handle Camera Change
    cameraSelect.addEventListener('change', () => {
        html5QrCode.stop().then(() => {
            html5QrCode.start(cameraSelect.value, config, onScanSuccess);
        });
    });

    const validateTicket = (ticketUrl) => {
        resultDiv.innerHTML = `
            <div style="padding: 3rem; text-align: center;">
                <div class="fa-3x" style="color: var(--secondary-color);">
                    <i class="fa fa-circle-notch fa-spin"></i>
                </div>
                <p style="margin-top: 1.5rem; font-weight: 600; color: #4a5568;">Verifying Ticket Integrity...</p>
            </div>
        `;
        resultDiv.style.display = 'block';

        // Extract ID if it's a full URL or just the ID
        let fetchUrl = ticketUrl;
        if (!ticketUrl.includes('scan')) {
            // If it's just the ID, construct the URL
            fetchUrl = `../scan?id=${ticketUrl}`;
        }

        fetch(fetchUrl, { 
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(response => response.json())
            .then(data => {
                let statusIcon = data.success ? 
                    '<div style="background: #ecfdf5; width: 80px; height: 80px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem;"><i class="fa fa-check" style="color: #10b981; font-size: 2.5rem;"></i></div>' : 
                    '<div style="background: #fef2f2; width: 80px; height: 80px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem;"><i class="fa fa-times" style="color: #ef4444; font-size: 2.5rem;"></i></div>';
                
                resultDiv.innerHTML = `
                    <div style="padding: 2rem 1.5rem;">
                        ${statusIcon}
                        <h2 style="color: ${data.success ? '#065f46' : '#991b1b'}; margin-bottom: 0.5rem; font-weight: 800; font-size: 1.5rem;">${data.message}</h2>
                        <p style="color: #666; margin-bottom: 2rem;">${data.ticket_status || ''}</p>
                        
                        <div style="text-align: left; background: #f9fafb; padding: 1.5rem; border-radius: 15px; border: 1px solid #e5e7eb;">
                            <div style="display: grid; gap: 12px;">
                                <div>
                                    <label style="display: block; font-size: 0.7rem; color: #9ca3af; text-transform: uppercase; font-weight: 700;">Event Name</label>
                                    <p style="font-weight: 700; color: #1f2937;">${data.event_title || 'Unknown Event'}</p>
                                </div>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                                    <div>
                                        <label style="display: block; font-size: 0.7rem; color: #9ca3af; text-transform: uppercase; font-weight: 700;">Ticket ID</label>
                                        <p style="font-family: monospace; font-weight: 600; font-size: 0.9rem;">#${data.ticket_id || '---'}</p>
                                    </div>
                                    <div>
                                        <label style="display: block; font-size: 0.7rem; color: #9ca3af; text-transform: uppercase; font-weight: 700;">Type</label>
                                        <span class="status-badge ${data.success ? 'status-success' : 'status-error'}">${data.ticket_type || 'Regular'}</span>
                                    </div>
                                </div>
                                <hr style="border: none; border-top: 1px dashed #d1d5db; margin: 5px 0;">
                                <div>
                                    <label style="display: block; font-size: 0.7rem; color: #9ca3af; text-transform: uppercase; font-weight: 700;">Attendee</label>
                                    <p style="font-weight: 700; color: #111827;">${data.attendee || 'Guest'}</p>
                                    <p style="font-size: 0.85rem; color: #6b7280;">${data.email || ''}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                restartBtn.style.display = 'block';
            })
            .catch(error => {
                resultDiv.innerHTML = `
                    <div style="padding: 3rem 2rem; color: #991b1b;">
                        <i class="fa fa-exclamation-triangle fa-3x" style="margin-bottom: 1.5rem;"></i>
                        <h3 style="font-weight: 800;">Connection Error</h3>
                        <p style="margin-top: 1rem; color: #7f1d1d;">Could not reach the server. Please check your internet connection.</p>
                    </div>
                `;
                restartBtn.style.display = 'block';
            });
    };

    startBtn.addEventListener('click', startScanner);
    stopBtn.addEventListener('click', stopScanner);
    restartBtn.addEventListener('click', startScanner);
</script>

<?php include_once 'includes/footer.php'; ?>
