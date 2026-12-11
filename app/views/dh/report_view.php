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
$reportId = $_GET['id'] ?? null;

if (!$reportId) {
    header("Location: /facoms/app/views/dh/notifications.php");
    exit;
}

$report = $reportModel->getReportById(intval($reportId));
if (!$report) {
    header("Location: /facoms/app/views/dh/notifications.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Report</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #1e3557;
            --accent: #d9a24a;
            --bg: #f5f6f8;
            --card: #ffffff;
            --muted: #6b7280;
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
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        header {
            background: linear-gradient(135deg, var(--primary) 0%, #2a4a6f 100%);
            color: #fff;
            padding: 20px;
            border-radius: 0;
            border-bottom: 3px solid var(--accent);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 20px;
        }

        .header-content {
            flex: 1;
        }

        .header-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .header-subtitle {
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.85);
        }

        .back-btn {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: #fff;
            padding: 10px 16px;
            border-radius: 8px;
            cursor: pointer;
            transition: 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            flex-shrink: 0;
        }

        .back-btn:hover {
            background: var(--accent);
            color: var(--primary);
        }

        .card {
            background: var(--card);
            border-radius: 10px;
            box-shadow: var(--shadow);
            padding: 24px;
            margin-bottom: 20px;
        }

        .report-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--border);
        }

        .report-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--primary);
        }

        .report-type-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.85rem;
            background: var(--accent);
            color: var(--primary);
        }

        .report-meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 20px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--border);
        }

        .meta-item {
            display: flex;
            flex-direction: column;
        }

        .meta-label {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--muted);
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .meta-value {
            font-size: 0.95rem;
            color: var(--primary);
            font-weight: 500;
        }

        .report-message {
            margin-bottom: 20px;
        }

        .report-message-label {
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 8px;
        }

        .report-message-content {
            background: #f9fafb;
            padding: 12px;
            border-radius: 8px;
            border-left: 4px solid var(--accent);
            line-height: 1.6;
            color: var(--muted);
            white-space: pre-wrap;
            word-break: break-word;
        }

        .report-attachment {
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid var(--border);
        }

        .attachment-label {
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 12px;
        }

        .attachment-image {
            max-width: 100%;
            height: auto;
            border-radius: 8px;
            box-shadow: var(--shadow);
        }

        .no-attachment {
            background: #f0f4f8;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            color: var(--muted);
        }

        .actions {
            display: flex;
            gap: 12px;
            margin-top: 20px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 16px;
            border-radius: 8px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            font-size: 0.9rem;
            text-decoration: none;
        }

        .btn-primary {
            background: var(--primary);
            color: #fff;
        }

        .btn-primary:hover {
            background: var(--accent);
            color: var(--primary);
        }

        .btn-secondary {
            background: var(--accent);
            color: var(--primary);
        }

        .btn-secondary:hover {
            background: var(--primary);
            color: #fff;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-resolved {
            background: #d4edda;
            color: #155724;
        }

        @media (max-width: 768px) {
            .report-meta {
                grid-template-columns: 1fr;
            }

            .actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="header-content">
                <div class="header-title">Report Details</div>
                <div class="header-subtitle">Review Bug/Problem Report</div>
            </div>
            <?php
            $backUrl = '/facoms/app/views/dh/manage_reports.php';
            if (in_array($_SESSION['role'] ?? null, ['admin', 'super_admin'])) {
                $backUrl = '/facoms/app/views/admin/dashboard.php';
            }
            ?>
            <a href="<?php echo $backUrl; ?>" class="back-btn"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </header>

        <div class="card">
            <div class="report-header">
                <h1 class="report-title"><?php echo htmlspecialchars($report['report_type']); ?> Report</h1>
                <span class="report-type-badge"><?php echo htmlspecialchars($report['report_type']); ?></span>
            </div>

            <div class="report-meta">
                <div class="meta-item">
                    <div class="meta-label">Reported By</div>
                    <div class="meta-value"><?php echo htmlspecialchars($report['first_name'] . ' ' . $report['last_name']); ?></div>
                </div>
                <div class="meta-item">
                    <div class="meta-label">Status</div>
                    <div class="meta-value">
                        <span class="status-badge status-<?php echo strtolower($report['status']); ?>">
                            <?php echo htmlspecialchars(ucfirst($report['status'])); ?>
                        </span>
                    </div>
                </div>
                <div class="meta-item">
                    <div class="meta-label">Email</div>
                    <div class="meta-value"><?php echo htmlspecialchars($report['email']); ?></div>
                </div>
                <div class="meta-item">
                    <div class="meta-label">Date Reported</div>
                    <div class="meta-value"><?php echo date('F d, Y h:i A', strtotime($report['created_at'])); ?></div>
                </div>
            </div>

            <div class="report-message">
                <div class="report-message-label">Message</div>
                <div class="report-message-content">
                    <?php echo htmlspecialchars($report['message']); ?>
                </div>
            </div>

            <div class="actions">
                <?php if ($report['status'] !== 'resolved'): ?>
                    <form method="POST" action="/facoms/app/controllers/DhController.php?action=update_report_status" style="display:inline">
                        <input type="hidden" name="id" value="<?php echo intval($report['id']); ?>">
                        <input type="hidden" name="status" value="resolved">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-check"></i> Mark as Resolved
                        </button>
                    </form>
                <?php endif; ?>
                <form method="POST" action="/facoms/app/controllers/DhController.php?action=delete_report" style="display:inline" onsubmit="return confirm('Delete this report?')">
                    <input type="hidden" name="id" value="<?php echo intval($report['id']); ?>">
                    <button type="submit" class="btn btn-secondary">
                        <i class="fa-solid fa-trash"></i> Delete
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
