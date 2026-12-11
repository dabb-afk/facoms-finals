<?php
session_start();
require_once __DIR__ . '/../../helpers/session_helper.php';
require_role('department_head');

require_once __DIR__ . '/../../models/NotificationModel.php';
require_once __DIR__ . '/../../models/LeaveModel.php';

$notificationModel = new NotificationModel();
$leaveModel = new LeaveModel();
$notificationId = $_GET['id'] ?? null;

if (!$notificationId) {
    die('<div style="color: red; padding: 20px;">Invalid notification ID.</div>');
}

$notification = $notificationModel->getById(intval($notificationId));
if (!$notification) {
    die('<div style="color: red; padding: 20px;">Notification not found.</div>');
}

// Extract leave ID from the notification (try to find leave from the message)
// For now, we'll show the notification details
?>

<style>
    .leave-item {
        margin-bottom: 16px;
    }

    .leave-item label {
        font-weight: 700;
        color: #1e3557;
        display: block;
        margin-bottom: 4px;
        font-size: 0.9rem;
    }

    .leave-item-value {
        background: #f9fafb;
        padding: 10px;
        border-radius: 6px;
        color: #6b7280;
        border-left: 3px solid #d9a24a;
        white-space: pre-wrap;
        word-break: break-word;
    }

    .action-buttons {
        margin-top: 20px;
        padding-top: 16px;
        border-top: 1px solid #e5e7eb;
        display: flex;
        gap: 10px;
    }

    .action-btn {
        padding: 10px 16px;
        border-radius: 8px;
        border: none;
        font-weight: 600;
        cursor: pointer;
        transition: 0.3s;
        font-size: 0.9rem;
    }

    .action-btn-approve {
        background: #2fa14a;
        color: white;
    }

    .action-btn-approve:hover {
        background: #1e7e34;
    }

    .action-btn-reject {
        background: #e63946;
        color: white;
    }

    .action-btn-reject:hover {
        background: #c1121f;
    }
</style>

<div class="leave-item">
    <label>Notification Title</label>
    <div class="leave-item-value"><?php echo htmlspecialchars($notification['title']); ?></div>
</div>

<div class="leave-item">
    <label>Details</label>
    <div class="leave-item-value"><?php echo htmlspecialchars($notification['message']); ?></div>
</div>

<div class="leave-item">
    <label>Date & Time</label>
    <div class="leave-item-value"><?php echo date('F d, Y h:i A', strtotime($notification['created_at'])); ?></div>
</div>

