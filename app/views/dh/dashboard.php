<?php
session_start();
require_once __DIR__ . '/../../helpers/session_helper.php';
require_role('department_head');

require_once __DIR__ . '/../../models/UserModel.php';
require_once __DIR__ . '/../../models/FacultyModel.php';
require_once __DIR__ . '/../../models/RoomModel.php';
require_once __DIR__ . '/../../models/ScheduleModel.php';
require_once __DIR__ . '/../../models/ReservationModel.php';
require_once __DIR__ . '/../../controllers/NotificationController.php';

$userModel = new UserModel();
$facultyModel = new FacultyModel();
$roomModel = new RoomModel();
$scheduleModel = new ScheduleModel();
$resModel = new ReservationModel();
$notificationController = new NotificationController();

$user = $userModel->getById($_SESSION['id']);
$recentNotifications = $notificationController->getUserNotifications($_SESSION['id'], 10);

// Analytics calculations
$todayDate = date('Y-m-d');
$nowTime = date('H:i:s');

$allRooms = $roomModel->getAll();
$allSchedules = $scheduleModel->getAll();
$overrides = $scheduleModel->getOverridesByDate($todayDate);
$reservationsToday = $scheduleModel->getReservationsByDate($todayDate);

// helper: build occupied intervals for a room (schedules + reservations + overrides)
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

    // reservations (Approved / Reserved)
    foreach ($reservations as $r) {
        if (intval($r['room_id']) !== intval($room_id)) continue;
        // treat these as occupied
        $intervals[] = ['start' => $r['time_start'], 'end' => $r['time_end']];
    }

    // sort
    usort($intervals, function($a,$b){
        return strtotime($a['start']) - strtotime($b['start']);
    });

    return $intervals;
}

// helper: compute free blocks given occupied intervals and day bounds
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

// compute analytics
$totalRooms = count($allRooms);
$totalFaculty = $userModel->countFaculty();
$todaysReservationsCount = count($reservationsToday);

// department attendance summary (schedules vs started scans)
$attendanceSummary = $facultyModel->getAttendanceSummary();
if ($attendanceSummary) {
    $totalSchedules = intval($attendanceSummary['total_schedules']);
    $totalStarted = intval($attendanceSummary['total_started']);
    $attendanceRate = $totalSchedules > 0 ? round(100 * $totalStarted / $totalSchedules,1) : 0;
} else {
    $totalSchedules = 0;
    $totalStarted = 0;
    $attendanceRate = 0;
}

// faculty performance rates list (may be used for later table/chart)
$facultyRates = $facultyModel->getFacultyStartRates();
$avgFacultyRate = 0;
if (!empty($facultyRates)) {
    $sumRate = 0;
    $countFac = 0;
    foreach ($facultyRates as $fr) {
        if ($fr['total_scheduled'] > 0) {
            $sumRate += ($fr['started_count'] / $fr['total_scheduled']);
            $countFac++;
        }
    }
    $avgFacultyRate = $countFac > 0 ? round(100 * $sumRate / $countFac,1) : 0;
}

$availableRoomsCount = 0;
$currentOccupiedCount = 0;

foreach ($allRooms as $r) {
    $roomId = $r['id'];
    $occupied = buildOccupiedIntervalsForRoom($roomId, $allSchedules, $overrides, $reservationsToday, $todayDate);
    $freeBlocks = computeFreeBlocksFromIntervals($occupied);

    if (!empty($freeBlocks)) $availableRoomsCount++;

    // is room currently occupied?
    $nowTs = strtotime($nowTime);
    $occupiedNow = false;
    foreach ($occupied as $intv) {
        $s = strtotime($intv['start']);
        $e = strtotime($intv['end']);
        if ($nowTs >= $s && $nowTs < $e) {
            $occupiedNow = true;
            break;
        }
    }
    if ($occupiedNow) $currentOccupiedCount++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Department Head Dashboard</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
  <style>
    *{box-sizing:border-box;margin:0;padding:0;}
    body{
      font-family:"Poppins",sans-serif;
      background:#f4f7f9;
      color:#1e3557;
      min-height:100vh;
      display:flex;
      flex-direction:column;
      position:relative;
    }
    header{
      background:#1e3557;
      color:#fff;
      padding:2rem 1rem 1.5rem;
      text-align:center;
      position:relative;
      z-index:100;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .header-left {
      position: absolute;
      left: 1.5rem;
      display: flex;
      gap: 1.5rem;
    }
    .header-left button {
      background: rgba(255, 255, 255, 0.2);
      border: none;
      color: white;
      font-size: 1.2rem;
      cursor: pointer;
      padding: 8px 12px;
      border-radius: 8px;
      transition: 0.3s;
    }
    .header-left button:hover {
      background: rgba(255, 255, 255, 0.3);
    }
    .header-icons {
      position: absolute;
      right: 1.5rem;
      top: 1rem;
      display: flex;
      gap: 1rem;
      align-items: center;
    }
    .notification-trigger {
      position: relative;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 52px;
      height: 52px;
      border-radius: 14px;
      background: rgba(255,255,255,0.15);
      cursor: pointer;
      transition: transform 0.2s, background 0.2s;
    }
    .notification-trigger:hover {
      transform: translateY(-1px);
      background: rgba(255,255,255,0.25);
    }
    .notification-bell {
      font-size: 1.4rem;
      color: #fff;
      transition: color 0.2s;
    }
    .notification-badge {
      position: absolute;
      top: 8px;
      right: 8px;
      min-width: 22px;
      height: 22px;
      padding: 0 6px;
      border-radius: 999px;
      background: #e63946;
      color: #fff;
      font-size: 0.8rem;
      font-weight: 700;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      box-shadow: 0 0 0 3px rgba(255,255,255,0.15);
      pointer-events: none;
    }
    .header-icons i {
      transition: 0.3s;
    }
    .header-icons i:hover {
      color: #d9a24a;
    }
    .profile{display:flex;flex-direction:column;align-items:center;margin-top:1rem;}
    .profile img{
      width:120px;height:120px;border-radius:50%;border:4px solid white;object-fit:cover;
      background:white;
    }
    .performance-header {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 1rem;
      margin-bottom: 1rem;
      flex-wrap: wrap;
    }
    .performance-header h2 {
      margin: 0;
      font-size: 1.6rem;
    }
    .performance-description {
      color: #52637a;
      font-size: 0.95rem;
      max-width: 640px;
      line-height: 1.5;
    }
    .perf-summary-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 18px;
      margin-top: 16px;
    }
    .perf-card {
      background: #fff;
      border: 1px solid #e5e7eb;
      border-radius: 16px;
      padding: 20px;
      box-shadow: 0 10px 30px rgba(24,49,88,0.06);
      min-height: 170px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }
    .perf-card-title {
      color: #556c8d;
      font-size: 0.95rem;
      font-weight: 600;
      margin-bottom: 12px;
    }
    .perf-card-value {
      color: #1e3557;
      font-size: 2.25rem;
      font-weight: 700;
      margin-bottom: 14px;
    }
    .perf-progress {
      width: 100%;
      height: 10px;
      background: #eef3f8;
      border-radius: 999px;
      overflow: hidden;
      margin-bottom: 10px;
    }
    .perf-progress-fill {
      display: block;
      height: 100%;
      background: linear-gradient(90deg, #d9a24a 0%, #1e3557 100%);
      border-radius: 999px;
    }
    .perf-card-meta {
      color: #718096;
      font-size: 0.85rem;
    }
    .perf-table-wrapper {
      margin-top: 26px;
      overflow-x: auto;
    }
    .perf-table {
      width: 100%;
      border-collapse: collapse;
      background: #fff;
      border: 1px solid #e5e7eb;
      border-radius: 14px;
      overflow: hidden;
    }
    .perf-table thead {
      background: #f3f6fb;
    }
    .perf-table th,
    .perf-table td {
      padding: 14px 16px;
      text-align: left;
      border-bottom: 1px solid #edf2f7;
      color: #324057;
      font-size: 0.94rem;
    }
    .perf-table th {
      font-weight: 700;
      letter-spacing: 0.02em;
      color: #475569;
    }
    .perf-table tbody tr:hover {
      background: #fbfcff;
    }
    .perf-rate-badge {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 70px;
      padding: 6px 10px;
      border-radius: 999px;
      font-weight: 700;
      font-size: 0.85rem;
      color: #fff;
    }
    .perf-rate-high { background: #1e3557; }
    .perf-rate-medium { background: #d9a24a; }
    .perf-rate-low { background: #e63946; }
    .profile-name{font-size:1.6rem;font-weight:700;margin-top:0.8rem;text-transform:uppercase;}
    .profile-role{color:#dce3f0;font-size:1rem;margin-top:0.2rem;}
    main{
      flex:1;display:flex;flex-direction:column;align-items:center;
      padding:2rem 1rem;
    }

    /* analytics charts */
    .analytics {
      width:100%;
      max-width:1200px;
      background: #fff;
      border-radius:12px;
      box-shadow: 0 8px 24px rgba(21,56,79,0.08);
      padding:24px;
      margin-bottom:24px;
    }
    .analytics h2 {
      margin-bottom:20px;
      color:#1e3557;
      font-size:1.5rem;
    }
    .charts-grid {
      display:grid;
      grid-template-columns:repeat(auto-fit,minmax(320px,1fr));
      gap:24px;
    }
    /* allow certain charts to span two columns */
    .chart-container.full-span {
      grid-column: span 2;
    }
    .chart-container {
      position:relative;
      height:300px;
      background:#f9fafb;
      border-radius:10px;
      padding:16px;
      border:1px solid #e5e7eb;
    }
    .chart-label {
      text-align:center;
      font-weight:700;
      color:#1e3557;
      margin-bottom:12px;
      font-size:0.95rem;
    }

    .buttons{
      margin-top:8px;width:100%;max-width:600px;display:flex;flex-direction:column;gap:1rem;
    }
    .btn{
      display:block;width:100%;text-align:center;padding:1rem;
      font-size:1.1rem;font-weight:700;border:none;border-radius:8px;
      cursor:pointer;text-decoration:none;transition:.3s;
      background:#d9a24a;
      color:#1e3557;
    }
    .btn:hover{
      background:#1e3557;
      color:#d9a24a;
      transform:translateY(-2px);
    }

    @media (max-width:768px){
      header{
        padding:1.5rem 1rem 1rem;
      }
      .header-icons{
        position: absolute;
        right: 1rem;
        top: 1rem;
      }
      .profile img{
        width:80px;height:80px;
      }
      .profile-name{
        font-size:1.2rem;
      }
      .analytics{
        padding:16px;
        margin-bottom:16px;
      }
      .analytics h2{
        font-size:1.1rem;
        margin-bottom:16px;
      }
      .charts-grid{
        grid-template-columns:1fr;
        gap:16px;
      }
      .chart-container{
        height:250px;
        padding:12px;
      }
      .chart-label{
        font-size:0.85rem;
        margin-bottom:8px;
      }
      .buttons{
        max-width:100%;
        width:100%;
      }
      .btn{
        padding:0.75rem;
        font-size:0.95rem;
      }
      main{
        padding:1rem;
      }
    }

    /* Modal styles for notifications */
    .modal{
      display:none;position:fixed;z-index:1000;left:0;top:0;
      width:100%;height:100%;background-color:rgba(0,0,0,0.5);
    }
    .modal.show{
      display:flex;align-items:center;justify-content:center;
    }
    .modal-content{
      background:#fff;border-radius:12px;width:90%;max-width:600px;
      max-height:90vh;overflow-y:auto;box-shadow:0 10px 40px rgba(0,0,0,0.3);
    }
    .modal-header{
      padding:20px;border-bottom:1px solid #e5e7eb;
      display:flex;align-items:center;justify-content:space-between;
    }
    .modal-header h2{margin:0;font-size:1.2rem;color:#1e3557;}
    .modal-close{background:none;border:none;font-size:1.5rem;
      color:#6b7280;cursor:pointer;transition:0.3s;}
    .modal-close:hover{color:#1e3557;}
    .modal-body{padding:20px;}
    .modal-footer{
      padding:20px;border-top:1px solid #e5e7eb;
      display:flex;gap:10px;justify-content:flex-end;
    }
    .modal-btn{
      padding:10px 16px;border-radius:8px;border:none;
      font-weight:600;cursor:pointer;transition:0.3s;
    }
    .modal-btn-close{background:#e5e7eb;color:#1e3557;}
    .modal-btn-close:hover{background:#1e3557;color:#fff;}

    /* Notification Drawer Styles */
    .notification-drawer{
      display:none;position:fixed;top:0;right:0;width:350px;max-width:90%;
      height:100vh;background:#fff;box-shadow:-2px 0 10px rgba(0,0,0,0.3);
      z-index:999;overflow-y:auto;animation:slideInRight 0.3s;
      flex-direction:column;
    }
    .notification-drawer.show{
      display:flex;
    }
    @keyframes slideInRight{
      from{transform:translateX(100%)}to{transform:translateX(0)}
    }
    .drawer-header{
      padding:20px;border-bottom:1px solid #e5e7eb;
      background:linear-gradient(135deg,#1e3557 0%,#2a4a6f 100%);
      color:#fff;display:flex;align-items:center;justify-content:space-between;
      flex-shrink:0;
    }
    .drawer-header h3{margin:0;font-size:1.1rem}
    .drawer-close{background:none;border:none;color:#fff;font-size:1.5rem;
      cursor:pointer;transition:0.3s}
    .drawer-close:hover{color:#d9a24a}
    .drawer-content{flex:1;overflow-y:auto}
    .notif-list{list-style:none;padding:0;margin:0}
    .notif-item{padding:16px;border-bottom:1px solid #e5e7eb;cursor:pointer;
      transition:0.2s;display:flex;gap:12px}
    .notif-item:hover{background:#f9fafb}
    .notif-item.unread{background:#f0f7ff}
    .notif-icon-small{width:40px;height:40px;border-radius:50%;
      display:flex;align-items:center;justify-content:center;color:#fff;
      flex-shrink:0;font-size:1rem}
    .notif-content-small{flex:1;min-width:0}
    .notif-title-small{font-weight:700;color:#1e3557;font-size:0.9rem;margin-bottom:4px}
    .notif-msg-small{color:#6b7280;font-size:0.85rem;margin-bottom:4px;
      overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    .notif-time-small{color:#999;font-size:0.8rem}
    .no-notifs{padding:40px 20px;text-align:center;color:#6b7280}
    .no-notifs i{font-size:2rem;color:#e5e7eb;margin-bottom:12px;display:block}
    @media(max-width:768px){
      .notification-drawer{width:100%;max-width:100%}
    }

    /* Sidebar Menu Styles */
    .sidebar {
      position: fixed;
      left: 0;
      top: 0;
      width: 260px;
      height: 100vh;
      background: linear-gradient(135deg, #1e3557 0%, #2a4a6f 100%);
      color: #fff;
      overflow-y: auto;
      z-index: 998;
      padding-top: 80px;
      transform: translateX(-100%);
      transition: transform 0.3s;
    }

    .sidebar.active {
      transform: translateX(0);
    }

    .sidebar-menu {
      list-style: none;
      padding: 0;
      margin: 0;
      display: flex;
      flex-direction: column;
      height: 100%;
    }

    .sidebar-item {
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .sidebar-link {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 14px 20px;
      color: #fff;
      text-decoration: none;
      transition: 0.3s;
      font-weight: 500;
    }

    .sidebar-link:hover,
    .sidebar-link.active {
      background: rgba(217, 162, 74, 0.2);
      border-left: 4px solid #d9a24a;
      padding-left: 16px;
    }

    .sidebar-link i {
      width: 24px;
      text-align: center;
      font-size: 1.1rem;
    }

    .sidebar-section-title {
      padding: 12px 20px;
      font-size: 0.8rem;
      font-weight: 700;
      text-transform: uppercase;
      color: rgba(255, 255, 255, 0.6);
      margin-top: 12px;
    }

    .sidebar-close {
      position: absolute;
      top: 16px;
      right: 16px;
      background: rgba(255, 255, 255, 0.2);
      border: none;
      color: white;
      font-size: 1.5rem;
      cursor: pointer;
      padding: 8px 12px;
      border-radius: 8px;
      transition: 0.3s;
    }

    .sidebar-close:hover {
      background: rgba(255, 255, 255, 0.3);
    }

    .sidebar-toggle {
      display: flex;
      position: fixed;
      top: 20px;
      left: 20px;
      background: rgba(255, 255, 255, 0.2);
      border: none;
      color: #fff;
      width: 40px;
      height: 40px;
      border-radius: 6px;
      cursor: pointer;
      z-index: 1001;
      font-size: 1.2rem;
      align-items: center;
      justify-content: center;
      transition: 0.3s;
    }

    .sidebar-toggle:hover {
      background: rgba(255, 255, 255, 0.3);
    }

    .sidebar-overlay {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.5);
      z-index: 997;
    }

    .sidebar-overlay.active {
      display: block;
    }

    @media(max-width:768px){
      .sidebar {
        width: 280px;
      }
      .sidebar {
        transform: translateX(-100%);
      }
      .sidebar.active {
        transform: translateX(0);
      }
      main {
        margin-left: 0;
      }
    }

    @media(min-width:769px){
      main {
        margin-left: 0;
      }
      .sidebar {
        transform: translateX(-100%);
      }
      .sidebar.active {
        transform: translateX(0);
      }
    }
  </style>
</head>
<body>
<!-- Sidebar Menu -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>
<nav class="sidebar" id="sidebar">
  <button class="sidebar-close" onclick="toggleSidebar()">
    <i class="fa-solid fa-xmark"></i>
  </button>
  <ul class="sidebar-menu">
    <li class="sidebar-section-title">Main Menu</li>
    
    <li class="sidebar-item">
      <a href="dashboard.php" class="sidebar-link active">
        <i class="fa-solid fa-chart-line"></i>
        <span>Dashboard</span>
      </a>
    </li>

    <li class="sidebar-item">
      <a href="manage_faculty.php" class="sidebar-link">
        <i class="fa-solid fa-users"></i>
        <span>Manage Faculty</span>
      </a>
    </li>

    <li class="sidebar-item">
      <a href="manage_rooms.php" class="sidebar-link">
        <i class="fa-solid fa-door-open"></i>
        <span>Manage Rooms</span>
      </a>
    </li>

    <li class="sidebar-item">
      <a href="manage_schedule.php" class="sidebar-link">
        <i class="fa-solid fa-calendar"></i>
        <span>Manage Schedule</span>
      </a>
    </li>

    <li class="sidebar-item">
      <a href="room_reservations.php" class="sidebar-link">
        <i class="fa-solid fa-key"></i>
        <span>Room Reservations</span>
      </a>
    </li>

    <li class="sidebar-item">
      <a href="room_utilization.php" class="sidebar-link">
        <i class="fa-solid fa-chart-bar"></i>
        <span>Room Utilization</span>
      </a>
    </li>

    <li class="sidebar-section-title">Reports</li>

    <li class="sidebar-item">
      <a href="manage_reports.php" class="sidebar-link">
        <i class="fa-solid fa-file-alt"></i>
        <span>Show All Reports</span>
      </a>
    </li>

    <li class="sidebar-section-title" style="margin-top: auto;">Account</li>

    <li class="sidebar-item">
      <a href="/facoms/app/public/logout.php" class="sidebar-link" style="color: #ff6b6b;">
        <i class="fa-solid fa-right-from-bracket"></i>
        <span>Logout</span>
      </a>
    </li>
  </ul>
</nav>

<header>
  <div class="header-left">
    <button class="sidebar-toggle" onclick="toggleSidebar()">
      <i class="fa-solid fa-bars"></i>
    </button>
  </div>
  <div class="header-icons">
    <?php 
    $unreadCount = 0;
    foreach ($recentNotifications as $notif) {
        if (!$notif['is_read']) {
            $unreadCount++;
        }
    }
    ?>
    <div class="notification-trigger" onclick="toggleNotificationDrawer()">
      <i class="fa-solid fa-bell notification-bell"></i>
      <?php if ($unreadCount > 0): ?>
      <span class="notification-badge"><?php echo $unreadCount; ?></span>
      <?php endif; ?>
    </div>
  </div>
  <div class="profile">
    <img src="/facoms/app/public/assets/uploads/<?= !empty($user['photo']) ? htmlspecialchars($user['photo']) : 'default.png' ?>" alt="Profile" onerror="this.src='/facoms/app/public/assets/uploads/default.png'">
    <div class="profile-name"><?= strtoupper(htmlspecialchars($user['first_name'].' '.$user['last_name'])) ?></div>
    <div class="profile-role">Department Head</div>
  </div>
</header>

<main>
  <!-- Action Buttons -->
  <div class="buttons">
    <a href="manage_faculty.php" class="btn">Manage Faculty</a>
    <a href="manage_rooms.php" class="btn">Manage Rooms</a>
    <a href="manage_schedule.php" class="btn">Manage Schedule</a>
    <a href="room_reservations.php" class="btn">Room Reservations</a>
    <a href="room_utilization.php" class="btn">Room Utilization Report</a>
  </div>
  <br>

  <!-- Analytics Charts -->
  <div class="analytics">
    <h2>Department Analytics</h2>
    <div class="charts-grid">
      <!-- Bar Chart -->
      <div class="chart-container">
        <div class="chart-label">Room Status Overview</div>
        <canvas id="roomStatusChart"></canvas>
      </div>
      <!-- Pie Chart -->
      <div class="chart-container">
        <div class="chart-label">Faculty & Facilities</div>
        <canvas id="facultyRoomsChart"></canvas>
      </div>
      <!-- Attendance Rate Chart -->
      <div class="chart-container">
        <div class="chart-label">Attendance Rate</div>
        <canvas id="attendanceRateChart"></canvas>
      </div>
      <!-- Line Chart (spans two columns) -->
      <div class="chart-container full-span">
        <div class="chart-label">Today's Activity</div>
        <canvas id="activityChart"></canvas>
      </div>
    </div>
  </div>

  <!-- Faculty Performance Summary -->
  <div class="analytics faculty-performance" style="margin-top:40px;">
    <div class="performance-header">
      <div>
        <h2>Faculty Performance</h2>
        <p class="performance-description">Review department-class start metrics, the latest faculty performance summary, and individual rates for scheduling accountability.</p>
      </div>
    </div>
    <div class="perf-summary-grid">
      <div class="perf-card">
        <div class="perf-card-title">Avg. Class Start Rate</div>
        <div class="perf-card-value"><?= $avgFacultyRate; ?>%</div>
        <div class="perf-progress">
          <span class="perf-progress-fill" style="width: <?= min(100, $avgFacultyRate); ?>%;"></span>
        </div>
        <div class="perf-card-meta">Performance indicator based on attended classes.</div>
      </div>
      <div class="perf-card">
        <div class="perf-card-title">Total Scheduled Classes</div>
        <div class="perf-card-value"><?= $totalSchedules; ?></div>
        <div class="perf-card-meta">All classes scheduled for the current period.</div>
      </div>
      <div class="perf-card">
        <div class="perf-card-title">Classes Started</div>
        <div class="perf-card-value"><?= $totalStarted; ?></div>
        <div class="perf-card-meta">Classes that began on time from the schedule.</div>
      </div>
    </div>

    <?php if (!empty($facultyRates)): ?>
    <div class="perf-table-wrapper">
      <h3 style="margin-bottom: 14px;">Individual Faculty Rates</h3>
      <table class="perf-table">
        <thead>
          <tr>
            <th>Faculty</th>
            <th>Scheduled</th>
            <th>Started</th>
            <th>Rate</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach($facultyRates as $fr): ?>
          <?php
            $rateValue = $fr['total_scheduled'] > 0 ? round(100 * $fr['started_count'] / $fr['total_scheduled'],1) : null;
            $rateClass = $rateValue === null ? 'perf-rate-medium' : ($rateValue >= 90 ? 'perf-rate-high' : ($rateValue >= 70 ? 'perf-rate-medium' : 'perf-rate-low'));
          ?>
          <tr>
            <td><?= htmlspecialchars($fr['first_name'] . ' ' . $fr['last_name']); ?></td>
            <td><?= intval($fr['total_scheduled']); ?></td>
            <td><?= intval($fr['started_count']); ?></td>
            <td>
              <?php if ($rateValue !== null): ?>
                <span class="perf-rate-badge <?= $rateClass; ?>"><?= $rateValue; ?>%</span>
              <?php else: ?>
                <span class="perf-rate-badge perf-rate-medium">N/A</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</main>

<script>
  // Room Status Chart (Bar)
  const ctx1 = document.getElementById('roomStatusChart').getContext('2d');
  new Chart(ctx1, {
    type: 'bar',
    data: {
      labels: ['Total', 'Available Today', 'Occupied Now', 'Reservations'],
      datasets: [{
        label: 'Room Count',
        data: [<?php echo $totalRooms; ?>, <?php echo $availableRoomsCount; ?>, <?php echo $currentOccupiedCount; ?>, <?php echo $todaysReservationsCount; ?>],
        backgroundColor: ['#1e3557', '#d9a24a', '#e74c3c', '#27ae60'],
        borderColor: ['#1e3557', '#d9a24a', '#e74c3c', '#27ae60'],
        borderWidth: 1,
        borderRadius: 6
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false }
      },
      scales: {
        y: {
          beginAtZero: true,
          ticks: { stepSize: 1 }
        }
      }
    }
  });

  // Attendance Rate Chart (Doughnut)
  const ctx4 = document.getElementById('attendanceRateChart').getContext('2d');
  new Chart(ctx4, {
    type: 'doughnut',
    data: {
      labels: ['Started','Not Started'],
      datasets: [{
        data: [<?php echo $totalStarted; ?>, <?php echo max(0, $totalSchedules - $totalStarted); ?>],
        backgroundColor: ['#27ae60','#e74c3c'],
        borderColor:['#fff','#fff'],
        borderWidth:2
      }]
    },
    options:{
      responsive:true,
      maintainAspectRatio:false,
      plugins:{
        legend:{position:'bottom'}
      }
    }
  });

  // Faculty & Rooms Pie Chart
  const ctx2 = document.getElementById('facultyRoomsChart').getContext('2d');
  new Chart(ctx2, {
    type: 'doughnut',
    data: {
      labels: ['Faculty', 'Rooms'],
      datasets: [{
        data: [<?php echo $totalFaculty; ?>, <?php echo $totalRooms; ?>],
        backgroundColor: ['#d9a24a', '#1e3557'],
        borderColor: ['#fff', '#fff'],
        borderWidth: 3
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          position: 'bottom',
          labels: { padding: 15, font: { size: 12 } }
        }
      }
    }
  });

  // Activity Chart (Line) – spans wide
  const ctx3 = document.getElementById('activityChart').getContext('2d');
  new Chart(ctx3, {
    type: 'line',
    data: {
      labels: ['Free', 'Occupied', 'Reserved'],
      datasets: [{
        label: 'Room Status Distribution',
        data: [<?php echo $availableRoomsCount; ?>, <?php echo $currentOccupiedCount; ?>, <?php echo $todaysReservationsCount; ?>],
        borderColor: '#d9a24a',
        backgroundColor: 'rgba(217, 162, 74, 0.1)',
        borderWidth: 3,
        fill: true,
        tension: 0.4,
        pointBackgroundColor: '#1e3557',
        pointBorderColor: '#fff',
        pointBorderWidth: 2,
        pointRadius: 6
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          labels: { padding: 15, font: { size: 12 } }
        }
      },
      scales: {
        y: {
          beginAtZero: true,
          ticks: { stepSize: 1 }
        }
      }
    }
  });
</script>

<!-- Bug Report Modal -->
<div id="bugReportModal" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h2>Bug Report Details</h2>
      <button class="modal-close" onclick="closeBugReportModal()">&times;</button>
    </div>
    <div class="modal-body" id="bugReportModalBody">
      <!-- Content will be loaded via AJAX -->
    </div>
    <div class="modal-footer">
      <button class="modal-btn modal-btn-close" onclick="closeBugReportModal()">Close</button>
    </div>
  </div>
</div>

<!-- Notification Drawer -->
<div id="notificationDrawer" class="notification-drawer">
  <div class="drawer-header">
    <h3>Notifications</h3>
    <button class="drawer-close" onclick="closeNotificationDrawer()">&times;</button>
  </div>
  <div class="drawer-content">
    <?php if (empty($recentNotifications)): ?>
      <div class="no-notifs">
        <i class="fa-solid fa-bell-slash"></i>
        <p>No notifications</p>
      </div>
    <?php else: ?>
      <ul class="notif-list">
        <?php foreach ($recentNotifications as $notif): 
          $isBugReport = stripos($notif['title'], 'Report') !== false && stripos($notif['message'], 'reported') !== false;
          $isLeaveRequest = stripos($notif['title'], 'Leave') !== false || stripos($notif['message'], 'leave') !== false;
          $isReservation = stripos($notif['message'], 'reservation') !== false || stripos($notif['title'], 'reservation') !== false;
          
          $icon = 'fa-bell';
          $bgColor = '#1e3557';
          if ($isBugReport) {
            $icon = 'fa-triangle-exclamation';
            $bgColor = '#e63946';
          } elseif ($isLeaveRequest) {
            $icon = 'fa-calendar';
            $bgColor = '#d9a24a';
          } elseif ($isReservation) {
            $icon = 'fa-door-open';
            $bgColor = '#2fa14a';
          }
          
          $reportIdMatch = [];
          if ($isBugReport && preg_match('/report_view\.php\?id=(\d+)/', $notif['link'] ?? '', $reportIdMatch)) {
            $clickHandler = "openBugReportModal(" . intval($reportIdMatch[1]) . "); closeNotificationDrawer();";
          } elseif ($isLeaveRequest) {
            $clickHandler = "openLeaveModal(" . intval($notif['id']) . "); closeNotificationDrawer();";
          } else {
            $clickHandler = "window.location.href='" . htmlspecialchars($notif['link'] ?? '/facoms/app/views/dh/notifications.php') . "'; closeNotificationDrawer();";
          }
        ?>
        <li class="notif-item <?php echo !$notif['is_read'] ? 'unread' : ''; ?>" onclick="<?php echo $clickHandler; ?>">
          <div class="notif-icon-small" style="background:<?php echo $bgColor; ?>">
            <i class="fa-solid <?php echo $icon; ?>"></i>
          </div>
          <div class="notif-content-small">
            <div class="notif-title-small"><?php echo htmlspecialchars($notif['title']); ?></div>
            <div class="notif-msg-small"><?php echo htmlspecialchars($notif['message']); ?></div>
            <div class="notif-time-small"><?php echo date('M d, H:i', strtotime($notif['created_at'])); ?></div>
          </div>
        </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</div>

<!-- Leave Request Modal -->
<div id="leaveModal" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h2>Leave Request Details</h2>
      <button class="modal-close" onclick="closeLeaveModal()">&times;</button>
    </div>
    <div class="modal-body" id="leaveModalBody">
      <!-- Content will be loaded via AJAX -->
    </div>
    <div class="modal-footer">
      <button class="modal-btn modal-btn-close" onclick="closeLeaveModal()">Close</button>
    </div>
  </div>
</div>

<!-- Bug Report Modal -->
<div id="bugReportModal" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h2>Report Details</h2>
      <button class="modal-close" onclick="closeBugReportModal()">&times;</button>
    </div>
    <div class="modal-body" id="bugReportModalBody">
      <!-- Content will be loaded via AJAX -->
    </div>
    <div class="modal-footer">
      <button class="modal-btn modal-btn-close" onclick="closeBugReportModal()">Close</button>
    </div>
  </div>
</div>

<script>
  function toggleNotificationDrawer() {
    const drawer = document.getElementById('notificationDrawer');
    drawer.classList.toggle('show');
  }

  function closeNotificationDrawer() {
    const drawer = document.getElementById('notificationDrawer');
    drawer.classList.remove('show');
  }

  function openBugReportModal(reportId) {
    const modal = document.getElementById('bugReportModal');
    const body = document.getElementById('bugReportModalBody');
    body.innerHTML = '<div style="text-align: center; padding: 20px;"><i class="fa-solid fa-spinner fa-spin"></i> Loading...</div>';
    modal.classList.add('show');

    fetch('/facoms/app/views/dh/report_view_ajax.php?id=' + reportId)
      .then(response => response.text())
      .then(html => {
        body.innerHTML = html;
      })
      .catch(error => {
        body.innerHTML = '<div style="color: red; padding: 20px;">Error loading report: ' + error.message + '</div>';
      });
  }

  function openLeaveModal(notificationId) {
    const modal = document.getElementById('leaveModal');
    const body = document.getElementById('leaveModalBody');
    body.innerHTML = '<div style="text-align: center; padding: 20px;"><i class="fa-solid fa-spinner fa-spin"></i> Loading...</div>';
    modal.classList.add('show');

    // Fetch leave details
    fetch('/facoms/app/views/dh/leave_view_ajax.php?id=' + notificationId)
      .then(response => response.text())
      .then(html => {
        body.innerHTML = html;
      })
      .catch(error => {
        body.innerHTML = '<div style="color: red; padding: 20px;">Error loading leave request: ' + error.message + '</div>';
      });
  }

  function closeLeaveModal() {
    const modal = document.getElementById('leaveModal');
    modal.classList.remove('show');
  }

  function closeBugReportModal() {
    const modal = document.getElementById('bugReportModal');
    modal.classList.remove('show');
  }

  // Close modals when clicking outside of it
  window.onclick = function(event) {
    const leaveModal = document.getElementById('leaveModal');
    const bugReportModal = document.getElementById('bugReportModal');
    if (event.target == leaveModal) {
      closeLeaveModal();
    }
    if (event.target == bugReportModal) {
      closeBugReportModal();
    }
  }

  // Close drawer when clicking outside
  document.addEventListener('click', function(event) {
    const drawer = document.getElementById('notificationDrawer');
    const bellIcon = document.querySelector('.header-icons i');
    if (!drawer.contains(event.target) && !bellIcon.contains(event.target)) {
      closeNotificationDrawer();
    }
  });

  // Sidebar toggle functionality
  function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    sidebar.classList.toggle('active');
    overlay.classList.toggle('active');
  }

  // Close sidebar on window resize if it goes above 768px
  window.addEventListener('resize', function() {
    if (window.innerWidth > 768) {
      const sidebar = document.getElementById('sidebar');
      const overlay = document.getElementById('sidebarOverlay');
      sidebar.classList.remove('active');
      overlay.classList.remove('active');
    }
  });

  // Close sidebar when clicking on a link (mobile)
  document.querySelectorAll('.sidebar-link').forEach(link => {
    link.addEventListener('click', function() {
      if (window.innerWidth <= 768) {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        sidebar.classList.remove('active');
        overlay.classList.remove('active');
      }
    });
  });

  // Update active menu item based on current page
  const currentPage = window.location.pathname.split('/').pop() || 'dashboard.php';
  document.querySelectorAll('.sidebar-link').forEach(link => {
    const href = link.getAttribute('href');
    if (href === currentPage || href === 'dashboard.php' && currentPage === '') {
      link.classList.add('active');
    } else {
      link.classList.remove('active');
    }
  });
</script>

</body>
</html>
