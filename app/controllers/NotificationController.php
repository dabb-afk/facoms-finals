<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/NotificationModel.php';

class NotificationController {
    private $notificationModel;
    
    public function __construct() {
        $this->notificationModel = new NotificationModel();
    }

    private function getRedirectUrl() {
        session_start();
        if (isset($_SESSION['role'])) {
            if ($_SESSION['role'] === 'department_head') {
                return '/facoms/app/views/dh/notifications.php';
            }
        }
        return '/facoms/app/views/faculty/notifications.php';
    }

    // ✅ Handle different actions (mark read, delete, etc.)
    public function handleRequest() {
        if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
            switch ($_GET['action']) {
                case 'mark_read':
                    if (isset($_GET['id'])) {
                        $this->markAsRead($_GET['id']);
                    }
                    break;
                    case 'goto':
                        if (isset($_GET['id'])) {
                            $this->gotoNotification($_GET['id']);
                        }
                        break;
                case 'mark_all_read':
                    if (isset($_GET['user_id'])) {
                        $this->markAllAsRead($_GET['user_id']);
                    }
                    break;
                case 'delete':
                    if (isset($_GET['id'])) {
                        $this->deleteNotification($_GET['id']);
                    }
                    break;
            }
        }
    }

    // ✅ Get user notifications (limit optional)
    public function getUserNotifications($userId, $limit = 10) {
        return $this->notificationModel->getUserNotifications($userId, $limit);
    }

    // ✅ Get unread count
    public function getUnreadCount($userId) {
        return $this->notificationModel->getUnreadCount($userId);
    }

    // ✅ Mark as read
    public function markAsRead($notificationId) {
        $result = $this->notificationModel->markAsRead($notificationId);
        if ($result) {
            header("Location: " . $this->getRedirectUrl());
            exit;
        }
        return $result;
    }

    // ✅ Mark all as read
    public function markAllAsRead($userId) {
        $result = $this->notificationModel->markAllAsRead($userId);
        if ($result) {
            header("Location: " . $this->getRedirectUrl());
            exit;
        }
        return $result;
    }

    // ✅ Delete notification
    public function deleteNotification($notificationId) {
        $result = $this->notificationModel->deleteNotification($notificationId);
        if ($result) {
            header("Location: " . $this->getRedirectUrl());
            exit;
        }
        return $result;
    }

    // ✅ Goto notification: mark read then redirect to its link
    public function gotoNotification($notificationId) {
        $note = $this->notificationModel->getById($notificationId);
        if (!$note) {
            header("Location: " . $this->getRedirectUrl());
            exit;
        }

        // mark as read
        $this->notificationModel->markAsRead($notificationId);

        // if link exists, redirect there; otherwise redirect to notifications
        if (!empty($note['link'])) {
            header("Location: " . $note['link']);
            exit;
        }

        header("Location: " . $this->getRedirectUrl());
        exit;
    }
}

// ✅ Allow direct access
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    $controller = new NotificationController();
    $controller->handleRequest();
}
?>
