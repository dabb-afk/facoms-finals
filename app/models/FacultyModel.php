<?php
require_once __DIR__ . '/../config/database.php';

class FacultyModel {
    private $conn;
    private $uploadDir;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
        $this->uploadDir = __DIR__ . '/../../app/public/assets/uploads/';
        if (!is_dir($this->uploadDir)) {
            @mkdir($this->uploadDir, 0755, true);
        }
    }

    public function getAll($search = null) {
        if ($search) {
            $sql = "SELECT * FROM users WHERE role='faculty' AND (first_name LIKE :s OR last_name LIKE :s OR username LIKE :s OR email LIKE :s) ORDER BY created_at DESC";
            $stmt = $this->conn->prepare($sql);
            $like = "%$search%";
            $stmt->execute([':s' => $like]);
        } else {
            $sql = "SELECT * FROM users WHERE role='faculty' ORDER BY created_at DESC";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function addFaculty($data, $file = null) {
        $this->conn->beginTransaction();
        try {
            $photoName = null;
            if ($file && $file['error'] === UPLOAD_ERR_OK) {
                $photoName = $this->processUpload($file);
            }

            $sql = "INSERT INTO users (first_name, last_name, email, username, password, role, photo, created_at)
                    VALUES (:first_name, :last_name, :email, :username, :password, 'faculty', :photo, NOW())";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':first_name' => $data['first_name'],
                ':last_name' => $data['last_name'],
                ':email' => $data['email'],
                ':username' => $data['username'],
                ':password' => $data['password'],
                ':photo' => $photoName
            ]);
            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollBack();
            // cleanup uploaded file on failure
            if (!empty($photoName) && file_exists($this->uploadDir . $photoName)) {
                @unlink($this->uploadDir . $photoName);
            }
            return false;
        }
    }

    public function updateFaculty($id, $data, $file = null) {
        try {
            $photoName = null;
            if ($file && $file['error'] === UPLOAD_ERR_OK) {
                // delete old photo
                $old = $this->getById($id);
                if ($old && !empty($old['photo'])) {
                    $oldPath = $this->uploadDir . $old['photo'];
                    if (file_exists($oldPath)) @unlink($oldPath);
                }
                $photoName = $this->processUpload($file);
            }

            // Build SQL with optional photo and password
            $sets = [
                'first_name' => ':first_name',
                'last_name' => ':last_name',
                'email' => ':email',
                'username' => ':username'
            ];
            if (!empty($data['password'])) {
                $sets['password'] = ':password';
            }
            if ($photoName) {
                $sets['photo'] = ':photo';
            }

            $setParts = [];
            foreach ($sets as $col => $placeholder) {
                $setParts[] = "$col=$placeholder";
            }

            $sql = "UPDATE users SET " . implode(', ', $setParts) . " WHERE id=:id";
            $stmt = $this->conn->prepare($sql);
            $params = [
                ':first_name' => $data['first_name'],
                ':last_name' => $data['last_name'],
                ':email' => $data['email'],
                ':username' => $data['username'],
                ':id' => $id
            ];
            if (!empty($data['password'])) {
                $params[':password'] = $data['password'];
            }
            if ($photoName) $params[':photo'] = $photoName;
            return $stmt->execute($params);
        } catch (Exception $e) {
            return false;
        }
    }

 public function deleteFaculty($id) {
    try {
        // 1) Delete related leaves first to avoid foreign key constraint
        $sqlLeaves = "DELETE FROM leaves WHERE faculty_id = :id";
        $stmtLeaves = $this->conn->prepare($sqlLeaves);
        $stmtLeaves->execute([':id' => $id]);

        // 2) If you have other dependent tables (like attendance_logs), delete them here
        $sqlLogs = "DELETE FROM attendance_logs WHERE faculty_id = :id";
        $stmtLogs = $this->conn->prepare($sqlLogs);
        $stmtLogs->execute([':id' => $id]);

        // 3) Delete uploaded photo if exists
        $user = $this->getById($id);
        if ($user && !empty($user['photo'])) {
            $path = $this->uploadDir . $user['photo'];
            if (file_exists($path)) @unlink($path);
        }

        // 4) Finally, delete the faculty from users table
        $sqlUser = "DELETE FROM users WHERE id = :id";
        $stmtUser = $this->conn->prepare($sqlUser);
        $stmtUser->execute([':id' => $id]);

        return true;
    } catch (PDOException $e) {
        return false;
    }
}


    public function getById($id) {
        $sql = "SELECT * FROM users WHERE id=:id LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Return overall attendance summary (scheduled classes vs started scans)
     * Useful for department analytics.
     */
    public function getAttendanceSummary() {
        $sql = "SELECT 
                    COUNT(s.id) AS total_schedules,
                    SUM(CASE WHEN al.id IS NOT NULL THEN 1 ELSE 0 END) AS total_started
                FROM schedules s
                LEFT JOIN attendance_logs al ON al.schedule_id = s.id AND al.action = 'Start'";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get attendance rate per faculty member
     * Returns rows with faculty id, name, scheduled count and started count.
     */
    public function getFacultyStartRates() {
        $sql = "SELECT f.id,
                       f.first_name,
                       f.last_name,
                       COUNT(s.id) AS total_scheduled,
                       SUM(CASE WHEN al.id IS NOT NULL THEN 1 ELSE 0 END) AS started_count
                FROM users f
                LEFT JOIN schedules s ON s.faculty_id = f.id
                LEFT JOIN attendance_logs al ON al.schedule_id = s.id AND al.action = 'Start'
                WHERE f.role = 'faculty'
                GROUP BY f.id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function setPasswordRequest($id, $value = 1) {
        $sql = "UPDATE users SET password_request=:val WHERE id=:id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':val' => $value, ':id' => $id]);
    }

    private function processUpload($file) {
        $allowed = ['image/jpeg','image/png'];
        if (!in_array($file['type'], $allowed)) {
            throw new Exception("Invalid file type");
        }
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $name = uniqid('photo_') . '.' . $ext;
        $target = $this->uploadDir . $name;
        if (!move_uploaded_file($file['tmp_name'], $target)) {
            throw new Exception("Failed to move uploaded file");
        }
        return $name;
    }
}
?>