<?php
// capstone1/models/ScanModel.php
require_once __DIR__ . '/../config/database.php';

class ScanModel {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    /**
     * Logs a faculty QR scan into attendance_logs table
     * 
     * @param array $data - expects keys:
     *  'faculty_id', 'room_id', 'schedule_id', 'status', 'scan_time', 'scan_date'
     */
    public function logScan($data) {
        // Normalize to DB schema: attendance_logs(schedule_id, faculty_id, action, timestamp, details)
        try {
            $sql = "INSERT INTO attendance_logs (schedule_id, faculty_id, action, details) VALUES (:schedule_id, :faculty_id, :action, :details)";
            $stmt = $this->db->getConnection()->prepare($sql);

            $schedule_id = isset($data['schedule_id']) ? $data['schedule_id'] : null;
            $faculty_id = isset($data['faculty_id']) ? $data['faculty_id'] : null;
            $action = isset($data['action']) ? $data['action'] : ($data['status'] ?? 'Start');
            // details stored as JSON string for flexibility
            $details = isset($data['details']) ? $data['details'] : json_encode([
                'status' => $data['status'] ?? null,
                'room_id' => $data['room_id'] ?? null,
                'scan_time' => $data['scan_time'] ?? null,
                'scan_date' => $data['scan_date'] ?? null
            ]);

            $stmt->bindParam(':schedule_id', $schedule_id);
            $stmt->bindParam(':faculty_id', $faculty_id);
            $stmt->bindParam(':action', $action);
            $stmt->bindParam(':details', $details);

            $stmt->execute();

        } catch (PDOException $e) {
            error_log("Error in logScan: " . $e->getMessage());
        }
    }

    

    /**
     * Optional helper: Get recent scans by faculty (for dashboard)
     */
    public function getRecentScansByFaculty($faculty_id, $limit = 10) {
        // Join schedules -> rooms to provide room info (attendance_logs stores schedule_id)
        $sql = "SELECT al.*, s.room_id, r.building, r.room_number
                FROM attendance_logs al
                LEFT JOIN schedules s ON s.id = al.schedule_id
                LEFT JOIN rooms r ON r.id = s.room_id
                WHERE al.faculty_id = :faculty_id
                ORDER BY al.timestamp DESC
                LIMIT :limit";

        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindValue(':faculty_id', $faculty_id, PDO::PARAM_INT);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    
}
?>
