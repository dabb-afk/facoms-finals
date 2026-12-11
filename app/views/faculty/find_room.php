<?php
date_default_timezone_set('Asia/Manila');
session_start();
require_once __DIR__ . '/../../helpers/session_helper.php';
require_role('faculty');

require_once __DIR__ . '/../../models/ScheduleModel.php';
require_once __DIR__ . '/../../models/RoomModel.php';
require_once __DIR__ . '/../../models/ReservationModel.php';

$sm = new ScheduleModel();
require_once __DIR__ . '/../../config/database.php';
$db = new Database();
$conn = $db->getConnection();
$roomModel = new RoomModel();
$resModel = new ReservationModel(); // if you need later (not required by current code)

$faculty_id = current_user_id();

// Filters
$filterDate = $_GET['date'] ?? date('Y-m-d');
$filterRoom = $_GET['room_id'] ?? 'all';
$showAvailable = isset($_GET['available']) ? true : false;
$todayDate = date('Y-m-d');
$isFutureDate = ($filterDate > $todayDate);

// Get all rooms (correct variable used)
$allRooms = $roomModel->getAll();

// load all schedules and overrides and reservations for the selected date
$allSchedules = $sm->getAll();
$overrides = $sm->getOverridesByDate($filterDate);
// IMPORTANT: getReservationsByDate returns Approved/Reserved (Waiting excluded)
$reservations = $sm->getReservationsByDate($filterDate);

// helper: determine if a faculty member has leave on a given date
function facultyHasLeaveOnDate($faculty_id, $date, $conn) {
    $stmt = $conn->prepare("SELECT 1 FROM leaves WHERE faculty_id=:fid AND :date BETWEEN start_date AND end_date AND status IN ('Approved','Pending') LIMIT 1");
    $stmt->execute([':fid' => $faculty_id, ':date' => $date]);
    return (bool) $stmt->fetchColumn();
}

// Build a map of schedules grouped by room for the chosen date
$roomsSchedules = [];
foreach ($allSchedules as $s) {
    $dayName = date('l', strtotime($filterDate));
    if ($s['day'] !== $dayName) continue;
    if ($filterRoom !== 'all' && intval($filterRoom) !== intval($s['room_id'])) continue;
    if (facultyHasLeaveOnDate($s['faculty_id'], $filterDate, $conn)) continue;

    // Determine today's effective status (override -> schedule.status)
    $todayStatus = $sm->getTodayStatus($s['id']) ?? $s['status'];

    if ($showAvailable) {
        if (!($todayStatus === 'Cancelled' && $s['faculty_id'] != $faculty_id)) continue;
    }

    $roomsSchedules[$s['room_id']][] = $s; // keep full schedule row to display
}

// helper: compute occupied intervals for a particular room on the date
function buildOccupiedIntervals($room_id, $schedules, $overrides, $reservations, $date, $conn) {
    $intervals = [];

    // schedules (if not cancelled by override)
    foreach ($schedules as $s) {
        if (intval($s['room_id']) !== intval($room_id)) continue;

        $statusOverride = null;
        foreach ($overrides as $o) {
            if (!empty($o['schedule_id']) && intval($o['schedule_id']) === intval($s['id']) && $o['date'] === $date) {
                $statusOverride = $o['status_override'] ?? null;
            }
        }
        $effectiveStatus = $statusOverride ?? $s['status'];
        if (facultyHasLeaveOnDate($s['faculty_id'], $date, $conn)) {
            continue; // faculty is on leave, do not block this room schedule
        }
        if (strtolower($effectiveStatus) === 'cancelled') {
            continue; // cancelled -> free
        }

        // Check attendance logs to see if class has ended
        $chkEnd = $conn->prepare("SELECT COUNT(*) FROM attendance_logs WHERE schedule_id=:sid AND DATE(`timestamp`)=:d AND action='End'");
        $chkEnd->execute([':sid'=>$s['id'], ':d'=>$date]);
        $hasEnd = intval($chkEnd->fetchColumn() ?: 0) > 0;

        if ($hasEnd) {
            continue; // ended -> free
        }

        // if override has new_start, use it as start else use schedule time_start
        $start = $s['time_start'];
        foreach ($overrides as $o) {
            if (!empty($o['schedule_id']) && intval($o['schedule_id']) === intval($s['id']) && $o['date'] === $date) {
                if (!empty($o['new_start'])) $start = $o['new_start'];
                break;
            }
        }
        $intervals[] = ['start'=>$start, 'end'=>$s['time_end']];
    }

    // reservations (explicit time ranges) — NOTE: reservations here are only Approved/Reserved (Waiting excluded)
    foreach ($reservations as $r) {
        if (intval($r['room_id']) !== intval($room_id)) continue;
        // treat Reserved/Approved statuses as occupied
        $intervals[] = ['start'=>$r['time_start'], 'end'=>$r['time_end']];
    }

    // sort by start time
    usort($intervals, function($a,$b){ return strtotime($a['start']) - strtotime($b['start']); });

    return $intervals;
}

// helper: compute free blocks given occupied intervals and day bounds
function computeFreeBlocks($occupied, $dayStart = '07:30:00', $dayEnd = '19:30:00') {
    $free = [];
    $cursor = strtotime($dayStart);

    foreach ($occupied as $o) {
        $oStart = strtotime($o['start']);
        $oEnd = strtotime($o['end']);
        if ($oEnd <= $cursor) {
            // already passed
            $cursor = max($cursor, $oEnd);
            continue;
        }
        if ($oStart > $cursor) {
            $free[] = ['start'=>date('H:i', $cursor), 'end'=>date('H:i', $oStart)];
        }
        $cursor = max($cursor, $oEnd);
    }
    if ($cursor < strtotime($dayEnd)) {
        $free[] = ['start'=>date('H:i', $cursor), 'end'=>date('H:i', strtotime($dayEnd))];
    }
    return $free;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<title>Find Room</title>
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
    --shadow:0 2px 8px rgba(21,56,79,0.08);
    --border:#e5e7eb;
  }
  *{box-sizing:border-box}
  body{font-family:"Poppins",sans-serif;background:var(--bg);margin:0;padding:0;color:var(--primary)}
  .wrap{max-width:900px;margin:0 auto;padding:16px}
  header.app-header{
    background:var(--primary);
    color:#fff;
    padding:20px;
    border-radius:0;
    border-bottom:3px solid var(--accent);
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:16px;
  }
  .back-btn{background:rgba(255,255,255,0.2);border-radius:8px;padding:8px 12px;display:inline-flex;align-items:center;justify-content:center;color:#fff;text-decoration:none;transition:0.3s;border:none;cursor:pointer;font-weight:600;gap:6px;flex-shrink:0}
  .back-btn:hover{background:var(--accent);color:var(--primary)}
  .hdr-title{font-weight:700;font-size:1.1rem}
  .hdr-sub{font-size:0.9rem;color:rgba(255,255,255,0.9)}
  .hdr-content{flex:1}
  .card{background:var(--card);padding:16px;border-radius:10px;box-shadow:var(--shadow);margin-top:16px}
  .form-inline{display:flex;gap:12px;align-items:center;flex-wrap:wrap}
  .form-inline input[type=date],.form-inline select,.form-inline input[type=time]{
    padding:10px;border-radius:8px;border:1px solid var(--border);background:var(--card);font-size:0.9rem;font-family:"Poppins",sans-serif;
  }
  .form-inline label{font-size:0.9rem;color:var(--primary);font-weight:600}
  .btn{display:inline-block;padding:10px 14px;border-radius:8px;border:none;background:var(--accent);color:var(--primary);font-weight:700;text-decoration:none;cursor:pointer;transition:0.3s;font-size:0.9rem}
  .btn:hover{background:var(--primary);color:#fff}
  .btn.secondary{background:var(--primary);color:#fff}
  .btn.secondary:hover{background:var(--accent);color:var(--primary)}
  .list-item{display:flex;align-items:flex-start;gap:14px;padding:14px;border-radius:10px;background:var(--card);box-shadow:var(--shadow);margin-bottom:12px;border-left:4px solid var(--border)}
  .status-pill{font-weight:700;padding:6px 10px;border-radius:16px;font-size:0.85rem}
  .s-cancel{background:var(--accent);color:var(--primary)}
  .s-occupied{background:#ef8080;color:#fff}
  .s-done{background:#2fa14a;color:#fff}
  .s-available{background:var(--success);color:#fff}
  .reserve-btn{margin-left:auto;padding:8px 12px;border-radius:8px;border:none;background:var(--primary);color:#fff;font-weight:700;text-decoration:none;cursor:pointer;transition:0.3s}
  .reserve-btn:hover{background:var(--accent);color:var(--primary)}
  .small{color:var(--muted);font-size:0.9rem}
  .right-actions{display:flex;gap:8px;align-items:center}
  .schedule-card{padding:12px;border-radius:8px;margin-bottom:8px;background:var(--card);border:1px solid var(--border)}
  .available-block{display:flex;gap:8px;align-items:center;margin-top:8px;padding:10px;border-radius:8px;background:#f0fff4;border:1px solid #c9f2d1;flex-wrap:wrap}
  .reservation-card{padding:12px;border-radius:8px;margin-bottom:8px;background:var(--card);border:1px solid var(--border)}
  .res-status{font-weight:700;padding:6px 10px;border-radius:6px;font-size:0.85rem}
  .res-approved{background:var(--success);color:#fff}
  .res-reserved{background:var(--accent);color:var(--primary)}
  @media(max-width:768px){
    .wrap{padding:10px;max-width:100%!important}
    header.app-header{flex-direction:column;align-items:flex-start;padding:14px;gap:10px}
    .hdr-content{width:100%}
    .hdr-title{font-size:1rem;width:100%}
    .hdr-sub{font-size:0.85rem}
    .back-btn{width:100%;justify-content:flex-start;font-size:0.85rem}
    .card{padding:12px;margin-top:10px;overflow:hidden}
    .form-inline{flex-direction:column;align-items:stretch;gap:8px;width:100%}
    .form-inline > div{width:100%}
    .form-inline input[type=date],.form-inline select{width:100%;padding:10px;font-size:0.9rem}
    .form-inline label{font-size:0.85rem}
    .form-inline .small{font-size:0.75rem}
    .list-item{flex-direction:column;gap:10px;padding:10px;margin-bottom:10px;border-left-width:3px}
    .list-item > div:first-child{min-width:auto;font-size:0.95rem}
    .schedule-card{padding:10px;margin-bottom:6px}
    .schedule-card div{font-size:0.85rem}
    .schedule-card .small{font-size:0.75rem}
    .reservation-card{padding:10px;margin-bottom:6px}
    .res-status{padding:4px 8px;font-size:0.7rem}
    .available-block{flex-direction:column;align-items:flex-start;gap:8px;padding:10px;margin-top:10px;flex-wrap:nowrap;width:100%;overflow:visible}
    .available-block > div:first-child{width:100%;min-width:auto}
    .available-block form{flex-direction:column;width:100%;gap:6px;display:flex!important}
    .available-block label{display:flex;flex-direction:column;gap:4px;width:100%;font-size:0.85rem}
    .available-block label input[type=time]{width:100%;padding:8px;font-size:0.85rem}
    .reserve-btn{width:100%;padding:10px;font-size:0.85rem;margin-left:0;margin-top:0}
    .right-actions{flex-direction:column;width:100%;gap:6px}
    .right-actions .btn{width:100%;font-size:0.85rem}
    .small{font-size:0.75rem}
    .btn{padding:10px 12px;font-size:0.85rem}
  }
</style>
<script>
function confirmAction(form) {
    if (confirm('Reserve this time slot?')) {
        form.submit();
    }
}
</script>
</head>
<body>
  <div class="wrap">
    <header class="app-header">
      <div class="hdr-content">
        <div class="hdr-title">Find Room</div>
        <div class="hdr-sub"><?php echo date('M d, Y', strtotime($filterDate)); ?></div>
      </div>
    </header>

    <div class="card">
      <form class="form-inline" method="GET" action="">
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
          <label for="date">Date</label>
          <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($filterDate); ?>" />
        </div>

        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
          <label for="room">Room</label>
          <select name="room_id" id="room">
            <option value="all">All Rooms</option>
            <?php foreach ($allRooms as $r): ?>
                <option value="<?php echo $r['id']; ?>" <?php if($filterRoom==$r['id']) echo 'selected'; ?>>
                    <?php echo htmlspecialchars($r['building'] . ' ' . $r['room_number']); ?>
                </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div style="display:flex;gap:8px;align-items:center">
          <label style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="available" <?php if($showAvailable) echo 'checked'; ?> /> <span class="small">Show only available</span></label>
          <button type="submit" class="btn secondary">Filter</button>
        </div>
      </form>
    </div>

    <div class="card">
      <?php foreach ($allRooms as $r):
          if ($filterRoom !== 'all' && intval($filterRoom)!==intval($r['id'])) continue;

          $schedules = $roomsSchedules[$r['id']] ?? [];
          // compute occupied intervals for this room (schedules + reservations + overrides)
          $occupied = buildOccupiedIntervals($r['id'], $allSchedules, $overrides, $reservations, $filterDate, $conn);
          $freeBlocks = computeFreeBlocks($occupied);

          // fetch reservations specific to this room to display details (name, reason, status)
          $roomReservations = $sm->getReservationsByDateAndRoom($filterDate, $r['id']);
      ?>
      <div class="list-item">
        <div style="min-width:140px;font-weight:700"><?php echo htmlspecialchars($r['building'].' '.$r['room_number']); ?></div>
        <div style="flex:1">
          <?php if (empty($schedules)): ?>
              <div class="small">No scheduled classes for this room on this date.</div>
          <?php else: ?>
              <?php foreach ($schedules as $s):
                  $start = date('g:i A', strtotime($s['time_start']));
                  $end = date('g:i A', strtotime($s['time_end']));
                  $todayStatus = $sm->getTodayStatus($s['id']) ?? $s['status'];
                  $displayStatus = $todayStatus;
                  $pillClass = 's-available';

                  // If the class has been ended manually or by QR, show it as done
                  $chkEnd = $conn->prepare("SELECT COUNT(*) FROM attendance_logs WHERE schedule_id=:sid AND DATE(`timestamp`)=:d AND action='End'");
                  $chkEnd->execute([':sid'=>$s['id'], ':d'=>$filterDate]);
                  $hasEnd = intval($chkEnd->fetchColumn() ?: 0) > 0;

                  $scheduleEndTs = strtotime($filterDate . ' ' . $s['time_end']);
                  $nowTs = strtotime('now');

                  if ($hasEnd || ($scheduleEndTs <= $nowTs && $filterDate <= date('Y-m-d'))) {
                      $displayStatus = 'Class Done';
                  }

                  if (strtolower($displayStatus) === 'cancelled') {
                      $pillClass = 's-cancel';
                  } elseif (strtolower($displayStatus) === 'class done') {
                      $pillClass = 's-done';
                  } elseif (strtolower($displayStatus) === 'occupied' || strtolower($displayStatus) === 'ongoing' || strtolower($displayStatus) === 'upcoming') {
                      $pillClass = 's-occupied';
                  }
              ?>
                <div class="schedule-card">
                  <div style="display:flex;align-items:center;gap:12px">
                    <div style="flex:1">
                      <div style="font-weight:700"><?php echo htmlspecialchars($s['course_code'].' — '.$s['course_title']); ?></div>
                      <div class="small"><?php echo $start.' - '.$end; ?></div>
                      <div class="small">Reserved by: <?php echo ($s['faculty_id']==$faculty_id)? 'You' : htmlspecialchars(($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? 'Faculty')); ?></div>
                    </div>
                    <div>
                      <div class="status-pill <?php echo $pillClass; ?>"><?php echo htmlspecialchars($displayStatus); ?></div>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
          <?php endif; ?>

          <!-- Reservations (explicit faculty-made reservations) -->
          <?php if (!empty($roomReservations)): ?>
            <div style="margin-top:8px;margin-bottom:6px;font-weight:700;color:var(--navy)">Reservations</div>
            <?php foreach ($roomReservations as $rr):
                $rstart = date('g:i A', strtotime($rr['time_start']));
                $rend = date('g:i A', strtotime($rr['time_end']));
                $resStatus = $rr['status'] ?? 'Reserved';
                $resClass = ($resStatus === 'Approved') ? 'res-approved' : 'res-reserved';
                $resBy = htmlspecialchars(($rr['first_name'] ?? '') . ' ' . ($rr['last_name'] ?? ''));
            ?>
              <div class="reservation-card">
                <div style="display:flex;align-items:center;gap:12px">
                  <div style="flex:1">
                    <div style="font-weight:700"><?php echo $rstart . ' - ' . $rend; ?> <span class="small">• <?php echo htmlspecialchars($rr['reason'] ?? ''); ?></span></div>
                    <div class="small">Reserved by: <?php echo ($rr['faculty_id']==$faculty_id) ? 'You' : $resBy; ?></div>
                  </div>
                  <div style="display:flex;flex-direction:column;align-items:flex-end;gap:6px">
                    <div class="res-status <?php echo $resClass; ?>"><?php echo htmlspecialchars($resStatus); ?></div>
                    <?php if ($rr['faculty_id'] == $faculty_id && strtolower($rr['status']) !== 'approved'): ?>
                      <!-- Cancel Reservation Button -->
                      <div class="right-actions">
                        <a href="/facoms/app/controllers/FacultyController.php?action=cancel_reservation&id=<?php echo intval($rr['id']); ?>" class="btn secondary" onclick="return confirm('Cancel this reservation?')">Cancel</a>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>

          <!-- Inline available blocks for this room -->
          <?php if (empty($freeBlocks)): ?>
            <div class="small" style="margin-top:8px;color:#666">No free blocks available.</div>
          <?php else: ?>
            <?php foreach ($freeBlocks as $b): ?>
              <div class="available-block">
                <div style="min-width:200px">
                  <div style="font-weight:700">Available</div>
                  <div class="small"><?php echo date('g:i A', strtotime($b['start'])) . ' - ' . date('g:i A', strtotime($b['end'])); ?></div>
                </div>

                <form method="POST" action="/facoms/app/controllers/FacultyController.php?action=reserve_block" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                  <input type="hidden" name="room_id" value="<?php echo $r['id']; ?>">
                  <input type="hidden" name="date" value="<?php echo htmlspecialchars($filterDate); ?>">
                  <label class="small">From <input type="time" name="start_time" value="<?php echo $b['start']; ?>" min="<?php echo $b['start']; ?>" max="<?php echo $b['end']; ?>" required></label>
                  <label class="small">To <input type="time" name="end_time" value="<?php echo $b['end']; ?>" min="<?php echo $b['start']; ?>" max="<?php echo $b['end']; ?>" required></label>
                  <?php if ($isFutureDate): ?>
                    <label class="small" style="min-width:220px">Reason <input type="text" name="reason" placeholder="Enter future reservation reason" required></label>
                  <?php endif; ?>
                  <button type="button" class="reserve-btn" onclick="confirmAction(this.form)">Reserve</button>
                </form>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>

        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Back Button -->
  <div style="max-width:1100px;margin:20px auto;padding:0 16px;display:flex;justify-content:flex-end;">
    <a href="/facoms/app/views/faculty/dashboard.php" class="btn secondary" style="text-decoration:none;display:inline-flex;align-items:center;justify-content:center">
      <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
    </a>
  </div>
</body>
</html>
