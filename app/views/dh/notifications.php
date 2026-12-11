<?php
session_start();
require_once __DIR__ . '/../../helpers/session_helper.php';
require_role('department_head');

require_once __DIR__ . '/../../controllers/NotificationController.php';
$notificationController = new NotificationController();

// Get user notifications
$notifications = $notificationController->getUserNotifications($_SESSION['id'], 50);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - Department Head</title>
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
            max-width: 900px;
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

        .notifications-container {
            background: var(--card);
            border-radius: 10px;
            box-shadow: var(--shadow);
            padding: 20px;
        }

        .notification-actions {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 20px;
            gap: 10px;
        }

        .action-btn {
            background: var(--primary);
            color: white;
            border: none;
            padding: 10px 16px;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 600;
            transition: 0.3s;
            font-size: 0.9rem;
        }

        .action-btn:hover {
            background: var(--accent);
            color: var(--primary);
        }

        .notification-list {
            list-style-type: none;
            padding: 0;
            margin: 0;
        }

        .notification-item {
            padding: 16px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: flex-start;
            gap: 16px;
            transition: background-color 0.2s;
        }

        .notification-item:last-child {
            border-bottom: none;
        }

        .notification-item:hover {
            background-color: #f9fafb;
        }

        .notification-unread {
            background-color: #f0f7ff;
            border-left: 4px solid var(--accent);
            padding-left: 12px;
        }

        .notification-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, var(--primary) 0%, #2a4a6f 100%);
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            color: white;
            font-size: 1.4rem;
            flex-shrink: 0;
        }

        .notification-unread .notification-icon {
            background: linear-gradient(135deg, var(--accent) 0%, #c98f3d 100%);
        }

        .notification-content {
            flex-grow: 1;
        }

        .notification-title {
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 4px;
            font-size: 0.95rem;
        }

        .notification-message {
            color: var(--muted);
            font-size: 0.9rem;
            margin: 0 0 8px 0;
        }

        .notification-time {
            color: #999;
            font-size: 0.85rem;
        }

        .notification-actions-item {
            display: flex;
            gap: 8px;
            margin-left: auto;
            flex-shrink: 0;
        }

        .notification-btn {
            background: none;
            border: none;
            color: var(--primary);
            cursor: pointer;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 600;
            transition: 0.3s;
            padding: 4px 8px;
        }

        .notification-btn:hover {
            color: var(--accent);
        }

        .notification-btn-delete {
            color: #e74c3c;
        }

        .notification-btn-delete:hover {
            color: #c0392b;
        }

        .no-notifications {
            text-align: center;
            padding: 50px 20px;
            color: var(--muted);
        }

        .no-notifications i {
            font-size: 3rem;
            color: var(--border);
            margin-bottom: 16px;
        }

        .no-notifications h3 {
            color: var(--primary);
            margin-bottom: 8px;
        }

        /* Modal styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            animation: fadeIn 0.3s;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: var(--card);
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            animation: slideUp 0.3s;
        }

        @keyframes slideUp {
            from {
                transform: translateY(30px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            padding: 20px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .modal-header h2 {
            margin: 0;
            font-size: 1.2rem;
            color: var(--primary);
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

        .modal-body {
            padding: 20px;
        }

        .report-item {
            margin-bottom: 16px;
        }

        .report-item label {
            font-weight: 700;
            color: var(--primary);
            display: block;
            margin-bottom: 4px;
            font-size: 0.9rem;
        }

        .report-item-value {
            background: #f9fafb;
            padding: 10px;
            border-radius: 6px;
            color: var(--muted);
            border-left: 3px solid var(--accent);
        }

        .report-message-modal {
            white-space: pre-wrap;
            word-break: break-word;
            line-height: 1.6;
        }

        .report-attachment-modal {
            margin-top: 16px;
            padding-top: 16px;
            border-top: 1px solid var(--border);
        }

        .report-attachment-modal img {
            max-width: 100%;
            height: auto;
            border-radius: 8px;
            box-shadow: var(--shadow);
        }

        .modal-footer {
            padding: 20px;
            border-top: 1px solid var(--border);
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }

        .modal-btn {
            padding: 10px 16px;
            border-radius: 8px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            font-size: 0.9rem;
        }

        .modal-btn-close {
            background: var(--border);
            color: var(--primary);
        }

        .modal-btn-close:hover {
            background: var(--primary);
            color: #fff;
        }

        .modal-btn-action {
            background: var(--accent);
            color: var(--primary);
        }

        .modal-btn-action:hover {
            background: var(--primary);
            color: #fff;
        }

        @media (max-width: 768px) {
            header {
                flex-direction: column;
                align-items: flex-start;
            }

            .notification-item {
                flex-direction: column;
            }

            .notification-actions-item {
                margin-left: 0;
                width: 100%;
                justify-content: flex-start;
                border-top: 1px solid var(--border);
                padding-top: 12px;
                margin-top: 12px;
            }

            .modal-content {
                width: 95%;
                max-height: 85vh;
            }

            .modal-footer {
                flex-direction: column;
            }

            .modal-btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="header-content">
                <div class="header-title">Notifications</div>
                <div class="header-subtitle">Department Head</div>
            </div>
            <button class="back-btn" onclick="window.location.href='/facoms/app/views/dh/dashboard.php'"><i class="fa-solid fa-arrow-left"></i> Back</button>
        </header>

        <div class="notifications-container">
            <div class="notification-actions">
                <a href="/facoms/app/controllers/NotificationController.php?action=mark_all_read&user_id=<?php echo $_SESSION['id']; ?>" class="action-btn">Mark All as Read</a>
            </div>

            <?php if (empty($notifications)): ?>
                <div class="no-notifications">
                    <i class="fa-solid fa-bell-slash"></i>
                    <h3>No notifications</h3>
                    <p>You don't have any notifications at the moment.</p>
                </div>
            <?php else: ?>
                <ul class="notification-list">
                    <?php foreach ($notifications as $notification): ?>
                        <?php 
                        $link = !empty($notification['link']) ? $notification['link'] : "/facoms/app/controllers/NotificationController.php?action=goto&id=" . intval($notification['id']);
                        $isBugReport = stripos($notification['title'], 'Report') !== false || stripos($notification['message'], 'reported') !== false;
                        $reportIdMatch = [];
                        if ($isBugReport && preg_match('/report_view\.php\?id=(\d+)/', $link, $reportIdMatch)) {
                            $isBugReport = true;
                        } else {
                            $isBugReport = false;
                        }
                        ?>
                        <li class="notification-item <?php echo $notification['is_read'] ? '' : 'notification-unread'; ?>" 
                            <?php if ($isBugReport && isset($reportIdMatch[1])): ?>
                            onclick="openReportModal(<?php echo intval($reportIdMatch[1]); ?>); markNotificationRead(<?php echo intval($notification['id']); ?>);"
                            style="cursor: pointer;"
                            <?php endif; ?>>
                            <?php if (!$isBugReport): ?>
                            <a href="/facoms/app/controllers/NotificationController.php?action=goto&id=<?php echo intval($notification['id']); ?>" style="text-decoration:none;color:inherit;display:flex;width:100%">
                            <?php endif; ?>
                            <?php
                            // Set icon based on notification type or title
                            $icon = 'fa-bell';
                            $title = htmlspecialchars($notification['title'] ?? 'Notification');
                            
                            if (stripos($notification['message'], 'reservation') !== false || stripos($title, 'reservation') !== false) {
                                $icon = 'fa-door-open';
                            } elseif (stripos($notification['message'], 'leave') !== false || stripos($title, 'leave') !== false) {
                                $icon = 'fa-calendar';
                            } elseif (stripos($notification['message'], 'schedule') !== false || stripos($title, 'schedule') !== false) {
                                $icon = 'fa-clock';
                            } elseif (stripos($notification['message'], 'report') !== false || stripos($title, 'report') !== false) {
                                $icon = 'fa-triangle-exclamation';
                            } elseif (stripos($notification['message'], 'faculty') !== false || stripos($title, 'faculty') !== false) {
                                $icon = 'fa-user';
                            }
                            ?>
                            <div class="notification-icon">
                                <i class="fa-solid <?php echo $icon; ?>"></i>
                            </div>
                            <div class="notification-content">
                                <div class="notification-title"><?php echo $title; ?></div>
                                <p class="notification-message"><?php echo htmlspecialchars($notification['message']); ?></p>
                                <p class="notification-time"><?php echo date('F d, Y h:i A', strtotime($notification['created_at'])); ?></p>
                            </div>
                            <?php if (!$isBugReport): ?>
                            </a>
                            <?php endif; ?>
                            <div class="notification-actions-item">
                                <?php if (!$notification['is_read']): ?>
                                    <a href="/facoms/app/controllers/NotificationController.php?action=mark_read&id=<?php echo $notification['id']; ?>" class="notification-btn" onclick="event.stopPropagation();">Mark as Read</a>
                                <?php endif; ?>
                                <a href="/facoms/app/controllers/NotificationController.php?action=delete&id=<?php echo $notification['id']; ?>" class="notification-btn notification-btn-delete" onclick="event.stopPropagation();">Delete</a>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <!-- Report Modal -->
    <div id="reportModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Report Details</h2>
                <button class="modal-close" onclick="closeReportModal()">&times;</button>
            </div>
            <div class="modal-body" id="reportModalBody">
                <!-- Content will be loaded via AJAX -->
            </div>
            <div class="modal-footer">
                <button class="modal-btn modal-btn-close" onclick="closeReportModal()">Close</button>
            </div>
        </div>
    </div>

    <script>
        function openReportModal(reportId) {
            const modal = document.getElementById('reportModal');
            const body = document.getElementById('reportModalBody');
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

        function closeReportModal() {
            const modal = document.getElementById('reportModal');
            modal.classList.remove('show');
        }

        function markNotificationRead(notificationId) {
            // Silently mark as read without navigating
            fetch('/facoms/app/controllers/NotificationController.php?action=mark_read&id=' + notificationId, {
                method: 'GET'
            });
        }

        // Close modal when clicking outside of it
        window.onclick = function(event) {
            const modal = document.getElementById('reportModal');
            if (event.target == modal) {
                closeReportModal();
            }
        }
    </script>
</body>
</html>
