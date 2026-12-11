<?php
session_start();
require_once __DIR__ . '/../../helpers/session_helper.php';
require_role('department_head');

require_once __DIR__ . '/../../models/UserModel.php';
require_once __DIR__ . '/../../config/database.php';

$userModel = new UserModel();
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

// Get attendance logs
$stmt = $conn->prepare("SELECT * FROM attendance_logs WHERE faculty_id = ? ORDER BY timestamp DESC");
$stmt->execute([$facultyId]);
$attendanceLogs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get leave requests
$stmt = $conn->prepare("SELECT * FROM leaves WHERE faculty_id = ? ORDER BY start_date DESC");
$stmt->execute([$facultyId]);
$leaveRequests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get attendance statistics
$totalAttendance = count($attendanceLogs);
$startCount = 0;
$endCount = 0;

foreach ($attendanceLogs as $log) {
    if ($log['action'] === 'Start') {
        $startCount++;
    } elseif ($log['action'] === 'End') {
        $endCount++;
    }
}

$attendancePercentage = 100; // Simplified metric

$isPrintMode = isset($_GET['print']) && $_GET['print'] === '1';
$isDownload = isset($_GET['download']) && $_GET['download'] === '1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Report - <?php echo htmlspecialchars($faculty['first_name'] . ' ' . $faculty['last_name']); ?></title>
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
            padding: 20px;
        }

        .report-container {
            max-width: 900px;
            margin: 0 auto;
            background: var(--card);
            padding: 40px;
            border-radius: 10px;
            box-shadow: var(--shadow);
        }

        .report-header {
            text-align: center;
            margin-bottom: 40px;
            border-bottom: 3px solid var(--primary);
            padding-bottom: 20px;
        }

        .report-title {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 8px;
        }

        .report-subtitle {
            color: var(--muted);
            font-size: 0.95rem;
            margin-bottom: 4px;
        }

        .faculty-profile {
            display: grid;
            grid-template-columns: auto 1fr;
            gap: 20px;
            margin-bottom: 32px;
            padding: 20px;
            background: rgba(30, 53, 87, 0.05);
            border-radius: 8px;
        }

        .faculty-photo {
            width: 100px;
            height: 100px;
            border-radius: 8px;
            object-fit: cover;
            border: 2px solid var(--primary);
        }

        .faculty-details-list {
            display: grid;
            gap: 8px;
        }

        .detail-row {
            display: flex;
            gap: 20px;
            padding: 6px 0;
        }

        .detail-label {
            font-weight: 700;
            width: 120px;
            color: var(--primary);
        }

        .detail-value {
            color: var(--muted);
        }

        .statistics-section {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 32px;
        }

        .stat-box {
            padding: 16px;
            background: rgba(30, 53, 87, 0.05);
            border-left: 4px solid var(--primary);
            border-radius: 6px;
        }

        .stat-label {
            font-size: 0.9rem;
            color: var(--muted);
            margin-bottom: 6px;
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary);
        }

        .stat-box.success {
            border-left-color: var(--success);
        }

        .stat-box.success .stat-value {
            color: var(--success);
        }

        .stat-box.danger {
            border-left-color: var(--danger);
        }

        .stat-box.danger .stat-value {
            color: var(--danger);
        }

        .section-title {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 2px solid var(--accent);
            color: var(--primary);
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 32px;
        }

        .table thead {
            background: rgba(30, 53, 87, 0.1);
        }

        .table th {
            padding: 12px;
            text-align: left;
            font-weight: 700;
            border-bottom: 2px solid var(--border);
            color: var(--primary);
            font-size: 0.9rem;
        }

        .table td {
            padding: 12px;
            border-bottom: 1px solid var(--border);
            font-size: 0.9rem;
        }

        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .badge-present {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .badge-absent {
            background: #ffebee;
            color: #c62828;
        }

        .badge-pending {
            background: #fff3e0;
            color: #e65100;
        }

        .badge-approved {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .badge-rejected {
            background: #ffebee;
            color: #c62828;
        }

        .no-data {
            text-align: center;
            padding: 32px;
            color: var(--muted);
            background: rgba(30, 53, 87, 0.05);
            border-radius: 8px;
            margin-bottom: 32px;
        }

        .report-footer {
            text-align: center;
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid var(--border);
            color: var(--muted);
            font-size: 0.9rem;
        }

        .action-buttons {
            display: flex;
            gap: 12px;
            justify-content: center;
            margin-top: 24px;
            print-color-adjust: none;
            -webkit-print-color-adjust: none;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-print {
            background: var(--primary);
            color: #fff;
        }

        .btn-print:hover {
            background: var(--accent);
            color: var(--primary);
        }

        .btn-back {
            background: var(--muted);
            color: #fff;
        }

        .btn-back:hover {
            background: var(--primary);
        }

        @media print {
            body {
                padding: 0;
                background: #fff;
            }

            .report-container {
                max-width: 100%;
                padding: 20px;
                border-radius: 0;
                box-shadow: none;
            }

            .action-buttons {
                display: none;
            }

            .report-footer {
                page-break-before: avoid;
            }

            .table tbody tr {
                page-break-inside: avoid;
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 12px;
            }

            .report-container {
                padding: 20px;
            }

            .report-title {
                font-size: 1.4rem;
            }

            .faculty-profile {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .statistics-section {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .detail-row {
                flex-direction: column;
                gap: 4px;
            }

            .detail-label {
                width: auto;
            }

            .action-buttons {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="report-container">
        <?php if ($isPrintMode): 
            // compute analytics
            $leaveCount = count($leaveRequests);
            $totalLogs = $totalAttendance;
            $checkIns = $startCount;
            $checkOuts = $endCount;
            $attendancePercent = $totalLogs > 0 ? round(($checkIns / $totalLogs) * 100, 2) : 0;
            // get current DH info
            $dh = null;
            if (function_exists('current_user_id')) {
                $dh = $userModel->getById(current_user_id());
            }
        ?>
            <div style="font-family:Arial, Helvetica, sans-serif;color:#000;padding:18px;">
                <div style="display:flex;align-items:center;justify-content:space-between;">
                    <div style="display:flex;align-items:center;gap:12px;">
                        <img src="/facoms/app/public/assets/uploads/ISAT_U_logo.png" alt="logo" style="height:60px;" onerror="this.style.display='none'">
                    </div>
                    <div style="text-align:center;flex:1;">
                        <div style="font-size:18px;font-weight:700;">ISATU - Faculty Companion System</div>
                        <div style="font-size:14px;margin-top:6px;">College of Computing &amp; Informatics</div>
                        <div style="font-size:12px;margin-top:6px;">Activity Report for <?php echo htmlspecialchars($faculty['first_name'] . ' ' . $faculty['last_name']); ?></div>
                    </div>
                    <div style="display:flex;align-items:center;gap:12px;">
                        <img src="/facoms/app/public/assets/uploads/CCI_logo.png" alt="logo2" style="height:60px;" onerror="this.style.display='none'">
                    </div>
                </div>

                <hr style="margin:12px 0 18px 0;border:none;border-top:2px solid #000;">

                <div style="display:flex;justify-content:space-between;gap:12px;margin-bottom:12px;">
                    <div style="font-size:12px;">
                        <div><strong>Date:</strong> <?php echo date('F d, Y \a\t g:i A'); ?></div>
                        <div><strong>Department:</strong> College of Computing &amp; Informatics</div>
                    </div>
                    <div style="font-size:12px;text-align:right;">
                        <div><strong>Department Head:</strong> <?php echo $dh ? htmlspecialchars($dh['first_name'].' '.$dh['last_name']) : '—'; ?></div>
                        <div><strong>Report Generated By:</strong> <?php echo $dh ? htmlspecialchars($dh['username']) : '—'; ?></div>
                    </div>
                </div>

                <!-- Analytics -->
                <div style="display:flex;gap:12px;margin-bottom:18px;">
                    <div style="flex:1;padding:10px;border:1px solid #000;background:#f9f9f9;">
                        <div style="font-weight:700;font-size:14px;">Total Log Entries</div>
                        <div style="font-size:18px;margin-top:6px;"><?php echo $totalLogs; ?></div>
                    </div>
                    <div style="flex:1;padding:10px;border:1px solid #000;background:#f9f9f9;">
                        <div style="font-weight:700;font-size:14px;">Check-Ins</div>
                        <div style="font-size:18px;margin-top:6px;"><?php echo $checkIns; ?></div>
                    </div>
                    <div style="flex:1;padding:10px;border:1px solid #000;background:#f9f9f9;">
                        <div style="font-weight:700;font-size:14px;">Check-Outs</div>
                        <div style="font-size:18px;margin-top:6px;"><?php echo $checkOuts; ?></div>
                    </div>
                    <div style="flex:1;padding:10px;border:1px solid #000;background:#f9f9f9;">
                        <div style="font-weight:700;font-size:14px;">Leave Requests</div>
                        <div style="font-size:18px;margin-top:6px;"><?php echo $leaveCount; ?></div>
                    </div>
                    <div style="flex:1;padding:10px;border:1px solid #000;background:#f9f9f9;">
                        <div style="font-weight:700;font-size:14px;">Attendance %</div>
                        <div style="font-size:18px;margin-top:6px;"><?php echo $attendancePercent; ?>%</div>
                    </div>
                </div>

                <!-- Details tables -->
                <h3 style="margin-top:8px;margin-bottom:8px;">Attendance Records</h3>
                <?php if (empty($attendanceLogs)): ?>
                    <p>No attendance records found.</p>
                <?php else: ?>
                    <table style="width:100%;border-collapse:collapse;margin-top:8px;">
                        <thead>
                            <tr>
                                <th style="text-align:left;border-bottom:1px solid #000;padding:6px;">Timestamp</th>
                                <th style="text-align:left;border-bottom:1px solid #000;padding:6px;">Action</th>
                                <th style="text-align:left;border-bottom:1px solid #000;padding:6px;">Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attendanceLogs as $log): ?>
                                <tr>
                                    <td style="padding:6px;border-bottom:1px solid #ddd;"><?php echo date('M d, Y H:i', strtotime($log['timestamp'])); ?></td>
                                    <td style="padding:6px;border-bottom:1px solid #ddd;"><?php echo htmlspecialchars($log['action']); ?></td>
                                    <td style="padding:6px;border-bottom:1px solid #ddd;"><?php echo htmlspecialchars($log['details'] ?? '—'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>

                <h3 style="margin-top:16px;">Leave Requests</h3>
                <?php if (empty($leaveRequests)): ?>
                    <p>No leave requests found.</p>
                <?php else: ?>
                    <table style="width:100%;border-collapse:collapse;margin-top:8px;">
                        <thead>
                            <tr>
                                <th style="text-align:left;border-bottom:1px solid #000;padding:6px;">Date Range</th>
                                <th style="text-align:left;border-bottom:1px solid #000;padding:6px;">Duration</th>
                                <th style="text-align:left;border-bottom:1px solid #000;padding:6px;">Reason</th>
                                <th style="text-align:left;border-bottom:1px solid #000;padding:6px;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($leaveRequests as $leave): 
                                $start = new DateTime($leave['start_date']);
                                $end = new DateTime($leave['end_date']);
                                $duration = $start->diff($end)->days + 1;
                            ?>
                                <tr>
                                    <td style="padding:6px;border-bottom:1px solid #ddd;"><?php echo date('M d, Y', strtotime($leave['start_date'])) . ' to ' . date('M d, Y', strtotime($leave['end_date'])); ?></td>
                                    <td style="padding:6px;border-bottom:1px solid #ddd;"><?php echo $duration; ?> day(s)</td>
                                    <td style="padding:6px;border-bottom:1px solid #ddd;"><?php echo htmlspecialchars($leave['reason'] ?? '—'); ?></td>
                                    <td style="padding:6px;border-bottom:1px solid #ddd;"><?php echo ucfirst(str_replace('_', ' ', $leave['status'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>

                <script>
                    window.onload = function(){ window.print(); };
                </script>
            </div>
            <?php exit; ?>
        <?php endif; ?>
        <!-- Report Header -->
        <div class="report-header">
            <div class="report-title">Activity Report</div>
            <div class="report-subtitle">Faculty Member</div>
            <div class="report-subtitle" style="margin-top: 8px; font-size: 0.85rem; color: #999;">
                Generated on <?php echo date('F d, Y \a\t g:i A'); ?>
            </div>
        </div>

        <!-- Faculty Profile -->
        <div class="faculty-profile">
            <img src="/facoms/app/public/assets/uploads/<?php echo !empty($faculty['photo']) ? htmlspecialchars($faculty['photo']) : 'default.png'; ?>" 
                 alt="<?php echo htmlspecialchars($faculty['first_name']); ?>" 
                 class="faculty-photo"
                 onerror="this.src='/facoms/app/public/assets/uploads/default.png'">
            
            <div class="faculty-details-list">
                <div class="detail-row">
                    <span class="detail-label">Name:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($faculty['first_name'] . ' ' . $faculty['last_name']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Email:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($faculty['email'] ?? 'N/A'); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Username:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($faculty['username'] ?? 'N/A'); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Joined:</span>
                    <span class="detail-value"><?php echo date('M d, Y', strtotime($faculty['created_at'])); ?></span>
                </div>
            </div>
        </div>

        <!-- Statistics Section -->
        <div class="statistics-section">
            <div class="stat-box">
                <div class="stat-label">Total Log Entries</div>
                <div class="stat-value"><?php echo $totalAttendance; ?></div>
            </div>

            <div class="stat-box success">
                <div class="stat-label">Check-In</div>
                <div class="stat-value"><?php echo $startCount; ?></div>
            </div>

            <div class="stat-box danger">
                <div class="stat-label">Check-Out</div>
                <div class="stat-value"><?php echo $endCount; ?></div>
            </div>
        </div>

        <!-- Attendance Table -->
        <div>
            <h2 class="section-title"><i class="fa-solid fa-check-circle"></i> Attendance Records</h2>

            <?php if (empty($attendanceLogs)): ?>
                <div class="no-data">
                    <i class="fa-solid fa-inbox" style="font-size: 2rem; margin-bottom: 12px; display: block;"></i>
                    <p>No attendance records found.</p>
                </div>
            <?php else: ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>Action</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($attendanceLogs as $log): ?>
                            <tr>
                                <td><?php echo date('M d, Y H:i', strtotime($log['timestamp'])); ?></td>
                                <td><?php echo htmlspecialchars($log['action']); ?></td>
                                <td><?php echo htmlspecialchars($log['details'] ?? '—'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Leave Requests Table -->
        <div>
            <h2 class="section-title"><i class="fa-solid fa-calendar-days"></i> Leave Requests</h2>

            <?php if (empty($leaveRequests)): ?>
                <div class="no-data">
                    <i class="fa-solid fa-inbox" style="font-size: 2rem; margin-bottom: 12px; display: block;"></i>
                    <p>No leave requests found.</p>
                </div>
            <?php else: ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date Range</th>
                            <th>Duration</th>
                            <th>Reason</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($leaveRequests as $leave): 
                            $start = new DateTime($leave['start_date']);
                            $end = new DateTime($leave['end_date']);
                            $duration = $start->diff($end)->days + 1;
                        ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($leave['start_date'])) . ' to ' . date('M d, Y', strtotime($leave['end_date'])); ?></td>
                                <td><?php echo $duration; ?> day(s)</td>
                                <td><?php echo htmlspecialchars($leave['reason'] ?? '—'); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo str_replace('_', '-', $leave['status']); ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $leave['status'])); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Report Footer -->
        <div class="report-footer">
            <p>This is an automated report generated by the Faculty Companion System.</p>
        </div>

        <!-- Action Buttons -->
        <div class="action-buttons">
            <button class="btn btn-print" onclick="printSimplified(<?php echo intval($facultyId); ?>)">
                <i class="fa-solid fa-print"></i> Print
            </button>
            <a href="/facoms/app/views/dh/faculty_detail.php?id=<?php echo $facultyId; ?>" class="btn btn-back">
                <i class="fa-solid fa-arrow-left"></i> Back
            </a>
        </div>
        <script>
            function printSimplified(facultyId) {
                // Create a hidden iframe, load the simplified print view, then call print()
                var iframe = document.createElement('iframe');
                iframe.style.width = '0';
                iframe.style.height = '0';
                iframe.style.border = '0';
                iframe.style.position = 'absolute';
                iframe.style.left = '-9999px';
                iframe.src = '/facoms/app/views/dh/faculty_activity_report.php?id=' + facultyId + '&print=1';
                document.body.appendChild(iframe);
                iframe.onload = function() {
                    try {
                        iframe.contentWindow.focus();
                        iframe.contentWindow.print();
                    } catch (e) {
                        // fallback: open in new tab
                        window.open('/facoms/app/views/dh/faculty_activity_report.php?id=' + facultyId + '&print=1','_blank');
                    }
                    setTimeout(function(){ document.body.removeChild(iframe); }, 1000);
                };
            }
        </script>
    </div>
</body>
</html>
