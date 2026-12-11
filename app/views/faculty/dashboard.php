<?php
session_start();
date_default_timezone_set('Asia/Manila');
require_once __DIR__ . '/../../models/UserModel.php';
require_once __DIR__ . '/../../models/ScheduleModel.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/NotificationModel.php';

$userModel = new UserModel();
$scheduleModel = new ScheduleModel();
$db = new Database();
$conn = $db->getConnection();

if (!isset($_SESSION['id'])) {
    header("Location: /facoms/app/views/auth/login.php");
    exit;
}

$id = $_SESSION['id'];
$user = $userModel->getById($id);
$notificationModel = new NotificationModel();
$unreadCount = $notificationModel->getUnreadCount($id);

// 🔹 Determine current / next class and quick stats
$today = date('l');
$todayDate = date('Y-m-d');
$nowTime = date('H:i:s');

$query = "SELECT s.*, r.building, r.room_number FROM schedules s LEFT JOIN rooms r ON s.room_id = r.id WHERE s.faculty_id = :faculty_id AND s.day = :day ORDER BY s.time_start ASC";
$stmt = $conn->prepare($query);
$stmt->execute([
  ':faculty_id' => $id,
  ':day' => $today
]);
$schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

$currentClass = null;
$nextClass = null;
$todayCount = count($schedules);
$upcomingCount = 0;
$completedCount = 0;
$missedCount = 0;
$missedSchedules = [];

if ($schedules) {
  foreach ($schedules as $sched) {
    $sstart = $sched['time_start'];
    $send = $sched['time_end'];

    // attendance checks
    $chkStart = $conn->prepare("SELECT COUNT(*) FROM attendance_logs WHERE faculty_id=:fid AND schedule_id=:sid AND DATE(`timestamp`)=:d AND action='Start'");
    $chkStart->execute([':fid'=>$id,':sid'=>$sched['id'],':d'=>$todayDate]);
    $hasStart = intval($chkStart->fetchColumn() ?: 0) > 0;

    $chkEnd = $conn->prepare("SELECT COUNT(*) FROM attendance_logs WHERE faculty_id=:fid AND schedule_id=:sid AND DATE(`timestamp`)=:d AND action='End'");
    $chkEnd->execute([':fid'=>$id,':sid'=>$sched['id'],':d'=>$todayDate]);
    $hasEnd = intval($chkEnd->fetchColumn() ?: 0) > 0;

    // apply adjusted start if present (today only)
    if ($todayDate === date('Y-m-d') && method_exists($scheduleModel, 'getAdjustedStart')) {
      $adj = $scheduleModel->getAdjustedStart($sched['id']);
      if ($adj) {
        $sstart = $adj;
      }
    }

    // Convert to proper timestamps with today's date for accurate comparison
    $startTs = strtotime($todayDate . ' ' . $sstart);
    $endTs = strtotime($todayDate . ' ' . $send);
    $nowTs = strtotime($todayDate . ' ' . $nowTime);

    // currently holding class if started and not yet ended and now inside schedule
    if ($hasStart && !$hasEnd && $nowTs >= $startTs && $nowTs < $endTs) {
      $currentClass = $sched;
      // do not break, prefer latest detection
      break;
    }

    // missed if more than 30 minutes passed since start and no start scan
    if (!$hasStart && $nowTs > ($startTs + 30*60) && $nowTs >= $startTs) {
      // mark as missed if the class time has started and 30min grace passed
      $missedCount++;
      $missedSchedules[] = $sched;
      continue;
    }

    if ($hasEnd) {
      $completedCount++;
    } elseif ($nowTs < $startTs) {
      $upcomingCount++;
      if ($nextClass === null) $nextClass = $sched;
    } elseif ($nowTs >= $endTs) {
      // ended already without end log
      if ($hasStart) $completedCount++; else $missedCount++;
    }
  }
}

// Get room info for display
function getRoomDisplay($sm, $sched) {
  if (!empty($sched['building']) && !empty($sched['room_number'])) {
    return htmlspecialchars($sched['building'] . ' ' . $sched['room_number']);
  }
  return 'Room ' . htmlspecialchars($sched['room_id']);
}

// build message for the card
if ($currentClass) {
  $roomDisplay = getRoomDisplay(null, $currentClass);
  $nextClassMsg = "You're currently holding a class in <strong>" . htmlspecialchars($currentClass['course_title']) . "</strong><br><span>" . date('g:i A', strtotime($currentClass['time_start'])) . " - " . date('g:i A', strtotime($currentClass['time_end'])) . "</span><br>" . $roomDisplay;
} elseif ($nextClass) {
  $roomDisplay = getRoomDisplay(null, $nextClass);
  $nextClassMsg = "Your next class is <br><span>" . date('g:i A', strtotime($nextClass['time_start'])) . " at " . $roomDisplay . "</span> for <strong>" . htmlspecialchars($nextClass['course_title']) . "</strong>";
} else {
  if ($missedCount > 0) {
    $missed = !empty($missedSchedules) ? reset($missedSchedules) : null;
    if ($missed && is_array($missed)) {
      $missedRoom = getRoomDisplay(null, $missed);
      $missedTime = date('g:i A', strtotime($missed['time_start']));

      if ($nextClass) {
        $nextRoom = getRoomDisplay(null, $nextClass);
        $nextClassMsg = "You missed ".htmlspecialchars($missed['course_title'])." at " . $missedTime . " in " . $missedRoom . ".<br>Your next class is <span>" . date('g:i A', strtotime($nextClass['time_start'])) . " at " . $nextRoom . "</span> for <strong>" . htmlspecialchars($nextClass['course_title']) . "</strong>";
      } else {
        $nextClassMsg = "You missed ".htmlspecialchars($missed['course_title'])." at " . $missedTime . " in " . $missedRoom . ".";
      }
    } else {
      $nextClassMsg = "You missed a class earlier today.";
    }
  } else {
    $nextClassMsg = "You have no class today.";
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Faculty Dashboard</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root {
      --primary: #1e3557;
      --accent: #d9a24a;
      --bg: #f5f6f8;
      --card: #ffffff;
      --muted: #6b7280;
      --success: #2fa14a;
      --danger: #dc3545;
      --shadow: 0 2px 8px rgba(21,56,79,0.08);
      --border: #e5e7eb;
    }

    * { 
      box-sizing: border-box; 
      margin: 0; 
      padding: 0; 
    }

    body {
      font-family: "Poppins", sans-serif;
      background: var(--bg);
      color: var(--primary);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    /* HEADER */
    header {
      background: linear-gradient(135deg, var(--primary) 0%, #2a4a6f 100%);
      color: white;
      padding: 20px 18px 30px;
      position: relative;
      border-bottom: 3px solid var(--accent);
      text-align: center;
      display: flex;
      flex-direction: column;
      align-items: center;
    }

    .header-top {
      position: absolute;
      top: 16px;
      width: 100%;
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 0 18px;
    }

    .menu-toggle {
      background: rgba(255, 255, 255, 0.2);
      border: none;
      color: white;
      font-size: 1.5rem;
      cursor: pointer;
      padding: 8px 12px;
      border-radius: 8px;
      transition: 0.3s;
    }

    .menu-toggle:hover {
      background: rgba(255, 255, 255, 0.3);
    }

    .header-icons {
      display: flex;
      gap: 16px;
      font-size: 1.3rem;
      cursor: pointer;
    }

    .header-icons i {
      transition: 0.3s;
    }

    .header-icons i:hover {
      color: var(--accent);
    }

    /* SIDEBAR MENU */
    .sidebar {
      position: fixed;
      left: 0;
      top: 0;
      width: 280px;
      height: 100vh;
      background: var(--primary);
      color: white;
      padding: 60px 0 20px;
      transform: translateX(-100%);
      transition: 0.3s ease;
      z-index: 999;
      overflow-y: auto;
      box-shadow: 2px 0 10px rgba(0, 0, 0, 0.2);
    }

    .sidebar.active {
      transform: translateX(0);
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
    }

    .sidebar-item {
      padding: 16px 20px;
      display: flex;
      align-items: center;
      gap: 12px;
      color: rgba(255, 255, 255, 0.9);
      cursor: pointer;
      transition: 0.3s;
      border-left: 3px solid transparent;
    }

    .sidebar-item:hover {
      background: rgba(255, 255, 255, 0.1);
      border-left-color: var(--accent);
      color: var(--accent);
    }

    .sidebar-item i {
      font-size: 1.2rem;
      flex-shrink: 0;
    }

    .sidebar-overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.5);
      display: none;
      z-index: 998;
    }

    .sidebar-overlay.active {
      display: block;
    }

    /* PROFILE SECTION */
    .profile-section {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 12px;
      margin-top: 20px;
    }

    .profile-img {
      width: 120px;
      height: 120px;
      border-radius: 50%;
      object-fit: cover;
      background: rgba(255, 255, 255, 0.1);
      border: 3px solid white;
    }

    .profile-info {
      display: flex;
      flex-direction: column;
      align-items: center;
    }

    .profile-name {
      font-size: 1.3rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      text-align: center;
    }

    .profile-role {
      font-size: 0.95rem;
      color: rgba(255, 255, 255, 0.85);
      text-align: center;
    }

    /* MAIN CONTENT */
    main {
      flex: 1;
      display: flex;
      flex-direction: column;
      padding: 18px;
    }

    .container {
      max-width: 600px;
      margin: 0 auto;
      width: 100%;
    }

    /* NEXT CLASS CARD */
    .next-class-card {
      background: var(--card);
      border-radius: 12px;
      padding: 16px;
      margin-bottom: 16px;
      box-shadow: var(--shadow);
      border-left: 4px solid var(--accent);
    }

    .next-class-card h3 {
      font-size: 0.85rem;
      color: var(--muted);
      font-weight: 600;
      margin-bottom: 8px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .next-class-card .time {
      font-size: 1.1rem;
      font-weight: 700;
      color: var(--primary);
      margin-bottom: 4px;
    }

    .next-class-card .course {
      font-size: 0.9rem;
      color: var(--primary);
      font-weight: 600;
      margin-bottom: 2px;
    }

    .next-class-card .room {
      font-size: 0.8rem;
      color: var(--muted);
    }

    .next-class-card.no-class {
      border-left-color: var(--muted);
      background: #fafbfc;
    }

    /* QUICK STATS SECTION */
    .analytics-section {
      margin-bottom: 18px;
    }

    .analytics-title {
      font-size: 0.9rem;
      font-weight: 700;
      color: var(--primary);
      margin-bottom: 10px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .analytics-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 10px;
    }

    .stat-card {
      background: var(--card);
      border-radius: 10px;
      padding: 12px;
      text-align: center;
      box-shadow: var(--shadow);
      border-top: 3px solid var(--primary);
    }

    .stat-card.accent {
      border-top: 3px solid var(--accent);
    }

    .stat-number {
      font-size: 1.5rem;
      font-weight: 700;
      margin: 4px 0;
      color: var(--primary);
    }

    .stat-card.accent .stat-number {
      color: var(--accent);
    }

    .stat-label {
      font-size: 0.75rem;
      color: var(--primary);
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.3px;
    }

    /* BUTTONS SECTION */
    .buttons-section {
      margin-top: 16px;
    }

    .buttons-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 10px;
    }

    .menu-btn {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 6px;
      padding: 12px;
      background: var(--card);
      border: none;
      border-radius: 10px;
      cursor: pointer;
      text-decoration: none;
      color: var(--primary);
      font-weight: 600;
      font-size: 0.9rem;
      transition: 0.3s;
      box-shadow: var(--shadow);
      border: 1px solid var(--border);
    }

    .menu-btn i {
      font-size: 1.5rem;
    }

    .menu-btn:hover {
      background: var(--accent);
      color: var(--primary);
      border-color: var(--accent);
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(217, 162, 74, 0.2);
    }

    .menu-btn.primary {
      background: var(--primary);
      color: white;
    }

    .menu-btn.primary:hover {
      background: var(--accent);
      color: var(--primary);
    }

    /* RESPONSIVE - Mobile First */
    @media (max-width: 480px) {
      header {
        padding: 12px 16px 16px;
      }

      .profile-img {
        width: 80px;
        height: 80px;
      }

      .profile-name {
        font-size: 1rem;
        letter-spacing: 0.2px;
      }

      .profile-role {
        font-size: 0.85rem;
      }

      main {
        padding: 12px;
      }

      .container {
        max-width: 100%;
      }

      .buttons-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 8px;
      }

      .analytics-grid {
        grid-template-columns: repeat(3, 1fr);
        gap: 6px;
      }

      .menu-btn {
        padding: 10px;
        font-size: 0.8rem;
      }

      .menu-btn i {
        font-size: 1.2rem;
      }

      .stat-card {
        padding: 8px;
        border-radius: 8px;
      }

      .stat-number {
        font-size: 1.1rem;
        margin: 4px 0;
      }

      .stat-label {
        font-size: 0.6rem;
      }

      /* Sidebar - Smaller on mobile */
      .sidebar {
        width: 200px;
      }

      .sidebar-item {
        padding: 12px 16px;
        font-size: 0.9rem;
      }

      .sidebar-item i {
        font-size: 1rem;
      }

      .profile-section {
        margin-top: 16px;
      }

      .profile-img {
        width: 80px;
        height: 80px;
      }

      .profile-name {
        font-size: 0.95rem;
      }

      .profile-role {
        font-size: 0.8rem;
      }
    }

    @media (min-width: 480px) {
      .buttons-grid {
        grid-template-columns: repeat(4, 1fr);
      }

      .analytics-grid {
        grid-template-columns: repeat(3, 1fr);
      }

      .container {
        max-width: 100%;
      }

      .profile-img {
        width: 100px;
        height: 100px;
      }
    }

    @media (min-width: 768px) {
      header {
        padding: 24px 32px;
      }

      .profile-img {
        width: 120px;
        height: 120px;
      }

      .profile-name {
        font-size: 1.3rem;
      }

      .next-class-card {
        padding: 18px;
        margin-bottom: 18px;
      }

      .buttons-grid {
        grid-template-columns: repeat(4, 1fr);
      }

      .analytics-grid {
        grid-template-columns: repeat(3, 1fr);
      }

      main {
        padding: 20px;
      }
    }

    /* UTILITY */
    .icon-badge {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 28px;
      height: 28px;
      border-radius: 50%;
      background: var(--accent);
      color: var(--primary);
      font-size: 0.7rem;
      font-weight: 700;
    }
  </style>
</head>
<body>
  <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>
  
  <aside class="sidebar" id="sidebar">
    <button class="sidebar-close" onclick="toggleSidebar()">
      <i class="fa-solid fa-xmark"></i>
    </button>
    <div class="sidebar-item" onclick="openReportModal('problem')">
      <i class="fa-solid fa-exclamation-circle"></i>
      <span>Report a Problem</span>
    </div>
    <div class="sidebar-item" onclick="openReportModal('bug')">
      <i class="fa-solid fa-bug"></i>
      <span>Report a Bug</span>
    </div>
    <div class="sidebar-item" onclick="window.location.href='/facoms/app/views/faculty/notifications.php'">
      <i class="fa-solid fa-bell"></i>
      <span>Notifications</span>
    </div>
    <div class="sidebar-item" onclick="window.location.href='/facoms/app/views/faculty/view_schedule.php'">
      <i class="fa-solid fa-calendar"></i>
      <span>View Schedule</span>
    </div>
    <div class="sidebar-item" onclick="window.location.href='/facoms/app/views/faculty/find_room.php'">
      <i class="fa-solid fa-door-open"></i>
      <span>Find Room</span>
    </div>
    <div class="sidebar-item" onclick="window.location.href='/facoms/app/views/faculty/adjust_schedule.php'">
      <i class="fa-solid fa-sliders"></i>
      <span>Request Leave</span>
    </div>
    <hr style="border: none; border-top: 1px solid rgba(255, 255, 255, 0.2); margin: 16px 0;">
    <div class="sidebar-item" onclick="window.location.href='/facoms/app/public/logout.php'">
      <i class="fa-solid fa-right-from-bracket"></i>
      <span>Logout</span>
    </div>
  </aside>

  <header>
    <div class="header-top">
      <button class="menu-toggle" onclick="toggleSidebar()">
        <i class="fa-solid fa-bars"></i>
      </button>
      <div class="header-icons">
        <i class="fa-solid fa-bell" title="Notifications" onclick="window.location.href='/facoms/app/views/faculty/notifications.php'" style="cursor: pointer;"></i>
      </div>
    </div>

    <div class="profile-section">
      <img class="profile-img" src="/facoms/app/public/assets/uploads/<?= !empty($user['photo']) ? htmlspecialchars($user['photo']) : 'default.png' ?>" alt="Profile" onerror="this.src='/facoms/app/public/assets/uploads/default.png'">
      <div class="profile-info">
        <div class="profile-name"><?= strtoupper(htmlspecialchars($user['first_name'] . ' ' . $user['last_name'])) ?></div>
        <div class="profile-role">Faculty Member</div>
      </div>
    </div>
  </header>

  <!-- Report Modal -->
  <div id="reportModal" style="position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:1000;align-items:center;justify-content:center;display:none;">
    <div style="background:white;padding:24px;border-radius:12px;max-width:400px;width:90%;">
      <h3 id="reportTitle" style="margin-bottom:16px;color:var(--primary);">Report a Problem</h3>
      <textarea id="reportMessage" placeholder="Describe the issue..." style="width:100%;height:120px;padding:12px;border:1px solid var(--border);border-radius:8px;font-family:'Poppins',sans-serif;font-size:0.95rem;margin-bottom:12px;resize:none;"></textarea>
      <div style="display:flex;gap:10px;justify-content:flex-end;">
        <button onclick="closeReportModal()" style="padding:10px 16px;border:1px solid var(--border);border-radius:8px;background:white;cursor:pointer;font-family:'Poppins',sans-serif;">Cancel</button>
        <button onclick="submitReport()" style="padding:10px 16px;border:none;border-radius:8px;background:var(--accent);color:var(--primary);cursor:pointer;font-family:'Poppins',sans-serif;font-weight:700;">Submit</button>
      </div>
    </div>
  </div>

  <main>
    <div class="container">
      <!-- NEXT CLASS CARD -->
      <div class="next-class-card <?= ($currentClass === null && $nextClass === null) ? 'no-class' : '' ?>">
        <h3><i class="fa-solid fa-calendar-check"></i> Next Class</h3>
        <div style="font-size:0.95rem;color:var(--primary);">
            <?php echo $nextClassMsg; ?>
        </div>
      </div>

      <!-- ANALYTICS SECTION -->
      <div class="analytics-section">
        <h3 class="analytics-title">
          Quick Stats
        </h3>
        <div class="analytics-grid">
          <div class="stat-card primary">
            <i class="fa-solid fa-book" style="font-size: 1.2rem; color: var(--primary);"></i>
            <div class="stat-number"><?= $todayCount ?></div>
            <div class="stat-label">Today</div>
          </div>
          <div class="stat-card accent">
            <i class="fa-solid fa-clock" style="font-size: 1.2rem; color: var(--accent);"></i>
            <div class="stat-number"><?= $upcomingCount ?></div>
            <div class="stat-label">Upcoming</div>
          </div>
          <div class="stat-card primary">
            <i class="fa-solid fa-check-circle" style="font-size: 1.2rem; color: var(--primary);"></i>
            <div class="stat-number"><?= $completedCount ?></div>
            <div class="stat-label">Completed</div>
          </div>
        </div>
      </div>

      <!-- MENU BUTTONS -->
      <div class="buttons-section">
        <div class="buttons-grid">
          <?php if ($currentClass): ?>
            <a href="/facoms/app/views/faculty/scan_qr.php" class="menu-btn primary" title="End Class" style="background: #dc3545;">
              <i class="fa-solid fa-stop-circle"></i>
              <span>End Class</span>
            </a>
          <?php else: ?>
            <a href="/facoms/app/views/faculty/scan_qr.php" class="menu-btn primary" title="Start Class">
              <i class="fa-solid fa-qrcode"></i>
              <span>Scan QR</span>
            </a>
          <?php endif; ?>
          <a href="/facoms/app/views/faculty/view_schedule.php" class="menu-btn" title="View Schedule">
            <i class="fa-solid fa-calendar"></i>
            <span>Schedule</span>
          </a>
          <a href="/facoms/app/views/faculty/find_room.php" class="menu-btn" title="Find Room">
            <i class="fa-solid fa-door-open"></i>
            <span>Find Room</span>
          </a>
          <a href="/facoms/app/views/faculty/adjust_schedule.php" class="menu-btn" title="Adjust Schedule">
            <i class="fa-solid fa-sliders"></i>
            <span>Adjust</span>
          </a>
        </div>
      </div>
    </div>
  </main>

  <script>
  function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    sidebar.classList.toggle('active');
    overlay.classList.toggle('active');
  }

  function openReportModal(type) {
    const modal = document.getElementById('reportModal');
    const title = document.getElementById('reportTitle');
    document.getElementById('reportMessage').value = '';
    document.getElementById('reportMessage').dataset.type = type;
    title.textContent = type === 'problem' ? 'Report a Problem' : 'Report a Bug';
    modal.style.display = 'flex';
    toggleSidebar();
  }

  function closeReportModal() {
    document.getElementById('reportModal').style.display = 'none';
  }

  function submitReport() {
    const message = document.getElementById('reportMessage').value.trim();
    const type = document.getElementById('reportMessage').dataset.type;
    
    if (!message) {
      alert('Please describe the issue');
      return;
    }

    const form = new FormData();
    form.append('type', type);
    form.append('message', message);

    fetch('/facoms/app/controllers/FacultyController.php?action=submit_report', {
      method: 'POST',
      body: form
    })
    .then(res => res.json())
    .then(data => {
      if (data.ok) {
        alert('Report submitted successfully. Department Head will be notified.');
        closeReportModal();
      } else {
        alert('Error submitting report: ' + (data.message || 'Unknown error'));
      }
    })
    .catch(err => {
      console.error(err);
      alert('Error submitting report');
    });
  }

  document.addEventListener('click', (e) => {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const menuToggle = document.querySelector('.menu-toggle');
    
    if (sidebar.classList.contains('active') && 
        !sidebar.contains(e.target) && 
        !menuToggle.contains(e.target) &&
        e.target !== overlay) {
      toggleSidebar();
    }
  });
  </script>
</body>
</html>
