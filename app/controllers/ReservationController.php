<?php
require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../models/ReservationModel.php';
require_once __DIR__ . '/../models/NotificationModel.php';
require_role('department_head');

$rm = new ReservationModel();
$nm = new NotificationModel();
$action = $_GET['action'] ?? '';

if ($action === 'approve' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $res = $rm->getById($id);
    $ok = $rm->updateStatus($id, 'Approved');
    if ($ok && $res) {
        // notify faculty
        $nm->createNotification($res['faculty_id'], 'Reservation Approved', "Your reservation for room ID {$res['room_id']} on {$res['date']} has been approved.", '/facoms/app/views/faculty/view_reservations.php');
    }
    header("Location: /facoms/app/views/dh/room_reservations.php?updated=" . ($ok?1:0));
    exit;
}

if ($action === 'decline' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $res = $rm->getById($id);
    $ok = $rm->updateStatus($id, 'Declined');
    if ($ok && $res) {
        $nm->createNotification($res['faculty_id'], 'Reservation Declined', "Your reservation for room ID {$res['room_id']} on {$res['date']} was declined.", '/facoms/app/views/faculty/find_room.php');
    }
    header("Location: /facoms/app/views/dh/room_reservations.php?updated=" . ($ok?1:0));
    exit;
}

header("Location: /facoms/app/views/dh/room_reservations.php");
exit;
?>