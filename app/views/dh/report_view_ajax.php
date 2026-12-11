<?php
session_start();
require_once __DIR__ . '/../../helpers/session_helper.php';
require_role('department_head');

require_once __DIR__ . '/../../models/ReportModel.php';

$reportModel = new ReportModel();
$reportId = $_GET['id'] ?? null;

if (!$reportId) {
    die('<div style="color: red; padding: 20px;">Invalid report ID.</div>');
}

$report = $reportModel->getReportById(intval($reportId));
if (!$report) {
    die('<div style="color: red; padding: 20px;">Report not found.</div>');
}
?>
<div class="report-item">
    <label>Report Type</label>
    <div class="report-item-value"><?php echo htmlspecialchars(ucfirst($report['report_type'])); ?></div>
</div>

<div class="report-item">
    <label>Reported By</label>
    <div class="report-item-value"><?php echo htmlspecialchars($report['first_name'] . ' ' . $report['last_name']); ?> (<?php echo htmlspecialchars($report['email']); ?>)</div>
</div>

<div class="report-item">
    <label>Status</label>
    <div class="report-item-value"><?php echo htmlspecialchars(ucfirst($report['status'])); ?></div>
</div>

<div class="report-item">
    <label>Date Reported</label>
    <div class="report-item-value"><?php echo date('F d, Y h:i A', strtotime($report['created_at'])); ?></div>
</div>

<div class="report-item">
    <label>Message</label>
    <div class="report-item-value report-message-modal"><?php echo htmlspecialchars($report['message']); ?></div>
</div>

<div class="report-item" style="margin-top: 20px; padding-top: 16px; border-top: 1px solid #e5e7eb;">
    <div style="display: flex; gap: 10px;">
        <?php if ($report['status'] !== 'resolved'): ?>
        <form method="POST" action="/facoms/app/controllers/DhController.php?action=update_report_status" style="display:inline">
            <input type="hidden" name="id" value="<?php echo intval($report['id']); ?>">
            <input type="hidden" name="status" value="resolved">
            <button type="submit" class="modal-btn modal-btn-action" style="background: #2fa14a; color: white;">
                <i class="fa-solid fa-check"></i> Mark as Resolved
            </button>
        </form>
        <?php endif; ?>
        <form method="POST" action="/facoms/app/controllers/DhController.php?action=delete_report" style="display:inline" onsubmit="return confirm('Delete this report?')">
            <input type="hidden" name="id" value="<?php echo intval($report['id']); ?>">
            <button type="submit" class="modal-btn modal-btn-action" style="background: #e63946; color: white;">
                <i class="fa-solid fa-trash"></i> Delete
            </button>
        </form>
    </div>
</div>
