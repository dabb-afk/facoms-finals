<?php
require_once __DIR__ . '/../models/RoomModel.php';
require_once __DIR__ . '/../helpers/session_helper.php';
require_role('department_head');

$roomModel = new RoomModel();
$action = $_GET['action'] ?? '';

function generateRoomQR($roomId, $building, $roomNumber) {
    // ✅ Correct absolute path for XAMPP
    $uploadDir = __DIR__ . '/../../app/public/assets/uploads/qr/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    // ✅ File name and full system path
    $fileName = 'room_' . $roomId . '.png';
    $filePath = $uploadDir . $fileName;

    // ✅ Data encoded in QR (link to QR scanner page)
    $data = "http://localhost/facoms/app/views/qr_scan.php?room_id={$roomId}";

    // ✅ Online API for QR generation
    $apiUrl = "https://api.qrserver.com/v1/create-qr-code/?data=" . urlencode($data) . "&size=300x300";

    // ✅ Fetch and save QR image
    $qrImage = @file_get_contents($apiUrl);
    if ($qrImage === false) {
        error_log("QR generation failed for Room ID {$roomId}");
        return null;
    }

    // ✅ Save file to disk
    if (file_put_contents($filePath, $qrImage) !== false) {
        // ✅ Relative path for DB (used for displaying)
        return "app/public/assets/uploads/qr/" . $fileName;
    } else {
        error_log("Failed to write QR file: {$filePath}");
        return null;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'add') {
        $building = trim($_POST['building'] ?? '');
        $room_number = trim($_POST['room_number'] ?? '');
        $capacity = intval($_POST['capacity'] ?? 0);

        // Add room and get inserted ID
        $roomId = $roomModel->addRoom($building, $room_number, $capacity);
        if ($roomId) {
            // Generate and save QR
            $qrPath = generateRoomQR($roomId, $building, $room_number);
            if ($qrPath) {
                $roomModel->updateQRImage($roomId, $qrPath);
            }
        }
        header("Location: /facoms/app/views/dh/manage_rooms.php?added=1");
        exit;
    } elseif ($action === 'edit') {
        $id = intval($_POST['id'] ?? 0);
        $building = trim($_POST['building'] ?? '');
        $room_number = trim($_POST['room_number'] ?? '');
        $capacity = intval($_POST['capacity'] ?? 0);

        $roomModel->updateRoom($id, $building, $room_number, $capacity);
        header("Location: /facoms/app/views/dh/manage_rooms.php?edited=1");
        exit;
    }
}

if ($action === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $roomModel->deleteRoom($id);
    header("Location: /facoms/app/views/dh/manage_rooms.php?deleted=1");
    exit;
}

header("Location: /facoms/app/views/dh/manage_rooms.php");
exit;
?>
