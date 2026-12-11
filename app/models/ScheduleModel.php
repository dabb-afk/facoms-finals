<?php
require_once __DIR__ . '/../config/database.php';

class ScheduleModel {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    public function getAll() {
        $sql = "SELECT s.*, r.building, r.room_number, u.first_name, u.last_name 
                FROM schedules s
                LEFT JOIN rooms r ON s.room_id=r.id
                LEFT JOIN users u ON s.faculty_id=u.id
                ORDER BY FIELD(day,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), time_start";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $sql = "SELECT s.*, r.building, r.room_number FROM schedules s LEFT JOIN rooms r ON s.room_id=r.id WHERE s.id=:id LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id'=>$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /* ============================================================
       OVERRIDES BY DATE
    ============================================================ */
    public function getOverridesByDate($date) {
        $sql = "SELECT so.*, s.room_id, s.time_start AS sched_time_start, s.time_end AS sched_time_end
                FROM schedule_overrides so
                LEFT JOIN schedules s ON so.schedule_id = s.id
                WHERE so.date = :date";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':date' => $date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ============================================================
       UPDATED — Reservations for FindRoom display
    ============================================================ */
    public function getReservationsByDate($date) {
        $sql = "SELECT 
                    r.*, 
                    rooms.building, 
                    rooms.room_number,
                    u.first_name,
                    u.last_name
                FROM reservations r
                LEFT JOIN rooms ON rooms.id = r.room_id
                LEFT JOIN users u ON u.id = r.faculty_id
                WHERE r.date = :date 
                AND r.status IN ('Approved','Reserved')
                ORDER BY r.time_start ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':date'=>$date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ============================================================
       NEW — Get Reservations by Date & Room
    ============================================================ */
    public function getReservationsByDateAndRoom($date, $room_id) {
        $sql = "SELECT 
                    r.*, 
                    rooms.building, 
                    rooms.room_number,
                    u.first_name,
                    u.last_name
                FROM reservations r
                LEFT JOIN rooms ON rooms.id = r.room_id
                LEFT JOIN users u ON u.id = r.faculty_id
                WHERE r.date = :date 
                AND r.room_id = :room_id
                AND r.status IN ('Approved','Reserved')
                ORDER BY r.time_start ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':date'=>$date, ':room_id'=>$room_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ============================================================
       NEW — Get Schedule by Faculty and Date
    ============================================================ */
    public function getScheduleByFacultyAndDate($faculty_id, $date) {
        $sql = "SELECT s.*, r.building, r.room_number, u.first_name, u.last_name 
                FROM schedules s
                LEFT JOIN rooms r ON s.room_id=r.id
                LEFT JOIN users u ON s.faculty_id=u.id
                WHERE s.faculty_id = :faculty_id
                AND s.day = :day
                ORDER BY s.time_start";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':faculty_id' => $faculty_id, ':day' => date('l', strtotime($date))]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ============================================================
       NEW — Get all schedules for a faculty (all days)
    ============================================================ */
    public function getSchedulesByFaculty($faculty_id) {
        $sql = "SELECT s.*, r.building, r.room_number, u.first_name, u.last_name 
                FROM schedules s
                LEFT JOIN rooms r ON s.room_id=r.id
                LEFT JOIN users u ON s.faculty_id=u.id
                WHERE s.faculty_id = :faculty_id
                ORDER BY FIELD(s.day,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), s.time_start";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':faculty_id' => $faculty_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ============================================================
       Helper - Get schedules for a faculty between dates (used for leave)
       Returns schedule rows duplicated for each affected date with 'affected_date' added
    ============================================================ */
    public function getSchedulesBetweenDatesForFaculty($faculty_id, $start_date, $end_date) {
        $all = $this->getAll();
        $results = [];

        $start = new DateTime($start_date);
        $end = new DateTime($end_date);
        $interval = new DateInterval('P1D');
        $period = new DatePeriod($start, $interval, $end->add($interval));

        foreach ($period as $dt) {
            $dayName = $dt->format('l');
            foreach ($all as $s) {
                if (intval($s['faculty_id']) === intval($faculty_id) && $s['day'] === $dayName) {
                    $s_copy = $s;
                    $s_copy['affected_date'] = $dt->format('Y-m-d');
                    $results[] = $s_copy;
                }
            }
        }
        return $results;
    }

    private function hasConflict($room_id, $faculty_id, $day, $start, $end) {
        $sql = "SELECT COUNT(*) as c FROM schedules WHERE day=:day AND
                ((room_id=:room_id) OR (faculty_id=:faculty_id))
                AND (time_start < :end AND time_end > :start)";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':day'=>$day, ':room_id'=>$room_id, ':faculty_id'=>$faculty_id, ':start'=>$start, ':end'=>$end
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return intval($row['c'] ?? 0) > 0;
    }

    public function addSchedule($data) {
        if ($this->hasConflict($data['room_id'], $data['faculty_id'], $data['day'], $data['time_start'], $data['time_end'])) {
            return ['ok'=>false,'message'=>'Schedule conflict detected for room or faculty.'];
        }
        $sql = "INSERT INTO schedules (academic_period, course_code, course_title, room_id, time_start, time_end, day, program, year_level, section, faculty_id, status, created_at)
                VALUES (:academic_period, :course_code, :course_title, :room_id, :time_start, :time_end, :day, :program, :year_level, :section, :faculty_id, 'Upcoming', NOW())";
        $stmt = $this->conn->prepare($sql);
        $ok = $stmt->execute([
            ':academic_period'=>$data['academic_period'],
            ':course_code'=>$data['course_code'],
            ':course_title'=>$data['course_title'],
            ':room_id'=>$data['room_id'],
            ':time_start'=>$data['time_start'],
            ':time_end'=>$data['time_end'],
            ':day'=>$data['day'],
            ':program'=>$data['program'],
            ':year_level'=>$data['year_level'],
            ':section'=>$data['section'],
            ':faculty_id'=>$data['faculty_id']
        ]);
        return ['ok'=>$ok];
    }

    public function deleteSchedule($id) {
        try {
            // Delete related schedule overrides first (foreign key constraint)
            $sqlOverrides = "DELETE FROM schedule_overrides WHERE schedule_id = :id";
            $stmtOverrides = $this->conn->prepare($sqlOverrides);
            $stmtOverrides->execute([':id' => $id]);

            // Delete related attendance logs if any
            $sqlAttendance = "DELETE FROM attendance_logs WHERE schedule_id = :id";
            $stmtAttendance = $this->conn->prepare($sqlAttendance);
            $stmtAttendance->execute([':id' => $id]);

            // Delete the schedule itself
            $sql = "DELETE FROM schedules WHERE id = :id";
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            error_log("Error deleting schedule: " . $e->getMessage());
            return false;
        }
    }

    /* ============================================================
       OVERRIDE METHODS (today-only and date-specific)
    ============================================================ */

    // override start for today (existing)
    public function overrideStartTime($schedule_id, $faculty_id, $new_start) {
        $today = date('Y-m-d');
        $check = $this->conn->prepare("SELECT id FROM schedule_overrides WHERE schedule_id=:sid AND date=:d");
        $check->execute([':sid'=>$schedule_id, ':d'=>$today]);

        if ($check->fetch()) {
            $sql = "UPDATE schedule_overrides SET new_start = :ns, created_at = NOW() 
                    WHERE schedule_id = :sid AND date = :d";
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute([':ns' => $new_start, ':sid' => $schedule_id, ':d' => $today]);
        } else {
            $sql = "INSERT INTO schedule_overrides (schedule_id, faculty_id, new_start, date, created_at)
                    VALUES (:sid, :fid, :ns, :d, NOW())";
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute([':sid'=>$schedule_id, ':fid'=>$faculty_id, ':ns'=>$new_start, ':d'=>$today]);
        }
    }

    // get adjusted start for today (existing)
    public function getAdjustedStart($schedule_id) {
        $today = date('Y-m-d');
        $sql = "SELECT new_start FROM schedule_overrides WHERE schedule_id=:sid AND date=:d LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':sid'=>$schedule_id, ':d'=>$today]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $row['new_start'] : null;
    }

    // set status override for today (existing)
    public function setStatusOverride($schedule_id, $faculty_id, $status) {
        $today = date('Y-m-d');
        $check = $this->conn->prepare("SELECT id FROM schedule_overrides WHERE schedule_id=:sid AND date=:d");
        $check->execute([':sid'=>$schedule_id, ':d'=>$today]);
        if ($check->fetch()) {
            $sql = "UPDATE schedule_overrides SET status_override = :st, created_at = NOW() 
                    WHERE schedule_id = :sid AND date = :d";
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute([':st' => $status, ':sid' => $schedule_id, ':d' => $today]);
        } else {
            $sql = "INSERT INTO schedule_overrides (schedule_id, faculty_id, date, status_override, created_at)
                    VALUES (:sid, :fid, :d, :st, NOW())";
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute([':sid'=>$schedule_id, ':fid'=>$faculty_id, ':d'=>$today, ':st'=>$status]);
        }
    }

    // get today's status override (existing)
    public function getTodayStatus($schedule_id) {
        $today = date('Y-m-d');
        $sql = "SELECT status_override FROM schedule_overrides WHERE schedule_id=:sid AND date=:d LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':sid'=>$schedule_id, ':d'=>$today]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $row['status_override'] : null;
    }

    /* ============================================================
       DATE-SPECIFIC OVERRIDE HELPERS (ADDED BACK)
       - setStatusOverrideForDate($schedule_id, $faculty_id, $date, $status, $new_start = null)
       - getStatusOverrideForDate($schedule_id, $date)
    ============================================================ */

    /**
     * Insert or update a schedule_overrides row for a specific date.
     * $new_start may be null; $status may be 'Cancelled','Occupied','Reserved', etc.
     * Returns boolean success.
     */
    public function setStatusOverrideForDate($schedule_id, $faculty_id, $date, $status, $new_start = null) {
        if ($new_start === null) {
            $schedule = $this->getById($schedule_id);
            $new_start = $schedule['time_start'] ?? '00:00:00';
        }

        // check if an override row already exists for this schedule_id + date
        $check = $this->conn->prepare("SELECT id FROM schedule_overrides WHERE schedule_id=:sid AND date=:d");
        $check->execute([':sid' => $schedule_id, ':d' => $date]);

        if ($check->fetch()) {
            // update existing row
            $sql = "UPDATE schedule_overrides 
                    SET status_override = :st, new_start = :ns, created_at = NOW()
                    WHERE schedule_id = :sid AND date = :d";
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute([
                ':st' => $status,
                ':ns' => $new_start,
                ':sid' => $schedule_id,
                ':d' => $date
            ]);
        } else {
            // insert new override
            $sql = "INSERT INTO schedule_overrides (schedule_id, faculty_id, new_start, date, status_override, created_at)
                    VALUES (:sid, :fid, :ns, :d, :st, NOW())";
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute([
                ':sid' => $schedule_id,
                ':fid' => $faculty_id,
                ':ns' => $new_start,
                ':d' => $date,
                ':st' => $status
            ]);
        }
    }

    /**
     * Get status_override (string) for a schedule on a particular date, or null if none.
     */
    public function getStatusOverrideForDate($schedule_id, $date) {
        $sql = "SELECT status_override, new_start FROM schedule_overrides WHERE schedule_id=:sid AND date=:d LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':sid' => $schedule_id, ':d' => $date]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $row : null;
    }

    /* ============================================================
       RESERVATION UTILITIES
    ============================================================ */

    public function createReservation($room_id, $schedule_id, $faculty_id, $date, $time_start, $time_end, $reason = null, $status = 'Reserved') {
        $sql = "INSERT INTO reservations 
                (schedule_id, room_id, faculty_id, date, time_start, time_end, reason, status, created_at)
                VALUES (:sid, :room_id, :fid, :date, :start, :end, :reason, :status, NOW())";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':sid' => $schedule_id,
            ':room_id' => $room_id,
            ':fid' => $faculty_id,
            ':date' => $date,
            ':start' => $time_start,
            ':end' => $time_end,
            ':reason' => $reason,
            ':status' => $status
        ]);
    }

    public function isTimeRangeFree($room_id, $date, $time_start, $time_end) {
        // 1) Check schedules
        $dayName = date('l', strtotime($date));
        $sql1 = "SELECT COUNT(*) FROM schedules 
                 WHERE room_id=:room_id 
                 AND day=:day 
                 AND NOT (time_end <= :start OR time_start >= :end)";
        $stmt1 = $this->conn->prepare($sql1);
        $stmt1->execute([
            ':room_id'=>$room_id,
            ':day'=>$dayName,
            ':start'=>$time_start,
            ':end'=>$time_end
        ]);
        if ($stmt1->fetchColumn() > 0) return false;

        // 2) Check overrides
        $overrides = $this->getOverridesByDate($date);
        foreach ($overrides as $o) {
            if ($o['schedule_id']) {
                $sched = $this->getById($o['schedule_id']);
                if (!$sched) continue;

                $ovRoom = $o['room_id'] ?? $sched['room_id'];
                $ovStart = $o['new_start'] ?: $sched['time_start'];
                $ovEnd = $sched['time_end'];

                if (intval($ovRoom) == intval($room_id)) {
                    if (!(strtotime($ovEnd) <= strtotime($time_start) || strtotime($ovStart) >= strtotime($time_end))) {
                        return false;
                    }
                }
            }
        }

        // 3) Check other reservations
        $sql3 = "SELECT COUNT(*) FROM reservations 
                 WHERE room_id = :room_id 
                 AND date = :date 
                 AND NOT (time_end <= :start OR time_start >= :end)
                 AND status IN ('Approved','Reserved')";
        $stmt3 = $this->conn->prepare($sql3);
        $stmt3->execute([
            ':room_id'=>$room_id,
            ':date'=>$date,
            ':start'=>$time_start,
            ':end'=>$time_end
        ]);
        if ($stmt3->fetchColumn() > 0) return false;

        return true;
    }
}
?>
