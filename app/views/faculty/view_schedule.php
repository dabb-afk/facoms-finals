<?php
// app/views/faculty/view_schedule.php
session_start();
date_default_timezone_set('Asia/Manila');
require_once __DIR__ . '/../../helpers/session_helper.php';
require_role('faculty');

require_once __DIR__ . '/../../models/ScheduleModel.php';
require_once __DIR__ . '/../../models/UserModel.php';
require_once __DIR__ . '/../../models/LeaveModel.php';
require_once __DIR__ . '/../../models/ReservationModel.php';

$sm = new ScheduleModel();
$um = new UserModel();
$lm = new LeaveModel();
$rm = new ReservationModel();

$faculty_id = current_user_id(); // uses your helper
if (!$faculty_id) {
    header("Location: /facoms/app/views/auth/login.php");
    exit;
}

$user = $um->getById($faculty_id);

// date filter (defaults to today)
$date_filter = $_GET['date'] ?? date('Y-m-d');

// fetch schedules for this faculty and date (day-name based)
$schedules = $sm->getScheduleByFacultyAndDate($faculty_id, $date_filter);
$reservedRooms = $rm->getByFacultyAndDate($faculty_id, $date_filter);

$manilaTz = new DateTimeZone('Asia/Manila');
$now = new DateTime("now", $manilaTz);

function fmt12($timeStr) {
    if (empty($timeStr)) return '';
    return date('g:i A', strtotime($timeStr));
}

function displayStatusFor($sm, $sched, $date_filter, $now) {
    // Get override data (may include status_override and new_start)
    $overrideData = null;
    if (method_exists($sm, 'getStatusOverrideForDate')) {
        $overrideData = $sm->getStatusOverrideForDate($sched['id'], $date_filter);
    }
    
    $statusOverride = $overrideData ? ($overrideData['status_override'] ?? null) : null;
    $adjustedStartTime = $overrideData ? ($overrideData['new_start'] ?? null) : null;
    
    // If no adjusted start, use original
    if (!$adjustedStartTime) {
        $adjustedStartTime = $sched['time_start'];
    }
    
    // check attendance logs for this schedule/date/user
    require_once __DIR__ . '/../../config/database.php';
    $db = new Database();
    $conn = $db->getConnection();
    $faculty_id = current_user_id();
    $todayDate = $date_filter;
    
    $chkStart = $conn->prepare("SELECT COUNT(*) FROM attendance_logs WHERE faculty_id=:fid AND schedule_id=:sid AND DATE(`timestamp`)=:d AND action='Start'");
    $chkStart->execute([':fid'=>$faculty_id, ':sid'=>$sched['id'], ':d'=>$todayDate]);
    $hasStart = intval($chkStart->fetchColumn() ?: 0) > 0;

    $chkEnd = $conn->prepare("SELECT COUNT(*) FROM attendance_logs WHERE faculty_id=:fid AND schedule_id=:sid AND DATE(`timestamp`)=:d AND action='End'");
    $chkEnd->execute([':fid'=>$faculty_id, ':sid'=>$sched['id'], ':d'=>$todayDate]);
    $hasEnd = intval($chkEnd->fetchColumn() ?: 0) > 0;

    $tz = new DateTimeZone('Asia/Manila');
    $now = new DateTime('now', $tz);
    $today = $now->format('Y-m-d');
    
    // Build DateTime objects with adjusted start time
    $start_dt = new DateTime($date_filter . ' ' . $adjustedStartTime, $tz);
    $end_dt = new DateTime($date_filter . ' ' . ($sched['time_end'] ?? '00:00:00'), $tz);
    $start_plus_30 = (clone $start_dt)->modify('+30 minutes');
    
    // ============================================
    // Status Determination Logic
    // ============================================
    
    // 1. Check if explicitly cancelled
    if ($statusOverride && strtolower($statusOverride) === 'cancelled') {
        return 'Class Cancelled';
    }
    
    // 2. Check if explicitly occupied (students using room)
    if ($statusOverride && strtolower($statusOverride) === 'occupied') {
        return 'Occupied';
    }
    
    // 3. For past dates - check attendance
    if ($date_filter < $today) {
        if ($hasStart && $hasEnd) {
            return 'Class Done';
        } elseif ($hasStart) {
            return 'Class Done'; // Started in past, assume done
        } else {
            return 'Class Missed';
        }
    }
    
    // 4. For today's classes - time-based logic
    if ($date_filter === $today) {
        // If both start and end logged -> Class Done
        if ($hasStart && $hasEnd) {
            return 'Class Done';
        }
        
        // If started but not yet ended
        if ($hasStart && !$hasEnd) {
            // Check if we're still within class time
            if ($now <= $end_dt) {
                return 'Ongoing';
            } else {
                return 'Class Done';
            }
        }
        
        // Not yet started
        if (!$hasStart) {
            // Before class start time
            if ($now < $start_dt) {
                return 'Upcoming Class';
            }
            
            // Within grace period (start to start+30)
            if ($now >= $start_dt && $now <= $start_plus_30) {
                return 'Late'; // Can still scan but marked as late
            }
            
            // Past grace period but within class time
            if ($now > $start_plus_30 && $now < $end_dt) {
                return 'Late'; // Mark as late but still allow scanning
            }
            
            // Past end time with no start
            if ($now >= $end_dt) {
                return 'Class Missed';
            }
        }
    }
    
    // Default fallback
    return 'Upcoming Class';
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?> — Schedule</title>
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
        --success:#2fa14a;
        --danger:#dc3545;
        --warning:#ff8c00;
        --shadow:0 2px 8px rgba(21,56,79,0.08);
        --border:#e5e7eb;
    }
    *{box-sizing:border-box}
    body{font-family:"Poppins",sans-serif;background:var(--bg);margin:0;color:var(--primary)}
    .wrap{max-width:1100px;margin:0 auto;padding:16px}
    header.app-header{
        background:linear-gradient(135deg,var(--primary) 0%,#2a4a6f 100%);
        color:#fff;
        padding:18px;
        border-radius:0;
        border-bottom:3px solid var(--accent);
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:16px;
    }
    .back-btn{background:rgba(255,255,255,0.2);border:none;color:#fff;padding:8px 12px;border-radius:8px;cursor:pointer;transition:0.3s;font-size:0.9rem;font-weight:600;display:flex;align-items:center;gap:6px}
    .back-btn:hover{background:var(--accent);color:var(--primary)}
    .profile{display:flex;align-items:center;gap:12px;flex:1}
    .profile img{width:56px;height:56px;border-radius:50%;object-fit:cover;background:#fff;}
    .profile-info{display:flex;flex-direction:column}
    .title{font-weight:700;font-size:1rem}
    .subtitle{font-size:0.85rem;color:rgba(255,255,255,0.85)}
    .card{background:var(--card);padding:16px;border-radius:10px;box-shadow:var(--shadow);margin-top:16px}
    .filter-row{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
    .filter-row form{display:flex;gap:8px;align-items:center}
    input[type="date"]{padding:10px;border-radius:8px;border:1px solid var(--border);background:var(--card);font-size:0.9rem;font-family:"Poppins",sans-serif}
    .btn{background:var(--accent);border:none;padding:10px 14px;border-radius:8px;font-weight:700;cursor:pointer;transition:0.3s;color:var(--primary);font-size:0.9rem}
    .btn:hover{background:var(--primary);color:#fff}
    .btn.secondary{background:#e6eef8;color:var(--primary);border:1px solid rgba(21,56,79,0.06)}
    .btn.secondary:hover{background:var(--primary);color:#fff}
    .table-responsive{overflow-x:auto}
    table{width:100%;border-collapse:collapse;margin-top:12px}
    thead th{background:var(--primary);color:#fff;padding:12px;text-align:left;font-weight:700;border:none;font-size:0.9rem}
    tbody td{padding:12px;border-bottom:1px solid var(--border);vertical-align:middle;font-size:0.9rem}
    tbody tr:hover{background:#fafbfc}
    .status-pill{display:inline-block;padding:6px 10px;border-radius:16px;color:#fff;font-weight:600;font-size:0.8rem}
    .s-upcoming{background:var(--primary)}
    .s-done{background:var(--success)}
    .s-cancel{background:var(--accent);color:var(--primary)}
    .s-missed{background:#7a7a7a}
    .s-late{background:var(--warning)}
    .s-ongoing{background:#007bff}
    .action-btn{background:var(--card);border:1px solid var(--border);padding:6px 10px;border-radius:6px;text-decoration:none;color:var(--primary);cursor:pointer;transition:0.3s;font-weight:600;font-size:0.85rem}
    .action-btn:hover{background:var(--accent);color:var(--primary);border-color:var(--accent)}
    .small-note{color:var(--muted);font-size:0.9rem}
    .table-responsive{overflow-x:auto;-webkit-overflow-scrolling:touch}
    @media(max-width:820px){
        header.app-header{flex-direction:column;align-items:flex-start;padding:16px}
        .wrap{padding:12px}
        .card{padding:12px;margin-top:12px}
        .filter-row{flex-direction:column;align-items:stretch;width:100%}
        .filter-row form{width:100%;flex-direction:column}
        .filter-row > div:first-child form{flex-direction:row;align-items:center}
        .filter-row > div:last-child{font-size:0.8rem}
        input[type="date"]{width:100%;padding:8px}
        table{font-size:0.8rem}
        thead th{padding:8px 6px;font-size:0.75rem}
        tbody td{padding:8px 6px;font-size:0.8rem}
        table th:nth-child(2),table td:nth-child(2){display:none}
        .status-pill{padding:4px 8px;font-size:0.7rem}
        .action-btn{padding:4px 8px;font-size:0.75rem;display:block;margin-bottom:4px;width:100%}
        form{display:flex!important;flex-direction:column;gap:4px!important}
        form input[type="time"]{width:100%;padding:6px;font-size:0.8rem}
    }
    @media(max-width:480px){
        .wrap{padding:8px}
        .card{padding:12px}
        table{font-size:0.7rem}
        thead th{padding:6px 4px;font-size:0.65rem}
        tbody td{padding:6px 4px}
        .profile img{width:40px;height:40px}
        .title{font-size:0.95rem}
        .subtitle{font-size:0.75rem}
        header.app-header{padding:12px}
        .btn{padding:8px 10px;font-size:0.8rem}
    }
</style>
</head>
<body>
<div class="wrap">
    <header class="app-header">
        <div class="profile">
            <?php if (!empty($user['photo'])): ?>
                <img src="/facoms/app/public/assets/uploads/<?= htmlspecialchars($user['photo']) ?>" alt="photo" onerror="this.src='/facoms/app/public/assets/uploads/default.png'">
            <?php else: ?>
                <img src="/facoms/app/public/assets/uploads/default.png" alt="photo">
            <?php endif; ?>
            <div>
                <div class="title"><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></div>
                <div class="subtitle">Faculty — Schedule</div>
            </div>
        </div>
        <a href="/facoms/app/views/faculty/dashboard.php" class="back-btn"><i class="fa-solid fa-arrow-left"></i> Back</a>
    </header>

    <div class="card">
        <div class="filter-row">
            <div>
                <form method="GET" style="display:flex;gap:8px;align-items:center">
                    <label for="date" style="font-weight:700;color:var(--primary)">Filter date:</label>
                    <input type="date" id="date" name="date" value="<?= htmlspecialchars($date_filter) ?>" onchange="this.form.submit()">
                </form>
            </div>
            <div class="small-note">Times shown in 12-hour format (AM/PM)</div>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th style="width:120px">Code</th>
                    <th>Subject</th>
                    <th style="width:180px">Room</th>
                    <th style="width:150px">Time</th>
                    <th style="width:150px">Status</th>
                    <th style="width:260px">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($schedules)): ?>
                    <?php foreach ($schedules as $sched): ?>
                        <?php
                            $code = $sched['course_code'] ?? ($sched['code'] ?? 'N/A');
                            $subject = $sched['course_title'] ?? ($sched['subject'] ?? 'N/A');
                            $displayStart = $sched['time_start'] ?? '';

                            if ($date_filter === date('Y-m-d') && method_exists($sm, 'getAdjustedStart')) {
                                $adj = $sm->getAdjustedStart($sched['id']);
                                if ($adj) $displayStart = $adj;
                            }

                            $time_label = fmt12($displayStart) . ' - ' . fmt12($sched['time_end'] ?? '');
                            $disp = displayStatusFor($sm, $sched, $date_filter, $now);

                            $pillClass = 's-upcoming';
                            switch (strtolower($disp)) {
                                case 'class cancelled': $pillClass='s-cancel'; break;
                                case 'class done': $pillClass='s-done'; break;
                                case 'class missed': $pillClass='s-missed'; break;
                                case 'late': $pillClass='s-late'; break;
                                case 'ongoing': $pillClass='s-ongoing'; break;
                                default: $pillClass='s-upcoming'; break;
                            }
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($code) ?></td>
                            <td><?= htmlspecialchars($subject) ?></td>
                            <td><?= htmlspecialchars(($sched['building'] ?? '') . ' ' . ($sched['room_number'] ?? '')) ?></td>
                            <td><?= htmlspecialchars($time_label) ?></td>
                            <td><span class="status-pill <?= $pillClass ?>"><?= htmlspecialchars($disp) ?></span></td>
                            <td>
                                <?php if ($disp === 'Upcoming Class'): ?>
                                    <form method="POST" action="/facoms/app/controllers/FacultyController.php?action=adjust_start" style="display:inline-block;vertical-align:middle">
                                        <input type="hidden" name="schedule_id" value="<?= intval($sched['id']) ?>">
                                        <input type="time" name="new_start" required style="padding:8px;border-radius:8px;border:1px solid #e6e9ef">
                                        <button type="submit" class="action-btn" title="Adjust start time">Adjust</button>
                                    </form>

                                    <a class="action-btn"
                                       href="/facoms/app/controllers/FacultyController.php?action=cant_meet&schedule_id=<?= intval($sched['id']) ?>&date=<?= urlencode($date_filter) ?>"
                                       onclick="return confirm('Are you sure you can\\'t meet this class? This will cancel the class for this date.')">
                                       Can't Meet
                                    </a>
                                <?php elseif ($disp === 'Class Cancelled'): ?>
                                    <a class="action-btn"
                                       href="/facoms/app/controllers/FacultyController.php?action=allow_students&schedule_id=<?= intval($sched['id']) ?>&date=<?= urlencode($date_filter) ?>"
                                       onclick="return confirm('Allow students to use this room for the session? This will mark the slot as occupied for this date (no scanning required).')">
                                       Allow Students
                                    </a>
                                <?php else: ?>
                                    <span class="small-note">No actions available</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align:center;padding:20px;color:var(--muted)">No schedules found for this date.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>

    <div class="card" style="margin-top:16px">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap">
            <div style="font-size:1rem;font-weight:700;color:var(--primary)">Reserved Room(s)</div>
            <div class="small-note">Showing your room reservations for <?= htmlspecialchars($date_filter) ?></div>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th style="width:140px">Room</th>
                        <th style="width:150px">Time</th>
                        <th style="width:200px">Reason</th>
                        <th style="width:120px">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($reservedRooms)): ?>
                        <?php foreach ($reservedRooms as $res): ?>
                            <tr>
                                <td><?= htmlspecialchars(($res['building'] ?? '') . ' ' . ($res['room_number'] ?? '')) ?></td>
                                <td><?= htmlspecialchars(fmt12($res['time_start']) . ' - ' . fmt12($res['time_end'])) ?></td>
                                <td><?= htmlspecialchars($res['reason'] ?? 'No reason provided') ?></td>
                                <td><span class="status-pill <?= strtolower($res['status']) === 'approved' ? 's-done' : (strtolower($res['status']) === 'reserved' ? 's-ongoing' : 's-upcoming') ?>"><?= htmlspecialchars($res['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center;padding:18px;color:var(--muted)">No room reservations found for this date.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
