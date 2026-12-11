<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Scan QR Code</title>
<meta name="viewport" content="width=device-width,initial-scale=1">

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<?php
// Initialize user data
date_default_timezone_set('Asia/Manila');
session_start();
require_once __DIR__ . '/../../helpers/session_helper.php';
require_role('faculty');

require_once __DIR__ . '/../../models/UserModel.php';
require_once __DIR__ . '/../../models/ScheduleModel.php';
require_once __DIR__ . '/../../config/database.php';

$userModel = new UserModel();
$scheduleModel = new ScheduleModel();
$db = new Database();
$conn = $db->getConnection();

$faculty_id = current_user_id();

if (!$faculty_id) {
    header("Location: /facoms/app/views/auth/login.php");
    exit;
}

$user = $userModel->getById($faculty_id);
if (!$user) {
    header("Location: /facoms/app/views/auth/login.php");
    exit;
}

// 🔹 Check if faculty is currently holding a class
$today = date('l');
$todayDate = date('Y-m-d');
$nowTime = date('H:i:s');

$query = "SELECT * FROM schedules WHERE faculty_id = :faculty_id AND day = :day ORDER BY time_start ASC";
$stmt = $conn->prepare($query);
$stmt->execute([':faculty_id' => $faculty_id, ':day' => $today]);
$schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

$currentClass = null;
$isHoldingClass = false;

if ($schedules) {
    foreach ($schedules as $sched) {
        $sstart = $sched['time_start'];
        $send = $sched['time_end'];
        
        // Check if class has started
        $chkStart = $conn->prepare("SELECT COUNT(*) FROM attendance_logs WHERE faculty_id=:fid AND schedule_id=:sid AND DATE(`timestamp`)=:d AND action='Start'");
        $chkStart->execute([':fid'=>$faculty_id, ':sid'=>$sched['id'], ':d'=>$todayDate]);
        $hasStart = intval($chkStart->fetchColumn() ?: 0) > 0;
        
        // Check if class has ended
        $chkEnd = $conn->prepare("SELECT COUNT(*) FROM attendance_logs WHERE faculty_id=:fid AND schedule_id=:sid AND DATE(`timestamp`)=:d AND action='End'");
        $chkEnd->execute([':fid'=>$faculty_id, ':sid'=>$sched['id'], ':d'=>$todayDate]);
        $hasEnd = intval($chkEnd->fetchColumn() ?: 0) > 0;
        
        $startTs = strtotime($sstart);
        $endTs = strtotime($send);
        $nowTs = strtotime($nowTime);
        
        // Currently holding class if started and not yet ended and now inside schedule
        if ($hasStart && !$hasEnd && $nowTs >= $startTs && $nowTs < $endTs) {
            $currentClass = $sched;
            $isHoldingClass = true;
            break;
        }
    }
}

// Get room info if holding class
$roomInfo = null;
if ($isHoldingClass && $currentClass) {
    $roomStmt = $conn->prepare("SELECT * FROM rooms WHERE id=:room_id");
    $roomStmt->execute([':room_id' => $currentClass['room_id']]);
    $roomInfo = $roomStmt->fetch(PDO::FETCH_ASSOC);
}
?>
<style>
*{box-sizing:border-box;margin:0;padding:0;}
body{
    font-family:"Poppins",Arial,sans-serif;
    background:#f4f7f9;
    color:#15384f;
    padding:12px;
    min-height:100vh;
}
.header{
    background:#1e3557;
    color:#fff;
    padding:20px;
    border-radius:12px;
    margin-bottom:20px;
    display:flex;
    align-items:center;
    justify-content:space-between;
}
.header-title{
    font-size:1.3rem;
    font-weight:700;
}
.header-subtitle{
    font-size:0.9rem;
    color:rgba(255,255,255,0.8);
}
.card{
    background:#fff;
    padding:20px;
    border-radius:12px;
    box-shadow:0 8px 24px rgba(21,56,79,0.06);
    margin-bottom:20px;
    max-width:600px;
    margin-left:auto;
    margin-right:auto;
}
.tabs{
    display:flex;
    gap:10px;
    margin-bottom:20px;
    border-bottom:2px solid #f0f0f0;
}
.tab{
    padding:10px 16px;
    background:none;
    border:none;
    cursor:pointer;
    font-weight:700;
    color:#999;
    font-family:"Poppins",sans-serif;
    font-size:1rem;
    transition:0.3s;
    border-bottom:3px solid transparent;
    margin-bottom:-2px;
}
.tab.active{
    color:#d9a24a;
    border-bottom-color:#d9a24a;
}
.tab:hover{
    color:#1e3557;
}
.tab-content{
    display:none;
}
.tab-content.active{
    display:block;
}
video{
    width:100%;
    border-radius:12px;
    background:#000;
    filter:brightness(1.4) contrast(1.2);
    margin-bottom:16px;
}
.status{
    margin-top:10px;
    padding:12px;
    border-radius:8px;
    font-weight:600;
    background:#f0f0f0;
}
.status.success{
    background:#d4edda;
    color:#155724;
    border:1px solid #c3e6cb;
}
.status.error{
    background:#f8d7da;
    color:#721c24;
    border:1px solid #f5c6cb;
}
.status.warning{
    background:#fff3cd;
    color:#856404;
    border:1px solid #ffeeba;
}
.status.info{
    background:#d1ecf1;
    color:#0c5460;
    border:1px solid #bee5eb;
}
.form-group{
    margin-bottom:16px;
}
.form-group label{
    display:block;
    margin-bottom:6px;
    font-weight:700;
    color:#1e3557;
}
.form-group input{
    width:100%;
    padding:10px 12px;
    border:1px solid #e5e7eb;
    border-radius:8px;
    font-family:"Poppins",sans-serif;
    font-size:1rem;
}
.form-group input:focus{
    outline:none;
    border-color:#d9a24a;
    box-shadow:0 0 0 3px rgba(217,162,74,0.1);
}
.form-hint{
    font-size:0.85rem;
    color:#6b7280;
    margin-top:4px;
}
.btn{
    padding:10px 16px;
    border-radius:8px;
    background:#1e3557;
    color:#fff;
    border:none;
    cursor:pointer;
    margin-top:10px;
    font-weight:700;
    font-family:"Poppins",sans-serif;
    transition:0.3s;
    display:inline-flex;
    align-items:center;
    gap:8px;
}
.btn:hover{
    background:#d9a24a;
    color:#1e3557;
}
.btn:disabled{
    background:#ccc;
    cursor:not-allowed;
    color:#666;
}
.btn-block{
    display:block;
    width:100%;
    text-align:center;
}
.btn-secondary{
    background:#6b7280;
}
.btn-secondary:hover{
    background:#4b5563;
}
.btn-danger{
    background:#dc3545;
}
.btn-danger:hover{
    background:#c82333;
}
.info-box{
    background:#e3f2fd;
    border-left:4px solid #2196f3;
    padding:12px;
    border-radius:6px;
    margin-bottom:16px;
    font-size:0.95rem;
    color:#1565c0;
}
.active-class-info{
    background:#d4edda;
    border:1px solid #c3e6cb;
    padding:12px;
    border-radius:8px;
    margin-bottom:16px;
    color:#155724;
}
.active-class-info h3{
    margin-bottom:8px;
}
.active-class-info p{
    margin:6px 0;
}

/* Modal Styles */
.modal{
    display:none;
    position:fixed;
    z-index:1000;
    left:0;
    top:0;
    width:100%;
    height:100%;
    background-color:rgba(0,0,0,0.5);
    align-items:center;
    justify-content:center;
}
.modal.show{
    display:flex;
}
.modal-content{
    background-color:#fefefe;
    padding:20px;
    border-radius:12px;
    width:90%;
    max-width:400px;
    text-align:center;
    box-shadow:0 4px 20px rgba(0,0,0,0.3);
}
.modal-content h2{
    color:#1e3557;
    margin-bottom:16px;
    font-size:1.3rem;
}
.modal-content p{
    color:#666;
    margin-bottom:20px;
    line-height:1.5;
}
.modal-buttons{
    display:flex;
    gap:10px;
    justify-content:center;
}
.modal-buttons button{
    padding:10px 20px;
    border:none;
    border-radius:8px;
    cursor:pointer;
    font-weight:600;
    font-family:"Poppins",sans-serif;
    transition:0.3s;
}
.modal-buttons .confirm-btn{
    background:#d9a24a;
    color:#1e3557;
}
.modal-buttons .confirm-btn:hover{
    background:#c8942f;
}
.modal-buttons .cancel-btn{
    background:#e5e7eb;
    color:#1e3557;
}
.modal-buttons .cancel-btn:hover{
    background:#d1d5db;
}

@media (max-width:600px){
    .tabs{flex-direction:column;}
    .header{flex-direction:column;align-items:flex-start;}
    .modal-content{width:95%;}
}
</style>
</head>
<body>

<div class="header">
    <div>
        <div class="header-title"><?= $isHoldingClass ? 'End Class' : 'Start Class' ?></div>
        <div class="header-subtitle">Faculty: <?= htmlspecialchars($user['first_name'].' '.$user['last_name']); ?></div>
    </div>
</div>

<div class="card">
    <?php if ($isHoldingClass && $currentClass): ?>
        <!-- CURRENTLY HOLDING A CLASS -->
        <div class="active-class-info">
            <h3><i class="fa-solid fa-circle-check"></i> Class in Progress</h3>
            <p><strong><?= htmlspecialchars($currentClass['course_title']) ?></strong></p>
            <p>
                <?= date('g:i A', strtotime($currentClass['time_start'])) ?> - 
                <?= date('g:i A', strtotime($currentClass['time_end'])) ?>
            </p>
            <?php if ($roomInfo): ?>
            <p>Room: <?= htmlspecialchars($roomInfo['building'] . ' ' . $roomInfo['room_number']) ?></p>
            <?php endif; ?>
        </div>

        <div class="info-box">
            <i class="fa-solid fa-info-circle"></i> 
            To end this class, click the button below. You can scan the room's QR code or enter the room location manually.
        </div>

        <div class="tabs">
            <button class="tab active" data-tab="qr-end-tab" onclick="switchTab('qr-end-tab')">
                <i class="fa-solid fa-qrcode"></i> Scan QR
            </button>
            <button class="tab" data-tab="manual-end-tab" onclick="switchTab('manual-end-tab')">
                <i class="fa-solid fa-keyboard"></i> Manual Input
            </button>
        </div>

        <!-- QR Scanner for ending class -->
        <div id="qr-end-tab" class="tab-content active">
            <button class="btn btn-block btn-danger" onclick="showEndClassConfirmation()">
                <i class="fa-solid fa-stop-circle"></i> End Class
            </button>
            <div id="end-class-scanner" style="display:none;margin-top:20px;padding-top:20px;border-top:2px solid #f0f0f0;">
                <h3 style="margin-bottom:16px;color:#1e3557;">Scan Room QR Code to Confirm</h3>
                <video id="video" playsinline></video>
                <div id="qr-status" class="status info">Initializing camera…</div>
                <button class="btn btn-block btn-secondary" onclick="toggleCamera()">
                    <i class="fa-solid fa-camera"></i> <span id="camera-toggle-text">Stop Camera</span>
                </button>
                <button class="btn btn-block" style="background:#999;margin-top:10px;" onclick="cancelEndClass()">
                    <i class="fa-solid fa-times"></i> Cancel
                </button>
            </div>
        </div>

        <!-- Manual Input for ending class -->
        <div id="manual-end-tab" class="tab-content">
            <h3 style="margin-bottom:16px;color:#1e3557;">Enter Room Location to End Class</h3>
            <div class="form-group">
                <label>Building Name</label>
                <input type="text" id="manual-end-building" placeholder="e.g., ICT, Science Block" />
                <div class="form-hint">Enter the building name</div>
            </div>
            <div class="form-group">
                <label>Room Number</label>
                <input type="text" id="manual-end-room" placeholder="e.g., 102, 205" />
                <div class="form-hint">Enter the room number</div>
            </div>
            <button class="btn btn-block btn-danger" onclick="submitManualEndInput()">
                <i class="fa-solid fa-stop-circle"></i> End Class
            </button>
            <div id="manual-end-status" class="status" style="display:none;margin-top:16px;"></div>
        </div>

        <!-- Back Button at Bottom -->
        <button class="btn btn-block" style="margin-top:16px;background:#6b7280" onclick="window.location.href='/facoms/app/views/faculty/dashboard.php'">
            <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
        </button>

    <?php else: ?>
        <!-- NOT HOLDING A CLASS - SHOW SCAN QR OR MANUAL INPUT -->
        <div class="tabs">
            <button class="tab active" data-tab="qr-tab" onclick="switchTab('qr-tab')">
                <i class="fa-solid fa-qrcode"></i> Scan QR
            </button>
            <button class="tab" data-tab="manual-tab" onclick="switchTab('manual-tab')">
                <i class="fa-solid fa-keyboard"></i> Manual Input
            </button>
        </div>

        <!-- QR Scanner Tab -->
        <div id="qr-tab" class="tab-content active">
            <div class="info-box">
                <i class="fa-solid fa-info-circle"></i> 
                Point your camera at the room's QR code to start the class.
            </div>
            <video id="video" playsinline></video>
            <div id="qr-status" class="status info">Initializing camera…</div>
            <button class="btn btn-block btn-secondary" onclick="toggleCamera()">
                <i class="fa-solid fa-camera"></i> <span id="camera-toggle-text">Stop Camera</span>
            </button>
        </div>

        <!-- Manual Input Tab -->
        <div id="manual-tab" class="tab-content">
            <div class="info-box">
                <i class="fa-solid fa-info-circle"></i> 
                Enter your room location to start the class.
            </div>
            <h3 style="margin-bottom:16px;color:#1e3557;">Enter Room Location</h3>
            <div class="form-group">
                <label>Building Name</label>
                <input type="text" id="manual-building" placeholder="e.g., ICT, Science Block" />
                <div class="form-hint">Enter the building name</div>
            </div>
            <div class="form-group">
                <label>Room Number</label>
                <input type="text" id="manual-room" placeholder="e.g., 102, 205" />
                <div class="form-hint">Enter the room number</div>
            </div>
            <button class="btn btn-block" onclick="submitManualInput()">
                <i class="fa-solid fa-check"></i> Submit
            </button>
            <div id="manual-status" class="status" style="display:none;margin-top:16px;"></div>
        </div>

        <!-- Back Button at Bottom -->
        <button class="btn btn-block" style="margin-top:16px;background:#6b7280" onclick="window.location.href='/facoms/app/views/faculty/dashboard.php'">
            <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
        </button>
    <?php endif; ?>
</div>

<!-- Confirmation Modal for End Class -->
<div id="endClassModal" class="modal">
    <div class="modal-content">
        <h2><i class="fa-solid fa-exclamation-circle" style="color:#d9a24a;"></i> Confirm End Class</h2>
        <p>Are you sure you want to end this class? You will need to scan the room's QR code to confirm.</p>
        <div class="modal-buttons">
            <button class="cancel-btn" onclick="closeEndClassConfirmation()">Cancel</button>
            <button class="confirm-btn" onclick="proceedToScanEnd()">Proceed</button>
        </div>
    </div>
</div>

<!-- Success Modal -->
<div id="successModal" class="modal">
    <div class="modal-content">
        <h2><i class="fa-solid fa-check-circle" style="color:#2fa14a;"></i> Class Ended Successfully</h2>
        <p>Your class has been ended and attendance has been recorded.</p>
        <div class="modal-buttons">
            <button class="confirm-btn" onclick="redirectToDashboard()">Go to Dashboard</button>
        </div>
    </div>
</div>

<script src="../../../public/assets/js/jsQR.min.js"></script>

<script>
const video = document.getElementById('video');
let scanning = false;
let cameraActive = false;
let scanMode = 'start'; // 'start' or 'end'
let currentScheduleId = <?= $isHoldingClass && $currentClass ? $currentClass['id'] : 'null' ?>;
const isHoldingClass = <?= json_encode($isHoldingClass) ?>;

function getQRStatusElement(){
    return document.getElementById('qr-status');
}

function switchTab(tabName){
    document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
    document.querySelectorAll('.tab').forEach(el => el.classList.remove('active'));
    
    document.getElementById(tabName).classList.add('active');
    document.querySelector(`[data-tab="${tabName}"]`).classList.add('active');
    
    if(tabName === 'qr-tab' && !cameraActive){
        scanMode = 'start';
        startCamera();
    }
    if(tabName === 'qr-end-tab' && !cameraActive){
        scanMode = 'end';
        startCamera();
    }
}

function toggleCamera(){
    if(cameraActive){
        stopCamera();
    }else{
        startCamera();
    }
}

function stopCamera(){
    scanning = false;
    cameraActive = false;
    if(video.srcObject){
        const tracks = video.srcObject.getTracks();
        tracks.forEach(track => track.stop());
        video.srcObject = null;
    }
    if(document.getElementById('camera-toggle-text')){
        document.getElementById('camera-toggle-text').innerText = 'Start Camera';
    }
}

async function startCamera(){
    try{
        scanning = true;
        cameraActive = true;
        
        const statusEl = getQRStatusElement();
        statusEl.className = 'status info';
        statusEl.innerText = '⏳ Initializing camera...';
        
        const constraints = {
            video:{
                facingMode:{ ideal:'environment' },
                width:{ ideal:1280 },
                height:{ ideal:720 }
            },
            audio:false
        };
        
        const stream = await navigator.mediaDevices.getUserMedia(constraints);
        video.srcObject = stream;
        
        // Wait for video to be properly loaded
        await new Promise((resolve, reject) => {
            const loadedHandler = () => {
                video.removeEventListener('loadedmetadata', loadedHandler);
                resolve();
            };
            video.addEventListener('loadedmetadata', loadedHandler);
            video.play().catch(reject);
        });

        const track = stream.getVideoTracks()[0];
        if (!track) {
            throw new Error('No video track available from camera');
        }
        
        // Try to enable torch if available
        try {
            const caps = track.getCapabilities && track.getCapabilities();
            if(caps && caps.torch){
                await track.applyConstraints({ advanced:[{ torch:true }] });
            }
        } catch(torchErr) {
            // Torch not supported, continue anyway
        }

        statusEl.className = 'status info';
        statusEl.innerHTML = '<i class="fa-solid fa-camera"></i> 📹 Camera ready — point at QR code';
        scanLoop();

    }catch(err){
        const statusEl = getQRStatusElement();
        statusEl.className = 'status error';
        
        let errorMsg = '';
        if (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError') {
            errorMsg = '🔒 Camera permission denied. Please allow camera access in your browser settings.';
        } else if (err.name === 'NotFoundError') {
            errorMsg = '📷 No camera device found on this device.';
        } else if (err.name === 'NotReadableError') {
            errorMsg = '⚠️ Camera is already in use by another application. Please close other apps using the camera.';
        } else if (err.name === 'TypeError') {
            errorMsg = '⚠️ getUserMedia not supported. Please use manual input instead.';
        } else {
            errorMsg = '❌ Camera error: ' + err.message;
        }
        
        statusEl.innerHTML = errorMsg + ' <br><br><strong>Alternative:</strong> Use the <strong>Manual Input</strong> tab instead.';
        cameraActive = false;
        scanning = false;
    }
}

function scanLoop(){
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d', { willReadFrequently:true });

    function tick(){
        if(!scanning || !cameraActive) return;

        if(video.readyState === video.HAVE_ENOUGH_DATA){
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;

            ctx.drawImage(video,0,0,canvas.width,canvas.height);
            const img = ctx.getImageData(0,0,canvas.width,canvas.height);

            const code = jsQR(
                img.data,
                img.width,
                img.height,
                { inversionAttempts:'attemptBoth' }
            );

            if(code){
                scanning = false;
                const statusEl = getQRStatusElement();
                statusEl.className = 'status info';
                statusEl.innerText = '✓ QR detected — validating...';
                
                if(scanMode === 'start'){
                    validateStartQR(code.data);
                } else if(scanMode === 'end'){
                    validateEndQR(code.data);
                }
                return;
            }
        }
        requestAnimationFrame(tick);
    }
    tick();
}

function validateStartQR(qr){
    const qrText = String(qr).trim();

    fetch(
        '/facoms/app/controllers/FacultyController.php?action=start_class_scan',
        {
            method:'POST',
            credentials:'same-origin',
            headers:{ 'Content-Type':'application/json' },
            body:JSON.stringify({ scanned: qrText })
        }
    )
    .then(res => res.json())
    .then(data => {
        const statusEl = getQRStatusElement();
        
        if(data.ok){
            statusEl.className = 'status success';
            statusEl.innerHTML = `<i class="fa-solid fa-check-circle"></i> ✅ ${data.message}`;
            stopCamera();
            currentScheduleId = data.schedule_id;
            
            setTimeout(() => {
                window.location.href = '/facoms/app/views/faculty/dashboard.php?msg=Class+started';
            }, 2000);
        }else{
            statusEl.className = 'status error';
            statusEl.innerHTML = `<i class="fa-solid fa-exclamation-circle"></i> ❌ ${data.message}`;
            
            setTimeout(()=>{
                if(cameraActive && !scanning){
                    scanning = true;
                    statusEl.className = 'status info';
                    statusEl.innerHTML = '<i class="fa-solid fa-camera"></i> 📹 Camera ready — try another QR code';
                    scanLoop();
                }
            }, 3000);
        }
    })
    .catch(e=>{
        const statusEl = getQRStatusElement();
        statusEl.className = 'status error';
        statusEl.innerHTML = '<i class="fa-solid fa-exclamation-triangle"></i> ❌ Server error. Reloading...';
        setTimeout(()=>location.reload(),2000);
    });
}

function validateEndQR(qr){
    fetch(
        '/facoms/app/controllers/FacultyController.php?action=end_class_scan',
        {
            method:'POST',
            credentials:'same-origin',
            headers:{ 'Content-Type':'application/json' },
            body:JSON.stringify({ scanned:qr, schedule_id: currentScheduleId })
        }
    )
    .then(res => res.json())
    .then(data => {
        const statusEl = getQRStatusElement();
        
        if(data.ok){
            statusEl.className = 'status success';
            statusEl.innerHTML = `<i class="fa-solid fa-check-circle"></i> ✅ ${data.message}`;
            stopCamera();
            
            setTimeout(() => {
                document.getElementById('successModal').classList.add('show');
            }, 1000);
        }else{
            statusEl.className = 'status error';
            statusEl.innerHTML = `<i class="fa-solid fa-exclamation-circle"></i> ❌ ${data.message}`;
            
            setTimeout(()=>{
                if(cameraActive && !scanning){
                    scanning = true;
                    statusEl.className = 'status info';
                    statusEl.innerHTML = '<i class="fa-solid fa-camera"></i> 📹 Camera ready — scan the correct QR code';
                    scanLoop();
                }
            }, 3000);
        }
    })
    .catch(e=>{
        const statusEl = getQRStatusElement();
        statusEl.className = 'status error';
        statusEl.innerHTML = '<i class="fa-solid fa-exclamation-triangle"></i> ❌ Server error. Reloading...';
        setTimeout(()=>location.reload(),2000);
    });
}

function submitManualInput(){
    const building = document.getElementById('manual-building').value.trim();
    const room = document.getElementById('manual-room').value.trim();
    const manualStatus = document.getElementById('manual-status');
    
    if(!building || !room){
        manualStatus.style.display = 'block';
        manualStatus.className = 'status error';
        manualStatus.innerText = '✗ Please enter both building and room number';
        return;
    }
    
    manualStatus.style.display = 'block';
    manualStatus.className = 'status info';
    manualStatus.innerText = '⏳ Processing...';
    
    fetch(
        '/facoms/app/controllers/FacultyController.php?action=start_class_manual',
        {
            method:'POST',
            credentials:'same-origin',
            headers:{ 'Content-Type':'application/json' },
            body:JSON.stringify({ building, room })
        }
    )
    .then(res => res.json())
    .then(data => {
        if(data.ok){
            manualStatus.className = 'status success';
            manualStatus.innerHTML = `<i class="fa-solid fa-check-circle"></i> ${data.message}`;
            document.getElementById('manual-building').value = '';
            document.getElementById('manual-room').value = '';
            currentScheduleId = data.schedule_id;
            
            setTimeout(()=>{
                window.location.href = '/facoms/app/views/faculty/dashboard.php?msg=Class+started';
            }, 1000);
        }else{
            manualStatus.className = 'status error';
            manualStatus.innerHTML = `<i class="fa-solid fa-exclamation-circle"></i> ${data.message}`;
        }
    })
    .catch(e=>{
        manualStatus.className = 'status error';
        manualStatus.innerText = '❌ Server error';
    });
}

function submitManualEndInput(){
    const building = document.getElementById('manual-end-building').value.trim();
    const room = document.getElementById('manual-end-room').value.trim();
    const manualStatus = document.getElementById('manual-end-status');
    
    if(!building || !room){
        manualStatus.style.display = 'block';
        manualStatus.className = 'status error';
        manualStatus.innerText = '✗ Please enter both building and room number';
        return;
    }
    
    manualStatus.style.display = 'block';
    manualStatus.className = 'status info';
    manualStatus.innerText = '⏳ Processing...';
    
    fetch(
        '/facoms/app/controllers/FacultyController.php?action=end_class_manual',
        {
            method:'POST',
            credentials:'same-origin',
            headers:{ 'Content-Type':'application/json' },
            body:JSON.stringify({ building, room, schedule_id: currentScheduleId })
        }
    )
    .then(res => res.json())
    .then(data => {
        if(data.ok){
            manualStatus.className = 'status success';
            manualStatus.innerHTML = `<i class="fa-solid fa-check-circle"></i> ${data.message}`;
            document.getElementById('manual-end-building').value = '';
            document.getElementById('manual-end-room').value = '';
            
            setTimeout(()=>{
                window.location.href = '/facoms/app/views/faculty/dashboard.php?msg=Class+ended';
            }, 1000);
        }else{
            manualStatus.className = 'status error';
            manualStatus.innerHTML = `<i class="fa-solid fa-exclamation-circle"></i> ${data.message}`;
        }
    })
    .catch(e=>{
        manualStatus.className = 'status error';
        manualStatus.innerText = '❌ Server error';
    });
}

function showEndClassConfirmation(){
    document.getElementById('endClassModal').classList.add('show');
}

function closeEndClassConfirmation(){
    document.getElementById('endClassModal').classList.remove('show');
}

function proceedToScanEnd(){
    closeEndClassConfirmation();
    document.getElementById('end-class-scanner').style.display = 'block';
    scanMode = 'end';
    startCamera();
}

function cancelEndClass(){
    stopCamera();
    document.getElementById('end-class-scanner').style.display = 'none';
    scanMode = 'start';
}

function redirectToDashboard(){
    window.location.href = '/facoms/app/views/faculty/dashboard.php?msg=Class+ended';
}

// Initialize camera on page load only if not holding class
<?php if (!$isHoldingClass): ?>
    window.addEventListener('load', () => {
        scanMode = 'start';
        startCamera();
    });
<?php endif; ?>
</script>

</body>
</html>