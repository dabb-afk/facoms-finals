<?php
session_start();
require_once __DIR__ . '/../../helpers/session_helper.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['id'])) {
    header("Location: /facoms/app/views/auth/login.php");
    exit;
}

// Check if user role is admin
$role = $_SESSION['role'] ?? null;
if ($role !== 'admin' && $role !== 'super_admin') {
    header("Location: /facoms/app/views/auth/login.php");
    exit;
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/UserModel.php';
require_once __DIR__ . '/../../models/ReportModel.php';

$db = new Database();
$conn = $db->getConnection();
$userModel = new UserModel();
$reportModel = new ReportModel();

$adminUser = $userModel->getById($_SESSION['id']);

// Get analytics data
$totalUsers = 0;
$totalFaculty = 0;
$totalDH = 0;
$totalRooms = 0;
$totalSchedules = 0;
$totalReservations = 0;

// Count users
$stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE role != 'admin' AND role != 'super_admin'");
$stmt->execute();
$totalUsers = intval($stmt->fetchColumn() ?: 0);

// Count faculty
$stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE role = 'faculty'");
$stmt->execute();
$totalFaculty = intval($stmt->fetchColumn() ?: 0);

// Count department heads
$stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE role = 'department_head'");
$stmt->execute();
$totalDH = intval($stmt->fetchColumn() ?: 0);

// Count rooms
$stmt = $conn->prepare("SELECT COUNT(*) FROM rooms");
$stmt->execute();
$totalRooms = intval($stmt->fetchColumn() ?: 0);

// Count schedules
$stmt = $conn->prepare("SELECT COUNT(*) FROM schedules");
$stmt->execute();
$totalSchedules = intval($stmt->fetchColumn() ?: 0);

// Count reservations
$stmt = $conn->prepare("SELECT COUNT(*) FROM reservations WHERE status != 'Cancelled'");
$stmt->execute();
$totalReservations = intval($stmt->fetchColumn() ?: 0);

// Get all department heads
$stmt = $conn->prepare("SELECT id, first_name, last_name, email, username, created_at FROM users WHERE role = 'department_head' ORDER BY created_at DESC");
$stmt->execute();
$departmentHeads = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user creation trend (last 7 days)
$stmt = $conn->prepare("SELECT DATE(created_at) as date, COUNT(*) as count FROM users WHERE role != 'admin' AND role != 'super_admin' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) GROUP BY DATE(created_at) ORDER BY date ASC");
$stmt->execute();
$userTrendData = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Format data for chart
$trendDates = [];
$trendCounts = [];
foreach ($userTrendData as $data) {
    $trendDates[] = date('M d', strtotime($data['date']));
    $trendCounts[] = $data['count'];
}

// Get role distribution
$roleData = [
    'faculty' => $totalFaculty,
    'department_head' => $totalDH
];

// Get reports data
$allReports = $reportModel->getAll();
$reportCounts = [];
$countByStatus = $reportModel->getCountByStatus();
foreach ($countByStatus as $count) {
    $reportCounts[$count['status']] = $count['count'];
}

$totalReports = array_sum($reportCounts);
$pendingReports = $reportCounts['pending'] ?? 0;
$inReviewReports = $reportCounts['in_review'] ?? 0;
$resolvedReports = $reportCounts['resolved'] ?? 0;

// Get recent reports (limit to 5)
$recentReports = array_slice($allReports, 0, 5);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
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
            font-size: 1.8rem;
        }

        .header-right {
            display: flex;
            gap: 16px;
            align-items: center;
        }

        .user-info {
            text-align: right;
        }

        .user-name {
            font-weight: 700;
            font-size: 1rem;
        }

        .user-role {
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.9);
        }

        .btn-logout {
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

        .btn-logout:hover {
            background: var(--accent);
            color: var(--primary);
        }

        main {
            max-width: 1400px;
            margin: 0 auto;
            padding: 24px 20px;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 32px;
        }

        .stat-card {
            background: var(--card);
            padding: 20px;
            border-radius: 10px;
            box-shadow: var(--shadow);
            border-left: 4px solid var(--primary);
        }

        .stat-card.accent {
            border-left-color: var(--accent);
        }

        .stat-card.danger {
            border-left-color: var(--danger);
        }

        .stat-card.success {
            border-left-color: var(--success);
        }

        .stat-label {
            font-size: 0.9rem;
            color: var(--muted);
            margin-bottom: 8px;
            font-weight: 600;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 8px;
        }

        .stat-card.accent .stat-number {
            color: var(--accent);
        }

        .stat-card.danger .stat-number {
            color: var(--danger);
        }

        .stat-card.success .stat-number {
            color: var(--success);
        }

        .stats-sub {
            font-size: 0.8rem;
            color: var(--muted);
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 32px;
        }

        .chart-card {
            background: var(--card);
            padding: 20px;
            border-radius: 10px;
            box-shadow: var(--shadow);
        }

        .chart-card h3 {
            font-size: 1.1rem;
            margin-bottom: 16px;
            color: var(--primary);
        }

        .chart-container {
            position: relative;
            height: 300px;
        }

        .reports-section {
            background: var(--card);
            padding: 24px;
            border-radius: 10px;
            box-shadow: var(--shadow);
            margin-bottom: 24px;
        }

        .reports-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .reports-stats {
            display: flex;
            gap: 16px;
            flex: 1;
        }

        .report-stat {
            flex: 1;
            padding: 16px;
            background: rgba(30, 53, 87, 0.05);
            border-radius: 8px;
            border-left: 4px solid var(--primary);
        }

        .report-stat.danger {
            border-left-color: #dc3545;
        }

        .report-stat.accent {
            border-left-color: var(--accent);
        }

        .report-stat.success {
            border-left-color: #2fa14a;
        }

        .report-stat-label {
            font-size: 0.9rem;
            color: var(--muted);
            margin-bottom: 6px;
        }

        .report-stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary);
        }

        .report-stat.danger .report-stat-value {
            color: #dc3545;
        }

        .report-stat.accent .report-stat-value {
            color: var(--accent);
        }

        .report-stat.success .report-stat-value {
            color: #2fa14a;
        }

        .btn-view-all {
            background: var(--primary);
            color: #fff;
            padding: 10px 16px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: 0.3s;
        }

        .btn-view-all:hover {
            background: var(--accent);
            color: var(--primary);
        }

        .reports-table {
            width: 100%;
            border-collapse: collapse;
        }

        .reports-table thead {
            background: rgba(30, 53, 87, 0.05);
        }

        .reports-table th {
            padding: 12px;
            text-align: left;
            font-weight: 700;
            border-bottom: 2px solid var(--border);
            font-size: 0.9rem;
        }

        .reports-table td {
            padding: 12px;
            border-bottom: 1px solid var(--border);
        }

        .reports-table tbody tr:hover {
            background: rgba(30, 53, 87, 0.02);
        }

        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .badge-pending {
            background: #ffe8b6;
            color: #8b6f47;
        }

        .badge-in-review {
            background: #cce5ff;
            color: #0d47a1;
        }

        .badge-resolved {
            background: #c8e6c9;
            color: #2e7d32;
        }

        .badge-problem {
            background: #ffcccc;
            color: #c62828;
        }

        .badge-bug {
            background: #f3e5f5;
            color: #6a1b9a;
        }

        .dh-section {
            background: var(--card);
            padding: 24px;
            border-radius: 10px;
            box-shadow: var(--shadow);
        }

        .dh-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .dh-header h2 {
            font-size: 1.3rem;
        }

        .btn-add-dh {
            background: var(--accent);
            color: var(--primary);
            border: none;
            padding: 10px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: 0.3s;
        }

        .btn-add-dh:hover {
            background: var(--primary);
            color: #fff;
        }

        .dh-table {
            width: 100%;
            border-collapse: collapse;
        }

        .dh-table thead {
            background: rgba(30, 53, 87, 0.05);
        }

        .dh-table th {
            padding: 12px;
            text-align: left;
            font-weight: 700;
            border-bottom: 2px solid var(--border);
        }

        .dh-table td {
            padding: 12px;
            border-bottom: 1px solid var(--border);
        }

        .dh-table tbody tr:hover {
            background: rgba(30, 53, 87, 0.02);
        }

        .dh-actions {
            display: flex;
            gap: 8px;
        }

        .btn-small {
            padding: 6px 10px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 600;
            transition: 0.3s;
        }

        .btn-edit {
            background: var(--accent);
            color: var(--primary);
        }

        .btn-edit:hover {
            background: #c89037;
        }

        .btn-delete {
            background: var(--danger);
            color: #fff;
        }

        .btn-delete:hover {
            background: #b82c2c;
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: var(--muted);
        }

        .breadcrumb {
            margin-bottom: 20px;
        }

        .breadcrumb a {
            color: var(--accent);
            text-decoration: none;
            font-weight: 600;
        }

        .breadcrumb a:hover {
            text-decoration: underline;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
        }

        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: var(--card);
            padding: 24px;
            border-radius: 10px;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
        }

        .modal-header {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 16px;
            color: var(--primary);
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            color: var(--primary);
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--border);
            border-radius: 6px;
            font-family: "Poppins", sans-serif;
            font-size: 0.9rem;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .form-actions button {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: 0.3s;
        }

        .btn-submit {
            background: var(--primary);
            color: #fff;
        }

        .btn-submit:hover {
            background: var(--accent);
            color: var(--primary);
        }

        .btn-cancel {
            background: var(--border);
            color: var(--primary);
        }

        .btn-cancel:hover {
            background: var(--muted);
        }

        /* Responsive */
        @media (max-width: 768px) {
            header {
                flex-direction: column;
                gap: 12px;
                padding: 16px;
            }

            header h1 {
                font-size: 1.3rem;
            }

            .header-right {
                width: 100%;
                justify-content: space-between;
            }

            main {
                padding: 16px 12px;
            }

            .dashboard-grid {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
                gap: 12px;
            }

            .stat-card {
                padding: 14px;
            }

            .stat-number {
                font-size: 1.8rem;
            }

            .stat-label {
                font-size: 0.8rem;
            }

            .charts-grid {
                grid-template-columns: 1fr;
            }

            .chart-container {
                height: 250px;
            }

            .reports-section {
                padding: 16px;
            }

            .reports-header {
                flex-direction: column;
                gap: 12px;
                align-items: flex-start;
            }

            .reports-stats {
                flex-direction: column;
                width: 100%;
            }

            .btn-view-all {
                width: 100%;
                justify-content: center;
            }

            .reports-table {
                font-size: 0.85rem;
            }

            .reports-table th,
            .reports-table td {
                padding: 10px 6px;
            }

            .dh-section {
                padding: 16px;
            }

            .dh-header {
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }

            .btn-add-dh {
                width: 100%;
            }

            .dh-table {
                font-size: 0.85rem;
            }

            .dh-table th,
            .dh-table td {
                padding: 10px 6px;
            }

            .dh-actions {
                gap: 4px;
            }

            .btn-small {
                padding: 6px 8px;
                font-size: 0.75rem;
            }

            .modal-content {
                width: 95%;
            }
        }

        @media (max-width: 480px) {
            header {
                flex-direction: column;
                gap: 10px;
                padding: 12px;
            }

            header h1 {
                font-size: 1.1rem;
            }

            main {
                padding: 12px 8px;
            }

            .dashboard-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 8px;
            }

            .stat-card {
                padding: 12px;
            }

            .stat-number {
                font-size: 1.5rem;
            }

            .stat-label {
                font-size: 0.75rem;
            }

            .section-title {
                font-size: 1.2rem;
            }

            .reports-section {
                padding: 12px;
            }

            .reports-header {
                flex-direction: column;
            }

            .reports-stats {
                flex-direction: column;
            }

            .report-stat {
                padding: 12px;
            }

            .report-stat-value {
                font-size: 1.5rem;
            }

            .reports-table {
                font-size: 0.75rem;
            }

            .reports-table th,
            .reports-table td {
                padding: 8px 4px;
            }

            .dh-section {
                padding: 12px;
            }

            .dh-header h2 {
                font-size: 1.1rem;
            }

            .dh-table {
                font-size: 0.75rem;
            }

            .btn-small {
                padding: 5px 6px;
                font-size: 0.7rem;
            }

            .modal-content {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <header>
        <h1><i class="fa-solid fa-shield"></i> Admin Dashboard</h1>
        <div class="header-right">
            <div class="user-info">
                <div class="user-name"><?php echo htmlspecialchars($adminUser['first_name'] . ' ' . $adminUser['last_name']); ?></div>
                <div class="user-role">Administrator</div>
            </div>
            <a href="/facoms/app/public/logout.php" class="btn-logout">
                <i class="fa-solid fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </header>

    <main>
        <div class="breadcrumb">
            <i class="fa-solid fa-home"></i> Dashboard
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div style="background: #d4edda; color: #155724; padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; border-left: 4px solid #28a745;">
                <i class="fa-solid fa-check-circle"></i> <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; border-left: 4px solid #f5c6cb;">
                <i class="fa-solid fa-exclamation-circle"></i> <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>
        <div class="dashboard-grid">
            <div class="stat-card">
                <div class="stat-label"><i class="fa-solid fa-users"></i> Total Users</div>
                <div class="stat-number"><?php echo $totalUsers; ?></div>
                <div class="stats-sub"><?php echo $totalFaculty; ?> Faculty, <?php echo $totalDH; ?> DH</div>
            </div>

            <div class="stat-card accent">
                <div class="stat-label"><i class="fa-solid fa-chalkboard"></i> Total Schedules</div>
                <div class="stat-number"><?php echo $totalSchedules; ?></div>
            </div>

            <div class="stat-card danger">
                <div class="stat-label"><i class="fa-solid fa-door-open"></i> Total Rooms</div>
                <div class="stat-number"><?php echo $totalRooms; ?></div>
            </div>

            <div class="stat-card success">
                <div class="stat-label"><i class="fa-solid fa-calendar-check"></i> Reservations</div>
                <div class="stat-number"><?php echo $totalReservations; ?></div>
            </div>
        </div>

        <!-- Charts Section -->
        <h2 class="section-title"><i class="fa-solid fa-chart-line"></i> Analytics</h2>
        <div class="charts-grid">
            <div class="chart-card">
                <h3>User Growth (Last 7 Days)</h3>
                <div class="chart-container">
                    <canvas id="userTrendChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <h3>User Distribution by Role</h3>
                <div class="chart-container">
                    <canvas id="roleDistributionChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Reports Section -->
        <h2 class="section-title"><i class="fa-solid fa-file-alt"></i> Submitted Reports</h2>
        <div class="reports-section">
            <div class="reports-header">
                <div class="reports-stats">
                    <div class="report-stat">
                        <div class="report-stat-label">Total Reports</div>
                        <div class="report-stat-value"><?php echo $totalReports; ?></div>
                    </div>
                    <div class="report-stat danger">
                        <div class="report-stat-label">Pending</div>
                        <div class="report-stat-value"><?php echo $pendingReports; ?></div>
                    </div>
                    <div class="report-stat accent">
                        <div class="report-stat-label">In Review</div>
                        <div class="report-stat-value"><?php echo $inReviewReports; ?></div>
                    </div>
                    <div class="report-stat success">
                        <div class="report-stat-label">Resolved</div>
                        <div class="report-stat-value"><?php echo $resolvedReports; ?></div>
                    </div>
                </div>
                <a href="/facoms/app/views/dh/manage_reports.php" class="btn-view-all">
                    <i class="fa-solid fa-arrow-right"></i> View All Reports
                </a>
            </div>

            <?php if (empty($recentReports)): ?>
                <div class="no-data">
                    <i class="fa-solid fa-inbox" style="font-size: 2rem; margin-bottom: 8px; display: block;"></i>
                    <p>No reports submitted yet.</p>
                </div>
            <?php else: ?>
                <table class="reports-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Faculty</th>
                            <th>Type</th>
                            <th>Message</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentReports as $report): ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($report['created_at'])); ?></td>
                                <td><?php echo htmlspecialchars(($report['first_name'] ?? '') . ' ' . ($report['last_name'] ?? '')); ?></td>
                                <td><span class="badge badge-<?php echo $report['report_type']; ?>"><?php echo ucfirst($report['report_type']); ?></span></td>
                                <td><?php echo htmlspecialchars(substr($report['message'], 0, 50) . (strlen($report['message']) > 50 ? '...' : '')); ?></td>
                                <td><span class="badge badge-<?php echo str_replace('_', '-', $report['status']); ?>"><?php echo ucfirst(str_replace('_', ' ', $report['status'])); ?></span></td>
                                <td>
                                    <a href="/facoms/app/views/dh/report_view.php?id=<?php echo intval($report['id']); ?>" class="btn-small" style="background: #1e3557; color: white; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 0.85rem; font-weight: 600;">View Details</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Department Heads Section -->
        <h2 class="section-title"><i class="fa-solid fa-users-cog"></i> Department Heads</h2>
        <div class="dh-section">
            <div class="dh-header">
                <h2>Manage Department Heads</h2>
                <button class="btn-add-dh" onclick="openAddDHModal()">
                    <i class="fa-solid fa-plus"></i> Add Department Head
                </button>
            </div>

            <?php if (empty($departmentHeads)): ?>
                <div class="no-data">
                    <i class="fa-solid fa-inbox" style="font-size: 3rem; margin-bottom: 12px; display: block;"></i>
                    <p>No department heads yet. Create one to get started!</p>
                </div>
            <?php else: ?>
                <table class="dh-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Username</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($departmentHeads as $dh): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($dh['first_name'] . ' ' . $dh['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($dh['email'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($dh['username']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($dh['created_at'])); ?></td>
                                <td>
                                    <div class="dh-actions">
                                        <button class="btn-small btn-edit" onclick="openEditDHModal(<?php echo intval($dh['id']); ?>, '<?php echo htmlspecialchars($dh['first_name']); ?>', '<?php echo htmlspecialchars($dh['last_name']); ?>', '<?php echo htmlspecialchars($dh['email'] ?? ''); ?>', '<?php echo htmlspecialchars($dh['username']); ?>')">
                                            <i class="fa-solid fa-edit"></i> Edit
                                        </button>
                                        <button class="btn-small btn-delete" onclick="deleteDH(<?php echo intval($dh['id']); ?>)">
                                            <i class="fa-solid fa-trash"></i> Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </main>

    <!-- Add/Edit DH Modal -->
    <div id="dhModal" class="modal">
        <div class="modal-content">
            <div class="modal-header" id="modalTitle">Add Department Head</div>
            <form id="dhForm" method="POST" action="/facoms/app/controllers/AdminController.php?action=manage_dh" enctype="multipart/form-data">
                <input type="hidden" name="dh_id" id="dh_id" value="">

                <div class="form-group">
                    <label for="first_name">First Name</label>
                    <input type="text" id="first_name" name="first_name" required>
                </div>

                <div class="form-group">
                    <label for="last_name">Last Name</label>
                    <input type="text" id="last_name" name="last_name" required>
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email">
                </div>

                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>

                <div class="form-group">
                    <label for="photo">Profile Photo (optional)</label>
                    <input type="file" id="photo" name="photo" accept="image/*">
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-submit">Save</button>
                    <button type="button" class="btn-cancel" onclick="closeDHModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Open Add DH Modal
        function openAddDHModal() {
            document.getElementById('modalTitle').innerText = 'Add Department Head';
            document.getElementById('dh_id').value = '';
            document.getElementById('first_name').value = '';
            document.getElementById('last_name').value = '';
            document.getElementById('email').value = '';
            document.getElementById('username').value = '';
            document.getElementById('password').value = '';
            document.getElementById('password').setAttribute('required', 'required');
            document.getElementById('password').placeholder = 'Required for new accounts';
            var p = document.getElementById('photo'); if(p) p.value = '';
            document.getElementById('dhModal').classList.add('show');
        }

        // Open Edit DH Modal
        function openEditDHModal(id, firstName, lastName, email, username) {
            document.getElementById('modalTitle').innerText = 'Edit Department Head';
            document.getElementById('dh_id').value = id;
            document.getElementById('first_name').value = firstName;
            document.getElementById('last_name').value = lastName;
            document.getElementById('email').value = email;
            document.getElementById('username').value = username;
            document.getElementById('password').value = '';
            document.getElementById('password').removeAttribute('required');
            document.getElementById('password').placeholder = 'Leave blank to keep current password';
            // clear file input on edit
            var p = document.getElementById('photo'); if(p) p.value = '';
            document.getElementById('dhModal').classList.add('show');
        }

        // Close Modal
        function closeDHModal() {
            document.getElementById('dhModal').classList.remove('show');
        }

        // Delete DH
        function deleteDH(id) {
            if (confirm('Are you sure you want to delete this department head? This action cannot be undone.')) {
                window.location.href = '/facoms/app/controllers/AdminController.php?action=delete_dh&id=' + id;
            }
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('dhModal');
            if (event.target === modal) {
                closeDHModal();
            }
        }

        // Initialize Charts
        document.addEventListener('DOMContentLoaded', function() {
            // User Trend Chart
            const trendCtx = document.getElementById('userTrendChart');
            if (trendCtx) {
                new Chart(trendCtx, {
                    type: 'line',
                    data: {
                        labels: <?php echo json_encode($trendDates); ?>,
                        datasets: [{
                            label: 'New Users',
                            data: <?php echo json_encode($trendCounts); ?>,
                            borderColor: '#d9a24a',
                            backgroundColor: 'rgba(217, 162, 74, 0.1)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.4,
                            pointBackgroundColor: '#d9a24a',
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2,
                            pointRadius: 5
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: true,
                                labels: {
                                    font: { family: "'Poppins', sans-serif" }
                                }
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
            }

            // Role Distribution Chart
            const roleCtx = document.getElementById('roleDistributionChart');
            if (roleCtx) {
                new Chart(roleCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Faculty', 'Department Heads'],
                        datasets: [{
                            data: [<?php echo $totalFaculty; ?>, <?php echo $totalDH; ?>],
                            backgroundColor: [
                                '#1e3557',
                                '#d9a24a'
                            ],
                            borderColor: '#fff',
                            borderWidth: 2
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    font: { family: "'Poppins', sans-serif" }
                                }
                            }
                        }
                    }
                });
            }
        });
    </script>
</body>
</html>
