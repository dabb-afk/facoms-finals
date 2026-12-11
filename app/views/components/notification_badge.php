<?php
// Include the NotificationController if not already included
if (!class_exists('NotificationController')) {
    require_once __DIR__ . '/../../controllers/NotificationController.php';
}

// Get unread notification count
$notificationController = new NotificationController();
$unreadCount = $notificationController->getUnreadCount($_SESSION['id']);

// Only show badge if there are unread notifications
if ($unreadCount > 0) {
    echo '<span class="notification-badge">' . $unreadCount . '</span>';
}
?>

<style>
    .notification-badge {
        position: absolute;
        top: -8px;
        right: -8px;
        background-color: #dc3545;
        color: white;
        border-radius: 50%;
        padding: 2px 6px;
        font-size: 12px;
        font-weight: bold;
        min-width: 18px;
        text-align: center;
    }
    
    .notification-link {
        position: relative;
        display: inline-block;
    }
</style>