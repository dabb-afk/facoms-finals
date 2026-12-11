<?php
session_start();
require_once __DIR__ . '/../../helpers/session_helper.php';

if (!isset($_SESSION['id'])) {
    header("Location: /facoms/app/views/auth/login.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Scan Room QR</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<script src="https://unpkg.com/html5-qrcode"></script>

<style>
body {
    font-family: Arial;
    text-align: center;
    padding: 20px;
}
#reader {
    width: 300px;
    margin: auto;
}
</style>
</head>
<body>

<h2>Scan Room QR</h2>
<p>Point the camera at the room QR code</p>

<div id="reader"></div>

<script>
const scanner = new Html5Qrcode("reader");

scanner.start(
    { facingMode: "environment" },
    { fps: 10, qrbox: 250 },
    qrText => {
        scanner.stop();

        const normalizedText = String(qrText).trim();
        const roomMatch = normalizedText.match(/^\s*ROOM:\s*(\d+)/i);
        const roomUrlMatch = normalizedText.match(/[?&]room_id=(\d+)/i);

        let roomId = null;
        if (roomMatch) {
            roomId = roomMatch[1];
        } else if (roomUrlMatch) {
            roomId = roomUrlMatch[1];
        }

        if (!roomId) {
            alert('Invalid room QR.');
            location.reload();
            return;
        }

        // Determine whether this scan is for starting or ending a class.
        // Accept URL parameters: ?mode=end or ?action=end and optional schedule_id for end flow.
        const urlParams = new URLSearchParams(window.location.search);
        const mode = (urlParams.get('mode') || urlParams.get('action') || 'start').toLowerCase();
        const isEnd = mode === 'end' || mode === 'end_class' || mode === 'end_class_scan';

        const endpoint = isEnd ? 'end_class_scan' : 'start_class_scan';
        const payload = isEnd ? { scanned: qrText } : { room_id: roomId, scanned: qrText };

        // If schedule_id is provided in URL and this is an end action, include it.
        if (isEnd) {
            const sid = parseInt(urlParams.get('schedule_id'));
            if (!isNaN(sid) && sid > 0) payload.schedule_id = sid;
        }

        fetch(`/facoms/app/controllers/FacultyController.php?action=${endpoint}`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(payload)
        })
        .then(r => r.json())
        .then(res => {
            alert(res.message);
            if (res.ok) {
                // Redirect appropriately depending on action
                if (isEnd) {
                    window.location.href = '/facoms/app/views/faculty/dashboard.php?msg=Class+ended';
                } else {
                    window.location.href = '/facoms/app/views/faculty/view_schedule.php';
                }
            } else {
                location.reload();
            }
        })
        .catch(() => {
            alert('Server error.');
            location.reload();
        });
    },
    err => {}
);
</script>

</body>
</html>
