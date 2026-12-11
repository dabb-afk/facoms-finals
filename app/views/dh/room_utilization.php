<?php
session_start();
require_once __DIR__ . '/../../helpers/session_helper.php';
require_role('department_head');

require_once __DIR__ . '/../../models/RoomModel.php';
require_once __DIR__ . '/../../models/ScheduleModel.php';
require_once __DIR__ . '/../../models/ReservationModel.php';
require_once __DIR__ . '/../../models/UserModel.php';

$roomModel = new RoomModel();
$scheduleModel = new ScheduleModel();
$resModel = new ReservationModel();
$userModel = new UserModel();

// selected date (default today)
$date = $_GET['date'] ?? date('Y-m-d');

// helper functions (copied from dashboard)
function buildOccupiedIntervalsForRoom($room_id, $allSchedules, $overrides, $reservations, $date) {
    $intervals = [];

    // schedules
    foreach ($allSchedules as $s) {
        if (intval($s['room_id']) !== intval($room_id)) continue;
        $dayName = date('l', strtotime($date));
        if ($s['day'] !== $dayName) continue;

        // check override status for this schedule on date
        $statusOverride = null;
        $newStart = null;
        foreach ($overrides as $o) {
            if (!empty($o['schedule_id']) && intval($o['schedule_id']) === intval($s['id']) && $o['date'] === $date) {
                $statusOverride = $o['status_override'] ?? null;
                if (!empty($o['new_start'])) $newStart = $o['new_start'];
            }
        }
        $effectiveStatus = $statusOverride ?? $s['status'];
        if (strtolower($effectiveStatus) === 'cancelled') continue;

        $start = $newStart ?? $s['time_start'];
        $end = $s['time_end'];

        $intervals[] = ['start' => $start, 'end' => $end];
    }

    // reservations
    foreach ($reservations as $r) {
        if (intval($r['room_id']) !== intval($room_id)) continue;
        $intervals[] = ['start' => $r['time_start'], 'end' => $r['time_end']];
    }

    // sort
    usort($intervals, function($a,$b){
        return strtotime($a['start']) - strtotime($b['start']);
    });

    return $intervals;
}

function computeFreeBlocksFromIntervals($occupied, $dayStart = '07:30:00', $dayEnd = '18:00:00') {
    $free = [];
    $cursor = strtotime($dayStart);

    foreach ($occupied as $o) {
        $oStart = strtotime($o['start']);
        $oEnd = strtotime($o['end']);
        if ($oEnd <= $cursor) {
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

// gather data
$allRooms = $roomModel->getAll();
$allSchedules = $scheduleModel->getAll();
$overrides = $scheduleModel->getOverridesByDate($date);
$reservations = $scheduleModel->getReservationsByDate($date);

$roomStats = [];
foreach ($allRooms as $r) {
    $occupied = buildOccupiedIntervalsForRoom($r['id'], $allSchedules, $overrides, $reservations, $date);
    $freeBlocks = computeFreeBlocksFromIntervals($occupied);
    $roomStats[] = [
        'room' => $r,
        'occupied' => $occupied,
        'free' => $freeBlocks
    ];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Room Utilization Report</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
/* basic styles reused from dashboard for consistency */
body{font-family:"Poppins",sans-serif;background:#f4f7f9;color:#1e3557;padding:20px;}
header{background:#1e3557;color:#fff;padding:20px;border-radius:8px;margin-bottom:20px;}
header .back-btn:hover{color:#d9a24a;}
.main{max-width:1200px;margin:0 auto;background:#fff;border-radius:12px;padding:24px;box-shadow:0 8px 24px rgba(21,56,79,0.08);}
.table{width:100%;border-collapse:collapse;margin-top:16px;font-size:0.95rem;}
.table th,.table td{padding:10px 14px;border:1px solid #e5e7eb;text-align:left;}
.table th{background:#e5e5e5;font-weight:600;}
.table tr:nth-child(even){background:#f9fafb;}
.table tr:hover{background:#f1f5f9;}
.form-inline{display:flex;gap:8px;align-items:center;margin-bottom:16px;}
</style>
</head>
<body>
<header>
  <div style="display:flex;align-items:center;gap:20px;">
    <a href="dashboard.php" class="back-btn" style="color:#fff;text-decoration:none;font-weight:600;">
      <i class="fa-solid fa-arrow-left"></i> Back
    </a>
    <h1 style="margin:0;font-size:1.5rem;">Room Utilization for <?php echo htmlspecialchars($date); ?></h1>
  </div>
</header>
<div class="main">
    <form method="get" class="form-inline">
        <label for="date" style="font-weight:600;">Select date:</label>
        <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($date); ?>" style="padding:6px 10px;border:1px solid #ccc;border-radius:4px;">
        <button type="submit" class="btn" style="background:#1e3557;color:#fff;border:none;padding:8px 16px;border-radius:4px;cursor:pointer;">Go</button>
    </form>

    <table class="table">
        <thead>
            <tr><th>Room</th><th>Occupied Intervals</th><th>Free Intervals</th></tr>
        </thead>
        <tbody>
            <?php foreach($roomStats as $rs): ?>
                <tr>
                    <td><?php echo htmlspecialchars($rs['room']['building'] . ' ' . $rs['room']['room_number']); ?></td>
                    <td><?php
                        if (empty($rs['occupied'])) echo '<em>none</em>';
                        else {
                            foreach($rs['occupied'] as $iv) {
                                echo htmlspecialchars($iv['start'].' - '.$iv['end']) . '<br>';
                            }
                        }
                    ?></td>
                    <td><?php
                        if (empty($rs['free'])) echo '<em>none</em>';
                        else {
                            foreach($rs['free'] as $iv) {
                                echo htmlspecialchars($iv['start'].' - '.$iv['end']) . '<br>';
                            }
                        }
                    ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>
