<?php
session_start();
require_once __DIR__ . '/../../helpers/session_helper.php';

// Allow department_head, admin, or super_admin
$allowed_roles = ['department_head', 'admin', 'super_admin'];
if (!is_logged_in() || !in_array($_SESSION['role'] ?? null, $allowed_roles)) {
    header("Location: /facoms/");
    exit;
}

require_once __DIR__ . '/../../models/ReportModel.php';

$reportModel = new ReportModel();

// Get all reports with filters
$status = $_GET['status'] ?? null;
$type = $_GET['type'] ?? null;

$allReports = $reportModel->getAll($status, $type);

// Get report statistics
$reportCounts = [];
$countByStatus = $reportModel->getCountByStatus();
foreach ($countByStatus as $count) {
    $reportCounts[$count['status']] = $count['count'];
}

$totalReports = array_sum($reportCounts);
$pendingReports = $reportCounts['pending'] ?? 0;
$inReviewReports = $reportCounts['in_review'] ?? 0;
$resolvedReports = $reportCounts['resolved'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Reports</title>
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
            padding: 20px;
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

        .stats-grid {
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
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary);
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

        .filters {
            background: var(--card);
            padding: 16px;
            border-radius: 10px;
            box-shadow: var(--shadow);
            margin-bottom: 20px;
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .filters select {
            padding: 10px;
            border-radius: 6px;
            border: 1px solid var(--border);
            font-family: "Poppins", sans-serif;
            cursor: pointer;
        }

        .filters button {
            background: var(--primary);
            color: #fff;
            border: none;
            padding: 10px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: 0.3s;
        }

        .filters button:hover {
            background: var(--accent);
            color: var(--primary);
        }

        .reports-section {
            background: var(--card);
            border-radius: 10px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .section-header {
            padding: 20px;
            border-bottom: 1px solid var(--border);
            font-weight: 700;
            font-size: 1.1rem;
        }

        .reports-table {
            width: 100%;
            border-collapse: collapse;
        }

        .reports-table thead {
            background: rgba(30, 53, 87, 0.05);
        }

        .reports-table th {
            padding: 16px;
            text-align: left;
            font-weight: 700;
            border-bottom: 2px solid var(--border);
            font-size: 0.9rem;
        }

        .reports-table td {
            padding: 16px;
            border-bottom: 1px solid var(--border);
            font-size: 0.9rem;
        }

        .reports-table tbody tr:hover {
            background: rgba(30, 53, 87, 0.02);
        }

        .badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 16px;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .badge-pending {
            background: #ffe8b6;
            color: #8b6f47;
        }

        .badge-in_review {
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

        .actions {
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

        .btn-view {
            background: var(--primary);
            color: #fff;
        }

        .btn-view:hover {
            background: var(--accent);
            color: var(--primary);
        }

        .btn-mark-review {
            background: var(--accent);
            color: var(--primary);
        }

        .btn-mark-review:hover {
            background: #c89037;
        }

        .btn-resolve {
            background: var(--success);
            color: #fff;
        }

        .btn-resolve:hover {
            background: #238636;
        }

        .no-reports {
            text-align: center;
            padding: 40px;
            color: var(--muted);
        }

        /* Modal */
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
            max-width: 600px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
        }

        .modal-header {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 16px;
            color: var(--primary);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--muted);
            cursor: pointer;
            transition: 0.3s;
        }

        .modal-close:hover {
            color: var(--primary);
        }

        .report-details {
            margin-bottom: 20px;
        }

        .report-field {
            margin-bottom: 12px;
        }

        .report-field-label {
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 4px;
        }

        .report-field-value {
            color: var(--muted);
            padding: 8px;
            background: rgba(30, 53, 87, 0.05);
            border-radius: 6px;
        }

        @media (max-width: 768px) {
            header {
                flex-direction: column;
                gap: 12px;
            }

            header h1 {
                font-size: 1.2rem;
            }

            main {
                padding: 16px 12px;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .filters {
                flex-direction: column;
            }

            .filters select,
            .filters button {
                width: 100%;
            }

            .reports-table {
                font-size: 0.8rem;
            }

            .reports-table th,
            .reports-table td {
                padding: 12px 8px;
            }

            .actions {
                flex-direction: column;
            }

            .btn-small {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <header>
        <h1><i class="fa-solid fa-file-alt"></i> Manage Reports</h1>
        <?php
        $dashboardUrl = '/facoms/app/views/dh/dashboard.php';
        if (in_array($_SESSION['role'] ?? null, ['admin', 'super_admin'])) {
            $dashboardUrl = '/facoms/app/views/admin/dashboard.php';
        }
        ?>
        <a href="<?php echo $dashboardUrl; ?>" class="back-btn">
            <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
        </a>
    </header>

    <main>
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label"><i class="fa-solid fa-file-alt"></i> Total Reports</div>
                <div class="stat-number"><?php echo $totalReports; ?></div>
            </div>

            <div class="stat-card danger">
                <div class="stat-label"><i class="fa-solid fa-hourglass-half"></i> Pending</div>
                <div class="stat-number"><?php echo $pendingReports; ?></div>
            </div>

            <div class="stat-card accent">
                <div class="stat-label"><i class="fa-solid fa-clock"></i> In Review</div>
                <div class="stat-number"><?php echo $inReviewReports; ?></div>
            </div>

            <div class="stat-card success">
                <div class="stat-label"><i class="fa-solid fa-check-circle"></i> Resolved</div>
                <div class="stat-number"><?php echo $resolvedReports; ?></div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters">
            <select onchange="window.location.href = '/facoms/app/views/dh/manage_reports.php?status=' + this.value">
                <option value="">All Status</option>
                <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                <option value="in_review" <?php echo $status === 'in_review' ? 'selected' : ''; ?>>In Review</option>
                <option value="resolved" <?php echo $status === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
            </select>

            <select onchange="window.location.href = '/facoms/app/views/dh/manage_reports.php?type=' + this.value">
                <option value="">All Types</option>
                <option value="problem" <?php echo $type === 'problem' ? 'selected' : ''; ?>>Problem</option>
                <option value="bug" <?php echo $type === 'bug' ? 'selected' : ''; ?>>Bug</option>
            </select>

            <button onclick="window.location.href = '/facoms/app/views/dh/manage_reports.php'">Clear Filters</button>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($_GET['updated'])): ?>
            <div class="message <?php echo $_GET['updated'] === '1' ? 'success' : 'error'; ?>" style="padding: 12px; margin-bottom: 20px; border-radius: 8px; <?php echo $_GET['updated'] === '1' ? 'background: #d4edda; color: #155724; border: 1px solid #c3e6cb;' : 'background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;'; ?>">
                <?php echo $_GET['updated'] === '1' ? 'Report status updated successfully!' : 'Failed to update report status.'; ?>
            </div>
        <?php endif; ?>

        <!-- Reports Table -->
        <div class="reports-section">
            <div class="section-header">
                <i class="fa-solid fa-list"></i> All Reports
            </div>

            <?php if (empty($allReports)): ?>
                <div class="no-reports">
                    <i class="fa-solid fa-inbox" style="font-size: 2rem; margin-bottom: 12px; display: block;"></i>
                    <p>No reports found.</p>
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
                        <?php foreach ($allReports as $report): ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($report['created_at'])); ?></td>
                                <td><?php echo htmlspecialchars(($report['first_name'] ?? '') . ' ' . ($report['last_name'] ?? '')); ?></td>
                                <td><span class="badge badge-<?php echo $report['report_type']; ?>"><?php echo ucfirst($report['report_type']); ?></span></td>
                                <td><?php echo htmlspecialchars(substr($report['message'], 0, 50) . (strlen($report['message']) > 50 ? '...' : '')); ?></td>
                                <td><span class="badge badge-<?php echo str_replace('_', '-', $report['status']); ?>"><?php echo ucfirst(str_replace('_', ' ', $report['status'])); ?></span></td>
                                <td>
                                    <div class="actions">
                                        <button class="btn-small btn-view" onclick="viewReport(<?php echo intval($report['id']); ?>, '<?php echo htmlspecialchars($report['message']); ?>', '<?php echo htmlspecialchars(($report['first_name'] ?? '') . ' ' . ($report['last_name'] ?? '')); ?>', '<?php echo htmlspecialchars($report['email'] ?? ''); ?>', '<?php echo $report['report_type']; ?>')">View</button>
                                        <?php if ($report['status'] === 'pending'): ?>
                                            <form method="POST" action="/facoms/app/controllers/DhController.php?action=delete_report" style="display:inline" onsubmit="return confirm('Delete this report?');">
                                                <input type="hidden" name="id" value="<?php echo $report['id']; ?>">
                                                <button type="submit" class="btn-small btn-mark-review">Delete</button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($report['status'] !== 'resolved'): ?>
                                            <form method="POST" action="/facoms/app/controllers/DhController.php?action=update_report_status" style="display:inline">
                                                <input type="hidden" name="id" value="<?php echo $report['id']; ?>">
                                                <input type="hidden" name="status" value="resolved">
                                                <button type="submit" class="btn-small btn-resolve" onclick="return confirm('Mark this report as resolved?')">Resolve</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </main>

    <!-- Report Detail Modal -->
    <div id="reportModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <span>Report Details</span>
                <button class="modal-close" onclick="closeReportModal()">&times;</button>
            </div>
            <div class="report-details" id="reportDetails"></div>
        </div>
    </div>

    <script>
function viewReport(id, message, faculty, email, type) {
            const details = `
                <div class="report-field">
                    <div class="report-field-label">Type:</div>
                    <div class="report-field-value">${type.charAt(0).toUpperCase() + type.slice(1)}</div>
                </div>
                <div class="report-field">
                    <div class="report-field-label">Faculty:</div>
                    <div class="report-field-value">${faculty}</div>
                </div>
                <div class="report-field">
                    <div class="report-field-label">Email:</div>
                    <div class="report-field-value">${email || 'N/A'}</div>     
                </div>
                <div class="report-field">
                    <div class="report-field-label">Message:</div>
                    <div class="report-field-value">${message}</div>
                </div>
            `;
            document.getElementById('reportDetails').innerHTML = details;
            document.getElementById('reportModal').classList.add('show');
        }

        function closeReportModal() {
            document.getElementById('reportModal').classList.remove('show');
        }

        function updateReportStatus(reportId, status) {
            if (confirm('Update report status to ' + status.replace('_', ' ') + '?')) {
                // Create a form to POST the data
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '/facoms/app/controllers/DhController.php?action=update_report_status';
                
                const idInput = document.createElement('input');
                idInput.type = 'hidden';
                idInput.name = 'id';
                idInput.value = reportId;
                
                const statusInput = document.createElement('input');
                statusInput.type = 'hidden';
                statusInput.name = 'status';
                statusInput.value = status;
                
                form.appendChild(idInput);
                form.appendChild(statusInput);
                document.body.appendChild(form);
                form.submit();
            }
        }

        window.onclick = function(event) {
            const modal = document.getElementById('reportModal');
            if (event.target === modal) {
                closeReportModal();
            }
        }
    </script>
</body>
</html>
