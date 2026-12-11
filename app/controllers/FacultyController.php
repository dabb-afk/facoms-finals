<?php
date_default_timezone_set('Asia/Manila');
session_start();
require_once __DIR__ . '/../helpers/session_helper.php';
require_role('faculty');

require_once __DIR__ . '/../models/ScheduleModel.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/LeaveModel.php';
require_once __DIR__ . '/../models/NotificationModel.php';
require_once __DIR__ . '/../models/ReservationModel.php';

$sm = new ScheduleModel();
$um = new UserModel();
$lm = new LeaveModel();
$nm = new NotificationModel();
$rm = new ReservationModel();

// Database connection (used across many actions)
require_once __DIR__ . '/../config/database.php';
$db = new Database();
$conn = $db->getConnection();

$action = $_GET['action'] ?? '';

switch ($action) {

    // Adjust start time (only for today's schedule)
    case 'adjust_start':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $faculty_id = current_user_id();
            $schedule_id = $_POST['schedule_id'] ?? null;
            $new_start = $_POST['new_start'] ?? null;

            if (!$schedule_id || !$new_start) die("Missing schedule or new start time.");
            $sched = $sm->getById($schedule_id);
            if (!$sched) die("Schedule not found.");
            if ($sched['faculty_id'] != $faculty_id) die("Unauthorized action.");

            $todayName = date('l');
            if (strcasecmp($sched['day'], $todayName) !== 0) die("You can only adjust schedules for today ($todayName).");

            $ok = $sm->overrideStartTime($schedule_id, $faculty_id, $new_start);
            if ($ok) {
                header("Location: /facoms/app/views/faculty/view_schedule.php?msg=Start+time+adjusted+for+today");
                exit;
            } else {
                die("Failed to update start time.");
            }
        }
        break;

    // Submit leave -> present confirmation with affected classes
    case 'submit_leave':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $faculty_id = current_user_id();
            $leave_type = $_POST['leave_type'] ?? '';
            $reason = $_POST['reason'] ?? '';
            $start_date = $_POST['start_date'] ?? '';
            $end_date = $_POST['end_date'] ?? '';

            if (!$leave_type || !$start_date || !$end_date) die("Please fill all required fields.");

            $affected = $sm->getSchedulesBetweenDatesForFaculty($faculty_id, $start_date, $end_date);

            // Display professional leave confirmation page
            ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Confirm Leave Request</title>
<meta name="viewport" content="width=device-width,initial-scale=1" />
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    :root{
        --primary:#1e3557;
        --accent:#d9a24a;
        --bg:#f5f6f8;
        --card:#ffffff;
        --muted:#6b7280;
        --danger:#e63946;
        --success:#2fa14a;
        --shadow:0 2px 8px rgba(21,56,79,0.08);
        --border:#e5e7eb;
    }
    *{box-sizing:border-box;margin:0;padding:0;}
    body{font-family:"Poppins",sans-serif;background:var(--bg);color:var(--primary);min-height:100vh}
    .container{max-width:900px;margin:0 auto;padding:20px}
    header{
        background:linear-gradient(135deg,var(--primary) 0%,#2a4a6f 100%);
        color:#fff;padding:20px;border-radius:0;border-bottom:3px solid var(--accent);
        margin:-20px -20px 20px -20px;display:flex;align-items:center;justify-content:space-between;gap:16px;
    }
    .header-content{flex:1}
    .header-title{font-size:1.5rem;font-weight:700;margin-bottom:4px}
    .header-subtitle{font-size:0.9rem;color:rgba(255,255,255,0.85)}
    .back-btn{background:rgba(255,255,255,0.2);border:none;color:#fff;padding:10px 16px;border-radius:8px;
        cursor:pointer;transition:0.3s;text-decoration:none;display:inline-flex;align-items:center;gap:8px;font-weight:600;flex-shrink:0}
    .back-btn:hover{background:var(--accent);color:var(--primary)}
    .card{background:var(--card);padding:20px;border-radius:10px;box-shadow:var(--shadow);margin-bottom:20px}
    .card-title{font-size:1.2rem;font-weight:700;color:var(--primary);margin-bottom:16px;display:flex;align-items:center;gap:10px}
    .card-title i{color:var(--accent)}
    .info-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:20px}
    .info-item{background:#f9fafb;padding:12px;border-radius:8px;border-left:4px solid var(--accent)}
    .info-label{font-size:0.85rem;color:var(--muted);font-weight:600;text-transform:uppercase;margin-bottom:4px}
    .info-value{font-size:1rem;font-weight:700;color:var(--primary)}
    .affected-classes{background:#f9fafb;border-radius:8px;border-left:4px solid var(--danger);padding:12px}
    .affected-class-item{padding:12px;background:var(--card);border-radius:6px;margin-bottom:8px;border-left:3px solid var(--accent)}
    .affected-class-item:last-child{margin-bottom:0}
    .course-code{font-weight:700;color:var(--primary);display:block;margin-bottom:4px}
    .course-title{color:var(--muted);font-size:0.9rem;display:block;margin-bottom:4px}
    .course-meta{font-size:0.85rem;color:#999}
    .alert-info{background:#e3f2fd;border-left:4px solid #2196f3;padding:12px;border-radius:6px;color:#1565c0;margin-bottom:20px}
    .alert-warning{background:#fff3e0;border-left:4px solid #ff9800;padding:12px;border-radius:6px;color:#e65100}
    .actions{display:flex;gap:12px;margin-top:20px}
    .btn{padding:12px 20px;border-radius:8px;border:none;font-weight:700;cursor:pointer;transition:0.3s;
        text-decoration:none;display:inline-flex;align-items:center;gap:8px;font-size:1rem}
    .btn-primary{background:var(--accent);color:var(--primary)}
    .btn-primary:hover{background:var(--primary);color:#fff}
    .btn-secondary{background:var(--primary);color:#fff}
    .btn-secondary:hover{background:var(--accent);color:var(--primary)}
    @media (max-width:768px){
        .info-grid{grid-template-columns:1fr}
        header{flex-direction:column;align-items:flex-start}
        .actions{flex-direction:column;gap:8px}
        .btn{width:100%}
    }
</style>
</head>
<body>
<div class="container">
    <header>
        <div class="header-content">
            <div class="header-title">Confirm Leave Request</div>
            <div class="header-subtitle">Review your leave details before submission</div>
        </div>
        <a href="/facoms/app/views/faculty/adjust_schedule.php" class="back-btn"><i class="fa-solid fa-arrow-left"></i> Back</a>
    </header>

    <div class="card">
        <div class="card-title"><i class="fa-solid fa-calendar"></i> Leave Details</div>
        <div class="info-grid">
            <div class="info-item">
                <div class="info-label">Leave Type</div>
                <div class="info-value"><?php echo htmlspecialchars($leave_type); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Start Date</div>
                <div class="info-value"><?php echo date('M d, Y', strtotime($start_date)); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">End Date</div>
                <div class="info-value"><?php echo date('M d, Y', strtotime($end_date)); ?></div>
            </div>
        </div>

        <div class="info-item" style="grid-column:1/-1;margin-bottom:0">
            <div class="info-label">Reason</div>
            <div style="color:var(--primary);line-height:1.6;white-space:pre-wrap"><?php echo htmlspecialchars($reason); ?></div>
        </div>
    </div>

    <?php if (empty($affected)): ?>
        <div class="card">
            <div class="alert-info">
                <i class="fa-solid fa-info-circle"></i> No scheduled classes will be affected by this leave.
            </div>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="card-title"><i class="fa-solid fa-triangle-exclamation"></i> Affected Classes</div>
            <div class="alert-warning">
                <i class="fa-solid fa-warning"></i> The following classes will be <strong>automatically cancelled</strong> during your leave period:
            </div>
            <div style="margin-top:16px">
                <?php foreach ($affected as $a): ?>
                    <div class="affected-class-item">
                        <span class="course-code"><?php echo htmlspecialchars($a['course_code']); ?></span>
                        <span class="course-title"><?php echo htmlspecialchars($a['course_title']); ?></span>
                        <span class="course-meta">
                            <strong>Room:</strong> <?php echo htmlspecialchars(($a['building'] ?? '') . ' ' . ($a['room_number'] ?? 'N/A')); ?> 
                            | <strong>Date:</strong> <?php echo date('M d, Y', strtotime($a['affected_date'])); ?>
                            | <strong>Time:</strong> <?php echo date('g:i A', strtotime($a['time_start'])); ?> - <?php echo date('g:i A', strtotime($a['time_end'])); ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="card">
        <form method="POST" action="/facoms/app/controllers/FacultyController.php?action=confirm_leave">
            <?php 
            $payload = [
                'faculty_id' => $faculty_id,
                'leave_type' => $leave_type,
                'reason' => $reason,
                'start_date' => $start_date,
                'end_date' => $end_date,
                'affected' => $affected
            ];
            $json = htmlspecialchars(json_encode($payload), ENT_QUOTES, 'UTF-8');
            ?>
            <input type="hidden" name="payload" value='<?php echo $json; ?>' />
            <div class="actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-check"></i> Confirm & Submit Leave
                </button>
                <a href="/facoms/app/views/faculty/adjust_schedule.php" class="btn btn-secondary">
                    <i class="fa-solid fa-times"></i> Cancel
                </a>
            </div>
        </form>
    </div>
</div>
</body>
</html>
            <?php
            exit;
        }
        break;

    // Confirm leave: save leave and create overrides for each affected date, notify DHs
    case 'confirm_leave':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $raw = $_POST['payload'] ?? '';
            if (!$raw) die("Invalid request.");
            $data = json_decode($raw, true);
            if (!$data) die("Invalid payload.");

            $faculty_id = $data['faculty_id'];
            $leave_type = $data['leave_type'];
            $reason = $data['reason'];
            $start_date = $data['start_date'];
            $end_date = $data['end_date'];
            $affected = $data['affected'] ?? [];

            $okLeave = $lm->createLeave($faculty_id, $leave_type, $reason, $start_date, $end_date);
            if (!$okLeave) die("Failed to save leave request.");

            foreach ($affected as $a) {
                $sched_id = $a['id'];
                $date = $a['affected_date'];
                // use date-specific override to cancel
                $sm->setStatusOverrideForDate($sched_id, $faculty_id, $date, 'Cancelled', null);
            }

            $dheads = $um->getDepartmentHeads();
            $title = "Leave Request / Schedule Cancellations";
            $faculty = $um->getById($faculty_id);
            $msg = "Faculty {$faculty['first_name']} {$faculty['last_name']} submitted a leave from $start_date to $end_date. Affected classes cancelled for those dates.";

            foreach ($dheads as $dh) {
                $nm->createNotification($dh['id'], $title, $msg, '/facoms/app/views/dh/room_reservations.php');
            }

            header("Location: /facoms/app/views/faculty/view_schedule.php?msg=Leave+applied+and+affected+classes+cancelled");
            exit;
        }
        break;

    // Cancel reservation
    case 'cancel_reservation':
        $faculty_id = current_user_id();
        $reservation_id = $_GET['id'] ?? null;

        if (!$reservation_id) die("Missing reservation ID.");

        // Fetch the reservation
        $reservation = $rm->getById($reservation_id);
        if (!$reservation) die("Reservation not found.");

        // Ensure the faculty member owns the reservation
        if ($reservation['faculty_id'] != $faculty_id) die("Unauthorized action.");

        // Cancel the reservation (update status to 'Cancelled')
        $ok = $rm->updateStatus($reservation_id, 'Cancelled');
        if ($ok) {
            header("Location: /facoms/app/views/faculty/find_room.php?msg=Reservation+cancelled");
            exit;
        } else {
            die("Failed to cancel the reservation.");
        }
        break;

    // Faculty marks a scheduled class as "can't meet" — respects requested/filter date if present
    case 'cant_meet':
        $faculty_id = current_user_id();
        $schedule_id = $_GET['schedule_id'] ?? null;
        // get date param from GET if provided (view filter), else default to today
        $date = $_GET['date'] ?? date('Y-m-d');

        if (!$schedule_id) die("Missing schedule id.");
        $sched = $sm->getById($schedule_id);
        if (!$sched) die("Schedule not found.");
        if ($sched['faculty_id'] != $faculty_id) die("Unauthorized action.");

        // Save a date-specific override marking the class Cancelled
        $original_start = $sched['time_start'] ?? null;
        $ok = $sm->setStatusOverrideForDate($schedule_id, $faculty_id, $date, 'Cancelled', $original_start);

        if ($ok) {
            header("Location: /facoms/app/views/faculty/view_schedule.php?date=" . urlencode($date) . "&msg=Class+cancelled");
            exit;
        } else {
            die("Failed to cancel class.");
        }
        break;

    // Faculty allows students to use the room for that date (Occupied) — respects provided date
    case 'allow_students':
        $faculty_id = current_user_id();
        $schedule_id = $_GET['schedule_id'] ?? null;
        $date = $_GET['date'] ?? date('Y-m-d');

        if (!$schedule_id) die("Missing schedule id.");
        $sched = $sm->getById($schedule_id);
        if (!$sched) die("Schedule not found.");
        if ($sched['faculty_id'] != $faculty_id) die("Unauthorized action.");

        $original_start = $sched['time_start'] ?? null;
        $ok = $sm->setStatusOverrideForDate($schedule_id, $faculty_id, $date, 'Occupied', $original_start);

        if ($ok) {
            header("Location: /facoms/app/views/faculty/view_schedule.php?date=" . urlencode($date) . "&msg=Students+allowed");
            exit;
        } else {
            die("Failed to allow students.");
        }
        break;

    // Reserve a cancelled schedule slot (claim a cancelled class) — only works for that specific date (current/default today)
    case 'reserve_room':
        $faculty_id = current_user_id();
        $schedule_id = $_GET['schedule_id'] ?? null;
        $date = $_GET['date'] ?? date('Y-m-d');

        if (!$schedule_id) die("Missing schedule id.");
        $sched = $sm->getById($schedule_id);
        if (!$sched) die("Schedule not found.");

        // ensure schedule was Cancelled for that date
        $curStatus = $sm->getStatusOverrideForDate($schedule_id, $date) ?? $sched['status'];
        if (strtolower($curStatus) !== 'cancelled') {
            die("This schedule is not available for reservation on $date.");
        }

        // set override to 'Reserved' for that date
        $ok = $sm->setStatusOverrideForDate($schedule_id, $faculty_id, $date, 'Reserved', null);
        if ($ok) {
            header("Location: /facoms/app/views/faculty/find_room.php?date=" . urlencode($date) . "&msg=Room+reserved");
            exit;
        } else {
            die("Failed to reserve the room.");
        }
        break;

    // Reserve custom free time block (Find Room) - creates Reserved (today) or Waiting (future)
    case 'reserve_block':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $faculty_id = current_user_id();
            $room_id = intval($_POST['room_id'] ?? 0);
            $date = $_POST['date'] ?? date('Y-m-d');
            $start_time = $_POST['start_time'] ?? null;
            $end_time = $_POST['end_time'] ?? null;
            $reason = trim($_POST['reason'] ?? '');

            if (!$room_id || !$start_time || !$end_time) {
                die("Missing reservation data.");
            }

            $today = date('Y-m-d');
            if ($date > $today && $reason === '') {
                die("Please provide a reason for future room reservations.");
            }
            if ($date === $today && $reason === '') {
                $reason = 'Reserved via Find Room';
            }

            // basic validation: start < end
            if (strtotime($start_time) >= strtotime($end_time)) {
                die("Invalid time range. Start must be before end.");
            }

            // check for conflicts (only Approved/Reserved block time in model)
            if (!$sm->isTimeRangeFree($room_id, $date, $start_time, $end_time)) {
                die("Selected time conflicts with an existing schedule or reservation.");
            }

            // determine immediate status: today's reservations become Reserved; future ones become Waiting
            $status = ($date === $today) ? 'Reserved' : 'Waiting';

            // create reservation record (ScheduleModel::createReservation accepts $status now)
            $ok = $sm->createReservation(
                $room_id,
                null, // schedule_id not applicable for custom block
                $faculty_id,
                $date,
                $start_time,
                $end_time,
                $reason,
                $status
            );

            if (!$ok) {
                die("Failed to create reservation.");
            }

            // If it's a future request (Waiting), notify DHs for approval
            if ($status === 'Waiting') {
                $faculty = $um->getById($faculty_id);
                $msg = "Faculty {$faculty['first_name']} {$faculty['last_name']} requested a room reservation for $date ({$start_time} - {$end_time}).";
                $dheads = $um->getDepartmentHeads();
                foreach ($dheads as $dh) {
                    $nm->createNotification($dh['id'], 'Room Reservation Approval Needed', $msg, '/facoms/app/views/dh/room_reservations.php');
                }
            }

            $redirectMsg = ($status === 'Waiting') ? 'Reservation+submitted+for+approval' : 'Room+reserved';
            header("Location: /facoms/app/views/faculty/find_room.php?date=" . urlencode($date) . "&msg=$redirectMsg");
            exit;
        }
        break;





case 'start_class_scan':
    header('Content-Type: application/json');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['ok'=>false,'message'=>'Invalid request']);
        exit;
    }

    if (!isset($_SESSION['id'])) {
        echo json_encode(['ok'=>false,'message'=>'Unauthorized']);
        exit;
    }

    $faculty_id = current_user_id();
    $input = json_decode(file_get_contents('php://input'), true);

    // Handle scanned QR code which may contain ROOM:ID or a URL with room_id
    $scannedData = trim((string)($input['scanned'] ?? ''));
    $room_id = null;

    if (isset($input['room_id']) && ctype_digit(trim((string)$input['room_id']))) {
        $room_id = intval(trim((string)$input['room_id']));
    } elseif (preg_match('/^\s*ROOM:\s*(\d+)/i', $scannedData, $matches)) {
        $room_id = intval($matches[1]);
    } elseif (ctype_digit($scannedData)) {
        $room_id = intval($scannedData);
    } else {
        $parsedUrl = parse_url($scannedData);
        if (isset($parsedUrl['query'])) {
            parse_str($parsedUrl['query'], $queryParams);
            if (isset($queryParams['room_id']) && ctype_digit($queryParams['room_id'])) {
                $room_id = intval($queryParams['room_id']);
            }
        }
    }

    if ($room_id <= 0) {
        echo json_encode(['ok'=>false,'message'=>'Invalid room QR code format']);
        exit;
    }

    $today = date('Y-m-d');
    $now   = date('H:i:s');

    // Check if there's already an active class in this room for this faculty
    // Only count classes that haven't reached their scheduled end time
    $checkActive = $conn->prepare(
        "SELECT COUNT(*) FROM attendance_logs al
        JOIN schedules s ON al.schedule_id = s.id
        WHERE al.faculty_id = :fid 
        AND al.action = 'Start' 
        AND DATE(al.`timestamp`) = :today
        AND TIME(s.time_end) > :now
        AND NOT EXISTS (
            SELECT 1 FROM attendance_logs al2 
            WHERE al2.faculty_id = al.faculty_id 
            AND al2.schedule_id = al.schedule_id 
            AND al2.action = 'End'
            AND DATE(al2.`timestamp`) = :today
        )"
    );
    $checkActive->execute([':fid' => $faculty_id, ':today' => $today, ':now' => $now]);
    $hasActiveClass = intval($checkActive->fetchColumn() ?: 0) > 0;

    if ($hasActiveClass) {
        echo json_encode([
            'ok' => false,
            'message' => 'You already have an active class. Please end it first before starting another class.'
        ]);
        exit;
    }

    // Get today's schedules of faculty
    $schedules = $sm->getScheduleByFacultyAndDate($faculty_id, $today);

    // First, check if the room is already reserved by another faculty
    $checkReservation = $conn->prepare(
        "SELECT COUNT(*) FROM reservations r
        WHERE r.room_id = :room_id 
        AND r.date = :today
        AND r.status IN ('Approved','Reserved')
        AND r.faculty_id != :fid
        AND TIME(:now) >= r.time_start 
        AND TIME(:now) < r.time_end"
    );
    $checkReservation->execute([
        ':room_id' => $room_id,
        ':today' => $today,
        ':now' => $now,
        ':fid' => $faculty_id
    ]);
    $isRoomReservedByOther = intval($checkReservation->fetchColumn() ?: 0) > 0;

    if ($isRoomReservedByOther) {
        echo json_encode([
            'ok' => false,
            'message' => 'This room is currently reserved by another faculty. You cannot use this classroom at this time.'
        ]);
        exit;
    }

    foreach ($schedules as $sched) {
        // Apply adjusted start time if present for today
        $startTime = $sched['time_start'];
        if (method_exists($sm, 'getAdjustedStart')) {
            $adj = $sm->getAdjustedStart($sched['id']);
            if ($adj) {
                $startTime = $adj;
            }
        }
        
        // Allow scanning within the scheduled time window or within 30 minutes after start
        // Convert to proper timestamps with today's date
        $startTs = strtotime($today . ' ' . $startTime);
        $endTs = strtotime($today . ' ' . $sched['time_end']);
        $nowTs = strtotime($today . ' ' . $now);
        $graceEndTs = $startTs + (30 * 60); // 30 minutes after start

        if (
            intval($sched['room_id']) === $room_id &&
            $nowTs >= $startTs &&
            $nowTs <= max($endTs, $graceEndTs)
        ) {
            // Check if already started
            $chkStart = $conn->prepare(
                "SELECT COUNT(*) FROM attendance_logs WHERE faculty_id=:fid AND schedule_id=:sid AND DATE(`timestamp`)=:d AND action='Start'"
            );
            $chkStart->execute([':fid'=>$faculty_id, ':sid'=>$sched['id'], ':d'=>$today]);
            $hasStart = intval($chkStart->fetchColumn() ?: 0) > 0;

            // Check if already ended (explicit End log)
            $chkEnd = $conn->prepare(
                "SELECT COUNT(*) FROM attendance_logs WHERE faculty_id=:fid AND schedule_id=:sid AND DATE(`timestamp`)=:d AND action='End'"
            );
            $chkEnd->execute([':fid'=>$faculty_id, ':sid'=>$sched['id'], ':d'=>$today]);
            $hasEnd = intval($chkEnd->fetchColumn() ?: 0) > 0;

            // If this schedule's time window has already passed, treat it as done
            $isPastScheduledEnd = ($nowTs > $endTs);

            // If schedule already ended or its time has passed, skip to next
            if ($hasStart && ($hasEnd || $isPastScheduledEnd)) {
                continue;
            }

            // If trying to start a class that's currently running, reject
            if ($hasStart && !$hasEnd && !$isPastScheduledEnd) {
                echo json_encode([
                    'ok' => false,
                    'message' => 'This class has already been started. Please do not scan again.'
                ]);
                exit;
            }


            // Mark as ongoing and log start action
            $sm->setStatusOverrideForDate(
                $sched['id'],
                $faculty_id,
                $today,
                'Ongoing',
                $startTime
            );

            // Log the start class action
            require_once __DIR__ . '/../models/ScanModel.php';
            $scanModel = new ScanModel();
            
            $scanModel->logScan([
                'schedule_id' => $sched['id'],
                'faculty_id' => $faculty_id,
                'action' => 'Start',
                'room_id' => $room_id,
                'scan_time' => $now,
                'scan_date' => $today
            ]);

            echo json_encode([
                'ok' => true,
                'message' => 'Class started successfully! Attendance has been recorded.',
                'schedule_id' => $sched['id']
            ]);
            exit;
        }
    }

    // If we get here, check what went wrong
    // Check if faculty has a schedule today but in different room
    $hasScheduleToday = count($schedules) > 0;
    
    if ($hasScheduleToday) {
        // Check if this exact room has a schedule but outside current time
        $roomSchedules = array_filter($schedules, function($s) use ($room_id) {
            return intval($s['room_id']) === $room_id;
        });

        if (!empty($roomSchedules)) {
            // Faculty has schedule in this room but not at current time
            $sched = reset($roomSchedules);
            $schedTime = date('g:i A', strtotime($sched['time_start'])) . ' - ' . date('g:i A', strtotime($sched['time_end']));
            echo json_encode([
                'ok' => false,
                'message' => 'You scanned the correct classroom, but your scheduled class time is ' . $schedTime . '. It\'s not time for your class yet.'
            ]);
            exit;
        }

        // Faculty has schedule today but in different room
        echo json_encode([
            'ok' => false,
            'message' => 'You have a class scheduled today, but NOT in this room. Please scan the QR code in the correct classroom.'
        ]);
        exit;
    }

    echo json_encode([
        'ok' => false,
        'message' => 'You have no class scheduled for today. Please check your schedule.'
    ]);
    exit;

/* ============================================================
   START CLASS (MANUAL INPUT)
============================================================ */
case 'start_class_manual':
    header('Content-Type: application/json');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['ok'=>false,'message'=>'Invalid request']);
        exit;
    }

    if (!isset($_SESSION['id'])) {
        echo json_encode(['ok'=>false,'message'=>'Unauthorized']);
        exit;
    }

    $faculty_id = current_user_id();
    $input = json_decode(file_get_contents('php://input'), true);

    $building = trim($input['building'] ?? '');
    $room = trim($input['room'] ?? '');

    if (!$building || !$room) {
        echo json_encode(['ok'=>false,'message'=>'Building and room number are required']);
        exit;
    }

    $today = date('Y-m-d');
    $now   = date('H:i:s');

    // Check if there's already an active class for this faculty
    // Only count classes that haven't reached their scheduled end time
    $checkActive = $conn->prepare(
        "SELECT COUNT(*) FROM attendance_logs al
        JOIN schedules s ON al.schedule_id = s.id
        WHERE al.faculty_id = :fid 
        AND al.action = 'Start' 
        AND DATE(al.`timestamp`) = :today
        AND TIME(s.time_end) > :now
        AND NOT EXISTS (
            SELECT 1 FROM attendance_logs al2 
            WHERE al2.faculty_id = al.faculty_id 
            AND al2.schedule_id = al.schedule_id 
            AND al2.action = 'End'
            AND DATE(al2.`timestamp`) = :today
        )"
    );
    $checkActive->execute([':fid' => $faculty_id, ':today' => $today, ':now' => $now]);
    $hasActiveClass = intval($checkActive->fetchColumn() ?: 0) > 0;

    if ($hasActiveClass) {
        echo json_encode([
            'ok' => false,
            'message' => 'You already have an active class. Please end it first before starting another class.'
        ]);
        exit;
    }

    // get today's schedules of faculty
    $schedules = $sm->getScheduleByFacultyAndDate($faculty_id, $today);

    foreach ($schedules as $sched) {
        // Apply adjusted start time if present for today
        $startTime = $sched['time_start'];
        if (method_exists($sm, 'getAdjustedStart')) {
            $adj = $sm->getAdjustedStart($sched['id']);
            if ($adj) {
                $startTime = $adj;
            }
        }
        
        // Allow scanning within the scheduled time window or within 30 minutes after start
        // Convert to proper timestamps with today's date for accurate comparison
        $startTs = strtotime($today . ' ' . $startTime);
        $endTs = strtotime($today . ' ' . $sched['time_end']);
        $nowTs = strtotime($today . ' ' . $now);
        $graceEndTs = $startTs + (30 * 60); // 30 minutes after start
        
        // Check if room matches (case-insensitive)
        if (
            strtolower($sched['building'] ?? '') === strtolower($building) &&
            strtolower($sched['room_number'] ?? '') === strtolower($room) &&
            $nowTs >= $startTs &&
            $nowTs <= max($endTs, $graceEndTs)
        ) {
            // Check if already started
            $chkStart = $conn->prepare(
                "SELECT COUNT(*) FROM attendance_logs WHERE faculty_id=:fid AND schedule_id=:sid AND DATE(`timestamp`)=:d AND action='Start'"
            );
            $chkStart->execute([':fid'=>$faculty_id, ':sid'=>$sched['id'], ':d'=>$today]);
            $hasStart = intval($chkStart->fetchColumn() ?: 0) > 0;

            // Check if already ended (explicit End log)
            $chkEnd = $conn->prepare(
                "SELECT COUNT(*) FROM attendance_logs WHERE faculty_id=:fid AND schedule_id=:sid AND DATE(`timestamp`)=:d AND action='End'"
            );
            $chkEnd->execute([':fid'=>$faculty_id, ':sid'=>$sched['id'], ':d'=>$today]);
            $hasEnd = intval($chkEnd->fetchColumn() ?: 0) > 0;

            // If this schedule's time window has already passed, treat it as done
            $isPastScheduledEnd = ($nowTs > $endTs);

            // If schedule already ended or its time has passed, skip to next
            if ($hasStart && ($hasEnd || $isPastScheduledEnd)) {
                continue;
            }

            // If trying to start a class that's currently running, reject
            if ($hasStart && !$hasEnd && !$isPastScheduledEnd) {
                echo json_encode([
                    'ok' => false,
                    'message' => 'This class has already been started. Please do not scan again.'
                ]);
                exit;
            }

            // mark as ongoing
            $sm->setStatusOverrideForDate(
                $sched['id'],
                $faculty_id,
                $today,
                'Ongoing',
                $startTime
            );

            // Log the start class action (same as QR scan)
            require_once __DIR__ . '/../models/ScanModel.php';
            $scanModel = new ScanModel();
            
            $scanModel->logScan([
                'schedule_id' => $sched['id'],
                'faculty_id' => $faculty_id,
                'action' => 'Start',
                'details' => json_encode([
                    'method' => 'manual',
                    'building' => $building,
                    'room_number' => $room,
                    'scan_time' => $now,
                    'scan_date' => $today
                ])
            ]);

            echo json_encode([
                'ok' => true,
                'message' => 'Class started successfully! Attendance has been recorded.',
                'schedule_id' => $sched['id']
            ]);
            exit;
        }
    }

    // If we get here, check what went wrong
    $hasScheduleToday = count($schedules) > 0;
    
    if ($hasScheduleToday) {
        // Check if this exact room has a schedule but outside current time
        $roomSchedules = array_filter($schedules, function($s) use ($building, $room) {
            return strtolower($s['building'] ?? '') === strtolower($building) && 
                   strtolower($s['room_number'] ?? '') === strtolower($room);
        });

        if (!empty($roomSchedules)) {
            // Faculty has schedule in this room but not at current time
            $sched = reset($roomSchedules);
            $schedTime = date('g:i A', strtotime($sched['time_start'])) . ' - ' . date('g:i A', strtotime($sched['time_end']));
            echo json_encode([
                'ok' => false,
                'message' => 'You scanned the correct classroom, but your scheduled class time is ' . $schedTime . '. It\'s not time for your class yet.'
            ]);
            exit;
        }

        // Faculty has schedule today but in different room
        echo json_encode([
            'ok' => false,
            'message' => 'You have a class scheduled today, but NOT in ' . htmlspecialchars($building . ' ' . $room) . '. Please check your schedule.'
        ]);
        exit;
    }

    echo json_encode([
        'ok' => false,
        'message' => 'You have no class scheduled for today. Please check your schedule.'
    ]);
    exit;

/* ============================================================
   END CLASS MANUAL
============================================================ */
case 'end_class_manual':
    header('Content-Type: application/json');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['ok'=>false,'message'=>'Invalid request']);
        exit;
    }

    if (!isset($_SESSION['id'])) {
        echo json_encode(['ok'=>false,'message'=>'Unauthorized']);
        exit;
    }

    $faculty_id = current_user_id();
    $input = json_decode(file_get_contents('php://input'), true);

    $building = trim(strtolower($input['building'] ?? ''));
    $room = trim(strtolower($input['room'] ?? ''));
    $schedule_id = intval($input['schedule_id'] ?? 0);

    if (!$building || !$room) {
        echo json_encode(['ok'=>false,'message'=>'Building and room number are required']);
        exit;
    }

    if ($schedule_id <= 0) {
        echo json_encode(['ok'=>false,'message'=>'No active class to end']);
        exit;
    }

    $sched = $sm->getById($schedule_id);
    if (!$sched) {
        echo json_encode(['ok'=>false,'message'=>'Class not found']);
        exit;
    }

    if ($sched['faculty_id'] != $faculty_id) {
        echo json_encode(['ok'=>false,'message'=>'Unauthorized']);
        exit;
    }

    // Verify the entered room matches the class room
    $db_building = trim(strtolower($sched['building'] ?? ''));
    $db_room = trim(strtolower($sched['room_number'] ?? ''));

    if ($db_building !== $building || $db_room !== $room) {
        echo json_encode([
            'ok' => false,
            'message' => 'This is not the correct room for your class. Please enter the correct classroom location. Expected: ' . htmlspecialchars($db_building . ' ' . $db_room)
        ]);
        exit;
    }

    $today = date('Y-m-d');

    // Check if class has been started by faculty
    $chkStart = $conn->prepare("SELECT COUNT(*) FROM attendance_logs WHERE faculty_id=:fid AND schedule_id=:sid AND DATE(`timestamp`)=:d AND action='Start'");
    $chkStart->execute([':fid'=>$faculty_id, ':sid'=>$schedule_id, ':d'=>$today]);
    $hasStart = intval($chkStart->fetchColumn() ?: 0) > 0;

    if (!$hasStart) {
        echo json_encode(['ok'=>false,'message'=>'Class has not been started yet']);
        exit;
    }

    // Check if class has already been ended
    $chkEnd = $conn->prepare("SELECT COUNT(*) FROM attendance_logs WHERE faculty_id=:fid AND schedule_id=:sid AND DATE(`timestamp`)=:d AND action='End'");
    $chkEnd->execute([':fid'=>$faculty_id, ':sid'=>$schedule_id, ':d'=>$today]);
    $hasEnd = intval($chkEnd->fetchColumn() ?: 0) > 0;

    if ($hasEnd) {
        echo json_encode(['ok'=>false,'message'=>'This class has already been ended']);
        exit;
    }

// Mark the class as ended for today so the room becomes available
            $statusOverride = $sm->getStatusOverrideForDate($schedule_id, $today);
            $newStart = $statusOverride['new_start'] ?? null;
            $sm->setStatusOverrideForDate($schedule_id, $faculty_id, $today, 'Class Done', $newStart);

            // Log the end class action in attendance_logs
    require_once __DIR__ . '/../models/ScanModel.php';
    $scanModel = new ScanModel();

    $scanModel->logScan([
        'schedule_id' => $schedule_id,
        'faculty_id' => $faculty_id,
        'action' => 'End',
        'details' => json_encode([
            'method' => 'manual',
            'building' => $building,
            'room_number' => $room,
            'scan_time' => date('H:i:s'),
            'scan_date' => $today
        ])
    ]);

    echo json_encode([
        'ok' => true,
        'message' => 'Class ended successfully and attendance recorded'
    ]);
    exit;

/* ============================================================
   END CLASS (WITH QR SCAN)
============================================================ */
case 'end_class_scan':
    header('Content-Type: application/json');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['ok'=>false,'message'=>'Invalid request']);
        exit;
    }

    if (!isset($_SESSION['id'])) {
        echo json_encode(['ok'=>false,'message'=>'Unauthorized']);
        exit;
    }

    $faculty_id = current_user_id();
    $input = json_decode(file_get_contents('php://input'), true);

    $scannedData = trim((string)($input['scanned'] ?? ''));
    $schedule_id = intval($input['schedule_id'] ?? 0);
    $room_id = null;

    if (isset($input['room_id']) && ctype_digit(trim((string)$input['room_id']))) {
        $room_id = intval(trim((string)$input['room_id']));
    } elseif (preg_match('/^\s*ROOM:\s*(\d+)/i', $scannedData, $matches)) {
        $room_id = intval($matches[1]);
    } elseif (ctype_digit($scannedData)) {
        $room_id = intval($scannedData);
    } else {
        $parsedUrl = parse_url($scannedData);
        if (isset($parsedUrl['query'])) {
            parse_str($parsedUrl['query'], $queryParams);
            if (isset($queryParams['room_id']) && ctype_digit($queryParams['room_id'])) {
                $room_id = intval($queryParams['room_id']);
            }
        }
    }

    if ($room_id <= 0) {
        echo json_encode(['ok'=>false,'message'=>'Invalid room QR code']);
        exit;
    }

    if ($schedule_id <= 0) {
        echo json_encode(['ok'=>false,'message'=>'No active class to end']);
        exit;
    }

    $sched = $sm->getById($schedule_id);
    if (!$sched) {
        echo json_encode(['ok'=>false,'message'=>'Class not found']);
        exit;
    }

    if ($sched['faculty_id'] != $faculty_id) {
        echo json_encode(['ok'=>false,'message'=>'Unauthorized']);
        exit;
    }

    // Verify the scanned room matches the class room
    if (intval($sched['room_id']) !== $room_id) {
        echo json_encode([
            'ok' => false, 
            'message' => 'This is not the correct room for your class. Please scan the QR code in the correct classroom.'
        ]);
        exit;
    }

    // Check if class has been started by faculty
    $today = date('Y-m-d');
    $chkStart = $conn->prepare("SELECT COUNT(*) FROM attendance_logs WHERE faculty_id=:fid AND schedule_id=:sid AND DATE(`timestamp`)=:d AND action='Start'");
    $chkStart->execute([':fid'=>$faculty_id, ':sid'=>$schedule_id, ':d'=>$today]);
    $hasStart = intval($chkStart->fetchColumn() ?: 0) > 0;

    if (!$hasStart) {
        echo json_encode(['ok'=>false,'message'=>'Class has not been started yet']);
        exit;
    }

    // Check if class has already been ended
    $chkEnd = $conn->prepare("SELECT COUNT(*) FROM attendance_logs WHERE faculty_id=:fid AND schedule_id=:sid AND DATE(`timestamp`)=:d AND action='End'");
    $chkEnd->execute([':fid'=>$faculty_id, ':sid'=>$schedule_id, ':d'=>$today]);
    $hasEnd = intval($chkEnd->fetchColumn() ?: 0) > 0;

    if ($hasEnd) {
        echo json_encode(['ok'=>false,'message'=>'This class has already been ended']);
        exit;
    }

    // Mark the class as ended for today so the room becomes available
    $statusOverride = $sm->getStatusOverrideForDate($schedule_id, $today);
    $newStart = is_array($statusOverride) ? ($statusOverride['new_start'] ?? null) : null;
    $sm->setStatusOverrideForDate($schedule_id, $faculty_id, $today, 'Class Done', $newStart);

    // Log the end class action in attendance_logs
    require_once __DIR__ . '/../models/ScanModel.php';
    $scanModel = new ScanModel();
    
    $scanModel->logScan([
        'schedule_id' => $schedule_id,
        'faculty_id' => $faculty_id,
        'action' => 'End',
        'room_id' => $room_id,
        'scan_time' => date('H:i:s'),
        'scan_date' => $today
    ]);

    echo json_encode([
        'ok' => true,
        'message' => 'Class ended successfully and attendance recorded'
    ]);
    exit;

/* ============================================================
   END CLASS (LEGACY - REDIRECT)
============================================================ */
case 'end_class':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        die('Invalid request');
    }

    $faculty_id = current_user_id();
    $schedule_id = $_POST['schedule_id'] ?? null;

    if (!$schedule_id) die('Missing schedule id');

    $sched = $sm->getById($schedule_id);
    if (!$sched || $sched['faculty_id'] != $faculty_id) {
        die('Unauthorized');
    }

    header("Location: /facoms/app/views/faculty/view_schedule.php?msg=Class+ended");
    exit;

/* ============================================================
   SUBMIT REPORT (Problem/Bug)
============================================================ */
case 'submit_report':
    require_once __DIR__ . '/../models/ReportModel.php';
    $reportModel = new ReportModel();
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['ok' => false, 'message' => 'Invalid request method']);
        exit;
    }

    $faculty_id = current_user_id();

    // Support multipart/form-data (with file) or JSON
    $report_type = '';
    $message = '';
    $attachment_filename = null;

    if (!empty($_POST)) {
        $report_type = $_POST['type'] ?? '';
        $message = trim($_POST['message'] ?? '');
    } else {
        $data = json_decode(file_get_contents('php://input'), true);
        $report_type = $data['type'] ?? '';
        $message = trim($data['message'] ?? '');
    }

    if (!in_array($report_type, ['problem', 'bug'])) {
        echo json_encode(['ok' => false, 'message' => 'Invalid report type']);
        exit;
    }

    if (empty($message)) {
        echo json_encode(['ok' => false, 'message' => 'Message cannot be empty']);
        exit;
    }

    // Create the report (include attachment filename if any)
    $reportId = $reportModel->createReport($faculty_id, $report_type, $message, $attachment_filename);
    
    if ($reportId) {
        // Create notification for department head
        $user = $um->getById($faculty_id);
        $faculty_name = $user['first_name'] . ' ' . $user['last_name'];
        $title = ucfirst($report_type) . ' Report from ' . $faculty_name;
        $message_text = ucfirst($report_type) . ' reported: ' . substr($message, 0, 100) . (strlen($message) > 100 ? '...' : '');
        
        // Get all department heads
        require_once __DIR__ . '/../config/database.php';
        $db = new Database();
        $conn = $db->getConnection();
        $query = "SELECT id FROM users WHERE role = 'department_head'";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $dhs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Send notification to all department heads
        foreach ($dhs as $dh) {
            // link to the specific report view
            $link = '/facoms/app/views/dh/report_view.php?id=' . intval($reportId);
            $nm->createNotification($dh['id'], $title, $message_text, $link);
        }
        
        echo json_encode(['ok' => true, 'message' => 'Report submitted successfully', 'report_id' => $reportId]);
    } else {
        echo json_encode(['ok' => false, 'message' => 'Failed to submit report']);
    }
    exit;


    default:
        echo "Invalid action.";
        break;
}
