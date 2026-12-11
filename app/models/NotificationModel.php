<?php
require_once __DIR__ . '/../config/database.php';

class NotificationModel {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    // Create new notification
    public function createNotification($user_id, $title, $message, $link = null) {
        $sql = "INSERT INTO notifications (user_id, title, message, link, is_read, created_at)
                VALUES (:u, :t, :m, :l, 0, NOW())";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':u' => $user_id,
            ':t' => $title,
            ':m' => $message,
            ':l' => $link
        ]);
    }

    // ✅ Get notifications for a user (used in dashboard)
    public function getUserNotifications($user_id, $limit = 10) {
        $sql = "SELECT * FROM notifications
                WHERE user_id = :u
                ORDER BY created_at DESC
                LIMIT :l";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':u', (int)$user_id, PDO::PARAM_INT);
        $stmt->bindValue(':l', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ✅ Get unread notification count
    public function getUnreadCount($user_id) {
        $sql = "SELECT COUNT(*) AS unread_count FROM notifications
                WHERE user_id = :u AND is_read = 0";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':u', (int)$user_id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? (int)$row['unread_count'] : 0;
    }

    // ✅ Mark single notification as read
    public function markAsRead($id) {
        $sql = "UPDATE notifications SET is_read = 1 WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    // ✅ Mark all notifications as read
    public function markAllAsRead($user_id) {
        $sql = "UPDATE notifications SET is_read = 1 WHERE user_id = :u";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':u' => $user_id]);
    }

    // ✅ Delete a single notification
    public function deleteNotification($id) {
        $sql = "DELETE FROM notifications WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    // Get notification by id
    public function getById($id) {
        $sql = "SELECT * FROM notifications WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // expose connection
    public function getConnection() {
        return $this->conn;
    }
}
?>
