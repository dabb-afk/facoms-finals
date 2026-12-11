<?php
session_start();
require_once __DIR__ . '/../../helpers/session_helper.php';
require_role('department_head');

require_once __DIR__ . '/../../models/UserModel.php';
require_once __DIR__ . '/../../models/ScheduleModel.php';
require_once __DIR__ . '/../../config/database.php';

$userModel = new UserModel();
$scheduleModel = new ScheduleModel();
$db = new Database();
$conn = $db->getConnection();

// Get faculty ID from URL
$facultyId = $_GET['id'] ?? null;
if (!$facultyId) {
    header("Location: manage_faculty.php");
    exit;
}

// Get faculty details
$faculty = $userModel->getById($facultyId);
if (!$faculty || $faculty['role'] !== 'faculty') {
    header("Location: manage_faculty.php");
    exit;
}

// Get faculty's schedule
$schedules = $scheduleModel->getSchedulesByFaculty($facultyId);

// Get today's date for activity calculation
$todayDate = date('Y-m-d');

// Get attendance logs
$stmt = $conn->prepare("SELECT * FROM attendance_logs WHERE faculty_id = ? ORDER BY timestamp DESC LIMIT 100");
$stmt->execute([$facultyId]);
$attendanceLogs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get leave requests
$stmt = $conn->prepare("SELECT * FROM leaves WHERE faculty_id = ? ORDER BY created_at DESC LIMIT 50");
$stmt->execute([$facultyId]);
$leaveRequests = $stmt->fetchAll(PDO::FETCH_ASSOC);

$currentTab = $_GET['tab'] ?? 'profile';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Details - <?php echo htmlspecialchars($faculty['first_name'] . ' ' . $faculty['last_name']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        :root {
            --primary: #1e3557;
            --accent: #d9a24a;
            --bg: #f5f6f8;
            --card: #ffffff;
            --muted: #6b7280;
            --success: #2fa14a;
            --danger: #dc3545;
            --shadow: 0 2px 8px rgba(21, 56, 79, 0.08);
            --border: #e5e7eb;
        }

        body {
            font-family: "Poppins", sans-serif;
            background: var(--bg);
            color: var(--primary);
        }

        header {
            background: linear-gradient(135deg, var(--primary) 0%, #2a4a6f 100%);
            color: #fff;
            padding: 24px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow);
        }

        header h1 {
            font-size: 1.6rem;
            font-weight: 700;
        }

        .back-btn {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: #fff;
            padding: 8px 14px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .back-btn:hover {
            background: var(--accent);
            color: var(--primary);
        }

        main {
            max-width: 1200px;
            margin: 0 auto;
            padding: 24px 20px;
        }

        .faculty-header {
            background: var(--card);
            padding: 24px;
            border-radius: 10px;
            box-shadow: var(--shadow);
            margin-bottom: 24px;
            display: grid;
            grid-template-columns: auto 1fr;
            gap: 20px;
            align-items: start;
        }

        .faculty-photo {
            width: 120px;
            height: 120px;
            border-radius: 10px;
            object-fit: cover;
            background: var(--bg);
            border: 2px solid var(--border);
        }

        .faculty-info {
            flex: 1;
        }

        .faculty-name {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .faculty-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-top: 16px;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .detail-item i {
            width: 20px;
            color: var(--accent);
            font-size: 1rem;
        }

        .detail-item span {
            color: var(--muted);
        }

        .tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 24px;
            border-bottom: 2px solid var(--border);
            overflow-x: auto;
        }

        .tab-btn {
            padding: 12px 20px;
            background: none;
            border: none;
            cursor: pointer;
            font-weight: 600;
            color: var(--muted);
            border-bottom: 3px solid transparent;
            transition: 0.3s;
            white-space: nowrap;
        }

        .tab-btn:hover {
            color: var(--primary);
        }

        .tab-btn.active {
            color: var(--primary);
            border-bottom-color: var(--accent);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .schedule-container {
            background: var(--card);
            padding: 24px;
            border-radius: 10px;
            box-shadow: var(--shadow);
            overflow-x: auto;
        }

        .schedule-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .schedule-table thead {
            background: rgba(30, 53, 87, 0.05);
        }

        .schedule-table th {
            padding: 12px;
            text-align: left;
            font-weight: 700;
            border-bottom: 2px solid var(--border);
        }

        .schedule-table td {
            padding: 12px;
            border-bottom: 1px solid var(--border);
        }

        .schedule-table tbody tr:hover {
            background: rgba(30, 53, 87, 0.02);
        }

        .time-slot-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
        }

        .time-slot-table th,
        .time-slot-table td {
            border: 1px solid var(--border);
            padding: 12px;
            text-align: center;
            font-size: 0.9rem;
        }

        .time-slot-table th {
            background: rgba(30, 53, 87, 0.05);
            font-weight: 700;
        }

        .time-slot-table h4 {
            margin: 8px 0 4px 0;
            color: var(--primary);
            font-size: 0.9rem;
        }

        .occupied {
            background: #ffebee;
            color: #c62828;
        }

        .free {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .activity-list {
            background: var(--card);
            border-radius: 10px;
            box-shadow: var(--shadow);
        }

        .activity-item {
            padding: 20px;
            border-bottom: 1px solid var(--border);
            display: flex;
            gap: 16px;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 1rem;
            flex-shrink: 0;
        }

        .activity-icon.attendance {
            background: #2fa14a;
        }

        .activity-icon.leave {
            background: var(--accent);
        }

        .activity-icon.event {
            background: #1e88e5;
        }

        .activity-content {
            flex: 1;
        }

        .activity-title {
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 4px;
        }

        .activity-meta {
            color: var(--muted);
            font-size: 0.9rem;
        }

        .activity-detail {
            color: var(--muted);
            font-size: 0.9rem;
            margin-top: 6px;
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: var(--muted);
        }

        .download-btn {
            background: var(--primary);
            color: #fff;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: 0.3s;
            margin-top: 20px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .download-btn:hover {
            background: var(--accent);
            color: var(--primary);
        }

        @media (max-width: 768px) {
            header {
                padding: 16px;
            }

            header h1 {
                font-size: 1.2rem;
            }

            main {
                padding: 16px 12px;
            }

            .faculty-header {
                grid-template-columns: 1fr;
                gap: 16px;
            }

            .faculty-photo {
                width: 100px;
                height: 100px;
            }

            .faculty-details {
                grid-template-columns: 1fr;
            }

            .tabs {
                gap: 4px;
            }

            .tab-btn {
                padding: 10px 12px;
                font-size: 0.9rem;
            }

            .schedule-container {
                padding: 16px;
                margin-bottom: 0;
            }

            .time-slot-table th,
            .time-slot-table td {
                padding: 8px 4px;
                font-size: 0.8rem;
            }

            .activity-item {
                padding: 16px;
                gap: 12px;
            }

            .activity-icon {
                width: 36px;
                height: 36px;
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <header>
        <h1><i class="fa-solid fa-user"></i> Faculty Details</h1>
        <a href="/facoms/app/views/dh/manage_faculty.php" class="back-btn">
            <i class="fa-solid fa-arrow-left"></i> Back
        </a>
    </header>

    <main>
        <!-- Faculty Header -->
        <div class="faculty-header">
            <img src="/facoms/app/public/assets/uploads/<?php echo !empty($faculty['photo']) ? htmlspecialchars($faculty['photo']) : 'default.png'; ?>" 
                 alt="<?php echo htmlspecialchars($faculty['first_name']); ?>" 
                 class="faculty-photo"
                 onerror="this.src='/facoms/app/public/assets/uploads/default.png'">
            
            <div class="faculty-info">
                <div class="faculty-name"><?php echo htmlspecialchars($faculty['first_name'] . ' ' . $faculty['last_name']); ?></div>
                
                <div class="faculty-details">
                    <div class="detail-item">
                        <i class="fa-solid fa-envelope"></i>
                        <span><?php echo htmlspecialchars($faculty['email'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="detail-item">
                        <i class="fa-solid fa-briefcase"></i>
                        <span>Faculty Member</span>
                    </div>
                    <div class="detail-item">
                        <i class="fa-solid fa-calendar"></i>
                        <span>Joined: <?php echo date('M d, Y', strtotime($faculty['created_at'])); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="tabs">
            <button class="tab-btn active" onclick="switchTab(this, 'schedule')">
                <i class="fa-solid fa-calendar"></i> Schedule
            </button>
            <button class="tab-btn" onclick="switchTab(this, 'activity')">
                <i class="fa-solid fa-history"></i> Activity
            </button>
        </div>

        <!-- Schedule Tab -->
        <div id="schedule" class="tab-content active">
            <div class="schedule-container">
                <h3 style="margin-bottom: 20px;"><i class="fa-solid fa-calendar-days"></i> Faculty Schedule</h3>

                <?php if (empty($schedules)): ?>
                    <div class="no-data">
                        <i class="fa-solid fa-calendar-xmark" style="font-size: 2rem; margin-bottom: 12px; display: block;"></i>
                        <p>No schedule assigned for this faculty.</p>
                    </div>
                <?php else: ?>
                    <!-- Weekly Time Table -->
                    <table class="time-slot-table">
                        <thead>
                            <tr>
                                <th style="width: 100px;">Time</th>
                                <th>Monday</th>
                                <th>Tuesday</th>
                                <th>Wednesday</th>
                                <th>Thursday</th>
                                <th>Friday</th>
                                <th>Saturday</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Include regular half-hour boundaries and exact schedule times.
                            $timeSlots = [];
                            for ($h = 7; $h <= 18; $h++) {
                                for ($m = 0; $m < 60; $m += 30) {
                                    $timeSlots[] = sprintf("%02d:%02d", $h, $m);
                                }
                            }
                            $timeSlots[] = '18:30';

                            foreach ($schedules as $schedule) {
                                $timeSlots[] = substr($schedule['time_start'], 0, 5);
                                $timeSlots[] = substr($schedule['time_end'], 0, 5);
                            }
                            $timeSlots = array_values(array_unique($timeSlots));
                            sort($timeSlots, SORT_STRING);
                            $timeIndexes = array_flip($timeSlots);

                            // Map schedules by day
                            $scheduleMap = [];
                            foreach ($schedules as $schedule) {
                                $day = $schedule['day'];
                                if (!isset($scheduleMap[$day])) {
                                    $scheduleMap[$day] = [];
                                }
                                $scheduleMap[$day][] = $schedule;
                            }

                            $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

                            // Track rowspan skips per day so we only render a schedule once (use rowspan)
                            $skip = array_fill_keys($days, 0);

                            for ($i = 0; $i < count($timeSlots) - 1; $i++) {
                                $currentTime = $timeSlots[$i];
                                echo "<tr>";
                                echo "<td style='font-weight: 600;'>" . $currentTime . "</td>";

                                foreach ($days as $day) {
                                    // If this column is covered by a previous rowspan, decrement counter and do not render a cell
                                    if (!empty($skip[$day])) {
                                        $skip[$day]--;
                                        continue;
                                    }

                                    $rendered = false;
                                    if (isset($scheduleMap[$day])) {
                                        foreach ($scheduleMap[$day] as $si => $schedule) {
                                            $startTime = substr($schedule['time_start'], 0, 5);
                                            $endTime = substr($schedule['time_end'], 0, 5);
                                            if ($startTime === $currentTime && isset($timeIndexes[$endTime]) && $timeIndexes[$endTime] > $i) {
                                                $rowspan = $timeIndexes[$endTime] - $i;

                                                $content = "<h4>" . htmlspecialchars($schedule['course_code'] ?? 'Course') . "</h4>";
                                                $content .= "<div style='font-size: 0.8rem;'>";
                                                $content .= htmlspecialchars($schedule['time_start'] . ' - ' . $schedule['time_end']);
                                                $room = trim(($schedule['building'] ?? '') . ' ' . ($schedule['room_number'] ?? ''));
                                                $content .= "<br>Room: " . htmlspecialchars($room !== '' ? $room : 'TBA');
                                                $content .= "</div>";
                                                $cell = "<td rowspan='" . intval($rowspan) . "'><span class='occupied'>" . $content . "</span></td>";

                                                echo $cell;
                                                // mark the following rows for this day to skip cells
                                                if ($rowspan > 1) $skip[$day] = $rowspan - 1;
                                                $rendered = true;
                                                break;
                                            }
                                        }
                                    }

                                    if (!$rendered) {
                                        echo "<td></td>";
                                    }
                                }

                                echo "</tr>";
                            }
                            ?>
                        </tbody>
                    </table>

                    <!-- Detailed Schedule List -->
                    <h3 style="margin-top: 24px; margin-bottom: 16px;"><i class="fa-solid fa-list"></i> Schedule Details</h3>
                    <table class="schedule-table">
                        <thead>
                            <tr>
                                <th>Course Code</th>
                                <th>Day</th>
                                <th>Time</th>
                                <th>Room</th>
                                <th>Instructor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($schedules as $schedule): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($schedule['course_code'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($schedule['day']); ?></td>
                                    <td><?php echo htmlspecialchars($schedule['time_start'] . ' - ' . $schedule['time_end']); ?></td>
                                    <?php
                                    $room = trim(($schedule['building'] ?? '') . ' ' . ($schedule['room_number'] ?? ''));
                                    ?>
                                    <td><?php echo htmlspecialchars($room !== '' ? $room : 'TBA'); ?></td>
                                    <td><?php echo htmlspecialchars(trim(($schedule['first_name'] ?? '') . ' ' . ($schedule['last_name'] ?? '')) ?: 'N/A'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- Activity Tab -->
        <div id="activity" class="tab-content">
            <div class="activity-list">
                <?php
                $allActivities = [];

                // Combine attendance logs
                foreach ($attendanceLogs as $log) {
                    $allActivities[] = [
                        'type' => 'attendance',
                        'date' => $log['timestamp'],
                        'title' => $log['action'] === 'Start' ? 'Class Attendance' : 'Class End',
                        'detail' => htmlspecialchars($log['details'] ?? 'No details'),
                        'timestamp' => strtotime($log['timestamp'])
                    ];
                }

                // Combine leave requests
                foreach ($leaveRequests as $leave) {
                    $allActivities[] = [
                        'type' => 'leave',
                        'date' => $leave['created_at'],
                        'title' => 'Leave Request - ' . ucfirst(str_replace('_', ' ', $leave['status'])),
                        'detail' => 'From ' . date('M d', strtotime($leave['start_date'])) . ' to ' . date('M d, Y', strtotime($leave['end_date'])) . ' (' . htmlspecialchars($leave['reason'] ?? 'No reason') . ')',
                        'timestamp' => strtotime($leave['created_at'])
                    ];
                }

                // Sort by timestamp (newest first)
                usort($allActivities, function($a, $b) {
                    return $b['timestamp'] - $a['timestamp'];
                });

                if (empty($allActivities)): ?>
                    <div class="no-data">
                        <i class="fa-solid fa-inbox" style="font-size: 2rem; margin-bottom: 12px; display: block;"></i>
                        <p>No activity recorded for this faculty.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($allActivities as $activity): ?>
                        <div class="activity-item">
                            <div class="activity-icon <?php echo $activity['type']; ?>">
                                <i class="fa-solid fa-<?php 
                                    if ($activity['type'] === 'attendance') echo 'check-circle';
                                    elseif ($activity['type'] === 'leave') echo 'calendar-days';
                                    else echo 'star';
                                ?>"></i>
                            </div>
                            <div class="activity-content">
                                <div class="activity-title"><?php echo $activity['title']; ?></div>
                                <div class="activity-meta"><?php echo date('M d, Y H:i', $activity['timestamp']); ?></div>
                                <div class="activity-detail"><?php echo $activity['detail']; ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <a href="javascript:downloadActivityLog(<?php echo $faculty['id']; ?>)" class="download-btn">
                <i class="fa-solid fa-download"></i> Download Activity Report
            </a>
        </div>
    </main>

    <script>
        function switchTab(button, tabId) {
            // Remove active class from all buttons and tabs
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(tab => tab.classList.remove('active'));

            // Add active class to clicked button and corresponding tab
            button.classList.add('active');
            document.getElementById(tabId).classList.add('active');
        }

        function downloadActivityLog(facultyId) {
            window.location.href = '/facoms/app/views/dh/faculty_activity_report.php?id=' + facultyId + '&download=1';
        }
    </script>
</body>
</html>
