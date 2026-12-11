<?php
require_once __DIR__ . '/../config/database.php';

class ReportModel {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    /**
     * Create a new report
     */
    public function createReport($faculty_id, $report_type, $message, $attachment = null) {
        // Check if 'attachment' column exists in reports table
        $hasAttachment = false;
        try {
            $colStmt = $this->conn->prepare("SHOW COLUMNS FROM reports LIKE 'attachment'");
            $colStmt->execute();
            $hasAttachment = (bool) $colStmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $hasAttachment = false;
        }

        if ($hasAttachment) {
            $query = "INSERT INTO reports (faculty_id, report_type, message, attachment, status) 
                      VALUES (:faculty_id, :report_type, :message, :attachment, 'pending')";
            $stmt = $this->conn->prepare($query);
            $ok = $stmt->execute([
                ':faculty_id' => $faculty_id,
                ':report_type' => $report_type,
                ':message' => $message,
                ':attachment' => $attachment
            ]);
        } else {
            $query = "INSERT INTO reports (faculty_id, report_type, message, status) 
                      VALUES (:faculty_id, :report_type, :message, 'pending')";
            $stmt = $this->conn->prepare($query);
            $ok = $stmt->execute([
                ':faculty_id' => $faculty_id,
                ':report_type' => $report_type,
                ':message' => $message
            ]);
        }

        if ($ok) {
            return (int)$this->conn->lastInsertId();
        }
        return false;
    }

    /**
     * Get all reports (admin view) - with optional status and type filters
     */
    public function getAll($status = null, $type = null) {
        $query = "SELECT r.*, u.first_name, u.last_name, u.email 
                  FROM reports r
                  LEFT JOIN users u ON r.faculty_id = u.id
                  WHERE 1=1";
        $params = [];

        if ($status) {
            $query .= " AND r.status = :status";
            $params[':status'] = $status;
        }

        if ($type) {
            $query .= " AND r.report_type = :type";
            $params[':type'] = $type;
        }

        $query .= " ORDER BY r.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get all reports (admin view)
     */
    public function getAllReports($limit = 50) {
        $query = "SELECT r.*, u.first_name, u.last_name, u.email 
                  FROM reports r
                  JOIN users u ON r.faculty_id = u.id
                  ORDER BY r.created_at DESC
                  LIMIT :limit";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get reports by faculty
     */
    public function getReportsByFaculty($faculty_id, $limit = 50) {
        $query = "SELECT * FROM reports 
                  WHERE faculty_id = :faculty_id
                  ORDER BY created_at DESC
                  LIMIT :limit";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':faculty_id', $faculty_id, PDO::PARAM_INT);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get report by ID
     */
    public function getReportById($id) {
        $query = "SELECT r.*, u.first_name, u.last_name, u.email 
                  FROM reports r
                  JOIN users u ON r.faculty_id = u.id
                  WHERE r.id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Update report status
     */
    public function updateStatus($id, $status) {
        $query = "UPDATE reports SET status = :status WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            ':status' => $status,
            ':id' => $id
        ]);
    }

    /**
     * Delete report
     */
    public function deleteReport($id) {
        $query = "DELETE FROM reports WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Count reports by status - returns array of counts by each status
     */
    public function getCountByStatus() {
        $query = "SELECT status, COUNT(*) as count FROM reports GROUP BY status";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Count reports by status (single status)
     */
    public function countByStatus($status = null) {
        if ($status) {
            $query = "SELECT COUNT(*) as count FROM reports WHERE status = :status";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':status' => $status]);
        } else {
            $query = "SELECT COUNT(*) as count FROM reports";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
        }
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] ?? 0;
    }
}
?>
