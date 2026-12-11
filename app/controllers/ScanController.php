<?php
// capstone1/controllers/ScanController.php


require_once __DIR__ . '/../models/ScanModel.php';
require_once __DIR__ . '/../models/ScheduleModel.php';
require_once __DIR__ . '/../models/RoomModel.php';


class ScanController {
    private $scheduleModel;
    private $scanModel;
    private $roomModel;

    public function __construct() {
        $this->scheduleModel = new ScheduleModel();
        $this->scanModel = new ScanModel();
        $this->roomModel = new RoomModel();
    }

    public function scanRoom($room_id) {
        // Ensure user is logged in and is a faculty
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
            return ['error' => 'Unauthorized access. Please log in as faculty.'];
        }

        $faculty_id = $_SESSION['user_id'];
        $current_day = date('l'); // e.g., Monday, Tuesday
        $current_time = date('H:i:s'); // current server time

        // ✅ Check if room exists
        $room = $this->roomModel->getRoomById($room_id);
        if (!$room) {
            return ['error' => 'Invalid room.'];
        }

        // ✅ Get faculty schedule for today in this room
        $schedule = $this->scheduleModel->getFacultyScheduleByRoomAndDay($faculty_id, $room_id, $current_day);

        if (!$schedule) {
            return ['error' => 'You have no schedule for this room today.'];
        }

        // ✅ Time validation
        $start_time = $schedule['start_time'];
        $end_time = $schedule['end_time'];

        // Allow scanning up to 30 minutes before start
        $start_limit = date('H:i:s', strtotime('-30 minutes', strtotime($start_time)));
        // Allow until 1 minute after class end
        $end_limit = date('H:i:s', strtotime('+1 minute', strtotime($end_time)));

        if ($current_time < $start_limit) {
            return ['error' => 'Too early to start the class. You can scan 30 minutes before start time.'];
        }

        if ($current_time > $end_limit) {
            return ['error' => 'Class has already ended.'];
        }

        // ✅ Check if room is already occupied by another faculty
        $isRoomInUse = $this->scheduleModel->checkRoomInUse($room_id, $current_day, $current_time);
        if ($isRoomInUse && $isRoomInUse['faculty_id'] !== $faculty_id) {
            return ['error' => 'This room is currently being used by another faculty.'];
        }

        // ✅ Determine attendance status
        $status = '';
        if ($current_time < $start_time) {
            $status = 'Early';
        } elseif ($current_time > $start_time && $current_time <= date('H:i:s', strtotime('+10 minutes', strtotime($start_time)))) {
            $status = 'On time';
        } else {
            $status = 'Late';
        }

        // ✅ Update schedule status in database
        $this->scheduleModel->updateScheduleStatus($schedule['schedule_id'], 'Ongoing');

        // ✅ Log the scan (store details in JSON, action uses 'Start')
        $this->scanModel->logScan([
            'schedule_id' => $schedule['schedule_id'] ?? ($schedule['id'] ?? null),
            'faculty_id' => $faculty_id,
            'action' => 'Start',
            'details' => json_encode([
                'status' => $status,
                'room_id' => $room_id,
                'scan_time' => $current_time,
                'scan_date' => date('Y-m-d')
            ])
        ]);

        // ✅ Return feedback message
        return [
            'success' => true,
            'message' => "Class started successfully! ($status)"
        ];
    }
}
?>
