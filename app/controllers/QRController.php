<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/session_helper.php';
require_role('dh');

require_once __DIR__ . '/../models/RoomModel.php';

$roomModel = new RoomModel();

$room_id = intval($_GET['room_id'] ?? 0);
if ($room_id <= 0) {
    die('Invalid room ID');
}

$room = $roomModel->getById($room_id);
if (!$room) {
    die('Room not found');
}

/**
 * 🔴 THIS IS THE MOST IMPORTANT LINE
 */
$qrValue = "ROOM:" . $room_id;

/**
 * Generate QR image
 */
require_once __DIR__ . '/../lib/phpqrcode/qrlib.php';

$qrDir = __DIR__ . '/../../public/assets/uploads/qr/';
if (!is_dir($qrDir)) {
    mkdir($qrDir, 0777, true);
}

$qrFile = $qrDir . "room_{$room_id}.png";
QRcode::png($qrValue, $qrFile, QR_ECLEVEL_Q, 8);

/**
 * Save path in DB
 */
$relativePath = "app/public/assets/uploads/qr/room_{$room_id}.png";
$roomModel->updateQR($room_id, $relativePath);

header("Location: /facoms/app/views/dh/rooms.php?msg=QR+generated");
exit;
