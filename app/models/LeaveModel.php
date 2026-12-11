<?php
require_once __DIR__ . '/../config/database.php';

class LeaveModel {
    private $conn;
    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    // Create leave request entry
    public function createLeave($faculty_id, $leave_type, $reason, $start_date, $end_date) {
        $sql = "INSERT INTO leaves (faculty_id, leave_type, reason, start_date, end_date, status, created_at)
                VALUES (:fid, :lt, :rs, :sd, :ed, 'Approved', NOW())";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':fid' => $faculty_id,
            ':lt' => $leave_type,
            ':rs' => $reason,
            ':sd' => $start_date,
            ':ed' => $end_date
        ]);
    }

    // Get active leave for faculty (today between start_date and end_date)
    public function getActiveLeave($faculty_id) {
        $today = date('Y-m-d');
        $sql = "SELECT * FROM leaves WHERE faculty_id = :fid AND :today BETWEEN start_date AND end_date AND status IN ('Approved','Pending') ORDER BY created_at DESC LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':fid' => $faculty_id, ':today' => $today]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Optional: list leaves for a faculty
    public function getLeavesForFaculty($faculty_id) {
        $sql = "SELECT * FROM leaves WHERE faculty_id = :fid ORDER BY start_date DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':fid' => $faculty_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
