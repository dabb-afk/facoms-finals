<?php
require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../models/ScheduleModel.php';
require_once __DIR__ . '/../models/NotificationModel.php';

require_role('department_head');

$sc = new ScheduleModel();
$nm = new NotificationModel();
$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'add') {
    $data = [
        'academic_period' => trim($_POST['academic_period'] ?? ''),
        'course_code' => trim($_POST['course_code'] ?? ''),
        'course_title' => trim($_POST['course_title'] ?? ''),
        'room_id' => intval($_POST['room_id'] ?? 0),
        'time_start' => trim($_POST['time_start'] ?? ''),
        'time_end' => trim($_POST['time_end'] ?? ''),
        'day' => trim($_POST['day'] ?? ''),
        'program' => trim($_POST['program'] ?? ''),
        'year_level' => trim($_POST['year_level'] ?? ''),
        'section' => trim($_POST['section'] ?? ''),
        'faculty_id' => intval($_POST['faculty_id'] ?? 0)
    ];
    $res = $sc->addSchedule($data);
    if ($res['ok']) {
        // notify faculty
        $title = "New Schedule Assigned";
        $message = "You were assigned: {$data['course_code']} ({$data['course_title']}) on {$data['day']} {$data['time_start']}-{$data['time_end']} in room ID {$data['room_id']}.";
        $nm->createNotification($data['faculty_id'], $title, $message, '/facoms/app/views/faculty/view_schedule.php');
        header("Location: /facoms/app/views/dh/manage_schedule.php?added=1");
    } else {
        header("Location: /facoms/app/views/dh/manage_schedule.php?error=" . urlencode($res['message']));
    }
    exit;
}

if ($action === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $ok = $sc->deleteSchedule($id);
    header("Location: /facoms/app/views/dh/manage_schedule.php?deleted=" . ($ok?1:0));
    exit;
}

header("Location: /facoms/app/views/dh/manage_schedule.php");
exit;
?>