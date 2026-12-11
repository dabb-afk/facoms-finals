<?php
// =============================================
// QR Scan Entry Page
// =============================================

// Include required files
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/session_helper.php';
require_once __DIR__ . '/../app/controllers/ScanController.php';

// Make sure user is logged in (faculty only)
require_login();

$room_id = intval($_GET['room_id'] ?? 0);
if (!$room_id) {
    echo "<script>alert('❌ Invalid QR code.'); window.location.href='/facoms/app/views/faculty/dashboard.php';</script>";
    exit;
}

// Process scan
$controller = new ScanController();
$result = $controller->scanRoom($room_id);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>QR Scan Result</title>
    <link rel="stylesheet" href="/facoms/public/assets/css/scan_result.css">
</head>
<body>
    <div class="scan-container">
        <?php if (isset($result['error'])): ?>
            <div class="scan-box error">
                <h2>❌ Scan Failed</h2>
                <p><?= htmlspecialchars($result['error']) ?></p>
                <button onclick="window.location.href='/facoms/app/views/faculty/dashboard.php'">Back to Dashboard</button>
            </div>
        <?php elseif (isset($result['success'])): 
            $s = $result['schedule']; ?>
            <div class="scan-box success">
                <h2>✅ <?= htmlspecialchars($result['message']) ?></h2>
                <h3><?= htmlspecialchars($s['course_code'] . ' — ' . $s['course_title']) ?></h3>
                <p>
                    <strong>Room:</strong> <?= htmlspecialchars($s['room_id']) ?><br>
                    <strong>Time:</strong> <?= date('g:i A', strtotime($s['time_start'])) ?> – <?= date('g:i A', strtotime($s['time_end'])) ?><br>
                    <strong>Day:</strong> <?= htmlspecialchars($s['day']) ?>
                </p>
                <button onclick="window.location.href='/facoms/app/views/faculty/dashboard.php'">Go to Dashboard</button>
            </div>
        <?php else: ?>
            <div class="scan-box error">
                <h2>⚠️ Unknown Result</h2>
                <p>An unexpected error occurred. Please try again.</p>
                <button onclick="window.location.href='/facoms/app/views/faculty/dashboard.php'">Back</button>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
